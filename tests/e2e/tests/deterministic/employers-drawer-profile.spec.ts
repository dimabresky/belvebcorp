import { test, expect, type Page } from '@playwright/test';

type Person = {
  id: number;
  profileUrl?: string;
};

async function people(page: Page): Promise<Person[]> {
  const raw = await page.locator('#employers-data').textContent();
  const parsed = JSON.parse(raw || '[]') as Person[];

  return Array.isArray(parsed) ? parsed : [];
}

async function currentUserId(page: Page): Promise<number> {
  const raw = await page.evaluate(() => {
    const bx = (window as { BX?: { message?: (key: string) => string } }).BX;

    return bx?.message?.('USER_ID') ?? '';
  });

  return Number.parseInt(raw, 10) || 0;
}

test.describe('Employers directory drawer profile link', () => {
  test('drawer shows profile link matching employers-data profileUrl', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => {
      errors.push(error.message);
    });

    const response = await page.goto('/employers/');
    expect(response?.status(), 'directory returns 200').toBe(200);

    const html = await page.content();
    expect(html).not.toMatch(/Fatal error/i);
    expect(html).not.toMatch(/Parse error/i);

    const rows = await people(page);
    expect(rows.length, 'directory has employees').toBeGreaterThan(0);

    const myId = await currentUserId(page);
    expect(myId, 'current user id from BX.message').toBeGreaterThan(0);

    for (const person of rows) {
      const url = String(person.profileUrl || '').trim();
      expect(url, `profileUrl for id ${person.id}`).not.toBe('');
      if (person.id === myId) {
        expect(url).toBe('/profile/');
      } else {
        expect(url).toBe(`/profile/${person.id}/`);
      }
    }

    const colleague = rows.find((person) => person.id !== myId) ?? rows[0];
    await page.locator(`button[data-person="${colleague.id}"]`).click();

    const drawer = page.locator('#employers-drawer');
    const link = drawer.locator('#employers-drawer-profile');
    await expect(link).toBeVisible();
    await expect(link).toHaveText('Смотреть профиль');
    await expect(link).toHaveAttribute('href', String(colleague.profileUrl));

    const self = rows.find((person) => person.id === myId);
    if (self) {
      await drawer.locator('#employers-drawer-close').click();
      await page.locator(`button[data-person="${self.id}"]`).click();
      await expect(drawer.locator('#employers-drawer-profile')).toHaveAttribute('href', '/profile/');
    }

    expect(errors, 'no uncaught page errors').toEqual([]);
  });
});