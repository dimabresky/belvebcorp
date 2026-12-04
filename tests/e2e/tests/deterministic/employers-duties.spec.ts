import { test, expect, type Page } from '@playwright/test';

type Person = {
  id: number;
  instructionName?: string;
  instructionVersion?: string;
  instructionPreview?: string;
};

async function people(page: Page): Promise<Person[]> {
  const raw = await page.locator('#employers-data').textContent();
  const parsed = JSON.parse(raw || '[]') as Person[];

  return Array.isArray(parsed) ? parsed : [];
}

async function openAbout(page: Page, id: number): Promise<void> {
  const drawer = page.locator('#employers-drawer');
  const close = drawer.locator('#employers-drawer-close');
  if (await close.isVisible().catch(() => false)) {
    await close.click();
    await expect(drawer.getByRole('tab', { name: 'О работнике' })).toBeHidden();
  }

  await page.locator(`button[data-person="${id}"]`).click();
  await drawer.getByRole('tab', { name: 'О работнике' }).click();
}

test.describe('Employers directory duties', () => {
  test('about tab shows the empty duties line when no instruction is linked', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => {
      errors.push(error.message);
    });

    const response = await page.goto('/employers/');
    expect(response?.status(), 'directory returns 200').toBe(200);

    const html = await page.content();
    expect(html).not.toMatch(/Fatal error/i);
    expect(html).not.toMatch(/Parse error/i);
    expect(html).not.toMatch(/Warning:/);
    expect(html).not.toMatch(/Notice:/);

    const rows = await people(page);
    const stub = rows.find((person) => !String(person.instructionName || '').trim());
    expect(stub, 'first page includes an employee without a job instruction').toBeTruthy();
    if (!stub) {
      return;
    }

    await openAbout(page, stub.id);
    const drawer = page.locator('#employers-drawer');
    const duties = drawer.locator('[data-duties]');
    await expect(duties).toContainText('Должностные обязанности');
    await expect(duties.locator('[data-duties-state="empty"]')).toHaveText('Информация не заполнена');
    await expect(drawer.getByRole('button', { name: 'Скачать PDF' })).toHaveCount(0);
    await expect(drawer.getByRole('link', { name: 'Скачать PDF' })).toHaveCount(0);

    const linked = rows.find((person) => String(person.instructionName || '').trim() !== '');
    if (linked) {
      await openAbout(page, linked.id);
      const filled = drawer.locator('[data-duties-state="filled"]');
      await expect(filled).toContainText(String(linked.instructionName));
      if (String(linked.instructionVersion || '').trim() !== '') {
        await expect(filled).toContainText(`Версия ${linked.instructionVersion}`);
      }
      const preview = String(linked.instructionPreview || '').split('\n')[0].trim();
      if (preview !== '') {
        await expect(filled).toContainText(preview);
      }
      await expect(drawer.locator('[data-duties-state="empty"]')).toHaveCount(0);
      await expect(drawer.getByRole('button', { name: 'Скачать PDF' })).toHaveCount(0);
    }

    expect(errors, 'no uncaught page errors').toEqual([]);
  });
});
