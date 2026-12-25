<?php

use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ComponentAttributeBag;
use Rishadblack\WireBootstrap\Support\FieldState;

function invalidate(string $key): void
{
    view()->share('errors', (new ViewErrorBag)->put('default', new MessageBag([$key => ['Broken.']])));
}

it('exposes the ids of the error and help that exist', function () {
    $resolve = fn (array $attributes = [], array $props = []) => FieldState::resolve(
        new ComponentAttributeBag(['wire:model' => 'email'] + $attributes),
        $props,
    );

    $plain = $resolve();

    expect([$plain->errorId, $plain->helpId, $plain->describedBy])->toBe([null, null, null])
        ->and($resolve(props: ['help' => 'Help'])->describedBy)->toBe('email-help');

    invalidate('email');

    $field = $resolve(['aria-describedby' => 'hint'], ['help' => 'Help']);

    expect($field->errorId)->toBe('email-error')
        ->and($field->helpId)->toBe('email-help')
        ->and($field->describedBy)->toBe('hint email-error email-help');
});

it('adds the error and help to a description given by the caller', function () {
    invalidate('email');

    $html = $this->render('<x-wb::input.email wire:model="email" help="Help" aria-describedby="hint" />');

    expect($html)->toContain('aria-describedby="hint email-error email-help"')
        ->toContain('aria-invalid="true"')
        ->toMatch('/id="email-error"[^>]*>Broken\./')
        ->toMatch('/id="email-help"[^>]*>Help/')
        ->and(substr_count($html, 'aria-describedby'))->toBe(1);
});

it('writes no aria state on a valid field without help', function () {
    expect($this->render('<x-wb::input.text wire:model="email" label="Email" />'))->not->toContain('aria-');
});

it('describes the group of radios and checkboxes, not each option', function (string $tag) {
    invalidate('plan');

    $html = $this->render("<x-wb::{$tag} wire:model=\"plan\" help=\"Help\" :options=\"['a' => 'A', 'b' => 'B']\" />");

    expect($html)->toMatch('/<fieldset[^>]*aria-describedby="plan-error plan-help"/')
        ->and(substr_count($html, 'aria-describedby'))->toBe(1);
})->with(['input.radio', 'input.checkbox-group']);
