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

const matrix = JSON.parse(fs.readFileSync(matrixPath, 'utf-8')) as Matrix;
const roles = Object.keys(matrix.groups).filter((role) => role !== 'GUEST' && role !== 'ADMIN');

for (const role of roles) {
  setup(`authenticate role ${role}`, async ({ browser }) => {
    setup.setTimeout(90_000);

    if (!fs.existsSync(authDir)) {
      fs.mkdirSync(authDir, { recursive: true });
    }

    const envMeta = matrix.groups[role]?.account_env;
    if (!envMeta?.login || !envMeta?.password) {
      setup.skip(true, `Role ${role}: no account_env in access_matrix.json`);
      return;
    }

    const login = process.env[envMeta.login];
    const password = process.env[envMeta.password];
    const target = path.join(authDir, `role-${role.toLowerCase()}.json`);

    if (!login || !password) {
      setup.skip(
        true,
        `Role ${role}: set environment variables ${envMeta.login} and ${envMeta.password} (values are not logged)`
      );
      return;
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
  });
}