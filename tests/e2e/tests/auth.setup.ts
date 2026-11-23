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

  const response = await page.goto(`${baseURL}/bitrix/admin/`);
  const statusCode = response?.status() || 0;
  console.log(`Admin page responded with status: ${statusCode}`);
  
  await page.waitForLoadState('networkidle', { timeout: 10000 });

  let hasLoginForm = await page.locator('input[name="USER_LOGIN"]').isVisible({ timeout: 2000 }).catch(() => false);

  if (!hasLoginForm) {
    console.log('Login form not immediately visible, waiting additional 2 seconds for JS to load...');
    await page.waitForTimeout(2000);
    hasLoginForm = await page.locator('input[name="USER_LOGIN"]').isVisible({ timeout: 3000 }).catch(() => false);
  }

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

    const pageContent = await page.content();
    const pageUrl = page.url();
    const pageTitle = await page.title();
    const hasUserLoginInHtml = pageContent.includes('name="USER_LOGIN"');
    const hasUserPasswordInHtml = pageContent.includes('name="USER_PASSWORD"');
    const bodyText = await page.locator('body').innerText().catch(() => 'Unable to get body text');
    
    console.error('=== DIAGNOSTIC INFO ===');
    console.error(`HTTP Status: ${statusCode}`);
    console.error(`Current URL: ${pageUrl}`);
    console.error(`Page title: ${pageTitle}`);
    console.error(`Content length: ${pageContent.length} bytes`);
    console.error(`Has USER_LOGIN in HTML: ${hasUserLoginInHtml}`);
    console.error(`Has USER_PASSWORD in HTML: ${hasUserPasswordInHtml}`);
    console.error(`Body text preview (first 500 chars): ${bodyText.substring(0, 500)}`);
    console.error('======================');
    
    throw new Error(
      `Login form not found and user is not authenticated. Cannot proceed.\n` +
      `HTTP Status: ${statusCode}\n` +
      `Current URL: ${pageUrl}\n` +
      `Page title: ${pageTitle}\n` +
      `Content length: ${pageContent.length} bytes\n` +
      `Has input[name="USER_LOGIN"] in HTML: ${hasUserLoginInHtml}\n` +
      `Has input[name="USER_PASSWORD"] in HTML: ${hasUserPasswordInHtml}\n` +
      `Possible causes:\n` +
      `1. IP/region restriction blocking GitHub Actions runners\n` +
      `2. User-Agent filtering\n` +
      `3. CAPTCHA or bot protection\n` +
      `4. Server redirecting to different page\n` +
      `5. Admin panel completely disabled for external IPs\n` +
      `Check screenshot and trace artifacts for actual page content.`
    );
  }

  await page.fill('input[name="USER_LOGIN"]', login);
  await page.fill('input[name="USER_PASSWORD"]', password);
  
  const submitButton = page.locator('input[type="submit"], button[type="submit"]').first();
  await submitButton.click();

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
