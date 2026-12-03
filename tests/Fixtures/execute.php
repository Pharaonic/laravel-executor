<?php

declare(strict_types=1);

/*
 * Runs one Artisan command of the package in a separate process, the way a
 * server runs it during a deploy. Used by ConcurrencyTest:
 *
 *   php tests/Fixtures/execute.php <command> <connection-json> <table> <executors-dir>
 *
 * Prints the command output and exits with its exit code.
 */

use Illuminate\Contracts\Console\Kernel;
use Orchestra\Testbench\Foundation\Application;
use Pharaonic\Laravel\Executor\ExecutorServiceProvider;
use Pharaonic\Laravel\Executor\Facades\Executor;

require __DIR__.'/../../vendor/autoload.php';

[, $command, $connection, $table, $directory] = $argv;

$app = Application::create(options: ['extra' => ['providers' => [ExecutorServiceProvider::class]]]);

$app['config']->set('database.connections.concurrency', json_decode($connection, true));
$app['config']->set('pharaonic.executor.connection', 'concurrency');
$app['config']->set('pharaonic.executor.table', $table);

Executor::getPool()->addPath($directory);

$kernel = $app->make(Kernel::class);
$code = $kernel->call($command);
echo $kernel->output();

exit($code);
