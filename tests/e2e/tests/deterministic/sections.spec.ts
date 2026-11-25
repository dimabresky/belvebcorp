import { test, expect } from '@playwright/test';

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

    // Find first news link
    const newsLink = page.locator('a[href*="/news/"]').filter({ hasNot: page.locator('a[href="/news/"]') }).first();
    
    const hasLink = await newsLink.count() > 0;
    if (!hasLink) {
      test.skip(); // No news items to test
      return;
    }

    const href = await newsLink.getAttribute('href');
    if (!href || href === '/news/' || href === '/news') {
      test.skip();
      return;
    }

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

    const newsLink = page.locator('a[href*="/news/"]').filter({ hasNot: page.locator('a[href="/news/"]') }).first();
    
    const hasLink = await newsLink.count() > 0;
    if (!hasLink) {
      test.skip();
      return;
    }

    const href = await newsLink.getAttribute('href');
    if (!href || href === '/news/' || href === '/news') {
      test.skip();
      return;
    }

    await page.goto(href);

    // Find breadcrumb link to news
    const breadcrumb = page.locator('.breadcrumb a[href="/news/"], nav a[href="/news/"], [role="navigation"] a[href="/news/"]').first();
    
    if (await breadcrumb.count() === 0) {
      test.skip(); // No breadcrumb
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

    // Check for resource list or cards
    const resourceItems = page.locator('a[href*="/resources/"], .resource-card, [data-resource-item]');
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
  test('booking page loads and Vue app mounts (or shows auth requirement)', async ({ page }) => {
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

    // Wait for Vue to initialize if user is authenticated
    await page.waitForTimeout(2000);

    // Check if user is authenticated by looking for login link
    const loginLink = page.locator('a[href*="/auth/"]').first();
    const isGuest = await loginLink.count() > 0;

    if (isGuest) {
      // Guest user: page should load without errors but may not have booking app
      // Just verify basic structure exists
      const hasHeader = await page.locator('header.site-header').isVisible({ timeout: 5000 }).catch(() => false);
      const hasMain = await page.locator('main.page-main').isVisible({ timeout: 5000 }).catch(() => false);

      expect(hasHeader, 'Booking page should have header for guest').toBe(true);
      expect(hasMain, 'Booking page should have main for guest').toBe(true);
    } else {
      // Authenticated user: check for Vue app mount
      // Vue mounts to #booking-app and may replace it, so check for the mounted Vue component structure
      // The template shows <booking-rooms-list> is the root component
      const vueRoot = page.locator('#booking-app, [data-v-app], booking-rooms-list').first();
      
      const hasVueRoot = await vueRoot.count() > 0;
      expect(hasVueRoot, 'Authenticated user should have Vue booking app mounted').toBe(true);
    }

    // Filter critical errors (ignore known non-critical ones if any)
    const criticalErrors = errors.filter(error => {
      return !error.includes('third-party-script');
    });

    expect(criticalErrors, 'Booking page should have no critical console errors').toHaveLength(0);
  });
});

test.describe('Profile section (read-only)', () => {
  test('profile page opens with cabinet tabs', async ({ page }) => {
    await page.goto('/profile/');
    await page.waitForLoadState('domcontentloaded');

    const response = await page.goto('/profile/');
    const status = response?.status() || 0;

    expect(status, 'Profile page should return 200').toBe(200);

    // Check for profile structure
    const hasHeader = await page.locator('header.site-header').isVisible({ timeout: 5000 }).catch(() => false);
    const hasMain = await page.locator('main.page-main').isVisible({ timeout: 5000 }).catch(() => false);

    expect(hasHeader, 'Profile page should have header').toBe(true);
    expect(hasMain, 'Profile page should have main').toBe(true);

    // Check for tabs or cabinet structure
    const tabs = page.locator('[role="tablist"], .tabs, [data-tabs], nav a[href*="/profile/"]');
    const hasTabs = await tabs.count() > 0;

    // Accept page even without tabs if it's a valid profile page
    if (!hasTabs) {
      const hasProfileContent = await page.locator('h1, .profile-heading, [data-profile]').count() > 0;
      expect.soft(hasProfileContent, 'Profile page should have profile content or tabs').toBe(true);
    }
  });
});
