<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Model\Feed;

use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magmodules\Sooqr\Api\Feed\Data\DataInterface;
use Magmodules\Sooqr\Api\Feed\Data\DataInterfaceFactory;
use Magmodules\Sooqr\Api\Feed\Data\SearchResultsInterface;
use Magmodules\Sooqr\Api\Feed\Data\SearchResultsInterfaceFactory;
use Magmodules\Sooqr\Api\Feed\RepositoryInterface;

/**
 * Feed Repository class
 */
class Repository implements RepositoryInterface
{
    public function __construct(
        private readonly SearchResultsInterfaceFactory $searchResultFactory,
        private readonly CollectionFactory $collectionFactory,
        private readonly ResourceModel $resource,
        private readonly DataInterfaceFactory $dataFactory
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getList(SearchCriteriaInterface $searchCriteria): SearchResultsInterface
    {
        $collection = $this->collectionFactory->create();
        /** @var DataInterface[] $items */
        $items = $collection->getItems();

        return $this->searchResultFactory->create()
            ->setSearchCriteria($searchCriteria)
            ->setItems($items)
            ->setTotalCount($collection->getSize());
    }

    /**
     * @inheritDoc
     */
    public function create(): DataInterface
    {
        return $this->dataFactory->create();
    }

    /**
     * @inheritDoc
     */
    public function deleteById(int $entityId): bool
    {
        $entity = $this->get((int)$entityId);
        return $this->delete($entity);
    }

    /**
     * @inheritDoc
     */
    public function get(int $entityId): DataInterface
    {
        if (!$entityId) {
            $exceptionMsg = static::INPUT_EXCEPTION;
            throw new InputException(__($exceptionMsg));
        } elseif (!$this->resource->isExists($entityId)) {
            $exceptionMsg = self::NO_SUCH_ENTITY_EXCEPTION;
            throw new NoSuchEntityException(__($exceptionMsg, $entityId));
        }
        /** @var DataModel $feed */
        $feed = $this->dataFactory->create();
        $this->resource->load($feed, $entityId);

        return $feed;
    }

    /**
     * @inheritDoc
     */
    public function delete(DataInterface $entity): bool
    {
        try {
            if (!$entity instanceof DataModel) {
                throw new \InvalidArgumentException('The feed is not a model this repository can delete.');
            }
            $this->resource->delete($entity);
        } catch (\Throwable $exception) {
            $exceptionMsg = self::COULD_NOT_DELETE_EXCEPTION;
            throw new CouldNotDeleteException(__(
                $exceptionMsg,
                $exception->getMessage()
            ));
        }
        return true;
    }

    /**
     * @inheritDoc
     */
    public function save(
        DataInterface $entity
    ): DataInterface {
        try {
            if (!$entity instanceof DataModel) {
                throw new \InvalidArgumentException('The feed is not a model this repository can save.');
            }
            $this->resource->save($entity);
        } catch (\Throwable $exception) {
            $exceptionMsg = self::COULD_NOT_SAVE_EXCEPTION;
            throw new CouldNotSaveException(__(
                $exceptionMsg,
                $exception->getMessage()
            ));
        }
        return $entity;
    }
}
