import { test, expect } from '@playwright/test';

test.describe('Deterministic health checks', () => {
  test('home page returns 200 and has no PHP errors', async ({ page }) => {
    const response = await page.goto('/');
    
    expect(response?.status()).toBe(200);
    
    const content = await page.content();
    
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
    expect(content).not.toMatch(/Fatal error/i);
    expect(content).not.toMatch(/Warning:/);
  });

  test('resources page loads without errors', async ({ page }) => {
    const response = await page.goto('/resources/');
    
    expect(response?.status()).toBe(200);
    
    const content = await page.content();
    expect(content).not.toMatch(/Fatal error/i);
    expect(content).not.toMatch(/Warning:/);
  });

  test('booking page loads without errors', async ({ page }) => {
    const response = await page.goto('/booking/');
    
    expect(response?.status()).toBe(200);
    
    const content = await page.content();
    expect(content).not.toMatch(/Fatal error/i);
    expect(content).not.toMatch(/Warning:/);
  });

  test('404 page returns correct status', async ({ page }) => {
    const response = await page.goto('/this-page-does-not-exist-12345/', {
      waitUntil: 'domcontentloaded'
    });
    
    expect(response?.status()).toBe(404);
    
    const content = await page.content();
    // Should have 404 content but no PHP errors
    expect(content).not.toMatch(/Fatal error/i);
    expect(content).not.toMatch(/Warning:/);
  });
});
