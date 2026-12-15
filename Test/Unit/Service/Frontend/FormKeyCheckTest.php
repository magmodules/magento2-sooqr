<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Service\Frontend;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Data\Form\FormKey\Validator;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Sooqr\Api\Log\RepositoryInterface as LogRepository;
use Magmodules\Sooqr\Service\Frontend\FormKeyCheck;
use PHPUnit\Framework\TestCase;

/**
 * A search result link acts with the form key of the session; without it, it is refused and logged
 * as an error when the setting asks for the key, and let through and logged for debugging when not.
 */
class FormKeyCheckTest extends TestCase
{
    /** @var string[] */
    private array $log = [];

    public function testAValidKeyIsLetThroughWithoutALogLine(): void
    {
        self::assertTrue($this->check(valid: true, required: true)->isAllowed($this->request(), 'cart'));
        self::assertSame([], $this->log);
    }

    public function testWithoutAKeyTheLinkIsRefusedAndTheErrorLogSaysWhich(): void
    {
        self::assertFalse($this->check(valid: false, required: true)->isAllowed($this->request(), 'cart'));
        self::assertCount(1, $this->log);
        self::assertStringStartsWith('error: cart link refused without a valid form key (product 42', $this->log[0]);
    }

    public function testWithTheSettingOffTheLinkActsAndTheDebugLogSaysSo(): void
    {
        self::assertTrue($this->check(valid: false, required: false)->isAllowed($this->request(), 'wishlist'));
        self::assertCount(1, $this->log);
        self::assertStringStartsWith('debug: wishlist link used without a valid form key', $this->log[0]);
    }

    private function request(): RequestInterface
    {
        $request = $this->createMock(RequestInterface::class);
        $request->method('getParam')->with('product')->willReturn('42');

        return $request;
    }

    private function check(bool $valid, bool $required): FormKeyCheck
    {
        $this->log = [];

        $validator = $this->createMock(Validator::class);
        $validator->method('validate')->willReturn($valid);

        $config = $this->createMock(ConfigProvider::class);
        $config->method('isFormKeyRequired')->willReturn($required);

        $log = $this->createMock(LogRepository::class);
        $log->method('addErrorLog')->willReturnCallback(function (string $type, $data): void {
            $this->log[] = 'error: ' . $data;
        });
        $log->method('addDebugLog')->willReturnCallback(function (string $type, $data): void {
            $this->log[] = 'debug: ' . $data;
        });

        return new FormKeyCheck($validator, $config, $log);
    }
}
