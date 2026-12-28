import { test, expect, type Page } from '@playwright/test';

async function openProfileEdit(page: Page) {
  const response = await page.goto('/profile/');
  expect(response?.status(), 'profile returns 200').toBe(200);
  await page.getByRole('button', { name: /Редактировать профиль/i }).click();
  await expect(page.locator('#profile-header-app')).toBeVisible();
}

async function photoConsentOn(page: Page): Promise<boolean> {
  const consentCard = page.locator('.profile-edit-notes').locator('.profile-edit-notes__card').first();
  const switchEl = consentCard.locator(
    'button[role="switch"][aria-labelledby="profile-vis-photo"]',
  );
  if ((await switchEl.count()) === 0) {
    return false;
  }
  return (await switchEl.getAttribute('aria-checked')) === 'true';
}

async function withdrawPhotoConsent(page: Page) {
  const consentCard = page.locator('.profile-edit-notes').locator('.profile-edit-notes__card').first();
  const switchEl = consentCard.locator(
    'button[role="switch"][aria-labelledby="profile-vis-photo"]',
  );
  await switchEl.click();
  const dialog = page.locator('.profile-consent-withdraw');
  await expect(dialog).toBeVisible();
  await dialog.getByRole('button', { name: /^Отозвать$/ }).click();
  await expect(dialog).toHaveCount(0);
  await expect(switchEl).toHaveAttribute('aria-checked', 'false');
}

async function grantPhotoConsent(page: Page) {
  const consentCard = page.locator('.profile-edit-notes').locator('.profile-edit-notes__card').first();
  const switchEl = consentCard.locator(
    'button[role="switch"][aria-labelledby="profile-vis-photo"]',
  );
  if ((await switchEl.getAttribute('aria-checked')) === 'true') {
    return;
  }
  await switchEl.click();
  await page.getByRole('button', { name: /Сохранить изменения/ }).click();
  await expect(page.getByRole('button', { name: /Редактировать профиль/i })).toBeVisible({
    timeout: 60_000,
  });
}

async function assertHeaderMatchesProfileNoPhoto(page: Page) {
  const headerAvatar = page.locator('.header-profile [data-avatar]');
  const profileAvatar = page.locator('#profile-header-app [data-avatar]').first();
  await expect(headerAvatar).toHaveAttribute('data-avatar-photo', '0');
  await expect(profileAvatar).toHaveAttribute('data-avatar-photo', '0');
  const headerPhotoImg = headerAvatar.locator('img:not(.belveb-avatar__mark)');
  await expect(headerPhotoImg).toHaveCount(0);
  const headerInitials = await headerAvatar.getAttribute('data-avatar-initials');
  const profileInitials = await profileAvatar.getAttribute('data-avatar-initials');
  expect(headerInitials, 'header initials when photo hidden').toBeTruthy();
  expect(profileInitials, 'profile initials when photo hidden').toBeTruthy();
  expect(headerInitials).toBe(profileInitials);
}

test.describe('Profile photo consent syncs site header (mutating, restores state)', () => {
  test('withdraw and restore photo consent updates header without reload', async ({ page }) => {
    test.setTimeout(180_000);

    let initialPhotoConsentOn = false;
    try {
      await openProfileEdit(page);
      initialPhotoConsentOn = await photoConsentOn(page);

      if (!initialPhotoConsentOn) {
        await grantPhotoConsent(page);
        await openProfileEdit(page);
        initialPhotoConsentOn = true;
      }

      const profileAvatar = page.locator('#profile-header-app [data-avatar]').first();
      const hadPhotoBefore =
        (await profileAvatar.getAttribute('data-avatar-photo')) === '1'
        || (await profileAvatar.locator('img').count()) > 0;

      await withdrawPhotoConsent(page);
      await assertHeaderMatchesProfileNoPhoto(page);

      await page.reload({ waitUntil: 'domcontentloaded' });
      await expect(page.getByRole('button', { name: /Редактировать профиль/i })).toBeVisible();
      await assertHeaderMatchesProfileNoPhoto(page);

      if (hadPhotoBefore) {
        await page.getByRole('button', { name: /Редактировать профиль/i }).click();
        await grantPhotoConsent(page);
        const headerAvatar = page.locator('.header-profile [data-avatar]');
        await expect(headerAvatar).toHaveAttribute('data-avatar-photo', '1');
        await expect(headerAvatar.locator('img:not(.belveb-avatar__mark)')).toHaveCount(1);
      }
    } finally {
      await openProfileEdit(page);
      const nowOn = await photoConsentOn(page);
      if (nowOn !== initialPhotoConsentOn) {
        if (initialPhotoConsentOn) {
          await grantPhotoConsent(page);
        } else {
          await withdrawPhotoConsent(page);
        }
      }
    }
  });
});