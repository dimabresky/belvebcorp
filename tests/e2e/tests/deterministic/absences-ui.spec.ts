import { test, expect, type Page } from '@playwright/test';

async function openProfileEdit(page: Page): Promise<void> {
  await page.setViewportSize({ width: 1600, height: 900 });
  await page.goto('/profile/');
  await expect(page.locator('#profile-header-app')).toBeVisible({ timeout: 60_000 });
  await page.getByRole('button', { name: /Редактировать профиль/i }).click();
  await expect(page.locator('#profile-absences')).toBeVisible();
}

test.describe('Profile absences form UI', () => {
  test('new absence form matches spec (read-only)', async ({ page }) => {
    await openProfileEdit(page);

    await expect(page.getByRole('button', { name: /Добавить отсутствие/i })).toBeVisible();
    await page.getByRole('button', { name: /Добавить отсутствие/i }).click();

    await expect(page.getByRole('heading', { name: /Новое отсутствие/i })).toBeVisible();
    await expect(page.getByRole('button', { name: /Больничный/i }).first()).toBeVisible();
    await expect(page.getByRole('button', { name: /Командировка/i })).toBeVisible();
    await expect(page.getByRole('button', { name: /Обучение/i })).toBeVisible();
    await expect(page.locator('#profile-abs-start')).toBeVisible();
    await expect(page.locator('#profile-abs-end')).toBeVisible();
    await expect(page.locator('#profile-abs-num')).toBeVisible();

    await expect(page.getByText(/Дата выхода пока неизвестна/i)).toHaveCount(0);
    await expect(page.getByText(/Кто заменяет/i)).toHaveCount(0);
    await expect(page.getByText(/Сообщить руководителю/i)).toHaveCount(0);

    await page.getByRole('button', { name: /Командировка/i }).click();
    await expect(page.locator('#profile-abs-num')).toHaveCount(0);

    await page.getByRole('button', { name: /Обучение/i }).click();
    await page.getByRole('button', { name: /Больничный/i }).first().click();
    await expect(page.locator('#profile-abs-num')).toBeVisible();

    await page.getByRole('button', { name: /^Отпуск/i }).click();
    await expect(page.getByText(/учёта рабочего времени/i)).toBeVisible();

    await page.getByRole('button', { name: /^Отмена$/i }).click();
    await expect(page.getByRole('heading', { name: /Новое отсутствие/i })).toHaveCount(0);
  });
});