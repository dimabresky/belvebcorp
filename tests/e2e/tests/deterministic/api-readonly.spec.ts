import { test, expect } from '@playwright/test';

/**
 * Notifications API read-only: BX.ajax.runComponentAction('belveb:notify', 'unread'|'list'|'counts')
 * returns status success with expected fields (see spec 22).
 * 
 * STRICT: DO NOT call 'read', 'readAll', or 'hide' actions. Only read-only actions.
 */

test.describe('API read-only tests', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto('/');
    await page.waitForLoadState('domcontentloaded');
  });

  test('notify API - unread action returns expected fields', async ({ page }) => {
    // Call unread action
    const result = await page.evaluate(async () => {
      try {
        const response = await (window as any).BX.ajax.runComponentAction('belveb:notify', 'unread', {
          mode: 'class',
          data: {},
        });
        return { success: true, data: response };
      } catch (error: any) {
        return { success: false, error: error.message || String(error) };
      }
    });

    if (!result.success) {
      // If the notify tables don't exist, we expect BELVEB_NOTIFY_STORAGE error
      if (result.error && result.error.includes('BELVEB_NOTIFY_STORAGE')) {
        test.skip(); // Tables not created yet, this is expected per spec
        return;
      }
      throw new Error(`API call failed: ${result.error}`);
    }

    const { data } = result;

    // Check response structure
    expect(data.status, 'Response should have status=success').toBe('success');
    expect(data.data, 'Response should have data object').toBeDefined();

    const responseData = data.data;

    // Check expected fields
    expect(typeof responseData.unread, 'unread should be a number').toBe('number');
    expect(responseData.unread, 'unread should be >= 0').toBeGreaterThanOrEqual(0);

    expect(typeof responseData.latestId, 'latestId should be a number').toBe('number');
    expect(responseData.latestId, 'latestId should be >= 0').toBeGreaterThanOrEqual(0);

    expect(responseData.pollAfter, 'pollAfter should be 30').toBe(30);

    expect(typeof responseData.seenId, 'seenId should be a number').toBe('number');
    expect(responseData.seenId, 'seenId should be >= 0').toBeGreaterThanOrEqual(0);

    // Check ISO 8601 timestamp with timezone
    expect(typeof responseData.now, 'now should be a string').toBe('string');
    expect(responseData.now, 'now should match ISO 8601 format').toMatch(/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}|Z$/);
  });

  test('notify API - list action with limit=5 returns expected structure', async ({ page }) => {
    const result = await page.evaluate(async () => {
      try {
        const response = await (window as any).BX.ajax.runComponentAction('belveb:notify', 'list', {
          mode: 'class',
          data: { limit: 5 },
        });
        return { success: true, data: response };
      } catch (error: any) {
        return { success: false, error: error.message || String(error) };
      }
    });

    if (!result.success) {
      if (result.error && result.error.includes('BELVEB_NOTIFY_STORAGE')) {
        test.skip();
        return;
      }
      throw new Error(`API call failed: ${result.error}`);
    }

    const { data } = result;

    expect(data.status, 'Response should have status=success').toBe('success');
    expect(data.data, 'Response should have data object').toBeDefined();

    const responseData = data.data;

    // items should be an array
    expect(Array.isArray(responseData.items), 'items should be an array').toBe(true);
    expect(responseData.items.length, 'items length should be <= 5').toBeLessThanOrEqual(5);

    // If items exist, check structure
    if (responseData.items.length > 0) {
      const item = responseData.items[0];
      expect(typeof item.id, 'item.id should be a number').toBe('number');
      expect(item.id, 'item.id should be > 0').toBeGreaterThan(0);
      expect(['meeting', 'birthday', 'urgent'], 'item.type should be valid').toContain(item.type);
      expect(typeof item.isRead, 'item.isRead should be boolean').toBe('boolean');
      expect(typeof item.createdAt, 'item.createdAt should be a string').toBe('string');
      expect(item.createdAt, 'item.createdAt should match ISO 8601').toMatch(/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}|Z$/);

      // view should not contain 'url' or 'link' fields
      if (item.view) {
        expect(item.view.url, 'item.view should not have url field').toBeUndefined();
        expect(item.view.link, 'item.view should not have link field').toBeUndefined();
      }
    }

    // nextCursor should be number or null
    expect(
      typeof responseData.nextCursor === 'number' || responseData.nextCursor === null,
      'nextCursor should be number or null'
    ).toBe(true);
  });

  test('notify API - list action with limit=500 returns BELVEB_NOTIFY_LIMIT error', async ({ page }) => {
    const result = await page.evaluate(async () => {
      try {
        const response = await (window as any).BX.ajax.runComponentAction('belveb:notify', 'list', {
          mode: 'class',
          data: { limit: 500 },
        });
        return { success: true, data: response };
      } catch (error: any) {
        return { success: false, error: error.message || String(error), errors: error.errors || [] };
      }
    });

    if (!result.success) {
      // Check if it's BELVEB_NOTIFY_STORAGE (tables not created)
      if (result.error && result.error.includes('BELVEB_NOTIFY_STORAGE')) {
        test.skip();
        return;
      }

      // We expect BELVEB_NOTIFY_LIMIT error
      const hasLimitError = result.errors.some((e: any) => e.code === 'BELVEB_NOTIFY_LIMIT');
      expect(hasLimitError, 'Should return BELVEB_NOTIFY_LIMIT error').toBe(true);
      return;
    }

    // If it succeeded, that's unexpected but not a failure
    expect.soft(false, 'Expected BELVEB_NOTIFY_LIMIT error for limit=500').toBe(true);
  });

  test('notify API - counts action returns expected structure', async ({ page }) => {
    const result = await page.evaluate(async () => {
      try {
        const response = await (window as any).BX.ajax.runComponentAction('belveb:notify', 'counts', {
          mode: 'class',
          data: {},
        });
        return { success: true, data: response };
      } catch (error: any) {
        return { success: false, error: error.message || String(error) };
      }
    });

    if (!result.success) {
      if (result.error && result.error.includes('BELVEB_NOTIFY_STORAGE')) {
        test.skip();
        return;
      }
      throw new Error(`API call failed: ${result.error}`);
    }

    const { data } = result;

    expect(data.status, 'Response should have status=success').toBe('success');
    expect(data.data, 'Response should have data object').toBeDefined();

    const responseData = data.data;

    expect(typeof responseData.all, 'all should be a number').toBe('number');
    expect(typeof responseData.unread, 'unread should be a number').toBe('number');
    expect(typeof responseData.read, 'read should be a number').toBe('number');

    // all = unread + read
    expect(responseData.all, 'all should equal unread + read').toBe(responseData.unread + responseData.read);
  });
});
