import { test, expect } from '@playwright/test';

const DENIED_TITLE = 'У вас нет доступа к этому разделу';
const MEDIA_SECTION = 'main.page-main section.media-home';

async function assertNoPhpErrors(content: string): Promise<void> {
  expect(content).not.toMatch(/Fatal error/i);
  expect(content).not.toMatch(/Parse error/i);
  expect(content).not.toMatch(/Warning:/);
  expect(content).not.toMatch(/Notice:/);
  expect(content).not.toMatch(/Call to undefined method/i);
}

test.describe('Home — «Фото компании» (read-only) — guest', () => {
  test.use({ storageState: { cookies: [], origins: [] } });

  test('guest sees access plate and no album cards on home', async ({ page }) => {
    const response = await page.goto('/', { waitUntil: 'domcontentloaded' });
    const status = response?.status() ?? 0;
    const content = await page.content();

    expect(status, 'Home for a guest should not return 5xx').toBeLessThan(500);
    expect(status, 'Home should remain open for guests').toBeLessThan(400);
    await assertNoPhpErrors(content);

    const section = page.locator(MEDIA_SECTION);
    await expect(section).toBeVisible();
    await expect(section.locator('#media-home-title')).toHaveText('Фото компании');

    await expect(section.locator('.media-home__plate-title')).toHaveText(DENIED_TITLE);
    await expect(section.locator('.media-home__plate-text')).toContainText('Фото компании');

    const albumLinks = section.locator('a[href*="/employers/media/album/"]');
    await expect(albumLinks, 'Guest should not see album links in the media block').toHaveCount(0);

    const dataNode = page.locator('#media-home-data');
    const dataText = await dataNode.textContent();
    expect(dataText, 'Guest payload should be flagged').toContain('"guest":true');
    expect(
      dataText ?? '',
      'Guest payload must not ship album items'
    ).not.toMatch(/\/employers\/media\/album\//);
  });
});

test.describe('Home — «Фото компании» (read-only) — authorized', () => {
  test('authorized user does not see the guest access plate', async ({ page }) => {
    const response = await page.goto('/', { waitUntil: 'domcontentloaded' });
    const status = response?.status() ?? 0;
    const content = await page.content();

    expect(status).toBeLessThan(400);
    await assertNoPhpErrors(content);

    const authVisible = await page.locator('body.belveb-auth-page').isVisible({ timeout: 3000 }).catch(() => false);
    expect(
      authVisible,
      'Authenticated home should not show guest login (session may be missing from storageState)'
    ).toBe(false);

    const section = page.locator(MEDIA_SECTION);
    await expect(section).toBeVisible();
    await expect(section.locator('#media-home-title')).toHaveText('Фото компании');

    await expect(section.locator('.media-home__plate-title')).toHaveCount(0);

    await expect
      .poll(
        async () => {
          const denied = await section.locator('.media-home__plate-title').count();
          const busy = await section.locator('#media-home-root').getAttribute('aria-busy');
          return denied === 0 && busy !== 'true';
        },
        { timeout: 20_000 }
      )
      .toBe(true);

    const albumLinks = section.locator('a[href*="/employers/media/album/"]');
    const emptyState = section.locator('text=За этот период фото нет');
    const errorState = section.locator('text=Не удалось загрузить');

    const linkCount = await albumLinks.count();
    const hasEmpty = (await emptyState.count()) > 0;
    const hasError = (await errorState.count()) > 0;

    expect(
      linkCount > 0 || hasEmpty || hasError,
      'Authorized block should show albums, empty state, or load error — not guest lock'
    ).toBe(true);
  });
});