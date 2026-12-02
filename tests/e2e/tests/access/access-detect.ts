import type { Page, Response } from '@playwright/test';

export const DENY_TEXT_RE = /Доступ\s+запрещ[её]н|Недостаточно\s+прав/i;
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

export function requestedPath(url: string): string {
  try {
    return new URL(url).pathname;
  } catch {
    return url;
  }
}

export async function hasIblockAdminList(page: Page): Promise<boolean> {
  const workarea = (await page.locator('.adm-workarea, .adm-list-table, #tbl_iblock_element').count()) > 0;
  const deniedText = DENY_TEXT_RE.test((await page.locator('body').innerText().catch(() => '')) ?? '');
  return workarea && !deniedText;
}

export async function hasAbsenceAdminList(page: Page): Promise<boolean> {
  const bodyText = await page.locator('body').innerText().catch(() => '');
  if (/belveb_absence/i.test(bodyText) === false && (await page.locator('.adm-workarea').count()) === 0) {
    return false;
  }
  return (await page.locator('.adm-workarea').count()) > 0 && !DENY_TEXT_RE.test(bodyText);
}

export function formatCheckFailureMessage(
  checkId: string,
  role: string,
  url: string,
  status: number,
  finalUrl: string
): string {
  return `check ${checkId} failed for ${role} ${url} (HTTP ${status}, final URL ${finalUrl})`;
}