@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'required' => false,
    'optional' => false,
    'help' => null,
    'wrapperClass' => null,
    'min' => null,
    'max' => null,
    'step' => null,
    'showValue' => false,
])

@php($showValue = \Rishadblack\WireBootstrap\Support\FieldState::boolean($showValue))

@php($field = \Rishadblack\WireBootstrap\Support\FieldState::resolve($attributes, [
    'label' => $label,
    'name' => $name,
    'id' => $id,
    'placeholder' => '',
    'required' => $required,
    'optional' => $optional,
    'help' => $help,
    'floating' => false,
], $__env))

@php($bound = \Rishadblack\WireBootstrap\Support\FieldState::componentId($__env) !== null ? $field->model : null)

<x-wire-bootstrap::field :field="$field" :wrapper-class="$wrapperClass">
    <div @if ($showValue) x-data="wbRange" data-wb-config="{{ json_encode(['model' => $bound]) }}" @endif>
        <input
            type="range"
            @if ($showValue) x-ref="range" x-on:input="read()" @endif
            @if ($field->id) id="{{ $field->id }}" @endif
            @if ($field->name) name="{{ $field->name }}" @endif
            @if ($min !== null) min="{{ $min }}" @endif
            @if ($max !== null) max="{{ $max }}" @endif
            @if ($step !== null) step="{{ $step }}" @endif
            @if ($field->invalid) aria-invalid="true" @endif
            @if ($field->describedBy) aria-describedby="{{ $field->describedBy }}" @endif
            {{ $attributes->except('aria-describedby')->class(['form-range', 'is-invalid' => $field->invalid]) }}
        />
        @if ($showValue)
            <output class="form-text" @if ($field->id) for="{{ $field->id }}" @endif x-text="value"></output>
        @endif
    </div>
</x-wire-bootstrap::field>
