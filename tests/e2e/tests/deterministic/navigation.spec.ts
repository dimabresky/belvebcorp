import { test, expect } from '@playwright/test';

/**
 * Section crawl: list of URLs from code plus links collected from header and sidebar.
 * Each: status 200 (not 5xx), non-empty, no Fatal error/Parse error/Warning:/Notice:,
 * header.site-header and main.page-main visible.
 * Use test.step per URL with soft assertions so one broken page doesn't hide others.
 */

test.describe('Navigation and section crawl (read-only)', () => {
  const knownSections = [
    '/departments/',
    '/employers/',
    '/employers/birthdays/',
    '/employers/awards/',
    '/employers/career/',
    '/employers/absent/',
    '/employers/new/',
    '/employers/media/',
    '/profile/',
    '/profile/awards/',
    '/profile/notifications/',
    '/leisure/',
    '/discount/',
    '/canteen/',
    '/about/obedineniya/',
    '/about/chronicle/',
    '/resources/obedineniya/',
    '/resources/blagotvoritelnost/',
    '/resources/edi/',
  ];

  test('known sections return 200 and have basic structure', async ({ page }) => {
    for (const url of knownSections) {
      await test.step(url, async () => {
        const response = await page.goto(url, { waitUntil: 'domcontentloaded' });
        const status = response?.status() || 0;
        const content = await page.content();

        // Soft assertions: one broken page doesn't hide others
        expect.soft(status, `${url} should return 200`).toBe(200);
        expect.soft(status, `${url} should not return 5xx`).toBeLessThan(500);
        expect.soft(content.trim().length, `${url} should not be empty`).toBeGreaterThan(100);

        // Check for PHP errors
        expect.soft(content, `${url} should not have Fatal error`).not.toMatch(/Fatal error/i);
        expect.soft(content, `${url} should not have Parse error`).not.toMatch(/Parse error/i);
        expect.soft(content, `${url} should not have Warning:`).not.toMatch(/Warning:/);
        expect.soft(content, `${url} should not have Notice:`).not.toMatch(/Notice:/);

        // Check basic structure if status is 200
        if (status === 200) {
          const hasHeader = await page.locator('header.site-header').isVisible({ timeout: 5000 }).catch(() => false);
          const hasMain = await page.locator('main.page-main').isVisible({ timeout: 5000 }).catch(() => false);

          expect.soft(hasHeader, `${url} should have header.site-header`).toBe(true);
          expect.soft(hasMain, `${url} should have main.page-main`).toBe(true);
        }
      });
    }
  });

  test('collect and crawl links from header and sidebar on home', async ({ page }) => {
    await page.goto('/');

    // Wait for page to load
    await page.waitForLoadState('domcontentloaded');

    // Collect links from header
    const headerLinks = await page.locator('header.site-header a[href]').evaluateAll((elements) => {
      return elements
        .map((el) => (el as HTMLAnchorElement).href)
        .filter((href) => {
          try {
            const url = new URL(href);
            // Same origin, not anchor, not mailto, not tel, not logout, not bitrix admin
            return (
              url.origin === window.location.origin &&
              !href.includes('#') &&
              !href.startsWith('mailto:') &&
              !href.startsWith('tel:') &&
              !href.includes('logout=yes') &&
              !href.includes('/bitrix/')
            );
          } catch {
            return false;
          }
        });
    });

    // Collect links from sidebar
    const sidebarLinks = await page.locator('.page-sidebar a[href]').evaluateAll((elements) => {
      return elements
        .map((el) => (el as HTMLAnchorElement).href)
        .filter((href) => {
          try {
            const url = new URL(href);
            return (
              url.origin === window.location.origin &&
              !href.includes('#') &&
              !href.startsWith('mailto:') &&
              !href.startsWith('tel:') &&
              !href.includes('logout=yes') &&
              !href.includes('/bitrix/')
            );
          } catch {
            return false;
          }
        });
    }).catch(() => [] as string[]);

    // Dedupe and normalize
    const allLinks = [...new Set([...headerLinks, ...sidebarLinks])].map((href) => {
      try {
        const url = new URL(href);
        return url.pathname;
      } catch {
        return href;
      }
    });

    // Crawl each link
    for (const path of allLinks) {
      await test.step(`collected: ${path}`, async () => {
        const response = await page.goto(path, { waitUntil: 'domcontentloaded' });
        const status = response?.status() || 0;
        const content = await page.content();

        expect.soft(status, `${path} should return 200`).toBe(200);
        expect.soft(status, `${path} should not return 5xx`).toBeLessThan(500);
        expect.soft(content.trim().length, `${path} should not be empty`).toBeGreaterThan(100);

        expect.soft(content, `${path} should not have Fatal error`).not.toMatch(/Fatal error/i);
        expect.soft(content, `${path} should not have Parse error`).not.toMatch(/Parse error/i);
        expect.soft(content, `${path} should not have Warning:`).not.toMatch(/Warning:/);
        expect.soft(content, `${path} should not have Notice:`).not.toMatch(/Notice:/);

        if (status === 200) {
          const hasHeader = await page.locator('header.site-header').isVisible({ timeout: 5000 }).catch(() => false);
          const hasMain = await page.locator('main.page-main').isVisible({ timeout: 5000 }).catch(() => false);

          expect.soft(hasHeader, `${path} should have header.site-header`).toBe(true);
          expect.soft(hasMain, `${path} should have main.page-main`).toBe(true);
        }
      });
    }
  });
});
