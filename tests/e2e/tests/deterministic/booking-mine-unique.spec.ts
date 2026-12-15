import { test, expect } from '@playwright/test';

/**
 * Mine/profile booking lists must not duplicate rows (booking id is the Vue list key).
 * Read-only: no create/cancel actions.
 */

test.describe.configure({ mode: 'serial' });

const GOTO = { waitUntil: 'domcontentloaded' as const };

type MountPayload = {
  bookings?: Array<{ id: number; status: string }>;
};

async function mountPayload(page: import('@playwright/test').Page): Promise<MountPayload | null> {
  return page.evaluate(() => {
    const scripts = Array.from(document.querySelectorAll('script'));
    for (const script of scripts) {
      const text = script.textContent || '';
      if (!text.includes('BX.Booking.mount(')) {
        continue;
      }
      const marker = 'BX.Booking.mount(';
      let i = text.indexOf(marker) + marker.length;
      while (i < text.length && text[i] !== '{') {
        i += 1;
      }
      let depth = 0;
      const jsonStart = i;
      for (; i < text.length; i += 1) {
        const ch = text[i];
        if (ch === '{') {
          depth += 1;
        } else if (ch === '}') {
          depth -= 1;
          if (depth === 0) {
            try {
              return JSON.parse(text.slice(jsonStart, i + 1)) as MountPayload;
            } catch {
              return null;
            }
          }
        }
      }
    }

    return null;
  });
}

async function bookingIdsFromPage(page: import('@playwright/test').Page): Promise<number[]> {
  const payload = await mountPayload(page);
  const bookings = payload?.bookings ?? [];
  return bookings.map((row) => Number(row.id)).filter((id) => id > 0);
}

function assertUniqueIds(ids: number[], label: string): void {
  if (ids.length === 0) {
    return;
  }
  const set = new Set(ids);
  expect(set.size, `${label}: duplicate booking ids (${ids.length} rows, ${set.size} unique)`).toBe(ids.length);
}

async function previousBookingIds(page: import('@playwright/test').Page): Promise<number[]> {
  const items = page.locator('[data-booking-section="previous"] li[data-booking-id]');
  const count = await items.count();
  const ids: number[] = [];
  for (let i = 0; i < count; i += 1) {
    const raw = await items.nth(i).getAttribute('data-booking-id');
    const id = Number(raw);
    if (id > 0) {
      ids.push(id);
    }
  }

  return ids;
}

test.describe('Booking mine lists — unique ids (read-only)', () => {
  test('/booking/my/ payload bookings are unique', async ({ page }) => {
    await page.goto('/booking/my/', GOTO);
    await expect(page.locator('#booking-app')).toBeVisible();
    await expect(page.locator('#booking-app h2').first()).toBeVisible({ timeout: 15_000 });

    let ids: number[] = [];
    await expect
      .poll(
        async () => {
          ids = await bookingIdsFromPage(page);
          if (ids.length === 0) {
            return true;
          }
          return new Set(ids).size === ids.length;
        },
        { timeout: 15_000 },
      )
      .toBe(true);

    if (ids.length === 0) {
      test.skip(true, 'user has no bookings in payload');
      return;
    }
    assertUniqueIds(ids, 'payload.bookings');
  });

  test('/booking/my/ current booked cards have no duplicate ids', async ({ page }) => {
    await page.goto('/booking/my/', GOTO);
    await expect(page.locator('#booking-app')).toBeVisible();

    const payload = await mountPayload(page);
    const booked = (payload?.bookings ?? [])
      .filter((row) => row.status === 'booked')
      .map((row) => row.id);
    if (booked.length === 0) {
      test.skip(true, 'no active booked rows in payload');
    }
    assertUniqueIds(booked, 'active booked rows in payload');
  });

  test('/booking/my/ previous list expands a single row per click', async ({ page }) => {
    await page.goto('/booking/my/', GOTO);
    await expect(page.locator('#booking-app')).toBeVisible();

    const previousIds = await previousBookingIds(page);
    if (previousIds.length === 0) {
      test.skip(true, 'no previous bookings on page');
    }
    assertUniqueIds(previousIds, 'previous section DOM ids');

    const toggleButtons = page.locator('[data-booking-section="previous"] button[data-booking-id]');
    await toggleButtons.first().click();
    await expect(page.locator('[data-booking-section="previous"] button[aria-expanded="true"]')).toHaveCount(1);
  });

  test('/profile/bookings/ pages do not repeat booking ids', async ({ page }) => {
    await page.goto('/profile/bookings/', GOTO);
    await expect(page.locator('#booking-app')).toBeVisible();
    await expect(page.locator('#booking-app .belveb-booking-profile__title')).toBeVisible({ timeout: 15_000 });

    const pageOneIds = await bookingIdsFromPage(page);
    if (pageOneIds.length === 0) {
      test.skip(true, 'user has no profile bookings in payload');
    }
    assertUniqueIds(pageOneIds, 'profile page 1 payload');

    const cards = page.locator('#booking-app .belveb-booking-profile__card');
    const cardFingerprint = async (): Promise<string[]> => {
      const n = await cards.count();
      const out: string[] = [];
      for (let i = 0; i < n; i += 1) {
        out.push((await cards.nth(i).innerText()).replace(/\s+/g, ' ').trim());
      }

      return out;
    };

    const pageOnePrints = await cardFingerprint();
    if (pageOnePrints.length > 0) {
      expect(pageOnePrints.length).toBeLessThanOrEqual(5);
      expect(new Set(pageOnePrints).size, 'profile page 1 duplicate cards').toBe(pageOnePrints.length);
    }

    const pagination = page.locator('#booking-app ui-pagination');
    if (!(await pagination.isVisible())) {
      return;
    }

    const nextControl = pagination.locator('button').filter({ hasText: /^2$/ });
    if ((await nextControl.count()) === 0) {
      return;
    }

    await nextControl.first().click();
    const pageTwoPrints = await cardFingerprint();
    if (pageTwoPrints.length === 0) {
      return;
    }
    expect(new Set(pageTwoPrints).size, 'profile page 2 duplicate cards').toBe(pageTwoPrints.length);

    const pageOneSet = new Set(pageOnePrints);
    const overlap = pageTwoPrints.filter((row) => pageOneSet.has(row));
    expect(overlap, 'profile pagination shows the same cards on page 2').toEqual([]);
  });
});