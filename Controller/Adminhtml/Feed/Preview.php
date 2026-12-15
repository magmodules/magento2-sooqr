<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Controller\Adminhtml\Feed;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Filesystem\Driver\File as DriverFile;
use Magmodules\Sooqr\Api\Generate\RepositoryInterface as GenerateFeedRepository;
use Magmodules\Sooqr\Api\Log\RepositoryInterface as LogRepository;
use Magmodules\Sooqr\Model\Config\Source\FeedType;

/**
 * Feed preview controller
 */
class Preview extends Action implements HttpGetActionInterface
{
    /**
     * Authorization level of a basic admin session
     *
     * @see _isAllowed()
     */
    public const ADMIN_RESOURCE = 'Magmodules_Sooqr::feed';

    public function __construct(
        Action\Context $context,
        private readonly LogRepository $logRepository,
        private readonly GenerateFeedRepository $generateGenerateFeedRepository,
        private readonly DriverFile $driver,
        private readonly RedirectInterface $redirect
    ) {
        parent::__construct($context);
    }

    /**
     * Execute function for preview of the Sooqr feed in admin.
     */
    public function execute()
    {
        try {
            $result = $this->generateGenerateFeedRepository->execute(
                (int)$this->getRequest()->getParam('store_id'),
                FeedType::PREVIEW
            );
            /** @var Raw $resultRaw */
            $resultRaw = $this->resultFactory->create(ResultFactory::TYPE_RAW);
            $resultRaw->setHeader('Content-Type', 'text/xml');
            return $resultRaw->setContents($this->driver->fileGetContents($result['path']));
        } catch (\Exception $e) {
            $this->logRepository->addErrorLog('Generate', $e->getMessage());
            $this->messageManager->addErrorMessage(__($e->getMessage()));
        }

        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $resultRedirect->setUrl($this->redirect->getRefererUrl());
        return $resultRedirect;
    }
}
