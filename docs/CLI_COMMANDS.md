# CLI Commands

Command line tools for managing [Spotler Activate Search](https://www.magmodules.eu/magento2-spotler-activate-search.html) feeds. Use these for manual feed generation, testing, or automation.

## Available Commands

| Command | Description |
|---------|-------------|
| `sooqr:feed:create` | Generate the product feed |

---

## sooqr:feed:create

Generates the XML product feed for Spotler.

```bash
bin/magento sooqr:feed:create
```

**Output:**
```
Store ID 1: Feed generated in 12 second(s) on 2026-11-20 10:15:42 (full)
```

One line per store view. A store view whose feed could not be generated prints the error instead.

### Options

| Option | Description |
|--------|-------------|
| `--store-id=X` | Generate feed for specific store view only |

### Generate for Specific Store

```bash
bin/magento sooqr:feed:create --store-id=1
```

Only generates the feed for store view ID 1. Useful for multi-store setups where you only need to update one store.

### Generate for All Stores

```bash
bin/magento sooqr:feed:create
```

Without the `--store-id` option, generates feeds for all enabled store views.

### When to Use

- **After bulk imports** - Immediately update feed with new products
- **After major price changes** - Ensure Spotler has current prices
- **Testing configuration** - Verify feed generates correctly
- **Troubleshooting** - Check for errors during generation

### Cron vs Manual

The module includes automatic cron-based generation (configured in Data > General > Cron Frequency). Use the CLI command for:
- Immediate updates outside cron schedule
- Testing after configuration changes
- Integration with deployment scripts

### Example: Post-Deployment Script

```bash
#!/bin/bash
# After deployment, regenerate feed
bin/magento sooqr:feed:create
```

### Exit Codes

| Code | Meaning |
|------|---------|
| 0 | Success |
| 1 | Error during generation |

When the feed of one or more store views could not be generated, the command exits with code 1, also when the other store views succeeded. Deployment scripts and schedulers can rely on this.

---

## Need More Help?

**Documentation:**
- [All Help Articles](https://www.magmodules.eu/help/magento2-spotler-activate-search.html) - Complete documentation overview

**Support:**
- [Contact Support](https://www.magmodules.eu/support/) - Get help from our team
