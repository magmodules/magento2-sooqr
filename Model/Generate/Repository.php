<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Model\Generate;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Filesystem\Io\File as IoFile;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magmodules\Sooqr\Api\Cms\RepositoryInterface as CmsRepository;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Sooqr\Api\Feed\RepositoryInterface as FeedRepository;
use Magmodules\Sooqr\Api\Generate\RepositoryInterface as GenerateRepository;
use Magmodules\Sooqr\Api\ProductData\RepositoryInterface as ProductDataRepository;
use Magmodules\Sooqr\Model\Config\Source\FeedExecBy;
use Magmodules\Sooqr\Model\Config\Source\FeedType;
use Magmodules\Sooqr\Service\Feed\Create as FeedService;
use Magmodules\Sooqr\Service\Feed\Progress as FeedProgress;

/**
 * Generates the feed of a store view and records the run.
 */
class Repository implements GenerateRepository
{

    public function __construct(
        private readonly ConfigProvider $configProvider,
        private readonly DateTime $datetime,
        private readonly FeedService $feedService,
        private readonly ProductDataRepository $productDataRepository,
        private readonly DirectoryList $directoryList,
        private readonly CmsRepository $cmsRepository,
        private readonly FeedRepository $feedRepository,
        private readonly File $file,
        private readonly IoFile $ioFile,
        private readonly FeedProgress $progress
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(int $storeId, int $type = FeedType::FULL, int $executedBy = FeedExecBy::MANUAL): array
    {
        $timeStart = microtime(true);
        $start = $this->datetime->gmtDate();

        if (!$this->configProvider->isDataEnabled($storeId)) {
            throw new LocalizedException(
                __('Product Feed (or module) for this store ID (%1) is not enabled.', $storeId)
            );
        }

        $this->progress->clear($storeId, $type);

        try {
            // Written under a name of its own and copied over the published file afterwards, so
            // Sooqr never downloads a feed that is still being written.
            $filePath = $this->getFilePath($type, $storeId, true);
            $this->feedService->execute(
                $this->configProvider->getFeedHeader($storeId),
                $this->getItems($storeId, $type),
                $filePath,
                function (int $written) use ($storeId, $type): void {
                    $this->progress->advance($storeId, $type, $written);
                }
            );

            if ($type === FeedType::FULL) {
                $this->file->copy($filePath, $this->getFilePath($type, $storeId));
            }
        } catch (\Throwable $exception) {
            $this->progress->fail($storeId, $type, $exception->getMessage());
            // No record will name this half-written file, so nothing else would ever remove it.
            $this->removeFile($filePath ?? null);
            throw $exception;
        }

        $resultMsg = sprintf(
            'Feed generated in %s on %s (%s)',
            $this->getTimeUsage($timeStart),
            $this->datetime->gmtDate(),
            FeedType::TYPES[$type]
        );

        $feed = $this->feedRepository->create();
        $feed->setStoreId($storeId)
            ->setExecutionTime((int)round((microtime(true) - $timeStart)))
            ->setResult($resultMsg)
            ->setStartedAt($start)
            ->setFinishedAt($this->datetime->gmtDate())
            ->setType($type)
            ->setExecutedBy($executedBy)
            ->setFilename((string)$this->ioFile->getPathInfo($filePath)['filename'])
            ->setProducts(true)
            ->setCategories($type !== FeedType::PREVIEW)
            ->setCmsPages($type !== FeedType::PREVIEW);

        $this->feedRepository->save($feed);

        $message = sprintf('Store ID %s: %s', $storeId, $resultMsg);
        $this->progress->finish($storeId, $type, $message);

        return [
            'success' => true,
            'message' => $message,
            'path' => $filePath
        ];
    }

    /**
     * Everything the feed carries, one item at a time: the products, and for a full feed the CMS
     * pages after them.
     *
     * @param int $storeId
     * @param int $type
     * @return \Generator<int, array<string, mixed>>
     */
    private function getItems(int $storeId, int $type): \Generator
    {
        $products = $this->productDataRepository->getProductDataGenerator(
            $storeId,
            function (int $total) use ($storeId, $type): void {
                $this->progress->start($storeId, $type, $total);
            },
            $type
        );

        foreach ($products as $product) {
            yield $product;
        }

        if ($type === FeedType::PREVIEW) {
            return;
        }

        foreach ($this->cmsRepository->getCmsPages($storeId) as $page) {
            yield $page;
        }
    }

    /**
     * @param int $type
     * @param int $storeId
     * @param bool $addTimeStamp
     * @return string
     * @throws FileSystemException
     */
    private function getFilePath(int $type, int $storeId = 0, bool $addTimeStamp = false): string
    {
        $fileName = $this->configProvider->getFilename($storeId);

        if ($type === FeedType::PREVIEW) {
            $fileName = str_replace('.xml', '-preview.xml', $fileName);
        }

        $fileName = $addTimeStamp
            ? str_replace('.xml', '-' . time() . '.xml', $fileName)
            : $fileName;

        return sprintf(
            $addTimeStamp ? '%s/sooqr/data/%s' : '%s/sooqr/%s',
            $this->directoryList->getPath(DirectoryList::MEDIA),
            $fileName
        );
    }

    /**
     * @param float $timeStart
     * @return string
     */
    private function getTimeUsage(float $timeStart): string
    {
        $time = round((microtime(true) - $timeStart));
        if ($time > 120) {
            return round($time / 60, 1) . ' ' . __('minute(s)')->render();
        }

        return $time . ' ' . __('second(s)')->render();
    }

    /**
     * @param string|null $filePath
     * @return void
     */
    private function removeFile(?string $filePath): void
    {
        if ($filePath === null) {
            return;
        }

        try {
            if ($this->file->isExists($filePath)) {
                $this->file->deleteFile($filePath);
            }
        } catch (FileSystemException) {
            // The run has failed already; the cleanup cron takes what is left once it is old enough.
            return;
        }
    }
}
