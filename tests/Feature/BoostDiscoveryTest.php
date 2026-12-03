<?php

declare(strict_types=1);

/*
 * `php artisan boost:install` in an application that requires the package
 * installs its guideline and its skill. laravel/boost is a development
 * dependency; the test is skipped only where it is not installed.
 */

use Illuminate\Support\Facades\File;
use Laravel\Boost\BoostServiceProvider;
use Symfony\Component\Process\Process;

beforeEach(function () {
    if (! class_exists(BoostServiceProvider::class)) {
        $this->markTestSkipped('laravel/boost is not installed with these dependencies.');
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
    // A non-interactive install adds only the packages boost.json selects.
    File::put($this->dir.'/boost.json', (string) json_encode([
        'agents' => ['claude_code'],
        'guidelines' => true,
        'skills' => [],
        'mcp' => false,
        'packages' => ['pharaonic/laravel-executor'],
    ]));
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

    expect($this->dir.'/.claude/skills/executor-development/SKILL.md')->toBeFile();
});
