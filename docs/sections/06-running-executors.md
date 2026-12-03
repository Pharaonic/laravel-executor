## Running Executors

`php artisan execute` reads every executor file, picks the ones that should run, and runs them in file-name order.

```bash title="Terminal" no-line-numbers
php artisan execute
```

An executor runs when it has never run before, or when its type is `ALWAYS`. Executors limited to other servers are skipped.

### Batches

Every executor that runs for the first time in the same `php artisan execute` call gets the same batch number, one higher than the highest batch in the table. An `ALWAYS` executor keeps the batch of its first run; the package counts its runs and stores the time of the last one.

### Several Servers at Once

When servers deploy at the same time, `php artisan execute` takes a lock, so they run the executors one after another. The next server reads the executors table only after the lock is free, so a `ONCE` executor that another server just ran is skipped. `execute:rollback` and `execute:fresh` take the same lock.

The lock is a reserved row of the executors table, so every server that shares the table shares the lock, without any cache setup. A server that stops while holding it frees it after `pharaonic.executor.lock.seconds`. The records are read from the write connection, so a read replica that lags behind can't hide a run.

A run that takes longer than `lock.seconds` loses the lock: another server that deploys after that time takes it and runs at the same time, so a `ONCE` executor that the first server hasn't recorded yet can run twice. The lock has no heartbeat, because an executor's `up()` runs without giving control back. Keep `EXECUTOR_LOCK_SECONDS` above your slowest run.

Every record is unique per name and server (`server` is `*` for the lock row). Shared records (`server` is `null`) are not covered by that index, because databases treat each `NULL` as different; only the lock keeps them unique.

If the lock isn't free within `pharaonic.executor.lock.seconds` (600 by default), the command fails with exit code `1`:

```text no-copy no-line-numbers
Another server has been running the executors for more than 600 seconds.
```

If the lock can't be written, for example before `php artisan migrate` has added the `server` column, the command stops with exit code `1` before running any executor, and prints the reason.

### Running One Executor

Pass the executor name, which is its file name without `.php`:

```bash title="Terminal" no-line-numbers
php artisan execute 2026_01_15_120000_warm_caches
```

### Filtering by Tags

`--tags` takes a comma-separated list and runs the executors that have at least one of the tags:

```bash title="Terminal" no-line-numbers
php artisan execute --tags=cache,search
```

### Starting Over

`execute:fresh` empties the executors table and runs `php artisan execute`, so every executor runs again:

```bash title="Terminal" no-line-numbers
php artisan execute:fresh
```

:::danger Production
`execute:fresh` runs every `ONCE` executor again, and deletes the records of every server, not just this one. It asks no confirmation, in production too, so never put it in a deploy script. Use it in local and testing environments.
:::
