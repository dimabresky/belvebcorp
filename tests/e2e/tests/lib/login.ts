import { expect, type Page } from '@playwright/test';

export type LoginResult = {
  userId: string;
  hasAdminPanel: boolean;
};

function buildLoginFailureMessage(hints: {
  onAuthPage: boolean;
  captchaVisible: boolean;
  adminUserId: string;
  siteUserId: string;
}): string {
  const parts = [
    'Site login failed: BX.message("USER_ID") on the public site is empty or "0" after submitting credentials.',
    'Check DEV_SITE_LOGIN / DEV_SITE_PASSWORD in CI secrets or local .env.',
  ];

  if (hints.onAuthPage) {
    parts.push('The portal still shows belveb-auth-page (guest login form) — session was not established.');
  }
  if (hints.captchaVisible) {
    parts.push('CAPTCHA is visible on the login form — reset login attempts or disable CAPTCHA for test accounts.');
  }
  if (hints.adminUserId && (!hints.siteUserId || hints.siteUserId === '0')) {
    parts.push(
      'USER_ID may be set in the admin area but not on the public site — password change required, OTP, or account blocked.'
    );
  }
  if (!hints.adminUserId && !hints.siteUserId) {
    parts.push('Invalid login or password, or the account must change password before first use.');
  }

  return parts.join(' ');
}

async function readSiteUserId(page: Page, baseURL: string): Promise<string> {
  await page.goto(baseURL);
  await page.waitForLoadState('domcontentloaded');
  return page
    .evaluate(() => (window as unknown as { BX?: { message?: (k: string) => string } }).BX?.message?.('USER_ID') || '')
    .catch(() => '');
}

async function assertAuthenticatedOnPublicSite(page: Page, baseURL: string, contextHints?: { adminUserId?: string }): Promise<string> {
  const siteUserId = await readSiteUserId(page, baseURL);

  if (siteUserId && siteUserId !== '0') {
    return siteUserId;
  }

  const onAuthPage = await page.locator('.belveb-auth-page').isVisible().catch(() => false);
  const captchaVisible = await page
    .locator('.belveb-auth-page img[src*="captcha"], form[name="form_auth"] img[src*="captcha"]')
    .first()
    .isVisible()
    .catch(() => false);

  throw new Error(
    buildLoginFailureMessage({
      onAuthPage,
      captchaVisible,
      adminUserId: contextHints?.adminUserId ?? '',
      siteUserId,
    })
  );
}

export async function loginAs(page: Page, login: string, password: string): Promise<LoginResult> {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';

  await page.goto(`${baseURL}/bitrix/admin/`);
  await page.waitForLoadState('networkidle', { timeout: 10000 }).catch(() => {});

  const adminUserId = await page
    .evaluate(() => (window as unknown as { BX?: { message?: (k: string) => string } }).BX?.message?.('USER_ID') || '')
    .catch(() => '');

  if (adminUserId && adminUserId !== '0') {
    const siteUserId = await assertAuthenticatedOnPublicSite(page, baseURL, { adminUserId });
    const hasAdminPanel = true;
    console.log(`loginAs: authenticated (already logged in), userId=${siteUserId}`);
    return { userId: siteUserId, hasAdminPanel };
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

  const postSubmit = await page.evaluate(() => {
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

  if (postSubmit.captchaVisible) {
    throw new Error('CAPTCHA appeared after login submit. Resolve on the stand before running E2E tests.');
  }

  const hasAdminPanel = postSubmit.hasAdminPanel;
  const siteUserId = await assertAuthenticatedOnPublicSite(page, baseURL, { adminUserId: postSubmit.userId });

  console.log(`loginAs: authenticated after form submit, userId=${siteUserId}, hasAdminPanel=${hasAdminPanel}`);

  return { userId: siteUserId, hasAdminPanel };
}