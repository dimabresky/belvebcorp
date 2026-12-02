import type { Page, Response } from '@playwright/test';

export type ManagerDeptContext = {
  deptElementId: number;
  staffGroupId: number;
};

export type DeptGroupsCatalog = {
  managerGroups: Array<{ deptElementId: number; groupId: number }>;
  staffByDeptId: Map<number, number>;
  loadUrl: string;
  httpStatus: number;
  pageTitle: string;
};

type PageOpenMeta = {
  url: string;
  httpStatus: number;
  pageTitle: string;
};

const GROUP_ADMIN_FILTER_URLS = (site: string, findStringId: string) => [
  `${site}/bitrix/admin/group_admin.php?lang=ru&set_filter=Y&adm_filter_applied=1&find_string_id=${encodeURIComponent(findStringId)}`,
  `${site}/bitrix/admin/group_admin.php?lang=ru&find_string_id=${encodeURIComponent(findStringId)}`,
];

export const USER_ADMIN_GROUP_FILTER_URLS = (site: string, groupId: number) => [
  `${site}/bitrix/admin/user_admin.php?lang=ru&set_filter=Y&adm_filter_applied=1&find_group_id=${groupId}`,
  `${site}/bitrix/admin/user_admin.php?lang=ru&GROUP_ID%5B%5D=${groupId}`,
  `${site}/bitrix/admin/user_admin.php?lang=ru&find_group_id=${groupId}`,
];

async function openPage(page: Page, url: string): Promise<PageOpenMeta> {
  const response: Response | null = await page.goto(url, {
    waitUntil: 'domcontentloaded',
    timeout: 90_000,
  });
  await page.locator('.adm-workarea').waitFor({ state: 'visible', timeout: 30_000 }).catch(() => undefined);
  const pageTitle = await page.title().catch(() => '');
  return {
    url,
    httpStatus: response?.status() ?? 0,
    pageTitle,
  };
}

function parseDeptGroupsFromDom(): {
  managerGroups: Array<{ deptElementId: number; groupId: number }>;
  staffByDeptId: Record<number, number>;
} {
  const rows = Array.from(
    document.querySelectorAll('.adm-list-table tbody tr, table.adm-list tbody tr')
  );

  const managerGroups: Array<{ deptElementId: number; groupId: number }> = [];
  const staffByDeptId: Record<number, number> = {};

  for (const row of rows) {
    const text = row.textContent ?? '';
    const link = row.querySelector('a[href*="group_edit.php"]');
    const href = link?.getAttribute('href') ?? '';
    const idMatch = href.match(/(?:\?|&)ID=(\d+)/);
    const groupId = idMatch ? parseInt(idMatch[1], 10) : 0;
    if (groupId < 2) {
      continue;
    }

    const managerMatch = text.match(/\bdept_manager_(\d+)\b/);
    if (managerMatch) {
      const deptElementId = parseInt(managerMatch[1], 10);
      if (Number.isFinite(deptElementId) && deptElementId > 0) {
        managerGroups.push({ deptElementId, groupId });
      }
      continue;
    }

    const staffMatch = text.match(/\bdept_(\d+)\b/);
    if (staffMatch && !/\bdept_manager_\d+\b/.test(text)) {
      const deptElementId = parseInt(staffMatch[1], 10);
      if (Number.isFinite(deptElementId) && deptElementId > 0 && !staffByDeptId[deptElementId]) {
        staffByDeptId[deptElementId] = groupId;
      }
    }
  }

  const seenManager = new Set<number>();
  const dedupedManagers = managerGroups.filter((item) => {
    if (seenManager.has(item.groupId)) {
      return false;
    }
    seenManager.add(item.groupId);
    return true;
  });

  dedupedManagers.sort((a, b) => a.deptElementId - b.deptElementId);

  return { managerGroups: dedupedManagers, staffByDeptId };
}

/**
 * Lists scoped dept_manager_<N> and dept_<N> groups via group_admin (ADMIN, read-only).
 */
export async function loadDeptGroupsCatalog(page: Page, site: string): Promise<DeptGroupsCatalog> {
  for (const listUrl of GROUP_ADMIN_FILTER_URLS(site, 'dept_')) {
    const meta = await openPage(page, listUrl);
    if (meta.httpStatus >= 400) {
      continue;
    }

    const parsed = await page.evaluate(parseDeptGroupsFromDom);
    if (parsed.managerGroups.length > 0 || Object.keys(parsed.staffByDeptId).length > 0) {
      return {
        managerGroups: parsed.managerGroups,
        staffByDeptId: new Map(
          Object.entries(parsed.staffByDeptId).map(([k, v]) => [parseInt(k, 10), v])
        ),
        loadUrl: meta.url,
        httpStatus: meta.httpStatus,
        pageTitle: meta.pageTitle,
      };
    }
  }

  const lastUrl = GROUP_ADMIN_FILTER_URLS(site, 'dept_')[0];
  const meta = await openPage(page, lastUrl);
  const parsed = await page.evaluate(parseDeptGroupsFromDom);

  return {
    managerGroups: parsed.managerGroups,
    staffByDeptId: new Map(
      Object.entries(parsed.staffByDeptId).map(([k, v]) => [parseInt(k, 10), v])
    ),
    loadUrl: meta.url,
    httpStatus: meta.httpStatus,
    pageTitle: meta.pageTitle,
  };
}

/**
 * Whether userId appears in user_admin list filtered by group (same filters as colleague lookup).
 */
export async function isUserListedInGroup(
  page: Page,
  site: string,
  groupId: number,
  userId: number
): Promise<{ found: boolean; checkedUrl: string; httpStatus: number; pageTitle: string }> {
  for (const listUrl of USER_ADMIN_GROUP_FILTER_URLS(site, groupId)) {
    const meta = await openPage(page, listUrl);
    if (meta.httpStatus >= 400) {
      continue;
    }

    const found = await page.evaluate((needleId) => {
      const links = Array.from(document.querySelectorAll('a[href*="user_edit.php"]'));
      for (const link of links) {
        const href = link.getAttribute('href') ?? '';
        const match = href.match(/(?:\?|&)ID=(\d+)/);
        if (match && parseInt(match[1], 10) === needleId) {
          return true;
        }
      }
      return false;
    }, userId);

    if (found) {
      return { found: true, checkedUrl: meta.url, httpStatus: meta.httpStatus, pageTitle: meta.pageTitle };
    }
  }

  const fallbackUrl = USER_ADMIN_GROUP_FILTER_URLS(site, groupId)[0];
  const meta = await openPage(page, fallbackUrl);
  return {
    found: false,
    checkedUrl: meta.url,
    httpStatus: meta.httpStatus,
    pageTitle: meta.pageTitle,
  };
}

/**
 * Resolves dept element id and staff group dept_<ID> for a DEPT_MANAGER test account
 * without parsing user_edit.php (groups tab markup is unreliable).
 */
export async function resolveManagerDeptContext(
  page: Page,
  site: string,
  managerId: number,
  globalDeptManagerGroupId: number,
  errorPrefix: string
): Promise<ManagerDeptContext> {
  const catalog = await loadDeptGroupsCatalog(page, site);

  const checkedManagerGroups: Array<{
    deptElementId: number;
    groupId: number;
    listed: boolean;
    userAdminUrl: string;
    httpStatus: number;
  }> = [];

  let matchedDeptId = 0;
  let matchedManagerGroupId = 0;
  let lastUserAdminMeta: PageOpenMeta = {
    url: '',
    httpStatus: 0,
    pageTitle: '',
  };

  for (const { deptElementId, groupId } of catalog.managerGroups) {
    if (groupId === globalDeptManagerGroupId) {
      continue;
    }

    const membership = await isUserListedInGroup(page, site, groupId, managerId);
    lastUserAdminMeta = {
      url: membership.checkedUrl,
      httpStatus: membership.httpStatus,
      pageTitle: membership.pageTitle,
    };
    checkedManagerGroups.push({
      deptElementId,
      groupId,
      listed: membership.found,
      userAdminUrl: membership.checkedUrl,
      httpStatus: membership.httpStatus,
    });

    if (membership.found) {
      matchedDeptId = deptElementId;
      matchedManagerGroupId = groupId;
      break;
    }
  }

  const staffGroupId = matchedDeptId > 0 ? catalog.staffByDeptId.get(matchedDeptId) ?? 0 : 0;

  if (matchedDeptId < 1 || staffGroupId < 1) {
    const checkedSummary = checkedManagerGroups
      .map(
        (c) =>
          `dept_manager_${c.deptElementId} (group ${c.groupId}): listed=${c.listed}, url=${c.userAdminUrl}, HTTP ${c.httpStatus}`
      )
      .join('; ');

    throw new Error(
      [
        `${errorPrefix}: cannot resolve scoped dept for manager user ${managerId}`,
        `group_admin: url=${catalog.loadUrl}, HTTP ${catalog.httpStatus}, title="${catalog.pageTitle}"`,
        `dept_manager_* groups found: ${catalog.managerGroups.length}`,
        checkedManagerGroups.length > 0
          ? `checked via user_admin: ${checkedSummary}`
          : 'checked via user_admin: (none — no scoped dept_manager_<N> in catalog)',
        lastUserAdminMeta.url
          ? `last user_admin: url=${lastUserAdminMeta.url}, HTTP ${lastUserAdminMeta.httpStatus}, title="${lastUserAdminMeta.pageTitle}"`
          : '',
        matchedDeptId > 0 && staffGroupId < 1
          ? `manager matched dept_manager_${matchedDeptId} (group ${matchedManagerGroupId}) but dept_${matchedDeptId} staff group missing in group_admin catalog`
          : 'need manager in dept_manager_<ID> and matching dept_<ID> groups on dev',
      ]
        .filter(Boolean)
        .join(' | ')
    );
  }

  return { deptElementId: matchedDeptId, staffGroupId };
}

/**
 * Other department staff groups (dept_<ID>) from group admin, excluding manager's dept.
 */
export async function discoverOtherDeptStaffGroups(
  page: Page,
  site: string,
  managerDeptElementId: number
): Promise<Array<{ deptElementId: number; groupId: number }>> {
  const catalog = await loadDeptGroupsCatalog(page, site);
  const out: Array<{ deptElementId: number; groupId: number }> = [];

  for (const [deptElementId, groupId] of catalog.staffByDeptId) {
    if (deptElementId !== managerDeptElementId) {
      out.push({ deptElementId, groupId });
    }
  }

  return out.sort((a, b) => a.deptElementId - b.deptElementId);
}