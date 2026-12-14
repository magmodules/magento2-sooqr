<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Architecture;

use PHPUnit\Framework\TestCase;

/**
 * db_schema_whitelist.json has to agree with db_schema.xml in both directions, and neither
 * disagreement errors anywhere.
 *
 * Something declared but not whitelisted is something Magento will not drop again from a shop that
 * already has it: that is what the whitelist is for. Something whitelisted but no longer declared
 * is a rename nobody finished - exception-monitor renamed an index on the log table and left the
 * old name in the whitelist, so the new one was never whitelisted at all.
 *
 * The one legitimate reason for the second kind is a column or constraint this module did once ship
 * and has since dropped: the entry is what lets setup:upgrade remove it from a shop that upgraded
 * rather than installed fresh. Those are listed in REMOVED_BY_DESIGN, so everything else still
 * fails (googlereviews 3.7.0 had three renamed foreign keys and three dropped columns).
 *
 * Generic: it reads whatever the module declares, so it needs no per-module expectations.
 */
class DbSchemaWhitelistTest extends TestCase
{
    /**
     * Shipped once, dropped since. Removing these from the whitelist would leave them behind on
     * every shop that upgraded from the release that had them. Format: "table.id (group)".
     *
     * @var string[]
     */
    private const REMOVED_BY_DESIGN = [
        // The delta feed and its table were removed in April 2025; the entries make setup:upgrade
        // drop the table on a shop that still has it.
        'sooqr_delta.entity_id (column)',
        'sooqr_delta.product_id (column)',
        'sooqr_delta.updated_at (column)',
        'sooqr_delta.product_updated_at (column)',
        'sooqr_delta.stock_updated_at (column)',
        'sooqr_delta.stock_status (column)',
        'sooqr_delta.stock_status_updated_at (column)',
        'sooqr_delta.deleted (column)',
        'sooqr_delta.PRIMARY (constraint)',
        // The notification to Sooqr and the download endpoint that went with it are gone, and with
        // them the columns only they filled.
        'sooqr_feed.webhook_url (column)',
        'sooqr_feed.response (column)',
        'sooqr_feed.sent_to_platform (column)',
        'sooqr_feed.downloaded_at (column)',
    ];

    public function testEveryDeclaredColumnIndexAndConstraintIsWhitelisted(): void
    {
        $whitelist = $this->whitelist();
        $missing = [];

        foreach ($this->schema()->xpath('//table') as $table) {
            $name = (string)$table['name'];
            self::assertArrayHasKey($name, $whitelist, "$name is whitelisted");

            foreach (['column', 'index', 'constraint'] as $group) {
                foreach ($table->{$group} ?? [] as $declared) {
                    $id = $group === 'column' ? (string)$declared['name'] : (string)$declared['referenceId'];

                    if (!array_key_exists($id, $whitelist[$name][$group] ?? [])) {
                        $missing[] = sprintf('%s.%s (%s)', $name, $id, $group);
                    }
                }
            }
        }

        self::assertSame(
            [],
            $missing,
            "declared but not whitelisted, so setup:upgrade will not drop these again:\n" . implode("\n", $missing)
        );
    }

    public function testTheWhitelistNamesNothingTheSchemaNoLongerDeclares(): void
    {
        $whitelist = $this->whitelist();

        $declared = [];
        foreach ($this->schema()->xpath('//table') as $table) {
            $name = (string)$table['name'];
            foreach ($table->column ?? [] as $column) {
                $declared[$name]['column'][] = (string)$column['name'];
            }
            foreach ($table->index ?? [] as $index) {
                $declared[$name]['index'][] = (string)$index['referenceId'];
            }
            foreach ($table->constraint ?? [] as $constraint) {
                $declared[$name]['constraint'][] = (string)$constraint['referenceId'];
            }
        }

        $stale = [];
        foreach ($whitelist as $table => $groups) {
            foreach ($groups as $group => $entries) {
                foreach (array_keys($entries) as $id) {
                    $entry = sprintf('%s.%s (%s)', $table, $id, $group);
                    if (!in_array((string)$id, $declared[$table][$group] ?? [], true)
                        && !in_array($entry, self::REMOVED_BY_DESIGN, true)
                    ) {
                        $stale[] = $entry;
                    }
                }
            }
        }

        self::assertSame([], $stale, "whitelisted but not declared:\n" . implode("\n", $stale));
    }

    /**
     * @return array<string, array<string, array<string, bool>>>
     */
    private function whitelist(): array
    {
        $file = $this->modulePath('etc/db_schema_whitelist.json');

        if (!is_file($file)) {
            self::markTestSkipped('The module declares no database schema.');
        }

        $whitelist = json_decode((string)file_get_contents($file), true);
        self::assertIsArray($whitelist);

        return $whitelist;
    }

    private function schema(): \SimpleXMLElement
    {
        $file = $this->modulePath('etc/db_schema.xml');

        if (!is_file($file)) {
            self::markTestSkipped('The module declares no database schema.');
        }

        $xml = simplexml_load_file($file);
        self::assertNotFalse($xml);
        $xml->registerXPathNamespace('xsi', 'http://www.w3.org/2001/XMLSchema-instance');

        return $xml;
    }

    private function modulePath(string $relative): string
    {
        return dirname(__DIR__, 3) . '/' . $relative;
    }
}
