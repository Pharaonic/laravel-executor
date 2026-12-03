<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Executor\Events;

/**
 * Dispatched by `php artisan execute:fresh` after it deleted every executor
 * record, before it runs the executors again. `$deleted` is the number of
 * records it deleted; no down() runs.
 */
final class ExecutorsReset
{
    public function __construct(
        public readonly int $deleted,
    ) {}
}
