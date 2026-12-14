<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Controller\Adminhtml\Feed;

use Magento\Backend\App\Action;
use Magento\Backend\Model\Auth\Session as AuthSession;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magmodules\Sooqr\Api\Generate\RepositoryInterface as GenerateRepository;
use Magmodules\Sooqr\Api\Log\RepositoryInterface as LogRepository;
use Magmodules\Sooqr\Model\Config\Source\FeedExecBy;
use Magmodules\Sooqr\Model\Config\Source\FeedType;
use Magmodules\Sooqr\Service\Feed\Progress as FeedProgress;

/**
 * Generates the feed of one store view from the configuration page without leaving it, so the
 * page can poll Feed\Progress and show how far the run is.
 */
class AjaxGenerate extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magmodules_Sooqr::feed';

    public function __construct(
        Action\Context $context,
        private readonly GenerateRepository $generateRepository,
        private readonly LogRepository $logRepository,
        private readonly FeedProgress $progress,
        private readonly AuthSession $authSession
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
        if ($storeId <= 0) {
            return $result->setData([
                'success' => false,
                'error' => (string)__('Select a store view to generate the feed for.'),
            ]);
        }

        // The run holds this worker for minutes. Without releasing the session the progress polls
        // from the same browser would queue up behind it and the bar would never move.
        $this->authSession->writeClose();

        try {
            $generated = $this->generateRepository->execute($storeId, FeedType::FULL, FeedExecBy::MANUAL);
        } catch (\Throwable $exception) {
            $this->logRepository->addErrorLog('Generate', $exception->getMessage());
            $this->progress->fail($storeId, FeedType::FULL, $exception->getMessage());

            return $result->setData([
                'success' => false,
                'error' => $exception->getMessage(),
            ]);
        }

        // No page message: the session was released above, and a message written into it now
        // races the progress polls that write the same session. Both callers show the result
        // from this answer themselves.
        return $result->setData([
            'success' => true,
            'message' => (string)($generated['message'] ?? ''),
        ]);
    }
}
