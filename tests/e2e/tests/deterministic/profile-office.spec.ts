import { test, expect, type Page } from '@playwright/test';
import { openEmployersDrawerForUser } from '../lib/employers-drawer';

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

async function saveProfile(page: Page): Promise<void> {
  const saveButton = page.getByRole('button', { name: /Сохранить изменения/i });
  await expect(saveButton).toBeEnabled({ timeout: 10_000 });
  await saveButton.click();
  await expect(page.getByRole('button', { name: /Редактировать профиль/i })).toBeVisible({
    timeout: 60_000,
  });
}

async function captureBaselineOffice(page: Page): Promise<string> {
  await openProfileEdit(page);
  const baseline = await readEditOffice(page);
  await page.goto('/profile/');

  return baseline;
}

async function applyOffice(page: Page, office: string, saveVisibleMs = 60_000): Promise<void> {
  await openProfileEdit(page);
  const officeInput = page.locator('#profile-office');
  const current = (await officeInput.inputValue()).trim();
  if (current === office) {
    await page.goto('/profile/');
    return;
  }

  await officeInput.fill(office);
  const saveButton = page.getByRole('button', { name: /Сохранить изменения/i });
  await expect(saveButton).toBeEnabled({ timeout: 10_000 });
  await saveButton.click();
  await expect(page.getByRole('button', { name: /Редактировать профиль/i })).toBeVisible({
    timeout: saveVisibleMs,
  });
}

async function restoreWithRetries(page: Page, baseline: string, attempts = 3): Promise<void> {
  let lastError: unknown;
  for (let attempt = 0; attempt < attempts; attempt += 1) {
    try {
      await applyOffice(page, baseline, 30_000);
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

async function readDrawerOffice(page: Page): Promise<string> {
  const drawer = page.locator('#employers-drawer');
  await drawer.getByRole('tab', { name: /Контакты/i }).click();
  const panel = drawer.locator('.employers-drawer-panel[role="tabpanel"]');
  await expect(panel).toBeVisible();
  const label = panel.getByText('Адрес', { exact: true });
  if ((await label.count()) === 0) {
    return '';
  }
  const value = label.locator('xpath=following-sibling::p[1]');
  await expect(value).toBeVisible({ timeout: 10_000 });

  return ((await value.textContent({ timeout: 5_000 })) || '').trim();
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
      mutated = true;
      await openProfileEdit(page);
      await page.locator('#profile-office').fill(markedOffice);
      await page.locator('#profile-office').evaluate((el: HTMLInputElement, v: string) => {
        el.value = v;
      }, OVERLONG_OFFICE);
      await page.getByRole('button', { name: /Сохранить изменения/i }).click();
      await expect(page.getByText(/не должен быть длиннее 255/i)).toBeVisible({ timeout: 10_000 });
      await expect(page.locator('#profile-office')).toBeVisible();

      await page.locator('#profile-office').fill(markedOffice);
      await saveProfile(page);
      await expect(page.getByRole('button', { name: /Редактировать профиль/i })).toBeVisible({
        timeout: 60_000,
      });
      await page.reload();
      expect(await readViewOffice(page)).toBe(markedOffice);

      await openProfileEdit(page);
      expect(await readEditOffice(page)).toBe(markedOffice);
      await page.goto('/profile/');

      const userId = await currentUserId(page);
      expect(userId, 'authenticated user id').toBeGreaterThan(0);
      const displayName = ((await page.locator('#profile-name').textContent()) || '').trim();
      await openEmployersDrawerForUser(page, userId, displayName);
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
