<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Setup\Patch\Data;

use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magmodules\Sooqr\Setup\Patch\Data\KeepParentAndSimples;
use PHPUnit\Framework\TestCase;

/**
 * A stored "No" published parent and simples alike; the patch writes that down as "both", for the
 * three product types and for nothing else.
 */
class KeepParentAndSimplesTest extends TestCase
{
    public function testOnlyAnEmptyProductTypeSettingBecomesBoth(): void
    {
        $connection = $this->createMock(AdapterInterface::class);
        $connection->expects(self::once())->method('update')->with(
            'core_config_data',
            ['value' => 'both'],
            [
                'path IN (?)' => [
                    'sooqr_data/product_types/configurable',
                    'sooqr_data/product_types/bundle_use',
                    'sooqr_data/product_types/grouped_use',
                ],
                "value IS NULL OR value = ''",
            ]
        );

        $setup = $this->createMock(ModuleDataSetupInterface::class);
        $setup->method('getConnection')->willReturn($connection);
        $setup->method('getTable')->willReturnArgument(0);

        (new KeepParentAndSimples($setup))->apply();
    }
}
