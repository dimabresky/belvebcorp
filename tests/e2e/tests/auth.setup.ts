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
      const contentType = authResponse.headers()['content-type'] || '';
      const bodyText = await authResponse.text().catch(() => '');
      authResponseBody = bodyText.substring(0, 1000).replace(/password[^\s]*?=[^\s&]*/gi, 'password=***').replace(/sessid[^\s]*?=[^\s&]*/gi, 'sessid=***');
      
      console.log('=== AUTH POST RESPONSE ===');
      console.log(`Status: ${authResponseStatus}`);
      console.log(`Content-Type: ${contentType}`);
      console.log(`Body length: ${bodyText.length}`);
      console.log(`Body (first 1000 chars, secrets masked):\n${authResponseBody}`);
      console.log('==========================');
    } else {
      console.log('No auth POST response captured (may be AJAX or different endpoint)');
    }
    
    console.log('Waiting for authentication result (success or error)...');
    const result = await Promise.race([
      page.locator('form[name="form_auth"]').waitFor({ state: 'hidden', timeout: 15000 }).then(() => 'form_hidden'),
      page.locator('#bx-panel, .adm-header, .adm-header-left').waitFor({ state: 'visible', timeout: 15000 }).then(() => 'admin_panel'),
      page.locator('.errortext, .alert-danger, font[color="red"], .adm-info-message-red, .login-popup-error').first().waitFor({ state: 'visible', timeout: 15000 }).then(() => 'error_visible')
    ]).catch(() => 'timeout');
    
    console.log(`Form submitted, authentication result: ${result}`);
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

  const authCheck = await page.evaluate(() => {
    const userId = (window as any).BX?.message?.('USER_ID') || '';
    const hasAdminPanel = !!(document.querySelector('#bx-panel') || document.querySelector('.adm-header') || document.querySelector('.adm-header-left'));
    const authForm = document.querySelector('form[name="form_auth"]');
    const captchaImg = authForm?.querySelector('img[src*="captcha"]');
    const captchaSidInput = authForm?.querySelector('input[name="captcha_sid"]') as HTMLInputElement;
    
    const errorSelectors = ['.errortext', '.alert-danger', 'font[color="red"]', '.adm-info-message-red', '.login-popup-error'];
    let errorText = '';
    for (const sel of errorSelectors) {
      const el = document.querySelector(sel);
      if (el && (el as HTMLElement).offsetParent !== null) {
        errorText = el.textContent?.trim() || '';
        if (errorText) break;
      }
    }
    
    return {
      userId,
      hasAdminPanel,
      url: window.location.href,
      title: document.title,
      captchaImageVisible: !!(captchaImg && (captchaImg as HTMLElement).offsetParent !== null),
      captchaImageSrc: captchaImg?.getAttribute('src') || '',
      captchaSid: captchaSidInput?.value || '',
      authFormVisible: !!(authForm && (authForm as HTMLElement).offsetParent !== null),
      authFormText: authForm?.textContent?.substring(0, 500) || '',
      errorText
    };
  }).catch(() => ({
    userId: '',
    hasAdminPanel: false,
    url: '',
    title: '',
    captchaImageVisible: false,
    captchaImageSrc: '',
    captchaSid: '',
    authFormVisible: false,
    authFormText: '',
    errorText: ''
  }));

  if (!authCheck.userId && !authCheck.hasAdminPanel) {
    console.log('Authentication failed, checking for CAPTCHA or error messages...');
    
    await page.screenshot({ path: path.join(__dirname, '../screenshots/auth-failed.png'), fullPage: true }).catch(() => {});
    console.log('Screenshot saved to screenshots/auth-failed.png');
    
    console.log('=== PAGE STATE AFTER LOGIN ===');
    console.log(`URL: ${authCheck.url}`);
    console.log(`Title: ${authCheck.title}`);
    console.log(`Auth form visible: ${authCheck.authFormVisible}`);
    console.log(`Admin panel visible: ${authCheck.hasAdminPanel}`);
    console.log(`CAPTCHA image visible: ${authCheck.captchaImageVisible}`);
    if (authCheck.captchaImageSrc) {
      console.log(`CAPTCHA image src: ${authCheck.captchaImageSrc}`);
    }
    if (authCheck.captchaSid) {
      console.log(`CAPTCHA sid: ${authCheck.captchaSid}`);
    }
    if (authCheck.errorText) {
      console.log(`Bitrix error: ${authCheck.errorText}`);
    }
    console.log(`Form text preview: ${authCheck.authFormText}`);
    console.log('==============================');
    
    if (authCheck.captchaImageVisible) {
      console.error('=== CAPTCHA IMAGE DETECTED AFTER LOGIN ATTEMPT ===');
      console.error(`HTTP Status: ${statusCode}`);
      console.error(`Auth POST response status: ${authResponseStatus}`);
      if (authResponseBody) {
        console.error(`Auth POST response body:\n${authResponseBody}`);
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
    
    console.error('=== AUTHENTICATION FAILED ===');
    console.error(`HTTP Status: ${statusCode}`);
    console.error(`Auth POST response status: ${authResponseStatus}`);
    if (authResponseBody) {
      console.error(`Auth POST response body:\n${authResponseBody}`);
    }
    console.error('=============================');
    
    throw new Error(
      `Authentication failed: no USER_ID and no admin panel detected.\n` +
      (authCheck.errorText ? `Bitrix error: ${authCheck.errorText}\n` : '') +
      (authResponseBody ? `Auth response: ${authResponseBody}\n` : '') +
      `URL: ${authCheck.url}\n` +
      `Check screenshot in screenshots/auth-failed.png`
    );
  }
  
  console.log(`Successfully authenticated: userId=${authCheck.userId || 'N/A'}, hasAdminPanel=${authCheck.hasAdminPanel}`);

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
