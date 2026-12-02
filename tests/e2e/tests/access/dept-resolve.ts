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

type UserAdminScan = {
  found: boolean;
  userRows: number;
  sampleUserIds: number[];
};

/** Page size for group_admin (tbl_user_group). */
const GROUP_ADMIN_PAGE_SIZE = 500;

/** Page size for user_admin (tbl_user). */
const USER_ADMIN_PAGE_SIZE = 500;

const MANAGER_NAME_FILTER = 'Отв. по подразделению';
const STAFF_NAME_FILTER = 'Отдел:';

export type UserAdminGroupFilterOptions = {
  /** When set, list should be 0 or 1 row (membership probe). */
  userId?: number;
  pageNum?: number;
};

/**
 * Bitrix user_admin group filter uses `find_group_id[]` (array). All URL variants are tried by callers.
 */
export function userAdminGroupFilterUrls(
  site: string,
  groupId: number,
  options: UserAdminGroupFilterOptions = {}
): string[] {
  const pageNum = options.pageNum ?? 1;
  const withPage = (base: string): string =>
    pageNum > 1 ? `${base}&PAGEN_1=${pageNum}` : base;

  const build = (useBracketFilter: boolean): string => {
    const params = new URLSearchParams({
      lang: 'ru',
      set_filter: 'Y',
      adm_filter_applied: '1',
      SIZEN_1: String(USER_ADMIN_PAGE_SIZE),
    });
    if (options.userId !== undefined && options.userId > 0) {
      params.set('find_id', String(options.userId));
    }
    if (useBracketFilter) {
      params.append('find_group_id[]', String(groupId));
    } else {
      params.set('find_group_id', String(groupId));
    }
    return `${site}/bitrix/admin/user_admin.php?${params.toString()}`;
  };

  const urls = [
    build(true),
    build(false),
    withPage(
      `${site}/bitrix/admin/user_admin.php?lang=ru&set_filter=Y&adm_filter_applied=1&SIZEN_1=${USER_ADMIN_PAGE_SIZE}${
        options.userId !== undefined && options.userId > 0 ? `&find_id=${options.userId}` : ''
      }&find_group_id%5B%5D=${groupId}`
    ),
    withPage(
      `${site}/bitrix/admin/user_admin.php?lang=ru&set_filter=Y&adm_filter_applied=1&SIZEN_1=${USER_ADMIN_PAGE_SIZE}${
        options.userId !== undefined && options.userId > 0 ? `&find_id=${options.userId}` : ''
      }&find_group_id[]=${groupId}`
    ),
  ];

  return [...new Set(urls)];
}

/** Colleague lookup: same group filter URLs (no find_id). */
export const USER_ADMIN_GROUP_FILTER_URLS = (site: string, groupId: number) =>
  userAdminGroupFilterUrls(site, groupId);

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

async function waitForUserAdminTable(page: Page): Promise<void> {
  await page
    .locator('.adm-list-table tbody tr, table.adm-list tbody tr, .main-grid-row, .adm-workarea')
    .first()
    .waitFor({ state: 'attached', timeout: 20_000 })
    .catch(() => undefined);
}

/** Self-contained for `page.evaluate()`. */
function scanUserAdminListDom(needleId: number): UserAdminScan {
  const idStr = String(needleId);
  const sampleUserIds: number[] = [];
  const seen = new Set<number>();

  const noteUserId = (uid: number) => {
    if (!Number.isFinite(uid) || uid < 1 || seen.has(uid)) {
      return;
    }
    seen.add(uid);
    if (sampleUserIds.length < 5) {
      sampleUserIds.push(uid);
    }
  };

  for (const input of Array.from(document.querySelectorAll('input[name="ID[]"]')) as HTMLInputElement[]) {
    const uid = parseInt(input.value, 10);
    if (uid > 0) {
      noteUserId(uid);
    }
    if (input.value === idStr) {
      return { found: true, userRows: Math.max(1, seen.size), sampleUserIds };
    }
  }

  for (const link of Array.from(document.querySelectorAll('a[href*="user_edit"]'))) {
    const href = link.getAttribute('href') ?? '';
    const match = href.match(/[?&](?:ID|id)=(\d+)/);
    if (!match) {
      continue;
    }
    const uid = parseInt(match[1], 10);
    noteUserId(uid);
    if (match[1] === idStr) {
      return { found: true, userRows: Math.max(1, seen.size), sampleUserIds };
    }
  }

  for (const row of Array.from(
    document.querySelectorAll('.adm-list-table tbody tr, table.adm-list tbody tr, .main-grid-row')
  )) {
    const idInput = row.querySelector(`input[name="ID[]"][value="${idStr}"]`);
    if (idInput) {
      noteUserId(needleId);
      return { found: true, userRows: Math.max(1, seen.size), sampleUserIds };
    }

    for (const cell of Array.from(row.querySelectorAll('td'))) {
      const cellText = (cell.textContent ?? '').trim();
      if (cellText === idStr) {
        noteUserId(needleId);
        return { found: true, userRows: Math.max(1, seen.size), sampleUserIds };
      }
      const cellLink = cell.querySelector('a[href*="user_edit"]');
      if (cellLink) {
        const href = cellLink.getAttribute('href') ?? '';
        const match = href.match(/[?&](?:ID|id)=(\d+)/);
        if (match && match[1] === idStr) {
          noteUserId(needleId);
          return { found: true, userRows: Math.max(1, seen.size), sampleUserIds };
        }
      }
    }
  }

  return {
    found: seen.has(needleId),
    userRows: seen.size,
    sampleUserIds,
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

/**
 * Whether userId appears in user_admin list filtered by group (+ optional find_id for 0/1 row).
 */
export async function isUserListedInGroup(
  page: Page,
  site: string,
  groupId: number,
  userId: number,
  options: { tryAllFilterUrls?: boolean } = {}
): Promise<{
  found: boolean;
  checkedUrl: string;
  httpStatus: number;
  pageTitle: string;
  userRows: number;
  sampleUserIds: number[];
}> {
  let lastMeta: PageOpenMeta = { url: '', httpStatus: 0, pageTitle: '' };
  let lastScan: UserAdminScan = { found: false, userRows: 0, sampleUserIds: [] };

  const allUrls = userAdminGroupFilterUrls(site, groupId, { userId });
  const filterUrls = options.tryAllFilterUrls === false ? allUrls.slice(0, 1) : allUrls;

  for (const listUrl of filterUrls) {
    const meta = await openPage(page, listUrl);
    lastMeta = meta;
    if (meta.httpStatus >= 400) {
      continue;
    }
    await waitForUserAdminTable(page);
    lastScan = await page.evaluate(scanUserAdminListDom, userId);
    if (lastScan.found) {
      return {
        found: true,
        checkedUrl: meta.url,
        httpStatus: meta.httpStatus,
        pageTitle: meta.pageTitle,
        userRows: lastScan.userRows,
        sampleUserIds: lastScan.sampleUserIds,
      };
    }
  }

  return {
    found: false,
    checkedUrl: lastMeta.url,
    httpStatus: lastMeta.httpStatus,
    pageTitle: lastMeta.pageTitle,
    userRows: lastScan.userRows,
    sampleUserIds: lastScan.sampleUserIds,
  };
}

/** One-shot user_admin by find_id; reads row text for scoped manager group hints if present. */
async function resolveManagerGroupFromUserAdminById(
  page: Page,
  site: string,
  managerId: number,
  managerCandidates: GroupAdminRow[]
): Promise<{
  groupId: number;
  url: string;
  httpStatus: number;
  rowText: string;
  userRows: number;
  sampleUserIds: number[];
}> {
  const params = new URLSearchParams({
    lang: 'ru',
    set_filter: 'Y',
    adm_filter_applied: '1',
    find_id: String(managerId),
    SIZEN_1: String(USER_ADMIN_PAGE_SIZE),
  });
  const url = `${site}/bitrix/admin/user_admin.php?${params.toString()}`;
  const meta = await openPage(page, url);
  if (meta.httpStatus >= 400) {
    return {
      groupId: 0,
      url: meta.url,
      httpStatus: meta.httpStatus,
      rowText: '',
      userRows: 0,
      sampleUserIds: [],
    };
  }

  await waitForUserAdminTable(page);

  const parsed = await page.evaluate(
    ({ needleId, candidateIds }) => {
      const idStr = String(needleId);
      const sampleUserIds: number[] = [];
      const seen = new Set<number>();
      const noteUserId = (uid: number) => {
        if (!Number.isFinite(uid) || uid < 1 || seen.has(uid)) {
          return;
        }
        seen.add(uid);
        if (sampleUserIds.length < 5) {
          sampleUserIds.push(uid);
        }
      };
      let found = false;
      for (const input of Array.from(document.querySelectorAll('input[name="ID[]"]')) as HTMLInputElement[]) {
        const uid = parseInt(input.value, 10);
        if (uid > 0) {
          noteUserId(uid);
        }
        if (input.value === idStr) {
          found = true;
        }
      }
      if (!found) {
        for (const link of Array.from(document.querySelectorAll('a[href*="user_edit"]'))) {
          const m = (link.getAttribute('href') ?? '').match(/[?&](?:ID|id)=(\d+)/);
          if (m) {
            noteUserId(parseInt(m[1], 10));
            if (m[1] === idStr) {
              found = true;
            }
          }
        }
      }

      const scan = { found, userRows: seen.size, sampleUserIds };
      if (!scan.found) {
        return { groupId: 0, rowText: '', userRows: scan.userRows, sampleUserIds: scan.sampleUserIds };
      }
      let rowText = '';
      for (const row of Array.from(
        document.querySelectorAll('.adm-list-table tbody tr, table.adm-list tbody tr')
      )) {
        const hit =
          row.querySelector(`input[name="ID[]"][value="${idStr}"]`) ??
          Array.from(row.querySelectorAll('a[href*="user_edit"]')).find((link) => {
            const m = (link.getAttribute('href') ?? '').match(/[?&](?:ID|id)=(\d+)/);
            return m?.[1] === idStr;
          });
        if (hit) {
          rowText = (row.textContent ?? '').replace(/\s+/g, ' ').trim();
          break;
        }
      }

      const deptManagerMatch = rowText.match(/dept_manager_(\d+)/);
      if (deptManagerMatch) {
        const needle = `dept_manager_${deptManagerMatch[1]}`;
        for (const link of Array.from(document.querySelectorAll('a[href*="group_edit"]'))) {
          const m = (link.getAttribute('href') ?? '').match(/[?&]ID=(\d+)/);
          const gid = m ? parseInt(m[1], 10) : 0;
          if (gid > 0 && candidateIds.includes(gid)) {
            return { groupId: gid, rowText, userRows: scan.userRows, sampleUserIds: scan.sampleUserIds };
          }
        }
      }

      for (const cid of candidateIds) {
        if (new RegExp(`\\b${cid}\\b`).test(rowText) && /Отв\.\s*по\s*подразделению/i.test(rowText)) {
          return { groupId: cid, rowText: rowText.slice(0, 200), userRows: scan.userRows, sampleUserIds: scan.sampleUserIds };
        }
      }

      return { groupId: 0, rowText: rowText.slice(0, 200), userRows: scan.userRows, sampleUserIds: scan.sampleUserIds };
    },
    { needleId: managerId, candidateIds: managerCandidates.map((c) => c.groupId) }
  );

  return {
    groupId: parsed.groupId,
    url: meta.url,
    httpStatus: meta.httpStatus,
    rowText: parsed.rowText,
    userRows: parsed.userRows,
    sampleUserIds: parsed.sampleUserIds,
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

function formatMembershipProbe(
  c: {
    groupId: number;
    name: string;
    listed: boolean;
    userAdminUrl: string;
    httpStatus: number;
    userRows: number;
    sampleUserIds: number[];
  },
  includeSamples: boolean
): string {
  const base = `group ${c.groupId} "${c.name.slice(0, 40)}": listed=${c.listed}, user_rows=${c.userRows}, url=${c.userAdminUrl}, HTTP ${c.httpStatus}`;
  if (!includeSamples) {
    return base;
  }
  const sample =
    c.sampleUserIds.length > 0 ? c.sampleUserIds.join(',') : '(none)';
  return `${base}, user_ids sample: ${sample}`;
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
    userRows: number;
    sampleUserIds: number[];
  }> = [];

  let matchedDeptId = 0;
  let matchedManagerGroupId = 0;
  let matchedManagerName = '';
  let groupEditLookups = 0;
  let lastUserAdminMeta: PageOpenMeta = { url: '', httpStatus: 0, pageTitle: '' };
  let userAdminByIdProbe = '';

  const managerCandidates = managerList.rows.filter(
    (row) => row.groupId !== globalDeptManagerGroupId
  );

  const managerNameById = new Map(managerCandidates.map((row) => [row.groupId, row.name]));

  const tryAdoptManagerGroup = async (groupId: number): Promise<boolean> => {
    const managerString = await fetchGroupStringId(page, site, groupId);
    groupEditLookups += 1;
    const deptId = deptIdFromManagerStringId(managerString.stringId);
    if (deptId < 1) {
      return false;
    }
    matchedDeptId = deptId;
    matchedManagerGroupId = groupId;
    matchedManagerName = managerNameById.get(groupId) ?? `(group ${groupId})`;
    return true;
  };

  let userEditProbe = '';

  const userEditGroups = await listScopedManagerGroupIdsFromUserEdit(
    page,
    site,
    managerId,
    globalDeptManagerGroupId
  );
  userEditProbe = `user_edit groups tab: url=${userEditGroups.url}, HTTP ${userEditGroups.httpStatus}, scoped manager group ids=${userEditGroups.groupIds.length > 0 ? userEditGroups.groupIds.join(',') : '(none)'}`;

  for (const groupId of userEditGroups.groupIds) {
    checkedManagerGroups.push({
      groupId,
      name: managerNameById.get(groupId) ?? `(group ${groupId})`,
      listed: true,
      userAdminUrl: userEditGroups.url,
      httpStatus: userEditGroups.httpStatus,
      userRows: 1,
      sampleUserIds: [managerId],
    });
    if (await tryAdoptManagerGroup(groupId)) {
      break;
    }
  }

  const byId = await resolveManagerGroupFromUserAdminById(page, site, managerId, managerCandidates);
  userAdminByIdProbe = `user_admin find_id=${managerId}: url=${byId.url}, HTTP ${byId.httpStatus}, user_rows=${byId.userRows}, user_ids sample: ${byId.sampleUserIds.length > 0 ? byId.sampleUserIds.join(',') : '(none)'}${byId.rowText ? `, row: "${byId.rowText.slice(0, 120)}"` : ''}${byId.groupId > 0 ? `, hinted group ${byId.groupId}` : ''}`;

  if (matchedDeptId < 1 && byId.groupId > 0 && (await tryAdoptManagerGroup(byId.groupId))) {
    checkedManagerGroups.push({
      groupId: byId.groupId,
      name: managerNameById.get(byId.groupId) ?? `(group ${byId.groupId})`,
      listed: true,
      userAdminUrl: byId.url,
      httpStatus: byId.httpStatus,
      userRows: byId.userRows,
      sampleUserIds: byId.sampleUserIds,
    });
  }

  if (matchedDeptId < 1) {
    let diagnosisProbes = 0;
    for (const row of managerCandidates) {
      const tryAllUrls = diagnosisProbes < 2;
      diagnosisProbes += 1;
      const membership = await isUserListedInGroup(page, site, row.groupId, managerId, {
        tryAllFilterUrls: tryAllUrls,
      });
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
        userRows: membership.userRows,
        sampleUserIds: membership.sampleUserIds,
      });

      if (membership.found && (await tryAdoptManagerGroup(row.groupId))) {
        break;
      }
      if (matchedDeptId > 0) {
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
      .map((c, index) => formatMembershipProbe(c, index < 3))
      .join('; ');

    throw new Error(
      [
        `${errorPrefix}: cannot resolve scoped dept for manager user ${managerId}`,
        `manager group_admin (find_name=${MANAGER_NAME_FILTER}): url=${managerList.loadUrl}, HTTP ${managerList.httpStatus}, title="${managerList.pageTitle}"`,
        `manager rows=${managerList.rows.length} (candidates excl. global ${managerCandidates.length}), names sample: ${sampleNames(managerCandidates.length > 0 ? managerCandidates : managerList.rows)}`,
        userEditProbe,
        userAdminByIdProbe,
        checkedManagerGroups.length > 0
          ? `checked via user_admin: ${checkedSummary}`
          : 'checked via user_admin: (no membership probes)',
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