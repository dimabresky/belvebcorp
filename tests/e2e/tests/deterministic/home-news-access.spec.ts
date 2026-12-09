import { test, expect } from '@playwright/test';

const NEWS_BLOCK = '.belveb-home-news';
const LOCK_PLATE = '.belveb-home-news__plate-title';

test.describe('Home news block (read-only) — guest', () => {
  test.use({ storageState: { cookies: [], origins: [] } });

  test('guest sees access plate and no news detail links in the block', async ({ page }) => {
    await page.goto('/');
    await page.waitForLoadState('domcontentloaded');

    const news = page.locator(NEWS_BLOCK);
    await expect(news).toBeVisible();
    await expect(news).toHaveAttribute('data-home-news-guest', '');
    await expect(news.locator(LOCK_PLATE)).toContainText('У вас нет доступа');

    await expect(news.locator('a.belveb-home-news__card[href*="/news/"]')).toHaveCount(0);
    await expect(news.locator('a.belveb-home-news__popular-item[href*="/news/"]')).toHaveCount(0);
    await expect(news.locator('a.belveb-home-news__all[href]')).toHaveCount(0);
  });
});

test.describe('Home news block (read-only) — authenticated', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto('/');
    await page.waitForLoadState('domcontentloaded');
  });

  test('signed-in user does not see the guest lock plate', async ({ page }) => {
    const news = page.locator(NEWS_BLOCK);
    await expect(news).toBeVisible();
    await expect(news).not.toHaveAttribute('data-home-news-guest', '');
    await expect(news.locator(LOCK_PLATE)).toHaveCount(0);
    await expect(page.locator('#belveb-home-news-title')).toBeVisible();
  });
});