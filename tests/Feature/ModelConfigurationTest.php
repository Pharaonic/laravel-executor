<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schema;
use Pharaonic\Laravel\Executor\Facades\Executor as ExecutorFacade;
use Pharaonic\Laravel\Executor\Models\Executor;
use Pharaonic\Laravel\Executor\Tests\Fixtures\CustomExecutorModel;
use Pharaonic\Laravel\Executor\Tests\Fixtures\Recorder;

beforeEach(fn () => CustomExecutorModel::$saved = []);

it('uses the package model by default', function () {
    expect(ExecutorFacade::getModel())->toBe(Executor::class);
});

it('stores, reads and rolls back the records through the configured model', function () {
    config(['pharaonic.executor.model' => CustomExecutorModel::class]);
    $this->writeExecutor('once', 'public $type = ExecutorType::ONCE;');

    $this->artisan('execute')->assertExitCode(0);
    $this->artisan('execute')->expectsOutput('There are no executors need to be executed.');

    expect(CustomExecutorModel::$saved)->toBe(['once'])
        ->and(ExecutorFacade::getRecords()->first())->toBeInstanceOf(CustomExecutorModel::class);

    $this->artisan('execute:rollback')->assertExitCode(0);

    expect(Recorder::$calls)->toBe(['up:once', 'down:once'])
        ->and(Executor::query()->count())->toBe(0);
});

it('refuses a model that is not the package model', function () {
    config(['pharaonic.executor.model' => stdClass::class]);

    ExecutorFacade::getModel();
})->throws(InvalidArgumentException::class, 'The executor model must be');

it('writes to a non-default connection and table', function () {
    config([
        'database.connections.executors' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        'pharaonic.executor.connection' => 'executors',
        'pharaonic.executor.table' => 'deploy_tasks',
    ]);
    $this->artisan('migrate', ['--database' => 'executors', '--path' => realpath(__DIR__.'/../../database/migrations'), '--realpath' => true]);
    $this->writeExecutor('once', 'public $type = ExecutorType::ONCE;');

    $this->artisan('execute')->assertExitCode(0);

    expect(Schema::connection('executors')->hasTable('deploy_tasks'))->toBeTrue()
        ->and(Executor::query()->pluck('name')->all())->toBe(['once'])
        ->and(Executor::query()->first()?->getConnectionName())->toBe('executors')
        ->and(Schema::connection('testing')->hasTable('executors'))->toBeTrue()
        ->and(Illuminate\Support\Facades\DB::connection('testing')->table('executors')->count())->toBe(0);

    $this->artisan('execute:rollback')->assertExitCode(0);

    expect(Executor::query()->count())->toBe(0);
});
