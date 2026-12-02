import type { Browser, Page } from '@playwright/test';
import { findColleagueUserIdInStaffGroup } from './dept-colleague';

const VIEWPORT = { width: 1600, height: 900 };

/** Role / privilege groups that must not be on the alien-dept test user. */
const FORBIDDEN_GROUP_LABEL_RE =
  /tech_support|content_manager|editor_|shop_manager|\bboss\b|Администратор|dept_manager(?!_\d)/i;

type ManagerDeptContext = {
  deptElementId: number;
  staffGroupId: number;
};

async function resolveManagerDeptContext(
  page: Page,
  site: string,
  managerId: number,
  globalDeptManagerGroupId: number
): Promise<ManagerDeptContext> {
  const url = `${site}/bitrix/admin/user_edit.php?lang=ru&ID=${managerId}`;
  const response = await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 90_000 });
  const status = response?.status() ?? 0;
  if (!response || status >= 400) {
    throw new Error(
      `DEPT_ALIEN: cannot open manager profile user_edit.php (HTTP ${status}) for user ${managerId}`
    );
  }

  const parsed = await page.evaluate(
    ({ globalGid }) => {
      const boxes = Array.from(
        document.querySelectorAll('input[type="checkbox"][name="GROUP_ID[]"]:checked')
      ) as HTMLInputElement[];

      let deptElementId = 0;
      let staffGroupId = 0;

      for (const box of boxes) {
        const row = box.closest('tr') ?? box.parentElement;
        const text = row?.textContent ?? '';
        const scopedManager = text.match(/dept_manager_(\d+)/);
        if (scopedManager) {
          deptElementId = parseInt(scopedManager[1], 10);
        }
      }

      if (deptElementId < 1) {
        return { deptElementId: 0, staffGroupId: 0 };
      }

      const needleScoped = `dept_${deptElementId}`;
      for (const box of boxes) {
        const gid = parseInt(box.value, 10);
        if (!Number.isFinite(gid) || gid < 1 || gid === globalGid) {
          continue;
        }
        const row = box.closest('tr') ?? box.parentElement;
        const text = row?.textContent ?? '';
        if (text.includes(`dept_manager_${deptElementId}`)) {
          continue;
        }
        if (text.includes(needleScoped) || (/Отдел:/i.test(text) && !/Отв\./i.test(text))) {
          staffGroupId = gid;
          break;
        }
      }

      return { deptElementId, staffGroupId };
    },
    { globalGid: globalDeptManagerGroupId }
  );

  if (parsed.deptElementId < 1 || parsed.staffGroupId < 1) {
    throw new Error(
      `DEPT_ALIEN: manager user ${managerId} has no scoped dept_<ID> (need dept_manager_<ID> + dept_<ID>)`
    );
  }

  return { deptElementId: parsed.deptElementId, staffGroupId: parsed.staffGroupId };
}

/**
 * Other department staff groups (dept_<ID>) discoverable in group admin, excluding manager's dept.
 */
export async function discoverOtherDeptStaffGroups(
  page: Page,
  site: string,
  managerDeptElementId: number
): Promise<Array<{ deptElementId: number; groupId: number }>> {
  const filterUrls = [
    `${site}/bitrix/admin/group_admin.php?lang=ru&set_filter=Y&adm_filter_applied=1&find_string_id=dept_`,
    `${site}/bitrix/admin/group_admin.php?lang=ru&find_string_id=dept_`,
  ];

  for (const listUrl of filterUrls) {
    await page.goto(listUrl, { waitUntil: 'domcontentloaded', timeout: 90_000 });
    await page.locator('.adm-workarea').waitFor({ state: 'visible', timeout: 30_000 }).catch(() => undefined);

    const found = await page.evaluate((excludeDeptId) => {
      const rows = Array.from(document.querySelectorAll('.adm-list-table tbody tr, table.adm-list tbody tr'));
      const out: Array<{ deptElementId: number; groupId: number }> = [];

      for (const row of rows) {
        const text = row.textContent ?? '';
        const match = text.match(/\bdept_(\d+)\b/);
        if (!match) {
          continue;
        }
        const deptId = parseInt(match[1], 10);
        if (!Number.isFinite(deptId) || deptId < 1 || deptId === excludeDeptId) {
          continue;
        }
        if (/\bdept_manager_\d+\b/.test(text)) {
          continue;
        }

        const link = row.querySelector('a[href*="group_edit.php"]');
        const href = link?.getAttribute('href') ?? '';
        const idMatch = href.match(/(?:\?|&)ID=(\d+)/);
        const groupId = idMatch ? parseInt(idMatch[1], 10) : 0;
        if (groupId > 1) {
          out.push({ deptElementId: deptId, groupId });
        }
      }

      const seen = new Set<number>();
      return out.filter((item) => {
        if (seen.has(item.groupId)) {
          return false;
        }
        seen.add(item.groupId);
        return true;
      });
    }, managerDeptElementId);

    if (found.length > 0) {
      return found.sort((a, b) => a.deptElementId - b.deptElementId);
    }
  }

  return [];
}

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
      globalDeptManagerGroupId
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