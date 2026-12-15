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

type ActionOk = { ok: true; status: string; data: Record<string, unknown> };
type ActionFail = { ok: false; error: string; errors?: Array<{ message?: string }> };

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
  const payload = JSON.parse(raw) as {
    signedParameters?: string;
    card?: { COMPONENT?: string };
  };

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
): Promise<ActionOk | ActionFail> {
  return page.evaluate(
    async ({ component: cmp, signed, action, actionData }) => {
      try {
        const response = await (
          window as unknown as {
            BX: { ajax: { runComponentAction: (c: string, a: string, o: object) => Promise<{ status: string; data: object; errors?: object[] }> } };
          }
        ).BX.ajax.runComponentAction(cmp, action, {
          mode: 'class',
          signedParameters: signed,
          data: actionData,
        });

        return { ok: true as const, status: response.status, data: response.data as Record<string, unknown> };
      } catch (error: unknown) {
        const err = error as { message?: string; errors?: Array<{ message?: string }> };
        return {
          ok: false as const,
          error: err.message || String(error),
          errors: err.errors,
        };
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

function e2eMarkerIds(items: AbsenceItem[]): number[] {
  return items
    .filter((item) => (item.num || '').startsWith('E2E-TEST'))
    .map((item) => item.id)
    .sort((a, b) => a - b);
}

function pickFreePastRange(today: string, items: AbsenceItem[]): { start: string; end: string } | null {
  const dayMs = 86_400_000;
  const todayTs = Date.parse(`${today}T12:00:00Z`);
  for (let offset = 30; offset < 400; offset += 7) {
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

test.describe('Profile absence self API', () => {
  test('manual trip CRUD and validation', async ({ page }) => {
    await page.setViewportSize({ width: 1600, height: 900 });
    await page.goto('/profile/');
    await expect(page.locator('#profile-header-app')).toBeVisible({ timeout: 60_000 });

    const { signedParameters, component } = await readProfilePayload(page);
    expect(signedParameters).not.toBe('');

    const listResult = await runAbsenceAction(page, component, signedParameters, 'list', {});
    if (listResult.ok === false) {
      throw new Error(listResult.error);
    }
    expect(listResult.status).toBe('success');

    const today = String(listResult.data.today || '');
    const items = (listResult.data.items || []) as AbsenceItem[];
    const baselineMarkerIds = e2eMarkerIds(items);

    const range = pickFreePastRange(today, items);
    if (!range) {
      test.skip(true, 'no free past date range for admin absences');
      return;
    }

    let createdId = 0;

    try {
      const createTrip = await runAbsenceAction(page, component, signedParameters, 'create', {
        type: 'trip',
        start: range.start,
        end: range.end,
        open: 'N',
        num: '',
      });
      if (createTrip.ok === false) {
        throw new Error(createTrip.error);
      }
      const created = createTrip.data.item as AbsenceItem | undefined;
      expect(created?.type).toBe('trip');
      expect(created?.source).toBe('self');
      createdId = created?.id || 0;
      expect(createdId).toBeGreaterThan(0);

      const badVacation = await runAbsenceAction(page, component, signedParameters, 'create', {
        type: 'vacation',
        start: range.start,
        end: range.end,
        open: 'N',
        num: '',
      });
      expect(badVacation.ok).toBe(false);

      const badOpen = await runAbsenceAction(page, component, signedParameters, 'create', {
        type: 'sick',
        start: range.start,
        end: '',
        open: 'Y',
        num: 'E2E-TEST-OPEN',
      });
      expect(badOpen.ok).toBe(false);
    } finally {
      if (createdId > 0) {
        const deleted = await runAbsenceAction(page, component, signedParameters, 'delete', { id: createdId });
        if (deleted.ok === false) {
          throw new Error(deleted.error);
        }
      }

      const after = await runAbsenceAction(page, component, signedParameters, 'list', {});
      if (after.ok === false) {
        throw new Error(after.error);
      }
      const afterItems = (after.data.items || []) as AbsenceItem[];
      expect(e2eMarkerIds(afterItems)).toEqual(baselineMarkerIds);
      if (createdId > 0) {
        expect(afterItems.some((item) => item.id === createdId)).toBe(false);
      }
    }
  });
});