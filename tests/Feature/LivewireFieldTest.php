<?php

use Livewire\Livewire;
use Rishadblack\WireBootstrap\Tests\Fixtures\NameForm;

beforeEach(function () {
    Livewire::component('name-form', NameForm::class);
});

function nameForm(string $template)
{
    return Livewire::test(NameForm::class, ['template' => $template]);
}

/** Every id in the HTML, and every id that a for, list or aria attribute points to. */
function htmlIds(string $html): array
{
    preg_match_all('/\sid="([^"]*)"/', $html, $ids);
    preg_match_all('/\s(?:for|list|aria-describedby|aria-labelledby)="([^"]*)"/', $html, $references);

    return [$ids[1], array_unique(explode(' ', implode(' ', $references[1])))];
}

it('gives two components that bind the same property different ids', function () {
    $html = $this->render(
        '<livewire:name-form :template="$field" /><livewire:name-form :template="$field" />',
        ['field' => '<x-wb::input.text wire:model="name" label="Name" />'],
    );

    [$ids, $references] = htmlIds($html);

    expect($ids)->toHaveCount(2)
        ->and(array_unique($ids))->toHaveCount(2)
        ->and(array_values($references))->toBe($ids);
});

it('keeps the plain id when unique ids are turned off', function () {
    config()->set('wire-bootstrap.defaults.unique_ids', false);

    [$ids, $references] = htmlIds(nameForm('<x-wb::input.text wire:model="name" label="Name" help="Full name" />')->html());

    expect($ids)->toBe(['name', 'name-help'])
        ->and($references)->toContain('name', 'name-help');
});

it('keeps the id of a field across re-renders and adds the component id to it', function () {
    $component = nameForm('<x-wb::input.text wire:model="name" label="Name" />');
    $id = 'id="name-'.$component->id().'"';

    expect($component->html())->toContain($id)
        ->and($component->call('$refresh')->html())->toContain($id);
});

it('lets an explicit id win inside a component', function () {
    expect(nameForm('<x-wb::input.text wire:model="name" id="the-name" label="Name" help="Help" />')->html())
        ->toContain('id="the-name"')
        ->toContain('for="the-name"')
        ->toContain('id="the-name-help"');
});

it('points every label, list and description at an element that exists', function (string $field) {
    $component = nameForm($field)->call('save')->assertHasErrors('name');

    [$ids, $references] = htmlIds($component->html());

    expect($references)->not->toBeEmpty()
        ->and(array_diff($references, $ids))->toBe([])
        ->and(array_unique($ids))->toBe($ids)
        ->and($component->html())->toContain('aria-invalid="true"');
})->with([
    '<x-wb::input.text wire:model="name" label="N" help="H" :datalist="[1 => \'a\']" />',
    '<x-wb::input.text wire:model="name" label="N" help="H" floating />',
    '<x-wb::input.text wire:model="name" label="N" help="H" prepend="@" />',
    '<x-wb::input.email wire:model="name" label="N" help="H" />',
    '<x-wb::input.number wire:model="name" label="N" help="H" />',
    '<x-wb::input.textarea wire:model="name" label="N" help="H" />',
    '<x-wb::input.select wire:model="name" label="N" help="H" :options="[1 => \'a\']" />',
    '<x-wb::input.select-search wire:model="name" label="N" help="H" :options="[1 => \'a\']" />',
    '<x-wb::input.file wire:model="name" label="N" help="H" />',
    '<x-wb::input.checkbox wire:model="name" label="N" help="H" />',
    '<x-wb::input.switch wire:model="name" label="N" help="H" />',
    '<x-wb::input.radio wire:model="name" label="N" help="H" :options="[1 => \'a\', 2 => \'b\']" />',
    '<x-wb::input.checkbox-group wire:model="name" label="N" help="H" :options="[1 => \'a\', 2 => \'b\']" />',
    '<x-wb::input.color wire:model="name" label="N" help="H" />',
    '<x-wb::input.range wire:model="name" label="N" help="H" show-value />',
]);

it('gives checkboxes that share a property their own ids', function () {
    [$ids, $references] = htmlIds(nameForm(<<<'BLADE'
        <x-wb::input.checkbox wire:model="tags" value="a" label="A" />
        <x-wb::input.checkbox wire:model="tags" value="b" label="B" />
        BLADE)->html());

    expect(array_unique($ids))->toHaveCount(2)
        ->and(array_values($references))->toBe($ids);
});

it('shows the bound value of a range and follows the server', function () {
    expect(nameForm('<x-wb::input.range wire:model="amount" show-value />')->html())
        ->toContain('x-data="wbRange" data-wb-config="{&quot;model&quot;:&quot;amount&quot;}"');
});

it('lets a submit button show its loading text without naming the method', function () {
    expect(nameForm('<x-wb::button type="submit">Save</x-wb::button>')->html())
        ->toContain('<span class="wb-submit-idle">')
        ->toContain('<span class="wb-submit-loading d-none">')
        ->not->toContain('wire:target');
});

it('leaves other buttons in a component without loading markup', function (string $button) {
    expect(nameForm($button)->html())->not->toContain('spinner-border');
})->with([
    '<x-wb::button>Plain</x-wb::button>',
    '<x-wb::button type="submit" :loading="false">Save</x-wb::button>',
]);
