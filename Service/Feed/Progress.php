<?php
/**
 * Copyright © Magmodules.eu. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Magmodules\Sooqr\Service\Feed;

use Magento\Framework\FlagManager;
use Magento\Framework\Stdlib\DateTime\DateTime;

/**
 * Progress of a running feed generation, per store view and feed type.
 *
 * The feed writer reports here while it runs; the admin polls it over a second request. The record
 * lives in the flag table, shared between the PHP workers that handle those two requests. It used to
 * live in the cache, where it could be gone before the run finished: the run then reported itself
 * done with nothing written. A record that a worker that died left behind counts as gone once it has
 * not been touched for LIFETIME seconds.
 */
class Progress
{
    /**
     * Long enough between two batches of any run, short enough that an abandoned record disappears.
     */
    public const LIFETIME = 3600;

    public function __construct(
        private readonly FlagManager $flagManager,
        private readonly DateTime $dateTime
    ) {
    }

    /**
     * Record that a run has started and how many products it expects to write.
     *
     * @param int $storeId
     * @param int $type
     * @param int $total
     * @return void
     */
    public function start(int $storeId, int $type, int $total): void
    {
        $this->save($storeId, $type, [
            'total' => $total,
            'written' => 0,
            'done' => false,
            'message' => null,
            'error' => null,
        ]);
    }

    /**
     * Record how many products have been written so far.
     *
     * @param int $storeId
     * @param int $type
     * @param int $written
     * @return void
     */
    public function advance(int $storeId, int $type, int $written): void
    {
        $state = $this->get($storeId, $type);
        if ($state === null || $state['done']) {
            return;
        }

        $state['written'] = $written;
        $this->save($storeId, $type, $state);
    }

    /**
     * Record that the run finished, with the result line the feed grid also shows.
     *
     * @param int $storeId
     * @param int $type
     * @param string $message
     * @return void
     */
    public function finish(int $storeId, int $type, string $message): void
    {
        $state = $this->get($storeId, $type) ?? ['total' => 0, 'written' => 0];
        $this->save($storeId, $type, [
            'total' => $state['total'],
            'written' => $state['written'],
            'done' => true,
            'message' => $message,
            'error' => null,
        ]);
    }

    /**
     * Record that the run failed, so a poll that outlives the request still shows why.
     *
     * @param int $storeId
     * @param int $type
     * @param string $error
     * @return void
     */
    public function fail(int $storeId, int $type, string $error): void
    {
        $state = $this->get($storeId, $type) ?? ['total' => 0, 'written' => 0];
        $this->save($storeId, $type, [
            'total' => $state['total'],
            'written' => $state['written'],
            'done' => true,
            'message' => null,
            'error' => $error,
        ]);
    }

    /**
     * The state of the run for this store view and feed type, or null when there is none.
     *
     * @param int $storeId
     * @param int $type
     * @return array{total: int, written: int, done: bool, message: ?string, error: ?string}|null
     */
    public function get(int $storeId, int $type): ?array
    {
        $state = $this->flagManager->getFlagData($this->key($storeId, $type));
        if (!is_array($state)) {
            return null;
        }

        if ($this->dateTime->gmtTimestamp() - (int)($state['updated_at'] ?? 0) > self::LIFETIME) {
            return null;
        }

        return [
            'total' => (int)($state['total'] ?? 0),
            'written' => (int)($state['written'] ?? 0),
            'done' => (bool)($state['done'] ?? false),
            'message' => isset($state['message']) ? (string)$state['message'] : null,
            'error' => isset($state['error']) ? (string)$state['error'] : null,
        ];
    }

    /**
     * Drop the record, so a next poll reports that nothing is running.
     *
     * @param int $storeId
     * @param int $type
     * @return void
     */
    public function clear(int $storeId, int $type): void
    {
        $this->flagManager->deleteFlag($this->key($storeId, $type));
    }

    /**
     * @param int $storeId
     * @param int $type
     * @param array<string, mixed> $state
     * @return void
     */
    private function save(int $storeId, int $type, array $state): void
    {
        $this->flagManager->saveFlag(
            $this->key($storeId, $type),
            $state + ['updated_at' => $this->dateTime->gmtTimestamp()]
        );
    }

    /**
     * @param int $storeId
     * @param int $type
     * @return string
     */
    private function key(int $storeId, int $type): string
    {
        // The module's own namespace in the code, so two feed modules never share a record.
        return strtolower(str_replace('\\', '_', __NAMESPACE__)) . '_progress_' . $storeId . '_' . $type;
    }
}
