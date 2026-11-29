/**
 * Legacy global storage refresh for access tests.
 * access.spec.ts re-authenticates each role in describe.beforeAll; this project is optional.
 */
import { test as setup } from '@playwright/test';

setup('access role storage (deprecated shim)', () => {
  setup.skip(true, 'Role login runs in access.spec.ts beforeAll per role');
});