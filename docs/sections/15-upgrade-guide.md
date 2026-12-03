## Upgrade Guide

Every release of this line is listed in the [changelog](https://github.com/Pharaonic/laravel-executor/blob/12.x/CHANGELOG.md). Upgrade one step at a time: from 1.x to 12.x, then within 12.x.

### From 12.2 to 12.3

Update the package and run the migrations:

```bash title="Terminal" no-line-numbers
composer update pharaonic/laravel-executor
php artisan migrate
```

No schema change is needed on an 12.x table; `migrate` only matters for an application that still has a 1.x table (see below).

- **New class names.** The executor base class, the manager and the pool moved out of `Classes`: use `Pharaonic\Laravel\Executor\Executor`, `ExecutorManager` and `ExecutorPool`. The `Classes\...` names still work as deprecated aliases, so existing executor files keep running. New files from `make:executor` use the new name and declare `strict_types`.
- **Events.** `execute`, `execute:rollback` and `execute:fresh` now dispatch [events](#events) after their changes are committed. Nothing listens to them unless you add listeners; turn them off with `EXECUTOR_EVENTS=false`.
- **One manager.** Injecting `Pharaonic\Laravel\Executor\ExecutorManager` now gives the same instance as the facade and the new `executor()` helper. Before, it built a second manager whose added paths the commands never read.
- **12.0.x case names.** `ExecutorType::Always` and `ExecutorType::Once` work again, as deprecated constants of `ExecutorType::ALWAYS` and `ExecutorType::ONCE`, so executors written for 12.0.x run unchanged. Prefer the upper-case cases in new code.
- **Model.** `pharaonic.executor.model` names the record model; it defaults to the package model.
- **Lock.** On SQLite, a table without the `server` column now stops the command at once with `Couldn't take the executor lock: The executors table has no server column; run php artisan migrate.` instead of waiting for `lock.seconds`.

### From 12.1 to 12.2

12.2.0 changed how records and the lock work. Run `php artisan migrate` after updating: it adds the `server` column.

- An executor with `$servers` keeps one record per server: a `ONCE` executor runs once on each listed server, not once for the group. Records written before 12.2 count as run on every server, so no `ONCE` executor runs again. Leave `$servers` empty for work one server does for all of them.
- `execute:rollback` only rolls back what this server sees, and never runs `down()` for an executor limited to other servers.
- The lock is a row of the executors table instead of a cache lock. `pharaonic.executor.lock.store` (`EXECUTOR_LOCK_STORE`) is ignored; remove it from your configuration. `lock.seconds` works as before.
- `execute:fresh` deletes the records instead of truncating the table.
- 12.2.0 removed the migration that converted a 1.x table. 12.3.0 brings it back, so `php artisan migrate` converts a 1.x table again.

### From 12.0 to 12.1

12.1.0 brought the 10.x and 11.x changes up to 11.1.0 to this line. Run `php artisan migrate` after updating.

- The `ExecutorType` cases are `ALWAYS` and `ONCE`, so `ExecutorType::ALWAYS->name` returns `ALWAYS`. 12.1.0 and 12.2.0 removed `ExecutorType::Always` and `ExecutorType::Once`, which stopped executors that used them with `Undefined constant`; from 12.3.0 they work again as deprecated constants. Compare the case itself (`$type === ExecutorType::ONCE`), call `isOnce()`, or use `label()`, which returns `Always` or `Once`.
- An executor with `$servers` runs only on those servers, including on its first run. In 12.0.x, the first run happened on every server.
- Invalid executor declarations throw `InvalidArgumentException`, and duplicate executor names throw `LogicException`, instead of `Exception`.
- `make:executor` creates executors; `execute:make` and `make:execute` still work and print a deprecation notice.

### From 1.x to 12.x

On Laravel 12, this line replaces 1.x. Executors become classes with `up()` and `down()`, and the executors table has a new shape. Plan the upgrade as a deploy of its own: update the package, migrate, then update every executor file.

#### 1. Update the Package

Composer doesn't move from 1.x to this line on its own, so require it explicitly:

```bash title="Terminal" no-line-numbers
composer require pharaonic/laravel-executor:^12.3
```

#### 2. Migrate the Table

```bash title="Terminal" no-line-numbers
php artisan migrate
```

The `2026_10_25_000001_upgrade_executors_table_from_1x` migration converts the 1.x table and keeps every record, so executors that already ran don't run again. It does nothing on a table created by 10.x, 11.x or 12.x.

| 1.x column | Now |
| --- | --- |
| `executor` | `name` |
| `tag` (text) | `tags` (JSON array: `cache` becomes `["cache"]`) |
| | `servers` (new, empty) |
| | `server` (new, `null`: the record counts for every server) |

:::info Upgraded to 12.2.0 First?
12.2.0 shipped without the conversion, so its `migrate` failed on a 1.x table. Update to 12.3 or later and run `php artisan migrate` again: the conversion runs first, then the `server` column is added. If you already recreated the table by hand, the conversion does nothing.
:::

#### 3. Update Every Executor File

| 1.x | Now |
| --- | --- |
| `use Pharaonic\Laravel\Executor\Executor;` | Unchanged (12.0 to 12.2 used `Classes\Executor`, still accepted) |
| `public function handle(): void` | `public function up(): void`, plus a `down()` method |
| `public $tag = 'cache';` | `public $tags = ['cache'];` |
| `ExecutorType::Always` / `ExecutorType::Once` | `ExecutorType::ALWAYS` / `ExecutorType::ONCE` (the old names still work, deprecated) |

- ===1.x

  ```php title="executors/2024_07_22_100000_clear_cache.php"
  <?php

  use Pharaonic\Laravel\Executor\Enums\ExecutorType;
  use Pharaonic\Laravel\Executor\Executor;

  return new class extends Executor
  {
      public $type = ExecutorType::Once;

      public $tag = 'cache';

      public function handle(): void
      {
          $this->command('cache:clear');
      }
  };
  ```

- ===Now

  ```php title="executors/2024_07_22_100000_clear_cache.php"
  <?php

  declare(strict_types=1);

  use Pharaonic\Laravel\Executor\Enums\ExecutorType;
  use Pharaonic\Laravel\Executor\Executor;

  return new class () extends Executor {
      public $type = ExecutorType::ONCE;

      public $tags = ['cache'];

      public function up(): void
      {
          $this->command('cache:clear');
      }

      public function down(): void
      {
          //
      }
  };
  ```

Keep each file name: it is the executor's name, and the migrated records point at it.

:::danger Old Executors Stop the Command
`php artisan execute` reads every executor file. A file that still uses `handle()` without `up()` and `down()` stops the whole command with an error, so update all of them before you deploy.
:::

#### 4. Update Code That Uses the Package

| 1.x | Now |
| --- | --- |
| `Pharaonic\Laravel\Executor\Facades\ExecutorPool::addPath($path)` | `Pharaonic\Laravel\Executor\Facades\Executor::getPool()->addPath($path)` |
| `ExecutorPool::getPaths()` | `Executor::getPool()->getPaths()` |
| `php artisan execute:make` | `php artisan make:executor` (the old name still works and prints a deprecation notice) |
| `--tag=migrations` | `--tag=executor-migrations` |

`ExecutorType::ALWAYS->name` returns `ALWAYS`. Compare the case itself (`$type === ExecutorType::ONCE`), call `isOnce()`, or use `label()`, which returns `Always` or `Once`.

#### What's New Since 1.x

- [Rolling back](#rolling-back) batches with `down()`.
- [Server targeting](#writing-executors) with `$servers`, and several tags per executor.
- A [lock](#running-executors) so servers deploying at the same time don't run a `ONCE` executor twice.
- [Events](#events) and a [configuration file](#configuration) for the connection, model, table, events and lock.

### Deprecated Names

They keep working on every 12.x release.

| Deprecated | Use |
| --- | --- |
| `Pharaonic\Laravel\Executor\Classes\Executor` | `Pharaonic\Laravel\Executor\Executor` |
| `Pharaonic\Laravel\Executor\Classes\ExecutorManager` | `Pharaonic\Laravel\Executor\ExecutorManager` |
| `Pharaonic\Laravel\Executor\Classes\ExecutorPool` | `Pharaonic\Laravel\Executor\ExecutorPool` |
| `ExecutorType::Always`, `ExecutorType::Once` | `ExecutorType::ALWAYS`, `ExecutorType::ONCE` |
| `php artisan execute:make`, `php artisan make:execute` | `php artisan make:executor` |
| `config` and `migrations` publish tags | `executor-config` and `executor-migrations` |
