<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Ui\Component\Listing\Column\Feed;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;

/**
 * Feed log action class
 */
class Actions extends Column
{
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        private readonly UrlInterface $urlBuilder,
        array $components = [],
        array $data = []
    ) {
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * Prepare Data Source
     *
     * @param array $dataSource
     * *
     * @return array
     */
    public function prepareDataSource(array $dataSource)
    {
        if (isset($dataSource['data']['items'])) {
            foreach ($dataSource['data']['items'] as &$item) {
                if ($item['filename']) {
                    $item[$this->getData('name')]['view'] = [
                        'href' => $this->getDownloadUrl((int)$item['entity_id']),
                        'label' => __('Download')->render(),
                        'hidden' => false,
                    ];
                }
            }
        }

        return $dataSource;
    }

    /**
     * @param int $id
     * @return string
     */
    private function getDownloadUrl(int $id): string
    {
        return $this->urlBuilder->getUrl('sooqr/feed/download', ['id' => $id]);
    }
}
