import { test, expect } from '@playwright/test';

test.describe('Deterministic health checks', () => {
  test('home page returns 200 and has no PHP errors', async ({ page }) => {
    const response = await page.goto('/');
    
    expect(response?.status()).toBe(200);
    
    const content = await page.content();
    
    // Check page is not empty
    expect(content.trim().length).toBeGreaterThan(100);
    
    // Detect "Site under construction" stub
    if (content.includes('under construction') || content.includes('Site under construction') || (content.length < 500 && response?.status() === 200)) {
      throw new Error(
        'Site is under construction. The public portal shows a stub page instead of the actual content. ' +
        `Response length: ${content.length} bytes. Expected header.site-header and main.page-main are not present. ` +
        'This usually means the site is in maintenance mode or not properly configured for guest access.'
      );
    }
    
    // Check for PHP errors
    expect(content).not.toMatch(/Fatal error/i);
    expect(content).not.toMatch(/Parse error/i);
    expect(content).not.toMatch(/Warning:/);
    expect(content).not.toMatch(/Notice:/);
    
    // Check basic structure
    await expect(page.locator('header.site-header')).toBeVisible();
    await expect(page.locator('main.page-main')).toBeVisible();
  });

  test('home page has no critical console errors', async ({ page }) => {
    const errors: string[] = [];
    
    page.on('console', (msg) => {
      if (msg.type() === 'error') {
        errors.push(msg.text());
      }
    });

    page.on('pageerror', (error) => {
      errors.push(error.message);
    });

    await page.goto('/');
    
    // Wait for Vue to initialize
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(2000);
    
    // Filter out known non-critical errors (adjust as needed)
    const criticalErrors = errors.filter(error => {
      // Ignore third-party script errors if any
      return !error.includes('third-party-script-that-may-fail');
    });
    
    expect(criticalErrors).toHaveLength(0);
  });

  test('news page loads without errors', async ({ page }) => {
    const response = await page.goto('/news/');
    
    expect(response?.status()).toBe(200);
    
    const content = await page.content();
    expect(content.trim().length).toBeGreaterThan(100);
    expect(content).not.toMatch(/Fatal error/i);
    expect(content).not.toMatch(/Warning:/);
  });

  test('resources page loads without errors', async ({ page }) => {
    const response = await page.goto('/resources/');
    
    expect(response?.status()).toBe(200);
    
    const content = await page.content();
    expect(content.trim().length).toBeGreaterThan(100);
    expect(content).not.toMatch(/Fatal error/i);
    expect(content).not.toMatch(/Warning:/);
  });

  test('booking page loads without errors', async ({ page }) => {
    const response = await page.goto('/booking/');
    
    expect(response?.status()).toBe(200);
    
    const content = await page.content();
    expect(content.trim().length).toBeGreaterThan(100);
    expect(content).not.toMatch(/Fatal error/i);
    expect(content).not.toMatch(/Warning:/);
  });

  test('404 page returns correct status', async ({ page }) => {
    const response = await page.goto('/this-page-does-not-exist-12345/', {
      waitUntil: 'domcontentloaded'
    });
    
    const status = response?.status();
    const content = await page.content();
    
    expect(status).toBe(404);
    
    // Should have 404 content but no PHP errors
    expect(content).not.toMatch(/Fatal error/i);
    expect(content).not.toMatch(/Warning:/);
  });
});
