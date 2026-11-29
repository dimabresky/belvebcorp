import { test, expect } from '@playwright/test';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const matrixPath = path.resolve(__dirname, '../../../../config/access_matrix.json');
const idsPath = path.resolve(__dirname, '../../fixtures/access-ids.json');

type Check = {
  id: string;
  role: string;
  kind: string;
  url: string;
  expect: string;
  requires?: string;
  note?: string;
};

type Matrix = {
  checks: Check[];
  signatures: Record<string, string[]>;
};

const report: Record<string, Record<string, 'pass' | 'fail' | 'skipped' | 'fixme'>> = {};

function resolveUrl(template: string, ids: Record<string, unknown>): string {
  return template.replace(/\{(iblock|type|user):([^}]+)\}/g, (_match, kind, key) => {
    if (kind === 'iblock') {
      const map = (ids.iblock ?? {}) as Record<string, number>;
      return map[key] !== undefined ? String(map[key]) : `{unresolved:${key}}`;
    }
    if (kind === 'type') {
      const map = (ids.type ?? {}) as Record<string, string>;
      return map[key] !== undefined ? map[key] : `{unresolved:${key}}`;
    }
    const map = (ids.user ?? {}) as Record<string, number>;
    return map[key] !== undefined ? String(map[key]) : `{unresolved:${key}}`;
  });
}

function hasUnresolvedPlaceholders(url: string): boolean {
  return url.includes('{unresolved:') || /\{[^}]+\}/.test(url);
}

function storageForRole(role: string): string | undefined {
  if (role === 'GUEST') {
    return undefined;
  }
  if (role === 'ADMIN') {
    return 'playwright/.auth/user.json';
  }
  return `playwright/.auth/role-${role.toLowerCase()}.json`;
}

function enabledRequires(): Set<string> {
  const raw = process.env.ACCESS_ENABLED_REQUIRES ?? '';
  return new Set(raw.split(',').map((s) => s.trim()).filter(Boolean));
}

const matrix = JSON.parse(fs.readFileSync(matrixPath, 'utf-8')) as Matrix;
const ids = fs.existsSync(idsPath)
  ? (JSON.parse(fs.readFileSync(idsPath, 'utf-8')) as Record<string, unknown>)
  : {};

const byRole = new Map<string, Check[]>();
for (const check of matrix.checks) {
  const list = byRole.get(check.role) ?? [];
  list.push(check);
  byRole.set(check.role, list);
}

for (const [role, checks] of byRole) {
  test.describe(role, () => {
    const storage = storageForRole(role);
    if (storage) {
      test.use({ storageState: storage });
    }

    for (const check of checks) {
      const title = `${check.id} ${check.role} ${check.expect} ${check.url}`;

      test(title, async ({ page }, testInfo) => {
        if (check.requires && !enabledRequires().has(check.requires)) {
          report[check.role] ??= {};
          report[check.role][check.id] = 'fixme';
          test.fixme(true, `Blocked by ${check.requires}`);
          return;
        }

        if (storage && !fs.existsSync(path.resolve(__dirname, '../..', storage))) {
          report[check.role] ??= {};
          report[check.role][check.id] = 'skipped';
          test.skip(true, `No storage state for ${check.role}`);
          return;
        }

        const url = resolveUrl(check.url, ids);
        if (hasUnresolvedPlaceholders(url)) {
          report[check.role] ??= {};
          report[check.role][check.id] = 'skipped';
          test.skip(true, 'Unresolved placeholders (run setup_access.php --dump-ids on server)');
          return;
        }

        await page.route('**', (route) => {
          const method = route.request().method();
          if (['POST', 'PUT', 'DELETE', 'PATCH'].includes(method)) {
            const reqUrl = route.request().url();
            const isAdminLogin = reqUrl.includes('/bitrix/admin/') || reqUrl.includes('login=yes');
            if (!isAdminLogin) {
              return route.abort('blockedbyclient');
            }
          }
          return route.continue();
        });

        const response = await page.goto(url, { waitUntil: 'domcontentloaded' });
        const status = response?.status() ?? 0;
        const body = await page.content();

        const isDeny = () => {
          if (status === 401 || status === 403) {
            return true;
          }
          if (body.includes('form_auth') || body.includes('belveb-auth-page')) {
            return true;
          }
          if (/Доступ запрещён|Недостаточно прав/i.test(body)) {
            return true;
          }
          return false;
        };

        const isAllow = () => {
          if (status >= 500) {
            return false;
          }
          if (isDeny()) {
            return false;
          }
          if (/Fatal error|Parse error/i.test(body)) {
            return false;
          }
          if (check.kind === 'admin' || check.kind === 'ajax') {
            if (check.kind === 'admin') {
              return body.includes('adm-workarea') || body.includes('bx-panel');
            }
            return status === 403 || isDeny();
          }
          return body.includes('site-header') || status === 200;
        };

        let ok = false;
        if (check.expect === 'deny') {
          ok = check.kind === 'ajax' ? status === 403 || isDeny() : isDeny();
        } else if (check.expect === 'allow' || check.expect === 'allow_readonly') {
          ok = isAllow();
          if (ok && check.expect === 'allow_readonly') {
            const hasSave = await page.locator('input[name=save], input[name=apply]').count();
            ok = hasSave === 0;
          }
        }

        report[check.role] ??= {};
        report[check.role][check.id] = ok ? 'pass' : 'fail';
        expect(ok, `check ${check.id} failed for ${check.role} ${url}`).toBe(true);
      });
    }
  });
}

test.afterAll(() => {
  const outDir = path.resolve(__dirname, '../../test-results');
  fs.mkdirSync(outDir, { recursive: true });
  fs.writeFileSync(path.join(outDir, 'access-report.json'), JSON.stringify(report, null, 2));
});