# Configuration Guide

Here's where you'll find all the settings for [Spotler Activate Search](https://www.magmodules.eu/magento2-spotler-activate-search.html). The module has three main configuration sections: General (account setup), Data (feed configuration), and Search (frontend integration). This guide explains what each option does and when you'd want to change it.

**Location:** Stores > Configuration > Spotler

The header of every Spotler section (General, Data, Search) has a **Run Self-test** button. It checks the PHP version, the Magento version, whether the module is enabled and whether cron is running. Every setting has a **Use system value** checkbox to fall back to the default.

---

## General

**Location:** Spotler > General

Basic module settings and Spotler account connection.

### General Settings

#### Enable

Master switch for the entire module. When disabled, no feeds are generated and the search overlay won't load.

#### Version

Shows the installed module version with a **Check for latest versions** button. It shows whether a newer version exists, with its changelog. Useful for support requests.

### Credentials

#### Sooqr Account ID

Your unique Spotler account identifier. Format: `SQ-123456-1`

**Where to find it:** In your Spotler dashboard under account settings.

**Important:** This is configured per store view, not globally. Switch to the specific store view in the scope selector before entering.

### Debug

#### Debug Mode

Logs detailed information about feed generation. When disabled, no debug log is written. Errors are always written to the error log, whether Debug Mode is on or off.

**Log location:** `var/log/sooqr-debug.log` (errors: `var/log/sooqr-error.log`)

**When to enable:** Troubleshooting feed generation issues or investigating why products are missing.

#### Debug Log and Error Log

The **Debug Log** and **Error Log** buttons show the last 100 lines of `var/log/sooqr-debug.log` and `var/log/sooqr-error.log`, so you can check them without server access.

---

## Data

**Location:** Spotler > Data

Controls what goes into your product feed and how it's generated.

### General

#### Enable

Turns feed generation on or off. Separate from the main module enable - you can have the module active but pause feed generation.

#### Filename

The XML feed filename. Default works fine for most stores.

**When to customize:** Multi-brand setups where you need distinct filenames per store view.

#### Cron Frequency

How often the feed auto-generates via cron.

**Options:** Every hour, every 2 hours, every 6 hours, daily, etc.

**Recommendation:** Daily is usually sufficient. More frequent updates only needed for fast-changing catalogs (flash sales, auctions).

Feed generation and the cleanup of old feeds run in their own cron group `sooqr`; the generation runs on the schedule set here.

#### Batch Size

Number of products processed per batch during generation.

**When to adjust:** Lower if you're hitting memory limits during generation. Higher for faster generation on powerful servers.

Can be set per website or store view; the value of a store view is used for that store view's feed.

#### Feeds Table

Shows generated feeds per store view with URLs. Copy these URLs to configure in Spotler.

Each store view the feed is enabled for has a **Generate** action. The feed is generated in the background and the row shows "x of y product(s) written" while it runs. **Preview** and **All Feeds** are next to it. A store view whose feed is disabled has no Generate action.

---

### Product Data

Maps your Magento attributes to Spotler's expected fields.

#### Name

Product name attribute. Default (Product Name) works for most stores.

**When to change:** If you have a marketing-specific name attribute different from the catalog name.

#### SKU

Product identifier. Usually left as default SKU.

#### Description

Product description for search results and indexing.

**Options:** Use `description` or `short_description` depending on what you want searchable and displayed.

**Tip:** Short descriptions often work better in search result previews.

HTML entities in names and descriptions are written as the characters they stand for, and paragraphs and list items stay apart.

#### Brand

Manufacturer or brand attribute.

**Why it matters:** Enables brand faceting in Spotler search. Customers can filter by brand.

**Common attribute names:** `manufacturer`, `brand`, `merk`

#### Image Source

Where to get product images from.

**Options:** Base Image, Small Image, Thumbnail

**Recommendation:** Base Image for best quality. Spotler resizes as needed.

#### Extra Fields

Add custom attributes to your feed. Use this to enable additional facets or searchable fields in Spotler.

**How it works:** Select a Magento attribute. It is written to the feed as `sqr:<attribute code>`, so the attribute code is the field name in Spotler. Spotler can then use this for filtering or search boosting.

**Example uses:**
- Color attribute for color filtering
- Material for material facet
- Season for seasonal filtering

#### Add Product Review Score

Includes the average rating in the feed.

**When to enable:** If you want to show star ratings in search results or allow sorting by rating.

**Note:** Adds some processing time to feed generation.

---

### Product Types

Configure how configurable, bundle, and grouped products are handled. This is crucial for getting the right products in your search results.

#### Configurable Products

**Use Configurable/Simple Products**

Determines what gets exported for configurable products.

| Option | What it does | When to use |
|--------|--------------|-------------|
| Only Linked Simple Products | Exports each variant separately | Most common - shows individual variants in search |
| Only Configurable Product | Exports parent only | When variants aren't important for search |
| Both | Exports parent and all simples | Rarely needed |
| No | Leaves the parent out, like "Only Linked Simple Products" | When the parent should never appear |

"No" and "Only Linked Simple Products" leave the configurable parent out of the feed, also a parent without enabled children.

**Recommendation:** "Only Linked Simple Products" - customers search for specific variants (red shirt, size M).

A configurable product is priced at its cheapest variant.

**Use Parent URL for Simples**

Whether simple products link to the configurable product page.

**Recommendation:** "Yes, with Auto-Link" - links directly to the right variant on the product page.

A variant that is not visible on its own and has no page of its own links to its parent's page.

**Use Parent Image for Simples**

Falls back to parent image if simple has no image.

**Recommendation:** "Only if Empty" - uses simple's image when available, parent's as fallback.

**Use Parent Data for Simples**

Which attributes to inherit from the parent configurable.

**Common choices:** Name, Description (for consistency)
**Avoid selecting:** Color, Size, GTIN (these should be variant-specific)

**Use Fallback only on Non Visible Simples**

Only applies parent data logic to simples marked "Not Visible Individually."

**Recommendation:** Yes - visible simples are treated as standalone products.

#### Bundle Products

Similar options as configurable. For bundles, you typically want:
- **Use Bundle Products:** "Only Bundle Product"
- Bundle is the purchasable item, not its components

**Default:** "Bundle and Linked Simple Products" (parent and simples).

#### Grouped Products

Similar options. For grouped products, typically:
- **Use Grouped Products:** "Only Grouped Product"
- The grouped page is where customers purchase

**Default:** "Grouped and Linked Simple Products" (parent and simples).

---

### Product Filter Options

Control which products appear in the feed.

#### Filter on Visibility

Only include products with specific visibility settings.

**When to enable:** Exclude "Not Visible Individually" products that shouldn't appear in search.

**Typical setup:** Include "Catalog", "Search", and "Catalog, Search"

#### Filter by Category

Include or exclude products based on category assignment.

**Use cases:**
- **Include:** Only export products from "Searchable" categories
- **Exclude:** Skip products in "Hidden" or "B2B Only" categories

**Note:** For configurable products, simple children must also be in included categories.

#### Exclude Out of Stock

Removes out-of-stock products from the feed.

**When to enable:** If you don't want customers finding unavailable products.

On shops with Multi Source Inventory, the salable quantity takes the reservations of open orders into account.

**Alternative:** Keep them in feed but configure Spotler to show "Out of Stock" badge.

---

### CMS Pages

Export CMS pages to make them searchable.

#### Enable

Options: No, All CMS Pages, Selected CMS Pages

**When to enable:** If customers should find informational pages through search (FAQ, About Us, Contact).

#### Selection

When using "Selected CMS Pages," choose which pages to include.

**Typical exclusions:** Checkout pages, 404 page, private policy (unless you want these searchable).

---

## Search

**Location:** Spotler > Search

Controls the frontend search overlay integration.

### Frontend Implementation

#### Enable Search

Activates the Spotler search overlay on your frontend.

**How it works:** Injects the Spotler JavaScript that intercepts search queries and displays the Spotler results overlay.

#### Sooqr Loader

How the Spotler script loads.

**Options:**
- **Automatic** - Loads via standard method
- **Custom** - You manage the script loading yourself

**Recommendation:** Automatic unless you have specific performance requirements.

#### Statistics

Send search analytics to Spotler.

**Recommendation:** Yes - helps Spotler improve search relevance for your store.

### Advanced Settings

For developers only. Configure if you need custom JavaScript handling.

#### Parent HTML node

Override the default search input selector.

**When to use:** Custom theme with non-standard search input markup.

#### Frontend Version

Select Spotler frontend version. Usually leave default unless Spotler support advises otherwise.

#### Custom JS

Add custom JavaScript configuration in JSON format.

**Use case:** Advanced Spotler customizations beyond standard options.

### Add to Cart/Wishlist/Compare

#### Add to Cart Controller

Enables add-to-cart directly from search results.

**How it works:** Provides a controller endpoint for the Spotler overlay's "Add to Cart" button.

**Recommendation:** Yes - improves conversion from search.

#### Use Ajax based Add to Cart

Add to cart without page reload. Works on Luma and on Hyvä; on Hyvä the module ships its own build, so no separate compatibility module is needed.

**Recommendation:** Yes for better UX.

#### Add to Wishlist Controller

Enables wishlist additions from search results.

#### Add to Compare Controller

Enables compare additions from search results.

#### Require Form Key for Search Result Links

The add to cart, wishlist and compare links of the search results only act with the form key of the visitor's session. The search snippet adds that key to the links when a visitor uses them, so nothing changes for the visitor; a link opened from another site does nothing.

A refused request is written to the error log with the link and the page it came from. If your Spotler template renders its own links and they stop working, that log shows it; set this to No and the links act without the key, with a line in the debug log instead.

An update from an earlier version sets this to No on a shop that already uses the search, so nothing changes on the day of the update. Check the debug log for "link used without a valid form key" lines; when there are none, set it to Yes.

**Recommendation:** Yes.

---

## Need More Help?

**Documentation:**
- [All Help Articles](https://www.magmodules.eu/help/magento2-spotler-activate-search.html) - Complete documentation overview

**Support:**
- [Contact Support](https://www.magmodules.eu/support/) - Get help from our team
