import { test, expect, type Page } from '@playwright/test';

type AbsenceItem = {
  id: number;
  type: string;
  source: string;
  start: string;
  end: string;
  open: boolean;
  num?: string;
};

async function readProfilePayload(page: Page): Promise<{ signedParameters: string; component: string }> {
  const raw = await page.evaluate(() => {
    const scripts = Array.from(document.querySelectorAll('script'));
    for (const script of scripts) {
      const text = script.textContent || '';
      const marker = 'var payload = ';
      const idx = text.indexOf(marker);
      if (idx === -1) {
        continue;
      }
      const start = idx + marker.length;
      const end = text.indexOf(';\n', start);
      if (end === -1) {
        continue;
      }
      return text.slice(start, end);
    }

    return '';
  });
  expect(raw, 'profile payload script').not.toBe('');
  const payload = JSON.parse(raw) as { signedParameters?: string; card?: { COMPONENT?: string } };

  return {
    signedParameters: payload.signedParameters || '',
    component: payload.card?.COMPONENT || 'belveb:profile.header',
  };
}

async function runAbsenceAction(
  page: Page,
  component: string,
  signedParameters: string,
  name: string,
  data: Record<string, unknown>,
): Promise<{ ok: true; data: Record<string, unknown> } | { ok: false; error: string }> {
  return page.evaluate(
    async ({ component: cmp, signed, action, actionData }) => {
      try {
        const response = await (
          window as unknown as {
            BX: { ajax: { runComponentAction: (c: string, a: string, o: object) => Promise<{ data: object }> } };
          }
        ).BX.ajax.runComponentAction(cmp, action, {
          mode: 'class',
          signedParameters: signed,
          data: actionData,
        });

        return { ok: true as const, data: response.data as Record<string, unknown> };
      } catch (error: unknown) {
        const err = error as { message?: string };
        return { ok: false as const, error: err.message || String(error) };
      }
    },
    { component, signed: signedParameters, action: name, actionData: data },
  );
}

function rangesOverlap(aStart: string, aEnd: string, bStart: string, bEnd: string, bOpen: boolean): boolean {
  const aTo = aEnd || '9999-12-31';
  const bTo = bOpen || !bEnd ? '9999-12-31' : bEnd;
  return aStart <= bTo && bStart <= aTo;
}

function pickFreePastRange(today: string, items: AbsenceItem[]): { start: string; end: string } | null {
  const dayMs = 86_400_000;
  const todayTs = Date.parse(`${today}T12:00:00Z`);
  for (let offset = 60; offset < 500; offset += 7) {
    const startTs = todayTs - offset * dayMs;
    const endTs = startTs + 2 * dayMs;
    const start = new Date(startTs).toISOString().slice(0, 10);
    const end = new Date(endTs).toISOString().slice(0, 10);
    const clash = items.some((item) => rangesOverlap(start, end, item.start, item.open ? '' : item.end, item.open));
    if (!clash) {
      return { start, end };
    }
  }

  return null;
}

function e2eMarkerIds(items: AbsenceItem[]): number[] {
  return items
    .filter((item) => (item.num || '').startsWith('E2E-TEST'))
    .map((item) => item.id)
    .sort((a, b) => a - b);
}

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

test.describe('Profile absences CRUD', () => {
  test('sick marker record list, validation, UI delete with restore', async ({ page }) => {
    const pageErrors: string[] = [];
    page.on('pageerror', (error) => pageErrors.push(error.message));

    await openProfileEdit(page);
    const { signedParameters, component } = await readProfilePayload(page);

    const listResult = await runAbsenceAction(page, component, signedParameters, 'list', {});
    if (listResult.ok === false) {
      throw new Error(listResult.error);
    }
    const today = String(listResult.data.today || '');
    const baseline = (listResult.data.items || []) as AbsenceItem[];
    const baselineMarkerIds = e2eMarkerIds(baseline);

    const range = pickFreePastRange(today, baseline);
    if (!range) {
      test.skip(true, 'no free past date range for admin absences');
      return;
    }

    const marker = `E2E-TEST-${Math.floor(Date.now() / 1000)}`.slice(0, 20);
    let createdId = 0;

    try {
      const create = await runAbsenceAction(page, component, signedParameters, 'create', {
        type: 'sick',
        start: range.start,
        end: range.end,
        open: 'N',
        num: marker,
      });
      if (create.ok === false) {
        throw new Error(create.error);
      }
      const item = create.data.item as AbsenceItem | undefined;
      createdId = item?.id || 0;
      expect(createdId).toBeGreaterThan(0);

      const overlap = await runAbsenceAction(page, component, signedParameters, 'create', {
        type: 'sick',
        start: range.start,
        end: range.end,
        open: 'N',
        num: 'E2E-TEST-DUP',
      });
      expect(overlap.ok).toBe(false);

      await page.reload();
      await openProfileEdit(page);
      const absences = page.getByTestId('profile-absences-section');
      await expect(absences.getByText(`Лист № ${marker}`)).toBeVisible({ timeout: 30_000 });

      const row = absences.locator('li').filter({ hasText: marker });
      await row.getByRole('button', { name: /^Удалить$/i }).click();
      await expect(page.getByText(/Отсутствие удалено/i)).toBeVisible({ timeout: 30_000 });
      createdId = 0;
    } finally {
      if (createdId > 0) {
        await runAbsenceAction(page, component, signedParameters, 'delete', { id: createdId });
      }
      const after = await runAbsenceAction(page, component, signedParameters, 'list', {});
      if (after.ok === false) {
        throw new Error(after.error);
      }
      const afterItems = (after.data.items || []) as AbsenceItem[];
      expect(e2eMarkerIds(afterItems)).toEqual(baselineMarkerIds);
      expect(afterItems.some((item) => item.id === createdId)).toBe(false);
      expect(pageErrors, 'no JS errors on /profile/').toEqual([]);
    }
  });
});