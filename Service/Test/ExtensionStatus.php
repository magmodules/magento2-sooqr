<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Service\Test;

use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigRepository;

/**
 * Self-test: Check if extension is enabled
 */
class ExtensionStatus
{
    public const TYPE = 'extension_status';
    public const TEST = 'Check if the extension is enabled in the configuration';
    public const VISIBLE = true;
    public const SUCCESS_MSG = 'Extension enabled';
    public const FAILED_MSG = 'Extension disabled, please enable it!';

    public function __construct(
        private readonly ConfigRepository $configRepository
    ) {
    }

    /**
     * Execute extension status test
     *
     * @return array
     */
    public function execute(): array
    {
        $isEnabled = $this->configRepository->isEnabled();

        return [
            'type' => self::TYPE,
            'test' => self::TEST,
            'visible' => self::VISIBLE,
            'result_msg' => $isEnabled ? self::SUCCESS_MSG : self::FAILED_MSG,
            'result_code' => $isEnabled ? 'success' : 'failed',
        ];
    }
}
