import { test, expect } from '@playwright/test';

/**
 * Mine/profile booking lists must not duplicate rows (booking id is the Vue list key).
 * Read-only: no create/cancel actions.
 */

test.describe.configure({ mode: 'serial' });

const GOTO = { waitUntil: 'domcontentloaded' as const };

async function bookingIdsFromPage(page: import('@playwright/test').Page): Promise<number[]> {
  const payload = await page.evaluate(() => {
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
              return JSON.parse(text.slice(jsonStart, i + 1)) as { bookings?: Array<{ id: number }> };
            } catch {
              return null;
            }
          }
        }
      }
    }

    return null;
  });

  const bookings = payload?.bookings ?? [];
  return bookings.map((row) => Number(row.id)).filter((id) => id > 0);
}

function assertUniqueIds(ids: number[], label: string): void {
  const set = new Set(ids);
  expect(set.size, `${label}: duplicate booking ids (${ids.length} rows, ${set.size} unique)`).toBe(ids.length);
}

test.describe('Booking mine lists — unique ids (read-only)', () => {
  test('/booking/my/ payload bookings are unique', async ({ page }) => {
    await page.goto('/booking/my/', GOTO);
    await expect(page.locator('#booking-app')).toBeVisible();
    await expect(page.locator('booking-my-bookings')).toBeVisible();

    const ids = await bookingIdsFromPage(page);
    expect(ids.length, 'page should expose booking payload').toBeGreaterThan(0);
    assertUniqueIds(ids, 'payload.bookings');
  });

  test('/booking/my/ current booked cards have no duplicate ids', async ({ page }) => {
    await page.goto('/booking/my/', GOTO);
    await expect(page.locator('#booking-app')).toBeVisible();

    const payload = await page.evaluate(() => {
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
              return JSON.parse(text.slice(jsonStart, i + 1)) as {
                bookings?: Array<{ id: number; status: string }>;
              };
            }
          }
        }
      }

      return null;
    });

    const booked = (payload?.bookings ?? []).filter((row) => row.status === 'booked').map((row) => row.id);
    assertUniqueIds(booked, 'active booked rows in payload');
  });

  test('/booking/my/ previous list expands a single row per click', async ({ page }) => {
    await page.goto('/booking/my/', GOTO);
    await expect(page.locator('#booking-app')).toBeVisible();

    const toggleButtons = page.locator('booking-my-bookings ul').nth(1).locator('li button[aria-expanded]');
    const count = await toggleButtons.count();
    test.skip(count < 1, 'no previous bookings to expand');

    const signatures: string[] = [];
    for (let i = 0; i < count; i += 1) {
      const text = (await toggleButtons.nth(i).innerText()).replace(/\s+/g, ' ').trim();
      signatures.push(text);
    }
    const uniqueSignatures = new Set(signatures);
    expect(
      uniqueSignatures.size,
      `previous list shows duplicate cards (${count} visible, ${uniqueSignatures.size} unique labels)`,
    ).toBe(count);

    await toggleButtons.first().click();
    await expect(page.locator('booking-my-bookings button[aria-expanded="true"]')).toHaveCount(1);
  });

  test('/profile/bookings/ pages do not repeat booking ids', async ({ page }) => {
    await page.goto('/profile/bookings/', GOTO);
    await expect(page.locator('#booking-app')).toBeVisible();
    await expect(page.locator('booking-profile-list')).toBeVisible();

    const pageOneIds = await bookingIdsFromPage(page);
    assertUniqueIds(pageOneIds, 'profile page 1 payload');

    const cards = page.locator('booking-profile-list .belveb-booking-profile__card');
    const cardFingerprint = async (): Promise<string[]> => {
      const n = await cards.count();
      const out: string[] = [];
      for (let i = 0; i < n; i += 1) {
        out.push((await cards.nth(i).innerText()).replace(/\s+/g, ' ').trim());
      }

      return out;
    };

    const pageOnePrints = await cardFingerprint();
    expect(pageOnePrints.length).toBeLessThanOrEqual(5);
    expect(new Set(pageOnePrints).size, 'profile page 1 duplicate cards').toBe(pageOnePrints.length);

    const pagination = page.locator('booking-profile-list ui-pagination');
    if (!(await pagination.isVisible())) {
      return;
    }

    const nextControl = pagination.locator('button').filter({ hasText: /^2$/ });
    if ((await nextControl.count()) === 0) {
      return;
    }

    await nextControl.first().click();
    const pageTwoPrints = await cardFingerprint();
    expect(new Set(pageTwoPrints).size, 'profile page 2 duplicate cards').toBe(pageTwoPrints.length);

    const pageOneSet = new Set(pageOnePrints);
    const overlap = pageTwoPrints.filter((row) => pageOneSet.has(row));
    expect(overlap, 'profile pagination shows the same cards on page 2').toEqual([]);
  });
});