<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Cron;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Filesystem\Driver\File;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Sooqr\Api\Log\RepositoryInterface as LogRepository;

/**
 * Cleanup generation cron
 */
class Cleanup
{
    public function __construct(
        private readonly ConfigProvider $configProvider,
        private readonly File $file,
        private readonly LogRepository $logger,
        private readonly ResourceConnection $resourceConnection,
        private readonly DirectoryList $directoryList
    ) {
    }

    /**
     * Execute function for cleanup feed files by cron.
     */
    public function execute()
    {
        $offset = $this->configProvider->getCleanupOffset();

        $this->removeFiles($offset);
        $this->removeEntries($offset + 14);
    }

    /**
     * Remove generated XML files older than offset
     *
     * @param $offset
     * @return void
     */
    private function removeFiles($offset)
    {
        $connection = $this->resourceConnection->getConnection();
        $filesToDelete = $this->getFilesToDelete($connection, $offset);

        $path = $this->directoryList->getPath(DirectoryList::MEDIA) . '/sooqr/data/';

        foreach ($filesToDelete as $filename) {
            $this->deleteFile($path, $filename);
        }

        $this->clearFileReferencesInDatabase($connection, $offset);
        $this->removeUnrecordedFiles($path, $offset);
    }

    /**
     * Remove the files in the data directory that are older than the offset, whoever wrote them.
     *
     * The records name the files of the runs that finished. A run that was cut off (a timeout, the
     * memory limit, a killed process) leaves a file without a record, which the lookup above cannot
     * find, and an hourly cron that keeps failing filled the disk that way.
     *
     * @param string $path
     * @param int $offset
     * @return void
     */
    private function removeUnrecordedFiles(string $path, int $offset): void
    {
        $before = strtotime(sprintf('-%d days', $offset)) ?: time();

        try {
            if (!$this->file->isDirectory($path)) {
                return;
            }

            foreach ($this->file->readDirectory($path) as $filename) {
                if (str_ends_with($filename, '.xml') && $this->file->isFile($filename)
                    && (int)$this->file->stat($filename)['mtime'] < $before
                ) {
                    $this->file->deleteFile($filename);
                }
            }
        } catch (FileSystemException $exception) {
            $this->logger->addDebugLog('cleanupFiles', $exception->getMessage());
        }
    }

    /**
     * Clear file references in the database for outdated entries.
     *
     * @param AdapterInterface $connection
     * @param int $offset
     * @return void
     */
    private function clearFileReferencesInDatabase(AdapterInterface $connection, int $offset): void
    {
        $connection->update(
            $this->resourceConnection->getTableName('sooqr_feed'),
            ['filename' => null],
            ['created_at < ?' => $this->getPastDate($offset)]
        );
    }

    /**
     * Delete a file and log any errors.
     *
     * @param string $path
     * @param string $filename
     * @return void
     */
    private function deleteFile(string $path, string $filename): void
    {
        try {
            $filename = $path . $filename . '.xml';
            if ($this->file->isExists($filename)) {
                $this->file->deleteFile($filename);
            }
        } catch (FileSystemException $exception) {
            $this->logger->addDebugLog('cleanupFiles', $exception->getMessage());
        }
    }

    /**
     * Get files to delete based on the offset.
     *
     * @param AdapterInterface $connection
     * @param int $offset
     * @return array
     */
    private function getFilesToDelete(AdapterInterface $connection, int $offset): array
    {
        $tableName = $this->resourceConnection->getTableName('sooqr_feed');

        return $connection->fetchCol(
            $connection->select()
                ->from($tableName, ['filename'])
                ->where('created_at < ?', $this->getPastDate($offset))
                ->where('filename IS NOT NULL')
        );
    }

    /**
     * Remove database entries from 'sooqr_feed' table older than offset + 14-days
     *
     * @param $offset
     * @return void
     */
    private function removeEntries($offset)
    {
        $connection = $this->resourceConnection->getConnection();
        $connection->delete(
            $this->resourceConnection->getTableName('sooqr_feed'),
            ['created_at < ?' => $this->getPastDate($offset)]
        );
    }

    /**
     * The moment the given number of days ago, the way the database stores it.
     *
     * In 24 hours: written with a 12 hour clock, every afternoon run compared against a moment
     * twelve hours too early.
     *
     * @param int $offset
     * @return string
     */
    private function getPastDate(int $offset): string
    {
        return date('Y-m-d H:i:s', time() - $offset * 86400);
    }
}
