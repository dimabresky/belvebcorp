import { expect, type Page } from '@playwright/test';

export async function waitEmployersDirectoryReady(page: Page): Promise<void> {
  await expect(page.locator('#employers-data')).toBeAttached();
  await expect(page.locator('#employers-results')).toBeVisible();
  const list = page.locator('#employers-list');
  if ((await list.count()) > 0) {
    await expect(list).toBeVisible();
  }
}

/** Last token of display name — enough for directory search (LIMIT 50 on default list). */
export function employersSearchQueryFromName(displayName: string): string {
  const parts = displayName.trim().split(/\s+/).filter(Boolean);
  const token = parts.length > 0 ? parts[parts.length - 1]! : displayName.trim();
  return token.slice(0, 40);
}

export async function readProfileDisplayName(page: Page): Promise<string> {
  await page.goto('/profile/');
  await expect(page.locator('#profile-name')).toBeVisible({ timeout: 60_000 });
  return ((await page.locator('#profile-name').textContent()) || '').trim();
}

export async function openEmployersDrawerForUser(
  page: Page,
  userId: number,
  searchHint?: string,
): Promise<void> {
  const openButton = page.locator(`button[data-person="${userId}"]`);

  await page.goto('/employers/');
  await waitEmployersDirectoryReady(page);

  if (!(await openButton.isVisible().catch(() => false))) {
    let query = (searchHint || '').trim();
    if (query.length < 3) {
      query = employersSearchQueryFromName(await readProfileDisplayName(page));
    }
    expect(query.length, 'employers search query length').toBeGreaterThanOrEqual(3);
    await page.goto(`/employers/?q=${encodeURIComponent(query)}`);
    await waitEmployersDirectoryReady(page);
  }

  await expect(openButton).toBeVisible({ timeout: 30_000 });
  await openButton.click();
  const drawer = page.locator('#employers-drawer');
  await expect(drawer.locator('#employers-drawer-close')).toBeVisible({ timeout: 15_000 });
}