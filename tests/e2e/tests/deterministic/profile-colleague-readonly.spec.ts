import { test, expect, type Page } from '@playwright/test';
import { GOTO_DOM_CONTENT_LOADED } from '../lib/content-link';

const BIRTHDAY_CARD_PROFILE_LINK = '#employers-birthdays .birthdays-grid a[href^="/profile/"]';

type EmployerPerson = {
  id: number;
  instructionName?: string;
};

async function employersWithInstruction(page: Page): Promise<EmployerPerson | null> {
  const listResponse = await page.goto('/employers/', GOTO_DOM_CONTENT_LOADED);
  if (listResponse?.status() !== 200) {
    return null;
  }

  const raw = await page.locator('#employers-data').textContent();
  const rows = JSON.parse(raw || '[]') as EmployerPerson[];
  if (!Array.isArray(rows)) {
    return null;
  }

  return rows.find((person) => String(person.instructionName || '').trim() !== '') ?? null;
}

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

    const breadcrumb = page.locator('nav[aria-label*="крошки"]');
    await expect(breadcrumb).toBeVisible();
    await expect(page.locator('.mt-\\[30px\\] #profile-header-app, #profile-header-app')).toBeVisible();
    const gap = await breadcrumb.evaluate((nav) => {
      const next = nav.parentElement?.querySelector('#profile-header-app');
      if (!next) {
        return -1;
      }

      return next.getBoundingClientRect().top - nav.getBoundingClientRect().bottom;
    });
    expect(gap, 'breadcrumb should not touch profile card').toBeGreaterThan(8);
    await expect(page.locator('#profile-name')).not.toBeEmpty();
    await expect(page.getByText('День рождения', { exact: true })).toHaveCount(0);
    const birthdayInPayload = await page.evaluate(() => {
      const scripts = Array.from(document.querySelectorAll('script'));
      const mount = scripts.find((node) => node.textContent?.includes('profile-header-app'));
      const match = mount?.textContent?.match(/var payload = (\{[\s\S]*?\});/);
      if (!match) {
        return null;
      }

      try {
        const parsed = JSON.parse(match[1]) as { card?: { BIRTHDAY?: string } };

        return parsed.card?.BIRTHDAY ?? null;
      } catch {
        return '__parse_error__';
      }
    });
    expect(birthdayInPayload, 'colleague card payload must omit birthday').toBe('');
    await expect(page.getByRole('button', { name: /Редактировать профиль/i })).toHaveCount(0);
    await expect(page.getByRole('link', { name: /Расчетный листок/i })).toHaveCount(0);
    await expect(page.locator('.profile-edit-notes')).toHaveCount(0);
    await expect(page.locator('.belveb-profile-tabs')).toHaveCount(0);
    await expect(page.locator('#profile-tab-panel')).toHaveCount(0);
    await expect(page.getByText('Мои бронирования')).toHaveCount(0);

    expect(errors, 'no page errors on colleague profile').toEqual([]);
  });

  test('shows read-only job instruction block for colleague with linked instruction', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => {
      errors.push(error.message);
    });

    const linked = await employersWithInstruction(page);
    if (!linked || linked.id < 1) {
      test.skip(true, 'no employee with a linked job instruction in directory data');

      return;
    }

    const myId = await currentUserId(page);
    if (linked.id === myId) {
      test.skip(true, 'directory linked instruction row is the current user');

      return;
    }

    const profileResponse = await page.goto(`/profile/${linked.id}/`, GOTO_DOM_CONTENT_LOADED);
    expect(profileResponse?.status(), 'colleague profile returns 200').toBe(200);

    const duties = page.locator('[data-profile-duties]');
    await expect(duties).toBeVisible();
    await expect(duties).toContainText('Должностные обязанности');
    await expect(page.getByRole('button', { name: /Редактировать профиль/i })).toHaveCount(0);
    await expect(duties.locator('[data-profile-instruction-open]')).toHaveCount(1);

    await duties.locator('[data-profile-instruction-open]').click();
    await expect(page.getByRole('button', { name: /Закрыть/i })).toBeVisible();

    expect(errors, 'no page errors when opening instruction popup').toEqual([]);
  });

  test('returns 404 for unknown employee id', async ({ page }) => {
    const response = await page.goto('/profile/999999991/', GOTO_DOM_CONTENT_LOADED);
    expect(response?.status(), 'missing colleague profile is 404').toBe(404);
  });
});