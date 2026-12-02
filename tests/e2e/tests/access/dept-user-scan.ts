import type { BrowserContext, Page } from '@playwright/test';
import {
  assertDeptResolverBudget,
  collectPaginatedUserAdminIds,
  deptElementIdFromStaffStringId,
  fetchGroupStringIdCached,
  type CheckedUserGroup,
  type GroupStringIdCache,
  type ManagerDeptContext,
  readCheckedUserGroupsFromUserEdit,
  readMembershipDepartmentFromUserEdit,
  USER_ADMIN_PAGE_SIZE,
} from './dept-resolve';

const FORBIDDEN_GROUP_LABEL_RE =
  /tech_support|content_manager|editor_|shop_manager|\bboss\b|Администратор|dept_manager(?!_\d)/i;

let sharedDeptUserScan: DeptUserScan | null = null;

export function attachDeptUserScan(scan: DeptUserScan): void {
  sharedDeptUserScan = scan;
}

export function takeDeptUserScan(): DeptUserScan {
  if (!sharedDeptUserScan) {
    throw new Error('DEPT_USER_SCAN: colleague pass did not attach scan state');
  }
  return sharedDeptUserScan;
}

export function clearDeptUserScan(): void {
  sharedDeptUserScan = null;
}

export type DeptUserScanDiagnostics = {
  listUrl: string;
  pagesScanned: number;
  catalogUserIds: number;
  filterProbe: string;
  checkedIds: number[];
  colleagueHit: number | null;
  alienHit: number | null;
  userGroupsCached: number;
  groupStringIdsCached: number;
};

async function evaluateAlienFromCachedGroups(
  page: Page,
  site: string,
  groups: CheckedUserGroup[],
  managerDept: ManagerDeptContext,
  forbiddenRoleGroupIds: number[],
  stringIdCache: GroupStringIdCache
): Promise<boolean> {
  for (const { groupId: gid, label: text } of groups) {
    if (gid === 1) {
      return false;
    }
    if (gid === managerDept.staffGroupId) {
      return false;
    }
    if (forbiddenRoleGroupIds.includes(gid)) {
      return false;
    }
    if (FORBIDDEN_GROUP_LABEL_RE.test(text)) {
      return false;
    }
  }

  for (const { groupId: gid, label: text } of groups) {
    if (gid === managerDept.staffGroupId) {
      continue;
    }
    const looksStaff =
      /^Отдел:/i.test(text) ||
      (/\bdept_\d+\b/.test(text) && !/\bdept_manager_\d+\b/.test(text));
    if (!looksStaff || /Отв\.\s*по\s*подразделению/i.test(text)) {
      continue;
    }
    const stringId = await fetchGroupStringIdCached(page, site, gid, stringIdCache);
    const deptId = deptElementIdFromStaffStringId(stringId);
    if (deptId > 0 && deptId !== managerDept.deptElementId) {
      return true;
    }
  }

  return false;
}

function isColleagueByDepartment(departmentId: number, managerDeptElementId: number): boolean {
  return departmentId > 0 && departmentId === managerDeptElementId;
}

/**
 * One paginated user_admin walk; one user_edit per user; shared caches for colleague + alien.
 */
export class DeptUserScan {
  readonly userGroups = new Map<number, CheckedUserGroup[]>();
  readonly userDepartments = new Map<number, number>();
  readonly groupStringIdCache: GroupStringIdCache = new Map();

  private catalogUserIds: number[] = [];
  private cursor = 0;
  private listLoaded = false;
  private forbiddenRoleGroupIds: number[] = [];

  colleagueId: number | null = null;
  alienId: number | null = null;
  readonly checkedIds: number[] = [];

  listUrl = '';
  pagesScanned = 0;
  filterProbe = '';

  private adminContext: BrowserContext | null = null;

  constructor(
    readonly page: Page,
    readonly site: string,
    readonly managerId: number,
    readonly managerDept: ManagerDeptContext
  ) {}

  bindAdminContext(context: BrowserContext): void {
    this.adminContext = context;
  }

  async dispose(): Promise<void> {
    if (this.adminContext) {
      await this.adminContext.close();
      this.adminContext = null;
    }
  }

  setForbiddenRoleGroupIds(ids: number[]): void {
    this.forbiddenRoleGroupIds = ids;
  }

  snapshot(): DeptUserScanDiagnostics {
    return {
      listUrl: this.listUrl,
      pagesScanned: this.pagesScanned,
      catalogUserIds: this.catalogUserIds.length,
      filterProbe: this.filterProbe,
      checkedIds: [...this.checkedIds],
      colleagueHit: this.colleagueId,
      alienHit: this.alienId,
      userGroupsCached: this.userGroups.size,
      groupStringIdsCached: this.groupStringIdCache.size,
    };
  }

  formatDiagnostic(prefix: string): string {
    const d = this.snapshot();
    const checkedPreview =
      d.checkedIds.length > 12
        ? `${d.checkedIds.slice(0, 10).join(',')}…+${d.checkedIds.length - 10}`
        : d.checkedIds.join(',') || '(none)';
    return [
      prefix,
      `list=${d.listUrl}`,
      `pages=${d.pagesScanned}`,
      `catalog=${d.catalogUserIds}`,
      d.filterProbe,
      `checked_ids=${checkedPreview}`,
      `hits=colleague:${d.colleagueHit ?? 'none'},alien:${d.alienHit ?? 'none'}`,
      `cache_users=${d.userGroupsCached}`,
      `cache_group_string_id=${d.groupStringIdsCached}`,
    ]
      .filter(Boolean)
      .join(' | ');
  }

  private async ensureCatalogLoaded(): Promise<void> {
    if (this.listLoaded) {
      return;
    }

    const listUrl = `${this.site}/bitrix/admin/user_admin.php?lang=ru&SIZEN_1=${USER_ADMIN_PAGE_SIZE}`;
    this.listUrl = listUrl;
    this.filterProbe = 'group_filter=user_admin_known_loose,single_catalog_pass=1';

    assertDeptResolverBudget('DeptUserScan catalog');
    const paginated = await collectPaginatedUserAdminIds(this.page, listUrl);
    this.catalogUserIds = paginated.userIds;
    this.pagesScanned = paginated.pageCount;
    this.listLoaded = true;
  }

  private async groupsForUser(userId: number): Promise<CheckedUserGroup[]> {
    const hit = this.userGroups.get(userId);
    if (hit) {
      return hit;
    }
    assertDeptResolverBudget('DeptUserScan user_edit');
    const read = await readCheckedUserGroupsFromUserEdit(this.page, this.site, userId);
    this.userGroups.set(userId, read.groups);
    return read.groups;
  }

  private async departmentForUser(userId: number): Promise<number> {
    const hit = this.userDepartments.get(userId);
    if (hit !== undefined) {
      return hit;
    }
    assertDeptResolverBudget('DeptUserScan UF_DEPARTMENT');
    const read = await readMembershipDepartmentFromUserEdit(this.page, this.site, userId);
    const deptId = read.departmentId;
    this.userDepartments.set(userId, deptId);
    return deptId;
  }

  private async inspectUser(userId: number): Promise<void> {
    const groups = await this.groupsForUser(userId);
    const departmentId = await this.departmentForUser(userId);

    if (!this.colleagueId && isColleagueByDepartment(departmentId, this.managerDept.deptElementId)) {
      this.colleagueId = userId;
    }

    if (!this.alienId && this.forbiddenRoleGroupIds.length > 0) {
      const ok = await evaluateAlienFromCachedGroups(
        this.page,
        this.site,
        groups,
        this.managerDept,
        this.forbiddenRoleGroupIds,
        this.groupStringIdCache
      );
      if (ok) {
        this.alienId = userId;
      }
    }
  }

  private async walkUntil(predicate: () => boolean): Promise<void> {
    await this.ensureCatalogLoaded();

    while (this.cursor < this.catalogUserIds.length) {
      if (predicate()) {
        return;
      }

      const userId = this.catalogUserIds[this.cursor];
      this.cursor += 1;

      if (userId < 2 || userId === 1 || userId === this.managerId) {
        continue;
      }

      this.checkedIds.push(userId);
      assertDeptResolverBudget('DeptUserScan membership');
      await this.inspectUser(userId);
    }
  }

  async resolveColleague(): Promise<number> {
    await this.walkUntil(() => this.colleagueId !== null);
    if (this.colleagueId === null) {
      throw new Error(
        this.formatDiagnostic(
          `DEPT_COLLEAGUE: no colleague with UF_DEPARTMENT=${this.managerDept.deptElementId} (department card binding)`
        )
      );
    }
    return this.colleagueId;
  }

  async resolveAlien(): Promise<number> {
    await this.walkUntil(() => this.alienId !== null);
    if (this.alienId === null) {
      throw new Error(this.formatDiagnostic('DEPT_ALIEN: no eligible user in another department'));
    }
    return this.alienId;
  }
}