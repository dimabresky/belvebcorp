import { test, expect } from '@playwright/test';

/**
 * Profile visibility consents are persisted on save; cover panel must show
 * «Сохранить изменения» / «Будет записано:» (not «Оставить на странице» / SAVE_PAGE).
 * Read-only: changes consent in draft only (switch ON for an off agreement), then discards — never clicks save.
 * Turning OFF an accepted consent opens the withdraw modal (immediate revoke path); this test does not use that.
 */

test.describe('Profile consent save label (read-only)', () => {
  test('consent toggle shows stored-save copy in cover panel', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => {
      errors.push(error.message);
    });

    const response = await page.goto('/profile/');
    expect(response?.status(), 'profile returns 200').toBe(200);

    await page.getByRole('button', { name: /Редактировать профиль/i }).click();
    await expect(page.locator('#profile-header-app')).toBeVisible();

    const notes = page.locator('.profile-edit-notes');
    const offCount = await notes.locator('input[data-consent]:not(:checked)').count();
    test.skip(
      offCount === 0,
      'all visibility consents are on; cannot mark dirty without the withdraw modal',
    );
    const offConsent = notes.locator('input[data-consent]:not(:checked)').first();
    await expect(offConsent).toBeAttached();

    const role = await offConsent.getAttribute('data-consent');
    expect(role, 'consent role attribute').toBeTruthy();

    const consentSwitch = notes.locator(
      `button[role="switch"][aria-labelledby="profile-vis-${role}"]`,
    );
    await expect(consentSwitch).toHaveAttribute('aria-checked', 'false');
    await consentSwitch.click();
    await expect(consentSwitch).toHaveAttribute('aria-checked', 'true');
    await expect(offConsent).toBeChecked();

    const savePanel = page.locator('.profile-cover-save');
    await expect(savePanel).toBeVisible();
    await expect(
      savePanel.getByRole('button', { name: /^Сохранить изменения$/ }),
    ).toBeEnabled();
    await expect(savePanel.locator('.profile-cover-save__status')).toContainText('Будет записано:');
    await expect(savePanel.locator('.profile-cover-save__status')).toContainText('согласия видимости');

    await savePanel.getByRole('button', { name: /^Отмена$/ }).click();

    const discardDialog = page.getByRole('heading', { name: /^Отменить изменения\?$/ }).locator('..');
    const keepEditing = page.getByRole('button', { name: /^Продолжить редактирование$/ });
    const discardOk = page.getByRole('button', { name: /^Отменить изменения$/ });
    await expect(keepEditing).toBeVisible();
    await expect(discardOk).toBeVisible();

    const assertDiscardButtonsAligned = async () => {
      const keepBox = await keepEditing.boundingBox();
      const discardBox = await discardOk.boundingBox();
      expect(keepBox, 'keep-editing button visible').not.toBeNull();
      expect(discardBox, 'discard button visible').not.toBeNull();
      if (!keepBox || !discardBox) {
        return;
      }
      expect(Math.abs(keepBox.y - discardBox.y), 'buttons on one row').toBeLessThan(2);
      expect(Math.abs(keepBox.height - discardBox.height), 'equal button height').toBeLessThan(2);
      const dialogBox = await discardDialog.boundingBox();
      if (dialogBox) {
        expect(discardBox.x + discardBox.width, 'buttons fit popup width').toBeLessThanOrEqual(
          dialogBox.x + dialogBox.width + 1,
        );
      }
    };

    await assertDiscardButtonsAligned();

    await page.setViewportSize({ width: 360, height: 800 });
    await assertDiscardButtonsAligned();

    await discardOk.click();

    await expect(page.getByRole('button', { name: /Редактировать профиль/i })).toBeVisible();
    expect(errors, 'no page errors on profile consent label check').toEqual([]);
  });
});