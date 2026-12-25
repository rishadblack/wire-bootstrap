<?php

use Illuminate\Filesystem\Filesystem;

beforeEach(function () {
    $this->views = sys_get_temp_dir().'/wire-bootstrap-'.uniqid();
    $this->published = $this->views.'/vendor/wire-bootstrap/components';

    (new Filesystem)->ensureDirectoryExists($this->published);
    (new Filesystem)->ensureDirectoryExists($this->views.'/compiled');
    file_put_contents($this->published.'/badge.blade.php', '<b>Mine: {{ $slot }}</b>');
});

afterEach(fn () => (new Filesystem)->deleteDirectory($this->views));

it('uses a published view for the full name and the alias', function (string $alias, bool $blaze) {
    $this->bootWith([
        'view.paths' => [$this->views],
        'view.compiled' => $this->views.'/compiled',
        'wire-bootstrap.alias_prefix' => $alias,
        'wire-bootstrap.blaze' => $blaze,
    ]);

    expect($this->render('<x-wire-bootstrap::badge>A</x-wire-bootstrap::badge>'))->toContain('<b>Mine: A</b>')
        ->and($this->render("<x-{$alias}::badge>B</x-{$alias}::badge>"))->toContain('<b>Mine: B</b>')
        ->and($this->render("<x-{$alias}::alert>C</x-{$alias}::alert>"))->toContain('alert-info')
        ->and(app('blaze.config')->shouldCompile($this->published.'/badge.blade.php'))->toBe($blaze)
        ->and(app('blaze.config')->shouldFold($this->published.'/badge.blade.php'))->toBeFalse();
})->with(['wb', 'ui'], [true, false]);
