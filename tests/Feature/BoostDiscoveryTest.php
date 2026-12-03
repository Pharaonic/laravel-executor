<?php

declare(strict_types=1);

/*
 * `php artisan boost:install` in an application that requires the package
 * installs its guideline and, with Boost 2, its skill. laravel/boost is a
 * development dependency that keeps the lowest Laravel of the line, so the
 * lowest dependencies install a Boost without package discovery and skip
 * this test; the highest dependencies run it.
 */

use Composer\InstalledVersions;
use Illuminate\Support\Facades\File;
use Laravel\Boost\BoostServiceProvider;
use Symfony\Component\Process\Process;

beforeEach(function () {
    if (! class_exists(BoostServiceProvider::class)) {
        $this->markTestSkipped('laravel/boost is not installed with these dependencies.');
    }

    // Boost discovers package guidelines since 1.3.0, which needs a newer
    // Laravel than the lowest dependencies install.
    if (version_compare((string) InstalledVersions::getVersion('laravel/boost'), '1.3.0', '<')) {
        $this->markTestSkipped('This laravel/boost version does not discover package guidelines.');
    }

    $this->dir = sys_get_temp_dir().'/pharaonic-executor-boost-'.bin2hex(random_bytes(4));
    $package = $this->dir.'/vendor/pharaonic/laravel-executor';

    File::ensureDirectoryExists($package);
    File::ensureDirectoryExists($this->dir.'/app');
    File::copyDirectory(__DIR__.'/../../resources', $package.'/resources');
    File::copy(__DIR__.'/../../composer.json', $package.'/composer.json');

    File::put($this->dir.'/composer.json', (string) json_encode([
        'require' => ['pharaonic/laravel-executor' => '*'],
    ]));
    File::put($this->dir.'/composer.lock', (string) json_encode([
        'packages' => [['name' => 'pharaonic/laravel-executor', 'version' => '1.0.0']],
        'packages-dev' => [],
    ]));
    // A non-interactive install adds only the packages boost.json selects:
    // under `packages` on Boost 2, under `guidelines` on Boost 1.
    File::put($this->dir.'/boost.json', (string) json_encode(
        version_compare((string) InstalledVersions::getVersion('laravel/boost'), '2.0.0', '>=')
            ? ['agents' => ['claude_code'], 'guidelines' => true, 'skills' => [], 'mcp' => false, 'packages' => ['pharaonic/laravel-executor']]
            : ['agents' => ['claude_code'], 'guidelines' => ['pharaonic/laravel-executor']],
    ));
});

afterEach(function () {
    if (isset($this->dir)) {
        File::deleteDirectory($this->dir);
    }
});

it('installs the guideline and the skill with boost:install', function () {
    $process = new Process([PHP_BINARY, __DIR__.'/../Fixtures/boost-install.php', $this->dir], $this->dir);
    $process->setTimeout(120);
    $process->run();

    expect($process->getExitCode())->toBe(0, $process->getOutput().$process->getErrorOutput());

    $guidelines = collect(['AGENTS.md', 'CLAUDE.md'])
        ->map(fn (string $file): string => $this->dir.'/'.$file)
        ->filter(fn (string $path): bool => is_file($path))
        ->map(fn (string $path): string => (string) file_get_contents($path))
        ->implode("\n");

    expect($guidelines)->toContain('pharaonic/laravel-executor');

    if (version_compare((string) InstalledVersions::getVersion('laravel/boost'), '2.0.0', '>=')) {
        expect($this->dir.'/.claude/skills/executor-development/SKILL.md')->toBeFile();
    }
});
