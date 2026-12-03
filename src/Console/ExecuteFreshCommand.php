<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Executor\Console;

use Illuminate\Console\Command;
use Pharaonic\Laravel\Executor\Concerns\CanRunWithLock;
use Pharaonic\Laravel\Executor\Events\ExecutorsReset;
use Pharaonic\Laravel\Executor\Facades\Executor;
use Pharaonic\Laravel\Executor\Services\ExecutorEvents;

class ExecuteFreshCommand extends Command
{
    use CanRunWithLock;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'execute:fresh';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Drop all executors and re-create them then execute them';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $code = $this->withLock(function (): void {
            $query = Executor::getModel()::query();
            $deleted = $query->delete();

            ExecutorEvents::instance()->dispatch($query->getConnection(), new ExecutorsReset(is_int($deleted) ? $deleted : 0));
        });

        return $code === 0 ? $this->call('execute') : $code;
    }
}
