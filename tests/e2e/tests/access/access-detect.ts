import type { Page, Response } from '@playwright/test';

export const DENY_TEXT_RE = /Доступ\s+запрещ[её]н|Недостаточно\s+прав/i;
export const IBLOCK_ADMIN_DENY_RE =
  /Информационный блок не найден или доступ к нему запрещ[её]н/i;
const AUTH_TITLE = 'Добро пожаловать!';

export function isSuccessHttpStatus(status: number): boolean {
  return status >= 200 && status < 300;
}

export async function gotoForCheck(page: Page, url: string): Promise<Response | null> {
  const response = await page.goto(url, { waitUntil: 'domcontentloaded', timeout: 90_000 });
  await page.waitForLoadState('domcontentloaded').catch(() => {});
  return response;
}

export type DenyContext = {
  status: number;
  finalUrl: string;
  visibleText: string;
};

/** Portal standalone login or legacy Bitrix deny — safe with count(), no isVisible on detached nodes. */
export async function isAccessDenied(page: Page, ctx: DenyContext): Promise<boolean> {
  if (ctx.status === 401 || ctx.status === 403) {
    return true;
  }

  if (/\/auth(?:\/|$|\?)/i.test(ctx.finalUrl)) {
    return true;
  }

  if ((await page.locator('body.belveb-auth-page').count()) > 0) {
    return true;
  }
  if ((await page.locator('#belveb-auth').count()) > 0) {
    return true;
  }

  const title = await page.title().catch(() => '');
  if (title.includes(AUTH_TITLE)) {
    return true;
  }

  if ((await page.locator('form[name=form_auth]').count()) > 0) {
    return true;
  }

  if (DENY_TEXT_RE.test(ctx.visibleText)) {
    return true;
  }

  if (IBLOCK_ADMIN_DENY_RE.test(ctx.visibleText)) {
    return true;
  }

  return false;
}

/** user_edit must stay on user_edit with the target id (not a redirect to user_admin). */
export function finalUrlIsUserEdit(finalUrl: string, userId: number): boolean {
  if (userId < 1) {
    return false;
  }
  if (!/\/bitrix\/admin\/user_edit\.php/i.test(finalUrl)) {
    return false;
  }
  if (/\/bitrix\/admin\/user_admin\.php/i.test(finalUrl)) {
    return false;
  }
  const idStr = String(userId);
  const match = finalUrl.match(/[?&]ID=(\d+)/i);
  return match?.[1] === idStr;
}

export async function hasUserEditForm(page: Page): Promise<boolean> {
  const inWorkarea = (await page.locator('.adm-workarea').count()) > 0;
  const hasLogin = (await page.locator('input[name=LOGIN], input[name="LOGIN"]').count()) > 0;
  const hasTabs =
    (await page.locator('input[name=tabControl_active_tab], .adm-detail-tab').count()) > 0;
  return inWorkarea && hasLogin && hasTabs;
}

const URL_PARSE_BASE = 'https://e2e.invalid';

function parseAdminUrl(url: string): URL {
  return new URL(url, URL_PARSE_BASE);
}

export function requestedPath(url: string): string {
  return parseAdminUrl(url).pathname;
}

function iblockIdFromUrl(url: string): string | null {
  return parseAdminUrl(url).searchParams.get('IBLOCK_ID');
}

/** Pathname must match; when the matrix URL has IBLOCK_ID, the landing URL must keep it. */
export function adminNavigationUrlsMatch(finalUrl: string, requestUrl: string): boolean {
  if (requestedPath(finalUrl) !== requestedPath(requestUrl)) {
    return false;
  }
  const requestedIblockId = iblockIdFromUrl(requestUrl);
  if (requestedIblockId !== null && requestedIblockId !== '') {
    return iblockIdFromUrl(finalUrl) === requestedIblockId;
  }
  return true;
}

export async function hasIblockAdminList(page: Page): Promise<boolean> {
  const bodyText = (await page.locator('body').innerText().catch(() => '')) ?? '';
  if (IBLOCK_ADMIN_DENY_RE.test(bodyText) || DENY_TEXT_RE.test(bodyText)) {
    return false;
  }

  const hasTable =
    (await page
      .locator(
        '#tbl_iblock_element, [id^="tbl_iblock_element"], .adm-list-table-with-top, table.adm-list-table, .main-grid'
      )
      .count()) > 0;
  const emptyState = /Нет элементов|список элементов пуст|элементов не найдено/i.test(bodyText);
  const hasListTitle = /Список элементов/i.test(bodyText);

  return hasTable || emptyState || hasListTitle;
}

export type AbsenceListProbe = {
  urlOk: boolean;
  visible: boolean;
  denied: boolean;
};

export async function probeAbsenceAdminList(
  page: Page,
  finalUrl: string,
  requestUrl: string
): Promise<AbsenceListProbe> {
  const bodyText = (await page.locator('body').innerText().catch(() => '')) ?? '';
  const urlOk = adminNavigationUrlsMatch(finalUrl, requestUrl);
  const hasGrid =
    (await page.locator('#tbl_belveb_absence, .main-ui-grid, .adm-list-table').count()) > 0;
  const hasHeading = /отсутств|больничн|командировк/i.test(bodyText);
  const denied = DENY_TEXT_RE.test(bodyText) || IBLOCK_ADMIN_DENY_RE.test(bodyText);

  return {
    urlOk,
    visible: (hasGrid || hasHeading) && (await page.locator('.adm-workarea').count()) > 0,
    denied,
  };
}

export function formatCheckFailureMessage(
  checkId: string,
  role: string,
  url: string,
  status: number,
  finalUrl: string,
  substep?: string
): string {
  const base = `check ${checkId} failed for ${role} ${url} (HTTP ${status}, final URL ${finalUrl})`;
  return substep ? `${base}; substep: ${substep}` : base;
}