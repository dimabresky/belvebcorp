import type { Page } from '@playwright/test';

const HHMM = /^\d{2}:\d{2}$/;

export type RoomTimeRange = { from: string; to: string };

/**
 * Reads «Начало» / «Окончание» from booking-room-detail time picker.
 * Room page uses static spans; modal/edit use select elements.
 */
export async function readBookingRoomTimeRange(page: Page): Promise<RoomTimeRange | null> {
  const root = page.locator('#booking-app');

  const readFromLabel = async (labelText: string): Promise<string> => {
    const label = root.locator('label').filter({ hasText: labelText }).first();
    if ((await label.count()) === 0) {
      return '';
    }
    const select = label.locator('select');
    if ((await select.count()) > 0) {
      return (await select.inputValue()).trim();
    }
    const span = label.locator('span.tabular-nums').first();
    if ((await span.count()) > 0) {
      return (await span.innerText()).trim();
    }
    return '';
  };

  const from = await readFromLabel('Начало');
  const to = await readFromLabel('Окончание');
  if (!HHMM.test(from) || !HHMM.test(to)) {
    return null;
  }
  return { from, to };
}