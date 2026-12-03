import { test, expect, type Page } from '@playwright/test';
import path from 'path';
import { fileURLToPath } from 'url';
import { loginAs } from '../lib/login';

const __dirname = path.dirname(fileURLToPath(import.meta.url));

const SEARCH_WRAP = '[data-header-search]';
const SEARCH_INPUT = '[data-header-search-input]';
const SEARCH_DROPDOWN = '[data-header-search-dropdown]';
const SEARCH_ITEM = '[data-header-search-item]';

async function suggestSample(page: Page): Promise<{ query: string; url: string } | null> {
  return page.evaluate(async () => {
    const root = document.querySelector('[data-header-search]');
    if (!root) {
      return null;
    }
    let config: { component?: string; signed?: string; minLength?: number } = {};
    try {
      config = JSON.parse(root.getAttribute('data-search-config') || '{}');
    } catch {
      return null;
    }
  const component = config.component || 'belveb:search.header';
    const signed = config.signed || '';
    const minLength = Number(config.minLength) || 2;
    const probes = ['новости', 'новость', 'банк', 'досуг', 'ресурс'];
    for (const query of probes) {
      if (query.length < minLength) {
        continue;
      }
      try {
        const response = await (window as unknown as { BX: { ajax: { runComponentAction: Function } } }).BX.ajax.runComponentAction(component, 'suggest', {
          mode: 'class',
          signedParameters: signed,
          data: { query },
        });
        const items = response?.data?.items;
        if (Array.isArray(items) && items.length > 0 && items[0].url) {
          return { query, url: String(items[0].url) };
        }
      } catch {
        // try next probe
      }
    }
    return null;
  });
}

test.describe('Header global search (read-only)', () => {
  test.use({ viewport: { width: 1560, height: 900 } });

  test.beforeEach(async ({ page }) => {
    const login = process.env.DEV_SITE_LOGIN;
    const password = process.env.DEV_SITE_PASSWORD;
    test.skip(!login || !password, 'DEV_SITE_LOGIN/DEV_SITE_PASSWORD are required');

    await loginAs(page, login!, password!);
    await page.goto('/', { waitUntil: 'domcontentloaded' });
  });

  test('typing shows dropdown and clicking navigates', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => errors.push(error.message));

    const wrap = page.locator(SEARCH_WRAP);
    await expect(wrap).toBeVisible();

    const sample = await suggestSample(page);
    test.skip(!sample, 'No indexed content matched probe queries on this stand');

    const input = wrap.locator(SEARCH_INPUT);
    await expect(input).toBeVisible();
    await input.click();
    await input.fill(sample!.query);

    const dropdown = wrap.locator(SEARCH_DROPDOWN);
    await expect(dropdown).toBeVisible({ timeout: 15000 });
    await expect(dropdown).toHaveClass(/is-open/);

    const firstItem = dropdown.locator(SEARCH_ITEM).first();
    await expect(firstItem).toBeVisible();
    await firstItem.click();

    const expectedPath = sample!.url.split('?')[0];
    await expect(page).toHaveURL(new RegExp(`${expectedPath.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}`), {
      timeout: 15000,
    });

    expect(errors, 'no uncaught page errors').toEqual([]);
  });

  test('Enter does not open /search/ results page', async ({ page }) => {
    const input = page.locator(SEARCH_INPUT);
    await input.click();
    await input.fill('тестовый запрос');
    await input.press('Enter');
    await page.waitForTimeout(500);
    expect(page.url()).not.toMatch(/\/search\//);
  });
});

test.describe('Header global search narrow viewport (read-only)', () => {
  test.use({ viewport: { width: 390, height: 844 } });

  test.beforeEach(async ({ page }) => {
    const login = process.env.DEV_SITE_LOGIN;
    const password = process.env.DEV_SITE_PASSWORD;
    test.skip(!login || !password, 'DEV_SITE_LOGIN/DEV_SITE_PASSWORD are required');

    await loginAs(page, login!, password!);
    await page.goto('/', { waitUntil: 'domcontentloaded' });
  });

  test('dropdown bounding box stays inside the viewport', async ({ page }) => {
    const toggle = page.locator('[data-search-toggle]');
    await expect(toggle).toBeVisible();
    await toggle.click();

    const sample = await suggestSample(page);
    test.skip(!sample, 'No indexed content matched probe queries on this stand');

    const wrap = page.locator(SEARCH_WRAP);
    const input = wrap.locator(SEARCH_INPUT);
    await expect(input).toBeVisible();
    await input.fill(sample!.query);

    const dropdown = wrap.locator(SEARCH_DROPDOWN);
    await expect(dropdown).toBeVisible({ timeout: 15000 });
    await expect(dropdown).toHaveClass(/is-open/);

    const box = await dropdown.boundingBox();
    const viewport = page.viewportSize();
    expect(box, 'dropdown should have layout box').not.toBeNull();
    expect(viewport, 'viewport size should be set').not.toBeNull();

    const gap = 1;
    expect(box!.x, 'dropdown left edge inside viewport').toBeGreaterThanOrEqual(-gap);
    expect(
      box!.x + box!.width,
      'dropdown right edge inside viewport'
    ).toBeLessThanOrEqual(viewport!.width + gap);
  });
});