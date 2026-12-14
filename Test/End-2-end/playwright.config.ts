/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

import { defineConfig, devices } from '@playwright/test';

const admin = { ...devices['Desktop Chrome'], storageState: '.auth/backend.json' };

/**
 * Projects:
 *   setup    - admin login, writes .auth/backend.json
 *   feed     - the feed through the console command, read back from the file (no browser)
 *   admin    - the feeds table with its progress bar, the feed grid, the cron setting
 *   frontend - the search snippet and the add-to-cart, wishlist and compare links
 *   baseline - every configuration field saved through the admin with every option on and off,
 *              every admin route answering a bare request, every grid filtered and sorted
 *   final    - runs last: the module and Magento logs gained nothing about the module
 *
 * The baseline turns every setting on and off, so it runs after the specs that assert on a known
 * configuration.
 *
 * No retries and one worker: every spec resets what it changes, so a test that only passes the
 * second time is a defect in the module or in the spec, not noise.
 */
export default defineConfig({
  globalSetup: require.resolve('./global-setup.ts'),

  testDir: './tests',
  fullyParallel: false,
  forbidOnly: !!process.env.CI,
  retries: 0,
  workers: 1,
  maxFailures: undefined,
  // The json reporter feeds the summary the CI workflow publishes next to the report.
  reporter: [['list'], ['html', { open: 'never' }], ['json', { outputFile: 'test-results.json' }]],
  use: {
    baseURL: process.env.BASE_URL || 'https://magento.test/',
    trace: 'retain-on-failure',
    screenshot: 'only-on-failure',
    ignoreHTTPSErrors: true,
  },

  timeout: 120000,

  projects: [
    { name: 'setup', testMatch: /.*\.setup\.ts/ },

    { name: 'feed', testMatch: /\/feed\/.*\.spec\.ts/ },

    { name: 'admin', use: admin, dependencies: ['setup'], testMatch: /\/admin\/.*\.spec\.ts/ },

    { name: 'frontend', use: { ...devices['Desktop Chrome'] }, testMatch: /\/frontend\/.*\.spec\.ts/ },

    {
      name: 'baseline',
      use: admin,
      dependencies: ['setup', 'feed', 'admin', 'frontend'],
      testMatch: /\/baseline\/.*\.spec\.ts/,
    },

    { name: 'final', use: admin, dependencies: ['baseline'], testMatch: /\/final\/.*\.spec\.ts/ },
  ],
});
