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
  /** Group IDs seen on group_admin list (diagnostics). */
  listGroupIds: number[];
  /** How many group_edit.php lookups were used to read STRING_ID. */
  groupEditLookups: number;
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

function applyStringIdToCatalog(
  stringId: string,
  groupId: number,
  managerGroups: Array<{ deptElementId: number; groupId: number }>,
  staffByDeptId: Record<number, number>
): void {
  const scopedManager = stringId.match(/^dept_manager_(\d+)$/);
  if (scopedManager) {
    const deptElementId = parseInt(scopedManager[1], 10);
    if (deptElementId > 0 && !managerGroups.some((g) => g.groupId === groupId)) {
      managerGroups.push({ deptElementId, groupId });
    }
    return;
  }
  const scopedStaff = stringId.match(/^dept_(\d+)$/);
  if (scopedStaff) {
    const deptElementId = parseInt(scopedStaff[1], 10);
    if (deptElementId > 0 && !staffByDeptId[deptElementId]) {
      staffByDeptId[deptElementId] = groupId;
    }
  }
}

/** Self-contained for `page.evaluate()` — do not call other module helpers from here. */
function parseDeptGroupsFromDom(): {
  managerGroups: Array<{ deptElementId: number; groupId: number }>;
  staffByDeptId: Record<number, number>;
  listGroupIds: number[];
} {
  const groupIdFromRow = (row: Element): number => {
    for (const link of Array.from(row.querySelectorAll('a[href*="group_edit.php"]'))) {
      const href = link.getAttribute('href') ?? '';
      const idMatch = href.match(/(?:\?|&)ID=(\d+)/);
      if (idMatch) {
        const gid = parseInt(idMatch[1], 10);
        if (gid >= 2) {
          return gid;
        }
      }
    }
    const checkbox = row.querySelector('input[type="checkbox"][name="ID[]"]') as HTMLInputElement | null;
    if (checkbox?.value) {
      const gid = parseInt(checkbox.value, 10);
      if (gid >= 2) {
        return gid;
      }
    }
    return 0;
  };

  const addFromStringId = (
    stringId: string,
    groupId: number,
    managerGroups: Array<{ deptElementId: number; groupId: number }>,
    staffByDeptId: Record<number, number>
  ) => {
    const scopedManager = stringId.match(/^dept_manager_(\d+)$/);
    if (scopedManager) {
      const deptElementId = parseInt(scopedManager[1], 10);
      if (deptElementId > 0 && !managerGroups.some((g) => g.groupId === groupId)) {
        managerGroups.push({ deptElementId, groupId });
      }
      return;
    }
    const scopedStaff = stringId.match(/^dept_(\d+)$/);
    if (scopedStaff) {
      const deptElementId = parseInt(scopedStaff[1], 10);
      if (deptElementId > 0 && !staffByDeptId[deptElementId]) {
        staffByDeptId[deptElementId] = groupId;
      }
    }
  };

  const rows = Array.from(
    document.querySelectorAll(
      '.adm-list-table tbody tr, table.adm-list tbody tr, .main-grid-row, table#main-grid tbody tr'
    )
  );

  const managerGroups: Array<{ deptElementId: number; groupId: number }> = [];
  const staffByDeptId: Record<number, number> = {};
  const listGroupIds: number[] = [];
  const seenListIds = new Set<number>();

  for (const row of rows) {
    const text = row.textContent ?? '';
    const groupId = groupIdFromRow(row);
    if (groupId < 2) {
      continue;
    }
    if (!seenListIds.has(groupId)) {
      seenListIds.add(groupId);
      listGroupIds.push(groupId);
    }

    const managerMatch = text.match(/\bdept_manager_(\d+)\b/);
    if (managerMatch) {
      const deptElementId = parseInt(managerMatch[1], 10);
      if (deptElementId > 0) {
        addFromStringId(`dept_manager_${deptElementId}`, groupId, managerGroups, staffByDeptId);
      }
      continue;
    }

    const staffMatch = text.match(/\bdept_(\d+)\b/);
    if (staffMatch && !/\bdept_manager_\d+\b/.test(text)) {
      const deptElementId = parseInt(staffMatch[1], 10);
      if (deptElementId > 0) {
        addFromStringId(`dept_${deptElementId}`, groupId, managerGroups, staffByDeptId);
      }
      continue;
    }

    const ufMatch = text.match(/UF_DEPARTMENT=(\d+)/i);
    if (ufMatch) {
      const deptElementId = parseInt(ufMatch[1], 10);
      if (deptElementId > 0) {
        if (/Отв\.\s*по\s*подразделению/i.test(text)) {
          addFromStringId(`dept_manager_${deptElementId}`, groupId, managerGroups, staffByDeptId);
        } else if (/Отдел:/i.test(text) && !/Отв\./i.test(text)) {
          addFromStringId(`dept_${deptElementId}`, groupId, managerGroups, staffByDeptId);
        }
      }
    }
  }

  if (listGroupIds.length === 0) {
    for (const link of Array.from(document.querySelectorAll('a[href*="group_edit.php"]'))) {
      const href = link.getAttribute('href') ?? '';
      const idMatch = href.match(/(?:\?|&)ID=(\d+)/);
      const groupId = idMatch ? parseInt(idMatch[1], 10) : 0;
      if (groupId >= 2 && !seenListIds.has(groupId)) {
        seenListIds.add(groupId);
        listGroupIds.push(groupId);
      }
    }
  }

  managerGroups.sort((a, b) => a.deptElementId - b.deptElementId);
  listGroupIds.sort((a, b) => a - b);

  return { managerGroups, staffByDeptId, listGroupIds };
}

async function fetchGroupStringId(
  page: Page,
  site: string,
  groupId: number
): Promise<{ stringId: string; httpStatus: number; pageTitle: string; url: string }> {
  const url = `${site}/bitrix/admin/group_edit.php?lang=ru&ID=${groupId}`;
  const meta = await openPage(page, url);
  const stringId = await page
    .locator('input[name="STRING_ID"]')
    .first()
    .inputValue()
    .catch(() => '');
  return { stringId: stringId.trim(), httpStatus: meta.httpStatus, pageTitle: meta.pageTitle, url };
}

async function collectGroupAdminList(
  page: Page,
  listUrl: string
): Promise<{ parsed: ReturnType<typeof parseDeptGroupsFromDom>; meta: PageOpenMeta }> {
  const parsedPages: ReturnType<typeof parseDeptGroupsFromDom> = {
    managerGroups: [],
    staffByDeptId: {},
    listGroupIds: [],
  };
  const seenListIds = new Set<number>();
  let meta: PageOpenMeta = { url: listUrl, httpStatus: 0, pageTitle: '' };

  for (let pageNum = 1; pageNum <= 30; pageNum += 1) {
    const url =
      pageNum === 1 ? listUrl : `${listUrl}${listUrl.includes('?') ? '&' : '?'}PAGEN_1=${pageNum}`;
    const openMeta = await openPage(page, url);
    meta = openMeta;
    if (openMeta.httpStatus >= 400) {
      break;
    }

    const batch = await page.evaluate(parseDeptGroupsFromDom);
    for (const id of batch.listGroupIds) {
      if (!seenListIds.has(id)) {
        seenListIds.add(id);
        parsedPages.listGroupIds.push(id);
      }
    }
    for (const item of batch.managerGroups) {
      if (!parsedPages.managerGroups.some((g) => g.groupId === item.groupId)) {
        parsedPages.managerGroups.push(item);
      }
    }
    for (const [deptId, gid] of Object.entries(batch.staffByDeptId)) {
      const deptElementId = parseInt(deptId, 10);
      if (!parsedPages.staffByDeptId[deptElementId]) {
        parsedPages.staffByDeptId[deptElementId] = gid;
      }
    }

    const hasNext =
      (await page
        .locator('.adm-nav-pages-next:not(.adm-nav-pages-disabled), .main-grid-nav-next:not(.main-grid-nav-next-disabled)')
        .count()) > 0;
    if (!hasNext || batch.listGroupIds.length === 0) {
      break;
    }
  }

  parsedPages.managerGroups.sort((a, b) => a.deptElementId - b.deptElementId);
  parsedPages.listGroupIds.sort((a, b) => a - b);

  return { parsed: parsedPages, meta };
}

/**
 * Lists scoped dept_manager_<N> and dept_<N> groups via group_admin (ADMIN, read-only).
 */
export async function loadDeptGroupsCatalog(page: Page, site: string): Promise<DeptGroupsCatalog> {
  let parsed: ReturnType<typeof parseDeptGroupsFromDom> = {
    managerGroups: [],
    staffByDeptId: {},
    listGroupIds: [],
  };
  let meta: PageOpenMeta = { url: '', httpStatus: 0, pageTitle: '' };

  for (const listUrl of GROUP_ADMIN_FILTER_URLS(site, 'dept_')) {
    const collected = await collectGroupAdminList(page, listUrl);
    meta = collected.meta;
    parsed = collected.parsed;
    if (parsed.listGroupIds.length > 0 || parsed.managerGroups.length > 0) {
      break;
    }
    if (meta.httpStatus > 0 && meta.httpStatus < 400) {
      break;
    }
  }

  let groupEditLookups = 0;
  const classifiedGroupIds = new Set<number>([
    ...parsed.managerGroups.map((g) => g.groupId),
    ...Object.values(parsed.staffByDeptId),
  ]);

  for (const groupId of parsed.listGroupIds) {
    if (classifiedGroupIds.has(groupId)) {
      continue;
    }
    const info = await fetchGroupStringId(page, site, groupId);
    groupEditLookups += 1;
    if (info.httpStatus >= 400 || info.stringId === '') {
      continue;
    }
    applyStringIdToCatalog(info.stringId, groupId, parsed.managerGroups, parsed.staffByDeptId);
    classifiedGroupIds.add(groupId);
  }

  parsed.managerGroups.sort((a, b) => a.deptElementId - b.deptElementId);

  return {
    managerGroups: parsed.managerGroups,
    staffByDeptId: new Map(
      Object.entries(parsed.staffByDeptId).map(([k, v]) => [parseInt(k, 10), v])
    ),
    loadUrl: meta.url,
    httpStatus: meta.httpStatus,
    pageTitle: meta.pageTitle,
    listGroupIds: parsed.listGroupIds,
    groupEditLookups,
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
        `group_admin rows (ids): ${catalog.listGroupIds.length}, group_edit lookups: ${catalog.groupEditLookups}`,
        catalog.listGroupIds.length > 0
          ? `list group ids sample: ${catalog.listGroupIds.slice(0, 12).join(',')}${catalog.listGroupIds.length > 12 ? '…' : ''}`
          : 'list group ids sample: (empty list on group_admin)',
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