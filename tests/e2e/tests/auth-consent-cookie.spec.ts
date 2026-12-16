import { test, expect } from '@playwright/test';

test('auth form restores agreement checks from belveb_auth_consents cookie', async ({ page }) => {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
  await page.goto(`${baseURL}/auth/`);
  await page.waitForSelector('#belveb-auth');
  const consent = page.locator('.belveb-auth__consent-list input[type="checkbox"][data-consent]').first();
  await expect(consent).toBeVisible({ timeout: 15_000 });
  await page.locator('.belveb-auth__consent-list button[role="switch"]').first().click();
  await expect.poll(async () => {
    const cookies = await page.context().cookies();
    return cookies.some((cookie) => cookie.name === 'belveb_auth_consents' && cookie.value.includes('master'));
  }).toBe(true);
  await page.reload();
  await page.waitForSelector('#belveb-auth');
  await expect(consent).toBeChecked();
});
