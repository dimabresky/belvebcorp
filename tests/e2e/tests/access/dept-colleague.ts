import type { Browser, Page } from '@playwright/test';
import {
  beginDeptResolverBudget,
  endDeptResolverBudget,
  loadStaffGroupUserIds,
  type ManagerDeptContext,
  resolveManagerDeptContext,
} from './dept-resolve';

export type DeptColleagueResult = {
  colleagueId: number;
  managerDept: ManagerDeptContext;
};

const VIEWPORT = { width: 1600, height: 900 };

/**
 * Staff group dept_<ID> for the scoped dept_manager_<ID> on the test manager account (ADMIN, read-only).
 */
export async function resolveManagerStaffGroupId(
  page: Page,
  site: string,
  managerId: number,
  globalDeptManagerGroupId: number
): Promise<number> {
  const ctx = await resolveManagerDeptContext(
    page,
    site,
    managerId,
    globalDeptManagerGroupId,
    'DEPT_COLLEAGUE'
  );
  return ctx.staffGroupId;
}

/**
 * User ids from user_admin filtered by staff group (`find_group_id[]`), with filter diagnostics.
 */
export async function listUserIdsInStaffGroup(
  page: Page,
  site: string,
  staffGroupId: number,
  excludeIds: number[] = []
) {
  return loadStaffGroupUserIds(page, site, staffGroupId, excludeIds, { verifyMembership: true });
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
  const list = await listUserIdsInStaffGroup(page, site, staffGroupId, [managerId, 1]);
  if (list.userIds.length > 0) {
    return list.userIds[0];
  }

  throw new Error(
    `DEPT_COLLEAGUE: no colleague in staff group ${staffGroupId} (manager ${managerId}); filter=${list.filterLikelyApplied}; ${list.diagnostic}`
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
): Promise<DeptColleagueResult> {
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

  beginDeptResolverBudget('DEPT_MANAGER beforeAll');

  try {
    const managerDept = await resolveManagerDeptContext(
      adminPage,
      site,
      managerId,
      globalDeptManagerGroupId,
      'DEPT_COLLEAGUE'
    );
    const colleagueId = await findColleagueUserIdInStaffGroup(
      managerPage,
      site,
      managerDept.staffGroupId,
      managerId
    );
    users.DEPT_COLLEAGUE = colleagueId;
    return { colleagueId, managerDept };
  } catch (error) {
    endDeptResolverBudget();
    throw error;
  } finally {
    await adminContext.close();
    await managerContext.close();
  }
}