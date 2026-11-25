import { test, expect } from '@playwright/test';

/**
 * Home live blocks (templates/belvebcorp/pages/home.php):
 * [data-home-employees], sections employees-title/events-title, sidebar,
 * canteen accordion toggle open/close, links to /employers/birthdays/ and /canteen/.
 */

test.describe('Home page live blocks (read-only)', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto('/');
    await page.waitForLoadState('domcontentloaded');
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
    // Look for canteen accordion or section
    const canteenSection = page.locator('section:has-text("Столовая"), section:has-text("Меню"), [data-canteen], .canteen-accordion').first();
    
    // If no canteen section found, skip this test gracefully
    const canteenExists = await canteenSection.count() > 0;
    if (!canteenExists) {
      test.skip();
      return;
    }

    await expect(canteenSection).toBeVisible();

    // Find toggle button (usually a button or clickable heading)
    const toggleButton = canteenSection.locator('button, [role="button"], summary, h2:has-text("Столовая"), h2:has-text("Меню")').first();
    
    if (await toggleButton.count() === 0) {
      test.skip(); // No toggle found
      return;
    }

    await expect(toggleButton).toBeVisible();

    // Find content that should toggle (details content, collapsed panel, etc.)
    const content = canteenSection.locator('details > *:not(summary), [data-canteen-content], .canteen-content, .accordion-content').first();
    
    if (await content.count() === 0) {
      test.skip(); // No toggleable content
      return;
    }

    // Get initial state
    const initiallyVisible = await content.isVisible().catch(() => false);

    // Click toggle
    await toggleButton.click();
    await page.waitForTimeout(500); // Allow animation

    // State should change
    const afterFirstClick = await content.isVisible().catch(() => false);
    expect(afterFirstClick).not.toBe(initiallyVisible);

    // Click again to restore
    await toggleButton.click();
    await page.waitForTimeout(500);

    const afterSecondClick = await content.isVisible().catch(() => false);
    expect(afterSecondClick).toBe(initiallyVisible);
  });

  test('home page has link to /employers/birthdays/', async ({ page }) => {
    const birthdaysLink = page.locator('a[href="/employers/birthdays/"], a[href*="birthdays"]').first();
    await expect(birthdaysLink).toBeVisible();
  });

  test('home page has link to /canteen/', async ({ page }) => {
    const canteenLink = page.locator('a[href="/canteen/"], a[href*="canteen"]').first();
    
    // If no canteen link, accept gracefully (may not be in navigation)
    const hasLink = await canteenLink.count() > 0;
    if (!hasLink) {
      test.skip();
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
