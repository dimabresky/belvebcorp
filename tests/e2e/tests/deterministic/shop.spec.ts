import { test, expect } from '@playwright/test';
import path from 'path';
import { fileURLToPath } from 'url';
import { loginAs } from '../lib/login';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const userRoleAuthFile = path.resolve(__dirname, '../../playwright/.auth/role-user.json');

function shouldUseUserRoleStorage(): boolean {
  return Boolean(process.env.ROLE_USER_LOGIN && process.env.ROLE_USER_PASSWORD);
}

async function assertShopPageHealthy(
  page: import('@playwright/test').Page,
  options: { expectCatalog: boolean }
): Promise<void> {
  const response = await page.goto('/shop/', { waitUntil: 'domcontentloaded' });
  const status = response?.status() ?? 0;
  const content = await page.content();

  expect(status, '/shop/ HTTP status should be below 400 (not 401/403/500)').toBeLessThan(400);
  expect(status, '/shop/ should not return 5xx').toBeLessThan(500);
  expect(content.trim().length, '/shop/ body should not be empty').toBeGreaterThan(100);

  expect(content).not.toMatch(/Fatal error/i);
  expect(content).not.toMatch(/Parse error/i);
  expect(content).not.toMatch(/Warning:/);
  expect(content).not.toMatch(/Notice:/);
  expect(content).not.toMatch(/Call to undefined method/i);

  await expect(page.locator('header.site-header')).toBeVisible();
  await expect(page.locator('main.page-main')).toBeVisible();

  if (options.expectCatalog) {
    const shopRoot = page.locator('[data-shop]');
    const shopGrid = page.locator('[data-shop-grid]');
    const emptyCatalog = page.locator('.belveb-shop__empty');

    const hasCatalog =
      (await shopRoot.count()) > 0 ||
      (await shopGrid.count()) > 0 ||
      (await emptyCatalog.count()) > 0;

    expect(hasCatalog, '/shop/ should render catalog root [data-shop] or grid/empty state').toBe(true);

    if ((await shopRoot.count()) > 0) {
      await expect(shopRoot).toBeVisible();
    } else if ((await shopGrid.count()) > 0) {
      await expect(shopGrid).toBeVisible();
    } else {
      await expect(emptyCatalog).toBeVisible();
    }
  } else {
    const shopRoot = page.locator('[data-shop]');
    const authPage = page.locator('.belveb-auth-page');
    const hasShop = (await shopRoot.count()) > 0 && (await shopRoot.isVisible().catch(() => false));
    const hasAuth = (await authPage.count()) > 0 && (await authPage.isVisible().catch(() => false));
    expect(
      hasShop || hasAuth,
      'Guest /shop/ should show catalog [data-shop] or portal auth page without PHP failure'
    ).toBe(true);
  }
}

/**
 * Shop page read-only: GET /shop/ only (no order/cart mutations).
 * Catches HTTP 500 for guests on dev (guest-008 note in access matrix).
 */
test.describe('Shop page (read-only) — guest', () => {
  test.use({ storageState: { cookies: [], origins: [] } });

  test('guest can open /shop/ without 5xx or PHP errors', async ({ page }) => {
    await assertShopPageHealthy(page, { expectCatalog: false });
  });
});

test.describe('Shop page (read-only) — admin', () => {
  test('admin can open /shop/ catalog without 5xx or PHP errors', async ({ page }) => {
    await assertShopPageHealthy(page, { expectCatalog: true });
  });
});

test.describe('Shop page (read-only) — USER role', () => {
  const useUserRole = shouldUseUserRoleStorage();

  if (useUserRole) {
    test.use({ storageState: userRoleAuthFile });
  }

  test.beforeEach(async ({ page }) => {
    if (useUserRole) {
      return;
    }

    const login = process.env.DEV_SITE_LOGIN;
    const password = process.env.DEV_SITE_PASSWORD;
    if (!login || !password) {
      test.skip(
        true,
        'No USER role storage (ROLE_USER_*) and no DEV_SITE_LOGIN/DEV_SITE_PASSWORD for fallback login'
      );
      return;
    }

    await loginAs(page, login, password);
  });

  test('USER can open /shop/ catalog without 5xx or PHP errors', async ({ page }) => {
    await assertShopPageHealthy(page, { expectCatalog: true });
  });
});