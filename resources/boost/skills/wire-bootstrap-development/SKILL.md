---
name: wire-bootstrap-development
description: Use this skill when building UI with rishadblack/wire-bootstrap. Trigger when rendering or editing <x-wire-bootstrap::*> or <x-wb::*> Blade tags (input.text, input.select, input.date, input.editor, input.password, input.code grouped code fields, pin-pad PIN entry, checkbox/switch/radio groups, button, card, tabs, badge, alert, empty-state, thumb and avatar pictures, theme-toggle, layout), running or configuring php artisan wire-bootstrap:install, editing resources/scss/app.scss Bootstrap overrides or wire-bootstrap-setup.js, calling Rishadblack\WireBootstrap\Support\FieldState, Options, DateOptions, EditorOptions or CodeOptions, adding a custom field component on the Field foundation, configuring config/wire-bootstrap.php (alias prefix, defaults, markers, date formats, code, pin_pad, theme, blaze), integrating livewire/blaze, or testing these components with Pest.
---

# Wire Bootstrap Development

Livewire-native Bootstrap 5.3 components. The readme in `vendor/rishadblack/wire-bootstrap/readme.md` is
the full reference; this skill is the working knowledge.

## Setup

- New app: `php artisan wire-bootstrap:install` (safe to repeat; `--dry-run` shows the changes, `--force`
  republishes with `.bak` copies, `--no-layout`, `--no-npm`, `--skip-build`). It manages `package.json`,
  `resources/scss/_wire-bootstrap.scss`, `resources/js/wire-bootstrap-setup.js`, a marker block in `app.js` or
  `app.ts`, the Vite config, the Livewire layout and the config. Put variable overrides in `app.scss`, above
  `@import 'wire-bootstrap';`.
- Existing Bootstrap app: import `vendor/rishadblack/wire-bootstrap/resources/js/wire-bootstrap.js` after
  whatever sets `window.bootstrap`, and install `flatpickr` and `quill` with npm; the script loads them on demand.
- Run `npm run build` after installer or JS changes.

## Fields

```blade
<x-wb::input.text label="Name" wire:model="name" required />
<x-wb::input.email label="Email" wire:model="email" prepend="@" />
<x-wb::input.select label="Country" wire:model="country" :options="['bd' => 'Bangladesh']" />
<x-wb::input.radio label="Plan" wire:model="plan" inline :options="['free' => 'Free', 'pro' => 'Pro']" />
<x-wb::input.date label="Joined" wire:model="joined_at" :max-date="now()->format('Y-m-d')" />
<x-wb::input.password label="Password" wire:model="password" help="Min 8 characters." />
<x-wb::input.file label="Photos" wire:model="photos" multiple accept="image/*" />
```

- `wire:model` drives everything: `name`, an `id` unique to the Livewire component (pass `id` for a fixed one), and the
  validation error key (modifiers like `.live.debounce` are fine).
- Common props: `label`, `name`, `id`, `placeholder` (`""` suppresses), `required`, `optional`, `help`,
  `size` (`sm`/`lg`), `floating`, `wrapper-class`, `prepend`/`append` (plain text auto-wraps in
  `input-group-text`; pass markup via `<x-slot:append>`).
- `required` renders a marker + `aria-required`, never the native attribute — the browser must not block
  `wire:submit` before server-side validation. Always validate in the component.
- Options shapes: `['key' => 'Label']` or `[['value' => 1, 'name' => 'Label']]`; `<option>` slot wins.
  `multiple` on select drops the placeholder row and appends `[]` to the name.
- `input.select-search`: put a wire-tomselect component in the slot and pass `name="bound_property"` so
  the label/error chrome targets the right key (pass `id` too when the control is not wire-tomselect); without a slot it falls back to a plain select.

## Buttons, cards, tabs

```blade
<x-wb::button type="submit">Save</x-wb::button>
<x-wb::button variant="danger" outline icon="bi bi-trash" wire:click="delete({{ $id }})">Delete</x-wb::button>

<x-wb::card title="Users">
    <x-slot:toolbar><x-wb::badge variant="info" pill>12</x-wb::badge></x-slot:toolbar>
    ...
    <x-slot:footer>...</x-slot:footer>
</x-wb::card>

<x-wb::tabs :items="['info' => 'Info', 'meta' => 'Meta']">
    <x-wb::tab key="info" active>...</x-wb::tab>
    <x-wb::tab key="meta">...</x-wb::tab>
</x-wb::tabs>
```

- A button with `loading`/`wire:click`/`wire:target` disables itself and shows a spinner during the
  request. Inside `<form wire:submit>` use `type="submit"`, which shows the spinner on its own — do not also
  add `wire:click` (double fire).
- Tabs are Alpine state; inside a wire-modals modal they reset to the default tab on reopen
  (`:reset-on-modal-open="false"` to keep).

## Dates

`wire:model` receives ISO: `2026-10-08`, with `time` `2026-10-08 14:30`, time only `14:30`, a range
`2026-10-08 to 2026-10-12`. Change it with `wire-format` or `config('wire-bootstrap.date.wire_format')` (`null` = the
display format). Accepted date spellings everywhere (`min-date`, `enable-dates`, ...): `Y-m-d`, `d-M-Y`, `d-m-Y`,
`strtotime` input. `:enable-dates="['disable_all']"` disables all dates. Runtime update from PHP:
`$this->dispatch('wire-bootstrap:date-options', model: 'joined_at', enable: ['2026-06-25'])`.
Display format comes from `config('wire-bootstrap.date.display_format')` (flatpickr tokens).

## Rich text

```blade
<x-wb::input.editor label="Body" wire:model="body" toolbar="full" height="16rem" />
```

Quill 2 (snow) behind `wire:ignore`; the HTML binds through a hidden input, so `wire:model` works
unchanged. `toolbar` is `basic` (default), `full` or a Quill toolbar array; `read-only` and `height`
available. Only formats the toolbar offers are kept; allow more with `formats="header,image"`. The value is user HTML — sanitize before
echoing with `{!! !!}`. Without Quill the field degrades to a plain textarea.

## Codes and PINs

```blade
<x-wb::input.code label="Licence key" wire:model="licence" />                 {{-- 4 boxes of 4 digits --}}
<x-wb::input.code label="Phone" wire:model="phone" :groups="[3, 3, 4]" separator=" " />
<x-wb::pin-pad label="Enter your PIN" wire:model="pin" min="4" max="6" submit="unlock" />
```

- `input.code`: one box per group; `groups` is a count or a list of lengths, `length` the characters per
  group, `separator` the mark between boxes (defaults from `config('wire-bootstrap.code')`). Digits only
  (`alphanumeric` allows upper-cased letters). Typing auto-advances, Backspace goes back, a paste with or
  without separators fills every box. `wire:model` gets the plain value; `formatted` binds
  `1234-5678-...` instead. Validate the length in PHP (`'digits:16'` or `'size:19'` when formatted).
- `pin-pad`: masked dots, keys 1–9/0, delete, OK; keyboard digits/Backspace/Enter/Escape while the pad has
  focus (`global-keys` for the whole page, e.g. a lock screen; ignored while hidden or typing elsewhere).
  `wire:model` gets the digits. OK/Enter submits at `min`+ digits, `max` digits submit by itself
  (`:auto-submit="false"` to stop). `submit="method"` calls that Livewire method; every submit also
  dispatches the `wb-pin-submit` browser event (`detail.value`). Props: `min`/`max` (config `pin_pad`),
  `disabled`, `autofocus`, `size`, `label`, `help`. On a wrong PIN add an error and `$this->reset('pin')`:
  the dots turn red and the message shows with `role="alert"`.
- Both bind through Alpine `x-modelable` on the component root (all `wire:model` modifiers work); a
  `name` adds a hidden input for plain form posts. Behaviour is the `wbCode` / `wbPinPad` Alpine
  components in the package JS; styles are in the package `wire-bootstrap.scss` theme layer.

## Layout and theme

Published layout wraps `<x-wire-bootstrap::layout>` (slots: `nav`, `footer`, `head`, `scripts`; stacks
`css`/`js`; `@vite` entries from `wire-bootstrap.vite_entries`). `<x-wb::theme-toggle />` flips
`data-bs-theme` and persists in `localStorage` (`wb-theme`); the layout's pre-paint snippet (the package's
single inline script) prevents the theme flash and renders only when `theme.dark_mode` is on.

## Rules

- Bootstrap `data-bs-*` + Alpine only: no jQuery, no loose `<script>` or DOM listeners outside Alpine.
- Components are anonymous with full `@props` contracts; logic lives in `Support\FieldState`,
  `Support\Options`, `Support\DateOptions`, `Support\EditorOptions`, `Support\CodeOptions` — never read `$attributes['foo']` as a prop in a view.
- New custom field: `@props` + `FieldState::resolve($attributes, [...], $__env)` +
  `<x-wire-bootstrap::field :field="$field">` around your control, control classes via
  `$attributes->class([...])` with `'is-invalid' => $field->invalid`.
- No CDN references or pushed `<style>` blocks in views; style via SCSS overrides or published views.
- The provider compiles the package views, and published copies, with `livewire/blaze`
  (`wire-bootstrap.blaze` config). Keep that in mind for published/overridden views too: fold nothing that
  reads `$errors` or other request state.

## Testing

```php
// Markup: components are plain Blade.
$html = Blade::render('<x-wb::input.text label="Name" wire:model="name" />');

// Behaviour: ordinary Livewire tests; errors render automatically.
Livewire::test(ProfileForm::class)->call('save')->assertHasErrors('email')->assertSee('is-invalid', false);
```

Browser checks: flatpickr instance lives on the input (`el._flatpickr`); set dates in tests with
`setDate(new Date(...), true)` (strings would be parsed with the display format).

## Troubleshooting

- Date or editor field stays a plain input → package JS not imported, or `flatpickr`/`quill` not installed; the
  console says which. Re-run the installer.
- "undefined function" from a compiled view → `php artisan view:clear`.
- Submit does nothing → form must use `wire:submit` + `type="submit"`; fields never block natively.
- Error not showing on a custom control → pass `name="property"` to `input.select-search` (error key).
- Sass `@import` deprecation noise → the installer's `vite.config.js` css block silences it.
- Theme flashes → `theme.dark_mode` must be on so the layout renders the pre-paint snippet.
- Code boxes or PIN keys unstyled → the app's stylesheet must import the package `wire-bootstrap.scss`
  theme layer (the managed partial does); keys do nothing → the package JS (`wbCode`/`wbPinPad`) is not
  imported or not rebuilt.
