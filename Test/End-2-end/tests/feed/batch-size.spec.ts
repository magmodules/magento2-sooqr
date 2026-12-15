/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
import { test, expect } from '@playwright/test';
import SooqrApi, { FeedItem } from 'Services/SooqrApi';
import { duplicates, idsOf } from 'Helpers/FeedItems';
import { TYPES } from 'Fixtures/test-data';

const api = new SooqrApi();

/**
 * The feed is collected in batches, and a variant takes its parent, its link and its parent's
 * options from a product that may sit in another batch. The sample catalog fits in one batch of
 * the default size, so anything that depends on who shares a batch stays invisible there: with a
 * batch size of 10 a configurable once came out with some of its options or none, and a variant
 * without its parent.
 */
test.describe('Batch size', () => {
  const EVERYTHING_RELATED = {
    [`${TYPES}/configurable`]: 'both',
    [`${TYPES}/configurable_link`]: '2',
    [`${TYPES}/configurable_super_attributes`]: '1',
    [`${TYPES}/bundle_use`]: 'both',
    [`${TYPES}/grouped_use`]: 'both',
  };
  const keyed = (items: FeedItem[]) => Object.fromEntries(items.map((item) => [String(item['sqr:id']), item]));

  test('a batch size of 10 writes the same feed as one big batch', () => {
    test.setTimeout(600000);

    const small = api.runFeedCycle({ ...EVERYTHING_RELATED, 'sooqr_data/general/batch_size': '10' });
    const big = api.runFeedCycle({ ...EVERYTHING_RELATED, 'sooqr_data/general/batch_size': '20000' });

    expect(duplicates(idsOf(small.products)), 'ids written more than once with batch size 10').toEqual([]);
    expect(idsOf(small.products).sort()).toEqual(idsOf(big.products).sort());

    const smallById = keyed(small.products);
    const different = big.products
      .filter((item) => JSON.stringify(item) !== JSON.stringify(smallById[String(item['sqr:id'])]))
      .map((item) => String(item['sqr:id']));
    expect(different.slice(0, 10), 'products written differently with batch size 10').toEqual([]);
  });
});
