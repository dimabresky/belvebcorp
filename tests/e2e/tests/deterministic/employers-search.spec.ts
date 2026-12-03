import { test, expect, type Page } from '@playwright/test';

type Person = {
  id: number;
  name?: string;
  position?: string;
  department?: string;
  email?: string;
  phones?: Array<{ text?: string }>;
  inner?: string;
};

async function people(page: Page): Promise<Person[]> {
  const raw = await page.locator('#employers-data').textContent();
  const parsed = JSON.parse(raw || '[]') as Person[];

  return Array.isArray(parsed) ? parsed : [];
}

function idsAtQuery(page: Page, query: string): Promise<number[]> {
  return page
    .goto(`/employers/?q=${encodeURIComponent(query)}`)
    .then(() => people(page))
    .then((rows) => rows.map((row) => row.id));
}

function pickFragment(value: string, min = 3): string | null {
  const trimmed = value.trim();
  if (trimmed.length < min) {
    return null;
  }
  if (trimmed.length <= min + 2) {
    return trimmed;
  }

  return trimmed.slice(0, Math.max(min, Math.min(12, trimmed.length)));
}

test.describe('Employers directory search', () => {
  test('query q finds employees by directory fields', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => {
      errors.push(error.message);
    });

    const response = await page.goto('/employers/');
    expect(response?.status(), 'directory returns 200').toBe(200);

    const html = await page.content();
    expect(html).not.toMatch(/Fatal error/i);
    expect(html).not.toMatch(/Parse error/i);

    const baseline = await people(page);
    expect(baseline.length, 'baseline list not empty').toBeGreaterThan(0);

    const sample =
      baseline.find((row) => String(row.email || '').includes('@')) ??
      baseline.find((row) => String(row.name || '').trim() !== '') ??
      baseline[0];

    const email = String(sample.email || '');
    const at = email.indexOf('@');
    if (at > 2) {
      const local = email.slice(0, at);
      const fragment = pickFragment(local);
      if (fragment) {
        const ids = await idsAtQuery(page, fragment);
        expect(ids, 'search by email local part').toContain(sample.id);
      }
    }

    const name = String(sample.name || '').trim();
    const last = name.split(/\s+/)[0] || '';
    const lastFragment = pickFragment(last);
    if (lastFragment) {
      const ids = await idsAtQuery(page, lastFragment);
      expect(ids, 'search by surname fragment').toContain(sample.id);
    }

    const position = String(sample.position || '').trim();
    const positionFragment = pickFragment(position);
    if (positionFragment) {
      const ids = await idsAtQuery(page, positionFragment);
      expect(ids, 'search by position fragment').toContain(sample.id);
    }

    const department = String(sample.department || '').trim();
    const departmentFragment = pickFragment(department);
    if (departmentFragment) {
      const ids = await idsAtQuery(page, departmentFragment);
      expect(ids, 'search by department fragment').toContain(sample.id);
    }

    const phoneTexts = [
      ...(Array.isArray(sample.phones) ? sample.phones.map((p) => String(p.text || '')) : []),
      String(sample.inner || ''),
    ].filter((value) => value.trim() !== '');

    for (const phone of phoneTexts) {
      const digits = phone.replace(/\D+/g, '');
      const digitFragment = pickFragment(digits, 4) ?? pickFragment(digits);
      if (digitFragment) {
        const ids = await idsAtQuery(page, digitFragment);
        expect(ids, `search by phone digits (${digitFragment})`).toContain(sample.id);
      }

      const spaced = phone.replace(/\d/g, (d) => `${d} `).trim();
      const spacedFragment = pickFragment(spaced.replace(/\s+/g, ' '), 4);
      if (spacedFragment && spacedFragment.length >= 3) {
        const ids = await idsAtQuery(page, spacedFragment);
        expect(ids, 'search by spaced phone fragment').toContain(sample.id);
      }
      break;
    }

    expect(errors, 'no uncaught page errors').toEqual([]);
  });
});