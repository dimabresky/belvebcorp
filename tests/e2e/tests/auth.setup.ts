import { test as setup } from '@playwright/test';
import path from 'path';
import { fileURLToPath } from 'url';
import { loginAs } from './lib/login';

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
  const authCheck = await loginAs(page, login, password);
  console.log(`Successfully authenticated: userId=${authCheck.userId}, hasAdminPanel=${authCheck.hasAdminPanel}`);

  await page.goto(`${baseURL}/profile/`);
  await page.waitForLoadState('domcontentloaded');

  const authPageVisible = await page.locator('.belveb-auth-page').isVisible({ timeout: 3000 }).catch(() => false);
  if (authPageVisible) {
    throw new Error(
      'Authentication setup failed: /profile/ shows belveb-auth-page (guest login). ' +
        'Credentials may be wrong, or the account must change password / complete OTP.'
    );
  }

  const headerVisible = await page.locator('header.site-header').isVisible({ timeout: 10000 }).catch(() => false);
  if (!headerVisible) {
    const content = await page.content();
    if (content.includes('under construction') || content.includes('Site under construction') || content.length < 500) {
      throw new Error(
        'Site appears to be under construction. Expected header.site-header on /profile/ is not visible. Response length: ' +
          content.length
      );
    }
    throw new Error(
      'Authentication succeeded in loginAs but /profile/ has no header.site-header. ' +
        'Session may not apply to closed portal pages.'
    );
  }

  console.log('Authentication verified: /profile/ shows header.site-header without belveb-auth-page');

  await page.context().storageState({ path: authFile });
});