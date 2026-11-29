import { test, expect } from '@playwright/test';

test('auth form restores agreement checks from belveb_auth_consents cookie', async ({ page }) => {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
  await page.goto(`${baseURL}/auth/`);
  await page.waitForSelector('#belveb-auth');
  const master = page.locator('input[data-consent="master"]');
  await master.check();
  await expect.poll(async () => {
    const cookies = await page.context().cookies();
    return cookies.some((cookie) => cookie.name === 'belveb_auth_consents' && cookie.value.includes('master'));
  }).toBe(true);
  await page.reload();
  await page.waitForSelector('#belveb-auth');
  await expect(master).toBeChecked();
});