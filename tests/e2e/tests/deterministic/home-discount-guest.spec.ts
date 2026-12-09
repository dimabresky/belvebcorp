import { test, expect } from '@playwright/test';

/**
 * Home discount block (components/belveb/discount.home): guests see a login plate
 * and blurred placeholders; signed-in users see catalog cards or an empty state.
 */

test.describe('Home discount block (read-only) — guest', () => {
  test.use({ storageState: { cookies: [], origins: [] } });

  test('guest sees lock placeholder and no discount card links', async ({ page }) => {
    const response = await page.goto('/', { waitUntil: 'domcontentloaded' });
    const status = response?.status() ?? 0;
    const content = await page.content();

    expect(status, 'Home for a guest should not return 5xx').toBeLessThan(500);
    expect(content).not.toMatch(/Fatal error/i);
    expect(content).not.toMatch(/Parse error/i);

    const block = page.locator('.belveb-home-discount');
    await expect(block).toBeVisible();
    await expect(block).toHaveAttribute('data-home-discount-guest', 'Y');
    await expect(block.locator('.belveb-home-discount__plate')).toBeVisible();
    await expect(block.locator('a.belveb-home-discount__card')).toHaveCount(0);
    await expect(block.locator('.belveb-home-discount__card.is-ghost')).toHaveCount(4);
  });
});

test.describe('Home discount block (read-only) — authenticated', () => {
  test('signed-in user sees discount block without guest plate', async ({ page }) => {
    await page.goto('/', { waitUntil: 'domcontentloaded' });

    const authVisible = await page.locator('body.belveb-auth-page').isVisible({ timeout: 3000 }).catch(() => false);
    expect(
      authVisible,
      'Authenticated home should not show guest login (session may be missing from storageState)'
    ).toBe(false);

    const block = page.locator('.belveb-home-discount');
    await expect(block).toBeVisible();
    await expect(block).toHaveCount(1);
    await expect(block).not.toHaveAttribute('data-home-discount-guest', 'Y');
    await expect(block.locator('.belveb-home-discount__plate')).toHaveCount(0);
    await expect(block.locator('.belveb-home-discount__card.is-ghost')).toHaveCount(0);

    const cards = block.locator('a.belveb-home-discount__card');
    const empty = block.locator('.belveb-home-discount__empty');
    const hasCatalog = (await cards.count()) > 0 || (await empty.count()) > 0;
    expect(hasCatalog, 'Discount block should show cards or an empty state').toBe(true);
  });
});