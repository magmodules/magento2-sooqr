<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Block\Adminhtml\System\Sooqr;

use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

/**
 * System Configuration Module information Block
 */
class Header extends Field
{
    /**
     * @var string
     */
    protected $_template = 'Magmodules_Sooqr::system/config/fieldset/header.phtml';

    /**
     * @inheritDoc
     */
    public function render(AbstractElement $element)
    {
        $element->addClass('sooqr');
        return $this->toHtml();
    }

    /**
     * Whether this admin may run the self-test: its endpoint sits behind the general section, and
     * the header is shown on every section.
     *
     * @return bool
     */
    public function canRunSelftest(): bool
    {
        return $this->_authorization->isAllowed('Magmodules_Sooqr::config_sooqr_general');
    }

    /**
     * URL for the self-test AJAX endpoint
     *
     * @return string
     */
    public function getSelftestUrl(): string
    {
        return $this->getUrl('sooqr/selftest/index');
    }
}
