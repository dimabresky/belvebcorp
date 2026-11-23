import { test as setup, expect } from '@playwright/test';
import path from 'path';
import { fileURLToPath } from 'url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const authFile = path.join(__dirname, '../playwright/.auth/user.json');

setup('authenticate', async ({ page }) => {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
  const login = process.env.DEV_SITE_LOGIN;
  const password = process.env.DEV_SITE_PASSWORD;

  if (!login || !password) {
    console.log('No credentials provided (DEV_SITE_LOGIN/DEV_SITE_PASSWORD not set).');
    console.log('Tests will run as guest. This may fail if the site requires authentication.');
    
    await page.goto(baseURL);
    await page.waitForLoadState('domcontentloaded');
    await page.context().storageState({ path: authFile });
    return;
  }

  console.log('Authenticating via /bitrix/admin/ with provided credentials');

  await page.goto(`${baseURL}/bitrix/admin/`);
  await page.waitForLoadState('domcontentloaded');

  const hasLoginForm = await page.locator('input[name="USER_LOGIN"]').isVisible({ timeout: 5000 }).catch(() => false);

  if (!hasLoginForm) {
    const userId = await page.evaluate(() => {
      return (window as any).BX?.message?.('USER_ID') || '';
    }).catch(() => '');

    if (userId) {
      console.log('Already logged in as user', userId);
      await page.goto(baseURL);
      await page.waitForLoadState('domcontentloaded');
      await page.context().storageState({ path: authFile });
      return;
    }

    throw new Error('Login form not found and user is not authenticated. Cannot proceed.');
  }

  await page.fill('input[name="USER_LOGIN"]', login);
  await page.fill('input[name="USER_PASSWORD"]', password);
  await page.click('input[type="submit"], button[type="submit"]');

  await page.waitForLoadState('networkidle', { timeout: 15000 });

  const userId = await page.evaluate(() => {
    return (window as any).BX?.message?.('USER_ID') || '';
  }).catch(() => '');

  if (!userId) {
    throw new Error('Authentication failed: BX.message("USER_ID") is empty after login attempt. Check credentials or server configuration.');
  }

  console.log('Successfully authenticated as user', userId);

  await page.goto(baseURL);
  await page.waitForLoadState('domcontentloaded');

  const headerVisible = await page.locator('header.site-header').isVisible({ timeout: 5000 }).catch(() => false);

  if (!headerVisible) {
    const content = await page.content();
    if (content.includes('under construction') || content.includes('Site under construction') || content.length < 500) {
      throw new Error('Site appears to be under construction. Expected header.site-header is not visible. Response length: ' + content.length);
    }
    throw new Error('Authentication succeeded but header.site-header is not visible. Site may be misconfigured or inaccessible.');
  }

  console.log('Authentication verified: header.site-header is visible');

  await page.context().storageState({ path: authFile });
});
