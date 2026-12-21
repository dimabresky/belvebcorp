import { test, expect } from '@playwright/test';

test.describe('Profile edit notes cleanup (ID 57, ID 58)', () => {
  test('shows self-edit notes only and hides phone visibility hint in edit mode', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => {
      errors.push(error.message);
    });

    const response = await page.goto('/profile/');
    expect(response?.status(), 'profile returns 200').toBe(200);

    const editButton = page.getByRole('button', { name: /Редактировать профиль/i });
    await editButton.click();

    await expect(page.locator('#profile-header-app')).toBeVisible();
    await expect(page.locator('.profile-edit-notes')).toBeVisible();

    const infoCard = page.locator('.profile-edit-notes__info');
    await expect(infoCard.getByRole('heading', { name: 'Что можно изменить' })).toBeVisible();
    await expect(infoCard.getByText('Вы редактируете сами')).toBeVisible();

    const selfEditItems = [
      'Фото и фон профиля',
      'Рабочие телефоны',
      'Личные телефоны',
      'Внутренний телефон',
      'Почта (Mail)',
      'Офис',
      'Отсутствия (больничный, командировка, обучение)',
    ];
    for (const label of selfEditItems) {
      await expect(infoCard.getByText(label, { exact: true })).toBeVisible();
    }

    await expect(infoCard.getByText('Только через отдел кадров')).toHaveCount(0);
    await expect(infoCard.getByText('ФИО и табельный номер')).toHaveCount(0);
    await expect(infoCard.getByText('Должностные обязанности')).toHaveCount(0);

    await expect(page.getByText('Настройка в блоке «Видимость для коллег»')).toHaveCount(0);

    expect(errors, 'no page errors on profile edit').toEqual([]);
  });
});