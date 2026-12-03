## Executor (pharaonic/laravel-executor)

Runs deployment tasks (executors) on Laravel servers: each executor is a PHP file in `executors/` that returns an anonymous subclass of `Pharaonic\Laravel\Executor\Executor` with `up()` and `down()`. `php artisan execute` runs the ones that should run and records them in batches you can roll back. Use the `executor-development` skill (Boost 2) for the full API.

### Conventions

- Create executors with `php artisan make:executor Name` (never by hand without `<?php`): the file name without `.php` is the executor's name and must be unique across all executor paths.
- `$type = ExecutorType::ONCE` runs once (per listed server when `$servers` is set); `ExecutorType::ALWAYS` (default) runs on every `execute`. `$tags` and `$servers` are plain arrays; `$servers` holds `EXECUTOR_SERVER` names or IP addresses.
- Inside `up()`/`down()` call Artisan with `$this->command('name', [...])` and queue jobs with `$this->job(Job::class, ...$args)` or `$this->job(new Job(...))`.
- Run `php artisan execute` on every server after `php artisan migrate`; every server must share the executors table (`EXECUTOR_CONNECTION`), which also holds the cross-server lock.
- `execute:fresh` re-runs every ONCE executor and asks no confirmation: never put it in a production deploy.
- Listen to `Events\ExecutorExecuted`, `ExecutorRolledBack` and `ExecutorsReset`; they fire after the outermost commit. Skip them with `Executor::withoutEvents(fn () => ...)` (the facade) or `'events' => false`.

### Main features

@verbatim
<code-snippet name="A one-time executor" lang="php">
<?php

use Pharaonic\Laravel\Executor\Enums\ExecutorType;
use Pharaonic\Laravel\Executor\Executor;

return new class () extends Executor {
    public $type = ExecutorType::ONCE;

    public $tags = ['cache'];

    public $servers = [];

    public function up(): void
    {
        $this->command('optimize');
    }

    public function down(): void
    {
        $this->command('optimize:clear');
    }
};
</code-snippet>
@endverbatim

@verbatim
<code-snippet name="Run, inspect and roll back" lang="bash">
php artisan execute                 # run what should run
php artisan execute --tags=cache    # only executors with one of the tags
php artisan execute:status          # type, tags, servers, batch, executed
php artisan execute:rollback --steps=1
</code-snippet>
@endverbatim
