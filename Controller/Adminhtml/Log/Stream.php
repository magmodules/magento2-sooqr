<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Controller\Adminhtml\Log;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magmodules\Sooqr\Api\Log\RepositoryInterface as LogRepository;

/**
 * AJAX controller to serve debug/error log entries
 */
class Stream extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Magmodules_Sooqr::config_sooqr_general';

    public function __construct(
        Action\Context $context,
        private readonly JsonFactory $resultJsonFactory,
        private readonly LogRepository $logRepository
    ) {
        parent::__construct($context);
    }

    /**
     * @return Json
     */
    public function execute(): Json
    {
        $resultJson = $this->resultJsonFactory->create();
        $type = $this->getRequest()->getParam('type') === 'error' ? 'error' : 'debug';
        $logFilePath = $this->logRepository->getLogFilePath($type);

        if ($logFilePath && $result = $this->logRepository->getLogEntriesAsArray($logFilePath)) {
            $result = ['result' => $result];
        } else {
            $result = __('Log is empty');
        }

        return $resultJson->setData($result);
    }
}
