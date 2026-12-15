import type { Page } from '@playwright/test';
import { loginAs } from './login';

/**
 * Bitrix session from storageState may expire before late deterministic tests.
 * Re-authenticate when the public site shows a guest session.
 */
export async function ensureRoleUserSession(page: Page): Promise<void> {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
  await page.goto(baseURL);
  await page.waitForLoadState('domcontentloaded');

  const userId = await page.evaluate(() => {
    const bx = (window as unknown as { BX?: { message?: (key: string) => string } }).BX;
    return bx?.message?.('USER_ID') ?? '';
  });
  const authPage = await page.locator('.belveb-auth-page').isVisible().catch(() => false);
  if (userId && userId !== '0' && !authPage) {
    return;
  }

  const login = process.env.ROLE_USER_LOGIN || process.env.DEV_SITE_LOGIN;
  const password = process.env.ROLE_USER_PASSWORD || process.env.DEV_SITE_PASSWORD;
  if (!login || !password) {
    throw new Error(
      'USER role session expired and ROLE_USER_* / DEV_SITE_* credentials are not set for re-login'
    );
  }

  await loginAs(page, login, password);
}