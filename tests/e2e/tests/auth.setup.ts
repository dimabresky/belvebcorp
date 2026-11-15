import { test as setup, expect } from '@playwright/test';
import path from 'path';
import { fileURLToPath } from 'url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const authFile = path.join(__dirname, '../playwright/.auth/user.json');

setup('authenticate', async ({ page }) => {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
  const login = process.env.DEV_SITE_LOGIN;
  const password = process.env.DEV_SITE_PASSWORD;

  // Navigate to the site
  await page.goto(baseURL);

  // Wait for page to load
  await page.waitForLoadState('domcontentloaded');

  // Check if we need to authenticate
  // The public portal is accessible as guest - no login form on /, /?login=yes, or /auth/
  // Only admin panel has USER_LOGIN/USER_PASSWORD form, which we must NOT use in tests
  
    // Check if already logged in via BX.message('USER_ID')
    const userId = await page.evaluate(() => {
      return (window as any).BX?.message?.('USER_ID') || '';
    }).catch(() => '');

  if (userId) {
    console.log('Already logged in as user', userId);
    await page.context().storageState({ path: authFile });
    return;
  }

  // Look for public login form (not admin panel)
  const hasPublicLoginForm = await page.locator('input[name="USER_LOGIN"]').isVisible().catch(() => false);

  if (!hasPublicLoginForm) {
    // No public login form found - continue as guest
    console.log('No public login form found. Continuing as guest.');
    console.log('Note: Public portal is accessible without authentication.');
    
    // Save guest state
    await page.context().storageState({ path: authFile });
    return;
  }

  // If we have credentials and a public login form, authenticate
  if (!login || !password) {
    console.log('No credentials provided (DEV_SITE_LOGIN/DEV_SITE_PASSWORD not set).');
    console.log('Continuing as guest.');
    await page.context().storageState({ path: authFile });
    return;
  }

  // Fill in credentials
  await page.fill('input[name="USER_LOGIN"]', login);
  await page.fill('input[name="USER_PASSWORD"]', password);

  // Submit the form
  await page.click('input[type="submit"], button[type="submit"]');

  // Wait for navigation
  await page.waitForLoadState('networkidle', { timeout: 15000 });

    // Verify login via BX.message('USER_ID')
    const newUserId = await page.evaluate(() => {
      return (window as any).BX?.message?.('USER_ID') || '';
    }).catch(() => '');

  if (newUserId) {
    console.log('Successfully logged in as user', newUserId);
  } else {
    console.log('Login may have failed, but continuing (portal accessible as guest)');
  }

  // Save state
  await page.context().storageState({ path: authFile });
});
