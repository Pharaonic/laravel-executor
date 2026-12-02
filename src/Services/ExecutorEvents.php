<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Executor\Services;

use Illuminate\Container\Container;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\Event;

/**
 * Dispatches the package events: only when `pharaonic.executor.events` is on,
 * outside Executor::withoutEvents(), and after the outermost commit of the
 * executors connection.
 *
 * Bound as a singleton. The suppression depth is restored by a finally block,
 * so it never outlives the callback that raised it, even when it throws.
 *
 * @internal
 */
final class ExecutorEvents
{
    /**
     * The container key of the singleton.
     */
    public const KEY = 'pharaonic.executor.events';

    private int $suppressed = 0;

    public function __construct(private AfterCommit $afterCommit) {}

    /**
     * The instance bound in the current container (a singleton).
     */
    public static function instance(): self
    {
        $instance = Container::getInstance()->make(self::KEY);
        assert($instance instanceof self);

        return $instance;
    }

    /**
     * Run the callback without dispatching the package events.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    public function without(callable $callback): mixed
    {
        $this->suppressed++;

        try {
            return $callback();
        } finally {
            $this->suppressed--;
        }
    }

    /**
     * Whether a change made now dispatches its event. Decided when the change
     * is made, so a commit after the scope ended keeps the decision.
     */
    public function enabled(): bool
    {
        return $this->suppressed === 0
            && filter_var(config('pharaonic.executor.events') ?? true, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * Dispatch the event after the outermost commit of the connection, or now
     * when no transaction is open; nothing when events are off.
     */
    public function dispatch(ConnectionInterface $connection, object $event): void
    {
        if (! $this->enabled()) {
            return;
        }

        $this->afterCommit->run($connection, function () use ($event): void {
            Event::dispatch($event);
        });
    }
}
