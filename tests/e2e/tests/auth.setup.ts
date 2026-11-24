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

  console.log('Checking login page state...');
  const pageContent = await page.content();
  const bodyText = await page.locator('body').innerText().catch(() => '');
  const authForm = page.locator('form[name="form_auth"]');
  const captchaInputInForm = authForm.locator('input[name="captcha_word"]');
  const captchaImageInForm = authForm.locator('img[src*="captcha"]');
  
  const captchaInputVisible = await captchaInputInForm.isVisible().catch(() => false);
  const captchaImageVisible = await captchaImageInForm.isVisible().catch(() => false);

  console.log('=== LOGIN PAGE STATE ===');
  console.log(`CAPTCHA input visible in form: ${captchaInputVisible}`);
  console.log(`CAPTCHA image visible in form: ${captchaImageVisible}`);
  console.log('========================');

  console.log('Locating auth form...');

  const hasAuthForm = await authForm.count().then(c => c > 0).catch(() => false);
  
  if (!hasAuthForm) {
    console.log('form[name="form_auth"] not found, will use first visible input with tabindex="1"');
  } else {
    console.log('Found form[name="form_auth"], scoping selectors to it');
  }

  console.log('Waiting for login form inputs to be visible...');
  
  try {
    let loginInput;
    let passwordInput;
    let submitButton;
    
    if (hasAuthForm) {
      loginInput = authForm.locator('input[name="USER_LOGIN"]');
      passwordInput = authForm.locator('input[name="USER_PASSWORD"]');
      submitButton = authForm.locator('input[type="submit"], button[type="submit"]');
    } else {
      loginInput = page.locator('input[name="USER_LOGIN"][tabindex="1"]').or(page.locator('input[name="USER_LOGIN"]').first());
      passwordInput = page.locator('input[name="USER_PASSWORD"][tabindex="1"]').or(page.locator('input[name="USER_PASSWORD"]').first());
      submitButton = page.locator('input[type="submit"], button[type="submit"]').first();
    }
    
    await loginInput.waitFor({ state: 'visible', timeout: 10000 });
    console.log('Login input is visible');
    
    await passwordInput.waitFor({ state: 'visible', timeout: 5000 });
    console.log('Password input is visible');

    const loginCount = await page.locator('input[name="USER_LOGIN"]').count();
    const passwordCount = await page.locator('input[name="USER_PASSWORD"]').count();
    console.log(`Page has ${loginCount} USER_LOGIN input(s) and ${passwordCount} USER_PASSWORD input(s) total`);
    
    await loginInput.fill(login);
    console.log('Filled login field');
    
    await passwordInput.fill(password);
    console.log('Filled password field');
    
    await submitButton.click();
    console.log('Clicked submit button');
  } catch (error) {
    const pageUrl = page.url();
    const pageTitle = await page.title();
    const hasUserLoginInHtml = pageContent.includes('name="USER_LOGIN"');
    const hasUserPasswordInHtml = pageContent.includes('name="USER_PASSWORD"');
    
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
      `Login form interaction failed.\n` +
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

  await page.waitForLoadState('networkidle', { timeout: 15000 });

  const authenticatedUserId = await page.evaluate(() => {
    return (window as any).BX?.message?.('USER_ID') || '';
  }).catch(() => '');

  if (!authenticatedUserId) {
    console.log('Authentication failed, checking for CAPTCHA or error messages...');
    
    const authFormAfterLogin = page.locator('form[name="form_auth"]');
    const captchaImageAfterLogin = authFormAfterLogin.locator('img[src*="captcha"]');
    const captchaImageVisibleAfterLogin = await captchaImageAfterLogin.isVisible().catch(() => false);
    
    if (captchaImageVisibleAfterLogin) {
      const pageUrl = page.url();
      const pageTitle = await page.title();
      
      console.error('=== CAPTCHA IMAGE DETECTED AFTER LOGIN ATTEMPT ===');
      console.error(`HTTP Status: ${statusCode}`);
      console.error(`Current URL: ${pageUrl}`);
      console.error(`Page title: ${pageTitle}`);
      console.error('==================================================');
      
      throw new Error(
        `Bitrix shows CAPTCHA on admin login.\n` +
        `This usually happens after repeated failed login attempts.\n` +
        `\nSolutions:\n` +
        `1. Disable CAPTCHA for the admin panel in Bitrix settings\n` +
        `2. Reset the login attempts counter for the E2E test user\n` +
        `3. Whitelist the GitHub Actions IP ranges to skip CAPTCHA\n` +
        `\nDo not try to solve or bypass the CAPTCHA automatically.`
      );
    }
    
    const bodyTextAfterLogin = await page.locator('body').innerText().catch(() => '');
    const errorElement = page.locator('.errortext, .alert-danger, font[color="red"]');
    const errorText = await errorElement.innerText().catch(() => '');
    const pageUrl = page.url();
    const pageTitle = await page.title();
    
    console.error('=== AUTHENTICATION FAILED ===');
    console.error(`HTTP Status: ${statusCode}`);
    console.error(`Current URL: ${pageUrl}`);
    console.error(`Page title: ${pageTitle}`);
    if (errorText) {
      console.error(`Bitrix error message: ${errorText}`);
    }
    console.error('=============================');
    
    throw new Error(
      `Authentication failed: BX.message("USER_ID") is empty after login attempt.\n` +
      (errorText ? `Bitrix error: ${errorText}\n` : '') +
      `Check credentials or server configuration.`
    );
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
