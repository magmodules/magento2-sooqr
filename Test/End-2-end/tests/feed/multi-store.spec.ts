/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

import { test, expect } from '@playwright/test';
import SooqrApi from 'Services/SooqrApi';
import { bySku } from 'Helpers/FeedItems';
import { SECOND_STORE, SKU } from 'Fixtures/test-data';

const api = new SooqrApi();

/**
 * Every store view has a feed of its own, and one run writes them one after the other from the
 * same process. What belongs to one store view - its address, its settings - must not show up in
 * the feed of the next.
 */
test.describe('Multiple store views', () => {
  let second: number;

  test.beforeAll(() => {
    second = api.storeId(SECOND_STORE.code);
    expect(second, 'global-setup created the second store view').toBeGreaterThan(1);
  });

  test.afterAll(() => {
    api.setDefaultFeedConfig();
  });

  test('the command without a store view writes a feed for every enabled store view', () => {
    api.setDefaultFeedConfig();
    api.clearFeeds();

    const result = api.runCliRaw('sooqr:feed:create');

    expect(result.exitCode, result.output).toBe(0);
    for (const storeId of api.storeIds()) {
      expect(result.output).toContain(`Store ID ${storeId}: Feed generated`);
      expect(api.feedFileExists(`sooqr-${storeId}.xml`)).toBe(true);
    }
    expect(api.feedRows().map((row) => row.store_id).sort()).toEqual(api.storeIds().map(String).sort());
  });

  test('a store view that is switched off is skipped, and refused when asked for by id', () => {
    api.setDefaultFeedConfig();
    api.setStoreConfig(second, 'sooqr_data/general/enable', '0');
    api.clearFeeds();

    const all = api.runCliRaw('sooqr:feed:create');
    expect(all.exitCode, all.output).toBe(0);
    expect(all.output).not.toContain(`Store ID ${second}:`);
    expect(api.feedRows().map((row) => row.store_id)).not.toContain(String(second));

    const one = api.generateFeed(second);
    expect(one.exitCode).not.toBe(0);
    expect(one.output).toMatch(/is not enabled/);
  });

  test('the feed of a store view carries the address of that store view', () => {
    api.setDefaultFeedConfig();
    expect(api.generateFeed(1).exitCode).toBe(0);
    expect(api.generateFeed(second).exitCode).toBe(0);

    const first = api.readFeed(1);
    const other = api.readFeed(second);

    expect(first.config.base_url).toMatch(/\/default\/$/);
    expect(other.config.base_url).toMatch(new RegExp(`/${SECOND_STORE.code}/$`));
    expect(String(bySku(first.products)[SKU.SIMPLE]['sqr:link'])).toContain('/default/');
    expect(String(bySku(other.products)[SKU.SIMPLE]['sqr:link'])).toContain(`/${SECOND_STORE.code}/`);
    expect(other.products.length).toBe(first.products.length);
  });

  test('the extra fields of one store view do not end up in the feed of the next', () => {
    test.setTimeout(300000);
    api.setDefaultFeedConfig();
    api.setStoreConfig(1, 'sooqr_data/product_data/extra_fields', JSON.stringify({ row1: { attribute: 'color' } }));

    // One process for both store views, the way cron runs them.
    expect(api.runCronJob('Magmodules\\Sooqr\\Cron\\Feed', 'execute')).toContain('ok');

    const first = api.readFeed(1);
    const other = api.readFeed(second);
    expect(first.products.filter((item) => !('sqr:color' in item))).toHaveLength(0);
    expect(other.products.filter((item) => 'sqr:color' in item), 'store view 2 has no extra fields configured').toHaveLength(0);
  });
});
