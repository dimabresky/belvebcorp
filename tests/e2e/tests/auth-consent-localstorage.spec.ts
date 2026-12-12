import { test, expect } from '@playwright/test';

const STORAGE_KEY = 'belveb_auth_consents';

test('auth form restores agreement checks from localStorage', async ({ page }) => {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
  await page.goto(`${baseURL}/auth/`);
  await page.waitForSelector('#belveb-auth');
  const master = page.locator('input[data-consent="master"]');
  await master.check();
  await expect.poll(async () => page.evaluate((key) => localStorage.getItem(key), STORAGE_KEY)).toContain('master');
  await page.context().clearCookies();
  await page.reload();
  await page.waitForSelector('#belveb-auth');
  await expect(master).toBeChecked();
});

async function expectMasterStaysAfterTyping(
  page: import('@playwright/test').Page,
  loginValue: string,
  passwordValue: string,
) {
  const master = page.locator('input[data-consent="master"]');
  await page.goto(`${process.env.SITE_URL || 'http://177.177.212.67'}/auth/`);
  await page.waitForSelector('#belveb-auth');
  await master.check();
  await expect.poll(async () => page.evaluate((key) => localStorage.getItem(key), STORAGE_KEY)).toContain('master');
  await page.reload();
  await page.waitForSelector('#belveb-auth');
  await expect(master).toBeChecked();

  await page.locator('input[name="login"]').fill(loginValue);
  await page.locator('input[name="password"]').fill(passwordValue);
  await page.waitForTimeout(400);
  await expect(master).toBeChecked();
}

test('auth form keeps restored consents while typing unknown login and password', async ({ page }) => {
  await expectMasterStaysAfterTyping(page, 'E2E-NO-SUCH-LOGIN-CONSENT', 'E2E-NO-SUCH-PASSWORD');
});

test('auth form keeps restored consents while typing existing login and password', async ({ page }) => {
  const login = process.env.ROLE_USER_LOGIN;
  const password = process.env.ROLE_USER_PASSWORD;
  test.skip(!login || !password, 'ROLE_USER_LOGIN / ROLE_USER_PASSWORD required');
  await expectMasterStaysAfterTyping(page, login!, password!);
});