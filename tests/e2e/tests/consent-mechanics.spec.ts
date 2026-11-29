import { test, expect } from '@playwright/test';
import { loginAs } from './lib/login';

test.describe.configure({ mode: 'serial' });

const ownerLogin = process.env.ROLE_USER_LOGIN;
const ownerPassword = process.env.ROLE_USER_PASSWORD;
const viewerLogin = process.env.ROLE_EDITOR_CAREER_LOGIN;
const viewerPassword = process.env.ROLE_EDITOR_CAREER_PASSWORD;

type ConsentSnapshot = {
  gate: boolean;
  checked: Record<string, boolean>;
};

let initial: ConsentSnapshot | null = null;
let ownerLastName = '';

async function publicLogin(page: import('@playwright/test').Page, login: string, password: string) {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
  await page.goto(`${baseURL}/auth/`);
  await page.waitForSelector('#belveb-auth');
  await page.locator('input[name="login"]').fill(login);
  await page.locator('input[name="password"]').fill(password);
  await page.locator('button.belveb-auth__submit').click();
  await page.waitForURL((url) => !url.pathname.startsWith('/auth'), { timeout: 60_000 });
}

async function readConsents(page: import('@playwright/test').Page): Promise<ConsentSnapshot> {
  await page.goto(`${process.env.SITE_URL || 'http://177.177.212.67'}/profile/`);
  await page.getByRole('button', { name: /Редактировать/i }).click();
  const checked: Record<string, boolean> = {};
  for (const code of ['SHOW_AVATAR', 'SHOW_WORK_PHONE', 'SHOW_MOBILE', 'SHOW_BIRTHDAY']) {
    const box = page.locator(`input[type="checkbox"][data-consent="${code}"]`);
    if (await box.count()) {
      checked[code] = await box.isChecked();
    }
  }
  const gate = !!(checked.SHOW_AVATAR || checked.SHOW_MOBILE || checked.SHOW_BIRTHDAY);

  return { gate, checked };
}

async function applyConsents(page: import('@playwright/test').Page, snapshot: ConsentSnapshot) {
  await page.goto(`${process.env.SITE_URL || 'http://177.177.212.67'}/profile/`);
  await page.getByRole('button', { name: /Редактировать/i }).click();
  for (const [code, value] of Object.entries(snapshot.checked)) {
    const box = page.locator(`input[type="checkbox"][data-consent="${code}"]`);
    if (await box.count()) {
      await box.setChecked(value);
    }
  }
  await page.getByRole('button', { name: /Сохранить|Оставить/i }).click();
  await expect(page.getByRole('button', { name: /Редактировать/i })).toBeVisible({ timeout: 60_000 });
}

test.beforeAll(async () => {
  if (!ownerLogin || !ownerPassword || !viewerLogin || !viewerPassword) {
    test.skip(true, 'Set ROLE_USER_* and ROLE_EDITOR_CAREER_* for consent mechanics E2E');
  }
});

test('consent mechanics: avatar hidden from colleague', async ({ browser }) => {
  test.skip(!ownerLogin || !ownerPassword || !viewerLogin || !viewerPassword, 'Missing ROLE_* secrets');

  const ownerContext = await browser.newContext();
  const viewerContext = await browser.newContext();
  const ownerPage = await ownerContext.newPage();
  const viewerPage = await viewerContext.newPage();

  try {
    await publicLogin(ownerPage, ownerLogin!, ownerPassword!);
    initial = await readConsents(ownerPage);

    await publicLogin(viewerPage, viewerLogin!, viewerPassword!);
    ownerLastName = (await ownerPage.locator('#profile-name').innerText()).trim().split(/\s+/)[0] || '';

    await ownerPage.goto(`${process.env.SITE_URL || 'http://177.177.212.67'}/profile/`);
    await ownerPage.getByRole('button', { name: /Редактировать/i }).click();
    const avatarConsent = ownerPage.locator('input[type="checkbox"][data-consent="SHOW_AVATAR"]');
    if (await avatarConsent.count()) {
      await avatarConsent.setChecked(false);
    }
    await ownerPage.getByRole('button', { name: /Сохранить|Оставить/i }).click();
    await expect(ownerPage.getByText(/скрыто от коллег/i)).toBeVisible({ timeout: 60_000 });

    await viewerPage.goto(`${process.env.SITE_URL || 'http://177.177.212.67'}/employers/?q=${encodeURIComponent(ownerLastName)}`);
    const row = viewerPage.locator('[data-person]').first();
    await expect(row).toBeVisible({ timeout: 60_000 });
    await expect(row.locator('[data-avatar-photo="0"]')).toBeVisible();
    const html = await viewerPage.content();
    expect(html).not.toMatch(/upload\/main\/\d+\/\d+/i);

    await publicLogin(ownerPage, ownerLogin!, ownerPassword!);
    await ownerPage.getByRole('button', { name: /Редактировать/i }).click();
    const restoreAvatar = ownerPage.locator('[data-consent="SHOW_AVATAR"]');
    if (await restoreAvatar.count()) {
      await restoreAvatar.setChecked(true);
      await ownerPage.getByRole('button', { name: /Сохранить|Оставить/i }).click();
    }
  } finally {
    if (initial) {
      await publicLogin(ownerPage, ownerLogin!, ownerPassword!);
      await applyConsents(ownerPage, initial);
    }
    await ownerContext.close();
    await viewerContext.close();
  }
});