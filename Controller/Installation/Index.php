<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Controller\Installation;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigProvider;

/**
 * The installation check: the store views that send a feed, with the module version they run. The
 * Magento version stays out of this public answer.
 */
class Index implements HttpGetActionInterface
{
    public function __construct(
        private readonly ConfigProvider $configProvider,
        private readonly JsonFactory $resultJsonFactory
    ) {
    }

    /**
     * @return Json
     */
    public function execute(): Json
    {
        $result = $this->resultJsonFactory->create();
        return $result->setData($this->getData());
    }

    /**
     * @return array<string, array<int, array<string, string|null>>>
     */
    private function getData(): array
    {
        $json = [];
        foreach ($this->configProvider->getAllEnabledStoreIds() as $sId) {
            $store = $this->configProvider->getStore($sId);
            $json['feeds'][$sId] = [
                'name' => $store?->getName(),
                'extension' => 'Magmodules_Sooqr',
                'extension_version' => $this->configProvider->getExtensionVersion(),
            ];
        }

        return $json;
    }
}
