<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Controller\Adminhtml\Feed;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultFactory;
use Magmodules\Sooqr\Api\Feed\RepositoryInterface as FeedRepository;
use Magmodules\Sooqr\Model\Feed\CollectionFactory;
use Magmodules\Sooqr\Model\Feed\Collection as FeedCollection;

/**
 * Mass Delete Feed Controller
 */
class MassDelete extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magmodules_Sooqr::feed';

    public function __construct(
        Action\Context $context,
        private readonly Filter $filter,
        private readonly CollectionFactory $collectionFactory,
        private readonly FeedRepository $feedRepository
    ) {
        parent::__construct($context);
    }

    /**
     * Execute function to mass delete Google Shopping feeds in admin.
     *
     * @return Redirect
     * @throws LocalizedException
     */
    public function execute(): Redirect
    {
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        try {
            $feeds = $this->getCollection();
        } catch (LocalizedException $exception) {
            // The grid's filter refuses a request that selects nothing.
            $this->messageManager->addErrorMessage($exception->getMessage());

            return $resultRedirect->setPath('*/*/');
        }

        $deletedCount = 0;
        foreach ($feeds as $feed) {
            try {
                $this->feedRepository->deleteById((int)$feed->getId());
                $deletedCount++;
            } catch (\Exception $e) {
                $this->messageManager->addErrorMessage(
                    __('Error deleting feed ID %1: %2', $feed->getId(), $e->getMessage())
                );
            }
        }

        if ($deletedCount > 0) {
            $this->messageManager->addSuccessMessage(__('Successfully deleted %1 feed(s).', $deletedCount));
        }

        return $resultRedirect->setPath('*/*/');
    }

    /**
     * The feeds the grid's mass action applies to.
     *
     * Read through the grid's own filter, which knows "selected", "excluded" and the filters that
     * were on the grid. Without a "selected" parameter - which is what "Select All" sends - the
     * whole table used to come back, also when rows were excluded or the grid was filtered.
     *
     * @return FeedCollection
     * @throws LocalizedException
     */
    private function getCollection(): FeedCollection
    {
        /** @var FeedCollection $collection */
        $collection = $this->filter->getCollection($this->collectionFactory->create());

        return $collection;
    }
}
