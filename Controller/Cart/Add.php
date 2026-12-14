<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Controller\Cart;

use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Checkout\Model\Cart;
use Magento\Checkout\Model\Session;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Data\Form\FormKey;
use Magento\Framework\Escaper;
use Magento\Framework\Event\ManagerInterface as EventManagerInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\ManagerInterface as MessageManagerInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Sooqr\Api\Log\RepositoryInterface as LogRepository;
use Magmodules\Sooqr\Service\Frontend\FormKeyCheck;

/**
 * Class Add
 */
class Add implements HttpGetActionInterface
{
    private readonly RedirectInterface $redirect;

    public function __construct(
        private readonly FormKey $formKey,
        private readonly Cart $cart,
        private readonly ProductRepositoryInterface $productRepository,
        RedirectInterface $redirectInterface,
        private readonly StoreManagerInterface $storeManager,
        private readonly ConfigProvider $configProvider,
        private readonly Session $checkoutSession,
        private readonly ScopeConfigInterface $scopeConfig,
        private readonly Escaper $escaper,
        private readonly LogRepository $logger,
        private readonly MessageManagerInterface $messageManager,
        private readonly RequestInterface $request,
        private readonly EventManagerInterface $eventManager,
        private readonly ResponseInterface $response,
        private readonly RedirectFactory $resultRedirectFactory,
        private readonly UrlInterface $url,
        private readonly FormKeyCheck $formKeyCheck
    ) {
        $this->redirect = $redirectInterface;
    }

    /**
     * Add product to cart
     *
     * @return Redirect
     * @throws NoSuchEntityException
     */
    public function execute(): Redirect
    {
        if (!$this->configProvider->addToCartController()) {
            return $this->refuse((string)__('Controller disabled in admin'));
        }

        if (!$this->formKeyCheck->isAllowed($this->request, 'cart')) {
            return $this->refuse((string)__('Invalid Form Key. Please refresh the page.'));
        }

        try {
            $product = $this->initProduct();
            $params = [
                'form_key' => $this->formKey->getFormKey(),
                'product' => $product->getId(),
                'qty' => $this->request->getParam('qty', 1) ?: 1,
            ];
            $this->cart->addProduct($product, $params);
            $this->cart->save();

            $this->eventManager->dispatch(
                'checkout_cart_add_product_complete',
                ['product' => $product, 'request' => $this->request, 'response' => $this->response]
            );

            if (!$this->cart->getQuote()->getHasError()) {
                $message = __(
                    'You added %1 to your shopping cart.',
                    $product->getName()
                );
                $this->messageManager->addSuccessMessage($message);
                return $this->goBack($this->getCartUrl());
            }
            return $this->goBack();
        } catch (LocalizedException $e) {
            if ($this->checkoutSession->getUseNotice(true)) {
                $this->messageManager->addNoticeMessage(
                    $this->escaper->escapeHtml($e->getMessage())
                );
            } else {
                $messages = array_unique(explode("\n", $e->getMessage()));
                foreach ($messages as $message) {
                    $this->messageManager->addErrorMessage(
                        $this->escaper->escapeHtml($message)
                    );
                }
            }
            if (!$url = $this->checkoutSession->getRedirectUrl(true)) {
                $url = $this->redirect->getRedirectUrl($this->getCartUrl());
            }
            return $this->goBack((string)$url);
        } catch (\Exception $e) {
            $this->messageManager->addExceptionMessage(
                $e,
                (string)__('We can\'t add this item to your shopping cart right now.')
            );
            $this->logger->addErrorLog('addProductToCart', $e->getMessage());
            return $this->goBack();
        }
    }

    /**
     * Back to the page the link was used on, with the reason. Not through goBack(): with a return_url
     * that clears every message, and the visitor saw nothing happen and no reason why.
     *
     * @param string $message
     * @return Redirect
     */
    private function refuse(string $message): Redirect
    {
        $this->messageManager->addErrorMessage($message);

        return $this->resultRedirectFactory->create()->setUrl($this->redirect->getRefererUrl());
    }

    /**
     * @param string|null $backUrl
     * @return Redirect
     * @throws NoSuchEntityException
     */
    private function goBack(?string $backUrl = null): Redirect
    {
        $resultRedirect = $this->resultRedirectFactory->create();

        if ($backUrl || $backUrl = $this->getBackUrl($this->redirect->getRefererUrl())) {
            $resultRedirect->setUrl($backUrl);
        }

        return $resultRedirect;
    }

    /**
     * Get resolved back url
     *
     * @param string|null $defaultUrl
     * @return string|null
     * @throws NoSuchEntityException
     */
    private function getBackUrl(?string $defaultUrl = null): ?string
    {
        $returnUrl = (string)$this->request->getParam('return_url');
        if ($returnUrl && $this->isInternalUrl($returnUrl)) {
            $this->messageManager->getMessages()->clear();
            return $returnUrl;
        }

        if ($this->shouldRedirectToCart() || $this->request->getParam('in_cart')) {
            if ($this->request->getActionName() == 'add' && !$this->request->getParam('in_cart')) {
                $this->checkoutSession->setContinueShoppingUrl($this->redirect->getRefererUrl());
            }
            return $this->url->getUrl('checkout/cart');
        }

        return $defaultUrl;
    }

    /**
     * Check if URL corresponds store
     *
     * @param string $url
     * @return bool
     * @throws NoSuchEntityException
     */
    private function isInternalUrl($url)
    {
        if (strpos($url, 'http') === false) {
            return false;
        }

        /**
         * Url must start from base secure or base unsecure url
         */
        /** @var Store $store */
        $store = $this->storeManager->getStore();
        $unsecure = strpos($url, (string) $store->getBaseUrl()) === 0;
        $secure = strpos($url, (string) $store->getBaseUrl(UrlInterface::URL_TYPE_LINK, true)) === 0;
        return $unsecure || $secure;
    }

    /**
     * Initialize product instance from request data
     *
     * @return Product
     * @throws NoSuchEntityException
     */
    private function initProduct(): Product
    {
        $productId = (int)$this->request->getParam('product');
        $storeId = (int)$this->storeManager->getStore()->getId();
        $product = $this->productRepository->getById($productId, false, $storeId);
        if (!$product instanceof Product) {
            throw new NoSuchEntityException(__('The product that was requested doesn\'t exist.'));
        }

        return $product;
    }

    /**
     * Returns cart url
     *
     * @return string
     */
    private function getCartUrl()
    {
        return $this->url->getUrl('checkout/cart', ['_secure' => true]);
    }

    /**
     * Is redirect should be performed after the product was added to cart.
     *
     * @return bool
     */
    private function shouldRedirectToCart()
    {
        return $this->scopeConfig->isSetFlag(
            'checkout/cart/redirect_to_cart',
            ScopeInterface::SCOPE_STORE
        );
    }
}
