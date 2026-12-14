<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Model\Selftest;

use Magmodules\Sooqr\Api\Selftest\RepositoryInterface;

/**
 * Self-test repository implementation
 */
class Repository implements RepositoryInterface
{
    public function __construct(
        private readonly array $testList = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function test(): array
    {
        $result = [];
        foreach ($this->testList as $test) {
            $result[] = $test->execute();
        }
        return $result;
    }
}
