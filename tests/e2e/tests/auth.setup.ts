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
  const captchaSidInput = authForm.locator('input[name="captcha_sid"]');
  
  const captchaInputVisible = await captchaInputInForm.isVisible().catch(() => false);
  const captchaImageVisible = await captchaImageInForm.isVisible().catch(() => false);
  const captchaImageSrc = captchaImageVisible ? await captchaImageInForm.getAttribute('src').catch(() => '') : '';
  const captchaSid = await captchaSidInput.getAttribute('value').catch(() => '');

  console.log('=== LOGIN PAGE STATE ===');
  console.log(`CAPTCHA input visible in form: ${captchaInputVisible}`);
  console.log(`CAPTCHA image visible in form: ${captchaImageVisible}`);
  if (captchaImageSrc) {
    console.log(`CAPTCHA image src: ${captchaImageSrc}`);
  }
  if (captchaSid) {
    console.log(`CAPTCHA sid: ${captchaSid}`);
  }
  console.log('========================');

  console.log('Locating auth form...');

  const hasAuthForm = await authForm.count().then(c => c > 0).catch(() => false);
  
  if (!hasAuthForm) {
    throw new Error('form[name="form_auth"] not found. Cannot proceed with login.');
  }

  console.log('Found form[name="form_auth"], waiting for login form inputs to be visible...');

  let authResponseStatus = 0;
  let authResponseBody = '';

  try {
    const loginInput = authForm.locator('input[name="USER_LOGIN"]');
    const passwordInput = authForm.locator('input[name="USER_PASSWORD"]');
    const submitButton = authForm.locator('input[type="submit"], button[type="submit"]');
    
    await loginInput.waitFor({ state: 'visible', timeout: 10000 });
    console.log('Login input is visible in form_auth');
    
    await passwordInput.waitFor({ state: 'visible', timeout: 5000 });
    console.log('Password input is visible in form_auth');

    const loginCount = await page.locator('input[name="USER_LOGIN"]').count();
    const passwordCount = await page.locator('input[name="USER_PASSWORD"]').count();
    console.log(`Page has ${loginCount} USER_LOGIN input(s) and ${passwordCount} USER_PASSWORD input(s) total`);
    
    await loginInput.fill(login);
    console.log('Filled login field in form_auth');
    
    await passwordInput.fill(password);
    console.log('Filled password field in form_auth');
    
    console.log('Setting up response interceptor for auth POST...');
    const authResponsePromise = page.waitForResponse(
      response => {
        const url = response.url();
        const method = response.request().method();
        return method === 'POST' && (url.includes('/bitrix/admin/') || url.includes('login=yes'));
      },
      { timeout: 20000 }
    ).catch(() => null);
    
    console.log('Submitting form and waiting for result...');
    await passwordInput.press('Enter');
    
    const authResponse = await authResponsePromise;
    if (authResponse) {
      authResponseStatus = authResponse.status();
      const bodyText = await authResponse.text().catch(() => '');
      authResponseBody = bodyText.substring(0, 1000).replace(/password[^\s]*?=[^\s&]*/gi, 'password=***').replace(/sessid[^\s]*?=[^\s&]*/gi, 'sessid=***');
      console.log(`Auth POST response: status ${authResponseStatus}, body length ${bodyText.length}`);
    } else {
      console.log('No auth POST response captured (may be AJAX or different endpoint)');
    }
    
    console.log('Waiting for authentication result (success or error)...');
    await Promise.race([
      page.locator('form[name="form_auth"]').waitFor({ state: 'hidden', timeout: 15000 }).then(() => 'form_hidden'),
      page.locator('#bx-panel, .adm-header').waitFor({ state: 'visible', timeout: 15000 }).then(() => 'admin_panel'),
      page.locator('.errortext, .alert-danger, font[color="red"], .adm-info-message-red, .login-popup-error').first().waitFor({ state: 'visible', timeout: 15000 }).then(() => 'error_visible')
    ]).catch(() => 'timeout');
    
    console.log('Form submitted, checking authentication result');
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

  await page.waitForTimeout(1000);

  const authenticatedUserId = await page.evaluate(() => {
    return (window as any).BX?.message?.('USER_ID') || '';
  }).catch(() => '');

  if (!authenticatedUserId) {
    console.log('Authentication failed, checking for CAPTCHA or error messages...');
    
    await page.screenshot({ path: path.join(__dirname, '../screenshots/auth-failed.png'), fullPage: true }).catch(() => {});
    console.log('Screenshot saved to screenshots/auth-failed.png');
    
    const authFormAfterLogin = page.locator('form[name="form_auth"]');
    const captchaImageAfterLogin = authFormAfterLogin.locator('img[src*="captcha"]');
    const captchaImageVisibleAfterLogin = await captchaImageAfterLogin.isVisible().catch(() => false);
    const captchaImageSrcAfterLogin = captchaImageVisibleAfterLogin ? await captchaImageAfterLogin.getAttribute('src').catch(() => '') : '';
    const captchaSidAfterLogin = await authFormAfterLogin.locator('input[name="captcha_sid"]').getAttribute('value').catch(() => '');
    
    if (captchaImageVisibleAfterLogin) {
      const pageUrl = page.url();
      const pageTitle = await page.title();
      
      console.error('=== CAPTCHA IMAGE DETECTED AFTER LOGIN ATTEMPT ===');
      console.error(`HTTP Status: ${statusCode}`);
      console.error(`Auth POST response status: ${authResponseStatus}`);
      if (authResponseBody) {
        console.error(`Auth POST response body (first 1000 chars, secrets masked):\n${authResponseBody}`);
      }
      console.error(`Current URL: ${pageUrl}`);
      console.error(`Page title: ${pageTitle}`);
      if (captchaImageSrcAfterLogin) {
        console.error(`CAPTCHA image src: ${captchaImageSrcAfterLogin}`);
      }
      if (captchaSidAfterLogin) {
        console.error(`CAPTCHA sid: ${captchaSidAfterLogin}`);
      }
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
    
    const errorElement = page.locator('.errortext, .alert-danger, font[color="red"], .adm-info-message-red, .login-popup-error');
    const errorCount = await errorElement.count();
    let errorText = '';
    
    if (errorCount > 0) {
      const errorVisible = await errorElement.first().isVisible().catch(() => false);
      if (errorVisible) {
        errorText = await errorElement.first().innerText({ timeout: 2000 }).catch(() => '');
      }
    }
    
    const pageUrl = page.url();
    const pageTitle = await page.title();
    const authFormText = await authFormAfterLogin.innerText({ timeout: 2000 }).catch(() => '');
    const formTextPreview = authFormText.substring(0, 500);
    
    console.error('=== AUTHENTICATION FAILED ===');
    console.error(`HTTP Status: ${statusCode}`);
    console.error(`Auth POST response status: ${authResponseStatus}`);
    if (authResponseBody) {
      console.error(`Auth POST response body (first 1000 chars, secrets masked):\n${authResponseBody}`);
    }
    console.error(`Current URL: ${pageUrl}`);
    console.error(`Page title: ${pageTitle}`);
    if (errorText) {
      console.error(`Bitrix error message: ${errorText}`);
    }
    console.error(`Form text preview (first 500 chars): ${formTextPreview}`);
    console.error('=============================');
    
    throw new Error(
      `Authentication failed: BX.message("USER_ID") is empty after login attempt.\n` +
      (errorText ? `Bitrix error: ${errorText}\n` : '') +
      `URL: ${pageUrl}\n` +
      `Check screenshot in screenshots/auth-failed.png\n` +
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
