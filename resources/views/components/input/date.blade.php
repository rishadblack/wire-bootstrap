{{--
    Date field. The visitor sees `format` (or the configured display format); wire:model receives ISO: "2026-10-08",
    "2026-10-08 14:30" with `time`, "14:30" for a time only, and "2026-10-08 to 2026-10-12" with `range` (only the
    first date until the second is picked). `wire-format` takes "iso", "display" or flatpickr tokens. Either format,
    and any ISO date, is read back. Behaviour: Alpine `wbDatepicker`.
--}}
@props([
    'label' => null,
    'name' => null,
    'id' => null,
    'placeholder' => null,
    'required' => false,
    'optional' => false,
    'help' => null,
    'size' => null,
    'wrapperClass' => null,
    'date' => true,
    'time' => false,
    'format' => null,
    'wireFormat' => null,
    'minDate' => null,
    'maxDate' => null,
    'inline' => false,
    'defaultDate' => null,
    'enableDates' => null,
    'disableDates' => null,
    'range' => false,
])

@php($field = \Rishadblack\WireBootstrap\Support\FieldState::resolve($attributes, [
    'label' => $label,
    'name' => $name,
    'id' => $id,
    'placeholder' => $placeholder,
    'required' => $required,
    'optional' => $optional,
    'help' => $help,
    'size' => $size,
    'floating' => false,
], $__env))

@php($picker = \Rishadblack\WireBootstrap\Support\DateOptions::build([
    'date' => $date,
    'time' => $time,
    'format' => $format,
    'wireFormat' => $wireFormat,
    'minDate' => $minDate,
    'maxDate' => $maxDate,
    'inline' => $inline,
    'defaultDate' => $defaultDate,
    'enableDates' => $enableDates,
    'disableDates' => $disableDates,
    'range' => $range,
]))

<x-wire-bootstrap::field :field="$field" :wrapper-class="$wrapperClass" :feedback-block="true">
    {{-- The picker lives behind wire:ignore, so its settings and the invalid state are kept on this wrapper (which
         Livewire does update) and wbDatepicker follows them; the error under the field is shown with d-block for the
         same reason. --}}
    <div
        wire:key="wb-date-{{ $field->id }}"
        @class(['wb-date', 'is-invalid' => $field->invalid])
        x-data="wbDatepicker"
        data-wb-config="{{ json_encode($picker + ['model' => $field->model]) }}"
        data-wb-describedby="{{ $field->describedBy }}"
    >
    <div wire:ignore>
        <input
            type="text"
            x-ref="input"
            @if ($field->id) id="{{ $field->id }}" @endif
            @if ($field->name) name="{{ $field->name }}" @endif
            @if ($field->placeholder !== null) placeholder="{{ $field->placeholder }}" @endif
            @if ($field->required) aria-required="true" @endif
            {{ $attributes->except('aria-describedby')->class([
                'form-control',
                'form-control-sm' => $field->size === 'sm',
                'form-control-lg' => $field->size === 'lg',
                'is-invalid' => $field->invalid,
            ]) }}
        />
    </div>
    </div>
</x-wire-bootstrap::field>
