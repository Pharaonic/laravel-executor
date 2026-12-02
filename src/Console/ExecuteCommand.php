<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Executor\Console;

use Illuminate\Console\Command;
use Pharaonic\Laravel\Executor\Concerns\CanRunWithLock;
use Pharaonic\Laravel\Executor\Facades\Executor as ExecutorFacade;

class ExecuteCommand extends Command
{
    use CanRunWithLock;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'execute {name?}
                            {--tags= : Execute the executor with the specified tags}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync the executors and execute them.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        return $this->withLock(fn () => $this->runExecutors());
    }

    /**
     * Run the executors that should run.
     */
    private function runExecutors(): void
    {
        $items = ExecutorFacade::getPool()
            ->collect(ExecutorFacade::getRecords())
            ->getItems();

        $name = $this->argument('name');
        $tags = $this->option('tags');
        $tags = is_string($tags) && $tags !== '' ? explode(',', $tags) : [];
        $toRun = [];

        foreach ($items as $item) {
            if ($name && $item->name != $name) {
                continue;
            }

            if ($tags && ! array_filter($tags, fn ($tag) => in_array($tag, $item->executor->tags))) {
                continue;
            }

            if ($item->isExecutable()) {
                $toRun[] = $item;
            }
        }

        if (empty($toRun)) {
            $this->warn('There are no executors need to be executed.');
        } else {
            $batch = ExecutorFacade::getNextBatchNumber();

            foreach ($toRun as $item) {
                $this->info("Executing {$item->name}...");

                $item->run($batch);
            }
        }
    }
}
