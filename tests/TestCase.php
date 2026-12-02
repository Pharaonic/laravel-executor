<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Executor\Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Orchestra\Testbench\TestCase as Orchestra;
use Pharaonic\Laravel\Executor\ExecutorServiceProvider;
use Pharaonic\Laravel\Executor\Tests\Fixtures\Recorder;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        File::deleteDirectory(base_path('executors'));
        File::deleteDirectory(base_path('custom-executors'));
        Recorder::$calls = [];
    }

    protected function getPackageProviders($app)
    {
        return [ExecutorServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', self::connection());
        $app['config']->set('pharaonic.executor.connection', 'testing');
    }

    /**
     * SQLite in memory, or the server named by EXECUTOR_DB (mysql or pgsql)
     * with EXECUTOR_DB_HOST, _PORT, _DATABASE, _USERNAME and _PASSWORD.
     *
     * @return array<string, mixed>
     */
    public static function connection(): array
    {
        $engine = getenv('EXECUTOR_DB') ?: 'sqlite';

        if ($engine === 'sqlite') {
            return ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''];
        }

        $env = fn (string $key, string $default): string => getenv('EXECUTOR_DB_'.$key) ?: $default;

        return [
            'driver' => $engine,
            'host' => $env('HOST', '127.0.0.1'),
            'port' => $env('PORT', $engine === 'pgsql' ? '5432' : '3306'),
            'database' => $env('DATABASE', 'executor'),
            'username' => $env('USERNAME', $engine === 'pgsql' ? 'postgres' : 'root'),
            'password' => $env('PASSWORD', ''),
            'charset' => $engine === 'pgsql' ? 'utf8' : 'utf8mb4',
            'collation' => $engine === 'pgsql' ? null : 'utf8mb4_unicode_ci',
            'prefix' => '',
            'schema' => 'public',
        ];
    }

    public function refreshDatabase()
    {
        if ($this->usingInMemoryDatabase()) {
            $this->refreshInMemoryDatabase();

            return;
        }

        // The package events wait for real commits, so tests on a database
        // server are not wrapped in a transaction.
        $this->artisan('migrate:fresh');
        $this->app[Kernel::class]->setArtisan(null);
    }

    /**
     * Write an executor file that records its up() and down() calls.
     */
    protected function writeExecutor(string $name, string $properties = '', string $directory = 'executors'): string
    {
        File::ensureDirectoryExists($dir = base_path($directory));

        File::put($path = $dir.DIRECTORY_SEPARATOR.$name.'.php', <<<PHP
<?php

use Pharaonic\Laravel\Executor\Executor;
use Pharaonic\Laravel\Executor\Enums\ExecutorType;
use Pharaonic\Laravel\Executor\Tests\Fixtures\Recorder;

return new class () extends Executor {
    {$properties}

    public function up(): void
    {
        Recorder::\$calls[] = 'up:{$name}';
    }

    public function down(): void
    {
        Recorder::\$calls[] = 'down:{$name}';
    }
};
PHP);

        return $path;
    }
}
