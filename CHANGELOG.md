# Changelog

## [2.6.0]

**Features:**
* Hyvä support is now part of the module: the search snippet and the Ajax add to cart of the search results work on Hyvä without `magmodules/magento2-sooqr-hyva`, which can be removed after the update.
* Feeds can be generated from the feeds table in the configuration and from "Generate Feeds" on the grid; both run in the background and show how many products have been written.
* Added a self-test, a version check with the changelog of newer versions, and viewers for the debug and error log.
* Added "Require Form Key for Search Result Links": the add to cart, wishlist and compare links of the search results act with the form key of the visitor's session, which the search snippet adds. A refused request is written to the error log. A shop that already uses the search gets it set to No on the update.

**Improvements:**
* The feed is written one product at a time, so a large catalog no longer needs the memory for the complete feed.
* Descriptions keep their paragraphs and list items, also from Page Builder's "HTML Code" element, and HTML entities are written as the characters they stand for.
* "No" and "Only Linked Simple Products" now leave the parent out of the feed; a stored "No" becomes "Parent and Linked Simple Products" on the update, so no feed loses products.
* Product links carry the store code when "Add Store Code to Urls" is on, and a category level names each category once.
* The feed jobs run in a cron group of their own, scheduled from the Cron Frequency setting; `sooqr:feed:create` exits with an error code when a feed fails.
* Every controller answers only the request method it is used with, and "Use system value" is available on all fields.
* Removed the unused `GET /V1/sooqr/feed/:code` endpoint and the Environment and Enable Debugging settings; the installation check lists the module version only.
* Completed the English and Dutch translations and added documentation.
* The minimum PHP version is now 8.1.

**Bugfixes:**
* Fixed prices: a price including tax now matches the store to the cent, a configurable takes the price of its cheapest variant, and a product without a price is no longer written as 0.00.
* Fixed stock: the salable quantity subtracts the reservations of open orders (MSI), and decimal quantities are no longer exported as 0.
* Fixed the feed depending on the batch size: options of a configurable, the parent of a variant and its link now come out the same for any batch size.
* Fixed values a store view took from another: extra fields, currency (followed the admin session) and Batch Size per store view.
* Fixed the brand missing from the feed since 2.0.0, and the bundle and grouped defaults not being applied.
* Fixed characters XML does not allow, such as a decoded `&#65535;`, making the whole feed unreadable; emoji are no longer dropped.
* Fixed failed runs leaving their file behind and one failing store view stopping the cron for the others; the cleanup also removes old files no feed record names and no longer runs twelve hours off in the afternoon.
* Fixed the feed grid: "Select All" with exclusions deleting every feed, mass delete without a selection, and downloading a cleaned-up feed ending in an error page.
* Fixed Debug Mode having no effect, the compare link doing nothing for a new guest, and the Spotler logo missing from the content security policy.
* Fixed the Filename setting accepting a path, a configuration value breaking out of the search snippet, and the log viewer running the scripts of an error page.

**Tests:**
* PHPStan level 8, unit tests (architecture, product data, feed writer, progress, controllers, data patches) and an E2E suite for the feed, the admin and the storefront.

**Compatibility:**
* Magento 2.4.4 and higher
* PHP 8.1 and higher

## [2.5.3]

**Improvements:**
* Build Magento 2.4.9 on PHP 8.5 in the CI matrix.

**Bugfixes:**
* Fixed an undefined array key warning when a configurable child has no super attribute values for its parent, and resolved the parent type per product instead of reusing the value from the previous loop.
* Fixed products that are disabled or hidden on store-view level still ending up in the feed while they are enabled globally.
* Fixed image URLs using the base URL of the first store when the cron generates feeds for multiple stores in one run.
* Fixed product URLs resolving through the default link type instead of the store's web base URL.
* Fixed an empty special price being reported as 0 instead of null.
* Removed the trailing ampersand from configurable product URL keys.

**Compatibility:**
* Magento 2.3.x and up
* PHP 7.4 and up

## [2.5.2]

**Improvements:**
* Magento 2.4.9 and PHP 8.4 support.
* Return types on CLI commands for Symfony 7 compatibility.

**Bugfixes:**
* Website filter no longer skipped when category restriction is disabled on multi-website setups (MM-SQR-002).

**Compatibility:**
* Magento 2.3.4 and up
* PHP 7.4 and up

## [2.5.1]

**Bugfixes:**
* Check if category filters are active.
* Joined eav_entity_type to resolve catalog_product entity type.

**Compatibility:**
* Magento 2.3.4 and up
* PHP 7.4 and up

## [2.5.0]

**Features:**
* Option to add 'Super Attributes' to configurable parent products export.

**Improvements:**
* Save relative path in xml feed file path declaration.

**Compatibility:**
* Magento 2.3.4 and up
* PHP 7.4 and up
