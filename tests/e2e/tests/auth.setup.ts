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

  console.log('Waiting for login form to load in DOM...');
  
  try {
    await page.locator('input[name="USER_LOGIN"]').waitFor({ state: 'attached', timeout: 10000 });
    console.log('Login form found in DOM');
    
    const loginInput = page.locator('input[name="USER_LOGIN"]');
    const passwordInput = page.locator('input[name="USER_PASSWORD"]');
    
    const isLoginInputEnabled = await loginInput.isEnabled().catch(() => false);
    const isPasswordInputEnabled = await passwordInput.isEnabled().catch(() => false);
    
    if (!isLoginInputEnabled || !isPasswordInputEnabled) {
      throw new Error('Login form inputs are disabled');
    }
    
    console.log('Login form inputs are enabled and ready');
  } catch (error) {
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
    console.error(`Error: ${error}`);
    console.error(`Body text preview (first 500 chars): ${bodyText.substring(0, 500)}`);
    console.error('======================');
    
    throw new Error(
      `Login form not ready for interaction.\n` +
      `Error: ${error}\n` +
      `HTTP Status: ${statusCode}\n` +
      `Current URL: ${pageUrl}\n` +
      `Page title: ${pageTitle}\n` +
      `Content length: ${pageContent.length} bytes\n` +
      `Has input[name="USER_LOGIN"] in HTML: ${hasUserLoginInHtml}\n` +
      `Has input[name="USER_PASSWORD"] in HTML: ${hasUserPasswordInHtml}\n` +
      `\nCheck screenshot and trace artifacts for actual page state.`
    );
  }

  console.log('Filling login form (forcing interaction to bypass visibility checks)...');
  await page.locator('input[name="USER_LOGIN"]').fill(login, { force: true });
  await page.locator('input[name="USER_PASSWORD"]').fill(password, { force: true });
  
  console.log('Submitting login form...');
  const submitButton = page.locator('input[type="submit"], button[type="submit"]').first();
  await submitButton.click({ force: true });

  await page.waitForLoadState('networkidle', { timeout: 15000 });

  const authenticatedUserId = await page.evaluate(() => {
    return (window as any).BX?.message?.('USER_ID') || '';
  }).catch(() => '');

  if (!authenticatedUserId) {
    throw new Error('Authentication failed: BX.message("USER_ID") is empty after login attempt. Check credentials or server configuration.');
  }

  console.log('Successfully authenticated as user', authenticatedUserId);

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
