<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Controller\Adminhtml\Feed;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magmodules\Sooqr\Model\Config\Source\FeedType;
use Magmodules\Sooqr\Service\Feed\Progress as FeedProgress;

/**
 * Reports how far a running feed generation is, for the progress bar on the configuration page.
 */
class Progress extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magmodules_Sooqr::feed';

    public function __construct(
        Action\Context $context,
        private readonly FeedProgress $progress
    ) {
        parent::__construct($context);
    }

    /**
     * @return ResultInterface
     */
    public function execute(): ResultInterface
    {
        $request = $this->getRequest();
        $result = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        if (!$request instanceof HttpRequest || !$request->isXmlHttpRequest()) {
            return $this->resultRedirectFactory->create()
                ->setPath('adminhtml/system_config/edit/section/sooqr_data');
        }

        $storeId = (int)$request->getParam('store_id');
        $state = $storeId > 0 ? $this->progress->get($storeId, FeedType::FULL) : null;

        if ($state === null) {
            return $result->setData(['success' => true, 'running' => false]);
        }

        return $result->setData(['success' => true, 'running' => !$state['done']] + $state);
    }
}
