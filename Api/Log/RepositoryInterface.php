<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Api\Log;

/**
 * Log repository interface
 */
interface RepositoryInterface
{

    /**
     * Number of log lines the admin log viewer shows
     */
    public const STREAM_DEFAULT_LIMIT = 100;

    /**
     * Log file path pattern: var directory, log type (debug or error)
     */
    public const LOG_FILE = '%s/log/sooqr-%s.log';

    /**
     * Add record to error log
     *
     * @param string $type
     * @param mixed $data
     */
    public function addErrorLog(string $type, $data): void;

    /**
     * Add record to debug log
     *
     * @param string $type
     * @param mixed $data
     */
    public function addDebugLog(string $type, $data): void;

    /**
     * Path of the debug or error log file, null when the var directory cannot be resolved
     *
     * @param string $type
     * @return string|null
     */
    public function getLogFilePath(string $type): ?string;

    /**
     * The last lines of a log file, newest first; null when the file is missing or unreadable
     *
     * @param string $path
     * @param int|null $limit
     * @return array|null
     */
    public function getLogEntriesAsArray(string $path, ?int $limit = null): ?array;
}
