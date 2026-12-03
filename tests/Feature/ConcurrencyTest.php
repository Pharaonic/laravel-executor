<?php

declare(strict_types=1);

/*
 * Servers that deploy at the same time run `php artisan execute` in separate
 * processes against one executors table. A ONCE executor must run once.
 * Runs on SQLite (a shared file) and, in CI, on MySQL and PostgreSQL
 * (EXECUTOR_DB, see TestCase::connection()).
 */

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Pharaonic\Laravel\Executor\Tests\TestCase;
use Symfony\Component\Process\Process;

beforeEach(function () {
    $this->dir = sys_get_temp_dir().'/pharaonic-executor-concurrency-'.bin2hex(random_bytes(4));
    File::ensureDirectoryExists($this->dir.'/executors');

    $this->connection = TestCase::connection();

    if ($this->connection['driver'] === 'sqlite') {
        touch($this->connection['database'] = $this->dir.'/database.sqlite');
    }

    $this->table = 'executors_concurrency';

    config([
        'database.connections.concurrency' => $this->connection,
        'pharaonic.executor.connection' => 'concurrency',
        'pharaonic.executor.table' => $this->table,
    ]);

    Schema::connection('concurrency')->dropIfExists($this->table);
    (new CreateExecutorsTable)->up();
    (include __DIR__.'/../../database/migrations/2026_11_02_000001_add_server_to_executors_table.php')->up();
});

afterEach(function () {
    Schema::connection('concurrency')->dropIfExists($this->table);
    DB::purge('concurrency');
    File::deleteDirectory($this->dir);
});

/**
 * Start the command in a separate PHP process.
 */
function startExecute(object $test, string $command = 'execute'): Process
{
    $process = new Process([
        PHP_BINARY,
        __DIR__.'/../Fixtures/execute.php',
        $command,
        (string) json_encode($test->connection),
        $test->table,
        $test->dir.'/executors',
    ]);
    $process->setTimeout(120);
    $process->start();

    return $process;
}

it('runs a ONCE executor once when servers deploy at the same time', function () {
    $log = $this->dir.'/runs.log';

    File::put($this->dir.'/executors/slow.php', <<<PHP
<?php

declare(strict_types=1);

use Pharaonic\Laravel\Executor\Enums\ExecutorType;
use Pharaonic\Laravel\Executor\Executor;

return new class () extends Executor {
    public \$type = ExecutorType::ONCE;

    public function up(): void
    {
        sleep(2);
        file_put_contents('{$log}', getmypid().PHP_EOL, FILE_APPEND);
    }

    public function down(): void {}
};
PHP);

    $processes = [startExecute($this), startExecute($this), startExecute($this)];

    foreach ($processes as $process) {
        $process->wait();
    }

    $outputs = array_map(fn (Process $process) => $process->getOutput().$process->getErrorOutput(), $processes);

    expect(array_map(fn (Process $process) => $process->getExitCode(), $processes))->toBe([0, 0, 0], implode("\n", $outputs))
        ->and(file($log, FILE_IGNORE_NEW_LINES))->toHaveCount(1)
        ->and(DB::connection('concurrency')->table($this->table)->where('name', 'slow')->value('executed'))->toEqual(1)
        ->and(DB::connection('concurrency')->table($this->table)->where('name', 'pharaonic:executor:lock')->count())->toBe(0)
        ->and(implode('', $outputs))->toContain('There are no executors need to be executed.');
});
