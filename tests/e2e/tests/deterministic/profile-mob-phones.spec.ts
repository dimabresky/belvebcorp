import { test, expect, type Page } from '@playwright/test';

const EXTRA_A = '+375 (29) 811-11-01';
const EXTRA_B = '+375 (33) 822-22-02';
const MAX_MOB_EXTRAS = 5;

type MobSnapshot = {
  primary: string;
  extras: string[];
};

function snapshotsEqual(left: MobSnapshot, right: MobSnapshot): boolean {
  return left.primary === right.primary && left.extras.join('|') === right.extras.join('|');
}

async function captureBaseline(page: Page): Promise<MobSnapshot | null> {
  await openProfileEdit(page);
  const snapshot = await readEditSnapshot(page);
  await page.goto('/profile/');

  return snapshot;
}

async function ensurePhoneConsent(page: Page): Promise<void> {
  const phoneConsent = page.locator('input[type="checkbox"][data-consent="phone"]');
  if ((await phoneConsent.count()) > 0 && !(await phoneConsent.isChecked())) {
    await phoneConsent.check();
  }
}

async function readViewMobileLines(page: Page): Promise<string[]> {
  return page.locator('.profile-facts').evaluate(() => {
    const headings = Array.from(document.querySelectorAll('.profile-facts p'));
    const mobileHeading = headings.find((el) => el.textContent?.trim() === 'Мобильный телефон');
    if (!mobileHeading?.parentElement) {
      return [];
    }
    const container = mobileHeading.parentElement;
    const lines: string[] = [];
    container.querySelectorAll('a[href^="tel:"], p').forEach((el) => {
      if (el === mobileHeading) {
        return;
      }
      const text = (el.textContent || '').trim();
      if (text && /\d/.test(text)) {
        lines.push(text);
      }
    });

    return lines;
  });
}

async function readEditSnapshot(page: Page): Promise<MobSnapshot> {
  const primary = (await page.locator('#profile-mobile').inputValue()).trim();
  const extras: string[] = [];
  const inputs = page.locator('input[id^="profile-mob-extra-"]');
  const count = await inputs.count();
  for (let i = 0; i < count; i += 1) {
    const value = (await inputs.nth(i).inputValue()).trim();
    if (value) {
      extras.push(value);
    }
  }

  return { primary, extras };
}

async function openProfileEdit(page: Page): Promise<void> {
  await page.setViewportSize({ width: 1600, height: 900 });
  await page.goto('/profile/');
  await expect(page.locator('#profile-header-app')).toBeVisible();
  await page.getByRole('button', { name: /Редактировать профиль/i }).click();
  await ensurePhoneConsent(page);
}

async function saveProfile(page: Page): Promise<void> {
  await page.getByRole('button', { name: /Сохранить изменения/i }).click();
  await expect(page.getByRole('button', { name: /Редактировать профиль/i })).toBeVisible({
    timeout: 60_000,
  });
}

async function applyMobSnapshot(page: Page, snapshot: MobSnapshot): Promise<void> {
  await openProfileEdit(page);
  await page.locator('#profile-mobile').fill(snapshot.primary);
  const existing = page.locator('input[id^="profile-mob-extra-"]');
  while ((await existing.count()) > 0) {
    await page.getByRole('button', { name: /^Удалить$/ }).first().click();
  }
  for (const extra of snapshot.extras) {
    await page.getByRole('button', { name: /Добавить номер/i }).click();
    const inputs = page.locator('input[id^="profile-mob-extra-"]');
    await inputs.last().fill(extra);
  }
  await saveProfile(page);
}

async function restoreWithRetries(page: Page, snapshot: MobSnapshot, attempts = 3): Promise<void> {
  let lastError: unknown;
  for (let attempt = 0; attempt < attempts; attempt += 1) {
    try {
      await applyMobSnapshot(page, snapshot);
      await page.reload();
      await page.getByRole('button', { name: /Редактировать профиль/i }).click();
      await ensurePhoneConsent(page);
      const current = await readEditSnapshot(page);
      await page.goto('/profile/');
      if (snapshotsEqual(current, snapshot)) {
        return;
      }
      lastError = new Error('snapshot mismatch after restore');
    } catch (error) {
      lastError = error;
    }
  }

  throw new Error(
    `Failed to restore profile mob phones after ${attempts} attempts: ${
      lastError instanceof Error ? lastError.message : String(lastError)
    }`
  );
}

function linesInclude(lines: string[], needle: string): boolean {
  const digits = needle.replace(/\D/g, '').slice(-9);
  return lines.some((line) => line.replace(/\D/g, '').endsWith(digits));
}

function directorySearchQuery(phone: string): string {
  const digits = phone.replace(/\D/g, '');
  const tail = digits.slice(-7);

  return tail.length >= 7 ? tail : digits.slice(-Math.max(4, digits.length));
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

async function openEmployersDrawerForUser(page: Page, userId: number, searchPhone: string): Promise<void> {
  const openButton = page.locator(`button[data-person="${userId}"]`);

  if (!(await openButton.isVisible())) {
    const query = directorySearchQuery(searchPhone);
    expect(query.length, 'directory search query length').toBeGreaterThanOrEqual(3);
    await page.goto(`/employers/?q=${encodeURIComponent(query)}`);
    await waitEmployersDirectoryReady(page);
    await expect(openButton).toBeVisible({ timeout: 30_000 });
  }

  await openButton.click();
  const drawer = page.locator('#employers-drawer');
  await expect(drawer.locator('#employers-drawer-close')).toBeVisible({ timeout: 15_000 });
}

async function readDrawerContactLines(page: Page): Promise<string[]> {
  const drawer = page.locator('#employers-drawer');
  await drawer.getByRole('tab', { name: /Контакты/i }).click();
  const panel = drawer.locator('.employers-drawer-panel[role="tabpanel"]');
  await expect(panel).toBeVisible();

  return panel.evaluate((el) => {
    const lines: string[] = [];
    el.querySelectorAll('a[href^="tel:"], p').forEach((node) => {
      const text = (node.textContent || '').trim();
      if (text && /\d/.test(text)) {
        lines.push(text);
      }
    });

    return lines;
  });
}

function buildTestExtras(baseline: MobSnapshot): { apply: string[]; verify: string[] } {
  const room = MAX_MOB_EXTRAS - baseline.extras.length;
  if (room >= 2) {
    return {
      apply: [...baseline.extras, EXTRA_A, EXTRA_B],
      verify: [EXTRA_A, EXTRA_B],
    };
  }
  if (room === 1) {
    return {
      apply: [...baseline.extras, EXTRA_A],
      verify: [EXTRA_A],
    };
  }

  const head = baseline.extras.slice(0, Math.max(0, MAX_MOB_EXTRAS - 2));

  return {
    apply: [...head, EXTRA_A, EXTRA_B],
    verify: [EXTRA_A, EXTRA_B],
  };
}

test.describe.configure({ mode: 'serial' });

test.describe('Profile additional mobile phones (UF_MOB_PHONE)', () => {
  test('save, reload, directory drawer, colleague profile, and restore', async ({ page }) => {
    test.setTimeout(300_000);
    test.skip(!process.env.DEV_SITE_LOGIN || !process.env.DEV_SITE_PASSWORD, 'DEV_SITE credentials required');

    let baseline: MobSnapshot | null = null;
    try {
      baseline = await captureBaseline(page);
    } catch {
      test.skip(true, 'Could not capture baseline mob phones; skipping mutating scenario');
    }
    if (!baseline) {
      test.skip(true, 'Baseline mob phones not captured');
    }

    let mutated = false;
    try {
      const { apply, verify } = buildTestExtras(baseline);
      const testSnapshot: MobSnapshot = {
        primary: baseline.primary,
        extras: apply,
      };

      await applyMobSnapshot(page, testSnapshot);
      mutated = true;

      await page.reload();
      const viewLines = await readViewMobileLines(page);
      for (const extra of verify) {
        expect(linesInclude(viewLines, extra)).toBeTruthy();
      }

      await page.getByRole('button', { name: /Редактировать профиль/i }).click();
      await ensurePhoneConsent(page);
      const edited = await readEditSnapshot(page);
      for (const extra of verify) {
        expect(linesInclude([edited.primary, ...edited.extras], extra)).toBeTruthy();
      }
      await page.goto('/profile/');

      await page.goto('/employers/');
      const userId = await currentUserId(page);
      expect(userId, 'authenticated user id').toBeGreaterThan(0);
      await waitEmployersDirectoryReady(page);
      await openEmployersDrawerForUser(page, userId, verify[0] ?? EXTRA_A);
      const drawerLines = await readDrawerContactLines(page);
      expect(linesInclude(drawerLines, testSnapshot.primary), 'drawer primary mobile').toBeTruthy();
      for (const extra of verify) {
        expect(linesInclude(drawerLines, extra)).toBeTruthy();
      }

      await page.goto(`/profile/${userId}/`);
      const profileLines = await readViewMobileLines(page);
      for (const extra of verify) {
        expect(linesInclude(profileLines, extra)).toBeTruthy();
      }
    } finally {
      if (mutated && baseline) {
        await restoreWithRetries(page, baseline);
      }
    }
  });
});