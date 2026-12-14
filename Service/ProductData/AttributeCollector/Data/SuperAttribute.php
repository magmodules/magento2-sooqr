<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Service\ProductData\AttributeCollector\Data;

class SuperAttribute extends AbstractDataCollector
{

    /**
     * The option labels of every configurable among the given ids, per super attribute.
     *
     * A configurable gets the options of its children that are in the feed. Those children used to
     * be looked for among the given ids as well, which is one batch: a configurable whose children
     * sat in another batch came out with some of its options or none at all, so the same catalog
     * gave a different feed for a different batch size.
     *
     * @param int[] $entityIds the products to collect for
     * @param int $storeId
     * @param int[]|null $feedEntityIds the ids the feed covers, the given ids when left out
     * @return array<int, array<string, string[]>>
     */
    public function execute(array $entityIds = [], int $storeId = 0, ?array $feedEntityIds = null): array
    {
        $result = [];
        $inFeed = array_flip($feedEntityIds ?? $entityIds);
        $select = $this->resource->getConnection()
            ->select()->from(
                ['catalog_product_relation' => $this->resource->getTableName('catalog_product_relation')],
                ['parent_id' => 'catalog_product_relation.parent_id', 'child_id' => 'catalog_product_relation.child_id']
            )->joinLeft(
                ['catalog_product_super_attribute' => $this->resource->getTableName('catalog_product_super_attribute')],
                'catalog_product_super_attribute.product_id = catalog_product_relation.parent_id',
                ['attribute_id']
            )->joinLeft(
                ['eav_attribute' => $this->resource->getTableName('eav_attribute')],
                'eav_attribute.attribute_id = catalog_product_super_attribute.attribute_id',
                ['attribute_code']
            )->joinLeft(
                ['cpe' => $this->resource->getTableName('catalog_product_entity')],
                'cpe.entity_id = catalog_product_relation.child_id',
                []
            )->joinLeft(
                ['catalog_product_entity_int' => $this->resource->getTableName('catalog_product_entity_int')],
                'catalog_product_entity_int.attribute_id = catalog_product_super_attribute.attribute_id'
                . ' AND catalog_product_entity_int.' . $this->linkField . ' = cpe.' . $this->linkField,
                []
            )->joinLeft(
                ['ao' => $this->resource->getTableName('eav_attribute_option')],
                'ao.option_id = catalog_product_entity_int.value',
                []
            )->joinLeft(
                ['aov_default' => $this->resource->getTableName('eav_attribute_option_value')],
                'aov_default.option_id = ao.option_id AND aov_default.store_id = 0',
                []
            )->joinLeft(
                ['aov_store' => $this->resource->getTableName('eav_attribute_option_value')],
                'aov_store.option_id = ao.option_id AND aov_store.store_id = ' . (int)$storeId,
                ['label' => new \Zend_Db_Expr('COALESCE(aov_store.value, aov_default.value)')]
            )->where(
                'catalog_product_relation.parent_id IN (?)',
                $entityIds
            )->order(['catalog_product_relation.parent_id', 'ao.sort_order', 'ao.option_id']);

        $keysData = $this->resource->getConnection()->fetchAll($select);
        foreach ($keysData as $item) {
            if (empty($item['label']) || !$item['attribute_code'] || !isset($inFeed[(int)$item['child_id']])) {
                continue;
            }

            $parentId = $item['parent_id'];
            $attributeCode = 'config_options_' . $item['attribute_code'];
            $value = $item['label'] ?? $item['value'];

            if (!isset($result[$parentId])) {
                $result[$parentId] = [];
            }
            if (!isset($result[$parentId][$attributeCode])) {
                $result[$parentId][$attributeCode] = [];
            }
            if (!in_array($value, $result[$parentId][$attributeCode], true)) {
                $result[$parentId][$attributeCode][] = $value;
            }
        }

        return $result;
    }
}
