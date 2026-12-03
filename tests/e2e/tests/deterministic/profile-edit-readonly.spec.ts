import { test, expect } from '@playwright/test';

test.describe('Profile edit read-only fields', () => {
  test('does not show HR request-change controls in edit mode', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => {
      errors.push(error.message);
    });

    const response = await page.goto('/profile/');
    expect(response?.status(), 'profile returns 200').toBe(200);

    const editButton = page.getByRole('button', { name: /Редактировать профиль/i });
    await editButton.click();

    await expect(page.locator('#profile-header-app')).toBeVisible();
    await expect(page.getByRole('button', { name: /Запросить изменение/i })).toHaveCount(0);
    await expect(page.getByRole('link', { name: /отправьте запрос в отдел кадров/i })).toHaveCount(0);
    await expect(page.locator('#profile-hr-field')).toHaveCount(0);

    const mailInEdit = page.locator('.profile-facts').getByText(/.+@.+/).first();
    await expect(mailInEdit).toBeVisible();
    await expect(page.locator('.profile-facts button').filter({ hasText: /@/ })).toHaveCount(0);

    expect(errors, 'no page errors on profile edit').toEqual([]);
  });
});