<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Cron;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use Magento\Framework\Filesystem\Driver\File;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Sooqr\Api\Log\RepositoryInterface as LogRepository;
use Magmodules\Sooqr\Cron\Cleanup;
use PHPUnit\Framework\TestCase;

/**
 * The cleanup finds the files of finished runs through their feed records. A run that was cut off
 * saves no record, so its file has to be found on disk: by its age, and only in the data directory.
 */
class CleanupUnrecordedFilesTest extends TestCase
{
    private const OFFSET = 10;

    private string $media = '';

    protected function setUp(): void
    {
        $this->media = sys_get_temp_dir() . '/sooqr-cleanup-' . uniqid('', true);
        mkdir($this->media . '/sooqr/data', 0777, true);
    }

    protected function tearDown(): void
    {
        foreach (['/sooqr/data/*', '/sooqr/*'] as $pattern) {
            foreach (glob($this->media . $pattern) ?: [] as $file) {
                is_file($file) ? unlink($file) : rmdir($file);
            }
        }
        rmdir($this->media . '/sooqr');
        rmdir($this->media);
    }

    public function testAnOldFileWithoutARecordIsRemoved(): void
    {
        $old = $this->file('data/feed-1700000000.xml', self::OFFSET + 1);

        $this->cleanup()->execute();

        self::assertFileDoesNotExist($old);
    }

    public function testAFileYoungerThanTheOffsetStays(): void
    {
        $recent = $this->file('data/feed-1700000001.xml', self::OFFSET - 1);

        $this->cleanup()->execute();

        self::assertFileExists($recent);
    }

    public function testTheLiveFeedAndOtherFilesAreLeftAlone(): void
    {
        $live = $this->file('feed.xml', self::OFFSET + 30);
        $other = $this->file('data/notes.txt', self::OFFSET + 30);

        $this->cleanup()->execute();

        self::assertFileExists($live);
        self::assertFileExists($other);
    }

    public function testARecordedFileAndAnUnrecordedOneAreBothRemoved(): void
    {
        $recorded = $this->file('data/feed-1700000002.xml', self::OFFSET + 2);
        $unrecorded = $this->file('data/feed-1700000003.xml', self::OFFSET + 2);

        $this->cleanup(['feed-1700000002'])->execute();

        self::assertFileDoesNotExist($recorded);
        self::assertFileDoesNotExist($unrecorded);
    }

    public function testAMissingDataDirectoryIsNotAnError(): void
    {
        rmdir($this->media . '/sooqr/data');

        $this->cleanup()->execute();

        self::assertDirectoryDoesNotExist($this->media . '/sooqr/data');
        mkdir($this->media . '/sooqr/data');
    }

    private function file(string $name, int $daysOld): string
    {
        $path = $this->media . '/sooqr/' . $name;
        file_put_contents($path, '<rss/>');
        touch($path, time() - $daysOld * 86400);

        return $path;
    }

    /**
     * @param string[] $recorded filenames the feed table still names
     */
    private function cleanup(array $recorded = []): Cleanup
    {
        $config = $this->createMock(ConfigProvider::class);
        $config->method('getCleanupOffset')->willReturn(self::OFFSET);

        $select = $this->createMock(Select::class);
        $select->method('from')->willReturnSelf();
        $select->method('where')->willReturnSelf();

        $connection = $this->createMock(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchCol')->willReturn($recorded);
        $connection->method('delete')->willReturn(count($recorded));

        $resource = $this->createMock(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getTableName')->willReturnArgument(0);

        $directoryList = $this->createMock(DirectoryList::class);
        $directoryList->method('getPath')->willReturn($this->media);

        return new Cleanup(
            $config,
            new File(),
            $this->createMock(LogRepository::class),
            $resource,
            $directoryList
        );
    }
}
