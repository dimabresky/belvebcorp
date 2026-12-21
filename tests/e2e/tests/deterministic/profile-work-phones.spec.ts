import { test, expect, type Page } from '@playwright/test';
import { openEmployersDrawerForUser } from '../lib/employers-drawer';

const EXTRA_A = '+375 (17) 811-11-01';
const EXTRA_B = '+375 (17) 822-22-02';
const MAX_WORK_EXTRAS = 5;

type WorkSnapshot = {
  primary: string;
  extras: string[];
};

function snapshotsEqual(left: WorkSnapshot, right: WorkSnapshot): boolean {
  return left.primary === right.primary && left.extras.join('|') === right.extras.join('|');
}

/** Sibling block of `#profile-phone` (extra work numbers); absent when `workPhonesReady` is false. */
function workPhonesEditSection(page: Page) {
  return page.locator('#profile-phone').locator('xpath=parent::div/following-sibling::div[1]');
}

async function isWorkPhonesReady(page: Page): Promise<boolean> {
  const section = workPhonesEditSection(page);
  return (await section.locator('#profile-mobile').count()) === 0;
}

async function captureBaseline(page: Page): Promise<WorkSnapshot | null> {
  await openProfileEdit(page);
  if (!(await isWorkPhonesReady(page))) {
    await page.goto('/profile/');
    return null;
  }
  const snapshot = await readEditSnapshot(page);
  await page.goto('/profile/');

  return snapshot;
}

async function readViewWorkLines(page: Page): Promise<string[]> {
  return page.locator('.profile-facts').evaluate(() => {
    const headings = Array.from(document.querySelectorAll('.profile-facts p'));
    const workHeading = headings.find((el) => el.textContent?.trim() === 'Рабочий телефон');
    if (!workHeading?.parentElement) {
      return [];
    }
    const container = workHeading.parentElement;
    const lines: string[] = [];
    container.querySelectorAll('a[href^="tel:"], p').forEach((el) => {
      if (el === workHeading) {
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

async function readEditSnapshot(page: Page): Promise<WorkSnapshot> {
  const primary = (await page.locator('#profile-phone').inputValue()).trim();
  const extras: string[] = [];
  const inputs = page.locator('input[id^="profile-work-extra-"]');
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
}

async function saveProfile(page: Page): Promise<void> {
  await page.getByRole('button', { name: /Сохранить изменения/i }).click();
  await expect(page.getByRole('button', { name: /Редактировать профиль/i })).toBeVisible({
    timeout: 60_000,
  });
}

async function applyWorkSnapshot(page: Page, snapshot: WorkSnapshot): Promise<void> {
  await openProfileEdit(page);
  if (!(await isWorkPhonesReady(page))) {
    throw new Error('UF_WORK_PHONE editor is not available (workPhonesReady === false)');
  }
  const workSection = workPhonesEditSection(page);
  await page.locator('#profile-phone').fill(snapshot.primary);
  while ((await workSection.locator('input[id^="profile-work-extra-"]').count()) > 0) {
    await workSection.getByRole('button', { name: /^Удалить$/ }).first().click();
  }
  for (const extra of snapshot.extras) {
    await workSection.getByRole('button', { name: /Добавить номер/i }).click();
    await workSection.locator('input[id^="profile-work-extra-"]').last().fill(extra);
  }
  await saveProfile(page);
}

async function restoreWithRetries(page: Page, snapshot: WorkSnapshot, attempts = 3): Promise<void> {
  let lastError: unknown;
  for (let attempt = 0; attempt < attempts; attempt += 1) {
    try {
      await applyWorkSnapshot(page, snapshot);
      await page.reload();
      await page.getByRole('button', { name: /Редактировать профиль/i }).click();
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
    `Failed to restore profile work phones after ${attempts} attempts: ${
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

function buildTestExtras(baseline: WorkSnapshot): { apply: string[]; verify: string[] } {
  const room = MAX_WORK_EXTRAS - baseline.extras.length;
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

  const head = baseline.extras.slice(0, Math.max(0, MAX_WORK_EXTRAS - 2));

  return {
    apply: [...head, EXTRA_A, EXTRA_B],
    verify: [EXTRA_A, EXTRA_B],
  };
}

test.describe.configure({ mode: 'serial' });

test.describe('Profile additional work phones (UF_WORK_PHONE)', () => {
  test('save, reload, directory drawer, colleague profile, and restore', async ({ page }) => {
    test.setTimeout(300_000);
    test.skip(!process.env.DEV_SITE_LOGIN || !process.env.DEV_SITE_PASSWORD, 'DEV_SITE credentials required');

    let baseline: WorkSnapshot | null = null;
    try {
      baseline = await captureBaseline(page);
    } catch {
      test.skip(true, 'Could not capture baseline work phones; skipping mutating scenario');
    }
    if (!baseline) {
      test.skip(true, 'Baseline work phones not captured (UF_WORK_PHONE field may be missing on stand)');
    }

    let mutated = false;
    try {
      const { apply, verify } = buildTestExtras(baseline);
      const testSnapshot: WorkSnapshot = {
        primary: baseline.primary,
        extras: apply,
      };

      await applyWorkSnapshot(page, testSnapshot);
      mutated = true;

      await page.reload();
      const viewLines = await readViewWorkLines(page);
      for (const extra of verify) {
        expect(linesInclude(viewLines, extra)).toBeTruthy();
      }

      await page.getByRole('button', { name: /Редактировать профиль/i }).click();
      const edited = await readEditSnapshot(page);
      for (const extra of verify) {
        expect(linesInclude([edited.primary, ...edited.extras], extra)).toBeTruthy();
      }
      await page.goto('/profile/');

      const userId = await currentUserId(page);
      expect(userId, 'authenticated user id').toBeGreaterThan(0);
      const phoneQuery = directorySearchQuery(verify[0] ?? EXTRA_A);
      await openEmployersDrawerForUser(page, userId, phoneQuery);
      const drawerLines = await readDrawerContactLines(page);
      if (testSnapshot.primary) {
        expect(linesInclude(drawerLines, testSnapshot.primary), 'drawer primary work').toBeTruthy();
      }
      for (const extra of verify) {
        expect(linesInclude(drawerLines, extra)).toBeTruthy();
      }

      await page.goto(`/profile/${userId}/`);
      const profileLines = await readViewWorkLines(page);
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