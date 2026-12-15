<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Model\Config\System;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ProductMetadataInterface;
use Magento\Framework\Component\ComponentRegistrarInterface;
use Magento\Framework\Filesystem\Driver\File as FileDriver;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigRepositoryInterface;

/**
 * Base config repository class
 */
class BaseConfigRepository
{
    private ?array $composerData = null;

    public function __construct(
        protected StoreManagerInterface $storeManager,
        protected ScopeConfigInterface $scopeConfig,
        protected Json $json,
        protected ProductMetadataInterface $metadata,
        protected DateTime $dateTime,
        protected ComponentRegistrarInterface $componentRegistrar,
        protected FileDriver $fileDriver
    ) {
    }

    /**
     * The given store view or the current one, or null when the shop has no stores yet.
     *
     * Configuration is read while setup:install is still creating the websites and stores. Asking
     * the store manager a second time there is fatal: WebsiteRepository caches the empty result for
     * the rest of the process, so the website setup:install creates moments later is never seen.
     *
     * @param int|null $storeId
     * @return StoreInterface|null
     */
    public function getStore(?int $storeId = null): ?StoreInterface
    {
        try {
            return $storeId ? $this->storeManager->getStore($storeId) : $this->storeManager->getStore();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * The store id to read configuration for, or null when no store exists.
     *
     * @return int|null
     */
    private function currentStoreId(): ?int
    {
        $store = $this->getStore();

        return $store === null ? null : (int)$store->getId();
    }

    /**
     * Get Configuration data
     *
     * @param string $path
     * @param int|null $storeId
     * @param string|null $scope
     *
     * @return string
     */
    protected function getStoreValue(
        string $path,
        ?int $storeId = null,
        ?string $scope = null
    ): string {
        $storeId = $storeId ?: $this->currentStoreId();
        if ($storeId === null) {
            return (string)$this->scopeConfig->getValue($path, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        }

        $scope = $scope ?? ScopeInterface::SCOPE_STORE;
        return (string)$this->scopeConfig->getValue($path, $scope, $storeId);
    }

    /**
     * Retrieve config value array by path, storeId and scope
     *
     * @param string $path
     * @param int|null $storeId
     * @param string|null $scope
     * @return array
     */
    protected function getStoreValueArray(string $path, ?int $storeId = null, ?string $scope = null): array
    {
        if (!$value = $this->getStoreValue($path, (int)$storeId, $scope)) {
            return [];
        }

        try {
            $result = $this->json->unserialize($value);
        } catch (\Throwable $e) {
            return [];
        }

        return is_array($result) ? $result : [];
    }

    /**
     * Get config value flag
     *
     * @param string $path
     * @param int|null $storeId
     * @param string|null $scope
     *
     * @return bool
     */
    protected function isSetFlag(string $path, ?int $storeId = null, ?string $scope = null): bool
    {
        $storeId = $storeId ?: $this->currentStoreId();
        if ($storeId === null) {
            return $this->scopeConfig->isSetFlag($path, ScopeConfigInterface::SCOPE_TYPE_DEFAULT);
        }

        return $this->scopeConfig->isSetFlag($path, $scope ?: ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * The module's own composer.json, read once per request.
     *
     * @return array
     */
    protected function getComposerData(): array
    {
        if ($this->composerData !== null) {
            return $this->composerData;
        }

        $this->composerData = [];

        $path = $this->componentRegistrar->getPath('module', ConfigRepositoryInterface::EXTENSION_CODE);
        if (!$path) {
            return $this->composerData;
        }

        try {
            $filePath = $path . '/composer.json';
            if ($this->fileDriver->isExists($filePath)) {
                $data = $this->json->unserialize($this->fileDriver->fileGetContents($filePath));
                $this->composerData = is_array($data) ? $data : [];
            }
        } catch (\Throwable $e) {
            $this->composerData = [];
        }

        return $this->composerData;
    }
}
