import type { Browser, Page } from '@playwright/test';
import {
  beginDeptResolverBudget,
  endDeptResolverBudget,
  type ManagerDeptContext,
  resolveManagerDeptContext,
  USER_ADMIN_GROUP_FILTER_URLS,
} from './dept-resolve';

export type DeptColleagueResult = {
  colleagueId: number;
  managerDept: ManagerDeptContext;
};

const VIEWPORT = { width: 1600, height: 900 };

/**
 * Staff group dept_<ID> for the scoped dept_manager_<ID> on the test manager account (ADMIN, read-only).
 */
export async function resolveManagerStaffGroupId(
  page: Page,
  site: string,
  managerId: number,
  globalDeptManagerGroupId: number
): Promise<number> {
  const ctx = await resolveManagerDeptContext(
    page,
    site,
    managerId,
    globalDeptManagerGroupId,
    'DEPT_COLLEAGUE'
  );
  return ctx.staffGroupId;
}

const MAX_STAFF_GROUP_USER_IDS = 40;

/**
 * User ids from user_admin filtered by staff group (`find_group_id[]`).
 */
export async function listUserIdsInStaffGroup(
  page: Page,
  site: string,
  staffGroupId: number,
  excludeIds: number[] = []
): Promise<number[]> {
  const exclude = new Set(excludeIds);
  const collected: number[] = [];
  const seen = new Set<number>();

  for (const listUrl of USER_ADMIN_GROUP_FILTER_URLS(site, staffGroupId).slice(0, 2)) {
    await page.goto(listUrl, { waitUntil: 'domcontentloaded', timeout: 90_000 });
    await page.locator('.adm-workarea').waitFor({ state: 'visible', timeout: 30_000 }).catch(() => undefined);
    await page
      .locator('.adm-list-table tbody tr, table.adm-list tbody tr, .main-grid-row')
      .first()
      .waitFor({ state: 'attached', timeout: 20_000 })
      .catch(() => undefined);

    const ids = await page.evaluate(() => {
      const out: number[] = [];
      const note = (raw: string) => {
        const id = parseInt(raw, 10);
        if (id > 1 && !out.includes(id)) {
          out.push(id);
        }
      };
      for (const input of Array.from(document.querySelectorAll('input[name="ID[]"]')) as HTMLInputElement[]) {
        note(input.value);
      }
      for (const link of Array.from(document.querySelectorAll('a[href*="user_edit"]'))) {
        const m = (link.getAttribute('href') ?? '').match(/[?&](?:ID|id)=(\d+)/);
        if (m) {
          note(m[1]);
        }
      }
      return out;
    });

    for (const id of ids) {
      if (exclude.has(id) || seen.has(id)) {
        continue;
      }
      seen.add(id);
      collected.push(id);
      if (collected.length >= MAX_STAFF_GROUP_USER_IDS) {
        return collected;
      }
    }

    if (collected.length > 0) {
      return collected;
    }
  }

  return collected;
}

/**
 * First active colleague in dept staff group (not manager, not admin).
 */
export async function findColleagueUserIdInStaffGroup(
  page: Page,
  site: string,
  staffGroupId: number,
  managerId: number
): Promise<number> {
  const ids = await listUserIdsInStaffGroup(page, site, staffGroupId, [managerId, 1]);
  if (ids.length > 0) {
    return ids[0];
  }

  throw new Error(
    `DEPT_COLLEAGUE: no colleague in staff group ${staffGroupId} (manager ${managerId}); check dept membership on dev`
  );
}

/**
 * Picks colleague from the same department as DEPT_MANAGER (read-only admin UI).
 * Manager groups are read under adminAuthFile; colleague lookup uses managerAuthFile.
 */
export async function ensureDeptColleague(
  browser: Browser,
  managerAuthFile: string,
  adminAuthFile: string,
  site: string,
  managerId: number,
  globalDeptManagerGroupId: number,
  users: Record<string, number>
): Promise<DeptColleagueResult> {
  if (!site) {
    throw new Error('DEPT_COLLEAGUE: SITE_URL is not set');
  }

  const adminContext = await browser.newContext({
    storageState: adminAuthFile,
    viewport: VIEWPORT,
  });
  const adminPage = await adminContext.newPage();

  const managerContext = await browser.newContext({
    storageState: managerAuthFile,
    viewport: VIEWPORT,
  });
  const managerPage = await managerContext.newPage();

  beginDeptResolverBudget('DEPT_MANAGER beforeAll');

  try {
    const managerDept = await resolveManagerDeptContext(
      adminPage,
      site,
      managerId,
      globalDeptManagerGroupId,
      'DEPT_COLLEAGUE'
    );
    const colleagueId = await findColleagueUserIdInStaffGroup(
      managerPage,
      site,
      managerDept.staffGroupId,
      managerId
    );
    users.DEPT_COLLEAGUE = colleagueId;
    return { colleagueId, managerDept };
  } catch (error) {
    endDeptResolverBudget();
    throw error;
  } finally {
    await adminContext.close();
    await managerContext.close();
  }
}