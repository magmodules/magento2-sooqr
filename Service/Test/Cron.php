<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Service\Test;

use Magento\Cron\Model\ResourceModel\Schedule\CollectionFactory as ScheduleCollectionFactory;

/**
 * Self-test: Check if cron is enabled and running
 */
class Cron
{
    public const TYPE = 'cron_test';
    public const TEST = 'Check if cron is enabled and running';
    public const VISIBLE = true;
    public const SUCCESS_MSG = 'Cron last ran at %s';
    public const FAILED_MSG = 'No active Magento cron found in the last hour!';
    public const CRON_DELAY = 3600;
    public const SUPPORT_LINK = 'https://www.magmodules.eu/help/magento2/cronjob-setup.html';

    public function __construct(
        private readonly ScheduleCollectionFactory $scheduleCollectionFactory
    ) {
    }

    /**
     * Execute cron status test
     *
     * @return array
     */
    public function execute(): array
    {
        $result = [
            'type' => self::TYPE,
            'test' => self::TEST,
            'visible' => self::VISIBLE,
        ];

        $collection = $this->scheduleCollectionFactory->create()
            ->addFieldToSelect('scheduled_at')
            ->addFieldToFilter('status', 'success')
            ->setOrder('scheduled_at', 'DESC')
            ->setPageSize(1);

        $scheduledAt = $collection->getSize() > 0
            ? $collection->getFirstItem()->getScheduledAt()
            : null;

        if ($scheduledAt !== null && (time() - strtotime($scheduledAt)) < self::CRON_DELAY) {
            $result['result_msg'] = sprintf(self::SUCCESS_MSG, $scheduledAt);
            $result['result_code'] = 'success';
        } else {
            $result['result_msg'] = self::FAILED_MSG;
            $result['result_code'] = 'failed';
            $result['support_link'] = self::SUPPORT_LINK;
        }

        return $result;
    }
}
