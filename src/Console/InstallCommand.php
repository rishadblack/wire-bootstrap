<?php

namespace Rishadblack\WireBootstrap\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\View;
use Illuminate\View\FileViewFinder;
use Rishadblack\WireBootstrap\Support\Installer;
use Rishadblack\WireModals\WireModalsServiceProvider;
use Rishadblack\WireTomselect\WireTomselectServiceProvider;

class InstallCommand extends Command
{
    protected $signature = 'wire-bootstrap:install
        {--dry-run : Show what would change without writing or running anything}
        {--no-npm : Edit package.json but do not install the packages or build}
        {--skip-build : Do not build the assets at the end}
        {--no-layout : Do not publish or change the app layout}
        {--no-blaze : Deprecated, does nothing: livewire/blaze comes with the package}
        {--force : Replace app.scss, the layout and the config with fresh copies; the old ones are kept as .bak}';

    protected $description = 'Set up Bootstrap 5.3, Vite and the wire-bootstrap base layout in this application';

    protected const LOCK_FILES = [
        'pnpm-lock.yaml' => 'pnpm',
        'yarn.lock' => 'yarn',
        'bun.lock' => 'bun',
        'bun.lockb' => 'bun',
    ];

    public function handle(Installer $installer): int
    {
        if ($this->option('no-blaze')) {
            $this->components->warn('--no-blaze is deprecated and does nothing: livewire/blaze comes with the package.');
        }

        $dryRun = (bool) $this->option('dry-run');
        $layoutPath = $this->layoutViewPath();

        $report = $installer->run([
            'force' => (bool) $this->option('force'),
            'dryRun' => $dryRun,
            'layout' => $layoutPath !== null && ! $this->option('no-layout'),
            'layoutPath' => $layoutPath,
            'withTomselect' => class_exists(WireTomselectServiceProvider::class),
            'withModals' => class_exists(WireModalsServiceProvider::class),
        ]);

        if ($layoutPath === null && ! $this->option('no-layout')) {
            $report['manual']['config/livewire.php'] = 'The namespace of component_layout ['.config('livewire.component_layout').'] is not'
                .' registered, so no layout was published. Add it to component_namespaces and run the command again.';
        }

        foreach ($report['written'] as $file) {
            $lines = $report['changes'][$file] ?? null;
            $change = $lines === null ? 'created' : 'changed';
            $this->components->twoColumnDetail($file, $dryRun ? "would be {$change}" : $change);

            foreach ($dryRun ? $lines ?? [] : [] as $line) {
                $this->line('    '.$line);
            }
        }

        foreach ($report['skipped'] as $file) {
            $this->components->twoColumnDetail($file, 'unchanged');
        }

        foreach ($report['manual'] as $file => $instruction) {
            $this->components->warn("{$file}: {$instruction}");
        }

        $commands = $this->processes();

        if ($dryRun) {
            foreach ($commands as $command) {
                $this->line("  Would run: {$command}");
            }

            $this->components->info('Dry run: nothing was changed.');

            return self::SUCCESS;
        }

        if (isset($report['manual']['package.json'])) {
            $this->components->error('package.json could not be updated. Fix it as described above, then run this command again.');

            return self::FAILURE;
        }

        foreach ($commands as $command) {
            if (! $this->runProcess($command)) {
                $this->components->error("`{$command}` failed. Fix the problem shown above, then run this command again; it continues where it stopped.");

                if ($command === 'npm install' && $installer->usesSass2()) {
                    $this->line('  If npm reports a conflict between sass and vite: Vite 8 does not list Sass 2 as supported. Add this to package.json:');
                    $this->line('  "overrides": { "vite": { "sass": "$sass" } }');
                }

                return self::FAILURE;
            }
        }

        $this->newLine();

        if ($report['manual'] !== []) {
            $this->components->warn('Almost done: make the changes listed above by hand, then build your assets.');

            return self::SUCCESS;
        }

        $this->components->info('wire-bootstrap is ready.');
        $this->line('    Try a field in any Livewire view:');
        $this->line('    <x-wb::input.text label="Name" wire:model="name" required />');

        return self::SUCCESS;
    }

    /**
     * The file of the layout Livewire renders full-page components in, or
     * null when its namespace is unknown.
     */
    protected function layoutViewPath(): ?string
    {
        $layout = config('livewire.component_layout');
        $layout = is_string($layout) && $layout !== '' ? $layout : 'layouts::app';

        if (! str_contains($layout, '::')) {
            $root = config('view.paths.0') ?? resource_path('views');

            return $root.'/'.str_replace('.', '/', $layout).'.blade.php';
        }

        [$namespace, $view] = explode('::', $layout, 2);
        $finder = View::getFinder();
        $root = config("livewire.component_namespaces.{$namespace}")
            ?? ($finder instanceof FileViewFinder ? $finder->getHints()[$namespace][0] ?? null : null);

        return is_string($root) && $root !== ''
            ? rtrim($root, '/\\').'/'.str_replace('.', '/', $view).'.blade.php'
            : null;
    }

    /**
     * @return list<string>
     */
    protected function processes(): array
    {
        if ($this->option('no-npm')) {
            return [];
        }

        $manager = 'npm';

        foreach (self::LOCK_FILES as $file => $name) {
            if (file_exists(base_path($file))) {
                $manager = $name;

                break;
            }
        }

        return $this->option('skip-build')
            ? ["{$manager} install"]
            : ["{$manager} install", "{$manager} run build"];
    }

    protected function runProcess(string $command): bool
    {
        $this->components->info("Running: {$command}");

        return Process::path(base_path())
            ->forever()
            ->run($command, fn (string $type, string $output) => $this->output->write($output))
            ->successful();
    }
}
