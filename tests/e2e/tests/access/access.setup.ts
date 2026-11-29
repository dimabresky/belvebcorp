import { test as setup } from '@playwright/test';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import { loginAs } from '../lib/login';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const matrixPath = path.resolve(__dirname, '../../../../config/access_matrix.json');
const authDir = path.resolve(__dirname, '../../playwright/.auth');

type MatrixGroup = {
  account_env?: { login?: string; password?: string };
};

type Matrix = {
  groups: Record<string, MatrixGroup>;
};

setup('authenticate roles', async ({ browser }) => {
  if (!fs.existsSync(authDir)) {
    fs.mkdirSync(authDir, { recursive: true });
  }

  const matrix = JSON.parse(fs.readFileSync(matrixPath, 'utf-8')) as Matrix;
  const roles = Object.keys(matrix.groups).filter((role) => role !== 'GUEST' && role !== 'ADMIN');

  for (const role of roles) {
    const envMeta = matrix.groups[role]?.account_env;
    if (!envMeta?.login || !envMeta?.password) {
      console.log(`Skip role ${role}: no account_env in matrix`);
      continue;
    }

    const login = process.env[envMeta.login];
    const password = process.env[envMeta.password];
    const target = path.join(authDir, `role-${role.toLowerCase()}.json`);

    if (!login || !password) {
      console.log(`Skip role ${role}: set ${envMeta.login} and ${envMeta.password}`);
      continue;
    }

    const context = await browser.newContext();
    const rolePage = await context.newPage();
    try {
      const authCheck = await loginAs(rolePage, login, password);
      console.log(`Role ${role} authenticated: userId=${authCheck.userId}`);
      await context.storageState({ path: target });
      console.log(`Saved storage state for ${role} -> ${target}`);
    } finally {
      await context.close();
    }
  }
});