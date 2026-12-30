<?php

namespace BirchSeek\Laravel\Webhook;

use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;

/**
 * The last deliveries: to answer a repeated one with the same result, and to show the last one in birchseek:check.
 *
 * @phpstan-type Delivery array{id: string, received: int, title: string, accepted: bool, result: array<string, string>}
 */
final class DeliveryLog
{
    private const KEY = 'birchseek:deliveries';

    private const KEEP = 100;

    private const LOCK_SECONDS = 120;

    // BirchSeek waits 30 seconds for the answer.
    private const WAIT_SECONDS = 25;

    public function __construct(private readonly Repository $cache) {}

    /**
     * Runs one delivery at a time: BirchSeek can send a delivery again while the first request still copies images.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function locked(callable $callback): mixed
    {
        $store = $this->cache->getStore();

        return $store instanceof LockProvider
            ? $store->lock('birchseek:delivery', self::LOCK_SECONDS)->block(self::WAIT_SECONDS, $callback)
            : $callback();
    }

    /**
     * @return ?array<string, string>
     */
    public function findResult(string $deliveryId): ?array
    {
        foreach ($deliveryId === '' ? [] : $this->all() as $delivery) {
            if ($delivery['id'] === $deliveryId && $delivery['accepted']) {
                return $delivery['result'];
            }
        }

        return null;
    }

    /**
     * @param  array<string, string>  $result
     */
    public function addSuccess(string $deliveryId, string $title, array $result): void
    {
        $this->add($deliveryId, $title, true, $result);
    }

    public function addFailure(string $deliveryId, string $title, string $error): void
    {
        $this->add($deliveryId, $title, false, ['error' => mb_substr(mb_scrub($error), 0, 500)]);
    }

    /**
     * @return ?Delivery
     */
    public function latest(): ?array
    {
        return $this->all()[0] ?? null;
    }

    /**
     * @param  array<string, string>  $result
     */
    private function add(string $deliveryId, string $title, bool $accepted, array $result): void
    {
        $delivery = ['id' => $deliveryId, 'received' => time(), 'title' => $title, 'accepted' => $accepted, 'result' => $result];

        $this->cache->forever(self::KEY, array_slice([$delivery, ...$this->all()], 0, self::KEEP));
    }

    /**
     * @return list<Delivery> The newest first
     */
    private function all(): array
    {
        return $this->cache->get(self::KEY, []);
    }
}
