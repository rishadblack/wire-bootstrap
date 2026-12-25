<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Blade component alias prefix
    |--------------------------------------------------------------------------
    |
    | Every component is available as <x-wire-bootstrap::input.text> and, with
    | this alias, also as <x-wb::input.text>. Set to null to disable the alias.
    |
    */

    'alias_prefix' => 'wb',

    /*
    |--------------------------------------------------------------------------
    | Vite entry points
    |--------------------------------------------------------------------------
    |
    | What the <x-wire-bootstrap::layout> component passes to @vite. The
    | installer writes resources/scss/app.scss and keeps resources/js/app.js.
    |
    */

    'vite_entries' => ['resources/scss/app.scss', 'resources/js/app.js'],

    /*
    |--------------------------------------------------------------------------
    | Field defaults
    |--------------------------------------------------------------------------
    |
    | "unique_ids" adds the Livewire component's id to every derived field id,
    | so a page and a modal that both have a "name" field do not clash. Turn it
    | off to keep the plain ids of 1.x (#name) for CSS, JavaScript and tests.
    |
    */

    'defaults' => [
        'size' => null,                // null | 'sm' | 'lg'
        'floating' => false,           // Bootstrap floating labels by default
        'button_variant' => 'primary',
        'show_placeholder' => true,    // auto "Type {label}" placeholders
        'unique_ids' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Label markers
    |--------------------------------------------------------------------------
    */

    'markers' => [
        'required' => true,            // render the required marker on required fields
        'optional' => true,            // render the optional marker on optional fields
    ],

    /*
    |--------------------------------------------------------------------------
    | Date field
    |--------------------------------------------------------------------------
    |
    | Display formats use flatpickr tokens (d-M-Y => 08-Oct-2026). The
    | "flatpickr" array is merged into every picker's options.
    |
    | "wire_format" is what wire:model receives: 'iso' (2026-10-08, with time
    | 2026-10-08 14:30, time only 14:30), null for the display format, as in
    | 1.x, or flatpickr tokens for every picker. A range is always "a to b".
    | The "wire-format" prop overrides it per field.
    |
    */

    'date' => [
        'display_format' => 'd-M-Y',
        'display_format_time' => 'd-M-Y h:i K',
        'wire_format' => 'iso',
        'flatpickr' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Grouped code field and PIN pad
    |--------------------------------------------------------------------------
    |
    | input.code: how many groups, characters per group and the separator
    | shown between them (1234-5678-9012-3456). pin-pad: the shortest and
    | longest PIN. Every tag can override these with its own props.
    |
    */

    'code' => [
        'groups' => 4,
        'length' => 4,
        'separator' => '-',
    ],

    'pin_pad' => [
        'min' => 4,
        'max' => 6,
    ],

    /*
    |--------------------------------------------------------------------------
    | Theme (dark mode)
    |--------------------------------------------------------------------------
    |
    | When dark_mode is on, the layout renders a pre-paint snippet that applies
    | the persisted data-bs-theme before first paint, and the theme-toggle
    | component is available. "default" is used when the visitor never chose.
    |
    */

    'theme' => [
        'dark_mode' => true,
        'default' => 'light',          // 'light' | 'dark' | 'auto'
    ],

    /*
    |--------------------------------------------------------------------------
    | Blaze
    |--------------------------------------------------------------------------
    |
    | Compile the package's component views, and the copies you published, with
    | livewire/blaze. Run "php artisan view:clear" after changing this.
    |
    */

    'blaze' => true,

];
