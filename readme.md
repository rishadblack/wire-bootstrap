# wire-bootstrap

> Livewire-native Bootstrap 5.3 UI: one artisan command sets up Bootstrap, Vite and a base layout in a
> fresh Laravel app, and every form field is a single Blade tag that brings its own label, `wire:model`
> binding, ids, validation errors and loading states — restyle it per project with SCSS variables and
> published views, without owning the plumbing.

```blade
<x-wb::input.text label="Name" wire:model="name" required />
```

renders the label with a required marker, derives the input `id` and `name` from `wire:model`, shows the
field's validation error with Bootstrap's `is-invalid` / `invalid-feedback` styling, and builds a
placeholder from the label — ten lines of Bootstrap form markup in one tag.

## Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [What the installer does](#what-the-installer-does)
- [Manual installation](#manual-installation)
- [Your first form](#your-first-form)
- [Field reference](#field-reference)
- [Components](#components)
- [Layout and dark mode](#layout-and-dark-mode)
- [Performance](#performance)
- [Configuration reference](#configuration-reference)
- [Theming](#theming)
- [Extending](#extending)
- [Sibling packages](#sibling-packages)
- [Testing](#testing)
- [Troubleshooting](#troubleshooting)
- [Upgrading from 1.x](#upgrading-from-1x)
- [License](#license)

## Requirements

| Dependency | Version |
|---|---|
| PHP | 8.4+ |
| Laravel | 13 |
| Livewire | 4.4+ |
| Bootstrap | 5.3 (installed for you by the installer) |

On PHP 8.3, Laravel 11 or 12, or Livewire 3, use version 1.4.

## Installation

```bash
composer require rishadblack/wire-bootstrap
php artisan wire-bootstrap:install
```

That is the whole setup for a fresh Laravel + Livewire app. Flags:

| Flag | Effect |
|---|---|
| `--dry-run` | show what would change, without writing or running anything |
| `--no-npm` | edit `package.json` but do not install the packages or build |
| `--skip-build` | do not build the assets at the end |
| `--no-layout` | do not publish or change the app layout |
| `--force` | replace `app.scss`, the layout and the config with fresh copies; the old ones are kept as `.bak` |

Run it again after installing wire-tomselect or wire-modals: it adds what they need and changes nothing else.
Files it cannot safely edit are left untouched, with the change to make by hand printed instead. The command
fails (exit code 1) when a step fails.

## What the installer does

1. Adds `bootstrap`, `@popperjs/core`, `flatpickr` and `quill` (and `sass` as a dev dependency) to `package.json`
   without touching existing entries, then installs them with npm, pnpm, yarn or bun, whichever has a lock file.
2. Writes `resources/scss/_wire-bootstrap.scss`, a managed file that imports Bootstrap, the styles of the widgets
   and of the installed `wire-*` packages, and this package's theme layer. Your own `resources/scss/app.scss`
   holds your variable overrides and imports it.
3. Writes `resources/js/wire-bootstrap-setup.js` (managed): sets `window.bootstrap` and imports the scripts of
   this package and its siblings. A marker block in `app.js` or `app.ts` imports it.
4. Extends your Vite config (`.js`, `.mjs`, `.ts`, ...): adds the SCSS entry to the `laravel()` input and silences
   dart-sass's `@import` deprecation (Bootstrap 5.3 still uses `@import`).
5. Publishes the app layout to where `livewire.component_layout` points, a thin wrapper around
   `<x-wire-bootstrap::layout>`, and adds the wire-modals host to it when that package is installed.
6. Publishes `config/wire-bootstrap.php`.

**Sass 2 with Vite 8:** Vite 8 does not list Sass 2 as supported, so `npm install` stops with a conflict until
`package.json` has `"overrides": { "vite": { "sass": "$sass" } }`. New apps get Sass 1 and are not affected.

## Manual installation

Already have Bootstrap 5.3 on `window.bootstrap`? Skip the installer. Install the two libraries the script loads
on demand, `npm install flatpickr quill`, and import the script and the styles:

```js
// after the import that sets window.bootstrap
import '../../vendor/rishadblack/wire-bootstrap/resources/js/wire-bootstrap.js';
```

```scss
// after Bootstrap
@import 'flatpickr/dist/flatpickr';
@import 'quill/dist/quill.snow';
@import '../../vendor/rishadblack/wire-bootstrap/resources/scss/wire-bootstrap';
```

## Your first form

```blade
<form wire:submit="save">
    <x-wb::card title="Profile">
        <x-wb::input.text label="Name" wire:model="name" required />
        <x-wb::input.email label="Email" wire:model="email" required prepend="@" />
        <x-wb::input.select label="Country" wire:model="country" :options="['bd' => 'Bangladesh', 'fi' => 'Finland']" />
        <x-wb::input.date label="Joined at" wire:model="joined_at" :max-date="now()->format('Y-m-d')" />
        <x-wb::input.checkbox label="I agree to the terms" wire:model="agree" required />

        <x-slot:footer>
            <x-wb::button type="submit">Save</x-wb::button>
        </x-slot:footer>
    </x-wb::card>
</form>
```

`$this->validate()` errors appear under each field automatically; the save button disables itself and
shows a spinner while the request runs. Every component is available under both namespaces:
`<x-wire-bootstrap::input.text>` and the configurable short alias `<x-wb::input.text>`.

## Field reference

Props shared by every field:

| Prop | Default | Meaning |
|---|---|---|
| `label` | — | label text; no label element when omitted |
| `name` / `id` | derived from `wire:model` | the id also contains the Livewire component's id, so two components on a page never share one; pass `id` when you need a fixed one |
| `placeholder` | `Type {label}` | pass `placeholder=""` to suppress |
| `required` / `optional` | false | marker next to the label (`(*)` / `(Optional)`, from the lang file) + `aria-required` |
| `help` | — | muted `form-text` under the field |
| `size` | config | `sm` or `lg` |
| `floating` | config | Bootstrap floating label (text-like fields) |
| `wrapper-class` | — | classes for the outer `<div>` |
| `prepend` / `append` | — | input group; plain text is wrapped in `input-group-text`, markup (slot) is passed through |

Note on `required`: the native HTML attribute would let the browser block the submit before Livewire's
server-side validation runs, so fields render `aria-required="true"` and the visual marker instead —
validate in the component.

Extra props per field:

| Field | Extra props |
|---|---|
| `input.text` | `type`, `datalist` (array) |
| `input.email`, `input.number`, `input.hidden` | thin variants of text (`min`/`max`/`step` pass through as attributes) |
| `input.password` | `toggle` (eye button, default on) |
| `input.textarea` | `rows` |
| `input.select` | `options` (`key => label` or `[['value' => ..., 'name' => ...]]`), `<option>` slot, `multiple` (drops the placeholder, appends `[]` to the name), `rows` (the HTML `size`: visible rows of a list box; `size` stays the control size `sm` / `lg`) |
| `input.select-search` | label, error and help around a wire-tomselect dropdown in the slot; for another control pass its `id`. Without a slot it is an `input.select` |
| `input.checkbox` / `input.switch` | `value`, `inline` |
| `input.radio` / `input.checkbox-group` | `options`, `inline`; one error block for the group |
| `input.date` | `date`, `time`, `format`, `wire-format`, `min-date`, `max-date`, `inline`, `default-date`, `enable-dates`, `disable-dates`, `range` |
| `input.editor` | rich text (Quill 2, snow theme): `toolbar` (`basic`, `full`, `document`, `inline` or a Quill toolbar array), `formats`, `height`, `read-only`; binds HTML through a hidden input — **sanitize before echoing with `{!! !!}`** |
| `input.file` | `multiple`, `accept`; Livewire upload progress bar built in |
| `input.color`, `input.range` | range: `min`, `max`, `step`, `show-value` |
| `input.code` | grouped code boxes: `groups` (count, or a list of lengths like `[3, 3, 4]`), `length` (characters per group), `separator`, `formatted`, `alphanumeric`, `disabled`, `autofocus` — see [Codes and PINs](#codes-and-pins) |

Any other attribute (`wire:model` modifiers, `data-*`, `maxlength`, `disabled`, `readonly`, …) passes
through to the control element, with `class` merged.

### Dates

`input.date` shows the visitor `date.display_format` and gives `wire:model` an ISO value:

| Field | Value |
|---|---|
| date | `2026-10-08` |
| `time` | `2026-10-08 14:30` |
| `time :date="false"` | `14:30` |
| `range` | `2026-10-08 to 2026-10-12` (one date until the second is picked) |

Set `date.wire_format` in the config, or `wire-format` on a field, to receive something else: `display` (in the
config `null`) for the display format, or flatpickr tokens. The field reads ISO, the wire format and the display
format, and follows the property when the server changes it. A saved date outside the allowed range stays visible.

Dates you pass (`min-date`, `enable-dates`, …) may be date objects, `Y-m-d`, `d-M-Y`, `d-m-Y` or anything
`strtotime` understands, and may change between renders. Pass `['disable_all']` as `enable-dates` to disable every
date. You can also change them from an action:

```php
$this->dispatch('wire-bootstrap:date-options', model: 'joined_at', enable: ['2026-06-25', '2026-06-26']);
$this->dispatch('wire-bootstrap:date-options', model: 'joined_at', disable: ['2026-12-25']);
```

### Rich text

`input.editor` keeps only what its toolbar offers, also when text is pasted: with the `basic` toolbar, headings,
images and videos are dropped. Allow more with `formats="header,image"`. Image files that are dropped or pasted
into the text are ignored.

### Codes and PINs

**`input.code`** — a code typed in groups, one box per group:

```blade
<x-wb::input.code label="Licence key" wire:model="licence" />               {{-- 1234-5678-9012-3456 --}}
<x-wb::input.code label="Phone" wire:model="phone" :groups="[3, 3, 4]" separator=" " />
<x-wb::input.code label="Voucher" wire:model="voucher" groups="3" length="5" alphanumeric formatted />
```

Typing moves on to the next box, Backspace in an empty box goes back, the arrow keys move between boxes,
and a pasted code fills every box — with or without separators. Only digits are accepted (`alphanumeric`
also allows letters, upper-cased). `wire:model` receives the plain value (`1234567890123456`); with
`formatted` it receives the separated one (`1234-5678-9012-3456`). A value set from the server is spread
over the boxes either way. Defaults (4 × 4, `-`) come from `config('wire-bootstrap.code')`. The boxes
always read left to right, also in RTL layouts; each box has an `aria-label` ("Licence key, part 2 of 4")
and the label points at the first box.

**`pin-pad`** — an on-screen PIN pad: masked dots, digit keys, a delete key and OK.

```blade
<x-wb::pin-pad label="Enter your PIN" wire:model="pin" submit="unlock" />
```

| Prop | Default | Meaning |
|---|---|---|
| `min` / `max` | `4` / `6` (config `pin_pad`) | shortest and longest PIN (1–12) |
| `submit` | — | Livewire method called on OK / Enter, and when `max` digits are in |
| `auto-submit` | `true` | submit by itself at `max` digits |
| `disabled` | `false` | keys and keyboard off |
| `global-keys` | `false` | listen to the keyboard on the whole page (lock screens), not only while the pad has focus |
| `autofocus` | `false` | focus the pad on load so typing works at once |
| `label`, `name`, `id`, `help`, `size` | | as for every field (`size` `sm` / `lg` scales the keys) |

`wire:model` receives the digits. The keyboard works too: digits, Backspace, Enter, Escape clears. OK stays
inactive until `min` digits are in. Submitting dispatches a `wb-pin-submit` browser event (`detail.value`)
— listen with `x-on:wb-pin-submit` instead of `submit` when you need custom JavaScript — and the keys stay
locked while the `submit` call runs. A validation error on the model shows below the dots and turns them
red; clear the property on the server (`$this->reset('pin')`) after a wrong PIN. The pad is a labelled
`role="group"` that announces "3 of 6 digits entered" to screen readers; global keys ignore other inputs on
the page and stay quiet while the pad is hidden (for example in a closed wire-modals modal).

Both components bind through Alpine's `x-modelable`, so every `wire:model` modifier works (`.live`,
`.blur`, …), and both are styled by the package's `wire-bootstrap.scss` theme layer with Bootstrap CSS
variables (light and dark mode).

## Components

- **`button`** — `variant` (default from config), `outline`, `size`, `icon` (class string), `type`
  (default `button`). With `wire:click` it disables itself and swaps in a spinner while the action runs, and a
  submit button does the same while its form is saving. `loading="method"` names another method to wait for;
  `:loading="false"` turns it off.
- **`card`** — `title`, `toolbar` slot (right side of the header), `footer` slot, `body-class`.
- **`tabs` / `tab`** — `:items="['key' => 'Title']"` generates the nav (or use the `nav` slot);
  `<x-wb::tab key="..." active>` panes; Alpine-driven, and inside a wire-modals modal the tabs reset to
  the default when the modal reopens (`:reset-on-modal-open="false"` to keep).
- **`badge`** — `variant`, `pill`.
- **`alert`** — `variant`, `dismissible` (Bootstrap's `data-bs-dismiss`, no JS needed).
- **`empty-state`** — `title`, `description`, action slot.
- **`thumb`** — a small picture with a fallback: `src`, `alt`, `initials`, `name` (initials from the first and last word), `icon` (its full class list, e.g. `ti ti-box`), the slot; `size` `sm|md|lg` or pixels (`:size="36"`); `shape` `rounded|circle|square`. A broken image removes itself, so the fallback shows. `<x-wb::thumb :src="$product->image_url" icon="ti ti-box" size="lg" />`
- **`avatar`** — a round `thumb` for a person: `<x-wb::avatar :src="$user->photo_url" :name="$user->name" size="sm" />` (the name is the label and gives the initials).
- **`pin-pad`** — on-screen PIN pad bound with `wire:model`; see [Codes and PINs](#codes-and-pins).
- **`theme-toggle`** — light/dark button (`with-auto` adds an auto step), persists in `localStorage`.
- **`layout`** — see below.

## Layout and dark mode

```blade
<x-wire-bootstrap::layout :title="$title ?? null" class="bg-body-tertiary">
    <x-slot:nav><nav>…your navbar…</nav></x-slot:nav>
    {{ $slot }}
    <x-slot:footer>…</x-slot:footer>
</x-wire-bootstrap::layout>
```

The layout renders the HTML skeleton: meta, `<title>`, `@vite` (entries from config), `@stack('css')` /
`@stack('js')`, `head` and `scripts` slots, and body attributes pass through. It ships **no navbar or
sidebar** — navigation is your app's.

With `theme.dark_mode` on, a tiny pre-paint snippet applies the visitor's stored `data-bs-theme` before
first paint (no flash). It is the package's only inline script and carries the nonce from `Vite::useCspNonce()`.
The components also work with `livewire.csp_safe` and a policy without `unsafe-eval` and `unsafe-inline` scripts.

## Performance

- **Rendering:** [`livewire/blaze`](https://github.com/livewire/blaze) comes with the package and compiles its
  component views, and the copies you published. 200 text fields rendered in 16 ms instead of 409 ms on our
  development machine (command line). Set `wire-bootstrap.blaze => false` to turn it off, and run
  `php artisan view:clear` afterwards. Opt your own components in with
  `Blaze::optimize()->in(resource_path('views/components'))`.
- **Browser:** the date picker and the editor are loaded when a page has a field that needs them. They are 14 KB
  and 57 KB of JavaScript (gzipped) that other pages do not download.

## Configuration reference

`php artisan vendor:publish --tag=wire-bootstrap-config`

| Key | Default | Meaning |
|---|---|---|
| `alias_prefix` | `wb` | second component namespace; `null` disables |
| `vite_entries` | scss + js | what the layout passes to `@vite` |
| `defaults.size` | `null` | global field size (`sm` / `lg`) |
| `defaults.floating` | `false` | floating labels by default |
| `defaults.button_variant` | `primary` | |
| `defaults.show_placeholder` | `true` | auto `Type {label}` placeholders |
| `defaults.unique_ids` | `true` | add the Livewire component's id to derived field ids |
| `markers.required` / `markers.optional` | `true` | label markers |
| `date.display_format` / `display_format_time` | `d-M-Y` / `d-M-Y h:i K` | flatpickr display formats |
| `date.wire_format` | `iso` | what `wire:model` receives; `null` for the display format |
| `date.flatpickr` | `[]` | extra options merged into every picker |
| `code.groups` / `code.length` / `code.separator` | `4` / `4` / `-` | `input.code` defaults |
| `pin_pad.min` / `pin_pad.max` | `4` / `6` | `pin-pad` PIN length bounds |
| `theme.dark_mode` | `true` | theme toggle + pre-paint snippet |
| `theme.default` | `light` | `light` / `dark` / `auto` |
| `blaze` | `true` | compile the views with livewire/blaze |

## Theming

1. **SCSS variables** — the installer's `resources/scss/app.scss` has an overrides section above the
   Bootstrap import; everything in the package is plain Bootstrap 5.3 classes and CSS variables, so your
   overrides restyle it all.
2. **Lang lines** — `php artisan vendor:publish --tag=wire-bootstrap-lang` to change the markers,
   placeholder pattern and loading text (or translate them).
3. **Views** — `php artisan vendor:publish --tag=wire-bootstrap-views` for full markup control.

## Extending

A new field is one Blade file reusing the foundation:

```blade
{{-- resources/views/components/input/slug.blade.php (your app) --}}
@props(['label' => null, 'name' => null, 'id' => null, 'required' => false, 'optional' => false, 'help' => null, 'size' => null])

@php($field = \Rishadblack\WireBootstrap\Support\FieldState::resolve($attributes, [
    'label' => $label, 'name' => $name, 'id' => $id, 'required' => $required,
    'optional' => $optional, 'help' => $help, 'size' => $size, 'floating' => false,
], $__env))

<x-wire-bootstrap::field :field="$field">
    <input type="text" id="{{ $field->id }}" name="{{ $field->name }}" pattern="[a-z0-9-]+"
        @if ($field->invalid) aria-invalid="true" @endif
        @if ($field->describedBy) aria-describedby="{{ $field->describedBy }}" @endif
        {{ $attributes->except('aria-describedby')->class(['form-control', 'is-invalid' => $field->invalid]) }} />
</x-wire-bootstrap::field>
```

`FieldState` gives you the derived id/name, the error state, markers and placeholder;
`<x-wire-bootstrap::field>` renders the chrome.

## Sibling packages

The installer detects and wires these automatically:

- [rishadblack/wire-tomselect](https://github.com/rishadblack/wire-tomselect) — searchable dropdowns;
  pair with `<x-wb::input.select-search>` for the field chrome.
- [rishadblack/wire-modals](https://github.com/rishadblack/wire-modals) — on-demand Livewire components in
  Bootstrap modals; tabs inside a modal reset when it reopens.
- [rishadblack/i-reports](https://github.com/rishadblack/i-reports) — paginated, exportable reports in the
  same Bootstrap 5.3 look.

## Testing

```php
it('shows the validation error', function () {
    Livewire::test(ProfileForm::class)
        ->call('save')
        ->assertHasErrors('email')
        ->assertSee('is-invalid', false);
});
```

Fields are plain Blade components — `Blade::render('<x-wb::input.text ... />')` works for markup
assertions, and `Livewire::test()` covers binding and validation.

## Troubleshooting

- **A date or editor field stays a plain input** — the browser console says why: the package script is not in your
  bundle, or `flatpickr` / `quill` is not installed. Re-run `wire-bootstrap:install`.
- **"Call to undefined function" from a compiled view** — run `php artisan view:clear` after an upgrade or after
  changing `wire-bootstrap.blaze`.
- **Sass deprecation warnings about `@import`** — expected with Bootstrap 5.3; the installer silences
  them via `css.preprocessorOptions.scss` in `vite.config.js`. Re-run the installer or copy that block.
- **Submit does nothing** — make sure the form uses `wire:submit` and the button `type="submit"`. The
  fields themselves never block submission (no native `required`).
- **Errors not showing** — the error key is the `wire:model` path; with a custom control and
  `input.select-search`, pass `name="your_property"` so the chrome knows which error to show.
- **Dark mode flashes or is stuck** — the stored theme lives in `localStorage` under `wb-theme`; the
  pre-paint snippet only renders when `theme.dark_mode` is on.

## Upgrading from 1.x

Version 2 needs PHP 8.4, Laravel 13 and Livewire 4.4.

1. **Update and clear the views:** `composer update rishadblack/wire-bootstrap`, then `php artisan view:clear`.
2. **Run the installer:** first `php artisan wire-bootstrap:install --dry-run` to see the changes, then without
   the flag. It moves the imports of a 1.x `app.scss` into the managed partial and keeps a `.bak` copy.
3. **Check your date properties.** They now receive `2026-10-08` instead of `08-Oct-2026`, and with a time
   `2026-10-08 14:30`. To keep the old values, add `'wire_format' => null` to `date` in `config/wire-bootstrap.php`.
   A config published by 1.x does not have this key and gets ISO.
4. **Republish the views** if you published them. Overrides now also apply to the short `<x-wb::…>` tags.
5. **Field ids:** inside Livewire they contain the component's id. For `#email` in CSS, JavaScript or tests, pass
   `id="email"` or select `[name="email"]`. To keep the ids of 1.x everywhere, set `defaults.unique_ids` to `false`
   in the config.
6. **`window.flatpickr` and `window.Quill`** are no longer set. Import them yourself where your own code uses them.
7. **Editor content:** formats the toolbar does not offer are dropped when a text is opened, and lost when it is
   edited. For saved texts with headings or images pass `formats="header,image"`, or a toolbar that has them.
8. **`--no-blaze`** does nothing any more, and the installer now fails when a step fails. Check your deploy scripts.

See [changelog.md](changelog.md) for the full list.

## License

MIT. See [license.md](license.md).
