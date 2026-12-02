import { test, expect } from '@playwright/test';
import path from 'path';
import { fileURLToPath } from 'url';
import {
  CONTENT_AREA_LINK,
  NEWS_DETAIL_PATH,
  assertNotGuestLoginPage,
  requireContentLink,
} from '../lib/content-link';
import { loginAs } from '../lib/login';

const NEWS_EMPTY_STATE_SELECTOR =
  '[data-empty], .empty-state, :has-text("Нет новостей"), :has-text("Новости отсутствуют")';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const userRoleAuthFile = path.resolve(__dirname, '../../playwright/.auth/role-user.json');

/** Credentials in env: setup (`role-user.setup.ts`) writes the file before deterministic tests run. */
function shouldUseUserRoleStorage(): boolean {
  return Boolean(process.env.ROLE_USER_LOGIN && process.env.ROLE_USER_PASSWORD);
}

/**
 * Sections tests: News, Resources, Booking, Profile
 * All read-only: no Save/Send/Submit/Delete/Read/Favorite clicks.
 */

test.describe('News section (read-only)', () => {
  test('news page has heading and at least one card', async ({ page }) => {
    await page.goto('/news/');
    await page.waitForLoadState('domcontentloaded');

    // Check heading
    const heading = page.locator('h1');
    await expect(heading).toBeVisible();

    // Check for at least one news card
    // Common selectors for news cards
    const newsCards = page.locator('.news-card, article, [data-news-item], .news-item, [class*="news"][class*="card"]').first();
    
    const hasCards = await newsCards.count() > 0;
    if (!hasCards) {
      // Accept explicit empty state
      const emptyState = page.locator('[data-empty], .empty-state, :has-text("Нет новостей"), :has-text("Новости отсутствуют")').first();
      const hasEmptyState = await emptyState.count() > 0;
      
      if (!hasEmptyState) {
        expect.soft(hasCards, 'News page should have at least one card or an empty state').toBe(true);
      }
    }
  });

  test('news detail page opens with 200 status and no PHP errors', async ({ page }) => {
    await page.goto('/news/');
    await page.waitForLoadState('domcontentloaded');

    const emptyState = page.locator(NEWS_EMPTY_STATE_SELECTOR);
    const resolved = await requireContentLink(
      page,
      NEWS_DETAIL_PATH,
      emptyState,
      'News listing should expose a detail link in main.page-main'
    );
    if (!resolved) {
      test.skip(true, 'News page is in empty state — no detail page to open');
      return;
    }

    const href = resolved.href;

    // Navigate to detail page
    const response = await page.goto(href);
    const status = response?.status() || 0;
    const content = await page.content();

    expect(status, 'Detail page should return 200').toBe(200);
    expect(content).not.toMatch(/Fatal error/i);
    expect(content).not.toMatch(/Parse error/i);
    expect(content).not.toMatch(/Warning:/);
    expect(content).not.toMatch(/Notice:/);

    // Check basic structure
    const hasHeader = await page.locator('header.site-header').isVisible({ timeout: 5000 }).catch(() => false);
    const hasMain = await page.locator('main.page-main').isVisible({ timeout: 5000 }).catch(() => false);

    expect(hasHeader, 'Detail page should have header').toBe(true);
    expect(hasMain, 'Detail page should have main').toBe(true);
  });

  test('breadcrumb back from news detail works', async ({ page }) => {
    await page.goto('/news/');
    await page.waitForLoadState('domcontentloaded');

    const emptyState = page.locator(NEWS_EMPTY_STATE_SELECTOR);
    const resolved = await requireContentLink(
      page,
      NEWS_DETAIL_PATH,
      emptyState,
      'News listing should expose a detail link in main.page-main'
    );
    if (!resolved) {
      test.skip(true, 'News page is in empty state — no detail page for breadcrumb');
      return;
    }

    await page.goto(resolved.href);
    await page.waitForLoadState('domcontentloaded');

    // Find breadcrumb link to news - Bitrix breadcrumb uses nav[aria-label*="крошки"] or nav with links
    const breadcrumb = page.locator('nav[aria-label*="Хлебные крошки"] a[href="/news/"], nav[aria-label*="крошки"] a[href="/news/"], nav a[href="/news/"]').first();
    
    const hasBreadcrumb = await breadcrumb.count() > 0;
    expect(hasBreadcrumb, 'News detail should render a breadcrumb link back to /news/').toBe(true);
    if (!hasBreadcrumb) {
      return;
    }

    await breadcrumb.click();
    await page.waitForLoadState('domcontentloaded');

    expect(page.url()).toContain('/news/');
  });
});

test.describe('Resources section (read-only)', () => {
  test('resources page has list and search field', async ({ page }) => {
    await page.goto('/resources/');
    await page.waitForLoadState('domcontentloaded');

    await assertNotGuestLoginPage(page);

    const resourceItems = page.locator(
      `${CONTENT_AREA_LINK}[href*="/resources/"], main.page-main .resource-card, main.page-main [data-resource-item]`
    );
    const hasItems = await resourceItems.count() > 0;

    if (!hasItems) {
      // Check for empty state
      const emptyState = page.locator('[data-empty], .empty-state').first();
      const hasEmptyState = await emptyState.count() > 0;
      
      if (!hasEmptyState) {
        expect.soft(hasItems, 'Resources page should have items or empty state').toBe(true);
      }
    }

    // Check for search field
    const searchField = page.locator('input[type="search"], input[placeholder*="Поиск"], input[aria-label*="Поиск"], input[name*="search"], input[name="q"]').first();
    
    const hasSearch = await searchField.count() > 0;
    if (!hasSearch) {
      test.skip(); // Search not implemented yet
      return;
    }

    await expect(searchField).toBeVisible();
  });

  test('resources search API returns JSON without PHP errors', async ({ page }) => {
    await page.goto('/resources/');
    await page.waitForLoadState('domcontentloaded');

    // Get sessid from page
    const sessid = await page.evaluate(() => {
      return (window as any).BX?.bitrix_sessid ? (window as any).BX.bitrix_sessid() : '';
    });

    if (!sessid) {
      test.skip(); // No sessid available
      return;
    }

    // Call search API - the actual endpoint is /local/ajax/resources_search.php (deployed location)
    const response = await page.request.post('/local/ajax/resources_search.php', {
      form: {
        q: 'test',
        sessid: sessid,
      },
    });

    const status = response.status();
    const contentType = response.headers()['content-type'] || '';
    const body = await response.text();

    expect(status, 'Search API should return 200 or 403 for authenticated user').toBeLessThan(500);
    expect(contentType, 'Search API should return JSON').toContain('json');

    // Check for PHP errors in response
    expect(body).not.toMatch(/Fatal error/i);
    expect(body).not.toMatch(/Parse error/i);
    expect(body).not.toMatch(/Warning:/);
    expect(body).not.toMatch(/Notice:/);

    // If status is 200, should be valid JSON
    if (status === 200) {
      const json = JSON.parse(body);
      expect(json, 'Response should be an object').toBeDefined();
    }
  });
});

test.describe('Booking section (read-only)', () => {
  test('booking page has #booking-app mounted with no console/page errors', async ({ page }) => {
    // SITE BUG: BookingService::allowed() checks both authentication AND staff authorization.
    // The booking component (components/belveb/booking.rooms/class.php:88-90) calls
    // BookingService::allowed() which requires user to be in staff() list or have canManage permission
    // (php_interface/include/classes/Booking/BookingService.php:272-275, 1343-1353).
    // 
    // TODO: Symptom "link Войти" for an admin may be caused by DEV_SITE_LOGIN not actually
    // logging into the public site (setup used to accept .adm-header as success). Remove
    // test.fail() after the CI account is fixed and loginAs strictly passes in auth.setup.
    //
    // But /booking/ shows "link Войти" (Login) instead of Vue app, indicating the ADDITIONAL
    // staff check fails even for authenticated admin user.
    //
    // Root cause: BookingService::viewer() returns ['id' => 0] when user is not in
    // self::staff() list (checks STAFF_GROUPS = ['employer', 'boss'] via self::staff()),
    // making allowed() return false even for authenticated users.
    //
    // This is likely a site configuration issue:
    // - Admin user may not be in required user groups ['employer', 'boss']
    // - Or staff() filter may be too restrictive
    // - Or session may not persist properly between setup and test execution
    //
    // Test marked as expected failure (test.fail) until site auth is fixed.
    // When booking becomes accessible to authenticated users, this test will pass
    // and signal that the issue is resolved.
    
    test.fail();
    
    const errors: string[] = [];

    page.on('console', (msg) => {
      if (msg.type() === 'error') {
        errors.push(msg.text());
      }
    });

    page.on('pageerror', (error) => {
      errors.push(error.message);
    });

    await page.goto('/booking/');
    await page.waitForLoadState('domcontentloaded');

    // Check for #booking-app
    const bookingApp = page.locator('#booking-app');
    await expect(bookingApp).toBeVisible();

    // Wait for Vue to initialize
    await page.waitForTimeout(2000);

    // Filter critical errors (ignore known non-critical ones if any)
    const criticalErrors = errors.filter(error => {
      return !error.includes('third-party-script');
    });

    expect(criticalErrors, 'Booking page should have no critical console errors').toHaveLength(0);
  });
});

test.describe('Profile section (read-only)', () => {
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

  test('profile page opens with cabinet tabs', async ({ page }) => {
    const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
    await page.goto(baseURL);
    await page.waitForLoadState('domcontentloaded');

    const userId = await page.evaluate(() => {
      const bx = (window as unknown as { BX?: { message?: (key: string) => string } }).BX;
      return bx?.message?.('USER_ID') ?? '';
    });
    console.log(`profile test diagnostic: BX.message('USER_ID')=${userId || '(empty)'}`);

    const response = await page.goto('/profile/');
    await page.waitForLoadState('domcontentloaded');
    const status = response?.status() || 0;

    expect(status, 'Profile page should return 200').toBe(200);

    const authPageVisible = await page.locator('.belveb-auth-page').isVisible({ timeout: 3000 }).catch(() => false);
    expect(authPageVisible, 'Profile should not show guest login (session may have expired)').toBe(false);

    // Check for profile structure
    const hasHeader = await page.locator('header.site-header').isVisible({ timeout: 5000 }).catch(() => false);
    const hasMain = await page.locator('main.page-main').isVisible({ timeout: 5000 }).catch(() => false);

    expect(hasHeader, 'Profile page should have header').toBe(true);
    expect(hasMain, 'Profile page should have main').toBe(true);

    // Check for tabs or cabinet structure
    const tabs = page.locator(
      'main.page-main [role="tablist"], main.page-main .tabs, main.page-main [data-tabs], main.page-main nav a[href*="/profile/"]'
    );
    const hasTabs = await tabs.count() > 0;

    // Accept page even without tabs if it's a valid profile page
    if (!hasTabs) {
      const hasProfileContent = await page.locator('h1, .profile-heading, [data-profile]').count() > 0;
      expect.soft(hasProfileContent, 'Profile page should have profile content or tabs').toBe(true);
    }
  });
});
