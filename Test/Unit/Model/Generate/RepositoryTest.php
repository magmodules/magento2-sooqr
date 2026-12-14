<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Model\Generate;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Filesystem\Io\File as IoFile;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magmodules\Sooqr\Api\Cms\RepositoryInterface as CmsRepository;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Sooqr\Api\Feed\Data\DataInterface as FeedData;
use Magmodules\Sooqr\Api\Feed\RepositoryInterface as FeedRepository;
use Magmodules\Sooqr\Api\ProductData\RepositoryInterface as ProductDataRepository;
use Magmodules\Sooqr\Model\Config\Source\FeedExecBy;
use Magmodules\Sooqr\Model\Config\Source\FeedType;
use Magmodules\Sooqr\Model\Generate\Repository;
use Magmodules\Sooqr\Service\Feed\Create as FeedService;
use Magmodules\Sooqr\Service\Feed\Progress;
use PHPUnit\Framework\TestCase;

/**
 * One run of the feed: what is written where, what is published, what the grid and the progress
 * of the run are told, and what happens when the run breaks halfway.
 */
class RepositoryTest extends TestCase
{
    /** @var array<int, array<string, mixed>> */
    private array $written = [];
    /** @var array<int, array{0: string, 1: string}> */
    private array $copied = [];
    /** @var array<int, array<int, mixed>> */
    private array $progress = [];
    /** @var array<string, mixed> */
    private array $saved = [];
    /** @var string[] */
    private array $deleted = [];
    private bool $enabled = true;
    private ?\Throwable $writerFails = null;

    protected function setUp(): void
    {
        $this->written = $this->copied = $this->progress = $this->saved = $this->deleted = [];
        $this->enabled = true;
        $this->writerFails = null;
    }

    public function testAFullRunWritesProductsThenCmsPagesAndPublishesTheFile(): void
    {
        $result = $this->repository()->execute(1, FeedType::FULL, FeedExecBy::CLI);

        self::assertTrue($result['success']);
        self::assertStringStartsWith('Store ID 1: Feed generated in', $result['message']);
        self::assertMatchesRegularExpression('#^/media/sooqr/data/sooqr-1-\d+\.xml$#', $result['path']);
        self::assertSame(
            [['sqr:id' => 5], ['sqr:id' => 6], ['sqr:content_type' => 'cms', 'sqr:id' => 'home']],
            $this->written
        );
        self::assertSame([[$result['path'], '/media/sooqr/sooqr-1.xml']], $this->copied);
    }

    public function testTheRunIsRecordedForTheFeedGrid(): void
    {
        $this->repository()->execute(1, FeedType::FULL, FeedExecBy::CRON);

        self::assertSame(1, $this->saved['store_id']);
        self::assertSame(FeedType::FULL, $this->saved['type']);
        self::assertSame(FeedExecBy::CRON, $this->saved['executed_by']);
        self::assertMatchesRegularExpression('/^sooqr-1-\d+$/', $this->saved['filename']);
        self::assertTrue($this->saved['products']);
        self::assertTrue($this->saved['categories']);
        self::assertTrue($this->saved['cms_pages']);
    }

    public function testAPreviewWritesProductsOnlyToAFileOfItsOwnAndPublishesNothing(): void
    {
        $result = $this->repository()->execute(1, FeedType::PREVIEW);

        self::assertStringContainsString('sooqr-1-preview-', $result['path']);
        self::assertSame([['sqr:id' => 5], ['sqr:id' => 6]], $this->written);
        self::assertSame([], $this->copied);
        self::assertFalse($this->saved['cms_pages']);
    }

    public function testTheProgressOfTheRunIsClearedStartedAdvancedAndFinished(): void
    {
        $this->repository()->execute(1);

        self::assertSame(
            ['clear', 'start', 'advance', 'finish'],
            array_column($this->progress, 0)
        );
        self::assertSame(['start', 1, FeedType::FULL, 2], $this->progress[1], 'the run announces its products');
        self::assertSame(['advance', 1, FeedType::FULL, 3], $this->progress[2]);
    }

    public function testAStoreViewTheFeedIsNotEnabledForIsRefusedBeforeAnythingIsWritten(): void
    {
        $this->enabled = false;

        try {
            $this->repository()->execute(4);
            self::fail('expected the run to be refused');
        } catch (LocalizedException $exception) {
            self::assertStringContainsString('is not enabled', $exception->getMessage());
        }

        self::assertSame([], $this->written);
        self::assertSame([], $this->progress);
    }

    public function testARunThatBreaksReportsWhyToTheProgressAndPublishesNothing(): void
    {
        $this->writerFails = new \RuntimeException('disk full');

        try {
            $this->repository()->execute(1);
            self::fail('expected the failure to surface');
        } catch (\RuntimeException $exception) {
            self::assertSame('disk full', $exception->getMessage());
        }

        self::assertSame(['fail', 1, FeedType::FULL, 'disk full'], end($this->progress));
        self::assertSame([], $this->copied);
        self::assertSame([], $this->saved);
        // No record will name the half-written file; the run removes it itself.
        self::assertCount(1, $this->deleted);
        self::assertStringStartsWith('/media/sooqr/data/sooqr-1-', $this->deleted[0]);
    }

    private function repository(): Repository
    {
        $config = $this->createMock(ConfigProvider::class);
        $config->method('isDataEnabled')->willReturnCallback(fn (): bool => $this->enabled);
        $config->method('getFilename')->willReturnCallback(static fn (?int $storeId): string => 'sooqr-' . $storeId . '.xml');
        $config->method('getFeedHeader')->willReturn(['system' => 'Magento 2']);

        $dateTime = $this->createMock(DateTime::class);
        $dateTime->method('gmtDate')->willReturn('2026-11-20 12:00:00');

        $writer = $this->createMock(FeedService::class);
        $writer->method('execute')->willReturnCallback(
            function (array $header, iterable $items, string $path, ?callable $onProgress): int {
                if ($this->writerFails !== null) {
                    throw $this->writerFails;
                }
                foreach ($items as $item) {
                    $this->written[] = $item;
                }
                if ($onProgress !== null) {
                    $onProgress(count($this->written));
                }

                return count($this->written);
            }
        );

        $products = $this->createMock(ProductDataRepository::class);
        $products->method('getProductDataGenerator')->willReturnCallback(
            static function (int $storeId, ?callable $onStart): \Generator {
                if ($onStart !== null) {
                    $onStart(2);
                }
                yield 5 => ['sqr:id' => 5];
                yield 6 => ['sqr:id' => 6];
            }
        );

        $directoryList = $this->createMock(DirectoryList::class);
        $directoryList->method('getPath')->willReturn('/media');

        $cms = $this->createMock(CmsRepository::class);
        $cms->method('getCmsPages')->willReturn([['sqr:content_type' => 'cms', 'sqr:id' => 'home']]);

        $feed = $this->createMock(FeedData::class);
        foreach ([
            'setStoreId' => 'store_id', 'setExecutionTime' => 'execution_time', 'setResult' => 'result',
            'setStartedAt' => 'started_at', 'setFinishedAt' => 'finished_at', 'setType' => 'type',
            'setExecutedBy' => 'executed_by', 'setFilename' => 'filename', 'setProducts' => 'products',
            'setCategories' => 'categories', 'setCmsPages' => 'cms_pages',
        ] as $setter => $key) {
            $feed->method($setter)->willReturnCallback(function ($value) use ($key, $feed, &$pending) {
                $pending[$key] = $value;
                return $feed;
            });
        }
        $pending = [];
        $feedRepository = $this->createMock(FeedRepository::class);
        $feedRepository->method('create')->willReturn($feed);
        $feedRepository->method('save')->willReturnCallback(function (FeedData $entity) use (&$pending) {
            $this->saved = $pending;
            return $entity;
        });

        $file = $this->createMock(File::class);
        $file->method('isExists')->willReturn(true);
        $file->method('deleteFile')->willReturnCallback(function (string $path): bool {
            $this->deleted[] = $path;
            return true;
        });
        $file->method('copy')->willReturnCallback(function (string $from, string $to): bool {
            $this->copied[] = [$from, $to];
            return true;
        });

        $ioFile = $this->createMock(IoFile::class);
        $ioFile->method('getPathInfo')->willReturnCallback(static fn (string $path): array => pathinfo($path));

        $progress = $this->createMock(Progress::class);
        foreach (['clear', 'start', 'advance', 'finish', 'fail'] as $method) {
            $progress->method($method)->willReturnCallback(function (...$arguments) use ($method): void {
                $this->progress[] = $method === 'finish'
                    ? [$method]
                    : array_merge([$method], $arguments);
            });
        }

        return new Repository(
            $config,
            $dateTime,
            $writer,
            $products,
            $directoryList,
            $cms,
            $feedRepository,
            $file,
            $ioFile,
            $progress
        );
    }
}
