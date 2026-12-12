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

test('auth form keeps restored consents while typing login and password', async ({ page }) => {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
  await page.goto(`${baseURL}/auth/`);
  await page.waitForSelector('#belveb-auth');
  const master = page.locator('input[data-consent="master"]');
  await master.check();
  await expect.poll(async () => page.evaluate((key) => localStorage.getItem(key), STORAGE_KEY)).toContain('master');
  await page.reload();
  await page.waitForSelector('#belveb-auth');
  await expect(master).toBeChecked();

  const loginField = page.locator('input[name="login"]');
  const passwordField = page.locator('input[name="password"]');
  await loginField.fill('E2E-NO-SUCH-LOGIN-CONSENT');
  await passwordField.fill('E2E-NO-SUCH-PASSWORD');
  await page.waitForTimeout(400);
  await expect(master).toBeChecked();
});