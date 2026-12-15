<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Model\Config\Source;

use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Framework\Api\SearchCriteria;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Category Source Option Source model
 */
class CmsPages implements OptionSourceInterface
{
    public function __construct(
        private readonly Http $request,
        private readonly PageRepositoryInterface $pageRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder
    ) {
    }

    /**
     * @return array
     * @throws LocalizedException
     */
    public function toOptionArray(): array
    {
        $options = [];

        $searchCriteria = $this->getSearchCriteria();
        $result = $this->pageRepository->getList($searchCriteria);

        foreach ($result->getItems() as $page) {
            $options[] = [
                'value' => $page->getId(),
                'label' => $page->getTitle() . ' (' . $page->getIdentifier() . ')'
            ];
        }

        return $options;
    }

    /**
     * @return SearchCriteria
     */
    private function getSearchCriteria(): SearchCriteria
    {
        $searchCriteria = $this->searchCriteriaBuilder;
        $storeId = $this->request->getParam('store');
        if ($storeId > 0) {
            $searchCriteria->addFilter('store_id', [$storeId, 0], 'in');
        }

        return $searchCriteria->create();
    }
}
