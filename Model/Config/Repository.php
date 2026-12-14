<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Model\Config;

use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigRepositoryInterface;
use Magmodules\Sooqr\Model\Config\System\DataRepository;

/**
 * Config repository class
 */
class Repository extends DataRepository implements ConfigRepositoryInterface
{

    /**
     * @inheritDoc
     */
    public function getExtensionVersion(): string
    {
        return 'v' . (string)($this->getComposerData()['version'] ?? '0.0.0');
    }

    /**
     * @inheritDoc
     */
    public function getMagentoVersion(): string
    {
        return $this->metadata->getVersion();
    }

    /**
     * @inheritDoc
     */
    public function isEnabled(): bool
    {
        return $this->isSetFlag(self::XML_PATH_EXTENSION_ENABLE);
    }

    /**
     * @inheritDoc
     */
    public function logDebug(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_DEBUG);
    }

    /**
     * @inheritDoc
     */
    public function getCredentials(?int $storeId = null): array
    {
        return [
            'account_id' => trim($this->getStoreValue(self::XML_PATH_ACCOUNT_ID, $storeId)),
        ];
    }

    /**
     * @inheritDoc
     */
    public function getFeedHeader(int $storeId): array
    {
        return [
            'system' => 'Magento 2',
            'extension' => 'Magmodules_Sooqr',
            'extension_version' => $this->getExtensionVersion(),
            'magento_version' => $this->getMagentoVersion(),
            'base_url' =>  $this->storeManager->getStore($storeId)->getBaseUrl()
        ];
    }

    /**
     * @inheritDoc
     */
    public function getFeedFooter(int $qty): array
    {
        return [
            'products_total' => $qty,
            'date_created' => $this->dateTime->gmtDate()
        ];
    }

    /**
     * @inheritDoc
     */
    public function getCleanupOffset(): int
    {
        return $this->getStoreValue(self::XML_PATH_CLEANUP_OFFSET)
            ? (int)$this->getStoreValue(self::XML_PATH_CLEANUP_OFFSET)
            : 50;
    }
}
