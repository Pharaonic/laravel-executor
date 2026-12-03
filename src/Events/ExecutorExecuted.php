<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Executor\Events;

use Pharaonic\Laravel\Executor\Models\Executor;

/**
 * Dispatched by `php artisan execute` (and `execute:fresh`) after an executor's
 * up() ran and its record was saved: once per run, so an ALWAYS executor
 * dispatches it on every deploy. `$record->executed` counts the runs.
 */
final class ExecutorExecuted
{
    public function __construct(
        public readonly string $name,
        public readonly Executor $record,
    ) {}
}
