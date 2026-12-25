<?php

namespace Rishadblack\WireBootstrap\Support;

use Illuminate\Filesystem\Filesystem;
use Rishadblack\WireBootstrap\Console\ViteConfig;
use RuntimeException;

/**
 * The file-editing half of `wire-bootstrap:install`. Every step is idempotent
 * (a second run changes nothing) and conservative: files the installer cannot
 * parse are left untouched and reported under "manual" with the snippet to
 * apply by hand. Process execution (npm) lives in the command, not here, so
 * this class is fully testable against a temp directory.
 *
 * Three kinds of files:
 * - managed (_wire-bootstrap.scss, wire-bootstrap-setup.js): regenerated on every run;
 * - published (app.scss, the layout, the config): written once, replaced only by
 *   "force", which keeps a .bak copy;
 * - shared (package.json, the app script, the Vite config): only ever added to.
 *
 * @phpstan-type Report array{written: list<string>, skipped: list<string>, manual: array<string, string>, changes: array<string, list<string>>, npm_changed: bool}
 */
class Installer
{
    protected const MARKER_BEGIN = '// wire-bootstrap:begin';

    protected const MARKER_END = '// wire-bootstrap:end';

    /** The first line of every managed file. */
    protected const MANAGED = '// Managed by `php artisan wire-bootstrap:install`';

    protected const STYLESHEET = 'resources/scss/app.scss';

    protected const PARTIAL = 'resources/scss/_wire-bootstrap.scss';

    protected const PARTIAL_IMPORT = "@import 'wire-bootstrap';";

    protected const SASS_GLOBALS = '../../vendor/rishadblack/wire-bootstrap/resources/scss/sass-globals';

    protected const BOOTSTRAP_STYLES = 'bootstrap/scss/bootstrap';

    protected const TOMSELECT_STYLES = 'tom-select/dist/css/tom-select.bootstrap5';

    protected const MODALS_STYLES = '../../vendor/rishadblack/wire-modals/resources/css/wire-modals';

    /** Every style import that 1.x wrote into app.scss. */
    protected const LEGACY_STYLES = [
        self::BOOTSTRAP_STYLES,
        'flatpickr/dist/flatpickr',
        'quill/dist/quill.snow',
        self::TOMSELECT_STYLES,
        self::MODALS_STYLES,
        '../../vendor/rishadblack/wire-bootstrap/resources/scss/wire-bootstrap',
    ];

    protected const MODALS_HOST = '<livewire:wire-modals.host />';

    /** The names Vite looks for, in its order. */
    protected const VITE_CONFIGS = [
        'vite.config.js', 'vite.config.mjs', 'vite.config.ts', 'vite.config.cjs', 'vite.config.mts', 'vite.config.cts',
    ];

    protected const SCRIPTS = ['resources/js/app.js', 'resources/js/app.ts'];

    /** @var array<string, string> */
    public const NPM_DEPENDENCIES = [
        'bootstrap' => '^5.3.9',
        '@popperjs/core' => '^2.11.8',
        'flatpickr' => '^4.6.13',
        'quill' => '^2.0.3',
    ];

    /** @var array<string, string> Added when wire-tomselect is installed. */
    public const NPM_TOMSELECT = [
        'tom-select' => '^2.7.0',
    ];

    /** @var array<string, string> Vite 8 accepts Sass 1.70 and later, but not Sass 2. */
    public const NPM_DEV_DEPENDENCIES = [
        'sass' => '^1.80.0',
    ];

    /** @var Report */
    protected array $report = ['written' => [], 'skipped' => [], 'manual' => [], 'changes' => [], 'npm_changed' => false];

    protected bool $dryRun = false;

    public function __construct(
        protected Filesystem $files,
        protected string $basePath,
    ) {}

    /**
     * @param array{
     *     force?: bool,
     *     dryRun?: bool,
     *     layout?: bool,
     *     layoutPath?: string|null,
     *     withTomselect?: bool,
     *     withModals?: bool,
     * } $options
     * @return Report "changes" lists the added (+) and removed (-) lines of every existing file that was changed
     */
    public function run(array $options = []): array
    {
        $this->report = ['written' => [], 'skipped' => [], 'manual' => [], 'changes' => [], 'npm_changed' => false];
        $this->dryRun = (bool) ($options['dryRun'] ?? false);

        $force = (bool) ($options['force'] ?? false);
        $withTomselect = (bool) ($options['withTomselect'] ?? false);
        $withModals = (bool) ($options['withModals'] ?? false);
        $script = $this->appScript();

        $this->mergeNodePackages($withTomselect);
        $this->writeStyles($force, $withTomselect, $withModals);
        $this->writeSetupScript($force, $withTomselect, $withModals);
        $this->ensureSetupImport($script);
        $this->updateViteConfig($script);
        $this->publishLayout($options['layoutPath'] ?? null, (bool) ($options['layout'] ?? true), $force, $withModals);
        $this->publishConfig($script, $force);

        return $this->report;
    }

    protected function mergeNodePackages(bool $withTomselect): void
    {
        $path = $this->path('package.json');
        $packages = new NodePackages($this->files);
        $dependencies = self::NPM_DEPENDENCIES + ($withTomselect ? self::NPM_TOMSELECT : []);

        try {
            $devDependencies = $packages->constraint($path, 'sass-embedded') === null ? self::NPM_DEV_DEPENDENCIES : [];
            $merged = $packages->merged($path, $dependencies, $devDependencies);
        } catch (RuntimeException $exception) {
            $this->report['manual']['package.json'] = $exception->getMessage()
                .' Add these yourself: '.json_encode(
                    ['dependencies' => $dependencies, 'devDependencies' => self::NPM_DEV_DEPENDENCIES],
                    JSON_UNESCAPED_SLASHES,
                );

            return;
        }

        $this->report['npm_changed'] = $this->write('package.json', $merged);
    }

    protected function writeStyles(bool $force, bool $withTomselect, bool $withModals): void
    {
        $siblings = array_merge(
            $withTomselect ? [self::TOMSELECT_STYLES] : [],
            $withModals ? [self::MODALS_STYLES] : [],
        );

        $partial = $this->renderStub('_wire-bootstrap.scss', [
            "__WB_SIBLING_STYLES__\n" => implode('', array_map(fn (string $style): string => "@import '{$style}';\n", $siblings)),
        ]);

        // Without the partial, app.scss must keep the imports it has.
        if (! $this->writeManaged(self::PARTIAL, $partial, $force)) {
            return;
        }

        $current = $this->read(self::STYLESHEET);

        if ($current === null || $force) {
            $this->publish(self::STYLESHEET, $this->renderStub('app.scss'), $force);

            return;
        }

        $code = ViteConfig::blank($current, keepStrings: true);

        if (preg_match('~@(?:import|use|forward)\s+[\'"](?:\./)?_?wire-bootstrap(?:\.scss)?[\'"]~', $code) === 1) {
            $this->report['skipped'][] = self::STYLESHEET;

            return;
        }

        $styles = array_values(array_diff(self::LEGACY_STYLES, array_diff([self::TOMSELECT_STYLES, self::MODALS_STYLES], $siblings)));
        $migrated = $this->withPartialImport($current, $styles);

        if ($migrated !== null) {
            $this->backup(self::STYLESHEET);
            $this->write(self::STYLESHEET, $migrated);

            return;
        }

        $this->report['skipped'][] = self::STYLESHEET;
        $this->reportMissingStyles($code, $styles);
    }

    /**
     * Replace the imports that 1.x wrote with the import of the managed partial. Null when the stylesheet has
     * anything else between them, because its place in the cascade would change.
     *
     * @param  list<string>  $styles  what the partial imports
     */
    protected function withPartialImport(string $stylesheet, array $styles): ?string
    {
        $eol = $this->eol($stylesheet);
        $lines = explode($eol, $stylesheet);
        $imports = [];

        foreach ($lines as $number => $line) {
            if (preg_match('~^\s*@import\s+([\'"])(.+?)(?:\.s?css)?\1\s*;\s*$~', $line, $match) === 1
                && in_array($match[2], self::LEGACY_STYLES, true)) {
                $imports[$number] = $match[2];
            }
        }

        if ($imports === [] || reset($imports) !== self::BOOTSTRAP_STYLES) {
            return null;
        }

        $first = (int) array_key_first($imports);
        $last = (int) array_key_last($imports);
        $kept = [];

        for ($number = $first; $number <= $last; $number++) {
            $isOurs = trim($lines[$number]) === ''
                || preg_match('~^// (?:3\. Styles required by the installed|4\. wire-bootstrap theme layer)~', $lines[$number]) === 1;

            if (! isset($imports[$number]) && ! $isOurs) {
                return null;
            }

            if (isset($imports[$number]) && ! in_array($imports[$number], $styles, true)) {
                $kept[] = $lines[$number];
            }
        }

        $comment = [
            '// 2. Bootstrap, the widget styles and the wire-bootstrap theme layer (_wire-bootstrap.scss,',
            '//    which `php artisan wire-bootstrap:install` keeps up to date).',
        ];

        if ($first > 0 && str_starts_with($lines[$first - 1], '// 2. Bootstrap source (')) {
            $first--;
        }

        array_splice($lines, $first, $last - $first + 1, [...$comment, self::PARTIAL_IMPORT, ...$kept]);

        return (string) preg_replace('~^// [45]\. (Your own styles below\.)~m', '// 3. $1', implode($eol, $lines));
    }

    /**
     * @param  list<string>  $styles
     */
    protected function reportMissingStyles(string $code, array $styles): void
    {
        if ($this->usesSass2()) {
            array_unshift($styles, self::SASS_GLOBALS);
        }

        $imports = fn (string $style): bool => preg_match(
            '~[\'"][^\'"]*'.preg_quote($style === self::SASS_GLOBALS ? 'sass-globals' : $style, '~').'(?:\.s?css)?[\'"]~',
            $code,
        ) === 1;

        $missing = array_filter($styles, fn (string $style): bool => ! $imports($style));

        if ($missing === []) {
            return;
        }

        $present = array_filter($styles, $imports);
        $lines = fn (array $list): string => implode(' ', array_map(fn (string $style): string => "@import '{$style}';", $list));

        $this->report['manual'][self::STYLESHEET] = 'Add '.self::PARTIAL_IMPORT.' after your Bootstrap variable overrides'
            .($present === [] ? '.' : ' and remove these lines, which it replaces: '.$lines($present).'.')
            .' If you keep your own list of imports instead, add the missing ones: '.$lines($missing)
            .(isset($missing[0]) && $missing[0] === self::SASS_GLOBALS ? ' The first one goes before Bootstrap.' : '');
    }

    /**
     * Whether package.json asks for Sass 2, which Vite 8 does not list among the versions it supports.
     */
    public function usesSass2(): bool
    {
        try {
            $constraint = (new NodePackages($this->files))->constraint($this->path('package.json'), 'sass');
        } catch (RuntimeException) {
            return false;
        }

        return preg_match('/^\D*(\d+)/', (string) $constraint, $match) === 1 && (int) $match[1] >= 2;
    }

    protected function writeSetupScript(bool $force, bool $withTomselect, bool $withModals): void
    {
        $imports = ($withTomselect ? "import '../../vendor/rishadblack/wire-tomselect/resources/js/wire-tomselect-all.js';\n" : '')
            .($withModals ? "import '../../vendor/rishadblack/wire-modals/resources/js/wire-modals.js';\n" : '');

        $this->writeManaged(
            'resources/js/wire-bootstrap-setup.js',
            $this->renderStub('wire-bootstrap-setup.js', ["__WB_SIBLING_IMPORTS__\n" => $imports]),
            $force,
        );
    }

    /**
     * The script Vite builds for the application: app.js, or app.ts when the application uses that.
     */
    protected function appScript(): string
    {
        $existing = array_values(array_filter(self::SCRIPTS, fn (string $script): bool => $this->read($script) !== null));
        $viteConfig = new ViteConfig((string) $this->read($this->viteConfigFile()));

        foreach ($existing === [] ? self::SCRIPTS : $existing as $script) {
            if ($viteConfig->mentions($script)) {
                return $script;
            }
        }

        return $existing[0] ?? self::SCRIPTS[0];
    }

    protected function ensureSetupImport(string $script): void
    {
        $content = $this->read($script) ?? '';
        $eol = $this->eol($content);
        $block = self::MARKER_BEGIN.$eol."import './wire-bootstrap-setup';".$eol.self::MARKER_END;

        if (str_contains($content, self::MARKER_BEGIN) && str_contains($content, self::MARKER_END)) {
            $pattern = '/'.preg_quote(self::MARKER_BEGIN, '/').'.*?'.preg_quote(self::MARKER_END, '/').'/s';
            $content = (string) preg_replace($pattern, $block, $content, 1);
        } elseif (preg_match('~^\s*import\s+[\'"]\./wire-bootstrap-setup(?:\.js)?[\'"]~m', $content) !== 1) {
            $content = $block.$eol.$content;
        }

        $this->write($script, $content);
    }

    protected function viteConfigFile(): string
    {
        foreach (self::VITE_CONFIGS as $file) {
            if ($this->files->exists($this->path($file))) {
                return $file;
            }
        }

        return self::VITE_CONFIGS[0];
    }

    protected function updateViteConfig(string $script): void
    {
        $file = $this->viteConfigFile();
        $content = $this->read($file);

        if ($content === null) {
            $this->write($file, $this->renderStub('vite.config.js', ['__WB_SCRIPT__' => $script]));

            return;
        }

        $config = new ViteConfig($content);

        if (! $config->addInputs([self::STYLESHEET, $script])) {
            $this->report['manual'][$file] = "Add '".self::STYLESHEET."' and '{$script}' to the input of the laravel() plugin.";
        }

        if (! $config->silenceSassImports()) {
            $this->report['manual'][$file.' (scss options)'] = "Add css.preprocessorOptions.scss = { quietDeps: true, silenceDeprecations: ['import'] } to {$file}.";
        }

        $this->write($file, $config->source());
    }

    protected function publishLayout(?string $layoutPath, bool $enabled, bool $force, bool $withModals): void
    {
        $file = $this->relative($layoutPath ?? 'resources/views/layouts/app.blade.php');
        $current = $this->read($file);

        if ($enabled && ($current === null || $force)) {
            $this->publish($file, $this->renderStub('layouts-app.blade.php', [
                '__WB_HOST_LINE__' => $withModals ? "\n    ".self::MODALS_HOST."\n" : '',
            ]), $force);

            return;
        }

        if ($withModals && ! $this->rendersModalsHost($file)) {
            $closing = '~^([ \t]*)</x-(?:wire-bootstrap|wb)::layout>~m';

            if ($enabled && $current !== null && preg_match_all($closing, $current) === 1) {
                $host = '$1    '.self::MODALS_HOST.$this->eol($current);
                $this->write($file, (string) preg_replace($closing, $host.'$0', $current));

                return;
            }

            $this->report['manual'][$file] = 'Add '.self::MODALS_HOST.' once to your layout, just before </body>; wire-modals needs it.';
        }

        if ($enabled) {
            $this->report['skipped'][] = $file;
        }
    }

    /**
     * Whether the layout, or any view it may include, has the wire-modals host component.
     */
    protected function rendersModalsHost(string $layout): bool
    {
        $views = $this->path('resources/views');
        $paths = [$this->path($layout)];

        if ($this->files->isDirectory($views)) {
            foreach ($this->files->allFiles($views) as $view) {
                $paths[] = $view->getPathname();
            }
        }

        foreach ($paths as $path) {
            if (str_ends_with($path, '.blade.php') && $this->files->exists($path)
                && str_contains((string) preg_replace('/\{\{--.*?--\}\}/s', '', $this->files->get($path)), 'wire-modals.host')) {
                return true;
            }
        }

        return false;
    }

    protected function publishConfig(string $script, bool $force): void
    {
        $file = 'config/wire-bootstrap.php';
        $current = $this->read($file);
        $default = "'".self::SCRIPTS[0]."'";

        if ($current !== null && ! $force) {
            $this->report['skipped'][] = $file;

            if ($script !== self::SCRIPTS[0] && str_contains($current, $default)) {
                $this->report['manual'][$file] = "Replace {$default} with '{$script}' in vite_entries, so the layout loads the script Vite builds.";
            }

            return;
        }

        $config = $this->normalize($this->files->get(__DIR__.'/../../config/wire-bootstrap.php'));

        $this->publish($file, str_replace($default, "'{$script}'", $config), $force);
    }

    /**
     * Regenerate a managed file. A file with the same name that the installer did not write stays as it is.
     *
     * @return bool whether the application has the managed file now
     */
    protected function writeManaged(string $file, string $content, bool $force): bool
    {
        $current = $this->read($file);

        if ($current !== null && ! str_starts_with($current, self::MANAGED)) {
            if (! $force) {
                $this->report['skipped'][] = $file;
                $this->report['manual'][$file] = 'This file is yours, so it was not replaced. Rename it and run the command again,'
                    .' or use --force, which keeps your version as a .bak copy.';

                return false;
            }

            $this->backup($file);
        }

        $this->write($file, $this->withEol($content, $current));

        return true;
    }

    /**
     * Write a file that belongs to the application from then on. Only "force" replaces it, after a backup.
     */
    protected function publish(string $file, string $content, bool $force): void
    {
        $current = $this->read($file);
        $content = $this->withEol($content, $current);

        if ($current !== null && ($current === $content || ! $force)) {
            $this->report['skipped'][] = $file;

            return;
        }

        $this->backup($file);
        $this->write($file, $content);
    }

    /**
     * Keep a copy of a file that is about to be replaced. Earlier copies are never overwritten.
     */
    protected function backup(string $file): void
    {
        $content = $this->read($file);

        if ($content === null) {
            return;
        }

        $copy = $file.'.bak';

        for ($number = 2; $this->files->exists($this->path($copy)); $number++) {
            $copy = $file.'.bak'.$number;
        }

        if (! $this->dryRun) {
            $this->files->put($this->path($copy), $content);
        }

        $this->report['written'][] = $copy.' (your previous version)';
    }

    /**
     * @return bool whether the file changed
     */
    protected function write(string $file, string $content): bool
    {
        $current = $this->read($file);

        if ($current === $content) {
            $this->report['skipped'][] = $file;

            return false;
        }

        if (! $this->dryRun) {
            $this->files->ensureDirectoryExists(dirname($this->path($file)));

            if ($this->files->put($this->path($file), $content) === false) {
                throw new RuntimeException("Could not write [{$file}].");
            }
        }

        $this->report['written'][] = $file;

        if ($current === null) {
            return true;
        }

        $before = explode("\n", $this->normalize($current));
        $after = explode("\n", $this->normalize($content));

        $this->report['changes'][$file] = array_values(array_filter([
            ...array_map(fn (string $line): string => '- '.$line, array_diff($before, $after)),
            ...array_map(fn (string $line): string => '+ '.$line, array_diff($after, $before)),
        ], fn (string $line): bool => trim(substr($line, 1)) !== ''));

        return true;
    }

    protected function read(string $file): ?string
    {
        $path = $this->path($file);

        return $this->files->isFile($path) ? $this->files->get($path) : null;
    }

    /**
     * @param  array<string, string>  $replacements
     */
    protected function renderStub(string $stub, array $replacements = []): string
    {
        return strtr($this->normalize($this->files->get(__DIR__.'/../../resources/stubs/'.$stub)), $replacements);
    }

    protected function normalize(string $content): string
    {
        return str_replace("\r\n", "\n", $content);
    }

    protected function eol(string $content): string
    {
        return str_contains($content, "\r\n") ? "\r\n" : "\n";
    }

    protected function withEol(string $content, ?string $current): string
    {
        return str_replace("\n", $this->eol((string) $current), $content);
    }

    /**
     * A path inside the application without the application's folder; other absolute paths stay as they are.
     */
    protected function relative(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $base = rtrim(str_replace('\\', '/', $this->basePath), '/').'/';

        return str_starts_with($path, $base) ? substr($path, strlen($base)) : $path;
    }

    protected function path(string $file): string
    {
        return $this->isAbsolute($file) ? $file : rtrim($this->basePath, '/\\').'/'.$file;
    }

    protected function isAbsolute(string $path): bool
    {
        return str_starts_with($path, '/') || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1;
    }
}
