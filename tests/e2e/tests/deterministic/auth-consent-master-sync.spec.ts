import { test, expect, type Locator, type Page } from '@playwright/test';

async function childConsentInputs(page: Page): Promise<Locator> {
  return page.locator(
    '.belveb-auth__children input[type="checkbox"][data-consent]:not([data-consent="master"])',
  );
}

async function assertMasterMatchesChildren(page: Page): Promise<void> {
  const master = page.locator('input[data-consent="master"]');
  const children = await childConsentInputs(page);
  const count = await children.count();
  let anyChecked = false;
  for (let i = 0; i < count; i += 1) {
    if (await children.nth(i).isChecked()) {
      anyChecked = true;
      break;
    }
  }
  if (anyChecked) {
    await expect(master).toBeChecked();
  } else {
    await expect(master).not.toBeChecked();
  }
}

async function openAuthForm(page: Page, baseURL: string): Promise<void> {
  await page.goto(`${baseURL}/auth/`);
  await expect(page.locator('.belveb-auth')).toBeVisible({ timeout: 30_000 });
  await expect(page.locator('input[data-consent="master"]')).toBeVisible();
}

async function expandChildConsentsIfNeeded(page: Page): Promise<void> {
  const childSection = page.locator('.belveb-auth__children');
  const expand = page.locator('button.belveb-auth__count');
  if (!(await childSection.isVisible())) {
    await expand.click();
  }
  await expect.poll(async () => (await childConsentInputs(page)).count()).toBeGreaterThan(0);
}

/**
 * Master consent gate follows child checkboxes: on when at least one child is checked.
 * Read-only: no login submit.
 */
test.describe('Auth consent master sync (read-only)', () => {
  test.use({ storageState: { cookies: [], origins: [] } });

  test('master matches children on load and after toggling a child', async ({ page }) => {
    const baseURL = process.env.SITE_URL || 'http://177.177.212.67';
    await openAuthForm(page, baseURL);
    await expandChildConsentsIfNeeded(page);

    await assertMasterMatchesChildren(page);

    const children = await childConsentInputs(page);
    const child = children.first();
    const wasChecked = await child.isChecked();

    await child.setChecked(!wasChecked);
    await assertMasterMatchesChildren(page);

    await child.setChecked(wasChecked);
    await assertMasterMatchesChildren(page);
  });
});