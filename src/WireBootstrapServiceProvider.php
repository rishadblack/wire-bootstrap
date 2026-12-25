<?php

namespace Rishadblack\WireBootstrap;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;
use Livewire\Blaze\Blaze;
use Rishadblack\WireBootstrap\Console\InstallCommand;
use Rishadblack\WireBootstrap\Support\FieldDefaults;
use Rishadblack\WireBootstrap\Support\Installer;

class WireBootstrapServiceProvider extends ServiceProvider
{
    protected const FOLDABLE = ['alert', 'badge', 'card', 'empty-state'];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/wire-bootstrap.php', 'wire-bootstrap');

        $this->app->bind(
            Installer::class,
            fn ($app): Installer => new Installer(
                new Filesystem,
                $app->basePath(),
            ),
        );

        $this->app->scoped(FieldDefaults::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'wire-bootstrap');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'wire-bootstrap');

        $components = __DIR__.'/../resources/views/components';

        Blade::anonymousComponentPath($components, 'wire-bootstrap');

        $alias = config('wire-bootstrap.alias_prefix');

        if (is_string($alias) && $alias !== '' && $alias !== 'wire-bootstrap') {
            Blade::anonymousComponentPath($components, $alias);

            // Blade finds published views through the view namespace, so the alias gets the same one.
            $this->callAfterResolving('view', function (Factory $view) use ($alias): void {
                $finder = $view->getFinder();

                if ($finder instanceof FileViewFinder) {
                    $view->addNamespace($alias, $finder->getHints()['wire-bootstrap'] ?? []);
                }
            });
        }

        $this->registerBlaze($components);

        if ($this->app->runningInConsole()) {
            $this->commands([InstallCommand::class]);

            $this->publishes([
                __DIR__.'/../config/wire-bootstrap.php' => config_path('wire-bootstrap.php'),
            ], 'wire-bootstrap-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/wire-bootstrap'),
            ], 'wire-bootstrap-views');

            $this->publishes([
                __DIR__.'/../resources/lang' => $this->app->langPath('vendor/wire-bootstrap'),
            ], 'wire-bootstrap-lang');
        }
    }

    /**
     * Compile the package views, and published copies of them, with livewire/blaze.
     *
     * Only FOLDABLE views are rendered at compile time: they depend on nothing but their own tag. Every other view
     * reads errors, config, the locale or the Livewire component. Published copies are never folded, because an
     * application may put anything in them.
     */
    protected function registerBlaze(string $componentsPath): void
    {
        if (! config('wire-bootstrap.blaze', true) || ! $this->app->bound('blaze')) {
            return;
        }

        $blaze = Blaze::optimize()->in($componentsPath);

        foreach (self::FOLDABLE as $view) {
            $blaze->in($componentsPath.'/'.$view.'.blade.php', fold: true);
        }

        // Blaze skips a path that does not exist, so views published later need no restart.
        foreach ((array) config('view.paths') as $path) {
            $blaze->in($path.'/vendor/wire-bootstrap/components');
        }
    }
}
