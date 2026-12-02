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
export const USER_ADMIN_PAGE_SIZE = 500;

const MANAGER_NAME_FILTER = 'Отв. по подразделению';
const STAFF_NAME_FILTER = 'Отдел:';

const RESOLVER_BUDGET_MS = 240_000;
const MAX_FALLBACK_MEMBERSHIP_PROBES = 5;
const MAX_ALIEN_STAFF_CANDIDATES = 5;

export const alienStaffCandidateLimit = MAX_ALIEN_STAFF_CANDIDATES;

class DeptResolverBudget {
  readonly startedAt = Date.now();
  pageLoads = 0;
  lastUrl = '';

  constructor(
    readonly phase: string,
    readonly limitMs = RESOLVER_BUDGET_MS
  ) {}

  tick(url: string, operation: string): void {
    this.assert(operation);
    this.pageLoads += 1;
    this.lastUrl = url;
  }

  assert(operation: string): void {
    const elapsed = Date.now() - this.startedAt;
    if (elapsed >= this.limitMs) {
      throw new Error(
        `DEPT_RESOLVER_BUDGET: exceeded ${this.limitMs}ms at ${operation} (phase=${this.phase}, elapsed=${elapsed}ms, page_loads=${this.pageLoads}, last_url=${this.lastUrl || '(none)'})`
      );
    }
  }

  snapshot(): string {
    return `elapsed=${Date.now() - this.startedAt}ms, page_loads=${this.pageLoads}, last_url=${this.lastUrl || '(none)'}`;
  }
}

let activeResolverBudget: DeptResolverBudget | null = null;

export function beginDeptResolverBudget(phase: string, limitMs = RESOLVER_BUDGET_MS): void {
  activeResolverBudget = new DeptResolverBudget(phase, limitMs);
}

export function endDeptResolverBudget(): void {
  activeResolverBudget = null;
}

export function assertDeptResolverBudget(operation: string): void {
  activeResolverBudget?.assert(operation);
}

export type CheckedUserGroup = {
  groupId: number;
  label: string;
};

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

async function openPage(page: Page, url: string, operation = 'openPage'): Promise<PageOpenMeta> {
  activeResolverBudget?.tick(url, operation);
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

function userAdminUrlWithPage(listUrl: string, pageNum: number): string {
  const url = new URL(listUrl);
  if (pageNum > 1) {
    url.searchParams.set('PAGEN_1', String(pageNum));
  } else {
    url.searchParams.delete('PAGEN_1');
  }
  return url.toString();
}

/** All user ids from user_admin list URL, every page (within resolver budget). */
export async function collectPaginatedUserAdminIds(
  page: Page,
  firstPageUrl: string
): Promise<{ userIds: number[]; pageCount: number }> {
  const merged: number[] = [];
  const seen = new Set<number>();
  let pageCount = 0;

  for (let pageNum = 1; pageNum <= 40; pageNum += 1) {
    activeResolverBudget?.assert('collectPaginatedUserAdminIds');
    const url = userAdminUrlWithPage(firstPageUrl, pageNum);
    await openPage(page, url, 'user_admin paginated');
    await waitForUserAdminTable(page);
    const batch = await page.evaluate(collectUserIdsFromUserAdminDom);
    pageCount = pageNum;
    for (const uid of batch.userIds) {
      if (!seen.has(uid)) {
        seen.add(uid);
        merged.push(uid);
      }
    }

    const hasNext =
      (await page
        .locator(
          '.adm-nav-pages-next:not(.adm-nav-pages-disabled), .main-grid-nav-next:not(.main-grid-nav-next-disabled)'
        )
        .count()) > 0;
    if (!hasNext || batch.userRows === 0) {
      break;
    }
  }

  return { userIds: merged, pageCount };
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
function collectUserIdsFromUserAdminDom(): { userRows: number; userIds: number[]; sampleUserIds: number[] } {
  const userIds: number[] = [];
  const sampleUserIds: number[] = [];
  const seen = new Set<number>();
  const note = (uid: number) => {
    if (!Number.isFinite(uid) || uid < 2 || seen.has(uid)) {
      return;
    }
    seen.add(uid);
    userIds.push(uid);
    if (sampleUserIds.length < 8) {
      sampleUserIds.push(uid);
    }
  };

  for (const input of Array.from(document.querySelectorAll('input[name="ID[]"]')) as HTMLInputElement[]) {
    note(parseInt(input.value, 10));
  }
  for (const link of Array.from(document.querySelectorAll('a[href*="user_edit"]'))) {
    const m = (link.getAttribute('href') ?? '').match(/[?&](?:ID|id)=(\d+)/);
    if (m) {
      note(parseInt(m[1], 10));
    }
  }

  return { userRows: userIds.length, userIds, sampleUserIds };
}

/** Self-contained for `page.evaluate()`. */
function readUserAdminGroupFilterStateDom(expectedGroupId: number): {
  admFilterApplied: boolean;
  selectedGroupIds: number[];
} {
  const selectedGroupIds: number[] = [];
  const admFilterApplied =
    (document.querySelector('input[name="adm_filter_applied"]') as HTMLInputElement | null)?.value === '1' ||
    (document.querySelector('input[name="set_filter"]') as HTMLInputElement | null)?.value === 'Y';

  for (const select of Array.from(document.querySelectorAll('select[name="find_group_id[]"]'))) {
    for (const opt of Array.from(select.querySelectorAll('option'))) {
      if (opt.selected) {
        const gid = parseInt(opt.value, 10);
        if (gid > 0) {
          selectedGroupIds.push(gid);
        }
      }
    }
  }

  for (const input of Array.from(
    document.querySelectorAll('input[name="find_group_id[]"], input[name^="find_group_id"]')
  ) as HTMLInputElement[]) {
    const gid = parseInt(input.value, 10);
    if (gid > 0) {
      selectedGroupIds.push(gid);
    }
  }

  const findGroupScalar = (document.querySelector('input[name="find_group_id"]') as HTMLInputElement | null)?.value;
  if (findGroupScalar) {
    const gid = parseInt(findGroupScalar, 10);
    if (gid > 0) {
      selectedGroupIds.push(gid);
    }
  }

  if (selectedGroupIds.length === 0 && expectedGroupId > 0) {
    const url = window.location.href;
    const bracket = url.match(/find_group_id(?:%5B%5D|\[\])=(\d+)/i);
    const scalar = url.match(/[?&]find_group_id=(\d+)/i);
    const fromUrl = bracket?.[1] ?? scalar?.[1];
    if (fromUrl) {
      selectedGroupIds.push(parseInt(fromUrl, 10));
    }
  }

  return { admFilterApplied, selectedGroupIds: [...new Set(selectedGroupIds)] };
}

export type StaffGroupUserListResult = {
  userIds: number[];
  userRows: number;
  sampleUserIds: number[];
  checkedUrl: string;
  filterLikelyApplied: boolean;
  diagnostic: string;
};

/**
 * Loads user ids from user_admin with group filter; verifies filter vs baseline and membership on user_edit.
 */
export async function loadStaffGroupUserIds(
  page: Page,
  site: string,
  staffGroupId: number,
  excludeIds: number[] = [],
  options: { verifyMembership?: boolean; maxUsers?: number } = {}
): Promise<StaffGroupUserListResult> {
  const exclude = new Set(excludeIds);
  const maxUsers = options.maxUsers ?? 40;
  const verifyMembership = options.verifyMembership ?? true;

  const baselineUrl = `${site}/bitrix/admin/user_admin.php?lang=ru&SIZEN_1=12`;
  activeResolverBudget?.assert('loadStaffGroupUserIds');
  await openPage(page, baselineUrl, 'user_admin baseline');
  await waitForUserAdminTable(page);
  const baseline = await page.evaluate(collectUserIdsFromUserAdminDom);

  let lastDiagnostic = '';
  const filterUrls = userAdminGroupFilterUrls(site, staffGroupId);

  for (const listUrl of filterUrls) {
    activeResolverBudget?.assert('loadStaffGroupUserIds filtered');
    const meta = await openPage(page, listUrl, 'user_admin group filter');
    if (meta.httpStatus >= 400) {
      lastDiagnostic = `HTTP ${meta.httpStatus} url=${meta.url}`;
      continue;
    }
    await waitForUserAdminTable(page);

    const filtered = await page.evaluate(collectUserIdsFromUserAdminDom);
    const filterState = await page.evaluate(readUserAdminGroupFilterStateDom, staffGroupId);

    const samePrefix =
      filtered.sampleUserIds.length > 0 &&
      baseline.sampleUserIds.length > 0 &&
      filtered.sampleUserIds.slice(0, 3).join(',') === baseline.sampleUserIds.slice(0, 3).join(',');
    const largeUnfilteredList = filtered.userRows >= Math.max(12, baseline.userRows) && samePrefix;

    let intersectionOk = false;
    if (filtered.userIds[0]) {
      const probe = await isUserListedInGroup(page, site, staffGroupId, filtered.userIds[0], {
        tryAllFilterUrls: false,
      });
      intersectionOk = probe.found;
    }

    const filterSelected =
      filterState.selectedGroupIds.includes(staffGroupId) ||
      (filterState.admFilterApplied && filterState.selectedGroupIds.length === 0);

    const listLooksUnfiltered = largeUnfilteredList;
    const tightList =
      intersectionOk ||
      (!listLooksUnfiltered && filtered.userRows > 0 && (filterSelected || filtered.userRows < baseline.userRows));

    const listUrlBase = userAdminUrlWithPage(meta.url, 1);
    let candidatesToScan = filtered.userIds;
    let pagesScanned = 1;
    if (listLooksUnfiltered) {
      const paginated = await collectPaginatedUserAdminIds(page, listUrlBase);
      candidatesToScan = paginated.userIds;
      pagesScanned = paginated.pageCount;
    }

    lastDiagnostic = [
      `url=${meta.url}`,
      `baseline_rows=${baseline.userRows} first_ids=${baseline.sampleUserIds.join(',') || '(none)'}`,
      `filtered_rows=${filtered.userRows} first_ids=${filtered.sampleUserIds.join(',') || '(none)'}`,
      `adm_filter_applied=${filterState.admFilterApplied}`,
      `selected_group_ids=${filterState.selectedGroupIds.join(',') || '(none)'}`,
      `intersection_probe=${intersectionOk}`,
      `listLooksUnfiltered=${listLooksUnfiltered}`,
      `tightList=${tightList}`,
      `pages_scanned=${pagesScanned}`,
      `candidate_ids=${candidatesToScan.length}`,
    ].join(' | ');

    const verified: number[] = [];
    const checkedIds: number[] = [];

    for (const uid of candidatesToScan) {
      if (exclude.has(uid)) {
        continue;
      }
      if (verified.length >= maxUsers) {
        break;
      }
      activeResolverBudget?.assert('loadStaffGroupUserIds membership');
      if (verifyMembership) {
        checkedIds.push(uid);
        const member = await userHasGroupMembership(page, site, uid, staffGroupId);
        if (!member) {
          continue;
        }
      }
      verified.push(uid);
    }

    const checkedPreview =
      checkedIds.length > 12
        ? `${checkedIds.slice(0, 8).join(',')}…+${checkedIds.length - 8}`
        : checkedIds.join(',') || '(none)';

    if (verified.length > 0) {
      return {
        userIds: verified,
        userRows: candidatesToScan.length,
        sampleUserIds: candidatesToScan.slice(0, 8),
        checkedUrl: meta.url,
        filterLikelyApplied: tightList,
        diagnostic: `${lastDiagnostic} | membership_checked=${checkedIds.length} checked_ids=${checkedPreview} hits=${verified.join(',')}`,
      };
    }

    lastDiagnostic = `${lastDiagnostic} | membership_checked=${checkedIds.length} checked_ids=${checkedPreview} hits=(none)`;

    if (tightList || listLooksUnfiltered) {
      continue;
    }
  }

  return {
    userIds: [],
    userRows: 0,
    sampleUserIds: [],
    checkedUrl: filterUrls[filterUrls.length - 1] ?? '',
    filterLikelyApplied: false,
    diagnostic: lastDiagnostic || 'no filter url loaded',
  };
}

/** Membership in a group from user_edit «Группы» tab (read-only). */
export async function userHasGroupMembership(
  page: Page,
  site: string,
  userId: number,
  groupId: number
): Promise<boolean> {
  const checked = await readCheckedUserGroupsFromUserEdit(page, site, userId);
  return checked.groups.some((g) => g.groupId === groupId);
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
  const meta = await openPage(page, url, 'group_edit STRING_ID');
  const stringId = await page
    .locator('input[name="STRING_ID"]')
    .first()
    .inputValue()
    .catch(() => '');
  return { stringId: stringId.trim(), httpStatus: meta.httpStatus, pageTitle: meta.pageTitle, url };
}

export type GroupStringIdCache = Map<number, string>;

export async function fetchGroupStringIdCached(
  page: Page,
  site: string,
  groupId: number,
  cache: GroupStringIdCache
): Promise<string> {
  const cached = cache.get(groupId);
  if (cached !== undefined) {
    return cached;
  }
  const info = await fetchGroupStringId(page, site, groupId);
  cache.set(groupId, info.stringId);
  return info.stringId;
}

export function deptElementIdFromStaffStringId(stringId: string): number {
  const m = stringId.match(/^dept_(\d+)$/);
  return m ? parseInt(m[1], 10) : 0;
}

function deptIdFromManagerStringId(stringId: string): number {
  const m = stringId.match(/^dept_manager_(\d+)$/);
  return m ? parseInt(m[1], 10) : 0;
}

export function pairedStaffGroupName(managerGroupName: string): string {
  return managerGroupName.replace(/^Отв\.\s*по\s*подразделению:\s*/iu, `${STAFF_NAME_FILTER} `);
}

/** Self-contained for `page.evaluate()`. */
function parseCheckedUserGroupsDom(): CheckedUserGroup[] {
  const out: CheckedUserGroup[] = [];
  const seen = new Set<number>();
  const push = (groupId: number, label: string) => {
    if (groupId < 2 || seen.has(groupId)) {
      return;
    }
    seen.add(groupId);
    out.push({ groupId, label: label.replace(/\s+/g, ' ').trim() });
  };

  const actBoxes = Array.from(
    document.querySelectorAll('input[type="checkbox"][name^="GROUP_ID_ACT_"]:checked')
  ) as HTMLInputElement[];
  for (const box of actBoxes) {
    const row = box.closest('tr');
    const hidden = row?.querySelector(
      'input[type="hidden"][name^="GROUP_ID_"]'
    ) as HTMLInputElement | null;
    const gid = parseInt(hidden?.value ?? '0', 10);
    push(gid, row?.textContent ?? '');
  }

  const legacyBoxes = Array.from(
    document.querySelectorAll('input[type="checkbox"][name="GROUP_ID[]"]:checked')
  ) as HTMLInputElement[];
  for (const box of legacyBoxes) {
    const gid = parseInt(box.value, 10);
    const row = box.closest('tr') ?? box.parentElement;
    push(gid, row?.textContent ?? '');
  }

  return out.sort((a, b) => a.groupId - b.groupId);
}

/** Self-contained for `page.evaluate()`. */
function parseMembershipDepartmentFromUserEditDom(): number {
  const readSelect = (sel: HTMLSelectElement): number => {
    for (const opt of Array.from(sel.options)) {
      if (opt.selected) {
        const id = parseInt(opt.value, 10);
        if (id > 0) {
          return id;
        }
      }
    }
    return 0;
  };

  for (const sel of Array.from(
    document.querySelectorAll('select[name="UF_DEPARTMENT"], select[name="UF_DEPARTMENT[]"]')
  ) as HTMLSelectElement[]) {
    const id = readSelect(sel);
    if (id > 0) {
      return id;
    }
  }

  for (const input of Array.from(
    document.querySelectorAll('input[name="UF_DEPARTMENT"], input[name="UF_DEPARTMENT[]"]')
  ) as HTMLInputElement[]) {
    const id = parseInt(input.value, 10);
    if (id > 0) {
      return id;
    }
  }

  const hidden = document.querySelector(
    'input[type="hidden"][name="UF_DEPARTMENT"]'
  ) as HTMLInputElement | null;
  if (hidden?.value) {
    const id = parseInt(hidden.value, 10);
    if (id > 0) {
      return id;
    }
  }

  return 0;
}

export async function readMembershipDepartmentFromUserEdit(
  page: Page,
  site: string,
  userId: number
): Promise<{ departmentId: number; url: string; httpStatus: number; pageTitle: string }> {
  const url = `${site}/bitrix/admin/user_edit.php?lang=ru&ID=${userId}&tabControl_active_tab=edit3`;
  const meta = await openPage(page, url, 'user_edit UF_DEPARTMENT');
  if (meta.httpStatus >= 400) {
    return { departmentId: 0, url: meta.url, httpStatus: meta.httpStatus, pageTitle: meta.pageTitle };
  }
  await page
    .locator(
      'select[name="UF_DEPARTMENT"], select[name="UF_DEPARTMENT[]"], input[name="UF_DEPARTMENT"]'
    )
    .first()
    .waitFor({ state: 'attached', timeout: 20_000 })
    .catch(() => undefined);
  const departmentId = await page.evaluate(parseMembershipDepartmentFromUserEditDom);
  return {
    departmentId,
    url: meta.url,
    httpStatus: meta.httpStatus,
    pageTitle: meta.pageTitle,
  };
}

export async function readCheckedUserGroupsFromUserEdit(
  page: Page,
  site: string,
  userId: number
): Promise<{ groups: CheckedUserGroup[]; url: string; httpStatus: number; pageTitle: string }> {
  const url = `${site}/bitrix/admin/user_edit.php?lang=ru&ID=${userId}&tabControl_active_tab=edit2`;
  const meta = await openPage(page, url, 'user_edit groups tab');
  if (meta.httpStatus >= 400) {
    return { groups: [], url: meta.url, httpStatus: meta.httpStatus, pageTitle: meta.pageTitle };
  }
  await page
    .locator('input[name^="GROUP_ID_ACT_"], input[name="GROUP_ID[]"]')
    .first()
    .waitFor({ state: 'attached', timeout: 20_000 })
    .catch(() => undefined);
  const groups = await page.evaluate(parseCheckedUserGroupsDom);
  return {
    groups,
    url: meta.url,
    httpStatus: meta.httpStatus,
    pageTitle: meta.pageTitle,
  };
}

async function resolveStaffGroupIdFromChecked(
  page: Page,
  site: string,
  deptElementId: number,
  checkedGroups: CheckedUserGroup[]
): Promise<{ staffGroupId: number; groupEditLookups: number }> {
  const targetStringId = `dept_${deptElementId}`;
  let lookups = 0;
  const staffCandidates = checkedGroups.filter(
    (g) => /^Отдел:/i.test(g.label) && !/Отв\.\s*по\s*подразделению/i.test(g.label)
  );

  for (const candidate of staffCandidates) {
    const info = await fetchGroupStringId(page, site, candidate.groupId);
    lookups += 1;
    if (info.stringId === targetStringId) {
      return { staffGroupId: candidate.groupId, groupEditLookups: lookups };
    }
  }

  return { staffGroupId: 0, groupEditLookups: lookups };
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
  const meta = await openPage(page, url, 'user_admin find_id');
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
 * Resolves dept element id and staff group dept_<ID> for a DEPT_MANAGER test account
 * (user_edit groups tab + few group_edit; bounded list fallback).
 */
export async function resolveManagerDeptContext(
  page: Page,
  site: string,
  managerId: number,
  globalDeptManagerGroupId: number,
  errorPrefix: string
): Promise<ManagerDeptContext> {
  activeResolverBudget?.assert('resolveManagerDeptContext');

  let matchedDeptId = 0;
  let matchedManagerGroupId = 0;
  let matchedManagerName = '';
  let groupEditLookups = 0;
  let staffGroupId = 0;

  const userEdit = await readCheckedUserGroupsFromUserEdit(page, site, managerId);
  const userEditProbe = `user_edit: url=${userEdit.url}, HTTP ${userEdit.httpStatus}, checked_groups=${userEdit.groups.length}`;

  const scopedManagerGroups = userEdit.groups.filter(
    (g) =>
      g.groupId !== globalDeptManagerGroupId &&
      /Отв\.\s*по\s*подразделению/i.test(g.label)
  );

  for (const mgr of scopedManagerGroups) {
    const managerString = await fetchGroupStringId(page, site, mgr.groupId);
    groupEditLookups += 1;
    const deptId = deptIdFromManagerStringId(managerString.stringId);
    if (deptId > 0) {
      matchedDeptId = deptId;
      matchedManagerGroupId = mgr.groupId;
      matchedManagerName = mgr.label;
      break;
    }
  }

  let fallbackProbe = '';

  if (matchedDeptId < 1) {
    const managerList = await listGroupsByNameFilter(page, site, MANAGER_NAME_FILTER);
    const managerCandidates = managerList.rows.filter((row) => row.groupId !== globalDeptManagerGroupId);
    fallbackProbe = `fallback group_admin rows=${managerList.rows.length}`;

    const byId = await resolveManagerGroupFromUserAdminById(page, site, managerId, managerCandidates);
    if (byId.groupId > 0) {
      const managerString = await fetchGroupStringId(page, site, byId.groupId);
      groupEditLookups += 1;
      const deptId = deptIdFromManagerStringId(managerString.stringId);
      if (deptId > 0) {
        matchedDeptId = deptId;
        matchedManagerGroupId = byId.groupId;
        matchedManagerName =
          managerCandidates.find((r) => r.groupId === byId.groupId)?.name ?? `(group ${byId.groupId})`;
      }
    }

    if (matchedDeptId < 1) {
      let probes = 0;
      for (const row of managerCandidates) {
        if (probes >= MAX_FALLBACK_MEMBERSHIP_PROBES) {
          break;
        }
        probes += 1;
        const membership = await isUserListedInGroup(page, site, row.groupId, managerId, {
          tryAllFilterUrls: probes <= 2,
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
      fallbackProbe += `, user_admin probes=${probes}`;
    }
  }

  if (matchedDeptId > 0) {
    const staffResolved = await resolveStaffGroupIdFromChecked(page, site, matchedDeptId, userEdit.groups);
    staffGroupId = staffResolved.staffGroupId;
    groupEditLookups += staffResolved.groupEditLookups;

    if (staffGroupId < 1) {
      const pairedName = pairedStaffGroupName(matchedManagerName);
      const staffList = await listGroupsByNameFilter(page, site, STAFF_NAME_FILTER);
      const byName = staffList.rows.find((r) => r.name === pairedName || r.name.trim() === pairedName.trim());
      if (byName) {
        const verified = await fetchGroupStringId(page, site, byName.groupId);
        groupEditLookups += 1;
        if (verified.stringId === `dept_${matchedDeptId}`) {
          staffGroupId = byName.groupId;
        }
      }
    }
  }

  if (matchedDeptId < 1 || staffGroupId < 1) {
    throw new Error(
      [
        `${errorPrefix}: cannot resolve scoped dept for manager user ${managerId}`,
        userEditProbe,
        scopedManagerGroups.length > 0
          ? `scoped_manager_from_user_edit: ${scopedManagerGroups.map((g) => `${g.groupId}:"${g.label.slice(0, 50)}"`).join('; ')}`
          : 'scoped_manager_from_user_edit: (none)',
        fallbackProbe || 'fallback: (not used)',
        `group_edit lookups: ${groupEditLookups}`,
        activeResolverBudget ? `budget: ${activeResolverBudget.snapshot()}` : '',
        matchedDeptId > 0 && staffGroupId < 1
          ? `manager dept_manager_${matchedDeptId} (group ${matchedManagerGroupId}) but dept_${matchedDeptId} staff group not found in user checked groups`
          : 'need scoped dept_manager_<ID> + dept_<ID> on dev',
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