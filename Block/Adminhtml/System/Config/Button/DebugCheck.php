<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Block\Adminhtml\System\Config\Button;

use Magento\Backend\Block\Template;

/**
 * Debug log check button class
 */
class DebugCheck extends Template
{

    /**
     * @var string
     */
    protected $_template = 'Magmodules_Sooqr::system/config/button/debug.phtml';

    /**
     * @return string
     */
    public function getDebugCheckUrl(): string
    {
        $route = $this->getData('admin_route') ?: 'sooqr';
        return $this->getUrl($route . '/log/stream', ['type' => 'debug']);
    }
}
