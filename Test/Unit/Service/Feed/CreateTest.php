<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Service\Feed;

use Magento\Framework\Filesystem\Io\File;
use Magmodules\Sooqr\Service\Feed\Create;
use Magmodules\Sooqr\Service\Feed\Sanitizer;
use PHPUnit\Framework\TestCase;

/**
 * The feed is streamed, so its shape is no longer what a document builder happens to produce: the
 * namespace on every field, the bare category levels with their nodes and the empty elements are
 * written on purpose, and Sooqr reads all three.
 */
class CreateTest extends TestCase
{
    private const NS = 'http://base.sooqr.com/ns/1.0';

    private string $path;

    protected function setUp(): void
    {
        $this->path = sys_get_temp_dir() . '/sooqr-create-test-' . uniqid('', true) . '/feed.xml';
    }

    protected function tearDown(): void
    {
        if (is_file($this->path)) {
            unlink($this->path);
            rmdir(dirname($this->path));
        }
    }

    public function testTheFeedIsTheDocumentSooqrReads(): void
    {
        $count = $this->create()->execute(
            ['system' => 'Magento 2', 'base_url' => 'https://shop.test/'],
            $this->items(),
            $this->path
        );

        self::assertSame(2, $count);

        $xml = simplexml_load_string((string)file_get_contents($this->path));
        self::assertNotFalse($xml);
        self::assertSame('rss', $xml->getName());
        self::assertSame(['sqr' => self::NS], $xml->getDocNamespaces());
        self::assertSame('Magento 2', (string)$xml->config->system);
        self::assertCount(2, $xml->product->item);

        $fields = $xml->product->item[0]->children(self::NS);
        self::assertSame('5', (string)$fields->id);
        self::assertSame('Black,Gray', (string)$fields->config_options_color, 'a field named without the namespace');
        self::assertSame(
            ['Men', 'Sale'],
            array_map('strval', iterator_to_array($xml->product->item[0]->category1->node, false))
        );
    }

    public function testAnEmptyValueIsStillAnElement(): void
    {
        $this->create()->execute([], $this->items(), $this->path);

        self::assertStringContainsString('<sqr:rating/>', (string)file_get_contents($this->path));
    }

    public function testReservedCharactersAndEntitiesComeOutAsText(): void
    {
        $this->create()->execute([], $this->items(), $this->path);

        $xml = simplexml_load_string((string)file_get_contents($this->path));
        self::assertNotFalse($xml);
        self::assertSame(
            'Lumaflex™ Band <30" & up',
            (string)$xml->product->item[1]->children(self::NS)->title
        );
    }

    public function testProgressIsReportedPerHundredItemsAndOnceAtTheEnd(): void
    {
        $reported = [];
        $items = (static function (): \Generator {
            for ($id = 1; $id <= 250; $id++) {
                yield ['sqr:id' => $id];
            }
        })();

        $this->create()->execute([], $items, $this->path, function (int $written) use (&$reported): void {
            $reported[] = $written;
        });

        self::assertSame([100, 200, 250], $reported);
    }

    /**
     * @return \Generator<int, array<string, mixed>>
     */
    private function items(): \Generator
    {
        yield [
            'sqr:id' => 5,
            'sqr:title' => 'Chaz Kangeroo Hoodie',
            'sqr:rating' => null,
            'config_options_color' => 'Black,Gray',
            'sqr:category1' => ['Men', 'Sale'],
        ];
        yield [
            'sqr:id' => 22,
            'sqr:title' => 'Lumaflex&trade; Band <30" & up',
            'sqr:rating' => '',
        ];
    }

    private function create(): Create
    {
        $file = $this->createMock(File::class);
        $file->method('getPathInfo')->willReturnCallback(static fn (string $path): array => pathinfo($path));
        $file->method('mkdir')->willReturnCallback(static function (string $dir): bool {
            return is_dir($dir) || mkdir($dir, 0777, true);
        });

        return new Create($file, new Sanitizer());
    }
}
