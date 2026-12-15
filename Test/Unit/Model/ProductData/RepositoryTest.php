<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Model\ProductData;

use Magento\Framework\Filter\FilterManager;
use Magento\Framework\Serialize\Serializer\Json;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Sooqr\Model\Config\Source\FeedType;
use Magmodules\Sooqr\Model\ProductData\Repository;
use Magmodules\Sooqr\Service\ProductData\ActionProcessor;
use Magmodules\Sooqr\Service\ProductData\Collector;
use Magmodules\Sooqr\Service\ProductData\Filter;
use Magmodules\Sooqr\Service\ProductData\ImageProcessor;
use PHPUnit\Framework\TestCase;

/**
 * What the Sooqr feed makes of the collected product data: its own field names and spellings, the
 * category levels, and which products a run walks.
 */
class RepositoryTest extends TestCase
{
    private const HOODIE = 66;
    private const HOODIE_BLACK = 52;
    private const BAG = 5;
    private const DISABLED = 9;

    /** @var array<string, mixed> */
    private array $config = [];
    /** @var array<int, array{ids: int[], parameters: array<string, mixed>}> */
    private array $collected = [];

    protected function setUp(): void
    {
        $this->collected = [];
        $this->config = [
            'batch_size' => 20000,
            'extra' => [],
            'add_super_attributes' => false,
            'exclude_out_of_stock' => false,
            'rating' => false,
        ];
    }

    public function testAProductIsWrittenInSooqrsOwnWords(): void
    {
        $row = $this->repository()->getProductData(1)[self::BAG];

        self::assertSame('product', $row['sqr:content_type']);
        self::assertSame(self::BAG, $row['sqr:id']);
        self::assertSame(self::BAG, $row['sqr:assoc_id'], 'a product without a parent is its own group');
        self::assertSame('Luma', $row['sqr:brand']);
        self::assertSame('149.00', $row['sqr:normal_price']);
        self::assertSame('99.50', $row['sqr:price']);
        self::assertSame('EUR', $row['sqr:currency']);
        self::assertSame('Enabled', $row['sqr:status']);
        self::assertSame('Catalog, Search', $row['sqr:visibility']);
        self::assertSame('in stock', $row['sqr:availability']);
        self::assertSame('in stock', $row['sqr:is_in_stock']);
        self::assertSame('false', $row['sqr:is_bundle']);
        self::assertSame('false', $row['sqr:is_parent']);
        self::assertSame('https://shop.test/media/catalog/product/b/a/bag.jpg', $row['sqr:image_link']);
    }

    public function testAVariantIsGroupedUnderItsParent(): void
    {
        $rows = $this->repository()->getProductData(1);

        self::assertSame(self::HOODIE, $rows[self::HOODIE_BLACK]['sqr:assoc_id']);
        self::assertSame('true', $rows[self::HOODIE]['sqr:is_parent']);
        self::assertNull($rows[self::HOODIE]['sqr:qty'], 'a configurable has no stock of its own');
        self::assertSame('out of stock', $rows[self::HOODIE_BLACK]['sqr:availability']);
    }

    public function testADisabledProductIsNotWritten(): void
    {
        self::assertArrayNotHasKey(self::DISABLED, $this->repository()->getProductData(1));
    }

    public function testEveryCategoryLevelNamesEachCategoryOnce(): void
    {
        $row = $this->repository()->getProductData(1)[self::BAG];

        self::assertSame(['Gear', 'Sale'], $row['sqr:category1']);
        self::assertSame(['Bags'], $row['sqr:category2']);
    }

    public function testSuperAttributesAreWrittenOnlyWhenAskedFor(): void
    {
        self::assertArrayNotHasKey('config_options_color', $this->repository()->getProductData(1)[self::HOODIE]);

        $this->config['add_super_attributes'] = true;

        self::assertSame('Black,Gray', $this->repository()->getProductData(1)[self::HOODIE]['config_options_color']);
    }

    public function testAnExtraFieldGetsItsOwnElement(): void
    {
        $this->config['extra'] = ['color' => 'color'];

        self::assertSame('Black', $this->repository()->getProductData(1)[self::HOODIE_BLACK]['sqr:color']);
    }

    /**
     * One repository serves every store view of a cron run. The extra fields of the first used to
     * stay behind in the map and were written, empty, for every store view after it.
     */
    public function testTheExtraFieldsOfOneRunDoNotReachTheNext(): void
    {
        $repository = $this->repository();

        $this->config['extra'] = ['color' => 'color'];
        $repository->getProductData(1);
        $this->config['extra'] = [];

        self::assertArrayNotHasKey('sqr:color', $repository->getProductData(2)[self::BAG]);
    }

    public function testWithOutOfStockExcludedAnItemThatCannotBeBoughtIsLeftOut(): void
    {
        $this->config['exclude_out_of_stock'] = true;

        $rows = $this->repository()->getProductData(1);

        self::assertArrayNotHasKey(self::HOODIE_BLACK, $rows);
        self::assertArrayHasKey(self::BAG, $rows);
    }

    public function testTheRatingIsCollectedOnlyWhenTheSettingIsOn(): void
    {
        $this->repository()->getProductData(1);
        self::assertFalse($this->collected[0]['parameters']['advanced']['product_rating']);

        $this->config['rating'] = true;
        $rows = $this->repository()->getProductData(1);

        self::assertTrue($this->collected[1]['parameters']['advanced']['product_rating']);
        self::assertSame(90, $rows[self::BAG]['sqr:rating']);
    }

    public function testARunIsCollectedInBatchesAndJudgedOverTheWholeFeed(): void
    {
        $this->config['batch_size'] = 2;
        $total = null;

        $rows = iterator_to_array($this->repository()->getProductDataGenerator(
            1,
            function (int $count) use (&$total): void {
                $total = $count;
            }
        ));

        self::assertSame(4, $total, 'the run announces every product it will walk');
        self::assertSame(
            [[self::BAG, self::DISABLED], [self::HOODIE_BLACK, self::HOODIE]],
            array_column($this->collected, 'ids')
        );
        foreach ($this->collected as $batch) {
            self::assertSame(
                [self::BAG, self::DISABLED, self::HOODIE_BLACK, self::HOODIE],
                $batch['parameters']['filters']['feed_entity_ids']
            );
        }
        self::assertSame([self::BAG, self::HOODIE_BLACK, self::HOODIE], array_keys($rows));
    }

    public function testAPreviewIsTheFirstBatch(): void
    {
        $this->config['batch_size'] = 2;

        $rows = $this->repository()->getProductData(1, null, FeedType::PREVIEW);

        self::assertSame([self::BAG], array_keys($rows));
        self::assertCount(1, $this->collected);
    }

    public function testADescriptionFromMagezonPageBuilderIsItsTexts(): void
    {
        $row = $this->repository()->getProductData(1)[self::HOODIE];

        self::assertSame('Warm. Soft.', $row['sqr:description']);
    }

    private function repository(): Repository
    {
        $config = $this->getMockBuilder(ConfigProvider::class)
            ->disableOriginalConstructor()
            ->getMock();
        $config->method('getBatchSize')->willReturnCallback(fn (): int => $this->config['batch_size']);
        $config->method('getAttributes')->willReturnCallback(fn (): array => [
            'name' => 'name',
            'sku' => 'sku',
            'description' => 'description',
            'brand' => 'manufacturer',
        ] + $this->config['extra']);
        $config->method('getStaticFields')->willReturn(['currency' => 'EUR', 'content_type' => 'product']);
        $config->method('getFilters')->willReturnCallback(fn (): array => [
            'add_disabled_products' => false,
            'exclude_out_of_stock' => $this->config['exclude_out_of_stock'],
        ]);
        $config->method('getConfigProductsBehaviour')->willReturnCallback(fn (): array => [
            'use' => 'both',
            'add_super_attributes' => $this->config['add_super_attributes'],
        ]);
        $config->method('getBundleProductsBehaviour')->willReturn(['use' => 'both']);
        $config->method('getGroupedProductsBehaviour')->willReturn(['use' => 'both']);
        $config->method('getImageAttribute')->willReturn('image');
        $config->method('addRatingSummary')->willReturnCallback(fn (): bool => $this->config['rating']);

        $filter = $this->createMock(Filter::class);
        $filter->method('execute')->willReturn(
            [(string)self::BAG, (string)self::DISABLED, (string)self::HOODIE_BLACK, (string)self::HOODIE]
        );

        $collector = $this->createMock(Collector::class);
        $collector->method('execute')->willReturnCallback(function (array $ids, array $map, array $parameters) {
            $this->collected[] = ['ids' => $ids, 'parameters' => $parameters];
            return array_intersect_key($this->catalogue(), array_flip($ids));
        });

        // FilterManager dispatches every filter through __call, so removeTags() cannot be configured
        // on a mock: the method does not exist to be configured.
        $filterManager = new class extends FilterManager {
            public function __construct()
            {
            }

            public function removeTags(string $value): string
            {
                return strip_tags($value);
            }
        };

        return new Repository(
            $config,
            new Json(),
            $filter,
            $collector,
            new ImageProcessor(),
            new ActionProcessor($filterManager)
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function catalogue(): array
    {
        $image = static fn (string $file): array => [
            0 => [1 => ['file' => 'https://shop.test/media/catalog/product/' . $file, 'types' => ['image']]],
        ];

        return [
            self::BAG => [
                'product_id' => self::BAG,
                'type_id' => 'simple',
                'status' => '1',
                'visibility' => '4',
                'name' => 'Joust Duffle Bag',
                'sku' => '24-MB01',
                'brand' => 'Luma',
                'description' => 'A bag.',
                'url' => 'https://shop.test/joust-duffle-bag.html',
                'price' => 149.0,
                'price_ex' => 149.0,
                'final_price' => 99.5,
                'final_price_ex' => 99.5,
                'is_in_stock' => 1,
                'qty' => 10.0,
                'salable_qty' => 8.0,
                'rating' => 90,
                'image_data' => $image('b/a/bag.jpg'),
                'category' => [
                    ['path' => 'Gear > Bags'],
                    ['path' => 'Gear'],
                    ['path' => 'Sale'],
                ],
            ],
            self::DISABLED => [
                'product_id' => self::DISABLED,
                'type_id' => 'simple',
                'status' => '2',
                'visibility' => '4',
            ],
            self::HOODIE_BLACK => [
                'product_id' => self::HOODIE_BLACK,
                'parent_id' => self::HOODIE,
                'type_id' => 'simple',
                'status' => '1',
                'visibility' => '1',
                'name' => 'Chaz Kangeroo Hoodie-XS-Black',
                'color' => 'Black',
                'price' => 52.0,
                'final_price' => 52.0,
                'is_in_stock' => 0,
                'qty' => 0.0,
                'salable_qty' => 0.0,
            ],
            self::HOODIE => [
                'product_id' => self::HOODIE,
                'type_id' => 'configurable',
                'status' => '1',
                'visibility' => '4',
                'name' => 'Chaz Kangeroo Hoodie',
                'description' => '[mgz_pagebuilder]{"elements":[{"content":"<b>Warm.</b>"},{"content":"Soft."}]}'
                    . '[/mgz_pagebuilder]',
                'price' => 52.0,
                'final_price' => 52.0,
                'is_in_stock' => 1,
                'qty' => 0.0,
                'salable_qty' => 0.0,
                'config_options_color' => ['Black', 'Gray'],
            ],
        ];
    }
}
