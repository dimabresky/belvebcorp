import { test, expect } from '@playwright/test';
import type { Browser, BrowserContext, Page } from '@playwright/test';
import fs from 'fs';
import path from 'path';
import { fileURLToPath } from 'url';
import { loginAs } from '../lib/login';
import {
  formatCheckFailureMessage,
  finalUrlIsUserEdit,
  gotoForCheck,
  hasIblockAdminList,
  hasUserEditForm,
  isAccessDenied,
  isSuccessHttpStatus,
  adminNavigationUrlsMatch,
  probeAbsenceAdminList,
} from './access-detect';
import { ensureDeptColleague } from './dept-colleague';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const matrixPath = path.resolve(__dirname, '../../../../config/access_matrix.json');
const idsPath = path.resolve(__dirname, '../../fixtures/access-ids.json');
const authDir = path.resolve(__dirname, '../../playwright/.auth');

const EMPTY_STORAGE = { cookies: [] as [], origins: [] as [] };
const VIEWPORT = { width: 1600, height: 900 };

type Check = {
  id: string;
  role: string;
  kind: string;
  url: string;
  expect: string;
  requires?: string;
  note?: string;
};

type MatrixGroup = {
  account_env?: { login?: string; password?: string };
};

type Matrix = {
  checks: Check[];
  groups: Record<string, MatrixGroup>;
  signatures: Record<string, string[]>;
};

const report: Record<string, Record<string, 'pass' | 'fail' | 'skipped' | 'fixme'>> = {};

test.describe.configure({ mode: 'parallel' });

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

function enabledRequires(): Set<string> {
  const raw = process.env.ACCESS_ENABLED_REQUIRES ?? '';
  return new Set(raw.split(',').map((s) => s.trim()).filter(Boolean));
}

function authStoragePath(role: string): string | undefined {
  if (role === 'GUEST') {
    return undefined;
  }
  return path.join(authDir, `role-${role.toLowerCase()}.json`);
}

function resolveRoleCredentials(role: string): { login: string; password: string } | null {
  if (role === 'ADMIN') {
    const login = process.env.DEV_SITE_LOGIN;
    const password = process.env.DEV_SITE_PASSWORD;
    if (!login || !password) {
      return null;
    }
    return { login, password };
  }

  const envMeta = matrix.groups[role]?.account_env;
  if (!envMeta?.login || !envMeta?.password) {
    return null;
  }
  const login = process.env[envMeta.login];
  const password = process.env[envMeta.password];
  if (!login || !password) {
    return null;
  }
  return { login, password };
}

async function refreshRoleSession(role: string): Promise<string> {
  const target = authStoragePath(role);
  if (!target) {
    throw new Error(`No storage path for role ${role}`);
  }

  const creds = resolveRoleCredentials(role);
  if (!creds) {
    throw new Error(`Missing credentials for role ${role}`);
  }

  fs.mkdirSync(authDir, { recursive: true });

  const { chromium } = await import('@playwright/test');
  const browser = await chromium.launch();
  try {
    const context = await browser.newContext({
      storageState: EMPTY_STORAGE,
      viewport: VIEWPORT,
    });
    const page = await context.newPage();
    try {
      await loginAs(page, creds.login, creds.password);
      await context.storageState({ path: target });
    } finally {
      await context.close();
    }
  } finally {
    await browser.close();
  }

  return target;
}

function userIds(): Record<string, number> {
  const block = ids.user;
  if (!block || typeof block !== 'object') {
    return {};
  }
  return block as Record<string, number>;
}

async function openPageForRole(browser: Browser, role: string, roleAuthFile: string | undefined): Promise<{ page: Page; context: BrowserContext }> {
  if (role === 'GUEST' || !roleAuthFile) {
    const context = await browser.newContext({ storageState: EMPTY_STORAGE, viewport: VIEWPORT });
    const page = await context.newPage();
    return { page, context };
  }

  const context = await browser.newContext({
    storageState: roleAuthFile,
    viewport: VIEWPORT,
  });
  const page = await context.newPage();
  return { page, context };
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
    let roleAuthFile: string | undefined;

    test.beforeAll(async ({ browser }) => {
      if (role === 'GUEST') {
        return;
      }

      const creds = resolveRoleCredentials(role);
      if (!creds) {
        return;
      }

      test.setTimeout(role === 'DEPT_MANAGER' ? 300_000 : 120_000);
      roleAuthFile = await refreshRoleSession(role);

      if (role === 'DEPT_MANAGER' && roleAuthFile) {
        const users = userIds();
        const managerId = users.DEPT_MANAGER;
        if (!managerId || managerId < 1) {
          throw new Error('DEPT_COLLEAGUE: DEPT_MANAGER user id missing in access-ids.json');
        }
        const groups = (ids.group ?? {}) as Record<string, number>;
        const globalDeptManagerGid = groups.DEPT_MANAGER ?? 0;
        const site = process.env.SITE_URL ?? '';
        const adminCreds = resolveRoleCredentials('ADMIN');
        if (!adminCreds) {
          throw new Error(
            'DEPT_COLLEAGUE: ADMIN credentials required to resolve department colleague'
          );
        }
        const adminAuthFile = await refreshRoleSession('ADMIN');
        const { colleagueId, managerDept } = await ensureDeptColleague(
          browser,
          roleAuthFile,
          adminAuthFile,
          site,
          managerId,
          globalDeptManagerGid,
          users,
          groups
        );
        ids.user = users;
        if (colleagueId === managerId) {
          throw new Error('DEPT_COLLEAGUE: resolved colleague must not equal DEPT_MANAGER');
        }
      }
    });

    for (const check of checks) {
      const title = `${check.id} ${check.role} ${check.expect} ${check.url}`;

      test(title, async ({ browser }) => {
        if (check.requires && !enabledRequires().has(check.requires)) {
          report[check.role] ??= {};
          report[check.role][check.id] = 'fixme';
          test.fixme(true, `Blocked by ${check.requires}`);
          return;
        }

        if (role !== 'GUEST') {
          const creds = resolveRoleCredentials(role);
          if (!creds) {
            report[check.role] ??= {};
            report[check.role][check.id] = 'skipped';
            test.skip(true, `Missing credentials for ${role}`);
            return;
          }
          if (!roleAuthFile || !fs.existsSync(roleAuthFile)) {
            report[check.role] ??= {};
            report[check.role][check.id] = 'skipped';
            test.skip(true, `No storage state for ${role} (beforeAll login did not run)`);
            return;
          }
        }

        const url = resolveUrl(check.url, ids);
        if (hasUnresolvedPlaceholders(url)) {
          report[check.role] ??= {};
          report[check.role][check.id] = 'skipped';
          test.skip(true, 'Unresolved placeholders (run setup_access.php --dump-ids on server)');
          return;
        }

        const { page, context } = await openPageForRole(browser, role, roleAuthFile);

        try {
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

          const response = await gotoForCheck(page, url);
          const status = response?.status() ?? 0;
          const finalUrl = page.url();
          const visibleText = await page.locator('body').innerText().catch(() => '');
          const denyCtx = { status, finalUrl, visibleText };

          const isDeny = async () => isAccessDenied(page, denyCtx);

          const isAllow = async () => {
            if (!isSuccessHttpStatus(status)) {
              return false;
            }
            if (/Fatal error|Parse error/i.test(visibleText)) {
              return false;
            }

            if (await isDeny()) {
              return false;
            }

            if (check.kind === 'public_panel') {
              const panel = page.locator('#bx-panel');
              await panel.first().waitFor({ state: 'attached', timeout: 15_000 }).catch(() => {});
              return (await panel.count()) > 0 && (await panel.first().isVisible().catch(() => false));
            }

            if (check.kind === 'admin' || check.kind === 'ajax') {
              if (check.kind === 'admin') {
                const body = await page.content();
                return body.includes('adm-workarea') || (await page.locator('#bx-panel').count()) > 0;
              }
              return status === 403 || (await isDeny());
            }

            return (await page.locator('.site-header').count()) > 0;
          };

          let ok = false;
          let failureSubstep: string | undefined;
          if (check.expect === 'deny') {
            if (check.kind === 'public_panel') {
              const panel = page.locator('#bx-panel');
              ok = (await panel.count()) === 0 || !(await panel.first().isVisible().catch(() => false));
              if (!ok) {
                ok = await isDeny();
              }
            } else if (check.kind === 'ajax') {
              ok = status === 403 || (await isDeny());
            } else {
              ok = await isDeny();
            }
          } else if (check.expect === 'allow' || check.expect === 'allow_readonly') {
            ok = await isAllow();
            if (ok && check.id === 'dept_manager-474') {
              const usersMap = (ids.user ?? {}) as Record<string, number>;
              const colleagueId = usersMap.DEPT_COLLEAGUE;
              ok =
                colleagueId > 0 &&
                finalUrlIsUserEdit(finalUrl, colleagueId) &&
                (await hasUserEditForm(page));
            }
            if (check.id === 'dept_manager-478' || check.id === 'dept_manager-479') {
              const urlOk = adminNavigationUrlsMatch(finalUrl, url);
              const listOk = await hasIblockAdminList(page);
              if (!urlOk) {
                failureSubstep = 'final-url';
              } else if (!listOk) {
                failureSubstep = 'iblock-element-list-missing';
              }
              ok = urlOk && listOk;
            }
            if (check.id === 'dept_manager-480') {
              const probe = await probeAbsenceAdminList(page, finalUrl, url);
              if (!probe.urlOk) {
                failureSubstep = 'final-url';
              } else if (probe.denied) {
                failureSubstep = 'access-denied-text';
              } else if (!probe.visible) {
                failureSubstep = 'absence-list-not-visible';
              }
              ok = probe.urlOk && probe.visible && !probe.denied;
            }
            const skipSaveReadonly = new Set(['dept_manager-478', 'dept_manager-479', 'dept_manager-480']);
            if (ok && check.expect === 'allow_readonly' && !skipSaveReadonly.has(check.id)) {
              const hasSave = await page.locator(
                'input[name=save]:not([disabled]), input[name=apply]:not([disabled])'
              ).count();
              if (hasSave > 0) {
                failureSubstep = 'unexpected-save-control';
              }
              ok = hasSave === 0;
            }
          }

          report[check.role] ??= {};
          report[check.role][check.id] = ok ? 'pass' : 'fail';
          expect(
            ok,
            formatCheckFailureMessage(check.id, check.role, url, status, finalUrl, failureSubstep)
          ).toBe(true);
        } finally {
          await context.close();
        }
      });
    }
  });
}

test.afterAll(() => {
  const outDir = path.resolve(__dirname, '../../test-results');
  fs.mkdirSync(outDir, { recursive: true });
  fs.writeFileSync(path.join(outDir, 'access-report.json'), JSON.stringify(report, null, 2));
});