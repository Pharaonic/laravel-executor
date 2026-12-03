<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Executor;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Pharaonic\Laravel\Executor\Models\Executor;
use Pharaonic\Laravel\Executor\Services\ExecutorEvents;
use Pharaonic\Laravel\Executor\Support\ExecutorItem;

/**
 * @phpstan-import-type ExecutorInfo from ExecutorItem
 */
class ExecutorManager
{
    /**
     * The executor pool instance.
     */
    protected ExecutorPool $pool;

    /**
     * The server IPs.
     *
     * @var array<int, string>
     */
    protected array $ips = [];

    public function __construct()
    {
        $this->pool = new ExecutorPool;
    }

    /**
     * Get the executor pool instance.
     *
     * @return ExecutorPool
     */
    public function getPool()
    {
        return $this->pool;
    }

    /**
     * Get the executor records of this server, keyed by name: its own record
     * of an executor limited to servers, or else the shared record.
     *
     * @return Collection<array-key, Executor>
     */
    public function getRecords()
    {
        // Read from the write connection, so a replica that lags behind
        // never hides a record another server has just written.
        $query = $this->newQuery();
        $query->useWritePdo();
        $records = [];

        foreach ($query->get() as $record) {
            if ($record->server === null || $this->isServer($record->server)) {
                $records[] = $record;
            }
        }

        return collect($records)
            ->sortBy(fn (Executor $record) => $record->server === null ? 0 : 1)
            ->keyBy('name');
    }

    /**
     * Get info about all executors.
     *
     * @return array<string, ExecutorInfo>
     */
    public function info()
    {
        return $this->pool
            ->collect($this->getRecords())
            ->info();
    }

    /**
     * Get the next batch number.
     *
     * @return int
     */
    public function getNextBatchNumber()
    {
        $query = $this->newQuery();
        $query->useWritePdo();
        $batch = $query->max('batch');

        return (is_numeric($batch) ? (int) $batch : 0) + 1;
    }

    /**
     * Get the model class of the executor records, from `pharaonic.executor.model`.
     *
     * @return class-string<Executor>
     *
     * @throws InvalidArgumentException When the configured class is not the package model or a subclass of it.
     */
    public function getModel(): string
    {
        $model = config('pharaonic.executor.model') ?? Executor::class;

        if (! is_string($model) || ! is_a($model, Executor::class, true)) {
            throw new InvalidArgumentException('The executor model must be '.Executor::class.' or a subclass of it.');
        }

        return $model;
    }

    /**
     * Run the callback without dispatching the package events for the
     * changes it makes, and return its result. Scopes nest, and the previous
     * state comes back even when the callback throws.
     *
     * @template TResult
     *
     * @param  callable(): TResult  $callback
     * @return TResult
     */
    public function withoutEvents(callable $callback): mixed
    {
        return ExecutorEvents::instance()->without($callback);
    }

    /**
     * Get the name of this server, from `pharaonic.executor.server`.
     *
     * @return string|null
     */
    public function getServer()
    {
        $server = config('pharaonic.executor.server');

        return is_string($server) && $server !== '' ? $server : null;
    }

    /**
     * Determine if a server name or IP address is this server.
     *
     * @return bool
     */
    public function isServer(string $server)
    {
        return $server === $this->getServer() || in_array($server, $this->getIPs(), true);
    }

    /**
     * Start a query on the configured executor model.
     *
     * @return Builder<Executor>
     */
    protected function newQuery(): Builder
    {
        return $this->getModel()::query();
    }

    /**
     * Get the server IPs.
     *
     * @return array<int, string>
     */
    public function getIPs()
    {
        if (! empty($this->ips)) {
            return $this->ips;
        }

        $addresses = dot(net_get_interfaces() ?: [])->get('*.unicast.*.address');

        return $this->ips = array_values(array_filter(
            is_array($addresses) ? $addresses : [],
            fn ($ip) => is_string($ip) && ! in_array($ip, ['127.0.0.1', '::1'], true)
        ));
    }
}
