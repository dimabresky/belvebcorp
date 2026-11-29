import { test, expect } from '@playwright/test';

const login = process.env.ROLE_USER_LOGIN;
const password = process.env.ROLE_USER_PASSWORD;

async function publicLogin(page: import('@playwright/test').Page) {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
  await page.goto(`${baseURL}/auth/`);
  await page.waitForSelector('#belveb-auth');
  await page.locator('input[name="login"]').fill(login!);
  await page.locator('input[name="password"]').fill(password!);
  await page.locator('button.belveb-auth__submit').click();
  await page.waitForURL((url) => !url.pathname.startsWith('/auth'), { timeout: 60_000 });
}

test('profile edit shows switches for active agreements', async ({ page }) => {
  test.skip(!login || !password, 'Set ROLE_USER_LOGIN and ROLE_USER_PASSWORD');

  await publicLogin(page);
  await page.goto(`${process.env.SITE_URL || 'http://177.177.212.67'}/profile/`);
  await page.getByRole('button', { name: /Редактировать/i }).click();
  const switches = page.locator('.profile-edit-notes input[type="checkbox"][data-consent]');
  await expect.poll(async () => switches.count()).toBeGreaterThan(0);
  await expect(switches.first()).toBeVisible();
});