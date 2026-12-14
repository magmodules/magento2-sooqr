<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Api\Selftest;

/**
 * Interface for self-test repository
 *
 * @api
 */
interface RepositoryInterface
{
    /**
     * Run all self-tests
     *
     * @return array
     */
    public function test(): array;
}
