import { test, expect } from '@playwright/test';
import { loginAs } from '../lib/login';

const unionsSection = 'section.belveb-home-unions';
const unionsTitle = '#belveb-home-unions-title';
const guestPlate = '.belveb-home-unions__plate';
const guestGhostItem = '.belveb-home-unions__item.is-ghost';
const realUnionLink = 'a.belveb-home-unions__item[href*="/about/obedineniya/"]';

async function assertHomeHealthy(page: import('@playwright/test').Page): Promise<void> {
  const response = await page.goto('/', { waitUntil: 'domcontentloaded' });
  const status = response?.status() ?? 0;
  const content = await page.content();

  expect(status, 'Home HTTP status should be below 500').toBeLessThan(500);
  expect(content).not.toMatch(/Fatal error/i);
  expect(content).not.toMatch(/Parse error/i);
  expect(content).not.toMatch(/Warning:/);
  expect(content).not.toMatch(/Notice:/);
}

test.describe('Home unions block (read-only) — guest', () => {
  test.use({ storageState: { cookies: [], origins: [] } });

  test('guest sees the block shell but not union cards or list link', async ({ page }) => {
    await assertHomeHealthy(page);

    await expect(page.locator(unionsSection)).toBeVisible();
    await expect(page.locator(unionsTitle)).toHaveText('Общественные объединения');
    await expect(page.locator(guestPlate)).toBeVisible();
    await expect(page.locator(guestPlate)).toContainText('У вас нет доступа к этому разделу');
    await expect(page.locator(guestGhostItem)).toHaveCount(5);
    await expect(page.locator(realUnionLink)).toHaveCount(0);
    await expect(page.locator('main.page-main a.belveb-home-unions__all[href]')).toHaveCount(0);
  });
});

test.describe('Home unions block (read-only) — authenticated', () => {
  test.beforeEach(async ({ page }) => {
    await assertHomeHealthy(page);

    const authVisible = await page.locator('body.belveb-auth-page').isVisible({ timeout: 2000 }).catch(() => false);
    if (authVisible) {
      const login = process.env.DEV_SITE_LOGIN;
      const password = process.env.DEV_SITE_PASSWORD;
      if (!login || !password) {
        test.skip(true, 'Guest session and no DEV_SITE_LOGIN/DEV_SITE_PASSWORD for fallback login');
        return;
      }
      await loginAs(page, login, password);
      await page.goto('/', { waitUntil: 'domcontentloaded' });
    }
  });

  test('authorized user does not see the guest lock plate', async ({ page }) => {
    const authVisible = await page.locator('body.belveb-auth-page').isVisible({ timeout: 2000 }).catch(() => false);
    expect(authVisible, 'Authenticated home should not show portal login page').toBe(false);

    await expect(page.locator(unionsSection)).toBeVisible();
    await expect(page.locator(unionsTitle)).toHaveText('Общественные объединения');
    await expect(page.locator(guestPlate)).toHaveCount(0);
    await expect(page.locator(guestGhostItem)).toHaveCount(0);

    const unionCards = page.locator('a.belveb-home-unions__item');
    const emptyState = page.locator('.belveb-home-unions__empty');
    const listLink = page.locator('a.belveb-home-unions__all[href*="/about/obedineniya/"]');

    const hasCards = (await unionCards.count()) > 0;
    const hasEmpty = (await emptyState.count()) > 0;
    expect(hasCards || hasEmpty, 'Authorized users should see union cards or an empty state').toBe(true);

    if (hasCards) {
      await expect(unionCards.first()).toBeVisible();
    }
    await expect(listLink).toBeVisible();
  });
});