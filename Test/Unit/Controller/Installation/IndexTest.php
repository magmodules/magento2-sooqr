<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Controller\Installation;

use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Store\Api\Data\StoreInterface;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigProvider;
use Magmodules\Sooqr\Controller\Installation\Index;
use PHPUnit\Framework\TestCase;

/**
 * The installation check lists the store views that send a feed with the module version, and keeps
 * the Magento version out of its public answer.
 */
class IndexTest extends TestCase
{
    /** @var array<mixed>|null */
    private ?array $answer = null;

    public function testEveryStoreViewWithAFeedIsListedWithoutTheMagentoVersion(): void
    {
        $this->controller()->execute();

        self::assertSame([1, 2], array_keys($this->answer['feeds']));
        self::assertSame(
            [
                'name' => 'Default Store View',
                'extension' => 'Magmodules_Sooqr',
                'extension_version' => '2.6.0',
            ],
            $this->answer['feeds'][1]
        );
    }

    private function controller(): Index
    {
        $store = $this->createMock(StoreInterface::class);
        $store->method('getName')->willReturn('Default Store View');

        $config = $this->createMock(ConfigProvider::class);
        $config->method('getAllEnabledStoreIds')->willReturn([1, 2]);
        $config->method('getStore')->willReturn($store);
        $config->method('getMagentoVersion')->willReturn('2.4.7-p3');
        $config->method('getExtensionVersion')->willReturn('2.6.0');

        $json = $this->createMock(Json::class);
        $json->method('setData')->willReturnCallback(function (array $data) use ($json): Json {
            $this->answer = $data;

            return $json;
        });
        $factory = $this->createMock(JsonFactory::class);
        $factory->method('create')->willReturn($json);

        return new Index($config, $factory);
    }
}
