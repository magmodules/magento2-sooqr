/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
import { test, expect, Page } from '@playwright/test';
import SooqrApi from 'Services/SooqrApi';
import { adminConfigUrl } from 'Helpers/AdminUrl';
import { gotoSettled } from 'Helpers/gotoSettled';

const api = new SooqrApi();

const row = (page: Page) => page.locator('#sooqr_data_general_feeds_table [data-role="mm-feed-row"]').first();

/**
 * Generating a feed from the configuration page happens in the background while the row shows how
 * far the run is: the page stays, the bar fills, and the result is reported in the row.
 */
test.describe('Feed generation from the configuration page', () => {
  test.beforeEach(() => {
    // A small batch, so the run takes long enough for the page to show it under way.
    api.setDefaultFeedConfig({ 'sooqr_data/general/batch_size': '5' });
    api.clearFeeds();
  });

  test('generating keeps the page, shows the count climbing and reports the result in the row', async ({ page }) => {
    test.setTimeout(300000);
    const errors: string[] = [];
    page.on('pageerror', (error) => errors.push(error.message));

    await gotoSettled(page, adminConfigUrl('sooqr_data'));
    const url = page.url();
    const label = row(page).locator('[data-role="mm-feed-progress-label"]');

    const seen: string[] = [];
    await row(page).locator('[data-role="mm-feed-generate"]').click();
    await expect(row(page), 'the row is blocked while it runs').toHaveClass(/running/);

    await expect(async () => {
      seen.push((await label.textContent()) ?? '');
      await expect(row(page).locator('[data-role="mm-feed-progress"]')).toHaveClass(/done/);
    }).toPass({ timeout: 240000, intervals: [300] });

    expect(seen.some((text) => /^[1-9]\d* of \d+ product\(s\) written$/.test(text)), `a count was shown while running: ${[...new Set(seen)].join(' | ')}`).toBe(true);
    await expect(label).toContainText('Feed generated in');
    await expect(row(page)).not.toHaveClass(/running/);
    expect(page.url(), 'the page did not navigate').toBe(url);
    expect(errors, 'JS errors while generating').toEqual([]);

    const rows = api.feedRows();
    expect(rows, 'one run, one row in the feed grid').toHaveLength(1);
    expect(rows[0].executed_by, 'recorded as a manual run').toBe('1');
  });

  test('the progress endpoint reports the finished run of the store view it ran for', async ({ page }) => {
    test.setTimeout(300000);
    await gotoSettled(page, adminConfigUrl('sooqr_data'));
    await row(page).locator('[data-role="mm-feed-generate"]').click();
    await expect(row(page).locator('[data-role="mm-feed-progress"]')).toHaveClass(/done/, { timeout: 240000 });

    const progressUrl = await row(page).getAttribute('data-progress-url');
    const state = await page.evaluate(async (endpoint) => {
      const formKey = (window as unknown as { FORM_KEY: string }).FORM_KEY;
      const response = await fetch(endpoint, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `form_key=${encodeURIComponent(formKey)}`,
      });
      return response.json();
    }, progressUrl as string);

    expect(state.success).toBe(true);
    expect(state.running).toBe(false);
    expect(state.done).toBe(true);
    // A failed run is done as well, with nothing written; its reason is in error.
    expect(state.error ?? null, 'the run failed').toBeNull();
    expect(state.written, JSON.stringify(state)).toBeGreaterThan(1000);
    expect(state.total).toBeGreaterThanOrEqual(state.written);
  });

  test('a store view the feed is not enabled for offers no Generate action', async ({ page }) => {
    api.setRawConfig({ 'sooqr_data/general/enable': '0' });

    await gotoSettled(page, adminConfigUrl('sooqr_data'));

    await expect(page.locator('#sooqr_data_general_feeds_table [data-role="mm-feed-row"]').first()).toBeVisible();
    await expect(page.locator('#sooqr_data_general_feeds_table [data-role="mm-feed-generate"]')).toHaveCount(0);
  });
});
