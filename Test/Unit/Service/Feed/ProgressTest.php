<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Service\Feed;

use Magento\Framework\FlagManager;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magmodules\Sooqr\Service\Feed\Progress;
use PHPUnit\Framework\TestCase;

/**
 * The progress of a feed run lives in the flag table, because the run and the admin poll that reads
 * it are two separate requests. The service has to keep store views and feed types apart, and has to
 * survive a poll that arrives before anything was written.
 */
class ProgressTest extends TestCase
{
    /** Two feed types, as a module numbers them. */
    private const FULL = 1;
    private const PREVIEW = 2;

    /** @var array<string, mixed> */
    private array $storage = [];

    private int $now = 1_700_000_000;

    public function testNothingIsReportedBeforeARunStarts(): void
    {
        self::assertNull($this->progress()->get(1, self::FULL));
    }

    public function testAStartedRunReportsItsTotalAndNoProductsYet(): void
    {
        $progress = $this->progress();
        $progress->start(1, self::FULL, 250);

        self::assertSame(
            ['total' => 250, 'written' => 0, 'done' => false, 'message' => null, 'error' => null],
            $progress->get(1, self::FULL)
        );
    }

    public function testAdvanceRecordsHowFarTheRunIs(): void
    {
        $progress = $this->progress();
        $progress->start(1, self::FULL, 250);
        $progress->advance(1, self::FULL, 100);

        self::assertSame(100, $progress->get(1, self::FULL)['written']);
    }

    public function testAdvanceWithoutAStartIsIgnored(): void
    {
        $progress = $this->progress();
        $progress->advance(1, self::FULL, 100);

        self::assertNull($progress->get(1, self::FULL));
    }

    public function testFinishKeepsTheCountAndCarriesTheResultLine(): void
    {
        $progress = $this->progress();
        $progress->start(1, self::FULL, 250);
        $progress->advance(1, self::FULL, 250);
        $progress->finish(1, self::FULL, 'Feed with 250 products generated');

        $state = $progress->get(1, self::FULL);
        self::assertTrue($state['done']);
        self::assertSame(250, $state['written']);
        self::assertSame('Feed with 250 products generated', $state['message']);
        self::assertNull($state['error']);
    }

    public function testAdvanceAfterFinishDoesNotReopenTheRun(): void
    {
        $progress = $this->progress();
        $progress->start(1, self::FULL, 250);
        $progress->finish(1, self::FULL, 'done');
        $progress->advance(1, self::FULL, 10);

        $state = $progress->get(1, self::FULL);
        self::assertTrue($state['done']);
        self::assertSame(0, $state['written']);
    }

    public function testFailureIsReportedWithItsMessage(): void
    {
        $progress = $this->progress();
        $progress->start(1, self::FULL, 250);
        $progress->fail(1, self::FULL, 'No data found');

        $state = $progress->get(1, self::FULL);
        self::assertTrue($state['done']);
        self::assertSame('No data found', $state['error']);
        self::assertNull($state['message']);
    }

    public function testAFailureWithoutAStartStillReportsItself(): void
    {
        $progress = $this->progress();
        $progress->fail(2, self::PREVIEW, 'Store is not enabled');

        self::assertSame('Store is not enabled', $progress->get(2, self::PREVIEW)['error']);
    }

    public function testStoreViewsAndFeedTypesDoNotShareState(): void
    {
        $progress = $this->progress();
        $progress->start(1, self::FULL, 10);
        $progress->start(1, self::PREVIEW, 20);
        $progress->start(2, self::FULL, 30);

        self::assertSame(10, $progress->get(1, self::FULL)['total']);
        self::assertSame(20, $progress->get(1, self::PREVIEW)['total']);
        self::assertSame(30, $progress->get(2, self::FULL)['total']);
    }

    public function testClearRemovesTheRecord(): void
    {
        $progress = $this->progress();
        $progress->start(1, self::FULL, 10);
        $progress->clear(1, self::FULL);

        self::assertNull($progress->get(1, self::FULL));
    }

    public function testARecordLeftBehindExpiresAfterTheLifetime(): void
    {
        $progress = $this->progress();
        $progress->start(1, self::FULL, 250);

        $this->now += Progress::LIFETIME;
        self::assertNotNull($progress->get(1, self::FULL), 'still there at the lifetime');

        $this->now += 1;
        self::assertNull($progress->get(1, self::FULL), 'gone once it is older');
    }

    public function testEveryUpdateKeepsTheRecordAlive(): void
    {
        $progress = $this->progress();
        $progress->start(1, self::FULL, 250);

        $this->now += Progress::LIFETIME;
        $progress->advance(1, self::FULL, 100);
        $this->now += Progress::LIFETIME;

        self::assertSame(100, $progress->get(1, self::FULL)['written']);
    }

    private function progress(): Progress
    {
        $this->storage = [];

        $flags = $this->createMock(FlagManager::class);
        $flags->method('saveFlag')->willReturnCallback(
            function (string $code, $value): bool {
                // The flag table stores JSON: what comes back is what JSON makes of it.
                $this->storage[$code] = json_decode((string)json_encode($value), true);

                return true;
            }
        );
        $flags->method('getFlagData')->willReturnCallback(
            fn (string $code) => $this->storage[$code] ?? null
        );
        $flags->method('deleteFlag')->willReturnCallback(
            function (string $code): bool {
                unset($this->storage[$code]);

                return true;
            }
        );

        $dateTime = $this->createMock(DateTime::class);
        $dateTime->method('gmtTimestamp')->willReturnCallback(fn (): int => $this->now);

        return new Progress($flags, $dateTime);
    }
}
