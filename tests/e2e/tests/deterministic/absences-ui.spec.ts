import { test, expect, type Page } from '@playwright/test';

async function openProfileEdit(page: Page): Promise<void> {
  await page.setViewportSize({ width: 1600, height: 900 });
  await page.goto('/profile/');
  await expect(page.locator('#profile-header-app')).toBeVisible({ timeout: 60_000 });
  await page.getByRole('button', { name: /Редактировать профиль/i }).click();
  await expect(page.locator('#profile-absences')).toBeVisible();
  await expect(page.getByTestId('profile-absences-section')).toHaveAttribute('data-absences-ready', 'true', {
    timeout: 30_000,
  });
}

function absenceForm(page: Page) {
  return page.getByTestId('profile-absence-form');
}

test.describe('Profile absences form UI', () => {
  test('new absence form matches spec (read-only)', async ({ page }) => {
    const pageErrors: string[] = [];
    page.on('pageerror', (error) => pageErrors.push(error.message));

    try {
      await openProfileEdit(page);

      const section = page.getByTestId('profile-absences-section');
      await expect(section.getByRole('button', { name: /Добавить отсутствие/i })).toBeVisible();
      await section.getByRole('button', { name: /Добавить отсутствие/i }).click();

      const form = absenceForm(page);
      await expect(form).toBeVisible();
      await expect(form.getByRole('heading', { name: /Новое отсутствие/i })).toBeVisible();
      await expect(form.getByRole('button', { name: /^Больничный$/i })).toBeVisible();
      await expect(form.getByRole('button', { name: /^Командировка$/i })).toBeVisible();
      await expect(form.getByRole('button', { name: /^Обучение$/i })).toBeVisible();
      await expect(form.locator('#profile-abs-start')).toBeVisible();
      await expect(form.locator('#profile-abs-end')).toBeVisible();
      await expect(form.locator('#profile-abs-num')).toBeVisible();

      await expect(form.getByText(/Дата выхода пока неизвестна/i)).toHaveCount(0);
      await expect(form.getByText(/Кто заменяет/i)).toHaveCount(0);
      await expect(form.getByText(/Сообщить руководителю/i)).toHaveCount(0);

      await expect(form.getByRole('button', { name: /3 дня/i })).toBeVisible();
      await expect(form.getByRole('button', { name: /14 дней/i })).toBeVisible();

      await form.getByRole('button', { name: /^Командировка$/i }).click();
      await expect(form.locator('#profile-abs-num')).toHaveCount(0);

      await form.getByRole('button', { name: /^Обучение$/i }).click();
      await form.getByRole('button', { name: /^Больничный$/i }).click();
      await expect(form.locator('#profile-abs-num')).toBeVisible();

      await form.getByRole('button', { name: /^Отпуск/i }).click();
      await expect(page.getByText(/учёта рабочего времени/i)).toBeVisible();

      await form.getByRole('button', { name: /^Добавить$/i }).click();
      await expect(form.locator('[role="alert"]')).toContainText(/дату окончания/i);

      await form.getByRole('button', { name: /3 дня/i }).click();
      await expect(form.locator('#profile-abs-end')).not.toHaveValue('');

      await form.getByRole('button', { name: /^Отмена$/i }).click();
      await expect(absenceForm(page)).toHaveCount(0);
    } finally {
      expect(pageErrors, 'no JS errors on /profile/').toEqual([]);
    }
  });
});