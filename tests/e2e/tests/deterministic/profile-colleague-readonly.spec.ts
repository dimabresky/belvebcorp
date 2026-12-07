import { test, expect, type Page } from '@playwright/test';
import { GOTO_DOM_CONTENT_LOADED } from '../lib/content-link';

const BIRTHDAY_CARD_PROFILE_LINK = '#employers-birthdays .birthdays-grid a[href^="/profile/"]';

async function currentUserId(page: Page): Promise<number> {
  const raw = await page.evaluate(() => {
    const bx = (window as { BX?: { message?: (key: string) => string } }).BX;

    return bx?.message?.('USER_ID') ?? '';
  });

  return Number.parseInt(raw, 10) || 0;
}

async function colleagueProfileHref(page: Page, myId: number): Promise<string | null> {
  const periodButtons = [
    /Сегодня/i,
    /Ближайшие 7 дней/i,
    /В этом месяце/i,
  ];

  for (const pattern of periodButtons) {
    const tab = page.getByRole('button', { name: pattern });
    if ((await tab.count()) > 0) {
      await tab.first().click();
    }

    const links = page.locator(BIRTHDAY_CARD_PROFILE_LINK);
    const count = await links.count();
    for (let i = 0; i < count; i += 1) {
      const href = await links.nth(i).getAttribute('href');
      const match = href?.match(/^\/profile\/(\d+)\/$/);
      if (!match) {
        continue;
      }
      const id = Number.parseInt(match[1], 10);
      if (id > 0 && id !== myId) {
        return href;
      }
    }
  }

  return null;
}

test.describe('Colleague profile', () => {
  test('opens from birthdays list without edit controls', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => {
      errors.push(error.message);
    });

    const listResponse = await page.goto('/employers/birthdays/', GOTO_DOM_CONTENT_LOADED);
    expect(listResponse?.status(), 'birthdays page returns 200').toBe(200);

    const myId = await currentUserId(page);
    const href = await colleagueProfileHref(page, myId);
    if (!href) {
      test.skip(true, 'no colleague profile link in birthday cards (id !== current user)');

      return;
    }

    const profileResponse = await page.goto(href, GOTO_DOM_CONTENT_LOADED);
    expect(profileResponse?.status(), 'colleague profile returns 200').toBe(200);

    await expect(page.locator('#profile-header-app')).toBeVisible();
    await expect(page.locator('#profile-name')).not.toBeEmpty();
    await expect(page.getByRole('button', { name: /Редактировать профиль/i })).toHaveCount(0);
    await expect(page.getByRole('link', { name: /Расчетный листок/i })).toHaveCount(0);
    await expect(page.locator('.profile-edit-notes')).toHaveCount(0);
    await expect(page.locator('.belveb-profile-tabs')).toHaveCount(0);
    await expect(page.locator('#profile-tab-panel')).toHaveCount(0);
    await expect(page.getByText('Мои бронирования')).toHaveCount(0);

    expect(errors, 'no page errors on colleague profile').toEqual([]);
  });

  test('returns 404 for unknown employee id', async ({ page }) => {
    const response = await page.goto('/profile/999999991/', GOTO_DOM_CONTENT_LOADED);
    expect(response?.status(), 'missing colleague profile is 404').toBe(404);
  });
});