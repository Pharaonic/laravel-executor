<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;
use Pharaonic\Laravel\Executor\ExecutorServiceProvider;

// Names from 1.x, 11.x, 12.x and 13.x that keep working.
// ExecutorType::Always and ExecutorType::Once were removed in 10.0.0; see ExecutorTypeTest.

it('still creates an executor with the deprecated commands', function (string $command) {
    $this->artisan($command, ['name' => 'ClearCache'])
        ->expectsOutput("The {$command} command is deprecated. Use make:executor instead.")
        ->assertExitCode(0);

    expect(File::files(base_path('executors')))->toHaveCount(1)
        ->and(Artisan::all()[$command]->isHidden())->toBeTrue();
})->with(['execute:make', 'make:execute']);

it('still publishes with the generic tags', function () {
    expect(ServiceProvider::pathsToPublish(ExecutorServiceProvider::class, 'config'))
        ->toContain($this->app->configPath('pharaonic/executor.php'))
        ->and(ServiceProvider::pathsToPublish(ExecutorServiceProvider::class, 'migrations'))
        ->toContain($this->app->databasePath('migrations'));
});

it('keeps the 13.1 class names as aliases of the new ones', function (string $old, string $new) {
    expect(class_exists($old) || trait_exists($old))->toBeTrue()
        ->and((new ReflectionClass($old))->getName())->toBe($new);
})->with([
    ['Pharaonic\Laravel\Executor\Classes\Executor', Pharaonic\Laravel\Executor\Executor::class],
    ['Pharaonic\Laravel\Executor\Classes\ExecutorManager', Pharaonic\Laravel\Executor\ExecutorManager::class],
    ['Pharaonic\Laravel\Executor\Classes\ExecutorPool', Pharaonic\Laravel\Executor\ExecutorPool::class],
    ['Pharaonic\Laravel\Executor\Console\Concerns\RunsWithLock', Pharaonic\Laravel\Executor\Concerns\CanRunWithLock::class],
]);

it('still runs an executor that extends the 13.1 class name', function () {
    File::ensureDirectoryExists(base_path('executors'));
    File::put(base_path('executors/legacy.php'), <<<'PHP'
<?php

use Pharaonic\Laravel\Executor\Classes\Executor;
use Pharaonic\Laravel\Executor\Tests\Fixtures\Recorder;

return new class () extends Executor {
    public function up(): void
    {
        Recorder::$calls[] = 'up:legacy';
    }

    public function down(): void {}
};
PHP);

    $this->artisan('execute')->assertExitCode(0);

    expect(Pharaonic\Laravel\Executor\Tests\Fixtures\Recorder::$calls)->toBe(['up:legacy']);
});

it('still resolves the manager from the 13.1 container key', function () {
    expect($this->app->make('pharaonic.executor.manager'))
        ->toBe($this->app->make(Pharaonic\Laravel\Executor\ExecutorManager::class));
});
