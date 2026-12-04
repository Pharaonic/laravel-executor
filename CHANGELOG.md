# Changelog

All notable changes to this project are documented here.

## 13.3.0 - Unreleased

### Added

- Supports PHP 8.6.

### Compatibility

- No breaking change. The names deprecated in 13.2.0 keep working on every 13.x release; `MAINTAINING.md` now says they are removed in the next major line (14.x), since 13.x itself supports PHP 8.6.
- Requires `pharaonic/php-dot-array` and `pharaonic/php-smart-enum` `~8.6.0` on PHP 8.6, next to the existing `~8.N.p` per PHP minor.
- Development: PHP 8.6 runs Pest 5 (from 5.3.4) with PHPUnit 13 (from 13.4.5), because Pest 4 cannot install there; PHP 8.3 to 8.5 keep Pest 4 with PHPUnit 12. Pint starts at 1.30.6, the first release without PHP 8.6 deprecations. CI reads its PHP matrix from `require.php`, so it now tests 8.6.

## 13.2.0 - 2026-12-03

### Added

- Events `ExecutorExecuted`, `ExecutorRolledBack` and `ExecutorsReset`, dispatched by `execute`, `execute:rollback` and `execute:fresh` after the outermost commit of each change, and never for a rolled-back change. They are on by default; turn them off with `pharaonic.executor.events` (`EXECUTOR_EVENTS`) or for one block with `Executor::withoutEvents()`.
- `pharaonic.executor.model` names the executor record model, the package model or a subclass of it. It defaults to the package model.
- The `executor()` helper returns the executor manager.
- Laravel Boost resources: a guideline and the `executor-development` skill, both installed by Boost 2.
- The `2026_10_25_000001_upgrade_executors_table_from_1x` migration is back, so `php artisan migrate` converts a 1.x executors table again and keeps its records. It does nothing on a table created by 10.x, 11.x, 12.x or 13.x. An application whose `migrate` failed on 13.1.0 runs it again after updating.
- CI runs the test suite on MySQL 8.4 and PostgreSQL 16, including a test that runs `execute` in three processes at once.
- A test runs `php artisan boost:install` with `laravel/boost` (a development dependency) and checks that it installs the guideline and the skill.

### Changed

- The executor base class, the manager and the pool moved out of `Classes`: `Pharaonic\Laravel\Executor\Executor`, `ExecutorManager` and `ExecutorPool`. The lock trait is `Pharaonic\Laravel\Executor\Concerns\CanRunWithLock`. `make:executor` writes the new base class.
- Package files and generated executors declare `strict_types=1`.
- On SQLite, a table without the `server` column stops `execute`, `execute:rollback` and `execute:fresh` at once with `Couldn't take the executor lock: The executors table has no server column; run php artisan migrate.` instead of waiting for `lock.seconds`.

### Deprecated

| Deprecated | Use |
| --- | --- |
| `Pharaonic\Laravel\Executor\Classes\Executor` | `Pharaonic\Laravel\Executor\Executor` |
| `Pharaonic\Laravel\Executor\Classes\ExecutorManager` | `Pharaonic\Laravel\Executor\ExecutorManager` |
| `Pharaonic\Laravel\Executor\Classes\ExecutorPool` | `Pharaonic\Laravel\Executor\ExecutorPool` |
| `Pharaonic\Laravel\Executor\Console\Concerns\RunsWithLock` | `Pharaonic\Laravel\Executor\Concerns\CanRunWithLock` |

The old names are aliases of the new ones and keep working on every 13.x release.

### Fixed

- Injecting `ExecutorManager` gives the same instance as the facade. Before, it built a second manager, so paths added to it were never read by the commands.
- The documentation: the upgrade guide (now last) covers 1.x, 12.x, 13.0 to 13.1 and 13.1 to 13.2; the lock-timeout limit and the missing confirmation of `execute:rollback` and `execute:fresh` are documented; the API reference lists the manager, the helper, the events and the deprecated names; full-file examples start with `<?php`.
- `MAINTAINING.md` calls `pharaonic.executor.lock.store` deprecated and ignored, as the 13.1.0 notes do.

### Compatibility

- No breaking change: the 13.0 and 13.1 class names, the `pharaonic.executor.manager` container key, commands, publish tags and configuration keys keep working.
- 13.1.0 changed behavior (per-server records, the database lock, `execute:rollback` limited to this server, `execute:fresh` deleting the records) and removed the 1.x conversion, which this release restores. The upgrade guide lists each step.
- Requires the latest patch of `pharaonic/php-dot-array` (`~8.3.2 || ~8.4.3 || ~8.5.3`) and `pharaonic/php-smart-enum` (`~8.3.1 || ~8.4.1 || ~8.5.2`) per PHP minor.
- Development: CI follows the Pharaonic template (staged jobs, quality gate, third-party actions pinned by SHA).

## 13.1.0 - 2026-11-02

### Added

- An executor with `$servers` keeps one record per server: a `ONCE` executor runs once on each listed server, and an `ALWAYS` executor runs on each listed server on every deploy. Executors without `$servers` keep one shared record, as before. Run `php artisan migrate` after updating: a new migration adds the `server` column. Records written before it count as run on every server, so their `ONCE` executors don't run again.
- `EXECUTOR_SERVER` (`pharaonic.executor.server`) names the server, and `$servers` accepts those names next to IP addresses. A named server keeps its records when its address changes, which makes `$servers` work in Docker and other containers. `Executor::getServer()` returns the name, and `Executor::isServer()` tells whether a name or address is this server.

### Changed

- The lock around `php artisan execute` is a reserved row of the executors table instead of a cache lock, so every server that shares the table shares the lock without any cache setup. `execute:rollback` and `execute:fresh` take the same lock. `pharaonic.executor.lock.store` (`EXECUTOR_LOCK_STORE`) is deprecated and ignored; `pharaonic.executor.lock.seconds` works as before.
- `execute:rollback` only rolls back the records this server sees: shared records and its own records of executors with `$servers`. It no longer runs `down()` for an executor limited to other servers, or deletes their records.
- The executor records are read from the write connection, so a lagging read replica can't make a `ONCE` executor run twice.
- `execute:fresh` deletes the executor records instead of truncating the table, so it keeps the lock row.
- New executors tables have a required `batch`. Tables created by an earlier release keep their columns, because the create migration doesn't run again.

### Removed

- The `2026_10_25_000001_upgrade_executors_table_from_1x` migration. A table created by 1.x is no longer converted: the upgrade guide shows how to recreate it and keep its records. Applications that already ran the removed migration keep their converted table.

## 13.0.0 - 2026-10-25

First release of the Laravel 13 line, built from 12.1.0.

### Compatibility

- Laravel 13 on PHP 8.3, 8.4 or 8.5. PHP 8.2 is no longer supported on this line.
- Requires `pharaonic/php-dot-array` `~8.3.1`, `~8.4.2` or `~8.5.2`, and `pharaonic/php-smart-enum` `~8.3.0`, `~8.4.0` or `~8.5.1`, matching your PHP version.
- The same API and behavior as 12.1.0. Coming from 12.0.x or 1.x, read the 12.1.0 section below and the upgrade guide.

## 12.1.0 - 2026-10-25

First release of the new Laravel 12 line, built from 11.1.0.

### Compatibility

- Laravel 12 on PHP 8.2, 8.3, 8.4 or 8.5.
- Requires `pharaonic/php-dot-array` `~8.2.1`, `~8.3.1`, `~8.4.2` or `~8.5.2`, and `pharaonic/php-smart-enum` `~8.2.0`, `~8.3.0`, `~8.4.0` or `~8.5.1`, matching your PHP version.
- The same API and behavior as 11.1.0.

### Behavior Changes from 12.0.x

This release brings every 10.x and 11.x change up to 11.1.0 to the Laravel 12 line. Coming from 12.0.x, check these before you upgrade:

- `ExecutorType::Always` and `ExecutorType::Once` are removed. Rename them to `ExecutorType::ALWAYS` and `ExecutorType::ONCE` in every executor file; until then, `php artisan execute` fails with `Undefined constant`. `ExecutorType::ALWAYS->name` is `ALWAYS`.
- An executor with `$servers` no longer runs on other servers, including on its first run.
- `php artisan execute` takes a cache lock. Servers that deploy at the same time need a shared cache store for it, set with `EXECUTOR_LOCK_STORE`. When that store fails, the command stops before running any executor.
- Invalid executor declarations throw `InvalidArgumentException`, and duplicate executor names throw `LogicException`, instead of `Exception`.
- `make:executor` creates executors; `execute:make` and `make:execute` still work and print a deprecation notice.

Upgrading from 1.x instead? Run `php artisan migrate`, which converts the 1.x executors table, and follow the upgrade guide.

The sections below list every change.

## 11.1.0 - 2026-10-25

First release of the new Laravel 11 line, built from 10.0.2.

### Compatibility

- Laravel 11 on PHP 8.2, 8.3 or 8.4. PHP 8.1 is no longer supported on this line.
- Requires `pharaonic/php-dot-array` `~8.2.1`, `~8.3.1` or `~8.4.2`, and `pharaonic/php-smart-enum` `~8.2.0`, `~8.3.0` or `~8.4.0`, matching your PHP version.
- The same API and behavior as 10.0.2.

### Fixed

- When the cache store of the lock fails, for example a `database` store without its tables, `php artisan execute` stops before running any executor with `Couldn't take the executor lock on the [store] cache store: …` and exit code `1`, instead of a raw store error (10.0.2).

### Behavior Changes from 11.0.x

This release brings every 10.x change up to 10.0.2 to the Laravel 11 line. Coming from 11.0.0, check these before you upgrade:

- `ExecutorType::Always` and `ExecutorType::Once` are removed. Rename them to `ExecutorType::ALWAYS` and `ExecutorType::ONCE` in every executor file; until then, `php artisan execute` fails with `Undefined constant`. `ExecutorType::ALWAYS->name` is `ALWAYS`.
- An executor with `$servers` no longer runs on other servers, including on its first run.
- `php artisan execute` takes a cache lock. Servers that deploy at the same time need a shared cache store for it, set with `EXECUTOR_LOCK_STORE`.
- Invalid executor declarations throw `InvalidArgumentException`, and duplicate executor names throw `LogicException`, instead of `Exception`.
- `make:executor` creates executors; `execute:make` and `make:execute` still work and print a deprecation notice.

Upgrading from 1.x instead? Run `php artisan migrate`, which converts the 1.x executors table, and follow the upgrade guide.

The 10.0.1 and 10.0.0 sections below list every change.

## 10.0.1 - 2026-10-25

### Fixed

- Upgrading from 1.x works: a new migration converts the 1.x executors table (`executor` and `tag` columns) to the current shape (`name`, `tags` and `servers`) and keeps every record, so executors that already ran don't run again. Run `php artisan migrate` after updating. Tables created by later releases are left untouched.
- The upgrade guide covers upgrading from 1.x: the table migration, the new base class, `handle()` becoming `up()` and `down()`, `$tag` becoming `$tags`, and the `ExecutorPool` facade.

## 10.0.0 - 2026-10-25

First release of the Laravel 10 line. Every Laravel line from 10.x up carries the same package code.

### Added

- Laravel 10 line on PHP 8.1–8.3.
- `make:executor`, the canonical command to create an executor.
- `ExecutorType` helpers from `pharaonic/php-smart-enum`, such as `label()`, `options()`, `fromName()`, `is()` and `in()`.
- `executor-config`, `pharaonic-config`, `executor-migrations` and `pharaonic-migrations` publish tags.
- `php artisan execute` takes a cache lock, so servers that deploy at the same time run the executors one after another and a `ONCE` executor runs only once. Configure it with `pharaonic.executor.lock.store` (`EXECUTOR_LOCK_STORE`) and `pharaonic.executor.lock.seconds` (`EXECUTOR_LOCK_SECONDS`, 600 by default).
- Unit, feature and compatibility test suites, PHPStan and Laravel Pint.
- GitHub community files, Dependabot and a lowest/highest CI matrix.

### Changed

- `ExecutorType` cases are named `ALWAYS` and `ONCE`, so `ExecutorType::ALWAYS->name` is `ALWAYS`. `execute:status` shows the type label, which is still `Always` or `Once`.
- Invalid executor declarations throw `InvalidArgumentException`, and duplicate executor names throw `LogicException`. Both extend `Exception`, which was thrown before.
- Migrations are loaded in `boot()`. The migration creates the same table as before.
- `php artisan about` shows the installed package version.

### Fixed

- An executor with `$servers` no longer runs on other servers the first time `php artisan execute` sees it. The server list is now checked before the executor's first run, not only after it.
- The executor's `$servers` are stored in the `servers` column, which stayed empty before.

### Deprecated

Each deprecated name still works.

| Deprecated | Use |
|---|---|
| `execute:make` | `make:executor` |
| `make:execute` | `make:executor` |
| `config` publish tag | `executor-config` |
| `migrations` publish tag | `executor-migrations` |

### Removed

- `ExecutorType::Always` and `ExecutorType::Once`. Use `ExecutorType::ALWAYS` and `ExecutorType::ONCE`; executors that still use the old names fail with `Undefined constant`. The stored values (`1` and `2`) are unchanged, so existing records keep working.
