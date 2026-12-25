<?php

use Illuminate\Filesystem\Filesystem;
use Rishadblack\WireBootstrap\Support\Installer;

function makeApp(array $files = []): string
{
    $base = sys_get_temp_dir().DIRECTORY_SEPARATOR.'wb-install-'.uniqid();

    $fs = new Filesystem;
    $fs->makeDirectory($base, recursive: true);

    $defaults = [
        'package.json' => json_encode([
            'private' => true,
            'scripts' => ['build' => 'vite build', 'dev' => 'vite'],
            'devDependencies' => ['vite' => '^8.0.0', 'laravel-vite-plugin' => '^3.1'],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
        'resources/js/app.js' => "import './bootstrap';\n",
        'vite.config.js' => <<<'JS'
            import laravel from 'laravel-vite-plugin';
            import { defineConfig } from 'vite';

            export default defineConfig({
                plugins: [
                    laravel({
                        input: ['resources/css/app.css', 'resources/js/app.js'],
                        refresh: true,
                    }),
                ],
            });
            JS,
    ];

    foreach (array_merge($defaults, $files) as $path => $content) {
        if ($content === null) {
            continue;
        }

        $full = $base.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);
        $fs->ensureDirectoryExists(dirname($full));
        $fs->put($full, $content);
    }

    return $base;
}

function installInto(string $base, array $options = []): array
{
    return (new Installer(new Filesystem, $base))->run($options);
}

function readApp(string $base, string $path): string
{
    return (new Filesystem)->get($base.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path));
}

function writeApp(string $base, string $path, string $content): void
{
    $full = $base.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $path);

    (new Filesystem)->ensureDirectoryExists(dirname($full));
    (new Filesystem)->put($full, $content);
}

/** The stylesheet that 1.0.1 up to 1.4 wrote, with wire-tomselect and wire-modals installed. */
function legacyStylesheet(): string
{
    return str_replace("\r\n", "\n", <<<'SCSS'
        // wire-bootstrap ------------------------------------------------------------
        // 1. Your Bootstrap variable overrides. They must come before Bootstrap.
        $primary: #6f42c1;

        // 2. Bootstrap source (compiled by the "sass" npm package through Vite).
        @import 'bootstrap/scss/bootstrap';

        // 3. Styles required by the installed wire-* packages.
        @import 'flatpickr/dist/flatpickr';
        @import 'quill/dist/quill.snow';
        @import 'tom-select/dist/css/tom-select.bootstrap5';
        @import '../../vendor/rishadblack/wire-modals/resources/css/wire-modals';

        // 4. wire-bootstrap theme layer: restyles the widgets above for light and dark mode.
        @import '../../vendor/rishadblack/wire-bootstrap/resources/scss/wire-bootstrap';

        // 5. Your own styles below.
        .mine { color: red; }

        SCSS);
}

it('writes every file a fresh app needs', function () {
    $base = makeApp();

    $report = installInto($base);

    expect($report['written'])->toContain('package.json')
        ->toContain('resources/scss/app.scss')
        ->toContain('resources/js/wire-bootstrap-setup.js')
        ->toContain('resources/js/app.js')
        ->toContain('vite.config.js')
        ->toContain('config/wire-bootstrap.php')
        ->and($report['manual'])->toBe([]);

    expect(readApp($base, 'resources/scss/app.scss'))->toContain("@import 'wire-bootstrap';")
        ->and(readApp($base, 'resources/scss/_wire-bootstrap.scss'))->toContain("@import 'bootstrap/scss/bootstrap';")
        ->toContain("@import '../../vendor/rishadblack/wire-bootstrap/resources/scss/wire-bootstrap';")
        ->and(readApp($base, 'resources/js/wire-bootstrap-setup.js'))->toContain('window.bootstrap = bootstrap')
        ->and(readApp($base, 'resources/js/app.js'))->toContain("import './wire-bootstrap-setup';")
        ->and(readApp($base, 'resources/views/layouts/app.blade.php'))->toContain('<x-wire-bootstrap::layout');
});

it('adds npm dependencies without touching existing entries', function () {
    $base = makeApp();

    installInto($base);

    $package = json_decode(readApp($base, 'package.json'), true);

    expect($package['dependencies'])->toHaveKeys(['bootstrap', '@popperjs/core', 'flatpickr', 'quill'])
        ->and($package['devDependencies'])->toHaveKey('sass')
        ->and($package['devDependencies']['vite'])->toBe('^8.0.0')
        ->and($package['scripts'])->toBe(['build' => 'vite build', 'dev' => 'vite']);
});

it('keeps an existing dependency version', function () {
    $base = makeApp([
        'package.json' => json_encode(['dependencies' => ['bootstrap' => '^5.2.0']]),
    ]);

    installInto($base);

    expect(json_decode(readApp($base, 'package.json'), true)['dependencies']['bootstrap'])->toBe('^5.2.0');
});

it('extends the vite input array and adds the scss options', function () {
    $base = makeApp();

    installInto($base);

    $vite = readApp($base, 'vite.config.js');

    expect($vite)->toContain("input: ['resources/scss/app.scss', 'resources/css/app.css', 'resources/js/app.js']")
        ->toContain('preprocessorOptions')
        ->toContain('quietDeps: true')
        ->toContain("silenceDeprecations: ['import']");
});

it('is byte-identical on a second run', function () {
    $base = makeApp();

    installInto($base);

    $snapshot = collect([
        'package.json', 'resources/scss/app.scss', 'resources/scss/_wire-bootstrap.scss', 'resources/js/wire-bootstrap-setup.js',
        'resources/js/app.js', 'vite.config.js', 'resources/views/layouts/app.blade.php',
    ])->mapWithKeys(fn (string $file) => [$file => readApp($base, $file)]);

    $report = installInto($base);

    expect($report['written'])->toBe([])
        ->and($report['npm_changed'])->toBeFalse();

    $snapshot->each(fn (string $content, string $file) => expect(readApp($base, $file))->toBe($content));
});

it('replaces the app.js marker block instead of duplicating it', function () {
    $base = makeApp([
        'resources/js/app.js' => "// wire-bootstrap:begin\nimport './old-setup';\n// wire-bootstrap:end\nconsole.log('mine');\n",
    ]);

    installInto($base);

    $appJs = readApp($base, 'resources/js/app.js');

    expect(substr_count($appJs, 'wire-bootstrap:begin'))->toBe(1)
        ->and($appJs)->toContain("import './wire-bootstrap-setup';")
        ->not->toContain('old-setup')
        ->toContain("console.log('mine');");
});

it('keeps an edited scss entry unless forced', function () {
    $base = makeApp(['resources/scss/app.scss' => '// my custom scss']);

    $report = installInto($base);

    expect($report['skipped'])->toContain('resources/scss/app.scss')
        ->and(readApp($base, 'resources/scss/app.scss'))->toBe('// my custom scss');

    installInto($base, ['force' => true]);

    expect(readApp($base, 'resources/scss/app.scss'))->toContain("@import 'wire-bootstrap';");
});

it('leaves an unrecognised vite config untouched and reports manual steps', function () {
    $custom = "export default { build: { } };\n";
    $base = makeApp(['vite.config.js' => $custom]);

    $report = installInto($base);

    expect(readApp($base, 'vite.config.js'))->toBe($custom)
        ->and($report['manual'])->toHaveKey('vite.config.js')
        ->and($report['manual'])->toHaveKey('vite.config.js (scss options)');
});

it('writes a full vite config when none exists', function () {
    $base = makeApp(['vite.config.js' => null]);
    (new Filesystem)->delete($base.DIRECTORY_SEPARATOR.'vite.config.js');

    installInto($base);

    expect(readApp($base, 'vite.config.js'))->toContain('laravel-vite-plugin')
        ->toContain('resources/scss/app.scss');
});

it('skips the layout when disabled and respects a custom layout path', function () {
    $base = makeApp();

    $report = installInto($base, ['layout' => false]);

    expect(collect($report['written'])->filter(fn (string $f) => str_contains($f, 'layouts')))->toBeEmpty();

    installInto($base, ['layoutPath' => 'resources/views/shell/app.blade.php']);

    expect(readApp($base, 'resources/views/shell/app.blade.php'))->toContain('<x-wire-bootstrap::layout');
});

it('includes sibling package imports when they are installed', function () {
    $base = makeApp();

    installInto($base, ['withTomselect' => true, 'withModals' => true]);

    expect(readApp($base, 'resources/js/wire-bootstrap-setup.js'))
        ->toContain('wire-tomselect-all.js')
        ->toContain('wire-modals.js')
        ->and(readApp($base, 'resources/scss/_wire-bootstrap.scss'))
        ->toContain('tom-select.bootstrap5')
        ->toContain('wire-modals')
        ->and(readApp($base, 'resources/views/layouts/app.blade.php'))
        ->toContain('<livewire:wire-modals.host />');
});

it('reports invalid package.json as a manual step without failing', function () {
    $base = makeApp(['package.json' => '{not json']);

    $report = installInto($base);

    expect($report['manual'])->toHaveKey('package.json')
        ->and(readApp($base, 'package.json'))->toBe('{not json');
});

it('keeps empty objects, indentation and non-ascii text in package.json', function () {
    $base = makeApp(['package.json' => "{\n  \"name\": \"café\",\n  \"scripts\": {},\n  \"overrides\": {}\n}\n"]);

    installInto($base);

    expect(readApp($base, 'package.json'))->toContain("\n  \"name\": \"café\"")
        ->toContain('"scripts": {}')
        ->toContain('"overrides": {}')
        ->toContain("\n    \"bootstrap\": ");
});

it('does not add a package that the other dependency section already lists', function () {
    $base = makeApp(['package.json' => json_encode([
        'dependencies' => ['sass' => '^1.90'],
        'devDependencies' => ['bootstrap' => '^5.3'],
    ])]);

    installInto($base);

    $package = json_decode(readApp($base, 'package.json'), true);

    expect($package['dependencies'])->not->toHaveKey('bootstrap')
        ->and($package['devDependencies'])->toBe(['bootstrap' => '^5.3']);
});

it('adds tom-select only when wire-tomselect is installed', function (bool $installed) {
    $base = makeApp();

    installInto($base, ['withTomselect' => $installed]);

    expect(isset(json_decode(readApp($base, 'package.json'), true)['dependencies']['tom-select']))->toBe($installed);
})->with([true, false]);

it('keeps the previous version of every file it is forced to replace', function () {
    $base = makeApp(['resources/scss/app.scss' => 'mine 1']);

    installInto($base, ['force' => true]);
    writeApp($base, 'resources/scss/app.scss', 'mine 2');
    installInto($base, ['force' => true]);

    expect(readApp($base, 'resources/scss/app.scss.bak'))->toBe('mine 1')
        ->and(readApp($base, 'resources/scss/app.scss.bak2'))->toBe('mine 2');
});

it('replaces nothing when a forced run would change nothing', function () {
    $base = makeApp();
    installInto($base);

    expect(installInto($base, ['force' => true])['written'])->toBe([]);
});

it('leaves flatpickr and quill to the package script', function () {
    $base = makeApp();
    installInto($base);

    expect(readApp($base, 'resources/js/wire-bootstrap-setup.js'))
        ->toContain('window.bootstrap = bootstrap')
        ->toContain("import '../../vendor/rishadblack/wire-bootstrap/resources/js/wire-bootstrap.js';")
        ->not->toContain('flatpickr')
        ->not->toContain('uill');
});

it('puts the sass functions before bootstrap and the theme layer last', function () {
    $base = makeApp();
    installInto($base);

    $partial = readApp($base, 'resources/scss/_wire-bootstrap.scss');

    expect(strpos($partial, 'scss/sass-globals'))->toBeLessThan(strpos($partial, 'bootstrap/scss/bootstrap'))
        ->and(strpos($partial, 'bootstrap/scss/bootstrap'))->toBeLessThan(strpos($partial, 'flatpickr/dist/flatpickr'))
        ->and(strpos($partial, 'quill/dist/quill.snow'))->toBeLessThan(strpos($partial, 'wire-bootstrap/resources/scss/wire-bootstrap'));
});

it('adds the parts of a package that is installed later', function () {
    $base = makeApp();
    installInto($base);
    $stylesheet = readApp($base, 'resources/scss/app.scss')."\n.mine { color: red; }\n";
    writeApp($base, 'resources/scss/app.scss', $stylesheet);

    $report = installInto($base, ['withTomselect' => true, 'withModals' => true]);

    expect($report['manual'])->toBe([])
        ->and(readApp($base, 'resources/scss/app.scss'))->toBe($stylesheet)
        ->and(readApp($base, 'resources/scss/_wire-bootstrap.scss'))
        ->toContain('tom-select.bootstrap5')
        ->toContain('wire-modals/resources/css/wire-modals')
        ->and(readApp($base, 'resources/views/layouts/app.blade.php'))
        ->toContain("    <livewire:wire-modals.host />\n</x-wire-bootstrap::layout>")
        ->and(installInto($base, ['withTomselect' => true, 'withModals' => true])['written'])->toBe([]);
});

it('asks for the modals host tag in a layout it does not recognise', function (array $options) {
    $layout = "<html><body>{{ \$slot }}{{-- <livewire:wire-modals.host /> --}}</body></html>\n";
    $base = makeApp(['resources/views/layouts/app.blade.php' => $layout]);

    $report = installInto($base, ['withModals' => true] + $options);

    expect(readApp($base, 'resources/views/layouts/app.blade.php'))->toBe($layout)
        ->and($report['manual']['resources/views/layouts/app.blade.php'])->toContain('<livewire:wire-modals.host />');
})->with([[[]], [['layout' => false]]]);

it('finds the modals host tag in any view', function () {
    $base = makeApp([
        'resources/views/layouts/app.blade.php' => "<html><body>{{ \$slot }}@include('partials.end')</body></html>\n",
        'resources/views/partials/end.blade.php' => "@livewire('wire-modals.host', [])\n",
    ]);

    expect(installInto($base, ['withModals' => true])['manual'])->toBe([]);
});

it('moves the imports of a 1.x stylesheet into the managed partial', function () {
    $base = makeApp(['resources/scss/app.scss' => legacyStylesheet()]);

    $report = installInto($base, ['withTomselect' => true, 'withModals' => true]);
    $stylesheet = readApp($base, 'resources/scss/app.scss');

    expect($report['manual'])->toBe([])
        ->and($stylesheet)->toContain("\$primary: #6f42c1;\n")
        ->toContain("@import 'wire-bootstrap';")
        ->toContain('.mine { color: red; }')
        ->not->toContain('bootstrap/scss/bootstrap')
        ->not->toContain('flatpickr')
        ->and(strpos($stylesheet, '$primary'))->toBeLessThan(strpos($stylesheet, "@import 'wire-bootstrap'"))
        ->and(readApp($base, 'resources/scss/app.scss.bak'))->toBe(legacyStylesheet())
        ->and(installInto($base, ['withTomselect' => true, 'withModals' => true])['written'])->toBe([]);
});

it('keeps a 1.x style import that the managed partial does not contain', function () {
    $base = makeApp(['resources/scss/app.scss' => legacyStylesheet()]);

    installInto($base);

    expect(readApp($base, 'resources/scss/app.scss'))
        ->toContain("@import 'wire-bootstrap';\n@import 'tom-select/dist/css/tom-select.bootstrap5';");
});

it('does not touch a 1.x stylesheet with other code between the imports', function () {
    $custom = str_replace("@import 'quill/dist/quill.snow';\n", "@import 'my-theme';\n", legacyStylesheet());
    $base = makeApp(['resources/scss/app.scss' => $custom]);

    $report = installInto($base, ['withTomselect' => true, 'withModals' => true]);

    expect(readApp($base, 'resources/scss/app.scss'))->toBe($custom)
        ->and($report['manual']['resources/scss/app.scss'])
        ->toContain("@import 'wire-bootstrap';")
        ->toContain('quill/dist/quill.snow');
});

it('says nothing about a hand-written stylesheet that already has every style', function () {
    $custom = str_replace("@import 'quill/dist/quill.snow';\n", "@import 'quill/dist/quill.snow';\n@import 'my-theme';\n", legacyStylesheet());
    $base = makeApp(['resources/scss/app.scss' => $custom]);

    expect(installInto($base, ['withTomselect' => true, 'withModals' => true])['manual'])->toBe([]);
});

it('asks for the sass functions when a hand-written stylesheet is compiled with sass 2', function () {
    $custom = str_replace("@import 'quill/dist/quill.snow';\n", "@import 'quill/dist/quill.snow';\n@import 'my-theme';\n", legacyStylesheet());
    $base = makeApp([
        'resources/scss/app.scss' => $custom,
        'package.json' => json_encode(['devDependencies' => ['sass' => '^2.3.0']]),
    ]);

    $report = installInto($base, ['withTomselect' => true, 'withModals' => true]);

    expect($report['manual']['resources/scss/app.scss'])->toContain('scss/sass-globals')
        ->and(json_decode(readApp($base, 'package.json'), true)['devDependencies']['sass'])->toBe('^2.3.0');
});

it('does not overwrite files of the application that share a managed name', function () {
    $base = makeApp([
        'resources/scss/_wire-bootstrap.scss' => ".mine {}\n",
        'resources/scss/app.scss' => legacyStylesheet(),
        'resources/js/wire-bootstrap-setup.js' => "console.log('mine');\n",
    ]);

    $report = installInto($base);

    expect(readApp($base, 'resources/scss/_wire-bootstrap.scss'))->toBe(".mine {}\n")
        ->and(readApp($base, 'resources/scss/app.scss'))->toBe(legacyStylesheet())
        ->and(readApp($base, 'resources/js/wire-bootstrap-setup.js'))->toBe("console.log('mine');\n")
        ->and($report['manual'])->toHaveKeys(['resources/scss/_wire-bootstrap.scss', 'resources/js/wire-bootstrap-setup.js']);
});

it('installs sass 1 unless the app has a sass compiler', function () {
    $base = makeApp();
    installInto($base);
    $embedded = makeApp(['package.json' => json_encode(['devDependencies' => ['sass-embedded' => '^1.90.0']])]);
    installInto($embedded);

    expect(json_decode(readApp($base, 'package.json'), true)['devDependencies']['sass'])->toStartWith('^1.')
        ->and(json_decode(readApp($embedded, 'package.json'), true)['devDependencies'])->not->toHaveKey('sass');
});

it('edits the vite config the app has instead of adding one', function (string $name) {
    $base = makeApp(['vite.config.js' => null]);
    writeApp($base, $name, "import laravel from 'laravel-vite-plugin';\nexport default {\n  plugins: [laravel({ input: 'resources/js/app.js' })],\n};\n");

    installInto($base);

    expect(file_exists($base.'/vite.config.js'))->toBeFalse()
        ->and(readApp($base, $name))->toContain("input: ['resources/scss/app.scss', 'resources/js/app.js']")
        ->toContain("\n  css: {\n    preprocessorOptions: {");
})->with(['vite.config.ts', 'vite.config.mts', 'vite.config.mjs']);

it('uses app.ts when that is the script of the app', function () {
    $base = makeApp([
        'resources/js/app.js' => null,
        'resources/js/app.ts' => "console.log('mine');\n",
        'vite.config.js' => "import laravel from 'laravel-vite-plugin';\nexport default {\n    plugins: [laravel(['resources/js/app.ts'])],\n};\n",
    ]);

    $report = installInto($base);

    expect($report['manual'])->toBe([])
        ->and(file_exists($base.'/resources/js/app.js'))->toBeFalse()
        ->and(readApp($base, 'resources/js/app.ts'))->toContain("import './wire-bootstrap-setup';")->toContain('mine')
        ->and(readApp($base, 'vite.config.js'))->toContain("laravel(['resources/scss/app.scss', 'resources/js/app.ts'])")
        ->and(readApp($base, 'config/wire-bootstrap.php'))->toContain("'resources/js/app.ts']");
});

it('reports a published config that names another script', function () {
    $base = makeApp([
        'resources/js/app.js' => null,
        'resources/js/app.ts' => '',
        'config/wire-bootstrap.php' => "<?php return ['vite_entries' => ['resources/scss/app.scss', 'resources/js/app.js']];",
    ]);

    expect(installInto($base)['manual']['config/wire-bootstrap.php'])->toContain('resources/js/app.ts');
});

it('keeps windows line endings', function () {
    $crlf = fn (string $content): string => str_replace("\n", "\r\n", str_replace("\r\n", "\n", $content));
    $base = makeApp();
    $files = [
        'package.json' => $crlf(readApp($base, 'package.json')."\n"),
        'vite.config.js' => $crlf(readApp($base, 'vite.config.js')),
        'resources/js/app.js' => "import './bootstrap';\r\n",
        'resources/scss/app.scss' => $crlf(legacyStylesheet()),
        'resources/views/layouts/app.blade.php' => "<x-wb::layout>\r\n    {{ \$slot }}\r\n</x-wb::layout>\r\n",
        'resources/js/wire-bootstrap-setup.js' => "// Managed by `php artisan wire-bootstrap:install`\r\n",
        'resources/scss/_wire-bootstrap.scss' => "// Managed by `php artisan wire-bootstrap:install`\r\n",
    ];

    foreach ($files as $path => $content) {
        writeApp($base, $path, $content);
    }

    $options = ['withTomselect' => true, 'withModals' => true];
    $report = installInto($base, $options);

    expect($report['manual'])->toBe([]);

    foreach (array_keys($files) as $path) {
        expect($report['written'])->toContain($path)
            ->and(preg_match('/(?<!\r)\n/', readApp($base, $path)))->toBe(0);
    }

    expect(installInto($base, $options)['written'])->toBe([]);
});

it('keeps package.json without a final newline as it is', function () {
    $base = makeApp(['package.json' => '{"private": true}']);
    installInto($base);

    expect(readApp($base, 'package.json'))->toEndWith('}');
});

it('changes nothing in a dry run and reports the same files', function () {
    $files = fn (string $base): array => collect((new Filesystem)->allFiles($base))
        ->mapWithKeys(fn ($file) => [$file->getRelativePathname() => $file->getContents()])->all();
    $base = makeApp(['resources/scss/app.scss' => legacyStylesheet()]);
    $before = $files($base);

    $dryRun = installInto($base, ['dryRun' => true, 'withModals' => true]);

    expect($files($base))->toBe($before)
        ->and($dryRun['changes']['resources/js/app.js'])->toContain("+ import './wire-bootstrap-setup';")
        ->and($dryRun)->toEqual(installInto($base, ['withModals' => true]));
});
