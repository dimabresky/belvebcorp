import { expect, type Page } from '@playwright/test';

export type LoginResult = {
  userId: string;
  hasAdminPanel: boolean;
};

export async function loginAs(page: Page, login: string, password: string): Promise<LoginResult> {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';

  const response = await page.goto(`${baseURL}/bitrix/admin/`);
  await page.waitForLoadState('networkidle', { timeout: 10000 }).catch(() => {});

  const userId = await page
    .evaluate(() => (window as unknown as { BX?: { message?: (k: string) => string } }).BX?.message?.('USER_ID') || '')
    .catch(() => '');

  if (userId) {
    await page.goto(baseURL);
    await page.waitForLoadState('domcontentloaded');

    return { userId, hasAdminPanel: true };
  }

  const authForm = page.locator('form[name="form_auth"]');
  await expect(authForm).toBeVisible({ timeout: 15000 });

  const captchaImage = authForm.locator('img[src*="captcha"]');
  if (await captchaImage.isVisible().catch(() => false)) {
    throw new Error(
      'Bitrix CAPTCHA is shown on admin login. Reset login attempts or disable CAPTCHA for test accounts. ' +
        'Automatic CAPTCHA bypass is not supported.'
    );
  }

  const loginInput = authForm.locator('input[name="USER_LOGIN"]');
  const passwordInput = authForm.locator('input[name="USER_PASSWORD"]');

  await loginInput.fill(login);
  await passwordInput.fill(password);
  await passwordInput.press('Enter');

  await Promise.race([
    authForm.waitFor({ state: 'hidden', timeout: 20000 }).catch(() => {}),
    page.locator('#bx-panel, .adm-workarea, .adm-header').first().waitFor({ state: 'visible', timeout: 20000 }).catch(() => {}),
  ]);

  const authCheck = await page.evaluate(() => {
    const bx = (window as unknown as { BX?: { message?: (k: string) => string } }).BX;
    const userId = bx?.message?.('USER_ID') || '';
    const hasAdminPanel = !!document.querySelector('#bx-panel, .adm-header, .adm-workarea');
    const captcha = document.querySelector('form[name="form_auth"] img[src*="captcha"]');
    return {
      userId,
      hasAdminPanel,
      captchaVisible: !!(captcha && (captcha as HTMLElement).offsetParent !== null),
    };
  });

  if (authCheck.captchaVisible) {
    throw new Error('CAPTCHA appeared after login submit. Resolve on the stand before running access tests.');
  }

  if (!authCheck.userId && !authCheck.hasAdminPanel) {
    throw new Error('Login failed: no USER_ID and no admin panel detected.');
  }

  await page.goto(baseURL);
  await page.waitForLoadState('domcontentloaded');

  return { userId: authCheck.userId, hasAdminPanel: authCheck.hasAdminPanel };
}