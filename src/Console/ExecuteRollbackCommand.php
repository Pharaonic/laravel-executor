<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Executor\Console;

use Illuminate\Console\Command;
use Pharaonic\Laravel\Executor\Concerns\CanRunWithLock;
use Pharaonic\Laravel\Executor\Events\ExecutorRolledBack;
use Pharaonic\Laravel\Executor\Facades\Executor as ExecutorFacade;
use Pharaonic\Laravel\Executor\Models\Executor;
use Pharaonic\Laravel\Executor\Services\ExecutorEvents;

class ExecuteRollbackCommand extends Command
{
    use CanRunWithLock;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'execute:rollback
                            {--steps=1 : The number of executors to rollback}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Rollback the latest executors that have been inserted.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        return $this->withLock(fn () => $this->rollback());
    }

    /**
     * Roll back the latest batches of this server.
     */
    private function rollback(): void
    {
        $steps = $this->option('steps');
        $records = ExecutorFacade::getRecords();
        $items = ExecutorFacade::getPool()->collect($records)->getItems();

        // The records of an executor limited to other servers stay for them.
        $records = $records->reject(fn (Executor $record) => isset($items[$record->name]) && ! $items[$record->name]->runsHere());

        $batches = $records->pluck('batch')
            ->filter(fn ($batch) => is_int($batch))
            ->unique()
            ->sortDesc()
            ->take(is_numeric($steps) ? (int) $steps : 1)
            ->all();

        if (empty($batches)) {
            $this->warn('There are no executors has been found.');

            return;
        }

        foreach ($items as $item) {
            if ($item->model && $item->runsHere() && in_array($item->model->batch, $batches)) {
                $this->info("Rolling back {$item->name}...");

                $item->rollback();
            }
        }

        $deleted = $records->whereIn('batch', $batches);
        ExecutorFacade::getModel()::query()->whereKey($deleted->pluck('id')->all())->delete();

        foreach ($deleted as $record) {
            ExecutorEvents::instance()->dispatch($record->getConnection(), new ExecutorRolledBack($record->name, $record));
        }

        $this->info('Executors has been rollback successfully.');
    }
}
