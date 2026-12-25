<?php

use Illuminate\Support\Facades\Vite;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

it('renders the date field with flatpickr mount data behind wire:ignore', function () {
    $html = $this->render('<x-wire-bootstrap::input.date label="Joined" wire:model="joined_at" :enable-dates="[\'25-Jun-2026\']" />');

    expect($html)->toContain('wire:ignore')
        ->toContain('x-data="wbDatepicker"')
        ->toContain('x-ref="input"')
        ->toContain('wire:model="joined_at"')
        ->toContain('2026-06-25')
        ->toContain('d-M-Y');
});

it('keys the date field wrapper by the derived id', function () {
    $html = $this->render('<x-wire-bootstrap::input.date wire:model="user.birthday" />');

    expect($html)->toMatch('/wire:key="wb-date-user-birthday-[0-9a-f]{6}"/');
});

it('shows a date field error outside wire:ignore and marks the wrapper invalid', function () {
    $errors = new ViewErrorBag;
    $errors->put('default', new MessageBag(['due_date' => ['Pick another day.']]));
    view()->share('errors', $errors);

    $html = $this->render('<x-wire-bootstrap::input.date label="Due date" wire:model="due_date" />');

    // The message must be visible on its own (d-block): it is not a sibling of the input, which sits behind wire:ignore.
    expect($html)->toContain('class="wb-date is-invalid"')
        ->toContain('class="invalid-feedback d-block">Pick another day.</div>');
});

it('leaves a valid date field and other fields without the forced feedback', function () {
    $errors = new ViewErrorBag;
    $errors->put('default', new MessageBag(['name' => ['Required.']]));
    view()->share('errors', $errors);

    $date = $this->render('<x-wire-bootstrap::input.date wire:model="due_date" />');
    $text = $this->render('<x-wire-bootstrap::input.text wire:model="name" />');

    expect($date)->toContain('class="wb-date"')->not->toContain('invalid-feedback')
        ->and($text)->toContain('class="invalid-feedback">Required.</div>');
});

it('renders tabs from items with the first tab active by default', function () {
    $html = $this->render(<<<'BLADE'
        <x-wire-bootstrap::tabs :items="['info' => 'Info', 'meta' => 'Meta']">
            <x-wire-bootstrap::tab key="info" active>Info pane</x-wire-bootstrap::tab>
            <x-wire-bootstrap::tab key="meta">Meta pane</x-wire-bootstrap::tab>
        </x-wire-bootstrap::tabs>
        BLADE);

    expect($html)->toContain('x-data="wbTabs"')
        ->toContain('nav nav-tabs')
        ->toContain('>Info</button>')
        ->toContain('>Meta</button>')
        ->toContain('nav-link active')
        ->toContain('tab-pane active show')
        ->toContain('Info pane')
        ->toContain('wire-modals:opened.window');
});

it('lets a custom nav slot replace the generated buttons', function () {
    $html = $this->render(<<<'BLADE'
        <x-wire-bootstrap::tabs>
            <x-slot:nav><li class="nav-item">Custom</li></x-slot:nav>
            <x-wire-bootstrap::tab key="a">A</x-wire-bootstrap::tab>
        </x-wire-bootstrap::tabs>
        BLADE);

    expect($html)->toContain('<li class="nav-item">Custom</li>');
});

it('renders the theme toggle with the configured default', function () {
    config()->set('wire-bootstrap.theme.default', 'dark');

    $html = $this->render('<x-wire-bootstrap::theme-toggle />');

    expect($html)->toContain('x-data="wbThemeToggle"')
        ->toContain('dark')
        ->toContain('x-on:click="toggle()"');
});

it('keeps the settings of a date field on the element livewire updates', function () {
    $html = $this->render('<x-wire-bootstrap::input.date wire:model="day" min-date="2026-06-01" wire-format="display" />');

    expect(strpos($html, 'data-wb-config'))->toBeLessThan(strpos($html, 'wire:ignore'))
        ->and(html_entity_decode($html))->toContain('"minDate":"2026-06-01"')
        ->toContain('"dateFormat":"d-M-Y"')
        ->toContain('"model":"day"');
});

it('connects tabs and panes by ids of their own instance', function () {
    $tabs = <<<'BLADE'
        <x-wire-bootstrap::tabs :items="['info' => 'Info', 2 => 'Two']" :default="2">
            <x-wire-bootstrap::tab key="info">Info pane</x-wire-bootstrap::tab>
            <x-wire-bootstrap::tab key="2" active>Two pane</x-wire-bootstrap::tab>
        </x-wire-bootstrap::tabs>
        BLADE;
    $html = $this->render($tabs.$tabs.str_replace('::tabs :items', '::tabs id="mine" :items', $tabs));

    preg_match_all('/ id="([^"]+)"/', $html, $ids);
    preg_match_all('/aria-controls="([^"]+)"/', $html, $controls);

    expect($ids[1])->toHaveCount(15)
        ->and(array_unique($ids[1]))->toHaveCount(15)
        ->and(array_diff($controls[1], $ids[1]))->toBe([])
        ->and($html)->toContain('id="mine"')
        ->not->toContain('wb-tabs-pending')
        ->and(substr_count($html, 'aria-selected="true"'))->toBe(3)
        ->and(substr_count($html, 'role="tabpanel"'))->toBe(6);
});

it('puts the csp nonce on the inline script of the layout', function () {
    $this->withoutVite();
    $layout = '<x-wire-bootstrap::layout>Hi</x-wire-bootstrap::layout>';

    expect($this->render($layout))->not->toContain('nonce=');

    Vite::useCspNonce('abc123');

    expect($this->render($layout))->toContain('<script  nonce="abc123" >');
});

it('writes no javascript beyond method calls and properties into its views', function () {
    $html = $this->render(<<<'BLADE'
        <x-wb::tabs :items="['a' => 'A']"><x-wb::tab key="a">A</x-wb::tab></x-wb::tabs>
        <x-wb::input.date wire:model="day" /><x-wb::input.editor wire:model="body" /><x-wb::input.code wire:model="code" />
        <x-wb::input.password wire:model="secret" /><x-wb::pin-pad wire:model="pin" />
        <x-wb::theme-toggle /><x-wb::avatar src="/a.png" name="Ann" />
        BLADE);

    preg_match_all('/ (?:x-(?!ref|cloak|modelable)[\w:.-]+)="([^"]*)"/', $html, $expressions);

    expect($expressions[1])->not->toBeEmpty()
        ->each->toMatch('/^[\w$.]+(\((\d+|\$el|\$event)?(, \$event)?\))?$/')
        ->and($html)->not->toMatch('/ on\w+=/');
});
