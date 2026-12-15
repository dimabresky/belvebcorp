import { test, expect, type Page } from '@playwright/test';

const OVERLONG_OFFICE = 'а'.repeat(256);

function testOfficeForRun(): string {
  return `E2E-TEST-PROFILE-OFFICE-${Date.now()}`;
}

async function openProfileEdit(page: Page): Promise<void> {
  await page.setViewportSize({ width: 1600, height: 900 });
  await page.goto('/profile/');
  await expect(page.locator('#profile-header-app')).toBeVisible();
  await page.getByRole('button', { name: /Редактировать профиль/i }).click();
}

async function readEditOffice(page: Page): Promise<string> {
  return (await page.locator('#profile-office').inputValue()).trim();
}

async function readViewOffice(page: Page): Promise<string> {
  const value = page.locator('[data-testid="profile-office-value"]');
  if ((await value.count()) === 0) {
    return '';
  }

  return ((await value.textContent()) || '').trim();
}

async function setOfficeInputRaw(page: Page, office: string): Promise<void> {
  await page.locator('#profile-office').evaluate((el: HTMLInputElement, v: string) => {
    el.value = v;
  }, office);
}

async function saveProfile(page: Page): Promise<void> {
  await page.getByRole('button', { name: /Сохранить изменения/i }).click();
}

async function captureBaselineOffice(page: Page): Promise<string> {
  await openProfileEdit(page);
  const baseline = await readEditOffice(page);
  await page.goto('/profile/');

  return baseline;
}

async function applyOffice(page: Page, office: string): Promise<void> {
  await openProfileEdit(page);
  await page.locator('#profile-office').fill(office);
  await page.getByRole('button', { name: /Сохранить изменения/i }).click();
  await expect(page.getByRole('button', { name: /Редактировать профиль/i })).toBeVisible({
    timeout: 60_000,
  });
}

async function restoreWithRetries(page: Page, baseline: string, attempts = 3): Promise<void> {
  let lastError: unknown;
  for (let attempt = 0; attempt < attempts; attempt += 1) {
    try {
      await applyOffice(page, baseline);
      await page.reload();
      await openProfileEdit(page);
      const current = await readEditOffice(page);
      await page.goto('/profile/');
      if (current === baseline) {
        return;
      }
      lastError = new Error('office mismatch after restore');
    } catch (error) {
      lastError = error;
    }
  }

  throw new Error(
    `Failed to restore profile office after ${attempts} attempts: ${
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

async function readDrawerOffice(page: Page): Promise<string> {
  const drawer = page.locator('#employers-drawer');
  await drawer.getByRole('tab', { name: /Контакты/i }).click();
  const panel = drawer.locator('.employers-drawer-panel[role="tabpanel"]');
  await expect(panel).toBeVisible();
  const label = panel.getByText('Адрес', { exact: true });
  if ((await label.count()) === 0) {
    return '';
  }
  const row = panel.locator('div').filter({ has: label });
  const value = row.locator('p.text-foreground').first();

  return ((await value.textContent()) || '').trim();
}

test.describe.configure({ mode: 'serial' });

test.describe('Profile editable office', () => {
  test('save, validation, view, directory drawer, colleague profile, and restore', async ({ page }) => {
    test.setTimeout(300_000);
    test.skip(!process.env.DEV_SITE_LOGIN || !process.env.DEV_SITE_PASSWORD, 'DEV_SITE credentials required');

    let baseline: string;
    try {
      baseline = await captureBaselineOffice(page);
    } catch {
      test.skip(true, 'Could not capture baseline office; skipping mutating scenario');
      return;
    }

    const markedOffice = testOfficeForRun();
    let mutated = false;
    try {
      await openProfileEdit(page);
      await setOfficeInputRaw(page, OVERLONG_OFFICE);
      await saveProfile(page);
      await expect(page.getByText(/не должен быть длиннее 255/i)).toBeVisible();
      await expect(page.locator('#profile-office')).toBeVisible();

      await page.locator('#profile-office').fill(markedOffice);
      await saveProfile(page);
      await expect(page.getByRole('button', { name: /Редактировать профиль/i })).toBeVisible({
        timeout: 60_000,
      });
      mutated = true;

      await page.reload();
      expect(await readViewOffice(page)).toBe(markedOffice);

      await openProfileEdit(page);
      expect(await readEditOffice(page)).toBe(markedOffice);
      await page.goto('/profile/');

      await page.goto('/employers/');
      const userId = await currentUserId(page);
      expect(userId, 'authenticated user id').toBeGreaterThan(0);
      await waitEmployersDirectoryReady(page);
      await openEmployersDrawerForUser(page, userId);
      expect(await readDrawerOffice(page)).toBe(markedOffice);

      await page.goto(`/profile/${userId}/`);
      expect(await readViewOffice(page)).toBe(markedOffice);
    } finally {
      if (mutated) {
        await restoreWithRetries(page, baseline);
      }
    }
  });
});
