import { test, expect, type Locator, type Page } from '@playwright/test';

const INTRO_SNIPPET =
  'Я даю согласие на размещение выбранных ниже сведений на внутреннем сайте ОАО «Банк БелВЭБ»';
const LEAD_SNIPPET = 'Рады видеть вас на внутреннем сайте Банка БелВЭБ';
const TERMS_LINK_TEXT = 'условиями обработки персональных данных';

const EXPECTED_CONSENTS: { role: string; label: string }[] = [
  { role: 'birthday', label: 'Дата моего рождения' },
  { role: 'phone', label: 'Личный абонентский номер электросвязи' },
  { role: 'photo', label: 'Фотоизображение' },
];

function consentSwitches(page: Page): Locator {
  return page.locator('.belveb-auth__consent-list button[role="switch"]');
}

async function openAuthForm(page: Page, baseURL: string): Promise<void> {
  await page.goto(`${baseURL}/auth/`);
  await expect(page.locator('.belveb-auth')).toBeVisible({ timeout: 30_000 });
  await expect(page.locator('.belveb-auth__consent-list')).toBeVisible({ timeout: 15_000 });
}

/**
 * Auth consent block: intro copy, toggles, no master/tree/collapse.
 * Read-only: no login submit.
 */
test.describe('Auth consent UI (read-only)', () => {
  test.use({ storageState: { cookies: [], origins: [] } });

  test('shows intro, terms link, three toggles in order', async ({ page }) => {
    const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
    await openAuthForm(page, baseURL);

    await expect(page.locator('.belveb-auth__lead')).toContainText(LEAD_SNIPPET);
    await expect(page.locator('.belveb-auth__lead')).not.toContainText('портал');

    const intro = page.locator('.belveb-auth__intro');
    await expect(intro).toContainText(INTRO_SNIPPET);
    await expect(intro).not.toContainText('портал');
    const termsLink = intro.locator('a.belveb-auth__link', { hasText: TERMS_LINK_TEXT });
    await expect(termsLink).toHaveAttribute('href', '#');

    await expect(page.locator('input[data-consent="master"]')).toHaveCount(0);
    await expect(page.locator('button.belveb-auth__count')).toHaveCount(0);
    await expect(page.locator('.belveb-auth__children')).toHaveCount(0);

    const switches = consentSwitches(page);
    await expect.poll(async () => switches.count()).toBeGreaterThanOrEqual(3);

    for (let i = 0; i < EXPECTED_CONSENTS.length; i += 1) {
      const expected = EXPECTED_CONSENTS[i];
      const row = page.locator('.belveb-auth__consent-row').nth(i);
      await expect(row).toContainText(expected.label);
      const input = row.locator(`input[type="checkbox"][data-consent="${expected.role}"]`);
      await expect(input).toHaveCount(1);
      const toggle = row.locator('button[role="switch"]');
      await expect(toggle).toBeVisible();
      const ariaChecked = await toggle.getAttribute('aria-checked');
      const checked = ariaChecked === 'true';
      const toggled = !checked;
      await toggle.click();
      await expect(toggle).toHaveAttribute('aria-checked', toggled ? 'true' : 'false');
      await expect(input).toBeChecked({ checked: toggled });
      await toggle.click();
      await expect(toggle).toHaveAttribute('aria-checked', checked ? 'true' : 'false');
    }
  });
});
