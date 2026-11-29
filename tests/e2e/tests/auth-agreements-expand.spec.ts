import { test, expect } from '@playwright/test';

test('auth form shows child agreements after master checkbox click', async ({ page }) => {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
  await page.goto(`${baseURL}/auth/`);
  await page.waitForSelector('#belveb-auth');
  const expand = page.locator('button.belveb-auth__count');
  await expect(expand).toBeVisible({ timeout: 15_000 });
  const children = page.locator('.belveb-auth__children .belveb-auth__check_child');
  const childSection = page.locator('.belveb-auth__children');
  if (!(await childSection.isVisible())) {
    await expand.click();
  }
  await expect.poll(async () => children.count()).toBeGreaterThan(0);
  const master = page.locator('input[data-consent="master"]');
  await master.check();
  await expect(childSection).toBeVisible();
  await expect(children.first()).toBeVisible();
});