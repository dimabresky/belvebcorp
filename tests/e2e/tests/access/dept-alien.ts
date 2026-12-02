import type { Browser, Page } from '@playwright/test';
import { findColleagueUserIdInStaffGroup } from './dept-colleague';
import {
  listStaffDeptGroupRows,
  type ManagerDeptContext,
  resolveStaffGroupStringId,
} from './dept-resolve';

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
  const url = `${site}/bitrix/admin/user_edit.php?lang=ru&ID=${userId}&tabControl_active_tab=edit2`;
  const response = await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 90_000 });
  const status = response?.status() ?? 0;
  if (!response || status >= 400) {
    return false;
  }
  await page
    .locator('input[name^="GROUP_ID_ACT_"], input[name="GROUP_ID[]"]')
    .first()
    .waitFor({ state: 'attached', timeout: 20_000 })
    .catch(() => undefined);

  return page.evaluate(
    ({ managerStaffGid, forbiddenGids, forbiddenLabelReSource }) => {
      const forbiddenLabelRe = new RegExp(forbiddenLabelReSource, 'i');
      type CheckedGroup = { gid: number; text: string };
      const checked: CheckedGroup[] = [];

      const actBoxes = Array.from(
        document.querySelectorAll('input[type="checkbox"][name^="GROUP_ID_ACT_"]:checked')
      ) as HTMLInputElement[];
      for (const box of actBoxes) {
        const row = box.closest('tr');
        const hidden = row?.querySelector(
          'input[type="hidden"][name^="GROUP_ID_"]'
        ) as HTMLInputElement | null;
        const gid = parseInt(hidden?.value ?? '0', 10);
        if (gid < 1) {
          continue;
        }
        checked.push({ gid, text: row?.textContent ?? '' });
      }

      const legacyBoxes = Array.from(
        document.querySelectorAll('input[type="checkbox"][name="GROUP_ID[]"]:checked')
      ) as HTMLInputElement[];
      for (const box of legacyBoxes) {
        const gid = parseInt(box.value, 10);
        if (gid < 1) {
          continue;
        }
        const row = box.closest('tr') ?? box.parentElement;
        checked.push({ gid, text: row?.textContent ?? '' });
      }

      let hasAlienDeptStaff = false;
      for (const { gid, text } of checked) {
        if (gid === 1) {
          return false;
        }
        if (gid === managerStaffGid) {
          return false;
        }
        if (forbiddenGids.includes(gid)) {
          return false;
        }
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
  managerDept: ManagerDeptContext,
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

    const staffList = await listStaffDeptGroupRows(page, site);
    let triedOtherGroups = 0;

    for (const row of staffList.rows) {
      const resolved = await resolveStaffGroupStringId(page, site, row.groupId);
      if (resolved.deptElementId < 1 || resolved.deptElementId === managerDept.deptElementId) {
        continue;
      }
      triedOtherGroups += 1;

      let candidateId = 0;
      try {
        candidateId = await findColleagueUserIdInStaffGroup(page, site, row.groupId, managerId);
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
      `DEPT_ALIEN: no user in another dept (manager dept ${managerDept.deptElementId}, staff group ${managerDept.staffGroupId}); staff rows=${staffList.rows.length}, tried ${triedOtherGroups} other dept_* groups`
    );
  } finally {
    await context.close();
  }
}