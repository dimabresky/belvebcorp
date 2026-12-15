import { test, expect, type Page } from '@playwright/test';

const EXTRA_A = '+375 (29) 811-11-01';
const EXTRA_B = '+375 (33) 822-22-02';

type MobSnapshot = {
  primary: string;
  extras: string[];
};

let baseline: MobSnapshot | null = null;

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

function linesInclude(lines: string[], needle: string): boolean {
  const digits = needle.replace(/\D/g, '').slice(-9);
  return lines.some((line) => line.replace(/\D/g, '').endsWith(digits));
}

test.describe.configure({ mode: 'serial' });

test.describe('Profile additional mobile phones (UF_MOB_PHONE)', () => {
  test.beforeAll(async ({ browser }) => {
    test.skip(!process.env.DEV_SITE_LOGIN || !process.env.DEV_SITE_PASSWORD, 'DEV_SITE credentials required');

    const context = await browser.newContext({
      storageState: 'playwright/.auth/user.json',
    });
    const page = await context.newPage();
    try {
      await openProfileEdit(page);
      baseline = await readEditSnapshot(page);
      await page.goto('/profile/');
    } finally {
      await context.close();
    }
  });

  test.afterAll(async ({ browser }) => {
    if (!baseline) {
      return;
    }
    const context = await browser.newContext({
      storageState: 'playwright/.auth/user.json',
    });
    const page = await context.newPage();
    try {
      await applyMobSnapshot(page, baseline);
    } finally {
      await context.close();
    }
  });

  test('saves and shows extra mobiles after reload in view and edit modes', async ({ page }) => {
    test.skip(!baseline, 'baseline not captured');

    await openProfileEdit(page);
    const addBtn = page.getByRole('button', { name: /Добавить номер/i });
    await expect(addBtn).toBeVisible();

    if (!(await page.locator('input[id^="profile-mob-extra-"]').count())) {
      await addBtn.click();
    }
    const firstExtra = page.locator('input[id^="profile-mob-extra-"]').first();
    await firstExtra.fill(EXTRA_A);
    if (await addBtn.isEnabled()) {
      await addBtn.click();
      await page.locator('input[id^="profile-mob-extra-"]').last().fill(EXTRA_B);
    }

    await saveProfile(page);

    await page.reload();
    const viewLines = await readViewMobileLines(page);
    expect(linesInclude(viewLines, EXTRA_A)).toBeTruthy();
    if (baseline && (baseline.extras.length < 4 || baseline.extras.length === 0)) {
      expect(linesInclude(viewLines, EXTRA_B)).toBeTruthy();
    }

    await page.getByRole('button', { name: /Редактировать профиль/i }).click();
    await ensurePhoneConsent(page);
    const edited = await readEditSnapshot(page);
    expect(linesInclude([edited.primary, ...edited.extras], EXTRA_A)).toBeTruthy();
  });

  test('drawer and colleague profile show stacked mobile lines', async ({ page }) => {
    test.skip(!baseline, 'baseline not captured');

    await page.goto('/employers/');
    const userId = await page.evaluate(() => {
      const bx = (window as { BX?: { message?: (k: string) => string } }).BX;
      return Number.parseInt(bx?.message?.('USER_ID') ?? '0', 10) || 0;
    });
    expect(userId, 'authenticated user id').toBeGreaterThan(0);
    await expect(page.locator('#employers-data')).toBeVisible();
    await page.locator(`button[data-person="${userId}"]`).click();
    await page.getByRole('tab', { name: /Контакты/i }).click();
    const drawerText = await page.locator('#employers-drawer').innerText();
    expect(drawerText).toMatch(/811-11-01/);

    await page.goto(`/profile/${userId}/`);
    const profileLines = await readViewMobileLines(page);
    expect(linesInclude(profileLines, EXTRA_A)).toBeTruthy();
  });
});