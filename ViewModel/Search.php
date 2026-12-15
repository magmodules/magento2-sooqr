<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\ViewModel;

use Magento\Framework\Locale\Resolver;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigProvider;

/**
 * Provides search data for search.phtml
 */
class Search implements ArgumentInterface
{
    public const SOOQR_SCRIPT_URL = 'static.spotlersearch.com/sooqr.js';
    public const SOOQR_CUSTOM_SCRIPT_URL = 'static.spotlersearch.com/custom/%s/snippet.js';
    public const SOOQR_INSIGHTS_URL = 'spotlersearchanalytics.com/insights.js';

    public function __construct(
        private readonly ConfigProvider $configProvider,
        private readonly Resolver $localeResolver
    ) {
    }

    /**
     * Check if Sooqr Search is enabled.
     *
     * @return bool
     */
    public function isSearchEnabled(): bool
    {
        return $this->configProvider->isSearchEnabled();
    }

    /**
     * Check if ajax based AddToCart is enabled.
     *
     * @return bool
     */
    public function isAjaxAddToCartEnabled(): bool
    {
        return $this->configProvider->isAjaxAddToCartEnabled();
    }

    /**
     * @return string
     */
    public function getSooqrOptions(): string
    {
        $options = [
            'account' => $this->configProvider->getCredentials()['account_id'],
            'fieldId' => ['search', 'search_mobile', 'search_sticky', 'search_sticky_mobile']
        ];

        if ($parent = $this->configProvider->getParent()) {
            $options['containerParent'] = $parent;
        }

        if ($version = $this->configProvider->getDesignVersion()) {
            $options['version'] = $version;
        }

        $options += $this->getCustomJs();
        // Printed inside a <script>: a value carrying "</script>" or "<!--" must not reach the page as
        // markup, whoever set it in the configuration.
        return (string)json_encode($options, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR);
    }

    /**
     * @return string
     */
    public function getSooqrLanguage(): string
    {
        return $this->localeResolver->getLocale();
    }

    /**
     * @return array
     */
    public function getCustomJs(): array
    {
        return $this->configProvider->getCustomJs();
    }

    /**
     * @return bool
     */
    public function isTrackingEnabled(): bool
    {
        return $this->configProvider->statisticsEnabled();
    }

    /**
     * @return string
     */
    public function getSooqrScriptUri(): string
    {
        if ($this->getLoaderType() == 'custom') {
            return sprintf(
                self::SOOQR_CUSTOM_SCRIPT_URL,
                $this->getCleanAccountId()
            );
        }

        return static::SOOQR_SCRIPT_URL;
    }

    /**
     * @return string
     */
    public function getSooqrInsightsUri(): string
    {
        return static::SOOQR_INSIGHTS_URL;
    }

    /**
     * @return string
     */
    public function getLoaderType(): string
    {
        return $this->configProvider->getLoaderType();
    }

    /**
     * @return ?int
     */
    private function getCleanAccountId(): ?int
    {
        $accountId = trim((string)$this->configProvider->getCredentials()['account_id']);
        if ($accountId && preg_match('/-(.*?)-/', $accountId, $match) == 1) {
            return (int)$match[1];
        }

        return null;
    }
}
