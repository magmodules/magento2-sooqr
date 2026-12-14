<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Test\Unit\Architecture;

use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\Action\HttpPostActionInterface;
use PHPUnit\Framework\TestCase;

/**
 * Every controller declares the request method it answers. Without HttpGetActionInterface or
 * HttpPostActionInterface Magento lets any method through, so an action that changes something,
 * such as a mass delete, also runs from a plain link.
 *
 * A controller that changes data takes a POST; the configuration endpoints, pages, downloads and
 * the storefront links that Spotler's results point to take a GET.
 */
class HttpMethodTest extends TestCase
{
    /**
     * The controllers that change data: a POST only.
     */
    private const POST = [
        'Adminhtml\Feed\AjaxGenerate',
        'Adminhtml\Feed\MassDelete',
        'Adminhtml\Feed\Progress',
    ];

    public function testEveryControllerDeclaresItsMethod(): void
    {
        $missing = [];
        $wrong = [];
        foreach ($this->controllers() as $short => $class) {
            $isGet = is_subclass_of($class, HttpGetActionInterface::class);
            $isPost = is_subclass_of($class, HttpPostActionInterface::class);
            if (!$isGet && !$isPost) {
                $missing[] = $short;
                continue;
            }
            if (in_array($short, self::POST, true) && ($isGet || !$isPost)) {
                $wrong[] = $short . ' changes data and takes a POST only';
            }
        }

        $this->assertSame([], $missing, "Controllers without an Http*ActionInterface:\n" . implode("\n", $missing));
        $this->assertSame([], $wrong, implode("\n", $wrong));
    }

    /**
     * @return array<string, class-string>
     */
    private function controllers(): array
    {
        $root = dirname(__DIR__, 3) . '/Controller';
        $namespace = 'Magmodules\\Sooqr\\Controller\\';
        $result = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root));
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $short = str_replace('/', '\\', substr($file->getPathname(), strlen($root) + 1, -4));
            $class = $namespace . $short;
            if (class_exists($class) && is_subclass_of($class, ActionInterface::class)
                && !(new \ReflectionClass($class))->isAbstract()
            ) {
                $result[$short] = $class;
            }
        }
        ksort($result);
        $this->assertNotEmpty($result, 'no controllers found');

        return $result;
    }
}
