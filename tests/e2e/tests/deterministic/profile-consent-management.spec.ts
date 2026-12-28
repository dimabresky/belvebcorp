import { test, expect } from '@playwright/test';

const LEAD_SNIPPET =
  'Вы можете в любое время предоставить согласие на размещение ваших персональных данных на внутреннем сайте Банка';
const TERMS_LINK_TEXT = 'условиями обработки персональных данных';
const SWITCH_ON_SNIPPET = 'Переводя переключатель в активное положение';
const SWITCH_OFF_SNIPPET = 'Переводя переключатель в неактивное положение';

const EXPECTED_LK_LABELS: { role: string; label: string }[] = [
  { role: 'birthday', label: 'Согласие на размещение даты моего рождения' },
  {
    role: 'phone',
    label:
      'Согласие на размещение в личном кабинете моего личного абонентского номера электросвязи',
  },
  {
    role: 'photo',
    label: 'Согласие на размещение в личном кабинете моего фотоизображения',
  },
];

test.describe('Profile consent management LK (read-only)', () => {
  test('intro, labels, switch copy, withdraw modal cancel', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => {
      errors.push(error.message);
    });

    const response = await page.goto('/profile/');
    expect(response?.status(), 'profile returns 200').toBe(200);

    await page.getByRole('button', { name: /Редактировать профиль/i }).click();
    const notes = page.locator('.profile-edit-notes');
    await expect(notes).toBeVisible();

    const consentCard = notes.locator('.profile-edit-notes__card').first();
    await expect(consentCard.getByRole('heading', { name: 'Управление согласиями' })).toBeVisible();
    await expect(consentCard).toContainText(LEAD_SNIPPET);
    const termsLink = consentCard.locator('a', { hasText: TERMS_LINK_TEXT });
    await expect(termsLink).toHaveAttribute('href', '#');
    await expect(consentCard).toContainText(SWITCH_ON_SNIPPET);
    await expect(consentCard).toContainText(SWITCH_OFF_SNIPPET);

    const inputs = consentCard.locator('input[type="checkbox"][data-consent]');
    await expect.poll(async () => inputs.count()).toBeGreaterThanOrEqual(3);

    for (let i = 0; i < EXPECTED_LK_LABELS.length; i += 1) {
      const expected = EXPECTED_LK_LABELS[i];
      const labelEl = page.locator(`#profile-vis-${expected.role}`);
      await expect(labelEl).toContainText(expected.label);
      const input = consentCard.locator(`input[data-consent="${expected.role}"]`);
      await expect(input).toHaveCount(1);
      if (i > 0) {
        const prev = EXPECTED_LK_LABELS[i - 1];
        const prevBox = await page.locator(`#profile-vis-${prev.role}`).boundingBox();
        const box = await labelEl.boundingBox();
        expect(prevBox, `label for ${prev.role}`).not.toBeNull();
        expect(box, `label for ${expected.role}`).not.toBeNull();
        if (prevBox && box) {
          expect(box.y, 'birthday → phone → photo vertical order').toBeGreaterThan(prevBox.y);
        }
      }
    }

    const onInput = consentCard.locator('input[data-consent]:checked').first();
    const onCount = await onInput.count();
    test.skip(onCount === 0, 'no active consent to open withdraw modal without mutating');

    const role = await onInput.getAttribute('data-consent');
    expect(role, 'consent role').toBeTruthy();
    const consentSwitch = consentCard.locator(
      `button[role="switch"][aria-labelledby="profile-vis-${role}"]`,
    );
    await consentSwitch.click();

    const dialog = page.locator('.profile-consent-withdraw');
    await expect(dialog).toBeVisible();
    await expect(page.getByRole('heading', { name: /^Внимание$/ })).toBeVisible();
    await expect(dialog).toContainText(
      'Отзыв согласия на размещение персональных данных на внутреннем сайте Банка',
    );
    const withdrawTerms = dialog.locator('a.profile-consent-withdraw__terms', {
      hasText: 'Условия отзыва',
    });
    await expect(withdrawTerms).toHaveAttribute('href', '#');
    await expect(dialog.getByRole('button', { name: /^Отозвать$/ })).toBeVisible();
    await expect(dialog.getByRole('button', { name: /^Отмена$/ })).toBeVisible();
    await expect(dialog.getByRole('button', { name: /^Не отзывать$/ })).toHaveCount(0);

    await dialog.getByRole('button', { name: /^Отмена$/ }).click();
    await expect(dialog).toHaveCount(0);
    await expect(consentSwitch).toHaveAttribute('aria-checked', 'true');

    const photoConsent = consentCard.locator('input[data-consent="photo"]');
    if ((await photoConsent.count()) > 0 && !(await photoConsent.isChecked())) {
      const headerAvatar = page.locator('.header-profile [data-avatar]');
      const profileAvatar = page.locator('#profile-header-app [data-avatar]').first();
      await expect(headerAvatar).toHaveAttribute('data-avatar-photo', '0');
      await expect(profileAvatar).toHaveAttribute('data-avatar-photo', '0');
      const headerInitials = await headerAvatar.getAttribute('data-avatar-initials');
      const profileInitials = await profileAvatar.getAttribute('data-avatar-initials');
      expect(headerInitials, 'header initials when photo consent off').toBeTruthy();
      expect(profileInitials, 'profile initials when photo consent off').toBeTruthy();
      expect(headerInitials).toBe(profileInitials);
    }

    expect(errors, 'no page errors on profile consent LK check').toEqual([]);
  });
});