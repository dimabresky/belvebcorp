import { test, expect } from '@playwright/test';

const STORAGE_KEY = 'belveb_auth_consents';

async function toggleFirstConsent(page: import('@playwright/test').Page): Promise<void> {
  const consent = page.locator('.belveb-auth__consent-list input[type="checkbox"][data-consent]').first();
  await expect(consent).toBeVisible({ timeout: 15_000 });
  const toggle = page.locator('.belveb-auth__consent-list button[role="switch"]').first();
  await toggle.click();
  await expect(consent).toBeChecked();
}

test('auth form restores agreement checks from localStorage', async ({ page }) => {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
  await page.goto(`${baseURL}/auth/`);
  await page.waitForSelector('#belveb-auth');
  await toggleFirstConsent(page);
  await expect.poll(async () => page.evaluate((key) => localStorage.getItem(key), STORAGE_KEY)).toContain('master');
  await page.context().clearCookies();
  await page.reload();
  await page.waitForSelector('#belveb-auth');
  const consent = page.locator('.belveb-auth__consent-list input[type="checkbox"][data-consent]').first();
  await expect(consent).toBeChecked();
});

async function expectConsentsStayAfterTyping(
  page: import('@playwright/test').Page,
  loginValue: string,
  passwordValue: string,
) {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
  await page.goto(`${baseURL}/auth/`);
  await page.waitForSelector('#belveb-auth');
  await toggleFirstConsent(page);
  await expect.poll(async () => page.evaluate((key) => localStorage.getItem(key), STORAGE_KEY)).toContain('master');
  await page.reload();
  await page.waitForSelector('#belveb-auth');
  const consent = page.locator('.belveb-auth__consent-list input[type="checkbox"][data-consent]').first();
  await expect(consent).toBeChecked();

  await page.locator('input[name="login"]').fill(loginValue);
  await page.locator('input[name="password"]').fill(passwordValue);
  await page.waitForTimeout(400);
  await expect(consent).toBeChecked();
}

test('auth form keeps restored consents while typing unknown login and password', async ({ page }) => {
  await expectConsentsStayAfterTyping(page, 'E2E-NO-SUCH-LOGIN-CONSENT', 'E2E-NO-SUCH-PASSWORD');
});

test('auth form keeps restored consents while typing existing login and password', async ({ page }) => {
  const login = process.env.ROLE_USER_LOGIN;
  const password = process.env.ROLE_USER_PASSWORD;
  test.skip(!login || !password, 'ROLE_USER_LOGIN / ROLE_USER_PASSWORD required');
  await expectConsentsStayAfterTyping(page, login!, password!);
});
