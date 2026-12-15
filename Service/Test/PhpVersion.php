<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Service\Test;

use Magento\Framework\Filesystem\Driver\File as FileDriver;
use Magento\Framework\Module\Dir;
use Magento\Framework\Module\Dir\Reader as ModuleDirReader;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Self-test: Check PHP version compatibility
 */
class PhpVersion
{
    public const TYPE = 'php_test';
    public const TEST = 'Check if current PHP version is supported for this module version';
    public const VISIBLE = true;
    public const SUCCESS_MSG = 'Version match';
    public const FAILED_MSG = 'Minimum required PHP version: %s, current version is %s!';
    public const DEFAULT_EXPECTED = '8.1';
    public const SUPPORT_LINK = 'https://www.magmodules.eu/help/magento2/minimum-server-php-requirements.html';

    public function __construct(
        private readonly ModuleDirReader $moduleDirReader,
        private readonly Json $json,
        private readonly FileDriver $fileDriver
    ) {
    }

    /**
     * Execute PHP version test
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

        $expected = $this->getExpectedPhpVersion();

        if (version_compare(PHP_VERSION, $expected, '>=')) {
            $result['result_msg'] = self::SUCCESS_MSG;
            $result['result_code'] = 'success';
        } else {
            $result['result_msg'] = sprintf(self::FAILED_MSG, $expected, PHP_VERSION);
            $result['result_code'] = 'failed';
            $result['support_link'] = self::SUPPORT_LINK;
        }

        return $result;
    }

    /**
     * Read minimum PHP version from composer.json, fallback to DEFAULT_EXPECTED
     *
     * @return string
     */
    private function getExpectedPhpVersion(): string
    {
        try {
            $moduleDir = $this->moduleDirReader->getModuleDir(Dir::MODULE_ETC_DIR, 'Magmodules_Sooqr');
            $composerFile = dirname($moduleDir) . '/composer.json';

            if ($this->fileDriver->isExists($composerFile)) {
                $composerData = $this->json->unserialize($this->fileDriver->fileGetContents($composerFile));
                $phpConstraint = is_array($composerData) ? ($composerData['require']['php'] ?? null) : null;
                if (is_string($phpConstraint) && preg_match('/(\d+\.\d+)/', $phpConstraint, $matches)) {
                    return $matches[1];
                }
            }
        } catch (\Throwable) {
            // Fall through to default
        }

        return self::DEFAULT_EXPECTED;
    }
}
