/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
/**
 * Products of the Magento sample data the specs follow through the feed.
 */
export const SKU = {
  /** A simple product that is visible on its own and sits in no configurable. */
  SIMPLE: '24-MB01',
  /** A configurable hoodie with fifteen variants, visible on its own. */
  CONFIGURABLE: 'MH01',
  /** One of its variants: not visible individually. */
  VARIANT: 'MH01-XS-Black',
  /** The Sprite Yoga Companion Kit, a bundle. */
  BUNDLE: '24-WG080',
  /** A simple product that is only sold as part of that bundle and a grouped set. */
  BUNDLE_CHILD: '24-WG085',
  /** The Set of Sprite Yoga Straps, a grouped product. */
  GROUPED: '24-WG085_Group',
  /** A product whose name carries an HTML entity in the sample data. */
  ENTITY_IN_NAME: '24-UG02',
};

/** Fields every product item of the feed carries, whatever the configuration. */
export const REQUIRED_FIELDS = [
  'sqr:content_type',
  'sqr:id',
  'sqr:title',
  'sqr:sku',
  'sqr:brand',
  'sqr:link',
  'sqr:description',
  'sqr:image_link',
  'sqr:normal_price',
  'sqr:normal_price_ex',
  'sqr:price',
  'sqr:price_ex',
  'sqr:currency',
  'sqr:product_object_type',
  'sqr:status',
  'sqr:visibility',
  'sqr:availability',
  'sqr:assoc_id',
  'sqr:is_bundle',
  'sqr:is_parent',
  'sqr:salable_qty',
  'sqr:qty',
  'sqr:is_in_stock',
  'sqr:rating',
];

export const TYPES = 'sooqr_data/product_types';
export const FILTER = 'sooqr_data/product_filter';

/** The second store view of the default website; global-setup creates it. */
export const SECOND_STORE = { code: 'sooqr_second', name: 'Sooqr Second Store View' };
