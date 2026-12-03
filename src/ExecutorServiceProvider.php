<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Executor;

use Composer\InstalledVersions;
use Illuminate\Database\Events\TransactionBeginning;
use Illuminate\Database\Events\TransactionCommitted;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\Executor\Console\ExecuteCommand;
use Pharaonic\Laravel\Executor\Console\ExecuteFreshCommand;
use Pharaonic\Laravel\Executor\Console\ExecuteMakeCommand;
use Pharaonic\Laravel\Executor\Console\ExecuteRollbackCommand;
use Pharaonic\Laravel\Executor\Console\ExecuteStatusCommand;
use Pharaonic\Laravel\Executor\Console\MakeExecuteCommand;
use Pharaonic\Laravel\Executor\Console\MakeExecutorCommand;
use Pharaonic\Laravel\Executor\Services\AfterCommit;
use Pharaonic\Laravel\Executor\Services\ExecutorEvents;

class ExecutorServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../config/executor.php', 'pharaonic.executor');

        // One manager for dependency injection, the facade, executor() and the
        // 1.x-12.2 container key.
        $this->app->singleton(ExecutorManager::class);
        $this->app->alias(ExecutorManager::class, 'pharaonic.executor.manager');

        $this->app->singleton(AfterCommit::class);
        $this->app->alias(AfterCommit::class, AfterCommit::KEY);
        $this->app->singleton(ExecutorEvents::class);
        $this->app->alias(ExecutorEvents::class, ExecutorEvents::KEY);
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        Event::listen(TransactionBeginning::class, function (TransactionBeginning $event): void {
            AfterCommit::instance()->began($event);
        });
        Event::listen(TransactionCommitted::class, function (TransactionCommitted $event): void {
            AfterCommit::instance()->committed($event);
        });
        Event::listen(TransactionRolledBack::class, function (TransactionRolledBack $event): void {
            AfterCommit::instance()->rolledBack($event);
        });

        if ($this->app->runningInConsole()) {
            AboutCommand::add('Pharaonic', [
                'Executor' => InstalledVersions::getPrettyVersion('pharaonic/laravel-executor') ?? 'unknown',
            ]);

            // `config` and `migrations` are the 1.x tags, kept for compatibility.
            $this->publishes([
                __DIR__.'/../config/executor.php' => $this->app->configPath('pharaonic/executor.php'),
            ], ['pharaonic', 'laravel-executor', 'pharaonic-config', 'executor-config', 'config']);

            $this->publishes([
                __DIR__.'/../database/migrations' => $this->app->databasePath('migrations'),
            ], ['pharaonic', 'laravel-executor', 'pharaonic-migrations', 'executor-migrations', 'migrations']);

            $this->commands([
                MakeExecutorCommand::class,
                ExecuteMakeCommand::class,
                MakeExecuteCommand::class,
                ExecuteCommand::class,
                ExecuteRollbackCommand::class,
                ExecuteFreshCommand::class,
                ExecuteStatusCommand::class,
            ]);
        }
    }
}
