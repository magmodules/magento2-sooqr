/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
import { test, expect } from '@playwright/test';
import SooqrApi from 'Services/SooqrApi';
import { bySku, ofType } from 'Helpers/FeedItems';
import { SKU, TYPES } from 'Fixtures/test-data';

const api = new SooqrApi();

/**
 * What the product type settings do to the feed: which of parent and variants are written, what a
 * variant takes from its parent, and how the two are tied together for Sooqr.
 */
test.describe('Product types', () => {
  test('"Only Linked Simple Products" writes the variants and leaves the configurable out', () => {
    const feed = api.runFeedCycle({ [`${TYPES}/configurable`]: 'simple' });
    const items = bySku(feed.products);

    expect(ofType(feed.products, 'configurable')).toHaveLength(0);
    expect(items[SKU.VARIANT]).toBeDefined();
    expect(items[SKU.VARIANT]['sqr:assoc_id']).toBe(api.productIds([SKU.CONFIGURABLE])[SKU.CONFIGURABLE]);
  });

  test('"Only Configurable Product" writes the configurable and leaves its variants out', () => {
    const feed = api.runFeedCycle({ [`${TYPES}/configurable`]: 'parent' });
    const items = bySku(feed.products);

    expect(items[SKU.CONFIGURABLE]).toBeDefined();
    expect(items[SKU.CONFIGURABLE]['sqr:is_parent']).toBe('true');
    expect(items[SKU.VARIANT]).toBeUndefined();
    expect(items[SKU.SIMPLE], 'a product without a parent is not affected').toBeDefined();
  });

  test('"Configurable and Linked Simple Products" writes both, the variant under its parent', () => {
    const feed = api.runFeedCycle({ [`${TYPES}/configurable`]: 'both' });
    const items = bySku(feed.products);
    const parentId = api.productIds([SKU.CONFIGURABLE])[SKU.CONFIGURABLE];

    expect(items[SKU.CONFIGURABLE]['sqr:id']).toBe(parentId);
    expect(items[SKU.CONFIGURABLE]['sqr:assoc_id'], 'a parent is its own group').toBe(parentId);
    expect(items[SKU.VARIANT]['sqr:assoc_id']).toBe(parentId);
  });

  test('"No" leaves the configurable out and keeps its variants as products of their own', () => {
    const feed = api.runFeedCycle({ [`${TYPES}/configurable`]: '' });
    const items = bySku(feed.products);

    expect(ofType(feed.products, 'configurable')).toHaveLength(0);
    expect(items[SKU.VARIANT]).toBeDefined();
  });

  test('a variant links to its parent, with the hash that selects it only for "with Auto-Link"', () => {
    const link = (mode: string) =>
      bySku(api.runFeedCycle({ [`${TYPES}/configurable`]: 'both', [`${TYPES}/configurable_link`]: mode }).products);

    const own = link('0');
    const plain = link('1');
    const autoLink = link('2');
    const parentLink = String(plain[SKU.CONFIGURABLE]['sqr:link']);

    expect(own[SKU.VARIANT]['sqr:link'], 'No: not the parent page with a hash').not.toContain('#');
    expect(plain[SKU.VARIANT]['sqr:link'], 'Yes: the parent page').toBe(parentLink);
    expect(String(autoLink[SKU.VARIANT]['sqr:link'])).toMatch(new RegExp(`^${parentLink.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')}#\\d+=\\d+(&\\d+=\\d+)*$`));
  });

  test('a variant takes the attributes of its parent that are set to be used from it', () => {
    const feed = api.runFeedCycle({
      [`${TYPES}/configurable`]: 'both',
      [`${TYPES}/configurable_use_parent_attributes`]: 'name',
    });
    const items = bySku(feed.products);

    expect(items[SKU.VARIANT]['sqr:title']).toBe(items[SKU.CONFIGURABLE]['sqr:title']);
  });

  test('the options of a configurable are written only when asked for', () => {
    const without = bySku(api.runFeedCycle({ [`${TYPES}/configurable`]: 'both' }).products);
    expect(Object.keys(without[SKU.CONFIGURABLE]).filter((key) => key.includes('config_options'))).toEqual([]);

    const withOptions = bySku(
      api.runFeedCycle({ [`${TYPES}/configurable`]: 'both', [`${TYPES}/configurable_super_attributes`]: '1' }).products,
    );
    expect(String(withOptions[SKU.CONFIGURABLE]['sqr:config_options_size']).split(',')).toEqual(['XS', 'S', 'M', 'L', 'XL']);
    expect(String(withOptions[SKU.CONFIGURABLE]['sqr:config_options_color']).split(',').sort()).toEqual(['Black', 'Gray', 'Orange']);
  });

  test('bundle and grouped products are written with their simples by default', () => {
    const items = bySku(api.runFeedCycle().products);

    expect(items[SKU.BUNDLE]['sqr:is_bundle']).toBe('true');
    expect(items[SKU.GROUPED]).toBeDefined();
    expect(items[SKU.BUNDLE_CHILD]).toBeDefined();
  });

  test('"Only Bundle Product" keeps a simple that is also sold in a set that keeps its simples', () => {
    const items = bySku(api.runFeedCycle({ [`${TYPES}/bundle_use`]: 'parent', [`${TYPES}/grouped_use`]: 'both' }).products);

    expect(items[SKU.BUNDLE]).toBeDefined();
    expect(items[SKU.BUNDLE_CHILD], 'the grouped product still publishes it').toBeDefined();
  });

  test('"Only Linked Simple Products" leaves the bundle and the grouped product out', () => {
    const feed = api.runFeedCycle({ [`${TYPES}/bundle_use`]: 'simple', [`${TYPES}/grouped_use`]: 'simple' });
    const items = bySku(feed.products);

    expect(ofType(feed.products, 'bundle')).toHaveLength(0);
    expect(ofType(feed.products, 'grouped')).toHaveLength(0);
    expect(items[SKU.BUNDLE_CHILD]).toBeDefined();
  });
});
