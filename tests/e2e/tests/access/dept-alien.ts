import type { Browser, Page } from '@playwright/test';
import { listUserIdsInStaffGroup } from './dept-colleague';
import {
  alienStaffCandidateLimit,
  assertDeptResolverBudget,
  endDeptResolverBudget,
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
    const ownStaffRow = staffList.rows.find((r) => r.groupId === managerDept.staffGroupId);
    const ownStaffName = ownStaffRow?.name ?? '';

    const alienPool = staffList.rows.filter((row) => {
      if (row.groupId === managerDept.staffGroupId) {
        return false;
      }
      if (ownStaffName && row.name.trim() === ownStaffName.trim()) {
        return false;
      }
      return /^Отдел:/i.test(row.name);
    });

    let triedOtherGroups = 0;
    const triedGroupSummaries: string[] = [];
    const rejectedUsers = new Set<number>([managerId, 1]);

    for (const row of alienPool) {
      if (triedOtherGroups >= alienStaffCandidateLimit) {
        break;
      }
      assertDeptResolverBudget('ensureDeptAlien candidate');
      triedOtherGroups += 1;

      const resolved = await resolveStaffGroupStringId(page, site, row.groupId);
      if (resolved.deptElementId < 1 || resolved.deptElementId === managerDept.deptElementId) {
        triedGroupSummaries.push(`group ${row.groupId}: dept_${resolved.deptElementId || '?'} skip`);
        continue;
      }

      const memberList = await listUserIdsInStaffGroup(page, site, row.groupId, [...rejectedUsers]);
      if (!memberList.filterLikelyApplied) {
        triedGroupSummaries.push(`group ${row.groupId}: user_admin filter not applied (${memberList.diagnostic})`);
        continue;
      }
      if (memberList.userIds.length === 0) {
        triedGroupSummaries.push(
          `group ${row.groupId}: no verified members (rows=${memberList.userRows}, first_ids=${memberList.sampleUserIds.join(',') || 'none'}; ${memberList.diagnostic})`
        );
        continue;
      }

      let matched = false;
      for (const candidateId of memberList.userIds.slice(0, 8)) {
        if (candidateId < 2 || rejectedUsers.has(candidateId)) {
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
        rejectedUsers.add(candidateId);
        triedGroupSummaries.push(`group ${row.groupId}: user ${candidateId} failed rules`);
        matched = true;
      }

      if (!matched) {
        triedGroupSummaries.push(`group ${row.groupId}: no eligible users listed`);
      }
    }

    throw new Error(
      `DEPT_ALIEN: no user in another dept (manager dept ${managerDept.deptElementId}, staff group ${managerDept.staffGroupId}); staff rows=${staffList.rows.length}, tried ${triedOtherGroups} groups (max ${alienStaffCandidateLimit}): ${triedGroupSummaries.join('; ') || '(none)'}`
    );
  } finally {
    await context.close();
    endDeptResolverBudget();
  }
}