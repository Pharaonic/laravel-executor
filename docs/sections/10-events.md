## Events

`execute`, `execute:rollback` and `execute:fresh` dispatch an event for every change they make to the executor records. Each event is dispatched after the change is committed: inside a database transaction of yours, it waits for the outermost commit, and it is dropped when that transaction rolls back.

| Event | Dispatched | Properties |
| --- | --- | --- |
| `Pharaonic\Laravel\Executor\Events\ExecutorExecuted` | After each executor run, once its record is stored | `string $name`, `Models\Executor $record` |
| `Pharaonic\Laravel\Executor\Events\ExecutorRolledBack` | For each record `execute:rollback` deletes, after `down()` | `string $name`, `Models\Executor $record` |
| `Pharaonic\Laravel\Executor\Events\ExecutorsReset` | When `execute:fresh` deletes the records, before it runs the executors again | `int $deleted` |

```php title="app/Providers/EventServiceProvider.php"
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Pharaonic\Laravel\Executor\Events\ExecutorExecuted;

Event::listen(function (ExecutorExecuted $event) {
    Log::info("Executor {$event->name} ran", ['executed' => $event->record->executed]);
});
```

### Turning Them Off

Turn every event off with `EXECUTOR_EVENTS=false` (the `pharaonic.executor.events` key). For one block of code, use `withoutEvents()`, which returns the callback's result:

```php
use Illuminate\Support\Facades\Artisan;
use Pharaonic\Laravel\Executor\Facades\Executor;

$code = Executor::withoutEvents(fn () => Artisan::call('execute'));
```

The scope decides when the change is made: a change made inside it stays silent even when its transaction commits after the scope ends. Scopes nest, and the previous state comes back after an exception.
