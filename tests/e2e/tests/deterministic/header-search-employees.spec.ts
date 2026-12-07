import { test, expect, type Page } from '@playwright/test';
import { loginAs } from '../lib/login';

const SEARCH_WRAP = '[data-header-search]';
const SEARCH_INPUT = '[data-header-search-input]';
const SEARCH_DROPDOWN = '[data-header-search-dropdown]';
const SEARCH_ITEM = '[data-header-search-item]';

type Person = { id: number; name?: string };

async function directoryPeople(page: Page): Promise<Person[]> {
  const response = await page.goto('/employers/');
  expect(response?.status(), 'employers page 200').toBe(200);
  const raw = await page.locator('#employers-data').textContent();
  const parsed = JSON.parse(raw || '[]') as Person[];

  return Array.isArray(parsed) ? parsed : [];
}

function surnameFragment(name: string): string | null {
  const last = name.trim().split(/\s+/)[0] || '';
  if (last.length < 3) {
    return null;
  }

  return last.length > 12 ? last.slice(0, 12) : last;
}

test.describe('Header search employees (read-only)', () => {
  test.use({ viewport: { width: 1560, height: 900 } });

  test('surname shows colleague in dropdown and opens profile', async ({ page }) => {
    const login = process.env.DEV_SITE_LOGIN;
    const password = process.env.DEV_SITE_PASSWORD;
    test.skip(!login || !password, 'DEV_SITE_LOGIN/DEV_SITE_PASSWORD are required');

    const errors: string[] = [];
    page.on('pageerror', (error) => errors.push(error.message));

    await loginAs(page, login!, password!);

    const people = await directoryPeople(page);
    const sample = people.find((row) => surnameFragment(String(row.name || '')) !== null);
    test.skip(!sample, 'No employee with searchable surname on this stand');

    const fragment = surnameFragment(String(sample!.name || ''))!;
    const profilePath = `/profile/${sample!.id}/`;

    await page.goto('/', { waitUntil: 'domcontentloaded' });

    const wrap = page.locator(SEARCH_WRAP);
    await expect(wrap).toBeVisible();

    const input = wrap.locator(SEARCH_INPUT);
    await input.click();
    await input.fill(fragment);

    const dropdown = wrap.locator(SEARCH_DROPDOWN);
    await expect(dropdown).toBeVisible({ timeout: 15000 });
    await expect(dropdown).toHaveClass(/is-open/);

    const colleagueItem = dropdown.locator(
      `${SEARCH_ITEM}[data-url="${profilePath.replace(/"/g, '\\"')}"]`
    );
    await expect(colleagueItem.first(), 'colleague suggest item').toBeVisible({ timeout: 10000 });

    const meta = await colleagueItem.first().locator('.belveb-header-search__item-meta').textContent();
    expect.soft(String(meta || '').trim()).toMatch(/Сотрудник/i);

    await colleagueItem.first().click();
    await expect(page).toHaveURL(new RegExp(`/profile/${sample!.id}/?`), { timeout: 15000 });
    expect(page.url()).not.toMatch(/\/search\//);

    expect(errors, 'no uncaught page errors').toEqual([]);
  });
});