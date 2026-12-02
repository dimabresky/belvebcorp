import type { Browser, Page } from '@playwright/test';
import { findColleagueUserIdInStaffGroup } from './dept-colleague';
import { discoverOtherDeptStaffGroups, resolveManagerDeptContext } from './dept-resolve';

const VIEWPORT = { width: 1600, height: 900 };

/** Role / privilege groups that must not be on the alien-dept test user. */
const FORBIDDEN_GROUP_LABEL_RE =
  /tech_support|content_manager|editor_|shop_manager|\bboss\b|Администратор|dept_manager(?!_\d)/i;

async function candidatePassesAlienRules(
  page: Page,
  site: string,
  userId: number,
  managerStaffGroupId: number,
  forbiddenRoleGroupIds: number[]
): Promise<boolean> {
  const url = `${site}/bitrix/admin/user_edit.php?lang=ru&ID=${userId}`;
  const response = await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 90_000 });
  const status = response?.status() ?? 0;
  if (!response || status >= 400) {
    return false;
  }

  return page.evaluate(
    ({ managerStaffGid, forbiddenGids, forbiddenLabelReSource }) => {
      const forbiddenLabelRe = new RegExp(forbiddenLabelReSource, 'i');
      const boxes = Array.from(
        document.querySelectorAll('input[type="checkbox"][name="GROUP_ID[]"]:checked')
      ) as HTMLInputElement[];

      let hasAlienDeptStaff = false;
      for (const box of boxes) {
        const gid = parseInt(box.value, 10);
        if (gid === 1) {
          return false;
        }
        if (gid === managerStaffGid) {
          return false;
        }
        if (forbiddenGids.includes(gid)) {
          return false;
        }
        const row = box.closest('tr') ?? box.parentElement;
        const text = row?.textContent ?? '';
        if (forbiddenLabelRe.test(text)) {
          return false;
        }
        if (/\bdept_\d+\b/.test(text) && !/\bdept_manager_\d+\b/.test(text) && gid !== managerStaffGid) {
          hasAlienDeptStaff = true;
        }
      }

      return hasAlienDeptStaff;
    },
    {
      managerStaffGid: managerStaffGroupId,
      forbiddenGids: forbiddenRoleGroupIds,
      forbiddenLabelReSource: FORBIDDEN_GROUP_LABEL_RE.source,
    }
  );
}

/**
 * Picks an active user from another department (read-only via ADMIN session).
 */
export async function ensureDeptAlien(
  browser: Browser,
  adminAuthFile: string,
  site: string,
  managerId: number,
  globalDeptManagerGroupId: number,
  users: Record<string, number>,
  roleGroupIds: Record<string, number>
): Promise<number> {
  const forbiddenRoleGroupIds = Object.entries(roleGroupIds)
    .filter(([name]) => name !== 'GUEST' && name !== 'USER')
    .map(([, gid]) => gid)
    .filter((gid) => gid > 0 && gid !== 1);

  const context = await browser.newContext({
    storageState: adminAuthFile,
    viewport: VIEWPORT,
  });
  const page = await context.newPage();
  try {
    if (!site) {
      throw new Error('DEPT_ALIEN: SITE_URL is not set');
    }

    const managerDept = await resolveManagerDeptContext(
      page,
      site,
      managerId,
      globalDeptManagerGroupId,
      'DEPT_ALIEN'
    );

    const otherDeptGroups = await discoverOtherDeptStaffGroups(
      page,
      site,
      managerDept.deptElementId
    );

    for (const { deptElementId, groupId } of otherDeptGroups) {
      let candidateId = 0;
      try {
        candidateId = await findColleagueUserIdInStaffGroup(page, site, groupId, managerId);
      } catch {
        continue;
      }

      if (candidateId < 2 || candidateId === managerId) {
        continue;
      }

      const ok = await candidatePassesAlienRules(
        page,
        site,
        candidateId,
        managerDept.staffGroupId,
        forbiddenRoleGroupIds
      );
      if (ok) {
        users.DEPT_ALIEN = candidateId;
        return candidateId;
      }
    }

    throw new Error(
      `DEPT_ALIEN: no user in another dept (manager dept ${managerDept.deptElementId}, staff group ${managerDept.staffGroupId}); tried ${otherDeptGroups.length} other dept_* groups`
    );
  } finally {
    await context.close();
  }
}