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

@php($live = $field->model !== null && \Rishadblack\WireBootstrap\Support\FieldState::componentId($__env) !== null
    ? '$wire.$get('.\Illuminate\Support\Js::from($field->model).'); '
    : '')

<x-wire-bootstrap::field :field="$field" :wrapper-class="$wrapperClass">
    {{-- The browser sets the value after this element starts, and a change made by the server fires no input event. --}}
    <div @if ($showValue) x-data="{ value: '' }" x-effect="{{ $live }}$nextTick(() => value = $refs.range.value)" @endif>
        <input
            type="range"
            @if ($showValue) x-ref="range" x-on:input="value = $refs.range.value" @endif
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
