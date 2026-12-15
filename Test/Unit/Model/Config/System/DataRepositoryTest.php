<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Model\Config\System;

use Magmodules\Sooqr\Model\Config\System\DataRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The Filename setting names the feed file, nothing more: a path in it wrote the feed outside
 * media/sooqr, wherever the web server could write.
 */
class DataRepositoryTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function names(): array
    {
        return [
            'a plain name' => ['sooqr', 'sooqr-1.xml'],
            'with the extension' => ['Sooqr.xml', 'sooqr-1.xml'],
            'a path up the tree' => ['../../../pub/x', 'x-1.xml'],
            'an absolute path' => ['/var/www/html/pub/x.xml', 'x-1.xml'],
            'a hidden file' => ['..feed', 'feed-1.xml'],
        ];
    }

    #[DataProvider('names')]
    public function testTheFilenameIsANameNeverAPath(string $setting, string $expected): void
    {
        $repository = $this->getMockBuilder(DataRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['getStoreValue'])
            ->getMock();
        $repository->method('getStoreValue')->willReturn($setting);

        self::assertSame($expected, $repository->getFilename(1));
    }
}
