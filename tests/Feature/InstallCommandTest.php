<?php

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Process;

/**
 * Point the application at a throwaway folder that has only the given files, and fake every process.
 *
 * @param  array<string, string>  $files
 */
function useApp(array $files = [], ?string $failingProcess = null): string
{
    Process::fake(fn ($process) => Process::result(exitCode: $process->command === $failingProcess ? 1 : 0));

    $base = str_replace('\\', '/', sys_get_temp_dir()).'/wb-command-'.uniqid();
    $files += [
        'package.json' => '{"private": true}',
        'vite.config.js' => "import laravel from 'laravel-vite-plugin';\nexport default {\n    plugins: [laravel(['resources/js/app.js'])],\n};\n",
    ];

    foreach ($files as $path => $content) {
        (new Filesystem)->ensureDirectoryExists(dirname("{$base}/{$path}"));
        (new Filesystem)->put("{$base}/{$path}", $content);
    }

    app()->setBasePath($base);
    config()->set('view.paths', ["{$base}/resources/views"]);
    config()->set('livewire.component_layout', 'layouts::app');
    config()->set('livewire.component_namespaces', ['layouts' => "{$base}/resources/views/layouts"]);

    return $base;
}

it('installs and builds in the application folder', function () {
    $base = useApp();

    $this->artisan('wire-bootstrap:install')->expectsOutputToContain('wire-bootstrap is ready')->assertSuccessful();

    foreach (['npm install', 'npm run build'] as $command) {
        Process::assertRan(fn ($process) => $process->command === $command && $process->path === $base);
    }

    Process::assertRanTimes(fn () => true, 2);
    expect(file_exists("{$base}/resources/views/layouts/app.blade.php"))->toBeTrue();
});

it('uses the package manager of the lock file', function (string $lock, string $manager) {
    useApp([$lock => '']);

    $this->artisan('wire-bootstrap:install')->assertSuccessful();

    Process::assertRan("{$manager} install");
    Process::assertRan("{$manager} run build");
})->with([
    ['package-lock.json', 'npm'],
    ['pnpm-lock.yaml', 'pnpm'],
    ['yarn.lock', 'yarn'],
    ['bun.lock', 'bun'],
    ['bun.lockb', 'bun'],
]);

it('fails when a step fails and says what to do', function (string $failing, string $notRun) {
    useApp(failingProcess: $failing);

    $this->artisan('wire-bootstrap:install')
        ->expectsOutputToContain("`{$failing}` failed")
        ->doesntExpectOutputToContain('wire-bootstrap is ready')
        ->assertFailed();

    Process::assertNotRan($notRun);
})->with([['npm install', 'npm run build'], ['npm run build', 'composer require livewire/blaze']]);

it('explains the sass 2 conflict when npm install fails', function () {
    useApp(['package.json' => '{"devDependencies": {"sass": "^2.3.0"}}'], failingProcess: 'npm install');

    $this->artisan('wire-bootstrap:install')->expectsOutputToContain('"overrides"')->assertFailed();
});

it('fails without a usable package.json', function () {
    useApp(['package.json' => '{nope']);

    $this->artisan('wire-bootstrap:install')
        ->doesntExpectOutputToContain('wire-bootstrap is ready')
        ->assertFailed();

    Process::assertNothingRan();
});

it('does not say it is ready while manual steps remain', function () {
    useApp(['vite.config.js' => 'export default {};']);

    $this->artisan('wire-bootstrap:install')
        ->expectsOutputToContain('by hand')
        ->doesntExpectOutputToContain('wire-bootstrap is ready')
        ->assertSuccessful();
});

it('writes and runs nothing in a dry run', function () {
    $base = useApp(['resources/js/app.js' => "console.log('mine');\n"]);

    $this->artisan('wire-bootstrap:install', ['--dry-run' => true])
        ->expectsOutputToContain('resources/scss/app.scss')
        ->expectsOutputToContain("+ import './wire-bootstrap-setup';")
        ->expectsOutputToContain('Would run: npm install')
        ->doesntExpectOutputToContain('wire-bootstrap is ready')
        ->assertSuccessful();

    Process::assertNothingRan();
    expect((new Filesystem)->allFiles($base))->toHaveCount(3);
});

it('still accepts the old blaze option', function () {
    useApp();

    $this->artisan('wire-bootstrap:install', ['--no-blaze' => true])
        ->expectsOutputToContain('--no-blaze')
        ->assertSuccessful();
});

it('publishes the layout where livewire looks for it', function (string $layout, string $path) {
    $base = useApp();
    config()->set('livewire.component_layout', $layout);
    config()->set('livewire.component_namespaces.shell', "{$base}/shell");

    $this->artisan('wire-bootstrap:install', ['--no-npm' => true])->assertSuccessful();

    expect(file_exists("{$base}/{$path}"))->toBeTrue();
})->with([
    ['layouts::app', 'resources/views/layouts/app.blade.php'],
    ['shell::admin.main', 'shell/admin/main.blade.php'],
    ['components.layouts.app', 'resources/views/components/layouts/app.blade.php'],
]);

it('ignores the livewire 3 layout setting', function () {
    $base = useApp();
    config()->set('livewire.component_layout', null);
    config()->set('livewire.layout', 'components.layouts.old');

    $this->artisan('wire-bootstrap:install', ['--no-npm' => true])->assertSuccessful();

    expect(file_exists("{$base}/resources/views/layouts/app.blade.php"))->toBeTrue()
        ->and(file_exists("{$base}/resources/views/components/layouts/old.blade.php"))->toBeFalse();
});

it('reports a layout namespace that nothing registers', function () {
    $base = useApp();
    config()->set('livewire.component_layout', 'nowhere::app');

    $this->artisan('wire-bootstrap:install', ['--no-npm' => true])
        ->expectsOutputToContain('nowhere::app')
        ->assertSuccessful();

    expect(is_dir("{$base}/resources/views"))->toBeFalse();
});
