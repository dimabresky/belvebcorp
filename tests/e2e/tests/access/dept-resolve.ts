import type { Page, Response } from '@playwright/test';

export type ManagerDeptContext = {
  deptElementId: number;
  staffGroupId: number;
};

/** One row from group_admin (ID + visible name only; STRING_ID is not on the list). */
export type GroupAdminRow = {
  groupId: number;
  name: string;
};

type PageOpenMeta = {
  url: string;
  httpStatus: number;
  pageTitle: string;
};

/** Page size for group_admin (tbl_user_group). */
const GROUP_ADMIN_PAGE_SIZE = 500;

/** Page size for user_admin (tbl_user). */
const USER_ADMIN_PAGE_SIZE = 500;

const MANAGER_NAME_FILTER = 'Отв. по подразделению';
const STAFF_NAME_FILTER = 'Отдел:';

function userAdminListUrl(site: string, groupId: number, pageNum: number, useBracketFilter: boolean): string {
  const params = new URLSearchParams({
    lang: 'ru',
    set_filter: 'Y',
    adm_filter_applied: '1',
    SIZEN_1: String(USER_ADMIN_PAGE_SIZE),
  });
  if (useBracketFilter) {
    params.append('find_group_id[]', String(groupId));
  } else {
    params.set('find_group_id', String(groupId));
  }
  if (pageNum > 1) {
    params.set('PAGEN_1', String(pageNum));
  }
  return `${site}/bitrix/admin/user_admin.php?${params.toString()}`;
}

export const USER_ADMIN_GROUP_FILTER_URLS = (site: string, groupId: number) => [
  userAdminListUrl(site, groupId, 1, true),
  userAdminListUrl(site, groupId, 1, false),
  `${site}/bitrix/admin/user_admin.php?lang=ru&find_group_id%5B%5D=${groupId}&set_filter=Y&adm_filter_applied=1&SIZEN_1=${USER_ADMIN_PAGE_SIZE}`,
  `${site}/bitrix/admin/user_admin.php?lang=ru&find_group_id=${groupId}&set_filter=Y&adm_filter_applied=1&SIZEN_1=${USER_ADMIN_PAGE_SIZE}`,
];

function groupAdminListUrl(site: string, findName: string, pageNum: number): string {
  const params = new URLSearchParams({
    lang: 'ru',
    set_filter: 'Y',
    adm_filter_applied: '1',
    find_name: findName,
    SIZEN_1: String(GROUP_ADMIN_PAGE_SIZE),
  });
  if (pageNum > 1) {
    params.set('PAGEN_1', String(pageNum));
  }
  return `${site}/bitrix/admin/group_admin.php?${params.toString()}`;
}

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

/** Self-contained for `page.evaluate()`. */
function parseGroupAdminRowsFromDom(): { rows: GroupAdminRow[] } {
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

  const normalizeRowText = (value: string): string => value.replace(/\s+/g, ' ').trim();

  const nameFromRow = (row: Element, groupId: number): string => {
    const byIdSelector = `input[name="FIELDS[${groupId}][NAME]"]`;
    const fieldById = row.querySelector(byIdSelector) as HTMLInputElement | null;
    if (fieldById?.value?.trim()) {
      return normalizeRowText(fieldById.value);
    }

    const fieldInputs = Array.from(
      row.querySelectorAll('input[name^="FIELDS["][name$="[NAME]"]')
    ) as HTMLInputElement[];
    for (const input of fieldInputs) {
      const value = normalizeRowText(input.value ?? '');
      if (value.length > 0) {
        return value;
      }
    }

    for (const link of Array.from(row.querySelectorAll('a[href*="group_edit.php"]'))) {
      const text = normalizeRowText(link.textContent ?? '');
      if (text.length > 0 && !/^\d+$/.test(text)) {
        return text;
      }
    }

    const flat = normalizeRowText(row.textContent ?? '');
    const managerTitle = flat.match(/Отв\.\s*по\s*подразделению:\s*.+?(?=\s{2,}\d|\s+Да\s|\s+Нет\s|$)/u);
    if (managerTitle) {
      return normalizeRowText(managerTitle[0]);
    }
    const staffTitle = flat.match(/Отдел:\s*.+?(?=\s{2,}\d|\s+Да\s|\s+Нет\s|$)/u);
    if (staffTitle) {
      return normalizeRowText(staffTitle[0]);
    }

    const cells = Array.from(row.querySelectorAll('td'));
    let best = '';
    for (const cell of cells) {
      const text = normalizeRowText(cell.textContent ?? '');
      if (text.length < 3 || /^\d+$/.test(text)) {
        continue;
      }
      if (/^\d{2}\.\d{2}\.\d{4}/.test(text)) {
        continue;
      }
      if (text.length > best.length) {
        best = text;
      }
    }
    return best;
  };

  const tableRows = Array.from(
    document.querySelectorAll(
      '.adm-list-table tbody tr, table.adm-list tbody tr, .main-grid-row, table#main-grid tbody tr'
    )
  );

  const rows: GroupAdminRow[] = [];
  const seen = new Set<number>();

  for (const row of tableRows) {
    const groupId = groupIdFromRow(row);
    if (groupId < 2 || seen.has(groupId)) {
      continue;
    }
    seen.add(groupId);
    rows.push({ groupId, name: nameFromRow(row, groupId) });
  }

  rows.sort((a, b) => a.groupId - b.groupId);
  return { rows };
}

/**
 * group_admin with find_name (read-only ADMIN). Returns ID + NAME per row, all pages.
 */
export async function listGroupsByNameFilter(
  page: Page,
  site: string,
  findName: string
): Promise<{ rows: GroupAdminRow[]; loadUrl: string; httpStatus: number; pageTitle: string }> {
  const merged: GroupAdminRow[] = [];
  const seen = new Set<number>();
  let meta: PageOpenMeta = { url: '', httpStatus: 0, pageTitle: '' };

  for (let pageNum = 1; pageNum <= 40; pageNum += 1) {
    const url = groupAdminListUrl(site, findName, pageNum);
    const openMeta = await openPage(page, url);
    meta = openMeta;
    if (openMeta.httpStatus >= 400) {
      break;
    }

    const batch = await page.evaluate(parseGroupAdminRowsFromDom);
    for (const row of batch.rows) {
      if (!seen.has(row.groupId)) {
        seen.add(row.groupId);
        merged.push(row);
      }
    }

    const hasNext =
      (await page
        .locator('.adm-nav-pages-next:not(.adm-nav-pages-disabled), .main-grid-nav-next:not(.main-grid-nav-next-disabled)')
        .count()) > 0;
    if (!hasNext || batch.rows.length === 0) {
      break;
    }
  }

  return {
    rows: merged,
    loadUrl: meta.url,
    httpStatus: meta.httpStatus,
    pageTitle: meta.pageTitle,
  };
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

function deptIdFromManagerStringId(stringId: string): number {
  const m = stringId.match(/^dept_manager_(\d+)$/);
  return m ? parseInt(m[1], 10) : 0;
}

function pairedStaffGroupName(managerGroupName: string): string {
  return managerGroupName.replace(/^Отв\.\s*по\s*подразделению:\s*/iu, `${STAFF_NAME_FILTER} `);
}

function sampleNames(rows: GroupAdminRow[], limit = 4): string {
  if (rows.length === 0) {
    return '(none)';
  }
  return rows
    .slice(0, limit)
    .map((r) => `${r.groupId}:"${r.name.slice(0, 60)}"`)
    .join('; ');
}

/** Self-contained for `page.evaluate()`. */
function userIdListedInAdminDom(needleId: number): boolean {
  const idStr = String(needleId);

  for (const link of Array.from(document.querySelectorAll('a[href*="user_edit"]'))) {
    const href = link.getAttribute('href') ?? '';
    const match = href.match(/[?&](?:ID|id)=(\d+)/);
    if (match && match[1] === idStr) {
      return true;
    }
  }

  for (const row of Array.from(
    document.querySelectorAll('.adm-list-table tbody tr, table.adm-list tbody tr, .main-grid-row')
  )) {
    const rowText = row.textContent ?? '';
    if (!new RegExp(`\\b${idStr}\\b`).test(rowText)) {
      continue;
    }
    if (row.querySelector('a[href*="user_edit"]')) {
      return true;
    }
  }

  return false;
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
  let lastMeta: PageOpenMeta = { url: '', httpStatus: 0, pageTitle: '' };

  const filterUrls = USER_ADMIN_GROUP_FILTER_URLS(site, groupId);

  for (let urlIndex = 0; urlIndex < filterUrls.length; urlIndex += 1) {
    const baseUrl = filterUrls[urlIndex];

    for (let pageNum = 1; pageNum <= 20; pageNum += 1) {
      const listUrl =
        pageNum === 1
          ? baseUrl
          : `${baseUrl}${baseUrl.includes('?') ? '&' : '?'}PAGEN_1=${pageNum}`;

      const meta = await openPage(page, listUrl);
      lastMeta = meta;
      if (meta.httpStatus >= 400) {
        break;
      }

      await page
        .locator('.adm-list-table, table.adm-list, .main-grid-wrapper, .adm-workarea')
        .first()
        .waitFor({ state: 'visible', timeout: 15_000 })
        .catch(() => undefined);

      const found = await page.evaluate((needle) => userIdListedInAdminDom(needle), userId);
      if (found) {
        return { found: true, checkedUrl: meta.url, httpStatus: meta.httpStatus, pageTitle: meta.pageTitle };
      }

      const hasNext =
        (await page
          .locator('.adm-nav-pages-next:not(.adm-nav-pages-disabled), .main-grid-nav-next:not(.main-grid-nav-next-disabled)')
          .count()) > 0;
      if (!hasNext) {
        break;
      }
    }
  }

  return {
    found: false,
    checkedUrl: lastMeta.url,
    httpStatus: lastMeta.httpStatus,
    pageTitle: lastMeta.pageTitle,
  };
}

/**
 * Scoped dept_manager group ids from user_edit → «Группы» (read-only ADMIN); tab is opened via query param.
 */
async function listScopedManagerGroupIdsFromUserEdit(
  page: Page,
  site: string,
  managerId: number,
  globalDeptManagerGroupId: number
): Promise<{ groupIds: number[]; url: string; httpStatus: number; pageTitle: string }> {
  const url = `${site}/bitrix/admin/user_edit.php?lang=ru&ID=${managerId}&tabControl_active_tab=edit2`;
  const meta = await openPage(page, url);

  if (meta.httpStatus >= 400) {
    return { groupIds: [], url: meta.url, httpStatus: meta.httpStatus, pageTitle: meta.pageTitle };
  }

  await page
    .locator('input[name^="GROUP_ID_ACT_"], input[name="GROUP_ID[]"]')
    .first()
    .waitFor({ state: 'attached', timeout: 20_000 })
    .catch(() => undefined);

  const groupIds = await page.evaluate(
    ({ globalGid, managerLabelReSource }) => {
      const managerLabelRe = new RegExp(managerLabelReSource, 'i');
      const collected = new Set<number>();

      const actBoxes = Array.from(
        document.querySelectorAll('input[type="checkbox"][name^="GROUP_ID_ACT_"]:checked')
      ) as HTMLInputElement[];

      for (const box of actBoxes) {
        const row = box.closest('tr');
        const hidden = row?.querySelector(
          'input[type="hidden"][name^="GROUP_ID_"]'
        ) as HTMLInputElement | null;
        const gid = parseInt(hidden?.value ?? '0', 10);
        if (gid < 2 || gid === globalGid) {
          continue;
        }
        const text = row?.textContent ?? '';
        if (managerLabelRe.test(text)) {
          collected.add(gid);
        }
      }

      const legacyBoxes = Array.from(
        document.querySelectorAll('input[type="checkbox"][name="GROUP_ID[]"]:checked')
      ) as HTMLInputElement[];
      for (const box of legacyBoxes) {
        const gid = parseInt(box.value, 10);
        if (gid < 2 || gid === globalGid) {
          continue;
        }
        const row = box.closest('tr') ?? box.parentElement;
        const text = row?.textContent ?? '';
        if (managerLabelRe.test(text)) {
          collected.add(gid);
        }
      }

      return Array.from(collected).sort((a, b) => a - b);
    },
    { globalGid: globalDeptManagerGroupId, managerLabelReSource: 'Отв\\.\\s*по\\s*подразделению' }
  );

  return {
    groupIds,
    url: meta.url,
    httpStatus: meta.httpStatus,
    pageTitle: meta.pageTitle,
  };
}

async function resolveStaffGroupIdForDept(
  page: Page,
  site: string,
  deptElementId: number,
  managerGroupName: string,
  staffRows: GroupAdminRow[]
): Promise<{ staffGroupId: number; groupEditLookups: number }> {
  const targetStringId = `dept_${deptElementId}`;
  const pairedName = pairedStaffGroupName(managerGroupName);

  const byName = staffRows.find((r) => r.name === pairedName || r.name.trim() === pairedName.trim());
  if (byName) {
    const verified = await fetchGroupStringId(page, site, byName.groupId);
    if (verified.stringId === targetStringId) {
      return { staffGroupId: byName.groupId, groupEditLookups: 1 };
    }
  }

  let lookups = byName ? 1 : 0;
  for (const row of staffRows) {
    if (byName && row.groupId === byName.groupId) {
      continue;
    }
    const info = await fetchGroupStringId(page, site, row.groupId);
    lookups += 1;
    if (info.stringId === targetStringId) {
      return { staffGroupId: row.groupId, groupEditLookups: lookups };
    }
  }

  return { staffGroupId: 0, groupEditLookups: lookups };
}

/**
 * Resolves dept element id and staff group dept_<ID> for a DEPT_MANAGER test account
 * (group_admin by name + minimal group_edit, no user_edit groups tab).
 */
export async function resolveManagerDeptContext(
  page: Page,
  site: string,
  managerId: number,
  globalDeptManagerGroupId: number,
  errorPrefix: string
): Promise<ManagerDeptContext> {
  const managerList = await listGroupsByNameFilter(page, site, MANAGER_NAME_FILTER);

  const checkedManagerGroups: Array<{
    groupId: number;
    name: string;
    listed: boolean;
    userAdminUrl: string;
    httpStatus: number;
  }> = [];

  let matchedDeptId = 0;
  let matchedManagerGroupId = 0;
  let matchedManagerName = '';
  let groupEditLookups = 0;
  let lastUserAdminMeta: PageOpenMeta = { url: '', httpStatus: 0, pageTitle: '' };

  const managerCandidates = managerList.rows.filter(
    (row) => row.groupId !== globalDeptManagerGroupId
  );

  const managerNameById = new Map(managerCandidates.map((row) => [row.groupId, row.name]));

  const userEditGroups = await listScopedManagerGroupIdsFromUserEdit(
    page,
    site,
    managerId,
    globalDeptManagerGroupId
  );

  for (const groupId of userEditGroups.groupIds) {
    const managerString = await fetchGroupStringId(page, site, groupId);
    groupEditLookups += 1;
    const deptId = deptIdFromManagerStringId(managerString.stringId);
    checkedManagerGroups.push({
      groupId,
      name: managerNameById.get(groupId) ?? `(group ${groupId})`,
      listed: true,
      userAdminUrl: userEditGroups.url,
      httpStatus: userEditGroups.httpStatus,
    });
    if (deptId > 0) {
      matchedDeptId = deptId;
      matchedManagerGroupId = groupId;
      matchedManagerName = managerNameById.get(groupId) ?? `(group ${groupId})`;
      break;
    }
  }

  if (matchedDeptId < 1) {
    for (const row of managerCandidates) {
      const membership = await isUserListedInGroup(page, site, row.groupId, managerId);
      lastUserAdminMeta = {
        url: membership.checkedUrl,
        httpStatus: membership.httpStatus,
        pageTitle: membership.pageTitle,
      };
      checkedManagerGroups.push({
        groupId: row.groupId,
        name: row.name,
        listed: membership.found,
        userAdminUrl: membership.checkedUrl,
        httpStatus: membership.httpStatus,
      });

      if (!membership.found) {
        continue;
      }

      const managerString = await fetchGroupStringId(page, site, row.groupId);
      groupEditLookups += 1;
      const deptId = deptIdFromManagerStringId(managerString.stringId);
      if (deptId > 0) {
        matchedDeptId = deptId;
        matchedManagerGroupId = row.groupId;
        matchedManagerName = row.name;
        break;
      }
    }
  }

  let staffGroupId = 0;
  let staffListRows = 0;
  let staffSampleNames = '(not loaded)';

  if (matchedDeptId > 0) {
    const staffList = await listGroupsByNameFilter(page, site, STAFF_NAME_FILTER);
    staffListRows = staffList.rows.length;
    staffSampleNames = sampleNames(staffList.rows);
    const staffResolved = await resolveStaffGroupIdForDept(
      page,
      site,
      matchedDeptId,
      matchedManagerName,
      staffList.rows
    );
    staffGroupId = staffResolved.staffGroupId;
    groupEditLookups += staffResolved.groupEditLookups;
  }

  if (matchedDeptId < 1 || staffGroupId < 1) {
    const checkedSummary = checkedManagerGroups
      .map(
        (c) =>
          `group ${c.groupId} "${c.name.slice(0, 40)}": listed=${c.listed}, url=${c.userAdminUrl}, HTTP ${c.httpStatus}`
      )
      .join('; ');

    throw new Error(
      [
        `${errorPrefix}: cannot resolve scoped dept for manager user ${managerId}`,
        `manager group_admin (find_name=${MANAGER_NAME_FILTER}): url=${managerList.loadUrl}, HTTP ${managerList.httpStatus}, title="${managerList.pageTitle}"`,
        `manager rows=${managerList.rows.length} (candidates excl. global ${managerCandidates.length}), names sample: ${sampleNames(managerCandidates.length > 0 ? managerCandidates : managerList.rows)}`,
        userEditGroups.groupIds.length > 0
          ? `user_edit groups tab: url=${userEditGroups.url}, HTTP ${userEditGroups.httpStatus}, scoped manager group ids=${userEditGroups.groupIds.join(',')}`
          : `user_edit groups tab: url=${userEditGroups.url}, HTTP ${userEditGroups.httpStatus}, scoped manager groups=(none visible)`,
        checkedManagerGroups.length > 0
          ? `checked scoped groups: ${checkedSummary}`
          : 'checked scoped groups: (none matched dept_manager_<ID>)',
        lastUserAdminMeta.url
          ? `last user_admin: url=${lastUserAdminMeta.url}, HTTP ${lastUserAdminMeta.httpStatus}, title="${lastUserAdminMeta.pageTitle}"`
          : '',
        `group_edit lookups: ${groupEditLookups}`,
        matchedDeptId > 0
          ? `staff group_admin (find_name=${STAFF_NAME_FILTER}): rows=${staffListRows}, names sample: ${staffSampleNames}`
          : '',
        matchedDeptId > 0 && staffGroupId < 1
          ? `manager matched dept_manager_${matchedDeptId} (group ${matchedManagerGroupId}) but dept_${matchedDeptId} staff group not found among «Отдел:»`
          : 'need manager in scoped dept_manager_<ID> group and matching dept_<ID> on dev',
      ]
        .filter(Boolean)
        .join(' | ')
    );
  }

  return { deptElementId: matchedDeptId, staffGroupId };
}

/**
 * Staff «Отдел:» rows from group_admin (STRING_ID resolved lazily in callers).
 */
export async function listStaffDeptGroupRows(
  page: Page,
  site: string
): Promise<{ rows: GroupAdminRow[]; loadUrl: string; httpStatus: number; pageTitle: string }> {
  const staffList = await listGroupsByNameFilter(page, site, STAFF_NAME_FILTER);
  return {
    rows: staffList.rows,
    loadUrl: staffList.loadUrl,
    httpStatus: staffList.httpStatus,
    pageTitle: staffList.pageTitle,
  };
}

/** Resolve dept_<ID> group id for another department (one group_edit). */
export async function resolveStaffGroupStringId(
  page: Page,
  site: string,
  groupId: number
): Promise<{ stringId: string; deptElementId: number }> {
  const info = await fetchGroupStringId(page, site, groupId);
  const m = info.stringId.match(/^dept_(\d+)$/);
  return {
    stringId: info.stringId,
    deptElementId: m ? parseInt(m[1], 10) : 0,
  };
}