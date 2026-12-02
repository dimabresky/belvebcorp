import type { Browser, Page } from '@playwright/test';

const VIEWPORT = { width: 1600, height: 900 };

/**
 * Staff group dept_<ID> for the scoped dept_manager_<ID> on the test manager account.
 * Requires an admin session: on user_edit.php Bitrix hides the groups tab for self-edit
 * without edit_php / edit_all_users, so the manager's own browser context cannot see GROUP_ID[].
 */
export async function resolveManagerStaffGroupId(
  page: Page,
  site: string,
  managerId: number,
  globalDeptManagerGroupId: number
): Promise<number> {
  const url = `${site}/bitrix/admin/user_edit.php?lang=ru&ID=${managerId}`;
  const response = await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 90_000 });
  const status = response?.status() ?? 0;
  if (!response || status >= 400) {
    throw new Error(
      `DEPT_COLLEAGUE: cannot open manager profile user_edit.php (HTTP ${status}) for user ${managerId}`
    );
  }

  const staffGroupId = await page.evaluate(
    ({ globalGid }) => {
      const boxes = Array.from(
        document.querySelectorAll('input[type="checkbox"][name="GROUP_ID[]"]:checked')
      ) as HTMLInputElement[];

      let deptElementId = '';
      for (const box of boxes) {
        const row = box.closest('tr') ?? box.parentElement;
        const text = row?.textContent ?? '';
        const m = text.match(/dept_manager_(\d+)/);
        if (m) {
          deptElementId = m[1];
          break;
        }
      }

      if (deptElementId === '') {
        for (const box of boxes) {
          const row = box.closest('tr') ?? box.parentElement;
          const text = row?.textContent ?? '';
          if (/Отв\.\s*по\s*подразделению/i.test(text)) {
            const m = text.match(/UF_DEPARTMENT=(\d+)/i) ?? text.match(/подразделени[яе]\s*[=:]?\s*(\d+)/i);
            if (m) {
              deptElementId = m[1];
              break;
            }
          }
        }
      }

      if (deptElementId === '') {
        return 0;
      }

      const needleScoped = `dept_${deptElementId}`;
      const needleManager = `dept_manager_${deptElementId}`;

      for (const box of boxes) {
        const gid = parseInt(box.value, 10);
        if (!Number.isFinite(gid) || gid < 1 || gid === globalGid) {
          continue;
        }
        const row = box.closest('tr') ?? box.parentElement;
        const text = row?.textContent ?? '';
        if (text.includes(needleManager)) {
          continue;
        }
        if (text.includes(needleScoped) || (/Отдел:/i.test(text) && !/Отв\./i.test(text))) {
          return gid;
        }
      }

      return 0;
    },
    { globalGid: globalDeptManagerGroupId }
  );

  if (staffGroupId < 1) {
    throw new Error(
      `DEPT_COLLEAGUE: manager user ${managerId} has no scoped dept_<ID> group (need dept_manager_<ID> + dept_<ID> on the account)`
    );
  }

  return staffGroupId;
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
  const filterUrls = [
    `${site}/bitrix/admin/user_admin.php?lang=ru&set_filter=Y&adm_filter_applied=1&find_group_id=${staffGroupId}`,
    `${site}/bitrix/admin/user_admin.php?lang=ru&GROUP_ID%5B%5D=${staffGroupId}`,
    `${site}/bitrix/admin/user_admin.php?lang=ru&find_group_id=${staffGroupId}`,
  ];

  for (const listUrl of filterUrls) {
    await page.goto(listUrl, { waitUntil: 'domcontentloaded', timeout: 90_000 });
    await page.locator('.adm-workarea').waitFor({ state: 'visible', timeout: 30_000 }).catch(() => undefined);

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
): Promise<number> {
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

  try {
    const staffGroupId = await resolveManagerStaffGroupId(
      adminPage,
      site,
      managerId,
      globalDeptManagerGroupId
    );
    const colleagueId = await findColleagueUserIdInStaffGroup(
      managerPage,
      site,
      staffGroupId,
      managerId
    );
    users.DEPT_COLLEAGUE = colleagueId;
    return colleagueId;
  } finally {
    await adminContext.close();
    await managerContext.close();
  }
}