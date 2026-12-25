<?php

namespace Rishadblack\WireBootstrap\Tests;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Livewire;

/**
 * Serves /pages/{name}: the Livewire component tests/Fixtures/Browser/{Name}Page.php inside a page that loads
 * the bundle built by "npm run build:test". Add ?late=1 to load the script only when a test imports it.
 */
abstract class BrowserTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (glob(__DIR__.'/Fixtures/Browser/*Page.php') ?: [] as $file) {
            /** @var class-string<Component> $class */
            $class = 'Rishadblack\\WireBootstrap\\Tests\\Fixtures\\Browser\\'.basename($file, '.php');

            Livewire::component('browser.'.Str::kebab(Str::beforeLast(class_basename($class), 'Page')), $class);
        }
    }

    protected function defineRoutes($router): void
    {
        Route::get('/dist/{file}', fn (string $file) => response(
            (string) file_get_contents(__DIR__.'/Browser/dist/'.basename($file)),
            200,
            ['Content-Type' => str_ends_with($file, '.css') ? 'text/css' : 'text/javascript'],
        ));

        Route::middleware('web')->get('/pages/{page}', fn (string $page) => Blade::render(<<<'BLADE'
            <!DOCTYPE html>
            <html lang="en" data-bs-theme="light">
            <head>
                <title>{{ $page }}</title>
                <link rel="stylesheet" href="/dist/app.css">
                @unless (request('late'))
                    <script type="module" src="/dist/app.js"></script>
                @endunless
            </head>
            <body>
                <a href="/pages/{{ $page }}?again=1" wire:navigate>Navigate</a>
                @livewire('browser.'.$page)
            </body>
            </html>
            BLADE, ['page' => $page]));
    }
}
