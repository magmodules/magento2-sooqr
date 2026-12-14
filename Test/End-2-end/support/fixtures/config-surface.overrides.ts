/*
 * Copyright Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */

import type { SurfaceOverrides } from 'Helpers/ConfigSurface';

/**
 * Fields the generic "everything on" chooser must not set blind. Every entry carries its reason;
 * this file is reviewed like code, it is not a place to hide a field that fails.
 */
export const CONFIG_SURFACE_OVERRIDES: SurfaceOverrides = {
  'sooqr_general/general/enable': { value: '1', reason: 'the module stays enabled for the rest of the run' },
  'sooqr_data/general/enable': { value: '1', reason: 'the feed stays enabled for the rest of the run' },
  'sooqr_search/frontend/loader': {
    value: '',
    reason: 'the custom loader hides every setting of the standard one, so the standard loader is the one with everything on; the custom loader is covered by frontend/search.spec.ts',
  },
  'sooqr_search/frontend/advanced_custom_js': {
    value: '{"suggest":{"limit":5}}',
    reason: 'the field accepts JSON only and refuses the filler text, which is what it should do',
  },
  'sooqr_data/product_data/extra_fields': {
    value: null,
    reason: 'a dynamic-rows attribute table the generic filler cannot build; covered by feed/extra-fields.spec.ts',
  },
  'sooqr_data/product_filter/category_enable': {
    value: '0',
    reason: 'a category filter on an arbitrary category empties the feed; covered by feed/filters.spec.ts',
  },
};
