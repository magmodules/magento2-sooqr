<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Block\Adminhtml\Feed\Button;

use Magento\Backend\Block\Widget\Context;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigProvider;

/**
 * "Generate Feeds" on the feed grid: every enabled store view in turn, in the background, with
 * the grid page showing how far each run is.
 */
class GenerateButton implements ButtonProviderInterface
{
    public function __construct(
        private readonly Context $context,
        private readonly ConfigProvider $configProvider,
        private readonly StoreManagerInterface $storeManager
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getButtonData(): array
    {
        return [
            'label' => __('Generate Feeds')->render(),
            'class' => 'generate',
            'on_click' => '',
            'data_attribute' => [
                'mage-init' => [
                    'Magmodules_Sooqr/js/feed-grid-generate' => ['stores' => $this->getStores()],
                ],
            ],
            'sort_order' => 10
        ];
    }

    /**
     * The store views the feed is enabled for, with the two endpoints a run needs.
     *
     * @return array<int, array{id: int, name: string, generateUrl: string, progressUrl: string}>
     */
    private function getStores(): array
    {
        $url = $this->context->getUrlBuilder();

        $stores = [];
        foreach ($this->configProvider->getAllEnabledStoreIds() as $storeId) {
            $stores[] = [
                'id' => $storeId,
                'name' => (string)$this->storeManager->getStore($storeId)->getName(),
                'generateUrl' => $url->getUrl('sooqr/feed/ajaxGenerate', ['store_id' => $storeId]),
                'progressUrl' => $url->getUrl('sooqr/feed/progress', ['store_id' => $storeId]),
            ];
        }

        return $stores;
    }
}
