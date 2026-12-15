import { defineConfig, devices } from '@playwright/test';
import dotenv from 'dotenv';

// Load .env if it exists
dotenv.config();

/**
 * Playwright configuration for belvebcorp E2E tests
 * See https://playwright.dev/docs/test-configuration
 */
export default defineConfig({
  testDir: './tests',
  fullyParallel: false,
  forbidOnly: !!process.env.CI,
  retries: process.env.CI ? 2 : 0,
  workers: process.env.CI ? 1 : undefined,
  /** Access runs many roles in parallel; allow most checks to finish before abort. */
  maxFailures: process.env.CI ? 40 : undefined,
  reporter: [
    ['html', { outputFolder: 'playwright-report' }],
    ['list'],
    ['json', { outputFile: 'test-results/results.json' }],
  ],
  use: {
    baseURL: process.env.SITE_URL || 'http://177.177.212.67',
    navigationTimeout: 60_000,
    trace: 'on-first-retry',
    screenshot: 'only-on-failure',
    video: 'retain-on-failure',
  },

  projects: [
    {
      name: 'setup',
      testMatch: /(auth|role-user)\.setup\.ts/,
    },
    {
      name: 'access-setup',
      testMatch: /access\/access\.setup\.ts/,
      timeout: 30_000,
    },
    {
      name: 'deterministic',
      testMatch: /deterministic\/.*\.spec\.ts/,
      timeout: 60_000,
      use: {
        ...devices['Desktop Chrome'],
        viewport: { width: 1600, height: 900 },
        storageState: 'playwright/.auth/user.json',
      },
      dependencies: ['setup'],
    },
    {
      name: 'access',
      testMatch: /access\/access\.spec\.ts/,
      timeout: 120_000,
      retries: process.env.CI ? 1 : 0,
      use: {
        ...devices['Desktop Chrome'],
        viewport: { width: 1600, height: 900 },
        navigationTimeout: 90_000,
      },
    },
    {
      name: 'profile-mob-phones',
      testMatch: /profile-mob-phones\.spec\.ts/,
      timeout: 300_000,
      fullyParallel: false,
      workers: 1,
      use: {
        ...devices['Desktop Chrome'],
        viewport: { width: 1600, height: 900 },
        navigationTimeout: 90_000,
        storageState: 'playwright/.auth/user.json',
      },
      dependencies: ['setup'],
    },
    {
      name: 'consent-mechanics',
      testMatch: /consent-mechanics\.spec\.ts/,
      timeout: 300_000,
      fullyParallel: false,
      workers: 1,
      use: {
        ...devices['Desktop Chrome'],
        viewport: { width: 1600, height: 900 },
        navigationTimeout: 90_000,
      },
    },
  ],

  outputDir: 'test-results/',
});
