import { expect, test } from '@playwright/test';
import { readBookingRoomTimeRange } from '../lib/booking-room-time-range';

const GOTO = { waitUntil: 'domcontentloaded' as const };

const BADGE_LABELS: Record<string, string> = {
  available: 'Доступно',
  busy: 'Занято',
  unavailable: 'Недоступно',
};

type BadgeProbe = {
  error?: string;
  hasRangeAvailability?: boolean;
  availability?: string;
  expectedLabel?: string;
};

test.describe('Booking room card availability badge (read-only)', () => {
  test('badge text matches rangeAvailability for the current time range', async ({ page }) => {
    await page.goto('/booking/', GOTO);
    const bookingApp = page.locator('#booking-app');
    await expect(bookingApp).toBeVisible();

    const roomLink = bookingApp
      .locator(
        'a[href^="/booking/"]:not([href="/booking/"]):not([href^="/booking/my"]):not([href*="logout"]):not([href*="?"])'
      )
      .first();
    if ((await roomLink.count()) === 0) {
      test.skip(true, 'No room links on /booking/ — skip until booking data is available');
      return;
    }

    await roomLink.click();
    await page.waitForLoadState('domcontentloaded');
    await expect(page.getByTestId('booking-until-day-end')).toBeVisible();

    const badge = page.getByTestId('booking-room-availability');
    await expect(badge).toBeVisible();

    const range = await readBookingRoomTimeRange(page);
    if (!range) {
      test.fail(true, 'Could not read Начало/Окончание from room time picker');
      return;
    }

    const probe = await page.evaluate(
      ([timeFrom, timeTo]): BadgeProbe => {
        const BX = (window as typeof window & {
          BX?: { Booking?: { Domain?: Record<string, unknown> }; message?: (k: string) => string };
        }).BX;
        const D = BX?.Booking?.Domain;
        if (!D || !BX.message) {
          return { error: 'no-domain' };
        }

        const script = Array.from(document.scripts)
          .map((tag) => tag.textContent || '')
          .find((body) => body.includes('BX.Booking.mount'));
        const jsonMatch = script?.match(/BX\.Booking\.mount\((\{[\s\S]*?\}),\s*['"]#booking-room-root['"]\)/);
        if (!jsonMatch) {
          return { error: 'no-payload' };
        }

        type Payload = {
          room: { code: string };
          day: string;
        };

        let payload: Payload;
        try {
          payload = JSON.parse(jsonMatch[1]) as Payload;
        } catch {
          return { error: 'bad-payload' };
        }

        const ViewMapper = D.ViewMapper as new () => {
          capture: (p: Payload) => {
            roomByCode: (code: string) => unknown | null;
            timelineFor: (room: unknown, day: unknown, ignore: number) => {
              rangeAvailability?: (range: unknown) => string;
            };
          };
        };
        const CalendarDate = D.CalendarDate as new (d: string) => unknown;
        const MinuteOfDay = D.MinuteOfDay as new (t: string) => unknown;
        const TimeRange = D.TimeRange as new (a: unknown, b: unknown) => unknown;

        const model = new ViewMapper().capture(payload);
        const room = model.roomByCode(payload.room.code);
        if (!room) {
          return { error: 'no-room' };
        }

        const timeline = model.timelineFor(room, new CalendarDate(payload.day), 0);
        if (typeof timeline.rangeAvailability !== 'function') {
          return { hasRangeAvailability: false };
        }

        const availability = timeline.rangeAvailability(
          new TimeRange(new MinuteOfDay(timeFrom), new MinuteOfDay(timeTo))
        );
        const labelKeys: Record<string, string> = {
          available: 'BELVEB_BOOKING_STATUS_AVAILABLE',
          busy: 'BELVEB_BOOKING_STATUS_BUSY',
          unavailable: 'BELVEB_BOOKING_STATUS_UNAVAILABLE',
        };
        const phrase = labelKeys[availability];
        const expectedLabel = phrase ? BX.message(phrase) : '';

        return {
          hasRangeAvailability: true,
          availability,
          expectedLabel,
        };
      },
      [range.from, range.to] as const
    );

    if (probe.error) {
      test.fail(true, `Could not probe badge: ${probe.error}`);
      return;
    }

    if (!probe.hasRangeAvailability) {
      test.fail(true, 'rangeAvailability missing in BX.Booking.Domain on this stand');
      return;
    }

    expect(probe.availability, `range ${range.from}–${range.to}`).toMatch(/^(available|busy|unavailable)$/);
    const fallback = BADGE_LABELS[probe.availability as string] || '';
    const expected = probe.expectedLabel || fallback;
    expect(expected, 'known Russian label for availability').not.toBe('');

    await expect(badge).toHaveText(expected);
  });
});