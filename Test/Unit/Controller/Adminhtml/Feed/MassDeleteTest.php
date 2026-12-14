<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Controller\Adminhtml\Feed;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface as MessageManager;
use Magento\Ui\Component\MassAction\Filter;
use Magmodules\Sooqr\Api\Feed\RepositoryInterface as FeedRepository;
use Magmodules\Sooqr\Controller\Adminhtml\Feed\MassDelete;
use Magmodules\Sooqr\Model\Feed\Collection;
use Magmodules\Sooqr\Model\Feed\CollectionFactory;
use Magmodules\Sooqr\Model\Feed\DataModel;
use PHPUnit\Framework\TestCase;

/**
 * Mass delete removes what the grid says was selected. The selection is the grid filter's to
 * work out: reading "selected" from the request took "Select All" - which sends no ids - for the
 * whole table, also with rows excluded or a filter on the grid.
 */
class MassDeleteTest extends TestCase
{
    /** @var int[] */
    private array $deleted = [];
    /** @var string[] */
    private array $messages = [];
    private int $collectionsBuiltByTheController = 0;

    protected function setUp(): void
    {
        $this->deleted = $this->messages = [];
        $this->collectionsBuiltByTheController = 0;
    }

    public function testOnlyTheFeedsTheGridFilterHandsBackAreDeleted(): void
    {
        $this->controller([12, 14])->execute();

        self::assertSame([12, 14], $this->deleted);
        self::assertSame(['success: Successfully deleted 2 feed(s).'], $this->messages);
        self::assertSame(1, $this->collectionsBuiltByTheController, 'the one collection handed to the filter');
    }

    public function testAFeedThatCannotBeDeletedIsReportedAndTheOthersStillGo(): void
    {
        $this->controller([12, 13, 14], failOn: 13)->execute();

        self::assertSame([12, 14], $this->deleted);
        self::assertSame(
            ['error: Error deleting feed ID 13: file is locked', 'success: Successfully deleted 2 feed(s).'],
            $this->messages
        );
    }

    public function testARequestThatSelectsNothingIsAnsweredWithTheFiltersMessage(): void
    {
        $this->controller([], refuse: true)->execute();

        self::assertSame([], $this->deleted);
        self::assertSame(['error: An item needs to be selected. Select and try again.'], $this->messages);
    }

    /**
     * @param int[] $selected
     */
    private function controller(array $selected, ?int $failOn = null, bool $refuse = false): MassDelete
    {
        $messages = $this->createMock(MessageManager::class);
        foreach (['addErrorMessage' => 'error', 'addSuccessMessage' => 'success'] as $method => $kind) {
            $messages->method($method)->willReturnCallback(function ($message) use ($kind, $messages) {
                $this->messages[] = $kind . ': ' . $message;
                return $messages;
            });
        }

        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setPath')->willReturnSelf();
        $resultFactory = $this->createMock(ResultFactory::class);
        $resultFactory->method('create')->willReturn($redirect);

        $context = $this->createMock(Context::class);
        $context->method('getMessageManager')->willReturn($messages);
        $context->method('getResultFactory')->willReturn($resultFactory);

        $feeds = array_map(function (int $id): DataModel {
            $feed = $this->createMock(DataModel::class);
            $feed->method('getId')->willReturn($id);
            return $feed;
        }, $selected);
        $filtered = $this->createMock(Collection::class);
        $filtered->method('getIterator')->willReturn(new \ArrayIterator($feeds));

        $collectionFactory = $this->createMock(CollectionFactory::class);
        $collectionFactory->method('create')->willReturnCallback(function () {
            $this->collectionsBuiltByTheController++;
            return $this->createMock(Collection::class);
        });

        $filter = $this->createMock(Filter::class);
        if ($refuse) {
            $filter->method('getCollection')->willThrowException(
                new LocalizedException(__('An item needs to be selected. Select and try again.'))
            );
        } else {
            $filter->method('getCollection')->willReturn($filtered);
        }

        $repository = $this->createMock(FeedRepository::class);
        $repository->method('deleteById')->willReturnCallback(function (int $id) use ($failOn): bool {
            if ($id === $failOn) {
                throw new \RuntimeException('file is locked');
            }
            $this->deleted[] = $id;
            return true;
        });

        return new MassDelete($context, $filter, $collectionFactory, $repository);
    }
}
