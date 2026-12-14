<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Service\ProductData\AttributeCollector\Data;

use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\EntityManager\EntityMetadataInterface;
use Magento\Framework\EntityManager\MetadataPool;
use Magento\Framework\Module\Manager as ModuleManager;
use Magento\Store\Api\StoreRepositoryInterface;
use Magento\Store\Api\WebsiteRepositoryInterface;
use Magmodules\Sooqr\Api\Log\RepositoryInterface as LogRepository;
use Magmodules\Sooqr\Service\ProductData\AttributeCollector\Data\SuperAttribute;
use PHPUnit\Framework\TestCase;

/**
 * A hoodie in three colours, written in batches of one: the configurable is in a batch without any
 * of its variants. Its colours are the colours of its variants in the feed, whichever batch they
 * are written in.
 */
class SuperAttributeTest extends TestCase
{
    private const HOODIE = 66;
    private const BLACK = 52;
    private const GRAY = 53;
    private const ORANGE_DISABLED = 54;

    /** @var array<int, array<int, mixed>> */
    private array $whereClauses = [];

    public function testAConfigurableGetsTheOptionsOfItsVariantsInOtherBatches(): void
    {
        $result = $this->superAttribute()->execute([self::HOODIE], 1, [self::HOODIE, self::BLACK, self::GRAY]);

        self::assertSame([self::HOODIE => ['config_options_color' => ['Black', 'Gray']]], $result);
    }

    public function testTheVariantsAreNotLookedForInTheBatch(): void
    {
        $this->superAttribute()->execute([self::HOODIE], 1, [self::HOODIE, self::BLACK, self::GRAY]);

        $conditions = array_column($this->whereClauses, 0);
        self::assertContains('catalog_product_relation.parent_id IN (?)', $conditions);
        self::assertNotContains('catalog_product_relation.child_id IN (?)', $conditions);
    }

    public function testAVariantTheFeedDoesNotCarryAddsNoOption(): void
    {
        $result = $this->superAttribute()->execute([self::HOODIE], 1, [self::HOODIE, self::BLACK]);

        self::assertSame(['Black'], $result[self::HOODIE]['config_options_color']);
    }

    public function testWithoutAFeedTheGivenIdsAreTheFeed(): void
    {
        $result = $this->superAttribute()->execute([self::HOODIE, self::GRAY], 1);

        self::assertSame(['Gray'], $result[self::HOODIE]['config_options_color']);
    }

    private function superAttribute(): SuperAttribute
    {
        $this->whereClauses = [];

        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('joinLeft')->willReturnSelf();
        $select->method('order')->willReturnSelf();
        $select->method('where')->willReturnCallback(function (...$arguments) use ($select) {
            $this->whereClauses[] = $arguments;
            return $select;
        });

        $row = static fn (int $child, string $label): array => [
            'parent_id' => (string)self::HOODIE,
            'child_id' => (string)$child,
            'attribute_id' => '93',
            'attribute_code' => 'color',
            'label' => $label,
        ];
        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchAll')->willReturn([
            $row(self::BLACK, 'Black'),
            $row(self::GRAY, 'Gray'),
            $row(self::ORANGE_DISABLED, 'Orange'),
        ]);

        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getTableName')->willReturnArgument(0);

        $metadata = $this->createMock(EntityMetadataInterface::class);
        $metadata->method('getLinkField')->willReturn('entity_id');
        $metadataPool = $this->createMock(MetadataPool::class);
        $metadataPool->method('getMetadata')->with(ProductInterface::class)->willReturn($metadata);

        return new SuperAttribute(
            $resource,
            $this->createMock(ModuleManager::class),
            $this->createMock(WebsiteRepositoryInterface::class),
            $this->createMock(StoreRepositoryInterface::class),
            $this->createMock(LogRepository::class),
            $metadataPool
        );
    }
}
