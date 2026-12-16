import { test, expect } from '@playwright/test';

const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
const login = process.env.ROLE_USER_LOGIN;
const password = process.env.ROLE_USER_PASSWORD;

async function firstAuthConsent(page: import('@playwright/test').Page) {
  await page.goto(`${baseURL}/auth/`);
  await page.waitForSelector('#belveb-auth');
  return page.locator('.belveb-auth__consent-list input[type="checkbox"][data-consent]').first();
}

test('auth cookie keeps checked state after reload', async ({ page }) => {
  const firstChild = await firstAuthConsent(page);
  await expect(firstChild).toBeVisible({ timeout: 15_000 });
  await page.locator('.belveb-auth__consent-list button[role="switch"]').first().click();
  await page.reload();
  await page.waitForSelector('#belveb-auth');
  const afterReload = await firstAuthConsent(page);
  await expect(afterReload).toBeChecked();
});

test('auth cookie stores master flag when a consent toggle is on', async ({ page }) => {
  const consent = await firstAuthConsent(page);
  await expect(consent).toBeVisible({ timeout: 15_000 });
  await page.locator('.belveb-auth__consent-list button[role="switch"]').first().click();
  await expect.poll(async () => {
    const cookies = await page.context().cookies();
    const row = cookies.find((cookie) => cookie.name === 'belveb_auth_consents');
    return !!row && row.value.includes('master');
  }).toBe(true);
  await page.reload();
  await page.waitForSelector('#belveb-auth');
  await expect(consent).toBeChecked();
});

test('auth cookie keeps unchecked state after reload', async ({ page }) => {
  const firstChild = await firstAuthConsent(page);
  await expect(firstChild).toBeVisible({ timeout: 15_000 });
  const toggle = page.locator('.belveb-auth__consent-list button[role="switch"]').first();
  if (await firstChild.isChecked()) {
    await toggle.click();
  }
  await expect(firstChild).not.toBeChecked();
  await page.reload();
  await page.waitForSelector('#belveb-auth');
  const afterReload = await firstAuthConsent(page);
  await expect(afterReload).not.toBeChecked();
});

test.describe('auth consent saved on login', () => {
  test.describe.configure({ mode: 'serial' });

  let initialSnapshot: Record<string, boolean> | null = null;

  test.beforeAll(async ({ browser }) => {
    test.skip(!login || !password, 'ROLE_USER_LOGIN / ROLE_USER_PASSWORD required');
    const page = await browser.newPage();
    await page.goto(`${baseURL}/auth/`);
    await page.waitForSelector('#belveb-auth');
    await page.locator('input[name="login"]').fill(login!);
    await page.locator('input[name="password"]').fill(password!);
    await page.locator('button.belveb-auth__submit').click();
    await page.waitForURL((url) => !url.pathname.startsWith('/auth'), { timeout: 60_000 });
    await page.goto(`${baseURL}/profile/`);
    await page.getByRole('button', { name: /Редактировать/i }).click();
    const inputs = page.locator('.profile-edit-notes input[type="checkbox"][data-consent]');
    const count = await inputs.count();
    initialSnapshot = {};
    for (let i = 0; i < count; i += 1) {
      const box = inputs.nth(i);
      const role = (await box.getAttribute('data-consent')) || '';
      if (role) {
        initialSnapshot[role] = await box.isChecked();
      }
    }
    await page.context().clearCookies();
    await page.close();
  });

  test('profile reflects agreements chosen at login', async ({ page }) => {
    test.skip(!login || !password, 'ROLE_USER_LOGIN / ROLE_USER_PASSWORD required');
    await page.context().clearCookies();
    const firstChild = await firstAuthConsent(page);
    await expect(firstChild).toBeVisible({ timeout: 15_000 });
    const toggle = page.locator('.belveb-auth__consent-list button[role="switch"]').first();
    if (!(await firstChild.isChecked())) {
      await toggle.click();
    }
    await expect(toggle).toHaveAttribute('aria-checked', 'true');
    await expect(firstChild).toBeChecked();
    await page.locator('input[name="login"]').fill(login!);
    await page.locator('input[name="password"]').fill(password!);
    await page.locator('button.belveb-auth__submit').click();
    await page.waitForURL((url) => !url.pathname.startsWith('/auth'), { timeout: 60_000 });
    await page.goto(`${baseURL}/profile/`);
    await page.getByRole('button', { name: /Редактировать/i }).click();
    const switches = page.locator('.profile-edit-notes input[type="checkbox"][data-consent]');
    await expect.poll(async () => switches.count()).toBeGreaterThan(0);
    const checkedCount = await switches.evaluateAll((nodes) => nodes.filter((node) => (node as HTMLInputElement).checked).length);
    expect(checkedCount).toBeGreaterThan(0);
  });

  test.afterAll(async ({ browser }) => {
    if (!login || !password || !initialSnapshot) {
      return;
    }
    const page = await browser.newPage();
    await page.goto(`${baseURL}/auth/`);
    await page.waitForSelector('#belveb-auth');
    await page.locator('input[name="login"]').fill(login);
    await page.locator('input[name="password"]').fill(password);
    await page.locator('button.belveb-auth__submit').click();
    await page.waitForURL((url) => !url.pathname.startsWith('/auth'), { timeout: 60_000 });
    await page.goto(`${baseURL}/profile/`);
    await page.getByRole('button', { name: /Редактировать/i }).click();
    for (const [role, value] of Object.entries(initialSnapshot)) {
      const box = page.locator(`input[type="checkbox"][data-consent="${role}"]`);
      if (await box.count()) {
        await box.setChecked(value);
      }
    }
    await page.getByRole('button', { name: /Сохранить изменения/ }).click();
    await page.close();
  });
});
