<?php

use Rishadblack\WireBootstrap\Console\ViteConfig;

function viteConfig(string $laravel, string $rest = ''): string
{
    return "import laravel from 'laravel-vite-plugin';\nimport { defineConfig } from 'vite';\n\nexport default defineConfig({\n    {$rest}plugins: [\n        {$laravel},\n    ],\n});\n";
}

it('adds entries to every common form of the input option', function (string $before, string $after) {
    $config = new ViteConfig(viteConfig($before));

    expect($config->addInputs(['resources/scss/app.scss']))->toBeTrue()
        ->and($config->source())->toBe(viteConfig($after));
})->with([
    'array' => ["laravel({ input: ['a.js'] })", "laravel({ input: ['resources/scss/app.scss', 'a.js'] })"],
    'string' => ["laravel({ input: 'a.js', refresh: true })", "laravel({ input: ['resources/scss/app.scss', 'a.js'], refresh: true })"],
    'double quotes' => ['laravel({ input: "a.js" })', 'laravel({ input: ["resources/scss/app.scss", "a.js"] })'],
    'array argument' => ["laravel(['a.js'])", "laravel(['resources/scss/app.scss', 'a.js'])"],
    'string argument' => ["laravel('a.js')", "laravel(['resources/scss/app.scss', 'a.js'])"],
    'empty array' => ['laravel({ input: [] })', "laravel({ input: ['resources/scss/app.scss'] })"],
    'one entry per line' => [
        "laravel({\n            input: [\n                'a.js',\n            ],\n        })",
        "laravel({\n            input: [\n                'resources/scss/app.scss',\n                'a.js',\n            ],\n        })",
    ],
    'already listed' => ["laravel(['resources/scss/app.scss'])", "laravel(['resources/scss/app.scss'])"],
]);

it('ignores comments and inputs of other options', function () {
    $source = viteConfig(
        "laravel({\n            // input: ['resources/scss/app.scss'],\n            input: ['a.js'],\n        })",
        "build: { rollupOptions: { input: ['other.js'] } },\n    ",
    );
    $config = new ViteConfig($source);

    expect($config->addInputs(['resources/scss/app.scss']))->toBeTrue()
        ->and($config->source())->toContain("            input: ['resources/scss/app.scss', 'a.js']")
        ->toContain("input: ['other.js']");
});

it('leaves inputs it cannot read alone', function (string $laravel) {
    $config = new ViteConfig(viteConfig($laravel));

    expect($config->addInputs(['resources/scss/app.scss']))->toBeFalse()
        ->and($config->source())->toBe(viteConfig($laravel));
})->with([
    "laravel({ input: { app: 'a.js' } })",
    'laravel({ input: entries })',
    'laravel({ input })',
    "laravel({ input: 'a' + suffix })",
    'laravel(options)',
    'somethingElse()',
    "laravel({ input: ['a.js' }",
]);

it('adds the sass options at the level that is missing', function (string $rest, string $expected) {
    $config = new ViteConfig(viteConfig("laravel(['a.js'])", $rest));

    expect($config->silenceSassImports())->toBeTrue()
        ->and(preg_replace('/\s+/', '', $config->source()))->toContain($expected);

    $again = new ViteConfig($config->source());

    expect($again->silenceSassImports())->toBeTrue()
        ->and($again->source())->toBe($config->source());
})->with([
    'nothing' => ['', "defineConfig({css:{preprocessorOptions:{scss:{quietDeps:true,silenceDeprecations:['import'],},},},plugins:"],
    'css' => ["css: {\n        devSourcemap: true,\n    },\n    ", "css:{preprocessorOptions:{scss:{quietDeps:true,silenceDeprecations:['import'],},},devSourcemap:true,}"],
    'empty css' => ["css: {},\n    ", "css:{preprocessorOptions:{scss:{quietDeps:true,silenceDeprecations:['import'],},},},plugins"],
    'less only' => ["css: { preprocessorOptions: { less: {} } },\n    ", "preprocessorOptions:{scss:{quietDeps:true,silenceDeprecations:['import'],},less:{}}"],
    'other deprecations' => [
        "css: { preprocessorOptions: { scss: { quietDeps: true, silenceDeprecations: ['if-function'] } } },\n    ",
        "silenceDeprecations:['import','if-function']",
    ],
]);

it('finds the config object of a function', function () {
    $config = new ViteConfig(str_replace(
        ['defineConfig({', '});'],
        ['defineConfig(({ mode }) => ({', '}));'],
        viteConfig("laravel(['a.js'])"),
    ));

    expect($config->silenceSassImports())->toBeTrue()
        ->and($config->source())->toContain("=> ({\n    css: {\n        preprocessorOptions: {");
});

it('leaves sass options it cannot read alone', function (string $rest) {
    $config = new ViteConfig(viteConfig("laravel(['a.js'])", $rest));

    expect($config->silenceSassImports())->toBeFalse()
        ->and($config->source())->toBe(viteConfig("laravel(['a.js'])", $rest));
})->with(["css: cssOptions,\n    ", "css,\n    "]);

it('is not confused by quotes in regular expressions and comments', function () {
    $config = new ViteConfig(viteConfig("laravel(['a.js'])", "// don't {\n    assetsInclude: [/['\"{]/],\n    "));

    expect($config->silenceSassImports())->toBeTrue()
        ->and($config->addInputs(['b.js']))->toBeTrue()
        ->and($config->source())->toContain("laravel(['b.js', 'a.js'])")->toContain("// don't {");
});
