<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Model\ProductData;

use Magento\Framework\Serialize\Serializer\Json;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Sooqr\Api\ProductData\RepositoryInterface as ProductData;
use Magmodules\Sooqr\Model\Config\Source\FeedType;
use Magmodules\Sooqr\Service\ProductData\ActionProcessor;
use Magmodules\Sooqr\Service\ProductData\Collector;
use Magmodules\Sooqr\Service\ProductData\Filter;
use Magmodules\Sooqr\Service\ProductData\ImageProcessor;

/**
 * Product data in the shape the Sooqr feed publishes it.
 *
 * Collecting is done by the ProductData services; what is left here is what only Sooqr needs: its
 * field names, the way it spells a status, a visibility and a stock state, and the category levels.
 */
class Repository implements ProductData
{
    /**
     * Attributes with a fixed place in the feed, all other configured attributes are extra fields
     */
    public const ATTRIBUTES = [
        'name',
        'sku',
        'description',
        'brand'
    ];

    /**
     * Attributes every product is collected with, whatever the configuration
     */
    private const BASE_ATTRIBUTE_MAP = [
        'product_id' => 'entity_id',
        'visibility' => 'visibility',
        'type_id' => 'type_id',
        'status' => 'status'
    ];

    /**
     * Feed field => collected key, for the fields every item carries
     */
    private const BASE_RESULT_MAP = [
        'sqr:content_type' => 'content_type',
        'sqr:id' => 'product_id',
        'sqr:title' => 'name',
        'sqr:sku' => 'sku',
        'sqr:brand' => 'brand',
        'sqr:link' => 'url',
        'sqr:description' => 'description',
        'sqr:image_link' => 'image',
        'sqr:normal_price' => 'price',
        'sqr:normal_price_ex' => 'price_ex',
        'sqr:price' => 'final_price',
        'sqr:price_ex' => 'final_price_ex',
        'sqr:currency' => 'currency',
        'sqr:product_object_type' => 'type_id',
        'sqr:status' => 'status',
        'sqr:visibility' => 'visibility',
        'sqr:availability' => 'is_in_stock',
        'sqr:assoc_id' => 'parent_id',
        'sqr:is_bundle' => 'is_bundle',
        'sqr:is_parent' => 'is_parent',
        'sqr:salable_qty' => 'salable_qty',
        'sqr:qty' => 'qty',
        'sqr:is_in_stock' => 'is_in_stock',
        'sqr:rating' => 'rating'
    ];

    private const PRICE_FIELDS = ['price', 'price_ex', 'final_price', 'final_price_ex'];
    private const VISIBILITY_LABELS = [
        1 => 'Not Visible Individually',
        2 => 'Catalog',
        3 => 'Search',
        4 => 'Catalog, Search'
    ];
    private const SUPER_ATTRIBUTE_PREFIX = 'config_options_';
    private const STATUS_DISABLED = 2;
    private const IN_STOCK = 'in stock';
    private const OUT_OF_STOCK = 'out of stock';
    private const ALL_IMAGES = 'all';
    private const PAGEBUILDER_OPEN = '[mgz_pagebuilder]';
    private const PAGEBUILDER_PATTERN = '/\[mgz_pagebuilder\](.*?)\[\/mgz_pagebuilder\]/s';

    /**
     * @var array<string, string>
     */
    private array $attributeMap = self::BASE_ATTRIBUTE_MAP;
    /**
     * @var array<string, string>
     */
    private array $resultMap = self::BASE_RESULT_MAP;
    /**
     * @var array<string, string>
     */
    private array $staticFields = [];
    /**
     * @var array<string, mixed>
     */
    private array $filters = [];
    /**
     * @var array<string, array<string, mixed>>
     */
    private array $behaviour = [];
    /**
     * @var int[]
     */
    private array $feedEntityIds = [];
    private string $imageSource = '';
    private bool $addRating = false;

    public function __construct(
        private readonly ConfigProvider $configProvider,
        private readonly Json $json,
        private readonly Filter $filter,
        private readonly Collector $collector,
        private readonly ImageProcessor $imageProcessor,
        private readonly ActionProcessor $actionProcessor
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getProductData(int $storeId = 0, ?array $entityIds = null, int $type = FeedType::FULL): array
    {
        $result = [];
        foreach ($this->getProductDataGenerator($storeId, null, $type, $entityIds) as $entityId => $row) {
            $result[$entityId] = $row;
        }

        return $result;
    }

    /**
     * @inheritDoc
     */
    public function getProductIds(int $storeId): array
    {
        return array_map(
            'intval',
            $this->filter->execute($this->configProvider->getFilters($storeId), $storeId)
        );
    }

    /**
     * @inheritDoc
     */
    public function getProductDataGenerator(
        int $storeId,
        ?callable $onStart = null,
        int $type = FeedType::FULL,
        ?array $entityIds = null
    ): \Generator {
        $this->initialize($storeId);

        $productIds = $this->getProductIds($storeId);
        if ($entityIds !== null) {
            $productIds = array_values(array_intersect($productIds, array_map('intval', $entityIds)));
        }

        $batches = array_chunk($productIds, max(1, $this->configProvider->getBatchSize($storeId)));
        if ($type !== FeedType::FULL) {
            // A preview is the first batch: enough to judge the output, without the full run.
            $batches = array_slice($batches, 0, 1);
            $productIds = $batches[0] ?? [];
        }

        // Whether a parent is in the feed is decided over the whole run, not per batch: a child
        // whose configurable sits in another batch would otherwise be judged without it.
        $this->feedEntityIds = $productIds;

        if ($onStart !== null) {
            $onStart(count($productIds));
        }

        foreach ($batches as $batchIds) {
            yield from $this->processBatch($storeId, $batchIds);
        }
    }

    /**
     * @inheritDoc
     */
    public function getProductAttributes(int $storeId = 0): array
    {
        $this->collectAttributes($storeId);
        return $this->attributeMap;
    }

    /**
     * Read everything a run needs once. Both maps start from their constants, so a run for one
     * store view does not inherit the extra fields of the store view before it.
     *
     * @param int $storeId
     * @return void
     */
    private function initialize(int $storeId): void
    {
        $this->collectAttributes($storeId);
        $this->staticFields = $this->configProvider->getStaticFields($storeId);
        $this->filters = $this->configProvider->getFilters($storeId);
        $this->behaviour = [
            'configurable' => $this->configProvider->getConfigProductsBehaviour($storeId),
            'bundle' => $this->configProvider->getBundleProductsBehaviour($storeId),
            'grouped' => $this->configProvider->getGroupedProductsBehaviour($storeId)
        ];
        $this->imageSource = $this->configProvider->getImageAttribute($storeId);
        $this->addRating = $this->configProvider->addRatingSummary($storeId);
    }

    /**
     * @param int $storeId
     * @return void
     */
    private function collectAttributes(int $storeId): void
    {
        $attributes = $this->configProvider->getAttributes($storeId);

        $this->attributeMap = array_filter(self::BASE_ATTRIBUTE_MAP + $attributes);
        $this->resultMap = self::BASE_RESULT_MAP;
        foreach (array_diff_key($attributes, array_flip(self::ATTRIBUTES)) as $field => $attribute) {
            $this->resultMap['sqr:' . $field] = $attribute;
        }
    }

    /**
     * @param int $storeId
     * @param int[] $batchIds
     * @return \Generator<int, array<string, mixed>>
     */
    private function processBatch(int $storeId, array $batchIds): \Generator
    {
        $products = $this->collector->execute(
            $batchIds,
            $this->attributeMap,
            $this->getExtraParameters(),
            $storeId
        );

        foreach ($products as $entityId => $productData) {
            if (empty($productData['product_id']) || (int)$productData['status'] === self::STATUS_DISABLED) {
                continue;
            }

            $this->imageProcessor->addImageData($storeId, $productData, $this->imageSource, '', self::ALL_IMAGES);
            $productData += $this->staticFields;
            $productData['is_bundle'] = $productData['type_id'] === 'bundle' ? 'true' : 'false';
            $productData['is_parent'] = $productData['type_id'] === 'configurable' ? 'true' : 'false';

            $row = $this->mapResultAttributes($productData) + $this->categoryData($productData);
            if ($this->isLeftOut($row)) {
                continue;
            }

            yield (int)$entityId => $row;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function getExtraParameters(): array
    {
        return [
            'filters' => [
                'exclude_attribute' => null,
                'exclude_disabled' => !$this->filters['add_disabled_products'],
                'custom' => [],
                'feed_entity_ids' => $this->feedEntityIds
            ],
            'stock' => [
                'inventory' => true,
                'inventory_fields' => ['qty', 'is_in_stock', 'salable_qty']
            ],
            'category' => [
                'exclude_attribute' => ['code' => 'sooqr_cat_disable_export', 'value' => 1],
                'include_anchor' => true
            ],
            'behaviour' => $this->behaviour,
            'advanced' => [
                'product_rating' => $this->addRating
            ]
        ];
    }

    /**
     * @param array<string, mixed> $productData
     * @return array<string, mixed>
     */
    private function mapResultAttributes(array $productData): array
    {
        $row = [];
        foreach ($this->resultMap as $field => $attribute) {
            $row[$field] = $this->prepareAttribute($attribute, $productData);
        }

        if (!empty($this->behaviour['configurable']['add_super_attributes'])) {
            foreach ($productData as $key => $value) {
                if (str_starts_with((string)$key, self::SUPER_ATTRIBUTE_PREFIX)) {
                    $row[$key] = is_array($value) ? implode(',', $value) : $value;
                }
            }
        }

        return $row;
    }

    /**
     * A value the way Sooqr reads it.
     *
     * @param string $attribute
     * @param array<string, mixed> $productData
     * @return mixed
     */
    private function prepareAttribute(string $attribute, array $productData)
    {
        $value = $productData[$attribute] ?? null;

        if (in_array($attribute, self::PRICE_FIELDS, true)) {
            return $value === null ? null : number_format((float)$value, 2, '.', '');
        }

        switch ($attribute) {
            case 'parent_id':
                return $productData['parent_id'] ?? $productData['product_id'];
            case 'status':
                return (int)$value === 1 ? 'Enabled' : 'Disabled';
            case 'is_in_stock':
                return $value ? self::IN_STOCK : self::OUT_OF_STOCK;
            case 'url':
                return $value ?? '';
            case 'description':
                return $this->actionProcessor->cleanupDescription(
                    $this->unwrapPageBuilder((string)$value)
                );
            case 'visibility':
                return self::VISIBILITY_LABELS[(int)$value] ?? $value;
            case 'qty':
            case 'salable_qty':
                // A configurable has no stock of its own, so a zero says nothing about it.
                return $productData['type_id'] === 'configurable' && (float)$value === 0.0 ? null : $value;
            default:
                return $value;
        }
    }

    /**
     * Magezon Page Builder stores a description as JSON between its own markers. The texts are in
     * the "content" keys; without unwrapping the feed would carry the JSON itself.
     *
     * @param string $value
     * @return string
     */
    private function unwrapPageBuilder(string $value): string
    {
        if (!str_starts_with($value, self::PAGEBUILDER_OPEN)
            || !preg_match(self::PAGEBUILDER_PATTERN, $value, $matches)
        ) {
            return $value;
        }

        try {
            $content = $this->json->unserialize($matches[1]);
        } catch (\Throwable $exception) {
            return $value;
        }

        if (!is_array($content)) {
            return $value;
        }

        $texts = [];
        array_walk_recursive($content, function ($text, $key) use (&$texts): void {
            if ($key === 'content' && is_scalar($text)) {
                $texts[] = (string)$text;
            }
        });

        return implode(' ', array_unique($texts));
    }

    /**
     * The category names per level: sqr:category1 holds every top level a product is in,
     * sqr:category2 the level below, and so on. Each name once: two categories under the same
     * top level would otherwise repeat it.
     *
     * @param array<string, mixed> $productData
     * @return array<string, string[]>
     */
    private function categoryData(array $productData): array
    {
        $levels = [];
        foreach ($productData['category'] ?? [] as $category) {
            foreach (explode(' > ', (string)$category['path']) as $index => $name) {
                $levels['sqr:category' . ($index + 1)][] = $name;
            }
        }

        return array_map(static fn (array $names): array => array_values(array_unique($names)), $levels);
    }

    /**
     * With "exclude out of stock" on, an item that cannot be bought leaves the feed, and so does a
     * parent without a price: that is a parent with no child left to sell.
     *
     * @param array<string, mixed> $row
     * @return bool
     */
    private function isLeftOut(array $row): bool
    {
        if (empty($this->filters['exclude_out_of_stock'])) {
            return false;
        }

        if ($row['sqr:availability'] === self::OUT_OF_STOCK) {
            return true;
        }

        return (string)$row['sqr:id'] === (string)$row['sqr:assoc_id'] && (float)$row['sqr:price'] === 0.0;
    }
}
