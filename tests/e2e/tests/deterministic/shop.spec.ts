import { test, expect } from '@playwright/test';
import path from 'path';
import { fileURLToPath } from 'url';
import { loginAs } from '../lib/login';
import { ensureRoleUserSession } from '../lib/ensure-role-session';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const adminAuthFile = path.resolve(__dirname, '../../playwright/.auth/user.json');
const userRoleAuthFile = path.resolve(__dirname, '../../playwright/.auth/role-user.json');

function shouldUseUserRoleStorage(): boolean {
  return Boolean(process.env.ROLE_USER_LOGIN && process.env.ROLE_USER_PASSWORD);
}

async function assertShopHttpHealthy(page: import('@playwright/test').Page): Promise<void> {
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
}

async function assertGuestShopLoginPage(page: import('@playwright/test').Page): Promise<void> {
  await expect(
    page.locator('body.belveb-auth-page'),
    'Guest /shop/ should show standalone portal login (no site header)'
  ).toBeVisible();
  await expect(page.locator('#belveb-auth'), 'Portal auth mount point should be present').toBeVisible();
  await expect(
    page.locator('header.site-header'),
    'Guest /shop/ login page should not include site chrome'
  ).toHaveCount(0);
}

async function assertAuthenticatedShopCatalog(page: import('@playwright/test').Page): Promise<void> {
  const authVisible = await page.locator('body.belveb-auth-page').isVisible({ timeout: 3000 }).catch(() => false);
  expect(
    authVisible,
    'Authenticated /shop/ should not show guest login (session may be missing from storageState)'
  ).toBe(false);

  await expect(page.locator('header.site-header')).toBeVisible();
  await expect(page.locator('main.page-main')).toBeVisible();

  const shopRoot = page.locator('[data-shop]');
  const shopGrid = page.locator('[data-shop-grid]');
  const emptyCatalog = page.locator('.belveb-shop__empty');

  const hasCatalog =
    (await shopRoot.count()) > 0 || (await shopGrid.count()) > 0 || (await emptyCatalog.count()) > 0;

  expect(hasCatalog, '/shop/ should render catalog root [data-shop] or grid/empty state').toBe(true);

  if ((await shopRoot.count()) > 0) {
    await expect(shopRoot).toBeVisible();
  } else if ((await shopGrid.count()) > 0) {
    await expect(shopGrid).toBeVisible();
  } else {
    await expect(emptyCatalog).toBeVisible();
  }
}

async function ensureAdminSession(page: import('@playwright/test').Page): Promise<void> {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
  await page.goto(baseURL);
  await page.waitForLoadState('domcontentloaded');

  const userId = await page.evaluate(() => {
    const bx = (window as unknown as { BX?: { message?: (key: string) => string } }).BX;
    return bx?.message?.('USER_ID') ?? '';
  });

  if (userId && userId !== '0') {
    return;
  }

  const login = process.env.DEV_SITE_LOGIN;
  const password = process.env.DEV_SITE_PASSWORD;
  if (!login || !password) {
    throw new Error(
      'Admin storageState session is not established and DEV_SITE_LOGIN/DEV_SITE_PASSWORD are not set for fallback login'
    );
  }

  await loginAs(page, login, password);
}

/**
 * Shop page read-only: GET /shop/ only (no order/cart mutations).
 * Guests are denied by the folder right (login page, 401 or 403). Authenticated users see the catalog.
 */
test.describe('Shop page (read-only) — guest', () => {
  test.use({ storageState: { cookies: [], origins: [] } });

  test('guest /shop/ shows the login page and no PHP errors', async ({ page }) => {
    const response = await page.goto('/shop/', { waitUntil: 'domcontentloaded' });
    const status = response?.status() ?? 0;
    const content = await page.content();

    expect(status, '/shop/ for a guest should not return 5xx').toBeLessThan(500);
    expect(content.trim().length, '/shop/ body should not be empty').toBeGreaterThan(100);
    expect(content).not.toMatch(/Fatal error/i);
    expect(content).not.toMatch(/Parse error/i);
    expect(content).not.toMatch(/Warning:/);
    expect(content).not.toMatch(/Notice:/);
    expect(content).not.toMatch(/Call to undefined method/i);

    const onAuth = /\/auth(?:\/|$|\?)/i.test(page.url());
    const portalShell = (await page.locator('body.belveb-auth-page').count()) > 0;
    const portalMount = (await page.locator('#belveb-auth').count()) > 0;
    const kernelLogin = (await page.locator('form[name=form_auth]').count()) > 0;
    expect(
      status === 401 || status === 403 || onAuth || portalShell || portalMount || kernelLogin,
      'Guest /shop/ should show the portal login or be denied'
    ).toBe(true);

    if (portalShell) {
      await assertGuestShopLoginPage(page);
    }
  });
});

test.describe('Shop page (read-only) — admin', () => {
  test.use({ storageState: adminAuthFile });

  test.beforeEach(async ({ page }) => {
    await ensureAdminSession(page);
  });

  test('admin can open /shop/ catalog without 5xx or PHP errors', async ({ page }) => {
    await assertShopHttpHealthy(page);
    await assertAuthenticatedShopCatalog(page);
  });
});

test.describe('Shop page (read-only) — USER role', () => {
  const useUserRole = shouldUseUserRoleStorage();

  if (useUserRole) {
    test.use({ storageState: userRoleAuthFile });
  }

  test.beforeEach(async ({ page }) => {
    if (useUserRole) {
      await ensureRoleUserSession(page);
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
    await assertShopHttpHealthy(page);
    await assertAuthenticatedShopCatalog(page);
  });
});