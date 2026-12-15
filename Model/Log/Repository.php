<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Model\Log;

use Magento\Framework\Filesystem\DirectoryList;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magmodules\Sooqr\Api\Config\RepositoryInterface as ConfigRepositoryInterface;
use Magmodules\Sooqr\Api\Log\RepositoryInterface as LogRepositoryInterface;
use Magmodules\Sooqr\Logger\DebugLogger;
use Magmodules\Sooqr\Logger\ErrorLogger;

/**
 * Logs repository class
 */
class Repository implements LogRepositoryInterface
{
    /**
     * Bytes read per step while walking back from the end of a log file
     */
    private const CHUNK_SIZE = 8192;

    public function __construct(
        private readonly DebugLogger $debugLogger,
        private readonly ErrorLogger $errorLogger,
        private readonly ConfigRepositoryInterface $configRepository,
        private readonly DirectoryList $dir,
        private readonly File $file,
        private readonly DateTime $dateTime
    ) {
    }

    /**
     * @inheritDoc
     */
    public function addErrorLog(string $type, $data): void
    {
        $this->errorLogger->addLog($type, $data);
    }

    /**
     * @inheritDoc
     */
    public function addDebugLog(string $type, $data): void
    {
        if ($this->configRepository->logDebug()) {
            $this->debugLogger->addLog($type, $data);
        }
    }

    /**
     * @inheritDoc
     */
    public function getLogFilePath(string $type): ?string
    {
        try {
            return sprintf(self::LOG_FILE, $this->dir->getPath('var'), $type);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @inheritDoc
     */
    public function getLogEntriesAsArray(string $path, ?int $limit = null): ?array
    {
        $limit = $limit !== null && $limit > 0 ? $limit : self::STREAM_DEFAULT_LIMIT;

        try {
            if (!$this->file->isExists($path)) {
                return null;
            }

            $result = [];
            foreach ($this->tail($path, $limit) as $line) {
                $result[] = $this->parseLine($line);
            }

            return array_reverse($result);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * The last complete lines of a file, oldest first, read in chunks from the end so that a large
     * log is never loaded as a whole.
     *
     * @param string $path
     * @param int $limit
     * @return string[]
     */
    private function tail(string $path, int $limit): array
    {
        $stream = $this->file->fileOpen($path, 'r');
        try {
            $this->file->fileSeek($stream, 0, SEEK_END);
            $position = $this->file->fileTell($stream);
            $buffer = '';
            // One line break more than the limit: the first line of the buffer may be cut in half.
            while ($position > 0 && substr_count($buffer, "\n") <= $limit) {
                $length = min(self::CHUNK_SIZE, $position);
                $position -= $length;
                $this->file->fileSeek($stream, $position);
                $buffer = $this->file->fileRead($stream, $length) . $buffer;
            }
        } finally {
            $this->file->fileClose($stream);
        }

        $lines = explode("\n", $buffer);
        if ($position > 0) {
            array_shift($lines);
        }
        $lines = array_values(array_filter($lines, static fn (string $line): bool => trim($line) !== ''));

        return array_slice($lines, -$limit);
    }

    /**
     * Split a Monolog line ("[date] channel.LEVEL: type: message") into what the log viewer shows.
     * A line that is not in that format, such as the next line of a multi-line message, is shown as is.
     *
     * @param string $line
     * @return array{date: string, msg: string}
     */
    private function parseLine(string $line): array
    {
        if (!preg_match('/^\[([^\]]+)\] [^:\s]+: (.*)$/s', $line, $matches)) {
            return ['date' => '--', 'msg' => $line];
        }

        $parts = explode(': ', $matches[2]);
        $type = count($parts) > 1 ? (string)array_shift($parts) : '--';

        return [
            'date' => $this->dateTime->date('Y-m-d H:i:s', $matches[1]) . ' - ' . $type,
            'msg' => implode(': ', $parts)
        ];
    }
}
