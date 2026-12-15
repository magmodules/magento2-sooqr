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
 * Keeps the feed of a shop that saved "No" for a product type the way it was.
 *
 * "No" used to publish the parent and its simples alike, which is what "both" says. It now leaves
 * the type out of the feed, as its label always promised. A shop that has the empty value stored
 * got both until today, so that is what it is given; choosing "No" from here on means No.
 */
class KeepParentAndSimples implements DataPatchInterface
{
    private const PATHS = [
        'sooqr_data/product_types/configurable',
        'sooqr_data/product_types/bundle_use',
        'sooqr_data/product_types/grouped_use',
    ];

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
        $connection->update(
            $this->moduleDataSetup->getTable('core_config_data'),
            ['value' => 'both'],
            ['path IN (?)' => self::PATHS, "value IS NULL OR value = ''"]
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
