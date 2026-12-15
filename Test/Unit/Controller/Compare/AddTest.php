<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Controller\Compare;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Helper\Product\Compare as CompareHelper;
use Magento\Catalog\Model\Product;
use Magento\Catalog\Model\Product\Compare\ItemFactory;
use Magento\Catalog\Model\Product\Compare\ListCompare;
use Magento\Catalog\Model\ResourceModel\Product\Compare\Item\CollectionFactory;
use Magento\Catalog\Model\Session as CatalogSession;
use Magento\Catalog\ViewModel\Product\Checker\AddToCompareAvailability;
use Magento\Customer\Model\ResourceModel\Visitor as VisitorResource;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Customer\Model\Visitor;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magento\Framework\Escaper;
use Magento\Framework\Event\ManagerInterface as EventManager;
use Magento\Framework\Message\ManagerInterface as MessageManager;
use Magento\Framework\Session\Generic as SessionGeneric;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Result\PageFactory;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Sooqr\Controller\Compare\Add;
use Magmodules\Sooqr\Service\Frontend\FormKeyCheck;
use PHPUnit\Framework\TestCase;

/**
 * The compare link of the search results is a GET. Magento keeps a comparison under a visitor
 * record that it only creates on a request that is not a GET, so a guest who came straight from
 * the search results had none and the product was dropped without a word.
 */
class AddTest extends TestCase
{
    private ?int $visitorId = null;
    private bool $loggedIn = false;
    private bool $enabled = true;
    private bool $formKeyValid = true;
    /** @var string[] */
    private array $events = [];

    protected function setUp(): void
    {
        $this->visitorId = null;
        $this->loggedIn = false;
        $this->enabled = true;
        $this->formKeyValid = true;
        $this->events = [];
    }

    public function testAGuestWithoutAVisitorRecordGetsOneAndTheProductIsAdded(): void
    {
        $this->controller()->execute();

        self::assertSame(
            ['visitor saved', 'visitor_init', 'visitor kept in session', 'added 5', 'catalog_product_compare_add_product'],
            $this->events
        );
    }

    public function testAGuestWhoAlreadyHasAVisitorRecordKeepsIt(): void
    {
        $this->visitorId = 77;

        $this->controller()->execute();

        self::assertSame(['added 5', 'catalog_product_compare_add_product'], $this->events);
    }

    public function testACustomerNeedsNoVisitorRecord(): void
    {
        $this->loggedIn = true;

        $this->controller()->execute();

        self::assertSame(['added 5', 'catalog_product_compare_add_product'], $this->events);
    }

    public function testWithTheLinkSwitchedOffNothingIsCreatedOrAdded(): void
    {
        $this->enabled = false;

        $this->controller()->execute();

        self::assertSame(['error: Controller disabled in admin'], $this->events);
    }

    public function testARequestWithoutAValidFormKeyCreatesAndAddsNothing(): void
    {
        $this->formKeyValid = false;

        $this->controller()->execute();

        self::assertSame(['error: Invalid Form Key. Please refresh the page.'], $this->events);
    }

    private function controller(): Add
    {
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->willReturnCallback(static fn (string $key) => $key === 'product' ? '5' : null);

        $eventManager = $this->createMock(EventManager::class);
        $eventManager->method('dispatch')->willReturnCallback(function (string $event): void {
            $this->events[] = $event;
        });

        $messages = $this->createMock(MessageManager::class);
        $messages->method('addErrorMessage')->willReturnCallback(function ($message) use ($messages) {
            $this->events[] = 'error: ' . $message;
            return $messages;
        });

        $redirect = $this->createMock(Redirect::class);
        $redirect->method('setRefererOrBaseUrl')->willReturnSelf();
        $redirectFactory = $this->createMock(RedirectFactory::class);
        $redirectFactory->method('create')->willReturn($redirect);

        $context = $this->createMock(Context::class);
        $context->method('getRequest')->willReturn($request);
        $context->method('getEventManager')->willReturn($eventManager);
        $context->method('getMessageManager')->willReturn($messages);
        $context->method('getResultRedirectFactory')->willReturn($redirectFactory);
        $context->method('getUrl')->willReturn($this->createMock(UrlInterface::class));

        $visitor = $this->createMock(Visitor::class);
        $visitor->method('getId')->willReturnCallback(fn () => $this->visitorId);
        $visitor->method('getData')->willReturn(['visitor_id' => 91]);

        $visitorResource = $this->createMock(VisitorResource::class);
        $visitorResource->method('save')->willReturnCallback(function () use ($visitorResource) {
            $this->visitorId = 91;
            $this->events[] = 'visitor saved';
            return $visitorResource;
        });

        // The session answers set*() through __call, which a mock can only take over as a whole.
        $session = $this->createMock(SessionGeneric::class);
        $session->method('getSessionId')->willReturn('abc');
        $session->method('__call')->willReturnCallback(function (string $method) {
            if ($method === 'setVisitorData') {
                $this->events[] = 'visitor kept in session';
            }
            return null;
        });

        $customerSession = $this->createMock(CustomerSession::class);
        $customerSession->method('isLoggedIn')->willReturnCallback(fn (): bool => $this->loggedIn);

        $product = $this->createMock(Product::class);
        $product->method('getName')->willReturn('Joust Duffle Bag');
        $products = $this->createMock(ProductRepositoryInterface::class);
        $products->method('getById')->willReturn($product);

        $list = $this->createMock(ListCompare::class);
        $list->method('addProduct')->willReturnCallback(function () use ($list) {
            $this->events[] = 'added 5';
            return $list;
        });

        $store = $this->createMock(StoreInterface::class);
        $store->method('getId')->willReturn(1);
        $storeManager = $this->createMock(StoreManagerInterface::class);
        $storeManager->method('getStore')->willReturn($store);

        $config = $this->createMock(ConfigProvider::class);
        $config->method('addToCompareController')->willReturnCallback(fn (): bool => $this->enabled);

        $formKeyCheck = $this->createMock(FormKeyCheck::class);
        $formKeyCheck->method('isAllowed')->willReturnCallback(fn (): bool => $this->formKeyValid);

        $available = $this->createMock(AddToCompareAvailability::class);
        $available->method('isAvailableForCompare')->willReturn(true);

        $escaper = $this->createMock(Escaper::class);
        $escaper->method('escapeHtml')->willReturnArgument(0);

        return new Add(
            $context,
            $this->createMock(ItemFactory::class),
            $this->createMock(CollectionFactory::class),
            $customerSession,
            $visitor,
            $list,
            $this->createMock(CatalogSession::class),
            $storeManager,
            $this->createMock(Validator::class),
            $this->createMock(PageFactory::class),
            $products,
            $escaper,
            $config,
            $this->createMock(CompareHelper::class),
            $session,
            $visitorResource,
            $formKeyCheck,
            $available
        );
    }
}
