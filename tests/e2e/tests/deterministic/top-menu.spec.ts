import { test, expect } from '@playwright/test';
import type { APIRequestContext, Page } from '@playwright/test';
import path from 'path';
import { fileURLToPath } from 'url';
import { loginAs } from '../lib/login';
import { ensureRoleUserSession } from '../lib/ensure-role-session';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const userRoleAuthFile = path.resolve(__dirname, '../../playwright/.auth/role-user.json');

const MENU_NAV_SELECTOR = 'header.site-header nav.site-nav[aria-label="Основное меню"]';

function shouldUseUserRoleStorage(): boolean {
  return Boolean(process.env.ROLE_USER_LOGIN && process.env.ROLE_USER_PASSWORD);
}

function isValidNavigationHref(href: string): boolean {
  const value = href.trim();
  if (value === '' || value === '#' || /^javascript:/i.test(value)) {
    return false;
  }
  return true;
}

type MenuLink = {
  text: string;
  href: string;
  level: 'top' | 'dropdown';
};

async function collectTopMenuLinks(page: Page): Promise<MenuLink[]> {
  const nav = page.locator(MENU_NAV_SELECTOR);
  await expect(nav, 'Desktop top menu nav should be visible in header').toBeVisible();

  return nav.locator('.site-nav-item').evaluateAll((items) => {
    const links: MenuLink[] = [];
    for (const item of items) {
      const top = item.querySelector(':scope > a.site-nav-link');
      if (top) {
        links.push({
          text: (top.textContent ?? '').replace(/\s+/g, ' ').trim(),
          href: top.getAttribute('href') ?? '',
          level: 'top',
        });
      }
      item.querySelectorAll(':scope > .site-nav-drop a[href]').forEach((anchor) => {
        links.push({
          text: (anchor.textContent ?? '').replace(/\s+/g, ' ').trim(),
          href: anchor.getAttribute('href') ?? '',
          level: 'dropdown',
        });
      });
    }
    return links;
  });
}

/**
 * Guest may read only the home page, «О банке» except chronicle and obedineniya, and «Досуг».
 * Login, core and static files stay open so the form and assets still load.
 */
function isGuestReadablePath(pathname: string): boolean {
  const path = pathname.startsWith('/') ? pathname : `/${pathname}`;
  const folder = path.endsWith('/') ? path : `${path}/`;

  if (path === '/' || path === '/index.php') {
    return true;
  }
  if (folder.startsWith('/auth/') || folder.startsWith('/local/') || folder.startsWith('/upload/')) {
    return true;
  }
  if (folder.startsWith('/bitrix/') && !folder.startsWith('/bitrix/admin/')) {
    return true;
  }
  if (folder.startsWith('/leisure/')) {
    return true;
  }
  if (path === '/about' || folder.startsWith('/about/')) {
    return !folder.startsWith('/about/chronicle/') && !folder.startsWith('/about/obedineniya/');
  }

  return false;
}

function looksLikeGuestDeny(status: number, finalUrl: string, body: string): boolean {
  if (status === 401 || status === 403) {
    return true;
  }
  if (/\/auth(?:\/|$|\?)/i.test(finalUrl)) {
    return true;
  }
  if (
    body.includes('belveb-auth-page') ||
    body.includes('id="belveb-auth"') ||
    body.includes("id='belveb-auth'")
  ) {
    return true;
  }

  return /<form[^>]*name=["']form_auth["']/i.test(body);
}

async function assertTopMenuHealthy(
  page: Page,
  request: APIRequestContext,
  guest = false
): Promise<void> {
  const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
  const origin = new URL(baseURL).origin;

  await page.goto('/', { waitUntil: 'domcontentloaded' });

  const links = await collectTopMenuLinks(page);
  expect(links.length, 'Top menu should contain at least one item').toBeGreaterThan(0);

  const missingLink: string[] = [];
  const emptyText: string[] = [];

  for (const item of links) {
    if (item.text === '') {
      emptyText.push(`${item.level}: href=${item.href || '(empty)'}`);
    }
    if (!isValidNavigationHref(item.href)) {
      missingLink.push(`${item.level}: «${item.text || '(no text)'}» → ${item.href || '(empty)'}`);
    }
  }

  expect(
    emptyText,
    `Top menu items without visible text:\n${emptyText.join('\n')}`
  ).toEqual([]);
  expect(
    missingLink,
    `Top menu items without a real link (expected <a href>, not #/javascript:/empty):\n${missingLink.join('\n')}`
  ).toEqual([]);

  const checkedPaths = new Set<string>();
  const badStatus: string[] = [];

  for (const item of links) {
    if (!isValidNavigationHref(item.href)) {
      continue;
    }
    let absolute: URL;
    try {
      absolute = new URL(item.href, baseURL);
    } catch {
      badStatus.push(`${item.text} → invalid URL «${item.href}»`);
      continue;
    }
    if (absolute.origin !== origin) {
      continue;
    }

    const key = `${absolute.pathname}${absolute.search}`;
    if (checkedPaths.has(key)) {
      continue;
    }
    checkedPaths.add(key);

    const response = await request.get(absolute.toString(), { maxRedirects: 10 });
    const status = response.status();
    if (guest) {
      const body = await response.text();
      const denied = looksLikeGuestDeny(status, response.url(), body);
      if (status >= 500) {
        badStatus.push(`«${item.text}» → ${key} HTTP ${status}`);
      } else if (isGuestReadablePath(absolute.pathname)) {
        if (status >= 400 || denied) {
          badStatus.push(
            `«${item.text}» → ${key} should stay open for a guest (HTTP ${status}${denied ? ', login page' : ''})`
          );
        }
      } else if (!denied) {
        badStatus.push(
          `«${item.text}» → ${key} is closed for a guest and should show the login page (HTTP ${status})`
        );
      }
      continue;
    }
    if (status >= 400) {
      badStatus.push(`«${item.text}» → ${key} HTTP ${status}`);
    }
  }

  expect(
    badStatus,
    guest
      ? `Guest top menu: open sections must render, closed sections must show the login page:\n${badStatus.join('\n')}`
      : `Same-origin top menu URLs responded with HTTP >= 400:\n${badStatus.join('\n')}`
  ).toEqual([]);
}

/**
 * Top header menu (bitrix:menu, ROOT_MENU_TYPE top) — read-only link audit.
 * Template: templates/belvebcorp/components/bitrix/menu/menu/template.php
 */
test.describe('Top header menu (read-only) — guest', () => {
  test.use({ storageState: { cookies: [], origins: [] } });

  test('open items render the page and closed items show the login page', async ({ page, request }) => {
    await assertTopMenuHealthy(page, request, true);
  });
});

test.describe('Top header menu (read-only) — admin', () => {
  test('every top menu item is a navigable link with working same-origin href', async ({ page, request }) => {
    await assertTopMenuHealthy(page, request);
  });
});

test.describe('Top header menu (read-only) — USER role', () => {
  const useUserRole = shouldUseUserRoleStorage();

  if (useUserRole) {
    test.use({ storageState: userRoleAuthFile });
  }

  test.beforeEach(async ({ page }) => {
    if (useUserRole) {
      await ensureRoleUserSession(page);
      return;
    }

    const login = process.env.DEV_SITE_LOGIN;
    const password = process.env.DEV_SITE_PASSWORD;
    if (!login || !password) {
      test.skip(
        true,
        'No USER role storage (ROLE_USER_*) and no DEV_SITE_LOGIN/DEV_SITE_PASSWORD for fallback login'
      );
      return;
    }

    await loginAs(page, login, password);
  });

  test('every top menu item is a navigable link with working same-origin href', async ({ page, request }) => {
    await assertTopMenuHealthy(page, request);
  });
});