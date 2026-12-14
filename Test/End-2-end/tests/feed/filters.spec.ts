/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
import { test, expect } from '@playwright/test';
import SooqrApi from 'Services/SooqrApi';
import { bySku } from 'Helpers/FeedItems';
import { FILTER, SKU, TYPES } from 'Fixtures/test-data';

const api = new SooqrApi();

/**
 * The filters decide which products reach the feed at all. Each is asserted on what it lets
 * through and on what it keeps out.
 */
test.describe('Filters', () => {
  test('the visibility filter writes only the chosen visibilities', () => {
    const feed = api.runFeedCycle({
      [`${TYPES}/configurable`]: 'both',
      [`${FILTER}/visibility_enable`]: '1',
      [`${FILTER}/visibility`]: '4',
    });

    const others = feed.products.filter((item) => item['sqr:visibility'] !== 'Catalog, Search');
    expect(others.map((item) => item['sqr:sku']).slice(0, 5)).toEqual([]);
    expect(bySku(feed.products)[SKU.SIMPLE]).toBeDefined();
    expect(bySku(feed.products)[SKU.VARIANT], 'not visible individually').toBeUndefined();
  });

  test('without the visibility filter the variants are in', () => {
    const feed = api.runFeedCycle({ [`${TYPES}/configurable`]: 'both' });

    expect(bySku(feed.products)[SKU.VARIANT]).toBeDefined();
  });

  test('excluding out of stock leaves a product that cannot be bought out, and takes it back in when it can', () => {
    api.runMagentoPhp(`
      $registry = $om->get(\\Magento\\CatalogInventory\\Api\\StockRegistryInterface::class);
      $item = $registry->getStockItemBySku('${SKU.SIMPLE}');
      $item->setIsInStock(false)->setQty(0);
      $registry->updateStockItemBySku('${SKU.SIMPLE}', $item);
    `);

    try {
      const all = bySku(api.runFeedCycle().products);
      expect(all[SKU.SIMPLE]['sqr:availability'], 'without the filter it is written as out of stock').toBe('out of stock');

      const filtered = api.runFeedCycle({ [`${FILTER}/stock`]: '1' });
      expect(bySku(filtered.products)[SKU.SIMPLE]).toBeUndefined();
      expect(filtered.products.filter((item) => item['sqr:availability'] !== 'in stock')).toHaveLength(0);
    } finally {
      api.runMagentoPhp(`
        $registry = $om->get(\\Magento\\CatalogInventory\\Api\\StockRegistryInterface::class);
        $item = $registry->getStockItemBySku('${SKU.SIMPLE}');
        $item->setIsInStock(true)->setQty(100);
        $registry->updateStockItemBySku('${SKU.SIMPLE}', $item);
      `);
    }

    expect(bySku(api.runFeedCycle({ [`${FILTER}/stock`]: '1' }).products)[SKU.SIMPLE]).toBeDefined();
  });

  test('the category filter includes or excludes the products of the chosen category', () => {
    const categoryId = api.runMagentoPhp(`
      $collection = $om->create(\\Magento\\Catalog\\Model\\ResourceModel\\Category\\CollectionFactory::class)->create();
      echo "ID=" . $collection->addAttributeToFilter('name', 'Bags')->getFirstItem()->getId();
    `).match(/ID=(\d+)/)?.[1];
    expect(categoryId, 'the sample data has a Bags category').toBeTruthy();

    const included = api.runFeedCycle({
      [`${FILTER}/category_enable`]: '1',
      [`${FILTER}/category_type`]: 'in',
      [`${FILTER}/category`]: String(categoryId),
    });
    expect(included.products.length).toBeGreaterThan(0);
    expect(included.products.length).toBeLessThan(50);
    expect(bySku(included.products)[SKU.SIMPLE], 'the duffle bag is a bag').toBeDefined();

    const excluded = api.runFeedCycle({
      [`${FILTER}/category_enable`]: '1',
      [`${FILTER}/category_type`]: 'nin',
      [`${FILTER}/category`]: String(categoryId),
    });
    expect(bySku(excluded.products)[SKU.SIMPLE]).toBeUndefined();
    expect(excluded.products.length).toBeGreaterThan(1000);
  });
});
