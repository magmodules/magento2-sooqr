<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Leaves the search result links of a shop that already runs the search working as they did.
 *
 * "Require Form Key for Search Result Links" ships on. The search snippet puts the key on the
 * links Spotler renders; a Spotler template of the shop's own that navigates some other way would
 * have its links refused from the moment of the update, with only the error log to say why. A shop
 * with the search switched on gets the setting off, and turns it on once the debug log shows its
 * links carry the key. A new installation has nothing stored and keeps the default.
 */
class FormKeyOptInForRunningShops implements DataPatchInterface
{
    private const SEARCH_ENABLED = 'sooqr_search/frontend/enable';
    private const REQUIRE_FORM_KEY = 'sooqr_search/frontend/require_form_key';

    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup
    ) {
    }

    /**
     * @inheritdoc
     */
    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        $table = $this->moduleDataSetup->getTable('core_config_data');

        $searchInUse = (bool)$connection->fetchOne(
            $connection->select()
                ->from($table, ['config_id'])
                ->where('path = ?', self::SEARCH_ENABLED)
                ->where('value = ?', '1')
                ->limit(1)
        );
        if (!$searchInUse) {
            return $this;
        }

        $connection->insertOnDuplicate(
            $table,
            ['scope' => 'default', 'scope_id' => 0, 'path' => self::REQUIRE_FORM_KEY, 'value' => '0'],
            ['value']
        );

        return $this;
    }

    /**
     * @inheritdoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritdoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
