<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Setup\Patch\Data;

use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magmodules\Sooqr\Setup\Patch\Data\FormKeyOptInForRunningShops;
use PHPUnit\Framework\TestCase;

/**
 * A shop that already runs the search keeps links that act without a form key until it turns the
 * check on itself; a new installation stores nothing and gets the default.
 */
class FormKeyOptInForRunningShopsTest extends TestCase
{
    public function testAShopWithTheSearchOnGetsTheCheckOff(): void
    {
        $connection = $this->connection(searchInUse: true);
        $connection->expects(self::once())->method('insertOnDuplicate')->with(
            'core_config_data',
            ['scope' => 'default', 'scope_id' => 0, 'path' => 'sooqr_search/frontend/require_form_key', 'value' => '0'],
            ['value']
        );

        (new FormKeyOptInForRunningShops($this->dataSetup($connection)))->apply();
    }

    public function testANewInstallationStoresNothing(): void
    {
        $connection = $this->connection(searchInUse: false);
        $connection->expects(self::never())->method('insertOnDuplicate');

        (new FormKeyOptInForRunningShops($this->dataSetup($connection)))->apply();
    }

    private function connection(bool $searchInUse): AdapterInterface
    {
        $select = $this->createMock(Select::class);
        foreach (['from', 'where', 'limit'] as $method) {
            $select->method($method)->willReturnSelf();
        }

        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchOne')->willReturn($searchInUse ? '12' : false);

        return $connection;
    }

    private function dataSetup(AdapterInterface $connection): ModuleDataSetupInterface
    {
        $setup = $this->createMock(ModuleDataSetupInterface::class);
        $setup->method('getConnection')->willReturn($connection);
        $setup->method('getTable')->willReturnArgument(0);

        return $setup;
    }
}
