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

/**
 * First active colleague in dept staff group (not manager, not admin).
 */
export async function findColleagueUserIdInStaffGroup(
  page: Page,
  site: string,
  staffGroupId: number,
  managerId: number
): Promise<number> {
  for (const listUrl of USER_ADMIN_GROUP_FILTER_URLS(site, staffGroupId)) {
    await page.goto(listUrl, { waitUntil: 'domcontentloaded', timeout: 90_000 });
    await page.locator('.adm-workarea').waitFor({ state: 'visible', timeout: 30_000 }).catch(() => undefined);
    await page
      .locator('.adm-list-table tbody tr, table.adm-list tbody tr, .main-grid-row')
      .first()
      .waitFor({ state: 'attached', timeout: 20_000 })
      .catch(() => undefined);

    const links = page.locator('a[href*="user_edit.php"]');
    const count = await links.count();
    for (let i = 0; i < count; i++) {
      const href = await links.nth(i).getAttribute('href');
      const match = href?.match(/(?:\?|&)ID=(\d+)/);
      if (!match) {
        continue;
      }
      const id = Number(match[1]);
      if (id > 1 && id !== managerId) {
        return id;
      }
    }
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