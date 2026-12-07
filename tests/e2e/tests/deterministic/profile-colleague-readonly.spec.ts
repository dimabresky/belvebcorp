import { test, expect } from '@playwright/test';

test.describe('Colleague profile', () => {
  test('opens from birthdays list without edit controls', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => {
      errors.push(error.message);
    });

    const listResponse = await page.goto('/employers/birthdays/');
    expect(listResponse?.status(), 'birthdays page returns 200').toBe(200);

    const profileLink = page.locator('a[href^="/profile/"]').first();
    if ((await profileLink.count()) === 0) {
      await page.getByRole('button', { name: /Ближайшие 7 дней/i }).click();
    }
    await expect(profileLink, 'birthdays list links to colleague profile').toBeVisible({ timeout: 15_000 });
    const href = await profileLink.getAttribute('href');
    expect(href, 'profile href').toMatch(/^\/profile\/\d+\/$/);

    const profileResponse = await page.goto(href!);
    expect(profileResponse?.status(), 'colleague profile returns 200').toBe(200);

    await expect(page.locator('#profile-header-app')).toBeVisible();
    await expect(page.locator('#profile-name')).not.toBeEmpty();
    await expect(page.getByRole('button', { name: /Редактировать профиль/i })).toHaveCount(0);
    await expect(page.getByRole('link', { name: /Расчетный листок/i })).toHaveCount(0);
    await expect(page.locator('.profile-edit-notes')).toHaveCount(0);

    expect(errors, 'no page errors on colleague profile').toEqual([]);
  });

  test('returns 404 for unknown employee id', async ({ page }) => {
    const response = await page.goto('/profile/999999991/');
    expect(response?.status(), 'missing colleague profile is 404').toBe(404);
  });
});