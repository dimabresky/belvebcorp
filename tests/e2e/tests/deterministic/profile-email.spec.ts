import { test, expect, type Page } from '@playwright/test';

const INVALID_EMAIL = '@@not-email@@';
const testEmailSuffix = () => `e2e.test.profile.${Date.now()}@example.com`;

function testEmailForRun(): string {
  return testEmailSuffix();
}

async function openProfileEdit(page: Page): Promise<void> {
  await page.setViewportSize({ width: 1600, height: 900 });
  await page.goto('/profile/');
  await expect(page.locator('#profile-header-app')).toBeVisible();
  await page.getByRole('button', { name: /Редактировать профиль/i }).click();
}

async function readEditEmail(page: Page): Promise<string> {
  return (await page.locator('#profile-email').inputValue()).trim();
}

async function readViewEmail(page: Page): Promise<string> {
  const link = page.locator('.profile-facts a[href^="mailto:"]').first();
  if ((await link.count()) === 0) {
    return '';
  }

  return ((await link.textContent()) || '').trim();
}

async function saveProfile(page: Page): Promise<void> {
  await page.getByRole('button', { name: /Сохранить изменения/i }).click();
  await expect(page.getByRole('button', { name: /Редактировать профиль/i })).toBeVisible({
    timeout: 60_000,
  });
}

async function captureBaselineEmail(page: Page): Promise<string> {
  await openProfileEdit(page);
  const baseline = await readEditEmail(page);
  await page.goto('/profile/');

  return baseline;
}

async function applyEmail(page: Page, email: string): Promise<void> {
  await openProfileEdit(page);
  await page.locator('#profile-email').fill(email);
  await saveProfile(page);
}

async function restoreWithRetries(page: Page, baseline: string, attempts = 3): Promise<void> {
  let lastError: unknown;
  for (let attempt = 0; attempt < attempts; attempt += 1) {
    try {
      await applyEmail(page, baseline);
      await page.reload();
      await openProfileEdit(page);
      const current = await readEditEmail(page);
      await page.goto('/profile/');
      if (current.toLowerCase() === baseline.toLowerCase()) {
        return;
      }
      lastError = new Error('email mismatch after restore');
    } catch (error) {
      lastError = error;
    }
  }

  throw new Error(
    `Failed to restore profile email after ${attempts} attempts: ${
      lastError instanceof Error ? lastError.message : String(lastError)
    }`
  );
}

async function currentUserId(page: Page): Promise<number> {
  const raw = await page.evaluate(() => {
    const bx = (window as { BX?: { message?: (k: string) => string } }).BX;

    return bx?.message?.('USER_ID') ?? '';
  });

  return Number.parseInt(raw, 10) || 0;
}

async function waitEmployersDirectoryReady(page: Page): Promise<void> {
  await expect(page.locator('#employers-data')).toBeAttached();
  await expect(page.locator('#employers-results')).toBeVisible();
  const list = page.locator('#employers-list');
  if ((await list.count()) > 0) {
    await expect(list).toBeVisible();
  }
}

async function openEmployersDrawerForUser(page: Page, userId: number): Promise<void> {
  const openButton = page.locator(`button[data-person="${userId}"]`);
  await expect(openButton).toBeVisible({ timeout: 30_000 });
  await openButton.click();
  const drawer = page.locator('#employers-drawer');
  await expect(drawer.locator('#employers-drawer-close')).toBeVisible({ timeout: 15_000 });
}

async function readDrawerEmail(page: Page): Promise<string> {
  const drawer = page.locator('#employers-drawer');
  await drawer.getByRole('tab', { name: /Контакты/i }).click();
  const panel = drawer.locator('.employers-drawer-panel[role="tabpanel"]');
  await expect(panel).toBeVisible();
  const mail = panel.locator('a[href^="mailto:"]').first();
  if ((await mail.count()) === 0) {
    return '';
  }

  return ((await mail.textContent()) || '').trim();
}

test.describe.configure({ mode: 'serial' });

test.describe('Profile editable email', () => {
  test('save, validation, view, directory drawer, colleague profile, and restore', async ({ page }) => {
    test.setTimeout(300_000);
    test.skip(!process.env.DEV_SITE_LOGIN || !process.env.DEV_SITE_PASSWORD, 'DEV_SITE credentials required');

    let baseline: string;
    try {
      baseline = await captureBaselineEmail(page);
    } catch {
      test.skip(true, 'Could not capture baseline email; skipping mutating scenario');
      return;
    }

    const markedEmail = testEmailForRun();
    let mutated = false;
    try {
      await openProfileEdit(page);
      await page.locator('#profile-email').fill(INVALID_EMAIL);
      await page.getByRole('button', { name: /Сохранить изменения/i }).click();
      await expect(page.getByText(/корректный адрес электронной почты/i)).toBeVisible();
      await expect(page.locator('#profile-email')).toBeVisible();

      await page.locator('#profile-email').fill(markedEmail);
      await saveProfile(page);
      mutated = true;

      await page.reload();
      expect(await readViewEmail(page)).toBe(markedEmail);

      await openProfileEdit(page);
      expect(await readEditEmail(page)).toBe(markedEmail);
      await page.goto('/profile/');

      await page.goto('/employers/');
      const userId = await currentUserId(page);
      expect(userId, 'authenticated user id').toBeGreaterThan(0);
      await waitEmployersDirectoryReady(page);
      await openEmployersDrawerForUser(page, userId);
      expect(await readDrawerEmail(page)).toBe(markedEmail);

      await page.goto(`/profile/${userId}/`);
      expect(await readViewEmail(page)).toBe(markedEmail);
    } finally {
      if (mutated) {
        await restoreWithRetries(page, baseline);
      }
    }
  });
});