<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Controller\Adminhtml\VersionCheck;

use Magento\Backend\App\Action;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Serialize\Serializer\Json as JsonSerializer;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigRepository;

/**
 * AJAX controller to check latest extension version
 */
class Index extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'Magmodules_Sooqr::config_sooqr_general';

    public function __construct(
        Action\Context $context,
        private readonly JsonFactory $resultJsonFactory,
        private readonly ConfigRepository $configRepository,
        private readonly JsonSerializer $json,
        private readonly File $file
    ) {
        parent::__construct($context);
    }

    /**
     * @return Json
     */
    public function execute(): Json
    {
        $resultJson = $this->resultJsonFactory->create();
        $current = $latest = $this->stripPrefix($this->configRepository->getExtensionVersion());
        $changeLog = [];

        $versions = $this->getVersions();
        if ($versions !== []) {
            $latest = $this->stripPrefix((string)array_key_first($versions));
            foreach ($versions as $version => $changes) {
                if (version_compare($this->stripPrefix((string)$version), $current) === 0) {
                    break;
                }
                $changeLog[] = [
                    $version => is_array($changes) ? ($changes['changelog'] ?? '') : ''
                ];
            }
        }

        $data = [
            'current_version' => 'v' . $current,
            'last_version' => 'v' . $latest,
            'changelog' => $changeLog,
        ];

        return $resultJson->setData(['result' => $data]);
    }

    /**
     * The released versions, newest first, or an empty list when the version host cannot be read.
     *
     * @return array
     */
    private function getVersions(): array
    {
        try {
            $data = $this->json->unserialize(
                $this->file->fileGetContents(
                    sprintf('https://version.magmodules.eu/%s.json', ConfigRepository::EXTENSION_CODE)
                )
            );
        } catch (\Throwable $e) {
            return [];
        }

        return is_array($data) ? $data : [];
    }

    /**
     * @param string $version
     * @return string
     */
    private function stripPrefix(string $version): string
    {
        return (string)preg_replace('/^v/', '', $version);
    }
}
