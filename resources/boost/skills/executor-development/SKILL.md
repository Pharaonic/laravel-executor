---
name: executor-development
description: Writing and running deployment tasks with pharaonic/laravel-executor (make:executor, the Executor base class with $type, $tags, $servers, up(), down(), command() and job(), execute, execute:rollback, execute:fresh and execute:status, server names and IP targeting, the database lock, extra executor paths, the executor() helper and facade, the ExecutorExecuted, ExecutorRolledBack and ExecutorsReset events, configuration, and upgrading). Use when adding a post-deploy task, a one-time data fix, a deploy script step, or testing that code.
---

# Executor Development

## When to use this skill

Use this skill when you add work that must run after a deploy (once, or on every deploy), limit it to some servers, roll it back, change the deploy script, react to executor runs, or write tests for that code.

## Setup

The package is auto-discovered and loads its migrations, so `php artisan migrate` creates the `executors` table. Publish the config only to change a default:

```bash
php artisan vendor:publish --tag=executor-config      # config/pharaonic/executor.php
php artisan migrate
```

```php
'connection' => env('EXECUTOR_CONNECTION', config('database.default')), // shared by every server
'model' => \Pharaonic\Laravel\Executor\Models\Executor::class,           // or a subclass
'table' => env('EXECUTOR_TABLE', 'executors'),
'events' => env('EXECUTOR_EVENTS', true),
'server' => env('EXECUTOR_SERVER'),                                       // this server's name for $servers
'lock' => ['seconds' => env('EXECUTOR_LOCK_SECONDS', 600)],
```

Deploy script, on every server:

```bash
php artisan migrate --force
php artisan execute
```

## Writing executors

`php artisan make:executor WarmCaches [--path=modules/geo/executors]` creates `executors/<Y_m_d_His>_warm_caches.php`:

```php
<?php

declare(strict_types=1);

use App\Jobs\RebuildSearchIndex;
use Pharaonic\Laravel\Executor\Enums\ExecutorType;
use Pharaonic\Laravel\Executor\Executor;

return new class () extends Executor {
    public $type = ExecutorType::ONCE;   // or ExecutorType::ALWAYS (default)

    public $tags = ['search'];           // filter with execute --tags=search

    public $servers = ['web-1'];         // EXECUTOR_SERVER names or IP addresses; [] = every server

    public function up(): void
    {
        $this->command('scout:flush', ['model' => 'App\\Models\\Post']); // returns the exit code
        $this->job(RebuildSearchIndex::class, 'posts');                   // returns PendingDispatch
    }

    public function down(): void
    {
        //
    }
};
```

- Keep `$type`, `$tags` and `$servers` untyped public properties: they are validated when the executor is loaded (`InvalidArgumentException` otherwise).
- A ONCE executor with `$servers` runs once on each listed server and keeps one record per server; without `$servers` it runs once for all servers.
- Executor folders other than `executors/` must be registered: `Executor::getPool()->addPath(base_path('modules/geo/executors'))` in a service provider's `boot()`. Duplicate names throw `LogicException`.

## Commands

| Command | Does |
| --- | --- |
| `execute {name?} {--tags=}` | Runs every executor that should run on this server, in one new batch |
| `execute:rollback {--steps=1}` | Calls `down()` for the latest batches of this server and deletes their records |
| `execute:fresh` | Deletes every record and runs `execute` (re-runs every ONCE executor; local and testing only) |
| `execute:status` | Lists name, type, tags, servers, batch and whether it ran |

`execute`, `execute:rollback` and `execute:fresh` take a lock row in the executors table. Another server waits up to `lock.seconds`, then fails with exit code 1. A run longer than `lock.seconds` loses the lock, so raise `EXECUTOR_LOCK_SECONDS` above your slowest deploy.

## Service and events

`Pharaonic\Laravel\Executor\Facades\Executor`, the `executor()` helper and an injected `Pharaonic\Laravel\Executor\ExecutorManager` are the same instance: `getPool()`, `getRecords()`, `getModel()`, `getNextBatchNumber()`, `getServer()`, `isServer($nameOrIp)`, `getIPs()`, `info()` and `withoutEvents($callback)`.

Events (`Pharaonic\Laravel\Executor\Events`), dispatched after the outermost commit of the executors connection:

- `ExecutorExecuted($name, $record)` after each run;
- `ExecutorRolledBack($name, $record)` for each record `execute:rollback` deleted;
- `ExecutorsReset($deleted)` when `execute:fresh` deleted the records.

## Pitfalls

- An executor file without `<?php` is not an executor: it is skipped silently.
- `execute:fresh` and `execute:rollback` ask no confirmation, in production too.
- The `Classes\Executor`, `Classes\ExecutorManager` and `Classes\ExecutorPool` names are deprecated aliases: use `Pharaonic\Laravel\Executor\Executor`, `ExecutorManager` and `ExecutorPool`.
- Do not call `Model::withoutEvents()` to silence the package events; use `Executor::withoutEvents()`.

## Testing

Write the executor file in a test, run `$this->artisan('execute')->assertExitCode(0)`, and assert on its effects and on `Pharaonic\Laravel\Executor\Models\Executor` records. Simulate another server with `config(['pharaonic.executor.server' => 'web-2'])`. Fake the events by name: `Event::fake([ExecutorExecuted::class])`.
