<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Executor\Facades;

use Illuminate\Support\Facades\Facade;
use Pharaonic\Laravel\Executor\ExecutorManager;

/**
 * @method static \Pharaonic\Laravel\Executor\ExecutorPool getPool()
 * @method static class-string<\Pharaonic\Laravel\Executor\Models\Executor> getModel()
 * @method static mixed withoutEvents(callable $callback)
 * @method static \Illuminate\Support\Collection<array-key, \Pharaonic\Laravel\Executor\Models\Executor> getRecords()
 * @method static int getNextBatchNumber()
 * @method static array<int, string> getIPs()
 * @method static string|null getServer()
 * @method static bool isServer(string $server)
 * @method static array<string, array{name: string, path: string|false, type: \Pharaonic\Laravel\Executor\Enums\ExecutorType, tags: array<array-key, mixed>|null, servers: array<array-key, mixed>|null, batch: int|null, executed: bool}> info()
 *
 * @see \Pharaonic\Laravel\Executor\ExecutorManager
 */
class Executor extends Facade
{
    protected static function getFacadeAccessor()
    {
        return ExecutorManager::class;
    }
}
