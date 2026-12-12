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