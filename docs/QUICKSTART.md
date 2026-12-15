# Quick Start Guide

This is the quick start guide for [Spotler Activate Search](https://www.magmodules.eu/magento2-spotler-activate-search.html). We'll get your search feed generated and the frontend search working in about 10 minutes. This covers the essentials - connecting your account, generating your first feed, and enabling the search overlay.

## Prerequisites

- Module installed and cache cleared
- A Spotler Activate Search account
- Your Sooqr Account ID (format: SQ-123456-1)

## Step 1: Enable the Module

Navigate to: **Stores > Configuration > Spotler > General**

Set **Enable** to **Yes** and save.

## Step 2: Enter Account ID

Still in **General > Credentials**:

1. Switch to the store view scope (top left dropdown)
2. Enter your **Sooqr Account ID** (e.g., SQ-123456-1)
3. Save configuration

**Tip:** Find your Account ID in your Spotler dashboard under account settings.

## Step 3: Enable Feed Generation

Navigate to: **Stores > Configuration > Spotler > Data**

In the **General** section:
- Set **Enable** to **Yes**
- **Filename** can stay default or customize
- Set **Cron Frequency** for automatic updates

Save configuration.

## Step 4: Generate Your First Feed

Run the CLI command:

```bash
bin/magento sooqr:feed:create
```

Or generate from admin:
- Go to **Marketing > Spotler > Data Feeds** (menu)
- Click **Generate Feeds** button

Or click **Generate** next to a store view in the feeds table under **Data > General**. The row shows how many products have been written while the feed is generated in the background.

The feed URL appears in the configuration under **Data > General** - copy this for Spotler.

## Step 5: Enable Frontend Search

Navigate to: **Stores > Configuration > Spotler > Search**

In **Frontend Implementation**:
- Set **Enable Search** to **Yes**
- Choose your **Sooqr Loader** preference

Save and clear cache.

## Verify It Works

1. **Feed:** Check the feed log grid at **Marketing > Spotler > Data Feeds** - should show successful generation
2. **Search:** Visit your frontend and use the search box - Spotler overlay should appear
3. **Self-test:** Click **Run Self-test** at the top of any Spotler configuration section - checks the PHP version, the Magento version, whether the module is enabled and whether cron is running

## What's Next

The basic setup is done. For optimal results:

- Configure attribute mapping in **Data > Product Data**
- Set up product type handling (configurable, bundle, grouped)
- Add filters to exclude out-of-stock or hidden products
- Enable CMS pages export if you want them searchable

---

## Need More Help?

**Documentation:**
- [All Help Articles](https://www.magmodules.eu/help/magento2-spotler-activate-search.html) - Complete documentation overview

**Support:**
- [Contact Support](https://www.magmodules.eu/support/) - Get help from our team
