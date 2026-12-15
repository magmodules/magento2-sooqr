/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
import { test, expect } from '@playwright/test';
import SooqrApi from 'Services/SooqrApi';
import { duplicates, idsOf } from 'Helpers/FeedItems';
import { REQUIRED_FIELDS } from 'Fixtures/test-data';

const api = new SooqrApi();

/**
 * The document Sooqr downloads: its header, its items and the fields every item has to carry, on
 * the shipped defaults.
 */
test.describe('Feed structure', () => {
  test('the command writes a well-formed feed with a header and products', () => {
    api.clearFeeds();
    const feed = api.runFeedCycle();

    expect(feed.xml.startsWith('<?xml version="1.0" encoding="UTF-8"?>')).toBe(true);
    expect(feed.xml).toContain('xmlns:sqr="http://base.sooqr.com/ns/1.0"');
    expect(feed.config.system).toBe('Magento 2');
    expect(feed.config.extension).toBe('Magmodules_Sooqr');
    expect(feed.config.extension_version).toMatch(/^v\d+\.\d+\.\d+$/);
    expect(feed.config.base_url).toMatch(/^https?:\/\//);
    expect(feed.products.length).toBeGreaterThan(1000);
  });

  test('every product carries every field, and no id is written twice', () => {
    const feed = api.runFeedCycle();

    const incomplete = feed.products
      .map((item) => ({ id: item['sqr:id'], missing: REQUIRED_FIELDS.filter((field) => !(field in item)) }))
      .filter((entry) => entry.missing.length > 0);
    expect(incomplete.slice(0, 5), 'products with a missing field').toEqual([]);
    expect(duplicates(idsOf(feed.products)), 'ids written more than once').toEqual([]);
  });

  test('the values are written the way Sooqr reads them', () => {
    const feed = api.runFeedCycle();
    const wrong = (field: string, pattern: RegExp) =>
      feed.products.filter((item) => !pattern.test(String(item[field] ?? ''))).map((item) => `${item['sqr:id']}: ${item[field]}`).slice(0, 5);

    expect(wrong('sqr:status', /^Enabled$/), 'status').toEqual([]);
    expect(wrong('sqr:availability', /^(in stock|out of stock)$/), 'availability').toEqual([]);
    expect(wrong('sqr:visibility', /^(Not Visible Individually|Catalog|Search|Catalog, Search)$/), 'visibility').toEqual([]);
    expect(wrong('sqr:price', /^(\d+\.\d{2})?$/), 'price').toEqual([]);
    expect(wrong('sqr:normal_price', /^(\d+\.\d{2})?$/), 'normal price').toEqual([]);
    expect(wrong('sqr:currency', /^[A-Z]{3}$/), 'currency').toEqual([]);
    expect(wrong('sqr:link', /^https?:\/\/\S+$/), 'link').toEqual([]);
    expect(wrong('sqr:is_bundle', /^(true|false)$/), 'is_bundle').toEqual([]);
    expect(wrong('sqr:is_parent', /^(true|false)$/), 'is_parent').toEqual([]);
  });

  test('a run leaves a row in the feed grid and a file of its own next to the published one', () => {
    api.clearFeeds();
    api.runFeedCycle();

    const rows = api.feedRows();
    expect(rows).toHaveLength(1);
    expect(rows[0].store_id).toBe('1');
    expect(rows[0].products).toBe('1');
    expect(rows[0].filename).toMatch(/^sooqr-1-\d+$/);
    expect(api.feedFileExists(`data/${rows[0].filename}.xml`), 'the run keeps its own file').toBe(true);
    expect(api.feedFileExists('sooqr-1.xml'), 'the published file').toBe(true);
  });

  test('the command refuses a store view the feed is not enabled for, with an error code', () => {
    api.setDefaultFeedConfig({ 'sooqr_data/general/enable': '0' });

    const result = api.generateFeed(1);

    expect(result.exitCode).not.toBe(0);
    expect(result.output).toMatch(/is not enabled/);
  });
});
