## API Reference

### Artisan Commands

| Command | Description |
| --- | --- |
| `make:executor {name} {--path=}` | Create an executor in `executors`, or in `--path` relative to the project root |
| `execute {name?} {--tags=}` | Run the executors that should run, optionally one by name or those with one of the tags |
| `execute:rollback {--steps=1}` | Call `down()` on the executors of the latest batches and delete their records |
| `execute:fresh` | Empty the executors table and run `execute` |
| `execute:status` | List every executor with its type, tags, servers, batch and status |

### Executor

`Pharaonic\Laravel\Executor\Executor`, the class every executor extends.

| Member | Description |
| --- | --- |
| `public $type` | `ExecutorType::ONCE` or `ExecutorType::ALWAYS` (default) |
| `public $tags` | Array of tags, empty by default |
| `public $servers` | Array of server names (`EXECUTOR_SERVER`) or IP addresses, empty for every server |
| `up(): void` | Runs the task |
| `down(): void` | Reverses the task on rollback |
| `command(string $command, array $parameters = []): int` | Calls an Artisan command and returns its exit code |
| `job(string\|object $job, mixed ...$arguments): PendingDispatch` | Dispatches a job class with its constructor arguments, or a job instance |

### ExecutorType

`Pharaonic\Laravel\Executor\Enums\ExecutorType`, a backed enum that uses `Pharaonic\SmartEnum\SmartEnum`.

| Member | Description | Returns |
| --- | --- | --- |
| `ExecutorType::ALWAYS` | Runs on every `execute`, stored as `1` | `ExecutorType` |
| `ExecutorType::ONCE` | Runs a single time, stored as `2` | `ExecutorType` |
| `isAlways()` | Whether the type is `ALWAYS` | `bool` |
| `isOnce()` | Whether the type is `ONCE` | `bool` |
| `label()` | `Always` or `Once` | `string` |
| `options()` | Labels keyed by value: `[1 => 'Always', 2 => 'Once']` | `array` |
| `names()` / `values()` / `labels()` | Every case name, value or label | `array` |
| `fromName()` / `tryFromName()` / `hasName()` | Find a case by name (`'ONCE'`) | `ExecutorType` / `?ExecutorType` / `bool` |
| `hasValue()` | Whether a case has the value | `bool` |
| `is()` / `isNot()` / `in()` / `notIn()` / `eq()` | Compare with a case, name or value | `bool` |
| `from()` / `tryFrom()` / `cases()` | PHP's native enum methods | |

### Manager

`Pharaonic\Laravel\Executor\ExecutorManager`, one singleton behind the facade `Pharaonic\Laravel\Executor\Facades\Executor`, the `executor()` helper and dependency injection:

```php
use Pharaonic\Laravel\Executor\ExecutorManager;
use Pharaonic\Laravel\Executor\Facades\Executor;

Executor::getPool();
executor()->getPool();
app(ExecutorManager::class)->getPool(); // the same instance
```

| Method | Description | Returns |
| --- | --- | --- |
| `getPool()` | The pool of executor folders | `ExecutorPool` |
| `getRecords()` | The executor records this server sees, keyed by name: its own record of an executor with `$servers`, or else the shared record | `Collection` |
| `getNextBatchNumber()` | One higher than the highest batch | `int` |
| `getIPs()` | The server's IP addresses, without `127.0.0.1` and `::1` | `array` |
| `getServer()` | The server's `EXECUTOR_SERVER` name | `?string` |
| `isServer(string $server)` | Whether a name or IP address is this server | `bool` |
| `info()` | Every executor's name, path, type, tags, servers, batch and status, keyed by name | `array` |
| `getModel()` | The record model from `pharaonic.executor.model`; throws `InvalidArgumentException` when it isn't the package model or a subclass | `class-string<Models\Executor>` |
| `withoutEvents(callable $callback)` | Runs the callback without dispatching the package [events](#events), and returns its result | `mixed` |

### Events

| Class | Properties |
| --- | --- |
| `Pharaonic\Laravel\Executor\Events\ExecutorExecuted` | `string $name`, `Models\Executor $record` |
| `Pharaonic\Laravel\Executor\Events\ExecutorRolledBack` | `string $name`, `Models\Executor $record` |
| `Pharaonic\Laravel\Executor\Events\ExecutorsReset` | `int $deleted` |

### ExecutorPool

`Pharaonic\Laravel\Executor\ExecutorPool`, returned by `Executor::getPool()`.

| Method | Description | Returns |
| --- | --- | --- |
| `addPath(string $path)` | Adds a folder of executors | `static` |
| `getPaths()` | The executor folders | `array` |

### Model

`Pharaonic\Laravel\Executor\Models\Executor`, one record per executor that has run.

| Attribute | Type | Description |
| --- | --- | --- |
| `id` | `int` | Primary key |
| `type` | `ExecutorType` | The executor's type |
| `name` | `string` | The executor's file name without `.php` |
| `server` | `?string` | The server of the record for an executor with `$servers`, or `null` for a shared record; unique together with `name` |
| `tags` | `?array` | The executor's tags |
| `servers` | `?array` | The executor's server names or IP addresses |
| `batch` | `int` | The batch of the first run |
| `executed` | `int` | How many times it has run |
| `last_executed_at` | `?CarbonInterface` | When it last ran |

| Method | Description | Returns |
| --- | --- | --- |
| `isNew()` | Whether it has never run | `bool` |
| `isExecutable()` | Whether its type is `ALWAYS` or it has never run | `bool` |
| `execute()` | Counts a run and stores its time | `void` |

### Deprecated Names

| Deprecated | Use |
| --- | --- |
| `Pharaonic\Laravel\Executor\Classes\Executor` | `Pharaonic\Laravel\Executor\Executor` |
| `Pharaonic\Laravel\Executor\Classes\ExecutorManager` | `Pharaonic\Laravel\Executor\ExecutorManager` |
| `Pharaonic\Laravel\Executor\Classes\ExecutorPool` | `Pharaonic\Laravel\Executor\ExecutorPool` |
| `Pharaonic\Laravel\Executor\Console\Concerns\RunsWithLock` | `Pharaonic\Laravel\Executor\Concerns\CanRunWithLock` |
| Container key `pharaonic.executor.manager` | `Pharaonic\Laravel\Executor\ExecutorManager` |
| `ExecutorType::Always`, `ExecutorType::Once` (12.0.x names, constants of the cases) | `ExecutorType::ALWAYS`, `ExecutorType::ONCE` |
| `execute:make`, `make:execute` | `make:executor` |
| `config`, `migrations` publish tags | `executor-config`, `executor-migrations` |

### Publish Tags

| Tag | Publishes |
| --- | --- |
| `executor-config`, `pharaonic-config` | `config/pharaonic/executor.php` |
| `executor-migrations`, `pharaonic-migrations` | The migrations, into `database/migrations` |
| `laravel-executor`, `pharaonic` | Both |
