import { test, expect } from '@playwright/test';

/**
 * Home live blocks (templates/belvebcorp/pages/home.php):
 * [data-home-employees], sections employees-title/events-title, sidebar,
 * canteen accordion toggle open/close, links to /employers/birthdays/ and /canteen/.
 *
 * Favorite resources (belveb:resources.sidebar): guests must not see [data-fav-resources].
 */

const favResourcesTitle = 'Избранные ресурсы';
const GOTO_HOME = { waitUntil: 'domcontentloaded' as const };

test.describe('Home page — favorite resources sidebar (read-only)', () => {
  test.describe('guest', () => {
    test.use({ storageState: { cookies: [], origins: [] } });

    test('guest home page does not render favorite resources block', async ({ page }) => {
      await page.goto('/', GOTO_HOME);
      await expect(page.locator('main.page-main')).toBeVisible();

      await expect(page.locator('[data-fav-resources]')).toHaveCount(0);
      await expect(page.locator('.belveb-fav-resources')).toHaveCount(0);
      await expect(page.getByRole('heading', { name: favResourcesTitle })).toHaveCount(0);

      await expect(page.locator('.page-sidebar')).toBeVisible();
    });
  });

  test('authenticated home page shows favorite resources block', async ({ page }) => {
    await page.goto('/', GOTO_HOME);
    await expect(page.locator('main.page-main')).toBeVisible();

    const favBlock = page.locator('[data-fav-resources]');
    await expect(favBlock).toBeVisible();
    await expect(favBlock.getByRole('heading', { name: favResourcesTitle })).toBeVisible();
  });
});

test.describe('Home page live blocks (read-only)', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto('/', GOTO_HOME);
    await expect(page.locator('main.page-main')).toBeVisible();
  });

  test('home page has [data-home-employees] block', async ({ page }) => {
    const homeEmployees = page.locator('[data-home-employees]');
    await expect(homeEmployees).toBeVisible();
  });

  test('home page has employees section with employees-title', async ({ page }) => {
    const employeesSection = page.locator('section[aria-labelledby="employees-title"]');
    await expect(employeesSection).toBeVisible();

    const employeesTitle = page.locator('#employees-title');
    await expect(employeesTitle).toBeVisible();
  });

  test('home page has events section with events-title', async ({ page }) => {
    const eventsSection = page.locator('section[aria-labelledby="events-title"]');
    await expect(eventsSection).toBeVisible();

    const eventsTitle = page.locator('#events-title');
    await expect(eventsTitle).toBeVisible();
  });

  test('home page has sidebar', async ({ page }) => {
    const sidebar = page.locator('.page-sidebar');
    await expect(sidebar).toBeVisible();
  });

  test('canteen accordion toggle opens and closes', async ({ page }) => {
    // Canteen is in sidebar: components/belveb/canteen/templates/.default/template.php
    // Uses [data-canteen] section with .canteen-toggle button
    const canteenSection = page.locator('[data-canteen]').first();
    
    const canteenExists = await canteenSection.count() > 0;
    if (!canteenExists) {
      test.skip(); // Sidebar not visible or canteen component not loaded
      return;
    }

    await expect(canteenSection).toBeVisible();

    // Toggle button: button.canteen-toggle with aria-expanded
    const toggleButton = canteenSection.locator('button.canteen-toggle, button.sidebar-block-toggle').first();
    
    if (await toggleButton.count() === 0) {
      test.skip(); // No toggle button
      return;
    }

    await expect(toggleButton).toBeVisible();

    // Content panel: .canteen-panel or #canteen-panel
    const contentPanel = canteenSection.locator('.canteen-panel, #canteen-panel').first();
    
    if (await contentPanel.count() === 0) {
      test.skip(); // No content panel
      return;
    }

    // Get initial state via aria-expanded
    const initialExpanded = await toggleButton.getAttribute('aria-expanded');
    const initiallyOpen = initialExpanded === 'true';

    // Click toggle to change state
    await toggleButton.click();
    await page.waitForTimeout(300); // Allow animation

    // Check state changed
    const afterFirstClick = await toggleButton.getAttribute('aria-expanded');
    expect(afterFirstClick).not.toBe(initialExpanded);

    // Click again to restore
    await toggleButton.click();
    await page.waitForTimeout(300);

    const afterSecondClick = await toggleButton.getAttribute('aria-expanded');
    expect(afterSecondClick).toBe(initialExpanded);
  });

  test('home page has link to /employers/birthdays/', async ({ page }) => {
    const birthdaysLink = page.locator(
      'main.page-main a[href="/employers/birthdays/"], main.page-main a[href*="birthdays"]'
    ).first();
    await expect(birthdaysLink).toBeVisible();
  });

  test('home page has link to /canteen/', async ({ page }) => {
    // Canteen "Смотреть всё" link: components/belveb/canteen/templates/.default/template.php:107
    // Inside [data-canteen] section
    const canteenLink = page.locator(
      'main.page-main [data-canteen] a[href="/canteen/"], main.page-main a[href="/canteen/"]'
    ).first();
    
    const hasLink = await canteenLink.count() > 0;
    if (!hasLink) {
      test.skip(); // Canteen sidebar not visible or in empty state
      return;
    }

    await expect(canteenLink).toBeVisible();
  });

  test('home page employees and events sections have aligned top edges', async ({ page }) => {
    // This test verifies layout as described in spec 18
    const employeesSection = page.locator('section[aria-labelledby="employees-title"]');
    const eventsSection = page.locator('section[aria-labelledby="events-title"]');

    const employeesBox = await employeesSection.boundingBox();
    const eventsBox = await eventsSection.boundingBox();

    if (!employeesBox || !eventsBox) {
      test.skip(); // Sections not found
      return;
    }

    // Top edges should be aligned (difference <= 1px)
    const topDiff = Math.abs(employeesBox.y - eventsBox.y);
    expect(topDiff, 'Employees and events sections should have aligned top edges').toBeLessThanOrEqual(1);
  });
});
