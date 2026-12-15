# Feed Log Grid

The Feed Log grid in [Spotler Activate Search](https://www.magmodules.eu/magento2-spotler-activate-search.html) shows the history of all feed generations. Use it to monitor feed health, download feeds, and troubleshoot issues.

**Location:** Marketing > Spotler > Data Feeds (in admin menu)

## Grid Overview

The grid displays one row per feed generation attempt.

### Columns

| Column | Description |
|--------|-------------|
| ID | Unique generation ID |
| Store View | Which store view the feed was generated for |
| Result | Success message or error description |
| Products | Whether products were included (Yes/No) |
| CMS Pages | Whether CMS pages were included (Yes/No) |
| Categories | Whether categories were included (Yes/No) |
| Execution Time | How long the generation took, in seconds |
| Type | Feed type (Full, or Preview for a preview run) |
| Executed By | How the generation was triggered (Manual, Command Line, Cron) |
| Started At | When generation began |
| Finished At | When generation completed |

### Filtering

Use the filters at the top of each column to narrow results:
- **Store View** - Filter by specific store
- **Executed By** - Filter by trigger source (Manual, Command Line, Cron)
- **Date Range** - Filter by generation date

## Actions

### Generate Feeds Button

Click **Generate Feeds** at the top of the grid to manually trigger a new feed generation for all enabled store views.

The store views run one after the other in the background. The grid shows which store view it is on and how many products of that run have been written. When all are done, the grid reloads with one result message per store view.

### Row Actions

Each row has an **Actions** dropdown with **Download**, which downloads the XML feed file of that run. It is shown as long as the file still exists; old files are cleaned up automatically. To remove rows, use the mass action below.

### Mass Actions

Select multiple rows using checkboxes, then use **Actions** dropdown:

| Action | Description |
|--------|-------------|
| Delete Feeds | Remove selected log entries and their feed files |

Only the selected rows are removed, also when you use "Select All" and exclude rows or have a filter active.

## How Items Enter the Grid

Feed entries are created when:

1. **Cron runs** - Automatic scheduled generation (based on Cron Frequency setting)
2. **CLI command** - Running `bin/magento sooqr:feed:create`
3. **Admin generation** - Clicking "Generate Feeds" button in the grid, or **Generate** in the feeds table under Data > General

Each successful generation creates a new entry. A generation that fails creates no entry: the error is shown in the admin message or the command output and written to the error log (**Debug** > **Error Log**).

## Interpreting Results

### Successful Generation

```
Result: Feed generated in 12 second(s) on 2026-11-20 10:15:42 (full)
Products: Yes
CMS Pages: Yes (if enabled)
Categories: Yes (if enabled)
```

### Failed Generation

A failed generation does not appear in the grid. Look in the error log (**Debug** > **Error Log**) or the output of the command. Common error messages:
- Memory exhausted - Lower batch size
- Database connection error - Check database status
- Permission denied - Check file permissions on media folder

## Using the Feed Log

### Daily Health Check

1. Filter by today's date
2. Verify cron generated feeds successfully
3. Check that the execution time stays in line with earlier runs

### After Configuration Changes

1. Manually generate feed
2. Check Result column for success
3. Download and inspect feed if needed

### Troubleshooting Missing Products

1. Find the latest successful generation
2. Download the feed
3. Search for missing product SKU in the XML
4. If missing, check product filters and visibility

## Feed File Location

Generated feeds are stored at:
```
pub/media/sooqr/[filename].xml
```

The filename is configurable in Data > General > Filename.

---

## Need More Help?

**Documentation:**
- [All Help Articles](https://www.magmodules.eu/help/magento2-spotler-activate-search.html) - Complete documentation overview

**Support:**
- [Contact Support](https://www.magmodules.eu/support/) - Get help from our team
