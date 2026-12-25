<?php

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Rishadblack\WireBootstrap\Support\EditorOptions;

it('renders the editor with a hidden bound input behind wire:ignore', function () {
    $html = $this->render('<x-wire-bootstrap::input.editor label="Body" wire:model="body" />');

    expect($html)->toContain('wire:ignore')
        ->toContain('x-data="wbEditor"')
        ->toContain('type="hidden"')
        ->toContain('x-ref="input"')
        ->toContain('wire:model="body"')
        ->toContain('id="body"')
        ->toContain('for="body"')
        ->toContain('Body</label>')
        ->toContain('x-ref="editor"')
        ->toContain('min-height: 10rem');
});

it('passes placeholder, toolbar preset and read-only state to the alpine component', function () {
    $html = $this->render('<x-wire-bootstrap::input.editor label="Body" wire:model="body" toolbar="full" read-only height="20rem" />');

    expect($html)->toContain('code-block')
        ->toContain('readOnly&quot;:true')
        ->toContain('min-height: 20rem');
});

it('shows the validation error below the editor', function () {
    $errors = new ViewErrorBag;
    $errors->put('default', new MessageBag(['body' => ['The body field is required.']]));
    view()->share('errors', $errors);

    $html = $this->render('<x-wire-bootstrap::input.editor label="Body" wire:model="body" />');

    expect($html)->toContain('invalid-feedback d-block')
        ->toContain('The body field is required.')
        ->toContain('wb-editor is-invalid');
});

it('loads the saved html from the bound livewire property, not the not yet bound input', function () {
    $js = file_get_contents(__DIR__.'/../../resources/js/wire-bootstrap.js');

    expect($js)->toContain("Alpine.data('wbEditor'")
        ->toContain('this.$wire.$get(model)')
        ->toContain("name.startsWith('wire:model.')")
        ->toContain("dangerouslyPasteHTML(html, 'silent')")
        ->toContain('this.$nextTick(() => show(this.$refs.input.value')
        ->not->toContain('const initial = this.$refs.input.value;');
});

it('provides basic and full toolbar presets and passes arrays through', function () {
    $basic = EditorOptions::toolbar('basic');
    $full = EditorOptions::toolbar('full');
    $custom = [['bold']];

    expect($basic)->toContain(['bold', 'italic', 'underline'])
        ->and(json_encode($full))->toContain('header')->toContain('code-block')
        ->and(EditorOptions::toolbar($custom))->toBe($custom)
        ->and(EditorOptions::toolbar(null))->toBe($basic);
});

it('provides a document preset with headings, colours, alignment and table buttons, and an inline preset without blocks', function () {
    $document = json_encode(EditorOptions::toolbar('document'));
    $inline = json_encode(EditorOptions::toolbar('inline'));

    expect($document)->toContain('"header":[false,2,3,4]')->toContain('"color"')->toContain('"align"')
        ->toContain('"blockquote"')->toContain('"table"')->toContain('"table-row-add"')->toContain('"table-delete"')
        ->and($inline)->toContain('"bold"')->toContain('"color"')->toContain('"link"')
        ->not->toContain('header')->not->toContain('list')->not->toContain('table');
});

it('allows only the formats the toolbar offers, plus the extra ones', function () {
    expect(EditorOptions::formats('basic'))->toBe(['bold', 'italic', 'underline', 'list', 'link', 'indent'])
        ->and(EditorOptions::formats('document'))->toContain('header', 'align', 'table')
        ->not->toContain('image', 'video', 'clean', 'table-row-add')
        ->and(EditorOptions::formats([['bold', ['header' => [1, 2]]], 'image'], 'video, bold'))
        ->toBe(['bold', 'header', 'image', 'video'])
        ->and(EditorOptions::formats('inline', ['image']))->toContain('image', 'color');

    $html = $this->render('<x-wire-bootstrap::input.editor wire:model="body" formats="header" />');

    expect(html_entity_decode($html))->toContain('"formats":["bold","italic","underline","list","link","indent","header"]');
});
