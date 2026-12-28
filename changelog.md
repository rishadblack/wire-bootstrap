# Changelog

All notable changes to `rishadblack/wire-bootstrap` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## 2.0.2 - 2026-12-28

### Security

- `input.editor`: copying a video or a formula escapes its value. Quill 2.0.3 copies it as raw HTML, so a crafted video
  address could put its own HTML on the clipboard (CVE-2025-15056).

## 2.0.1 - 2026-12-28

No changes: published by mistake with the code of 2.0.0. Use 2.0.2.

## 2.0.0 - 2026-12-25

See "Upgrading from 1.x" in the [readme](readme.md#upgrading-from-1x).

### Changed

- **Requires PHP 8.4, Laravel 13 and Livewire 4.4.** `livewire/blaze` is now a dependency.
- flatpickr and Quill are loaded when a page has a field that needs them. A page without them downloads 30 KB of
  JavaScript instead of 99 KB (gzipped, including Bootstrap). `window.flatpickr` and `window.Quill` are no longer set.
- `input.date` gives `wire:model` an ISO value; see `date.wire_format`.
- `input.editor` keeps only the formats its toolbar offers, and no longer embeds dropped image files.
- Field ids contain the Livewire component's id, so two components on a page no longer share them. Set
  `defaults.unique_ids` to `false` to keep the plain ids.
- The installer keeps its styles in a managed `_wire-bootstrap.scss`, no longer touches files it did not create
  without `--force`, and exits with an error when a step fails.

### Added

- `wire-format` on `input.date`, `formats` on `input.editor`, `--dry-run` on the installer.
- The installer handles TypeScript Vite configs, `app.ts`, pnpm, yarn, bun and Sass 2.
- Submit buttons show their spinner without `loading`.
- Errors and help texts are connected to their fields for screen readers. Tabs have arrow keys, the password button
  is reachable by keyboard, and the theme toggle follows the system when set to auto.
- The components work with `livewire.csp_safe` and a strict Content Security Policy.
- Browser tests, and a CI lane for the lowest supported dependencies.

### Fixed

- `input.date`: limits that change between renders had no effect, time-only limits were ignored, and the time of
  `min-date` and `max-date` was dropped.
- Radio and checkbox groups showed the wrong option checked when the option list changed.
- `input.range` with `show-value` showed 50 instead of the bound value and ignored changes made by the server.
- `button`: the spinner did not show for a bound `:wire:click` or for `wire:click` with modifiers.
- `input.select-search`: a bound placeholder was escaped twice.
- Published views had no effect on `<x-wb::…>` tags.
- Components did not start when the script loaded after Livewire.

### Removed

- The `docs` folder, which described the first version's design.

## 1.4.3 - 2026-12-25

### Fixed

- `input.editor`: content the server sets after the first render was not shown, and the next keystroke wrote the old
  text back over it. The editor now follows the bound property, also when it is emptied.
- `input.editor`: going back to a page with `wire:navigate` showed a second toolbar.
- `input.date`: the calendar did not know the bound date. It now opens on it and follows changes made by the server.
  A `Y-m-d` value is shown in the display format, and a saved date outside the allowed range stays visible.
- `input.date`: a `wire-bootstrap:date-options` event with only `disable` disabled every date. A date that is still
  allowed is no longer cleared, and the event no longer fails after the field was removed from the page.
- `wire-bootstrap:install`: empty objects in `package.json` became lists, which npm rejects. Indentation and non-ASCII
  text are kept, and a package listed in either dependency section is not added again.
- `wire-bootstrap:install`: `tom-select` is added to `package.json` when wire-tomselect is installed.
- `wire-bootstrap:install --force` keeps your previous file as `.bak`.

### Removed

- Internal build notes. Tests and docs are no longer part of the Composer package.

## 1.4.2 - 2026-12-18

### Fixed

- `input.file`: a validation error now shows under the field, not only as a red border (the field uses
  `feedback-block`, like `input.date`).

## 1.4.1 - 2026-12-14

### Fixed

- `input.date`: a validation error now shows under the field. The input sits behind `wire:ignore`, so the
  message was not a sibling of it and Bootstrap kept it hidden, and the input never got `is-invalid`. The error
  is now shown with `d-block`, and a `.wb-date` wrapper outside `wire:ignore` carries `is-invalid`, which the
  date picker copies onto the input whenever Livewire changes it.
- `field`: new `feedback-block` option that always shows its error (for controls behind `wire:ignore`).

## 1.4.0 - 2026-12-09

### Added

- `input.editor`: `document` toolbar preset (headings, colours, alignment, blockquote, link and table buttons:
  insert a table, add or delete a row or column, delete the table) and `inline` preset (emphasis, colours, link).
- `input.editor`: alignment is written as an inline `text-align` style instead of a `ql-align-*` class, so it
  survives HTML sanitizers.

## 1.3.2 - 2026-12-06

### Fixed

- `input.editor`: typing in an editor that opened with a saved value reaches `wire:model` again (1.3.1 broke it).
  The Quill instance was kept on the Alpine component, whose reactive proxy breaks Quill: pasting the saved value
  threw "Cannot read properties of null (reading 'offset')" and every later edit was lost. The instance now lives
  outside the reactive state.

## 1.3.1 - 2026-12-04

### Fixed

- `input.editor`: a saved value now shows when the editor opens. Alpine started the editor before Livewire's
  `wire:model` had filled the hidden input, so the editor always opened empty. It now reads the bound Livewire
  property (any `wire:model` modifier), and without Livewire reads the input after the binding has run. The
  plain-textarea fallback (no Quill) is filled the same way.

## 1.3.0 - 2026-11-18

### Added

- `input.select`: `rows` sets the HTML `size` attribute (the visible rows of a list box, e.g. `multiple rows="4"`).
  `size` stays the control size (`sm`, `lg`).

## 1.2.0 - 2026-11-17

### Added

- `thumb`: a small picture with a fallback. Props `src`, `alt` (labels it `role="img"`; without it the thumb is
  hidden from screen readers), `initials`, `name` (initials from the first and last word, multibyte-safe), `icon`
  (full class list), the slot as last fallback, `size` (`sm`, `md`, `lg` or pixels) and `shape` (`rounded`, `circle`,
  `square`). The image covers the fallback and removes itself when it fails to load.
- `avatar`: a round `thumb` for a person; the name is its label and gives the initials.
- Their styles in the `wire-bootstrap.scss` theme layer (`.wb-thumb`, Bootstrap CSS variables, light and dark mode).

## 1.1.0 - 2026-11-17

### Added

- `input.code`: a grouped code field — one box per group (default 4 × 4, `1234-5678-9012-3456`). Props `groups`
  (a count or a list of lengths such as `[3, 3, 4]`), `length`, `separator`, `formatted`, `alphanumeric`,
  `disabled`, `autofocus` plus the common field props. Typing moves on to the next box, Backspace in an empty
  box goes back, arrow keys move between boxes, and a paste with or without separators fills every box.
  Digits only unless `alphanumeric`. `wire:model` receives the plain value (or the separated one with
  `formatted`) through Alpine `x-modelable`. Labelled `role="group"` with a per-box `aria-label`, always
  left to right (RTL-safe).
- `pin-pad`: an on-screen PIN pad — masked dots, digit keys, delete and OK, plus keyboard input (digits,
  Backspace, Enter, Escape) while focused or page-wide with `global-keys`. Props `min`/`max` (4–6 by
  default), `submit` (a Livewire method called on OK / Enter / reaching `max`), `auto-submit`, `disabled`,
  `autofocus`, `size`, `label`, `name`, `id`, `help`. Every submit dispatches a `wb-pin-submit` browser
  event; keys lock while the `submit` call runs; a validation error turns the dots red and is announced.
- Alpine components `wbCode` and `wbPinPad` in `resources/js/wire-bootstrap.js`; their styles in the
  `wire-bootstrap.scss` theme layer (Bootstrap CSS variables, light and dark mode). Apps that imported the
  theme layer and the package JS need only `npm run build`.
- `Support\CodeOptions` (group lengths, code mount data, PIN bounds), config sections `code` (`groups`,
  `length`, `separator`) and `pin_pad` (`min`, `max`), and lang lines `code_label`, `code_group`,
  `pin_label`, `pin_entered`, `pin_erase`, `pin_submit` (a published lang file keeps working: missing keys
  fall back to the package's lines).

## 1.0.2 - 2026-10-28

### Fixed

- `input.email`, `input.number`, `input.switch` and `input.checkbox-group` escaped a bound label, help or placeholder
  twice (`:label="__('…')"` with an apostrophe showed `&#039;`). The wrappers now declare the props of the field they
  wrap and pass them on unescaped.

## 1.0.1 - 2026-10-10

### Added

- `resources/scss/wire-bootstrap.scss` theme layer: restyles the flatpickr calendar (days, ranges, today, month and
  year pickers, week numbers, time picker) with Bootstrap 5.3 CSS variables, so `input.date` follows light and dark
  mode and the app's `$primary`. The installer's `app.scss` stub imports it after the vendor styles; existing apps
  add the import by hand.

### Fixed

- The flatpickr calendar stayed white with dark text in dark mode.

## 1.0.0 - 2026-10-08

### Added

- `php artisan wire-bootstrap:install`: one-command Bootstrap 5.3 setup — npm dependencies (`bootstrap`,
  `@popperjs/core`, `flatpickr`, `sass`), a `resources/scss/app.scss` entry with variable-override
  sections, a managed `wire-bootstrap-setup.js` (with auto-detected wire-tomselect / wire-modals imports),
  a marker-managed import in `app.js`, conservative `vite.config.js` edits (SCSS entry + dart-sass
  deprecation silencing), the Livewire layout and the config. Idempotent; prints manual snippets for files
  it cannot parse. Flags: `--no-npm`, `--skip-build`, `--no-layout`, `--no-blaze`, `--force`.
- Field components (anonymous, Blaze-compilable, available as `<x-wire-bootstrap::*>` and `<x-wb::*>`):
  `input.text`, `input.email`, `input.number`, `input.hidden`, `input.password` (Alpine visibility
  toggle), `input.textarea`, `input.select`, `input.select-search` (field chrome for wire-tomselect),
  `input.checkbox`, `input.switch`, `input.checkbox-group`, `input.radio`, `input.date` (flatpickr),
  `input.editor` (Quill 2 rich text with `basic`/`full`/custom toolbars, bound through a hidden input,
  plain-textarea fallback), `input.file` (Livewire upload progress), `input.color`, `input.range`. Every field derives id/name/error
  key from `wire:model`, renders label + markers, validation error and help text, supports `size`,
  `floating` and `prepend`/`append` input groups, and renders `aria-required` instead of the native
  `required` attribute so Livewire validation always runs.
- UI components: `button` (variant/outline/size/icon + automatic `wire:target` loading spinner), `card`,
  `tabs`/`tab` (Alpine; resets inside a reopening wire-modals modal), `badge`, `alert`, `empty-state`,
  `theme-toggle` and `layout` (skeleton with slots, config-driven `@vite` entries and a pre-paint
  dark-mode snippet).
- Support classes: `FieldState` (field resolution), `Options` (both option shapes), `DateOptions`
  (flatpickr options + date normalisation), `Installer`, `NodePackages`.
- Automatic `livewire/blaze` integration: when installed, the package views are opted into Blaze's
  function compiler (config `wire-bootstrap.blaze`).
- Browser layer: Alpine components only (`wbDatepicker`, `wbTabs`, `wbThemeToggle`) — no jQuery, no
  loose scripts; Bootstrap behaviours via `data-bs-*`.
- Config (`wire-bootstrap`): alias prefix, Vite entries, field defaults, label markers, date display
  formats and flatpickr options, theme defaults, Blaze toggle. Publishable views and lang lines.
- Pest + Testbench suite (92 tests) and a Boost guideline + `wire-bootstrap-development` skill.
