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

export function formatCheckFailureMessage(
  checkId: string,
  role: string,
  url: string,
  status: number,
  finalUrl: string
): string {
  return `check ${checkId} failed for ${role} ${url} (HTTP ${status}, final URL ${finalUrl})`;
}