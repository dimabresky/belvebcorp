import { test, expect } from '@playwright/test';

test.describe('Colleague profile', () => {
  test('opens from directory without edit controls', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => {
      errors.push(error.message);
    });

    const listResponse = await page.goto('/employers/');
    expect(listResponse?.status(), 'employers returns 200').toBe(200);

    const profileLink = page.locator('#employers-list a[href^="/profile/"]').first();
    await expect(profileLink, 'directory links to colleague profile').toBeVisible();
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