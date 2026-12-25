<?php

namespace Rishadblack\WireBootstrap\Tests;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\Component;
use Livewire\Blaze\BlazeServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Rishadblack\WireBootstrap\WireBootstrapServiceProvider;

abstract class TestCase extends Orchestra
{
    /** @var array<string, mixed> config the next application boots with, see bootWith() */
    protected array $bootConfig = [];

    /**
     * @return array<int, class-string<ServiceProvider>>
     */
    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            BlazeServiceProvider::class,
            WireBootstrapServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('app.debug', true);

        // The whole suite can run on plain Blade: WIRE_BOOTSTRAP_BLAZE=0 vendor/bin/pest --testsuite=Feature
        if (getenv('WIRE_BOOTSTRAP_BLAZE') === '0') {
            $app['config']->set('wire-bootstrap.blaze', false);
            $app['config']->set('view.compiled', $this->compiledPath('plain'));
        }

        $app['config']->set($this->bootConfig);
    }

    protected function setUp(): void
    {
        parent::setUp();

        view()->addNamespace('fixtures', __DIR__.'/Fixtures/views');
    }

    /**
     * Start the application again with config that service providers read while booting.
     *
     * @param  array<string, mixed>  $config
     */
    protected function bootWith(array $config): void
    {
        $this->bootConfig = $config;

        // Blade components keep the previous application's view factory in static properties.
        Component::flushCache();
        Component::forgetComponentsResolver();
        Component::forgetFactory();

        $this->refreshApplication();
    }

    /** Compiled views are cached by their source, so an application that compiles them differently needs its own. */
    protected function compiledPath(string $name): string
    {
        $path = dirname(__DIR__).'/build/views-'.$name;

        if (! is_dir($path)) {
            mkdir($path, recursive: true);
        }

        return $path;
    }

    /**
     * Render a Blade string (component tags allowed) and return the HTML.
     *
     * @param  array<string, mixed>  $data
     */
    protected function render(string $template, array $data = []): string
    {
        return Blade::render($template, $data);
    }
}
