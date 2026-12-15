/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
import { test, expect, Page } from '@playwright/test';
import SooqrApi from 'Services/SooqrApi';
import { adminUrl } from 'Helpers/AdminUrl';
import { gotoSettled } from 'Helpers/gotoSettled';
import { runMassAction } from 'Helpers/MassAction';

const api = new SooqrApi();
const GRID = '/admin/sooqr/feed/index/';

const rows = (page: Page) => page.locator('[data-role="grid"] tbody tr.data-row');

async function openGrid(page: Page): Promise<void> {
  await gotoSettled(page, adminUrl(GRID));
  await expect(rows(page).first()).toBeVisible({ timeout: 60000 });
}

/**
 * The feed grid lists every run. Its mass delete has to remove what the merchant selected and
 * nothing else: with "Select All" and a row excluded it once removed every feed.
 */
test.describe('Feed grid', () => {
  test.beforeEach(() => {
    api.setDefaultFeedConfig();
    api.clearFeeds();
    for (let run = 0; run < 3; run++) {
      expect(api.generateFeed(1).exitCode).toBe(0);
    }
  });

  test('lists a row per run with a download for its file', async ({ page }) => {
    await openGrid(page);

    await expect(rows(page)).toHaveCount(3);

    const [download] = await Promise.all([
      page.waitForEvent('download'),
      rows(page).first().locator('a', { hasText: 'Download' }).click(),
    ]);
    expect(download.suggestedFilename()).toMatch(/^sooqr-1-\d+\.xml$/);
  });

  test('"Generate Feeds" adds a run for every enabled store view and reports it', async ({ page }) => {
    test.setTimeout(300000);
    await openGrid(page);

    const url = page.url();
    await page.locator('button.generate').first().click();

    // The runs happen in the background while the page says which store view it is on; the page
    // reloads when the last one is done and brings the result messages with it.
    await expect(page.locator('[data-role="mm-feed-grid-progress"]')).toContainText(/Store view 1 of \d+/);
    await expect(page.locator('.message-success').first()).toContainText('Feed generated in', { timeout: 240000 });
    expect(page.url(), 'still on the grid').toBe(url);
    await expect(page.locator('.message-success')).toHaveCount(api.storeIds().length);
    // One new run per enabled store view, on top of the three of beforeEach.
    expect(api.feedRows()).toHaveLength(3 + api.storeIds().length);
  });

  test('mass delete removes the selected row and leaves the others', async ({ page }) => {
    const before = api.feedRows().map((row) => row.entity_id);
    await openGrid(page);

    await rows(page).first().locator('input[type="checkbox"]').check();
    await runMassAction(page, 'Delete');

    await expect(page.locator('.message-success').first()).toContainText('deleted 1 feed');
    const after = api.feedRows().map((row) => row.entity_id);
    expect(after).toHaveLength(2);
    expect(before).toEqual(expect.arrayContaining(after as string[]));
  });

  test('"Select All" with one row excluded removes all but that row, file included', async ({ page }) => {
    const before = api.feedRows();
    await openGrid(page);

    await page.locator('th.data-grid-multicheck-cell button.action-multicheck-toggle').first().click();
    await page.locator('th.data-grid-multicheck-cell ul.action-menu span.action-menu-item', { hasText: /^Select All$/ }).first().click();
    await rows(page).first().locator('input[type="checkbox"]').uncheck();
    await runMassAction(page, 'Delete');

    await expect(page.locator('.message-success').first()).toContainText('deleted 2 feed');
    const after = api.feedRows();
    expect(after, 'the excluded row is still there').toHaveLength(1);

    const removed = before.filter((row) => row.entity_id !== after[0].entity_id);
    for (const row of removed) {
      expect(api.feedFileExists(`data/${row.filename}.xml`), `${row.filename}.xml went with its row`).toBe(false);
    }
    expect(api.feedFileExists(`data/${after[0].filename}.xml`)).toBe(true);
  });
});
