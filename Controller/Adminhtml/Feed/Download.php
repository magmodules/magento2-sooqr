<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Controller\Adminhtml\Feed;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem\Io\File;
use Magmodules\Sooqr\Api\Feed\RepositoryInterface as FeedRepository;

/**
 * Class Download
 */
class Download extends Action implements HttpGetActionInterface
{
    /**
     * Authorization level of a basic admin session
     *
     * @see _isAllowed()
     */
    public const ADMIN_RESOURCE = 'Magmodules_Sooqr::feed';

    public function __construct(
        Context $context,
        private readonly FileFactory $fileFactory,
        private readonly File $ioFilesystem,
        private readonly FeedRepository $feedRepository,
        private readonly RedirectInterface $redirect
    ) {
        parent::__construct($context);
    }

    /**
     * Execute function for download of the feed file.
     */
    public function execute()
    {
        $id = (int)$this->getRequest()->getParam('id');

        try {
            $path = $this->feedRepository->get($id)->getFilename();
            if ($path === null) {
                throw new LocalizedException(__('The file of this feed is no longer available.'));
            }

            $fileInfo = $this->ioFilesystem->getPathInfo($path);
            return $this->fileFactory->create(
                $fileInfo['basename'],
                [
                    'type' => 'filename',
                    'value' => $path
                ]
            );
        } catch (\Exception $exception) {
            $this->messageManager->addErrorMessage(__($exception->getMessage()));

            /** @var Redirect $resultRedirect */
            $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
            $resultRedirect->setUrl($this->redirect->getRefererUrl());
            return $resultRedirect;
        }
    }
}
