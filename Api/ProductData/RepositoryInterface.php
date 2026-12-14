<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Api\ProductData;

use Magmodules\Sooqr\Model\Config\Source\FeedType;

/**
 * Product data repository interface
 */
interface RepositoryInterface
{
    /**
     * Get formatted product data, keyed by product id
     *
     * @param int $storeId
     * @param array|null $entityIds
     * @param int $type
     * @return array
     */
    public function getProductData(int $storeId = 0, ?array $entityIds = null, int $type = FeedType::FULL): array;

    /**
     * The ids of the products the filters of this store view let into the feed
     *
     * @param int $storeId
     * @return int[]
     */
    public function getProductIds(int $storeId): array;

    /**
     * Formatted product data one product at a time, so a run holds a batch in memory and never
     * the whole catalog.
     *
     * @param int $storeId
     * @param callable|null $onStart Called once with the number of products the run will walk
     * @param int $type
     * @param array|null $entityIds
     * @return \Generator
     */
    public function getProductDataGenerator(
        int $storeId,
        ?callable $onStart = null,
        int $type = FeedType::FULL,
        ?array $entityIds = null
    ): \Generator;

    /**
     * Collect all used product attributes
     *
     * @param int $storeId
     * @return array
     */
    public function getProductAttributes(int $storeId = 0): array;
}
