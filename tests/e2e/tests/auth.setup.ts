import { test as setup, expect } from '@playwright/test';
import path from 'path';

const authFile = path.join(__dirname, '../playwright/.auth/user.json');

setup('authenticate', async ({ page }) => {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
  const login = process.env.DEV_SITE_LOGIN;
  const password = process.env.DEV_SITE_PASSWORD;

  if (!login || !password) {
    throw new Error(
      'DEV_SITE_LOGIN and DEV_SITE_PASSWORD must be set. ' +
      'Set them as GitHub secrets and pass to the workflow.'
    );
  }

  // Navigate to the site - it should redirect to auth form
  await page.goto(baseURL);

  // Wait for Bitrix auth form
  // Bitrix standard auth form has inputs with names 'USER_LOGIN' and 'USER_PASSWORD'
  await page.waitForSelector('input[name="USER_LOGIN"]', { timeout: 10000 });

  // Fill in credentials (DO NOT log them)
  await page.fill('input[name="USER_LOGIN"]', login);
  await page.fill('input[name="USER_PASSWORD"]', password);

  // Submit the form
  await page.click('input[type="submit"], button[type="submit"]');

  // Wait for successful navigation (auth cookie set)
  await page.waitForURL((url) => !url.pathname.includes('auth'), { timeout: 15000 });

  // Verify we're logged in by checking for a known element (e.g., logout link or user profile)
  await expect(page.locator('text=/Выйти|Выход/i')).toBeVisible({ timeout: 10000 });

  // Save signed-in state
  await page.context().storageState({ path: authFile });
});
