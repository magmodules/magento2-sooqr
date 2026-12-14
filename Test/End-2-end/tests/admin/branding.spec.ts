/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

import { test, expect, Page } from '@playwright/test';
import SooqrApi from 'Services/SooqrApi';
import { adminConfigUrl } from 'Helpers/AdminUrl';
import { gotoSettled } from 'Helpers/gotoSettled';
import { TYPES } from 'Fixtures/test-data';

const api = new SooqrApi();
const DEBUG_LOG = 'sooqr-debug.log';

async function openGroup(page: Page, group: string): Promise<void> {
  await page.evaluate((id) => {
    const fieldset = document.getElementById(id);
    if (fieldset) {
      fieldset.classList.add('active');
      fieldset.style.display = 'block';
    }
  }, group);
}

/**
 * The tools every configuration page of the module carries: the self-test in the header, the
 * version check, and the viewers for the debug and the error log.
 */
test.describe('Self-test, version check and logs', () => {
  test.afterAll(() => {
    api.setDefaultFeedConfig();
  });

  for (const section of ['sooqr_general', 'sooqr_data', 'sooqr_search']) {
    test(`the header with the self-test is on ${section}`, async ({ page }) => {
      await gotoSettled(page, adminConfigUrl(section));

      await expect(page.locator('.sooqr-header')).toBeVisible();
      await expect(page.locator('#mm-ui-button_test')).toBeVisible();
    });
  }

  test('the self-test reports on PHP, Magento, the module and cron', async ({ page }) => {
    const errors: string[] = [];
    page.on('pageerror', (error) => errors.push(error.message));
    api.setDefaultFeedConfig();

    await gotoSettled(page, adminConfigUrl('sooqr_general'));
    await page.locator('#mm-ui-button_test').click();

    const result = page.locator('#mm-ui-result_test');
    await expect(result).toContainText('Check if current PHP version is supported', { timeout: 30000 });
    await expect(result).toContainText('Check if current Magento version is supported');
    await expect(result).toContainText('Check if the extension is enabled in the configuration');
    await expect(result).toContainText('Check if cron is enabled and running');
    // Cron is off in the test containers, so that one check is allowed to fail; the other three are not.
    await expect(result.locator('li', { hasText: 'PHP version' })).toContainText('Passed');
    await expect(result.locator('li', { hasText: 'Magento version' })).toContainText('Passed');
    await expect(result.locator('li', { hasText: 'extension is enabled' })).toContainText('Passed');
    expect(errors, 'JS errors on the page').toEqual([]);
  });

  test('the self-test says so when the module is switched off', async ({ page }) => {
    api.setDefaultFeedConfig({ 'sooqr_general/general/enable': '0' });

    await gotoSettled(page, adminConfigUrl('sooqr_general'));
    await page.locator('#mm-ui-button_test').click();

    await expect(
      page.locator('#mm-ui-result_test li', { hasText: 'extension is enabled' }),
    ).toContainText('Failed', { timeout: 30000 });
  });

  test('the version check shows the installed version and answers', async ({ page }) => {
    api.setDefaultFeedConfig();
    await gotoSettled(page, adminConfigUrl('sooqr_general'));

    await expect(page.locator('#row_sooqr_general_general_version')).toContainText(/v\d+\.\d+\.\d+/);
    await page.locator('#mm-ui-button_version').click();

    await expect(page.locator('#mm-ui-result_version')).toContainText(
      /latest version|new version available/,
      { timeout: 30000 },
    );
  });

  test('with Debug Mode on a run writes to the debug log, and the viewer shows it', async ({ page }) => {
    // "Only Configurable Product" leaves the variants out, and the run says which and why.
    api.setDefaultFeedConfig({ 'sooqr_general/debug/enable': '1', [`${TYPES}/configurable`]: 'parent' });
    const before = api.countLogLines(DEBUG_LOG);

    expect(api.generateFeed(1).exitCode).toBe(0);

    const added = api.readLogLinesSince(DEBUG_LOG, before);
    expect(added.some((line) => line.includes('children left out')), added.slice(0, 3).join('\n')).toBe(true);

    await gotoSettled(page, adminConfigUrl('sooqr_general'));
    await openGroup(page, 'sooqr_general_debug');
    await page.locator('#mm-ui-button_debug').click();

    await expect(page.locator('#mm-ui-result_debug')).toContainText('children left out', { timeout: 30000 });
  });

  test('with Debug Mode off the same run writes nothing to the debug log', () => {
    api.setDefaultFeedConfig({ 'sooqr_general/debug/enable': '0', [`${TYPES}/configurable`]: 'parent' });
    const before = api.countLogLines(DEBUG_LOG);

    expect(api.generateFeed(1).exitCode).toBe(0);

    expect(api.readLogLinesSince(DEBUG_LOG, before)).toEqual([]);
  });

  test('the error log viewer opens and shows the log or that it is empty', async ({ page }) => {
    await gotoSettled(page, adminConfigUrl('sooqr_general'));
    await openGroup(page, 'sooqr_general_debug');
    await page.locator('#mm-ui-button_error').click();

    await expect(page.locator('#mm-ui-result_error')).not.toBeEmpty({ timeout: 30000 });
  });
});
