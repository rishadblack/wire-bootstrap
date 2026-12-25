<?php

namespace Rishadblack\WireBootstrap\Tests;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Livewire;
use Pest\Browser\Playwright\Playwright;

/**
 * Serves /pages/{name}: the Livewire component tests/Fixtures/Browser/{Name}Page.php inside a page that loads
 * the bundle built by "npm run build:test".
 *
 * - ?late=1 leaves the script out, so a test can import it after Livewire started.
 * - ?gate=1 holds the library chunks back until the test calls openGate() in the page.
 * - config('browser-test.failing') names the files the server refuses to serve.
 * - /csp/{name} shows the page in the package layout under a Content-Security-Policy.
 */
abstract class BrowserTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The first page of a run starts the browser and compiles every view.
        Playwright::setTimeout(15_000);

        foreach (glob(__DIR__.'/Fixtures/Browser/*Page.php') ?: [] as $file) {
            /** @var class-string<Component> $class */
            $class = 'Rishadblack\\WireBootstrap\\Tests\\Fixtures\\Browser\\'.basename($file, '.php');

            Livewire::component('browser.'.Str::kebab(Str::beforeLast(class_basename($class), 'Page')), $class);
        }
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        // On Windows, parallel workers that compile the same view at once lock each other out.
        $views = storage_path('framework/views/browser-'.(getenv('TEST_TOKEN') ?: '1'));

        is_dir($views) || mkdir($views, 0777, true);
        $app['config']->set('view.compiled', $views);
    }

    protected function defineRoutes($router): void
    {
        Route::get('/dist/{file}', function (string $file) {
            abort_if(in_array($file, (array) config('browser-test.failing'), true), 500);

            $content = (string) file_get_contents(__DIR__.'/Browser/dist/'.basename($file));
            $isLibrary = in_array($file, ['flatpickr.js', 'quill.js'], true);

            return response(
                $isLibrary ? "await window.gate;\n".$content : $content,
                200,
                ['Content-Type' => str_ends_with($file, '.css') ? 'text/css' : 'text/javascript'],
            );
        });

        Route::middleware('web')->get('/pages/{page}', fn (string $page) => Blade::render(<<<'BLADE'
            <!DOCTYPE html>
            <html lang="en" data-bs-theme="light">
            <head>
                <title>{{ $page }}</title>
                <link rel="stylesheet" href="/dist/app.css">
                @if (request('gate'))
                    <script>window.gate = new Promise((resolve) => { window.openGate = resolve; });</script>
                @endif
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

        Route::middleware('web')->get('/csp/{page}', function (string $page) {
            $nonce = Vite::useCspNonce();

            return response(Blade::render(<<<'BLADE'
                <x-wire-bootstrap::layout :title="$page">
                    <x-slot:head>
                        <link rel="stylesheet" href="/dist/app.css">
                        <script type="module" src="/dist/app.js"></script>
                    </x-slot:head>
                    @livewire('browser.'.$page)
                </x-wire-bootstrap::layout>
                BLADE, ['page' => $page]))
                ->header('Content-Security-Policy', "script-src 'self' 'nonce-{$nonce}'; object-src 'none'");
        });
    }
}
