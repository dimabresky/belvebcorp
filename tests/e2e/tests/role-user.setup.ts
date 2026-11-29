import { test as setup } from '@playwright/test';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import { loginAs } from './lib/login';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const authDir = path.resolve(__dirname, '../playwright/.auth');
const target = path.join(authDir, 'role-user.json');

setup('authenticate USER role for deterministic tests', async ({ page }) => {
  setup.setTimeout(90_000);

  const login = process.env.ROLE_USER_LOGIN;
  const password = process.env.ROLE_USER_PASSWORD;

  if (!login || !password) {
    setup.skip(
      true,
      'Set ROLE_USER_LOGIN and ROLE_USER_PASSWORD for USER storage state (profile test falls back to fresh DEV_SITE login)'
    );
    return;
  }

  if (!fs.existsSync(authDir)) {
    fs.mkdirSync(authDir, { recursive: true });
  }

  const authCheck = await loginAs(page, login, password);
  console.log(`USER role authenticated for deterministic tests: userId=${authCheck.userId}`);
  await page.context().storageState({ path: target });
});