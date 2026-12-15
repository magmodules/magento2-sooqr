<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Service\Feed;

use Magmodules\Sooqr\Service\Feed\Sanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every value that reaches the feed is valid XML 1.0 text without HTML entities. A character XML does
 * not allow, written once, makes the whole feed unreadable for the channel.
 */
class SanitizerTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function values(): array
    {
        return [
            'a named entity becomes its character' => ['LumaTech&trade; V-Tee', "LumaTech\u{2122} V-Tee"],
            'a numeric entity becomes its character' => ['caf&#233;', "caf\u{E9}"],
            'a control character is dropped' => ["a\x01b", 'ab'],
            'a decoded noncharacter is dropped' => ['a&#xFFFF;b', 'ab'],
            'a decoded noncharacter in decimal is dropped' => ['a&#65535;b', 'ab'],
            'a lone surrogate stays text and the value stays' => ['a&#xD800;b', 'a&#xD800;b'],
            'an emoji is allowed in XML and stays' => ['ok &#x1F600;', "ok \u{1F600}"],
            'the characters XML reserves are left to the writer' => ['a &amp; b &lt; c', 'a & b < c'],
        ];
    }

    #[DataProvider('values')]
    public function testTheValueIsValidXmlText(string $value, string $expected): void
    {
        self::assertSame($expected, (new Sanitizer())->text($value));
    }
}
