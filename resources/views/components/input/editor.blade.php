{{--
    Rich text editor (Quill 2, "snow" theme). The wire:model binding sits on a
    hidden input; the Alpine component writes the HTML there on every edit.
    The value is user-supplied HTML: sanitize it before echoing with {!! !!}.
    Content keeps only the formats the toolbar offers (headings, images, ...);
    `formats` allows more, as an array or "header,image,video".
--}}
@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'placeholder' => null,
    'required' => false,
    'optional' => false,
    'help' => null,
    'wrapperClass' => null,
    'toolbar' => 'basic',
    'formats' => null,
    'height' => '10rem',
    'readOnly' => false,
])

@php($field = \Rishadblack\WireBootstrap\Support\FieldState::resolve($attributes, [
    'label' => $label,
    'name' => $name,
    'id' => $id,
    'placeholder' => $placeholder,
    'required' => $required,
    'optional' => $optional,
    'help' => $help,
    'floating' => false,
], $__env))

<div @class(['wb-field', $wrapperClass])>
    @if ($field->label)
        <label class="form-label" @if ($field->id) id="{{ $field->id }}-label" for="{{ $field->id }}" @endif>{{ $field->label }}@if ($field->requiredMarker) <span class="text-danger">{{ $field->requiredMarker }}</span>@elseif ($field->optionalMarker) <span class="text-muted">{{ $field->optionalMarker }}</span>@endif</label>
    @endif

    {{-- Livewire updates this element, not what is inside wire:ignore; wbEditor follows its changes. --}}
    <div
        wire:key="wb-editor-{{ $field->id }}"
        @class(['wb-editor', 'is-invalid' => $field->invalid])
        x-data="wbEditor"
        data-wb-config="{{ json_encode([
            'placeholder' => $field->placeholder,
            'toolbar' => \Rishadblack\WireBootstrap\Support\EditorOptions::toolbar($toolbar),
            'formats' => \Rishadblack\WireBootstrap\Support\EditorOptions::formats($toolbar, $formats),
            'readOnly' => \Rishadblack\WireBootstrap\Support\FieldState::boolean($readOnly),
        ]) }}"
        data-wb-describedby="{{ $field->describedBy }}"
        @if ($field->label && $field->id) data-wb-labelledby="{{ $field->id }}-label" @endif
    >
    <div wire:ignore>
        <input
            type="hidden"
            x-ref="input"
            @if ($field->id) id="{{ $field->id }}" @endif
            @if ($field->name) name="{{ $field->name }}" @endif
            @if ($field->required) aria-required="true" @endif
            {{ $attributes->except('aria-describedby') }}
        />
        <div x-ref="editor" class="d-none bg-body" style="min-height: {{ $height }};"></div>
        <textarea
            x-ref="fallback"
            class="form-control d-none"
            rows="4"
            @if ($field->placeholder !== null) placeholder="{{ $field->placeholder }}" @endif
            x-on:input="typedPlain()"
        ></textarea>
    </div>
    </div>

    @if ($field->invalid)
        <div class="invalid-feedback d-block" @if ($field->errorId) id="{{ $field->errorId }}" @endif>{{ $field->error }}</div>
    @endif
    @if ($field->help)
        <div class="form-text" @if ($field->helpId) id="{{ $field->helpId }}" @endif>{{ $field->help }}</div>
    @endif
</div>
