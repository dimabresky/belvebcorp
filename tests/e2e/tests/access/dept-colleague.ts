import type { Browser, Page } from '@playwright/test';
import {
  beginDeptResolverBudget,
  endDeptResolverBudget,
  type ManagerDeptContext,
  resolveManagerDeptContext,
} from './dept-resolve';
import { attachDeptUserScan, DeptUserScan } from './dept-user-scan';

export type DeptColleagueResult = {
  colleagueId: number;
  managerDept: ManagerDeptContext;
};

const VIEWPORT = { width: 1600, height: 900 };

/**
 * Staff group dept_<ID> for the scoped dept_manager_<ID> on the test manager account (ADMIN, read-only).
 * Colleague resolution uses UF_DEPARTMENT (same as the department card «Работники» tab).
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

function forbiddenRoleGroupIds(roleGroupIds: Record<string, number>): number[] {
  return Object.entries(roleGroupIds)
    .filter(([name]) => name !== 'GUEST' && name !== 'USER')
    .map(([, gid]) => gid)
    .filter((gid) => gid > 0 && gid !== 1);
}

/**
 * Starts the shared catalog scan (ADMIN). Colleague + alien reuse one user_edit cache.
 */
export async function ensureDeptColleague(
  browser: Browser,
  _managerAuthFile: string,
  adminAuthFile: string,
  site: string,
  managerId: number,
  globalDeptManagerGroupId: number,
  users: Record<string, number>,
  roleGroupIds: Record<string, number>
): Promise<DeptColleagueResult> {
  if (!site) {
    throw new Error('DEPT_COLLEAGUE: SITE_URL is not set');
  }

  const adminContext = await browser.newContext({
    storageState: adminAuthFile,
    viewport: VIEWPORT,
  });
  const adminPage = await adminContext.newPage();

  beginDeptResolverBudget('DEPT_MANAGER beforeAll');

  try {
    const managerDept = await resolveManagerDeptContext(
      adminPage,
      site,
      managerId,
      globalDeptManagerGroupId,
      'DEPT_COLLEAGUE'
    );

    const scan = new DeptUserScan(adminPage, site, managerId, managerDept);
    scan.bindAdminContext(adminContext);
    scan.setForbiddenRoleGroupIds(forbiddenRoleGroupIds(roleGroupIds));

    const colleagueId = await scan.resolveColleague();
    attachDeptUserScan(scan);

    users.DEPT_COLLEAGUE = colleagueId;
    return { colleagueId, managerDept };
  } catch (error) {
    endDeptResolverBudget();
    await adminContext.close().catch(() => undefined);
    throw error;
  }
}