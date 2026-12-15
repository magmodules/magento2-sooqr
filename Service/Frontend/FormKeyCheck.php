<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Service\Frontend;

use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Sooqr\Api\Log\RepositoryInterface as LogRepository;

/**
 * Whether a request to the add to cart, wishlist or compare link of the search results may act.
 *
 * Those links are plain GET requests, so without a form key any other site could make a visitor's
 * browser call them. The search snippet adds the key of the visitor's session; a request without
 * it is refused when "Require Form Key for Search Result Links" is on, and let through otherwise.
 * Either way it is logged, so a Spotler template the snippet does not recognise shows up in the log
 * instead of as a button that silently stopped working.
 */
class FormKeyCheck
{
    public function __construct(
        private readonly Validator $validator,
        private readonly ConfigProvider $configProvider,
        private readonly LogRepository $logRepository
    ) {
    }

    /**
     * @param RequestInterface $request
     * @param string $action the link, for the log: cart, wishlist or compare
     * @return bool
     */
    public function isAllowed(RequestInterface $request, string $action): bool
    {
        if ($this->validator->validate($request)) {
            return true;
        }

        $required = $this->configProvider->isFormKeyRequired();
        $line = sprintf(
            '%s link %s without a valid form key (product %s, referer %s)',
            $action,
            $required ? 'refused' : 'used',
            (string)$request->getParam('product'),
            $request instanceof HttpRequest ? (string)$request->getHeader('Referer') : ''
        );

        if ($required) {
            $this->logRepository->addErrorLog('FormKey', $line);
            return false;
        }

        $this->logRepository->addDebugLog('FormKey', $line);
        return true;
    }
}
