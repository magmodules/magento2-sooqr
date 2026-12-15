<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Controller\Adminhtml\Feed;

use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\Auth\Session as AuthSession;
use Magento\Backend\Model\View\Result\Redirect;
use Magento\Backend\Model\View\Result\RedirectFactory;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Message\ManagerInterface as MessageManager;
use Magmodules\Sooqr\Api\Generate\RepositoryInterface as GenerateRepository;
use Magmodules\Sooqr\Api\Log\RepositoryInterface as LogRepository;
use Magmodules\Sooqr\Controller\Adminhtml\Feed\AjaxGenerate;
use Magmodules\Sooqr\Controller\Adminhtml\Feed\Progress as ProgressController;
use Magmodules\Sooqr\Model\Config\Source\FeedType;
use Magmodules\Sooqr\Service\Feed\Progress;
use PHPUnit\Framework\TestCase;

/**
 * The two endpoints behind the Generate action of the feeds table: one runs the feed, the other
 * tells the page how far that run is.
 */
class ProgressControllersTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $params = [];
    private bool $ajax = true;
    /** @var array<string, mixed>|null */
    private ?array $json = null;
    private ?string $redirectedTo = null;
    /** @var string[] */
    private array $events = [];
    /** @var string[] */
    private array $errorLog = [];
    /** @var string[] */
    private array $pageMessages = [];

    protected function setUp(): void
    {
        $this->params = ['store_id' => '1'];
        $this->ajax = true;
        $this->json = null;
        $this->redirectedTo = null;
        $this->events = $this->errorLog = $this->pageMessages = [];
    }

    public function testGeneratingReleasesTheSessionBeforeTheRunAndAnswersWithItsMessage(): void
    {
        $this->ajaxGenerate()->execute();

        self::assertSame(['session released', 'generate 1'], $this->events);
        self::assertSame(['success' => true, 'message' => 'Store ID 1: Feed generated'], $this->json);
    }

    /**
     * The session is released before the run, so a page message written afterwards could be lost
     * to a progress poll that writes the same session. The answer carries the result instead.
     */
    public function testARunLeavesNoPageMessageInTheSession(): void
    {
        $this->ajaxGenerate()->execute();
        $this->ajaxGenerate(new \RuntimeException('not enabled'))->execute();

        self::assertSame([], $this->pageMessages);
    }

    public function testAFailedRunIsLoggedReportedToTheProgressAndAnsweredWithTheReason(): void
    {
        $this->ajaxGenerate(new \RuntimeException('not enabled'))->execute();

        self::assertSame(['success' => false, 'error' => 'not enabled'], $this->json);
        self::assertSame(['Generate: not enabled'], $this->errorLog);
        self::assertContains('progress failed: not enabled', $this->events);
    }

    public function testGeneratingWithoutAStoreViewRunsNothing(): void
    {
        $this->params = [];

        $this->ajaxGenerate()->execute();

        self::assertFalse($this->json['success']);
        self::assertSame([], $this->events);
    }

    public function testAPlainRequestToEitherEndpointIsSentToTheConfiguration(): void
    {
        $this->ajax = false;

        $this->ajaxGenerate()->execute();
        self::assertSame('adminhtml/system_config/edit/section/sooqr_data', $this->redirectedTo);
        self::assertSame([], $this->events);

        $this->redirectedTo = null;
        $this->progressController(null)->execute();
        self::assertSame('adminhtml/system_config/edit/section/sooqr_data', $this->redirectedTo);
    }

    public function testTheProgressOfARunUnderWayIsReportedAsRunning(): void
    {
        $state = ['total' => 200, 'written' => 100, 'done' => false, 'message' => null, 'error' => null];

        $this->progressController($state)->execute();

        self::assertSame(['success' => true, 'running' => true] + $state, $this->json);
    }

    public function testNoRunMeansNotRunning(): void
    {
        $this->progressController(null)->execute();

        self::assertSame(['success' => true, 'running' => false], $this->json);
    }

    private function ajaxGenerate(?\Throwable $failure = null): AjaxGenerate
    {
        $generate = $this->createMock(GenerateRepository::class);
        $generate->method('execute')->willReturnCallback(function (int $storeId) use ($failure): array {
            if ($failure !== null) {
                throw $failure;
            }
            $this->events[] = 'generate ' . $storeId;
            return ['success' => true, 'message' => 'Store ID ' . $storeId . ': Feed generated'];
        });

        $log = $this->createMock(LogRepository::class);
        $log->method('addErrorLog')->willReturnCallback(function (string $type, $data): void {
            $this->errorLog[] = $type . ': ' . $data;
        });

        $progress = $this->createMock(Progress::class);
        $progress->method('fail')->willReturnCallback(function (int $storeId, int $type, string $error): void {
            $this->events[] = 'progress failed: ' . $error;
        });

        $session = $this->createMock(AuthSession::class);
        $session->method('writeClose')->willReturnCallback(function (): void {
            $this->events[] = 'session released';
        });

        return new AjaxGenerate($this->context(), $generate, $log, $progress, $session);
    }

    /**
     * @param array<string, mixed>|null $state
     */
    private function progressController(?array $state): ProgressController
    {
        $progress = $this->createMock(Progress::class);
        $progress->method('get')->with(1, FeedType::FULL)->willReturn($state);

        return new ProgressController($this->context(), $progress);
    }

    private function context(): Context
    {
        $request = $this->createMock(HttpRequest::class);
        $request->method('isXmlHttpRequest')->willReturnCallback(fn (): bool => $this->ajax);
        $request->method('getParam')->willReturnCallback(
            fn (string $key, $default = null) => $this->params[$key] ?? $default
        );

        $json = $this->createMock(Json::class);
        $json->method('setData')->willReturnCallback(function (array $data) use ($json) {
            $this->json = $data;
            return $json;
        });
        $resultFactory = $this->createMock(ResultFactory::class);
        $resultFactory->method('create')->willReturn($json);

        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setPath')->willReturnCallback(function (string $path) use ($redirect) {
            $this->redirectedTo = $path;
            return $redirect;
        });
        $redirectFactory = $this->createMock(RedirectFactory::class);
        $redirectFactory->method('create')->willReturn($redirect);

        $messages = $this->createMock(MessageManager::class);
        foreach (['addSuccessMessage' => 'success', 'addErrorMessage' => 'error'] as $method => $kind) {
            $messages->method($method)->willReturnCallback(function ($message) use ($kind, $messages) {
                $this->pageMessages[] = $kind . ': ' . $message;
                return $messages;
            });
        }

        $context = $this->createMock(Context::class);
        $context->method('getMessageManager')->willReturn($messages);
        $context->method('getRequest')->willReturn($request);
        $context->method('getResultFactory')->willReturn($resultFactory);
        $context->method('getResultRedirectFactory')->willReturn($redirectFactory);

        return $context;
    }
}
