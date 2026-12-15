<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Block\Adminhtml\System\Config\Form\Table;

use Magento\Backend\Block\Template\Context;
use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Sooqr\Api\Log\RepositoryInterface as LogRepository;

/**
 * The feed of every store view, with the actions to generate and preview it.
 */
class Feeds extends Field
{
    public const PREVIEW_URL = 'sooqr/feed/preview';
    public const GRID_URL = 'sooqr/feed/index';
    public const GENERATE_URL = 'sooqr/feed/ajaxGenerate';
    public const PROGRESS_URL = 'sooqr/feed/progress';

    /**
     * @var string
     */
    protected $_template = 'Magmodules_Sooqr::system/config/fieldset/table/feeds.phtml';

    /**
     * @param Context $context
     * @param ConfigProvider $configProvider
     * @param StoreManagerInterface $storeManager
     * @param LogRepository $logRepository
     * @param array<string, mixed> $data
     */
    public function __construct(
        Context $context,
        private readonly ConfigProvider $configProvider,
        private readonly StoreManagerInterface $storeManager,
        private readonly LogRepository $logRepository,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * @inheritDoc
     */
    public function getCacheLifetime()
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function render(AbstractElement $element)
    {
        $element->addClass('magmodules');

        return $this->toHtml();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getStoreData(): array
    {
        $feedData = [];
        foreach ($this->storeManager->getStores() as $store) {
            $storeId = (int)$store->getId();
            try {
                $feedData[$storeId] = [
                    'store_id' => $storeId,
                    'code' => $store->getCode(),
                    'name' => $store->getName(),
                    'enabled' => $this->configProvider->isDataEnabled($storeId),
                    'full_url' => $this->getFeedUrl($storeId),
                    'preview_url' => $this->getUrl(self::PREVIEW_URL, ['store_id' => $storeId]),
                    'grid_url' => $this->getUrl(self::GRID_URL),
                    'generate_url' => $this->getUrl(self::GENERATE_URL, ['store_id' => $storeId]),
                    'progress_url' => $this->getUrl(self::PROGRESS_URL, ['store_id' => $storeId]),
                ];
            } catch (\Throwable $exception) {
                $this->logRepository->addErrorLog('Feeds', $exception->getMessage());
                continue;
            }
        }

        return $feedData;
    }

    /**
     * @param int $storeId
     * @return string
     * @throws NoSuchEntityException
     */
    private function getFeedUrl(int $storeId): string
    {
        $store = $this->storeManager->getStore($storeId);

        return sprintf(
            '%ssooqr/%s',
            $store instanceof Store ? $store->getBaseUrl(UrlInterface::URL_TYPE_MEDIA) : '',
            $this->configProvider->getFilename($storeId)
        );
    }
}
