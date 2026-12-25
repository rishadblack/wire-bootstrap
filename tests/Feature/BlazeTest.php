<?php

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

/** The HTML without the whitespace differences between the two compilers. */
function squish(string $html): string
{
    return trim((string) preg_replace(['/\s+/', '/ ?(<[^>]*>) ?/', '/ (\/?>)/'], [' ', '$1', '$1'], $html));
}

it('renders the same markup with and without Blaze', function () {
    $template = <<<'BLADE'
        <x-wb::input.text wire:model.live="name" label="Name" help="Help" required prepend="@" :placeholder="$text" />
        <x-wb::input.text wire:model="name" :label="$text" floating :datalist="['a' => 'A']" :aria-describedby="$text" />
        <x-wb::input.email wire:model="user.email" :label="$text" class="extra" optional size="sm" />
        <x-wb::input.number wire:model="qty" min="1" />
        <x-wb::input.textarea wire:model="note" :label="$text">Text</x-wb::input.textarea>
        <x-wb::input.select wire:model="plan" :label="$text" :options="['a' => 'A']" />
        <x-wb::input.select-search wire:model="plan" :label="$text" :placeholder="$text" :options="['a' => 'A']" />
        <x-wb::input.select-search name="city.id" :label="$text" help="Help"><i>Control</i></x-wb::input.select-search>
        <x-wb::input.file wire:model="photo" label="Photo" multiple />
        <x-wb::input.checkbox wire:model="tags" value="a" :label="$text" />
        <x-wb::input.switch wire:model="active" :label="$text" />
        <x-wb::input.radio wire:model="name" label="Pick" :options="['a' => 'A', 'b' => 'B']" />
        <x-wb::input.checkbox-group wire:model="tags" label="Pick" :options="['a' => 'A', 'b' => 'B']" />
        <x-wb::input.color wire:model="colour" label="Colour" />
        <x-wb::input.range wire:model="amount" label="Amount" min="0" max="10" show-value />
        <x-wb::input.hidden wire:model="token" />
        <x-wb::button :wire:click="$action" icon="bi bi-x">Save</x-wb::button>
        <x-wb::button type="submit" :disabled="$on">Save</x-wb::button>
        <x-wb::badge variant="danger" pill :title="$text" class="{{ $text }}">{{ $text }}</x-wb::badge>
        <x-wb::badge :variant="$text" :pill="$on">Dynamic</x-wb::badge>
        <x-wb::card title="Static" :data-text="$text">{{ $text }}</x-wb::card>
        <x-wb::card :title="$text"><x-slot:footer>{{ $text }}</x-slot:footer> Body</x-wb::card>
        <x-wb::alert variant="warning" dismissible>{{ $text }}</x-wb::alert>
        <x-wb::empty-state title="Nothing">{{ $text }}</x-wb::empty-state>
        BLADE;

    $render = function (bool $blaze) use ($template): string {
        $this->bootWith([
            'wire-bootstrap.blaze' => $blaze,
            'view.compiled' => $this->compiledPath($blaze ? 'blaze' : 'plain'),
        ]);
        view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag(['name' => ['Broken.']])));

        return squish($this->render($template, ['text' => "It's <b> & \"so\"", 'action' => "save('a')", 'on' => true]));
    };

    expect($render(true))->toBe($render(false))->toContain('Broken.');
});

it('folds only views that depend on nothing but their own tag', function () {
    $components = dirname(__DIR__, 2).'/resources/views/components';
    $folded = [];

    foreach ([...glob($components.'/*.blade.php'), ...glob($components.'/input/*.blade.php')] as $view) {
        if (app('blaze.config')->shouldFold($view)) {
            $folded[] = basename($view, '.blade.php');

            expect(file_get_contents($view))
                ->not->toMatch('/config\(|__\(|@lang|\$errors|\$__env|session|auth|request|FieldState::(?!boolean)|<x-/');
        }
    }

    expect($folded)->toBe(['alert', 'badge', 'card', 'empty-state']);
})->skip(getenv('WIRE_BOOTSTRAP_BLAZE') === '0', 'Blaze is off.');
