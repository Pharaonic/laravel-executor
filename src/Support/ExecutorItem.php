<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Executor\Support;

use Pharaonic\Laravel\Executor\Enums\ExecutorType;
use Pharaonic\Laravel\Executor\Events\ExecutorExecuted;
use Pharaonic\Laravel\Executor\Executor;
use Pharaonic\Laravel\Executor\Facades\Executor as ExecutorFacade;
use Pharaonic\Laravel\Executor\Models\Executor as Model;
use Pharaonic\Laravel\Executor\Services\ExecutorEvents;
use Symfony\Component\Finder\SplFileInfo;

/**
 * @internal
 *
 * @phpstan-type ExecutorInfo array{name: string, path: string|false, type: ExecutorType, tags: array<array-key, mixed>|null, servers: array<array-key, mixed>|null, batch: int|null, executed: bool}
 */
class ExecutorItem
{
    /**
     * The executor instance.
     */
    public Executor $executor;

    /**
     * The associated executor model.
     */
    public ?Model $model = null;

    /**
     * The name of the executor.
     */
    public string $name;

    /**
     * The file associated with the executor.
     *
     * @param  Executor  $executor
     * @param  SplFileInfo  $file
     * @param  string  $name
     * @param  Model|null  $model
     */
    public SplFileInfo $file;

    public function __construct(Executor $executor, SplFileInfo $file, string $name, ?Model $model = null)
    {
        $this->executor = $executor;
        $this->file = $file;
        $this->name = $name;
        $this->model = $model;
    }

    /**
     * Get info about the executor.
     *
     * @return ExecutorInfo
     */
    public function info(): array
    {
        return [
            'name' => $this->name,
            'path' => $this->file->getRealPath(),
            'type' => $this->executor->type,
            'tags' => $this->executor->tags ?: null,
            'servers' => $this->executor->servers ?: null,
            'batch' => $this->model?->batch,
            'executed' => $this->model?->executed > 0,
        ];
    }

    /**
     * Determine if the executor is executable.
     */
    public function isExecutable(): bool
    {
        if (! $this->runsHere()) {
            return false;
        }

        if (! $this->model) {
            return true;
        }

        $this->model->fill([
            'type' => $this->executor->type,
            'tags' => $this->executor->tags ?: null,
            'servers' => $this->executor->servers ?: null,
        ]);

        return $this->model->isExecutable();
    }

    /**
     * Get the server this executor keeps its record for: the first of its
     * servers that names this server or one of its addresses, or null when
     * it runs on every server.
     */
    public function server(): ?string
    {
        foreach ($this->executor->servers as $server) {
            if (is_string($server) && ExecutorFacade::isServer($server)) {
                return $server;
            }
        }

        return null;
    }

    /**
     * Determine if the executor runs on this server.
     */
    public function runsHere(): bool
    {
        return empty($this->executor->servers) || $this->server() !== null;
    }

    /**
     * Run the executor, save its record, then dispatch ExecutorExecuted.
     */
    public function run(int $nextBatch): void
    {
        $this->executor->up();

        if (! $this->model) {
            $model = ExecutorFacade::getModel();

            $this->model = new $model([
                'type' => $this->executor->type,
                'name' => $this->name,
                'server' => $this->server(),
                'tags' => $this->executor->tags,
                'servers' => $this->executor->servers ?: null,
                'batch' => $nextBatch,
                'executed' => 1,
                'last_executed_at' => now(),
            ]);
            $this->model->save();
        } else {
            $this->model->execute();
        }

        ExecutorEvents::instance()->dispatch($this->model->getConnection(), new ExecutorExecuted($this->name, $this->model));
    }

    /**
     * Rollback the executor.
     */
    public function rollback(): void
    {
        $this->executor->down();
    }
}
