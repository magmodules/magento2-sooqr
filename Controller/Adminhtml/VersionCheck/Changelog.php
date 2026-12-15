<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Controller\Adminhtml\VersionCheck;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Serialize\Serializer\Json as JsonSerializer;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigRepository;
use Magmodules\Sooqr\Api\Log\RepositoryInterface as LogRepository;

/**
 * AJAX controller for extension changelog
 */
class Changelog extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Magmodules_Sooqr::config_sooqr_general';

    public function __construct(
        Action\Context $context,
        private readonly JsonFactory $resultJsonFactory,
        private readonly JsonSerializer $json,
        private readonly File $file,
        private readonly LogRepository $logRepository
    ) {
        parent::__construct($context);
    }

    /**
     * The changelog of every released version, or an empty list when the version host cannot be read.
     *
     * @return Json
     */
    public function execute(): Json
    {
        $resultJson = $this->resultJsonFactory->create();

        try {
            $data = $this->json->unserialize($this->getVersions());
        } catch (\Throwable $e) {
            $this->logRepository->addErrorLog('VersionCheck changelog', $e->getMessage());
            $data = [];
        }

        return $resultJson->setData(is_array($data) ? $data : []);
    }

    /**
     * @return string
     */
    private function getVersions(): string
    {
        return $this->file->fileGetContents(
            sprintf('https://version.magmodules.eu/%s.json', ConfigRepository::EXTENSION_CODE)
        );
    }
}
