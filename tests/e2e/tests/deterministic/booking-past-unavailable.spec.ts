import { expect, test } from '@playwright/test';

const GOTO = { waitUntil: 'domcontentloaded' as const };

function parseClockTime(text: string): number | null {
  const match = text.trim().match(/^(\d{2}):(\d{2})$/);
  if (!match) {
    return null;
  }
  return Number(match[1]) * 60 + Number(match[2]);
}

function minutesToHhmm(total: number): string {
  const hour = Math.floor(total / 60);
  const minute = total % 60;
  return `${String(hour).padStart(2, '0')}:${String(minute).padStart(2, '0')}`;
}

type TimelineProbe = {
  error?: string;
  clock: string;
  day: string;
  clockDate: string;
  pastEmpty: string;
  busyFrom: string;
  availabilityPast: string;
  hasPastSlot: boolean;
  hasBusySlot: boolean;
};

test.describe('Booking past vs busy labels (read-only)', () => {
  test('past slot shows «Недоступно», booked slot stays occupied on room timeline', async ({ page }) => {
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

    const timelineState = await page.evaluate((): TimelineProbe => {
      const BX = (window as typeof window & { BX?: { Booking?: { Domain?: Record<string, unknown> } } }).BX;
      const D = BX?.Booking?.Domain;
      if (!D) {
        return {
          error: 'no-domain',
          clock: '',
          day: '',
          clockDate: '',
          pastEmpty: '',
          busyFrom: '',
          availabilityPast: '',
          hasPastSlot: false,
          hasBusySlot: false,
        };
      }

      const script = Array.from(document.scripts)
        .map((tag) => tag.textContent || '')
        .find((body) => body.includes('BX.Booking.mount'));
      const jsonMatch = script?.match(/BX\.Booking\.mount\((\{[\s\S]*?\}),\s*['"]#booking-room-root['"]\)/);
      if (!jsonMatch) {
        return {
          error: 'no-payload',
          clock: '',
          day: '',
          clockDate: '',
          pastEmpty: '',
          busyFrom: '',
          availabilityPast: '',
          hasPastSlot: false,
          hasBusySlot: false,
        };
      }

      type Payload = {
        clock: { date: string; time: string };
        room: { code: string; grid: { workFrom: string; workTo: string; stepMinutes: number } };
        day: string;
      };

      let payload: Payload;
      try {
        payload = JSON.parse(jsonMatch[1]) as Payload;
      } catch {
        return {
          error: 'bad-payload',
          clock: '',
          day: '',
          clockDate: '',
          pastEmpty: '',
          busyFrom: '',
          availabilityPast: '',
          hasPastSlot: false,
          hasBusySlot: false,
        };
      }

      const ViewMapper = D.ViewMapper as new () => {
        capture: (p: Payload) => {
          roomByCode: (code: string) => { grid: () => { view: () => Payload['room']['grid'] } } | null;
          timelineFor: (
            room: unknown,
            day: unknown,
            ignore: number
          ) => {
            slots: () => Array<{ view: () => { from: string; state: string } }>;
            rangeAvailability: (range: unknown) => string;
          };
        };
      };
      const CalendarDate = D.CalendarDate as new (d: string) => unknown;
      const MinuteOfDay = D.MinuteOfDay as new (t: string) => unknown;
      const TimeRange = D.TimeRange as new (a: unknown, b: unknown) => unknown;
      const FixedClock = D.FixedClock as new (d: unknown, t: unknown) => unknown;

      const model = new ViewMapper().capture(payload);
      const room = model.roomByCode(payload.room.code);
      if (!room) {
        return {
          error: 'no-room',
          clock: payload.clock.time,
          day: payload.day,
          clockDate: payload.clock.date,
          pastEmpty: '',
          busyFrom: '',
          availabilityPast: '',
          hasPastSlot: false,
          hasBusySlot: false,
        };
      }

      const day = new CalendarDate(payload.day);
      const timeline = model.timelineFor(room, day, 0);
      const slots = timeline.slots().map((slot) => slot.view());
      const pastEmpty = slots.find((slot) => slot.state === 'past');
      const busy = slots.find((slot) => slot.state === 'busy');

      const workFrom = payload.room.grid.workFrom;
      const fromMin = Number(workFrom.split(':')[0]) * 60 + Number(workFrom.split(':')[1]);
      const pastRange = new TimeRange(new MinuteOfDay(workFrom), new MinuteOfDay(minutesToHhmm(fromMin + 60)));

      return {
        clock: payload.clock.time,
        day: payload.day,
        clockDate: payload.clock.date,
        pastEmpty: pastEmpty ? pastEmpty.from : '',
        busyFrom: busy ? busy.from : '',
        availabilityPast: timeline.rangeAvailability(pastRange),
        hasPastSlot: !!pastEmpty,
        hasBusySlot: !!busy,
      };

      function minutesToHhmm(total: number): string {
        const hour = Math.floor(total / 60);
        const minute = total % 60;
        return `${String(hour).padStart(2, '0')}:${String(minute).padStart(2, '0')}`;
      }
    });

    if (timelineState.error) {
      test.skip(true, `Could not read booking payload: ${timelineState.error}`);
      return;
    }

    if (timelineState.day !== timelineState.clockDate) {
      test.skip(true, 'Room day is not today — open today for past-slot check');
      return;
    }

    const nowMinutes = parseClockTime(timelineState.clock);
    expect(nowMinutes, 'server clock time on room page').not.toBeNull();
    if (nowMinutes === null) {
      return;
    }

    if (nowMinutes <= 8 * 60 + 30) {
      test.skip(true, 'Server time too early for a deterministic past slot on today');
      return;
    }

    expect(timelineState.hasPastSlot, 'timeline should include past empty slots').toBe(true);
    expect(timelineState.availabilityPast).toBe('unavailable');

    const badge = page.getByTestId('booking-room-availability');
    await expect(badge).toBeVisible();

    const pastFrom = timelineState.pastEmpty || '08:00';
    const startSelect = page.locator('select').first();
    if ((await startSelect.locator(`option[value="${pastFrom}"]`).count()) === 0) {
      test.skip(true, `Start select has no option for past slot ${pastFrom}`);
      return;
    }
    await startSelect.selectOption(pastFrom);
    const endSelect = page.locator('select').nth(1);
    const fromTotal = parseClockTime(pastFrom);
    if (fromTotal === null) {
      test.skip(true, 'Could not parse past start time');
      return;
    }
    const pastTo = minutesToHhmm(fromTotal + 60);
    if ((await endSelect.locator(`option[value="${pastTo}"]`).count()) === 0) {
      test.skip(true, `End select has no option for ${pastTo}`);
      return;
    }
    await endSelect.selectOption(pastTo);

    await expect(badge).toHaveText('Недоступно');

    if (timelineState.hasBusySlot && timelineState.busyFrom) {
      const busyCards = page.locator('.border-bk-busy-edge.bg-bk-busy');
      await expect(busyCards.first()).toBeVisible();
      await expect(busyCards.first()).not.toHaveText('Недоступно');
    }
  });
});