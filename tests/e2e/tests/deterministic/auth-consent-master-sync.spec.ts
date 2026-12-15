import { test, expect } from '@playwright/test';

/**
 * Master consent gate follows child checkboxes: on when at least one child is checked.
 * Read-only: no login submit.
 */
test.describe('Auth consent master sync (read-only)', () => {
  test('master is checked when any child agreement is checked', async ({ page }) => {
    const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
    await page.goto(`${baseURL}/auth/`);
    await page.waitForSelector('#belveb-auth');

    const childSection = page.locator('.belveb-auth__children');
    const expand = page.locator('button.belveb-auth__count');
    if (!(await childSection.isVisible())) {
      await expand.click();
    }

    const children = page.locator('.belveb-auth__children input[type="checkbox"][data-consent]:not([data-consent="master"])');
    await expect.poll(async () => children.count()).toBeGreaterThan(0);

    const master = page.locator('input[data-consent="master"]');
    const firstChild = children.first();

    await expect(master).not.toBeChecked();
    await firstChild.check();
    await expect(master).toBeChecked();

    await firstChild.uncheck();
    await expect(master).not.toBeChecked();
  });
});