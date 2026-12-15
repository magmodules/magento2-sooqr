# Spotler Activate Search for Magento 2

Connect your Magento 2 store to Spotler Activate Search, the site search that was known as Sooqr. The [Spotler Activate Search](https://www.magmodules.eu/magento2-spotler-activate-search.html) extension does two things. It generates an XML feed per store view with your products, prices, stock, images, categories and, if you want, your CMS pages, so Spotler always works with current catalog data. And it places the Spotler search snippet on your storefront, so the instant search results appear as soon as a visitor starts typing in your search box. You decide which products end up in the feed, how configurable, bundle and grouped products are handled, and which extra attributes are sent along for filtering. Feeds are generated automatically by the Magento cron, on demand from the admin, or from the command line.

## Features

- XML product feed per store view, written to a fixed URL that Spotler downloads
- Automatic feed generation by cron, with a frequency you choose
- Generate and preview a feed from the admin, with a live count of the products written
- Full control over configurable, bundle and grouped products and the links of their variants
- Extra attributes, review scores and CMS pages in the feed
- Filters on visibility, category and stock
- Spotler search snippet on the storefront, including add to cart, wishlist and compare links for the search results
- Hyvä support built in, no compatibility module needed
- Feed history grid, self-test and log viewers in the admin

## Requirements

- Magento 2.4.4 or higher
- PHP 8.1 or higher
- A Spotler Activate Search (Sooqr) account
- A working Magento cron

## Installation

The extension is also available on the [Magento Marketplace](https://marketplace.magento.com/magmodules-magento2-sooqr.html).

Install via Composer from the Magento root folder:

```bash
composer require magmodules/magento2-sooqr
php bin/magento module:enable Magmodules_Sooqr
php bin/magento setup:upgrade
php bin/magento cache:clean
```

If Magento runs in production mode, deploy the static content as well:

```bash
php bin/magento setup:static-content:deploy
```

## Quick Start

1. Go to **Stores → Configuration → Spotler → General**, set **Enable** to **Yes** and enter the **Sooqr Account ID** for each store view.
2. Go to **Spotler → Data** and set **Enable** to **Yes** for each store view that needs a feed.
3. Click **Generate** in the feeds table and open the feed URL to check the result.
4. Pass the feed URL to Spotler.
5. Go to **Spotler → Search** and set **Enable Search** to **Yes**.

See the [Quick Start Guide](docs/QUICKSTART.md) for the full walkthrough.

## Documentation

**English:**

**[Getting Started](docs/QUICKSTART.md)** - Get up and running in 5 minutes

**[Configuration Guide](docs/CONFIGURATION.md)** - Complete configuration reference

**[Best Practices](docs/BEST_PRACTICES.md)** - Recommended setups and examples

**[Troubleshooting](docs/TROUBLESHOOTING.md)** - Common issues and solutions

**[CLI Commands](docs/CLI_COMMANDS.md)** - Generate the feed from the command line

**Nederlands:**

**[Aan de slag](docs/QUICKSTART_NL.md)** - In 5 minuten aan de slag

**[Configuratie](docs/CONFIGURATION_NL.md)** - Volledige configuratie referentie

**[Best Practices](docs/BEST_PRACTICES_NL.md)** - Aanbevolen instellingen en voorbeelden

**[Probleemoplossing](docs/TROUBLESHOOTING_NL.md)** - Veelvoorkomende problemen en oplossingen

**[CLI Commando's](docs/CLI_COMMANDS_NL.md)** - Genereer de feed vanaf de command line

## How it Works

Every store view with the feed enabled gets its own file:

```
pub/media/sooqr/sooqr-1.xml
https://www.example.com/media/sooqr/sooqr-1.xml
```

The number is the ID of the store view. A feed is first written to a separate file and only then copied over the published one, so Spotler never downloads a feed that is half finished. Each item in the feed is a product (or a CMS page) with fields such as:

```xml
<item>
    <sqr:content_type>product</sqr:content_type>
    <sqr:id>1234</sqr:id>
    <sqr:title>Example Hoodie - Black</sqr:title>
    <sqr:sku>hoodie-black</sqr:sku>
    <sqr:link>https://www.example.com/example-hoodie.html</sqr:link>
    <sqr:price>49.95</sqr:price>
    <sqr:availability>in stock</sqr:availability>
    <category1>
        <node>Men</node>
    </category1>
</item>
```

## CLI

Generate the feed from the command line, for one store view or for every store view the feed is enabled for:

```bash
php bin/magento sooqr:feed:create
php bin/magento sooqr:feed:create --store-id=1
```

## Support

- **Product Page:** [Spotler Activate Search](https://www.magmodules.eu/magento2-spotler-activate-search.html)
- **Documentation:** [Magmodules Help Center](https://www.magmodules.eu/help/magento2-spotler-activate-search.html)
- **Support:** [Contact Magmodules Support](https://www.magmodules.eu/support)

## License

See COPYING.txt

## Copyright

Copyright © Magmodules.eu. All rights reserved.
