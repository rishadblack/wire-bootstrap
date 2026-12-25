{{--
    Field chrome for a searchable dropdown. Put a wire-tomselect Livewire
    component (or any custom control) in the slot and this wraps it with the
    package's label, error and help rendering (pass the control's id as `id`
    unless it is a wire-tomselect dropdown); with no slot it falls back to a
    plain <x-wire-bootstrap::input.select> using the same props.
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
    'floating' => null,
    'wrapperClass' => null,
    'prepend' => null,
    'append' => null,
    'options' => null,
    'rows' => null,
])

@if ($slot->hasActualContent())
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

    {{-- wire-tomselect renders its select as "{name}_select"; on a re-render the slot holds only a placeholder for the
         child component, so the id cannot be read from the slot. Tom Select names its own input with the label's id. --}}
    @php($control = is_string($id) && $id !== '' ? $id : ($field->name !== null ? str_replace('.', '_', $field->name).'_select' : null))
    @php($labelId = $field->label && $field->id ? $field->id.'-label' : null)

    <div
        @class(['wb-field', $wrapperClass])
        @if ($labelId || $field->describedBy) role="group" @endif
        @if ($labelId) aria-labelledby="{{ $labelId }}" @endif
        @if ($field->describedBy) aria-describedby="{{ $field->describedBy }}" @endif
    >
        @if ($field->label)
            <label class="form-label"@if ($labelId) id="{{ $labelId }}"@endif @if ($control) for="{{ $control }}"@endif>{{ $field->label }}@if ($field->requiredMarker) <span class="text-danger">{{ $field->requiredMarker }}</span>@elseif ($field->optionalMarker) <span class="text-muted">{{ $field->optionalMarker }}</span>@endif</label>
        @endif
        {{ $slot }}
        @if ($field->invalid)
            <div id="{{ $field->errorId }}" class="invalid-feedback d-block">{{ $field->error }}</div>
        @endif
        @if ($field->help)
            <div class="form-text"@if ($field->helpId) id="{{ $field->helpId }}"@endif>{{ $field->help }}</div>
        @endif
    </div>
@else
    <x-wire-bootstrap::input.select
        {{ $attributes }}
        :label="$label"
        :name="$name"
        :id="$id"
        :placeholder="$placeholder"
        :required="$required"
        :optional="$optional"
        :help="$help"
        :size="$size"
        :floating="$floating"
        :wrapper-class="$wrapperClass"
        :prepend="$prepend"
        :append="$append"
        :options="$options"
        :rows="$rows"
    />
@endif
