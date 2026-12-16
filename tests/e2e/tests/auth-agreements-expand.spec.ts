import { test, expect } from '@playwright/test';

test('auth form shows agreement toggles without collapse control', async ({ page }) => {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
  await page.goto(`${baseURL}/auth/`);
  await page.waitForSelector('#belveb-auth');
  await expect(page.locator('button.belveb-auth__count')).toHaveCount(0);
  const rows = page.locator('.belveb-auth__consent-row');
  await expect.poll(async () => rows.count()).toBeGreaterThan(0);
  await expect(rows.first().locator('button[role="switch"]')).toBeVisible();
});
