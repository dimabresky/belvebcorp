import { expect, type Locator, type Page } from '@playwright/test';

const BLOCKED_HREF_FRAGMENTS = [
  'logout',
  'bitrix_include_areas',
  'show_page_exec_time',
] as const;

/** Detail news URLs: /news/<section>/<slug>/ (not list, not admin query links). */
export const NEWS_DETAIL_PATH = /^\/news\/[^/?#]+\/.+/;

/** Do not wait for `load` when pages reference unreachable private-network assets. */
export const GOTO_DOM_CONTENT_LOADED = { waitUntil: 'domcontentloaded' as const };

export const CONTENT_AREA_LINK =
  'main.page-main a[href]:not([href*="logout"]):not([href*="bitrix_include_areas"]):not([href*="show_page_exec_time"])';

export function normalizeContentPath(href: string | null): string {
  if (!href) {
    return '';
  }
  const trimmed = href.trim();
  if (/^https?:\/\//i.test(trimmed)) {
    try {
      return new URL(trimmed).pathname;
    } catch {
      return trimmed.split(/[?#]/)[0] ?? trimmed;
    }
  }
  return trimmed.split(/[?#]/)[0] ?? trimmed;
}

export function isBlockedContentHref(href: string | null): boolean {
  if (!href || href.trim() === '' || href === '#') {
    return true;
  }
  const lower = href.toLowerCase();
  return BLOCKED_HREF_FRAGMENTS.some((frag) => lower.includes(frag));
}

/** Content links in main.page-main, excluding Bitrix admin-panel logout and debug hrefs. */
export function contentLink(page: Page, hrefSubstring?: string): Locator {
  const selector = hrefSubstring
    ? `${CONTENT_AREA_LINK}[href*="${hrefSubstring}"]`
    : CONTENT_AREA_LINK;
  return page.locator(selector);
}

export async function firstContentLinkHref(
  page: Page,
  hrefPattern: RegExp
): Promise<{ locator: Locator; href: string } | null> {
  const links = page.locator(CONTENT_AREA_LINK);
  const count = await links.count();
  for (let i = 0; i < count; i++) {
    const link = links.nth(i);
    const href = await link.getAttribute('href');
    if (isBlockedContentHref(href)) {
      continue;
    }
    const path = normalizeContentPath(href);
    if (hrefPattern.test(path)) {
      return { locator: link, href: href!.trim() };
    }
  }
  return null;
}

/**
 * Resolves the first main-content link matching hrefPattern.
 * Fails when the page has no empty state but also no valid link (no silent skip).
 */
export async function requireContentLink(
  page: Page,
  hrefPattern: RegExp,
  emptyState: Locator,
  failureMessage: string
): Promise<{ locator: Locator; href: string } | null> {
  const found = await firstContentLinkHref(page, hrefPattern);
  if (found) {
    return found;
  }

  const hasEmptyState = (await emptyState.count()) > 0;
  if (hasEmptyState) {
    return null;
  }

  expect(found, failureMessage).not.toBeNull();
  return found!;
}

export async function assertNotGuestLoginPage(page: Page): Promise<void> {
  const authPageVisible = await page
    .locator('.belveb-auth-page')
    .isVisible({ timeout: 3000 })
    .catch(() => false);
  expect(authPageVisible, 'Page should not show guest login (session may have expired)').toBe(false);
}