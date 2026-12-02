<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Executor\Events;

use Pharaonic\Laravel\Executor\Models\Executor;

/**
 * Dispatched by `php artisan execute:rollback` for every record it deleted,
 * after the delete. `$record` is the deleted record; its executor's down() ran
 * when its file was still in one of the executor paths.
 */
final class ExecutorRolledBack
{
    public function __construct(
        public readonly string $name,
        public readonly Executor $record,
    ) {}
}
