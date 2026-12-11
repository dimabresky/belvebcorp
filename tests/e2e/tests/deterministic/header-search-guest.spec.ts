import { test, expect } from '@playwright/test';

/**
 * Header global search (belveb:search.header): guests must not see the control or load its markup.
 * Authenticated users keep [data-header-search] in the header (see header-search.spec.ts).
 */

const SEARCH_WRAP = '[data-header-search]';
const SEARCH_TOGGLE = '[data-search-toggle]';

test.describe('Header global search (read-only) — guest', () => {
  test.use({ storageState: { cookies: [], origins: [] } });

  test('guest home page does not render header search', async ({ page }) => {
    const response = await page.goto('/', { waitUntil: 'domcontentloaded' });
    const status = response?.status() ?? 0;
    expect(status, 'Home for a guest should not return 5xx').toBeLessThan(500);

    await expect(page.locator('header.site-header')).toBeVisible();
    await expect(page.locator(SEARCH_WRAP)).toHaveCount(0);
    await expect(page.locator(SEARCH_TOGGLE)).toHaveCount(0);
    await expect(page.locator('.belveb-header-search')).toHaveCount(0);
  });
});

test.describe('Header global search (read-only) — authenticated visibility', () => {
  test('signed-in user sees header search on home', async ({ page }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded' });

    const authPage = page.locator('.belveb-auth-page');
    const authVisible = await authPage.isVisible().catch(() => false);
    expect(
      authVisible,
      'Authenticated home should not show guest login (session may be missing from storageState)'
    ).toBe(false);

    const wrap = page.locator(SEARCH_WRAP);
    await expect(wrap).toBeVisible();
    await expect(wrap.locator('[data-header-search-input]')).toBeVisible();
  });
});