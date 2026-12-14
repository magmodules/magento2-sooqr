/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
import { FeedItem } from 'Services/SooqrApi';

/** The items keyed by their SKU. */
export function bySku(items: FeedItem[]): Record<string, FeedItem> {
  return Object.fromEntries(items.map((item) => [String(item['sqr:sku']), item]));
}

/** The ids of the items, as strings. */
export function idsOf(items: FeedItem[]): string[] {
  return items.map((item) => String(item['sqr:id']));
}

/** The values that occur more than once. */
export function duplicates(values: string[]): string[] {
  return values.filter((value, index) => values.indexOf(value) !== index);
}

/** The items of one product type (simple, configurable, bundle, grouped). */
export function ofType(items: FeedItem[], type: string): FeedItem[] {
  return items.filter((item) => item['sqr:product_object_type'] === type);
}

/** The names on one category level of an item, e.g. level 1 for category1. */
export function categoryLevel(item: FeedItem, level: number): string[] {
  return (item[`category${level}`]?.node ?? []).map((name: unknown) => String(name));
}
