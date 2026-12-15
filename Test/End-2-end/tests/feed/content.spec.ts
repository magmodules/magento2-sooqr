/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
import { test, expect } from '@playwright/test';
import SooqrApi from 'Services/SooqrApi';
import { bySku, categoryLevel, duplicates } from 'Helpers/FeedItems';
import { SKU, TYPES } from 'Fixtures/test-data';

const api = new SooqrApi();

/**
 * What is written into the fields of a product: its link, its texts, its categories, and the
 * fields a merchant adds.
 */
test.describe('Feed content', () => {
  test('a product link is the storefront address of that product, store code included', async ({ request }) => {
    const feed = api.runFeedCycle();
    const link = String(bySku(feed.products)[SKU.SIMPLE]['sqr:link']);

    // global-setup turns "Add Store Code to Urls" on, so the link has to carry the code.
    expect(link).toMatch(/\/default\/[a-z0-9-]+\.html$/);

    const response = await request.get(link, { maxRedirects: 0 });
    expect(response.status(), `${link} answers without a redirect`).toBe(200);
  });

  test('names and descriptions are plain text: no tags and no entities', () => {
    const feed = api.runFeedCycle();

    const entities = feed.products
      .filter((item) => /&[a-zA-Z]{2,8};|&#\d+;/.test(`${item['sqr:title']} ${item['sqr:description']}`))
      .map((item) => String(item['sqr:sku']));
    expect(entities.slice(0, 5), 'products with an entity left in the text').toEqual([]);

    const tags = feed.products
      .filter((item) => /<\/?[a-z][^>]*>/i.test(String(item['sqr:description'] ?? '')))
      .map((item) => String(item['sqr:sku']));
    expect(tags.slice(0, 5), 'products with a tag left in the description').toEqual([]);

    expect(String(bySku(feed.products)[SKU.ENTITY_IN_NAME]['sqr:title'])).toContain('™');
  });

  test('every category level names each category once', () => {
    const feed = api.runFeedCycle();
    const item = bySku(feed.products)[SKU.SIMPLE];

    expect(categoryLevel(item, 1)).toContain('Gear');
    expect(categoryLevel(item, 2)).toContain('Bags');

    const repeated = feed.products
      .filter((product) => [1, 2, 3, 4].some((level) => duplicates(categoryLevel(product, level)).length > 0))
      .map((product) => String(product['sqr:sku']));
    expect(repeated.slice(0, 5), 'products with a category named twice on one level').toEqual([]);
  });

  test('an extra field is written for every product, with the label of its option', () => {
    const feed = api.runFeedCycle({
      [`${TYPES}/configurable`]: 'both',
      'sooqr_data/product_data/extra_fields': JSON.stringify({ row1: { attribute: 'color' }, row2: { attribute: 'size' } }),
    });
    const items = bySku(feed.products);

    expect(feed.products.filter((item) => !('sqr:color' in item) || !('sqr:size' in item))).toHaveLength(0);
    expect(items[SKU.VARIANT]['sqr:color']).toBe('Black');
    expect(items[SKU.VARIANT]['sqr:size']).toBe('XS');
  });

  test('without extra fields configured none are written', () => {
    const feed = api.runFeedCycle();

    expect(feed.products.filter((item) => 'sqr:color' in item)).toHaveLength(0);
  });

  test('CMS pages are added after the products when they are switched on', () => {
    const without = api.runFeedCycle();
    expect(without.items.filter((item) => item['sqr:content_type'] === 'cms')).toHaveLength(0);

    const feed = api.runFeedCycle({ 'sooqr_data/cms/enable_type': '1' });
    const pages = feed.items.filter((item) => item['sqr:content_type'] === 'cms');

    expect(pages.length).toBeGreaterThan(0);
    expect(pages.map((page) => String(page['sqr:id']))).toContain('home');
    expect(feed.items.indexOf(pages[0]), 'after the last product').toBe(feed.products.length);
    for (const page of pages) {
      expect(String(page['sqr:link'])).toMatch(/^https?:\/\//);
    }
  });

  test('the salable quantity is the quantity minus what open orders have reserved', () => {
    const feed = api.runFeedCycle();
    const item = bySku(feed.products)[SKU.SIMPLE];

    const expected = api.runMagentoPhp(`
      $stockId = $om->get(\\Magento\\InventorySalesApi\\Api\\StockResolverInterface::class)
        ->execute('website', $om->get(\\Magento\\Store\\Model\\StoreManagerInterface::class)->getStore(1)->getWebsite()->getCode())->getStockId();
      echo "QTY=" . $om->get(\\Magento\\InventorySalesApi\\Api\\GetProductSalableQtyInterface::class)->execute('${SKU.SIMPLE}', $stockId);
    `).match(/QTY=(-?[\d.]+)/)?.[1];

    expect(expected, 'Magento reports a salable quantity').toBeTruthy();
    expect(Number(item['sqr:salable_qty'])).toBe(Number(expected));
  });
});
