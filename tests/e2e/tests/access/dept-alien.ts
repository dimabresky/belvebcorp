import type { Browser } from '@playwright/test';
import { endDeptResolverBudget, type ManagerDeptContext } from './dept-resolve';
import { clearDeptUserScan, takeDeptUserScan } from './dept-user-scan';

/**
 * Completes the shared catalog scan for an alien-dept user (same cache as colleague pass).
 */
export async function ensureDeptAlien(
  browser: Browser,
  _adminAuthFile: string,
  site: string,
  managerId: number,
  _managerDept: ManagerDeptContext,
  users: Record<string, number>,
  _roleGroupIds: Record<string, number>
): Promise<number> {
  void browser;
  if (!site) {
    throw new Error('DEPT_ALIEN: SITE_URL is not set');
  }

  const scan = takeDeptUserScan();
  try {
    const alienId = await scan.resolveAlien();
    users.DEPT_ALIEN = alienId;
    if (alienId === managerId || alienId === users.DEPT_COLLEAGUE) {
      throw new Error('DEPT_ALIEN: resolved user must differ from DEPT_MANAGER and DEPT_COLLEAGUE');
    }
    return alienId;
  } finally {
    await scan.dispose();
    clearDeptUserScan();
    endDeptResolverBudget();
  }
}