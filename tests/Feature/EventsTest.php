<?php

declare(strict_types=1);

/*
 * The package events wait for the outermost commit of the executors
 * connection, never fire for rolled-back changes, and can be turned off by
 * configuration or for one callback.
 */

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Pharaonic\Laravel\Executor\Events\ExecutorExecuted;
use Pharaonic\Laravel\Executor\Events\ExecutorRolledBack;
use Pharaonic\Laravel\Executor\Events\ExecutorsReset;
use Pharaonic\Laravel\Executor\Facades\Executor as ExecutorFacade;
use Pharaonic\Laravel\Executor\Models\Executor;
use Pharaonic\Laravel\Executor\Services\AfterCommit;

beforeEach(function () {
    $this->events = [];

    Event::listen([ExecutorExecuted::class, ExecutorRolledBack::class, ExecutorsReset::class], function (object $event): void {
        $this->events[] = match (true) {
            $event instanceof ExecutorExecuted => ['executed', $event->name, $event->record->executed, DB::transactionLevel()],
            $event instanceof ExecutorRolledBack => ['rolled back', $event->name, $event->record->batch, DB::transactionLevel()],
            $event instanceof ExecutorsReset => ['reset', $event->deleted, null, DB::transactionLevel()],
        };
    });
});

it('dispatches one event per run with the record', function () {
    $this->writeExecutor('always');
    $this->writeExecutor('once', 'public $type = ExecutorType::ONCE;');

    $this->artisan('execute');
    $this->artisan('execute');

    expect($this->events)->toBe([
        ['executed', 'always', 1, 0],
        ['executed', 'once', 1, 0],
        ['executed', 'always', 2, 0],
    ]);
});

it('dispatches nothing when nothing runs', function () {
    $this->artisan('execute')->assertExitCode(0);
    $this->artisan('execute:rollback')->assertExitCode(0);

    expect($this->events)->toBe([]);
});

it('dispatches an event per rolled-back record', function () {
    $this->writeExecutor('first', 'public $type = ExecutorType::ONCE;');
    $this->writeExecutor('second', 'public $type = ExecutorType::ONCE;');
    $this->artisan('execute');
    $this->events = [];

    $this->artisan('execute:rollback');

    expect($this->events)->toEqualCanonicalizing([
        ['rolled back', 'first', 1, 0],
        ['rolled back', 'second', 1, 0],
    ]);
});

it('dispatches the reset before running the executors again', function () {
    $this->writeExecutor('once', 'public $type = ExecutorType::ONCE;');
    $this->artisan('execute');
    $this->events = [];

    $this->artisan('execute:fresh');

    expect($this->events)->toBe([
        ['reset', 1, null, 0],
        ['executed', 'once', 1, 0],
    ]);
});

it('waits for the outermost commit of a caller transaction', function () {
    $this->writeExecutor('always');

    DB::transaction(function (): void {
        Artisan::call('execute');

        expect($this->events)->toBe([]);
    });

    expect($this->events)->toBe([['executed', 'always', 1, 0]]);
});

it('dispatches nothing for an inner commit followed by an outer rollback', function () {
    $this->writeExecutor('always');

    DB::beginTransaction();
    DB::transaction(fn () => Artisan::call('execute'));
    DB::rollBack();

    expect($this->events)->toBe([])
        ->and(Executor::query()->count())->toBe(0)
        ->and(AfterCommit::instance()->isPending('testing'))->toBeFalse();
});

it('turns the events off through the configuration', function () {
    config(['pharaonic.executor.events' => false]);
    $this->writeExecutor('always');

    $this->artisan('execute');

    expect($this->events)->toBe([])
        ->and(Executor::query()->count())->toBe(1);
});

it('suppresses the events in a scope and returns the callback result', function () {
    $this->writeExecutor('always');

    $code = ExecutorFacade::withoutEvents(fn () => Artisan::call('execute'));
    Artisan::call('execute');

    expect($code)->toBe(0)
        ->and($this->events)->toBe([['executed', 'always', 2, 0]]);
});

it('restores the outer scope after a nested one and after an exception', function () {
    $this->writeExecutor('always');

    ExecutorFacade::withoutEvents(function (): void {
        ExecutorFacade::withoutEvents(fn () => Artisan::call('execute'));
        Artisan::call('execute');
    });

    expect(fn () => ExecutorFacade::withoutEvents(function (): void {
        throw new RuntimeException('Boom');
    }))->toThrow(RuntimeException::class, 'Boom');

    Artisan::call('execute');

    expect($this->events)->toBe([['executed', 'always', 3, 0]]);
});

it('keeps a change suppressed when its commit comes after the scope ended', function () {
    $this->writeExecutor('always');

    DB::beginTransaction();
    ExecutorFacade::withoutEvents(fn () => Artisan::call('execute'));
    DB::commit();

    expect($this->events)->toBe([])
        ->and(Executor::query()->value('executed'))->toBe(1);
});

it('isolates consecutive runs in one process', function () {
    $this->writeExecutor('always');

    foreach (range(1, 3) as $round) {
        DB::beginTransaction();
        ExecutorFacade::withoutEvents(fn () => Artisan::call('execute'));
        DB::rollBack();

        Artisan::call('execute');
    }

    expect(array_column($this->events, 2))->toBe([1, 2, 3])
        ->and(AfterCommit::instance()->isPending('testing'))->toBeFalse();
});
