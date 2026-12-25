<?php

namespace Rishadblack\WireBootstrap\Support;

use Illuminate\Support\ViewErrorBag;
use Illuminate\View\ComponentAttributeBag;
use Illuminate\View\Factory;
use Livewire\Component;

/**
 * Everything a form field view needs, resolved once per field: the wire:model
 * binding, derived name and id, label markers, placeholder, size, floating
 * mode and the validation error for the field. Views call resolve() in one
 *
 * @php line and render; no other logic lives in the Blade files.
 */
class FieldState
{
    public function __construct(
        public readonly ?string $model,
        public readonly ?string $name,
        public readonly ?string $id,
        public readonly ?string $label,
        public readonly ?string $placeholder,
        public readonly bool $required,
        public readonly bool $optional,
        public readonly ?string $help,
        public readonly ?string $size,
        public readonly bool $floating,
        public readonly ?string $errorKey,
        public readonly bool $invalid,
        public readonly ?string $error,
        public readonly ?string $requiredMarker,
        public readonly ?string $optionalMarker,
        public readonly ?string $errorId = null,
        public readonly ?string $helpId = null,
        public readonly ?string $describedBy = null,
    ) {}

    /**
     * @param array{
     *     label?: string|null,
     *     name?: string|null,
     *     id?: string|null,
     *     placeholder?: string|null,
     *     required?: mixed,
     *     optional?: mixed,
     *     help?: string|null,
     *     size?: string|null,
     *     floating?: mixed,
     *     option?: mixed,
     * } $props  "option" is the value of one checkbox of several bound to the same property
     */
    public static function resolve(ComponentAttributeBag $attributes, array $props, ?Factory $view = null): self
    {
        $view ??= app('view');
        $defaults = FieldDefaults::current();

        $model = self::firstAttribute($attributes, 'wire:model');

        $label = self::stringOrNull($props['label'] ?? null);
        $name = self::stringOrNull($props['name'] ?? null) ?? $model;
        $id = self::stringOrNull($props['id'] ?? null)
            ?? self::deriveId(self::optionKey($name, $props['option'] ?? null), $defaults->uniqueIds ? self::componentId($view) : null);
        $errorKey = $model ?? $name;
        $help = self::stringOrNull($props['help'] ?? null);

        $required = self::boolean($props['required'] ?? false);
        $optional = self::boolean($props['optional'] ?? false);
        $floating = self::boolean($props['floating'] ?? $defaults->floating);

        $size = self::stringOrNull($props['size'] ?? null) ?? $defaults->size;
        $size = in_array($size, ['sm', 'lg'], true) ? $size : null;

        [$invalid, $error] = self::resolveError($errorKey, $view);

        $errorId = $invalid && $id !== null ? $id.'-error' : null;
        $helpId = $help !== null && $id !== null ? $id.'-help' : null;

        $describedBy = implode(' ', array_filter([
            self::attributeText($attributes->get('aria-describedby')),
            $errorId,
            $helpId,
        ]));

        return new self(
            model: $model,
            name: $name,
            id: $id,
            label: $label,
            placeholder: self::resolvePlaceholder($props['placeholder'] ?? null, $label, $floating, $defaults),
            required: $required,
            optional: $optional,
            help: $help,
            size: $size,
            floating: $floating && $label !== null,
            errorKey: $errorKey,
            invalid: $invalid,
            error: $error,
            requiredMarker: $required ? $defaults->requiredMarker : null,
            optionalMarker: $optional ? $defaults->optionalMarker : null,
            errorId: $errorId,
            helpId: $helpId,
            describedBy: $describedBy === '' ? null : $describedBy,
        );
    }

    /**
     * Derive a stable, collision-free HTML id from the field name. Dotted
     * Livewire names become hyphenated with a short hash suffix so that
     * "user.name" and "user-name" never collide, while plain names stay as-is.
     * The scope (the Livewire component id) keeps two components on one page
     * that bind the same property apart.
     */
    public static function deriveId(?string $name, ?string $scope = null): ?string
    {
        if ($name === null) {
            return null;
        }

        $id = preg_replace('/[^A-Za-z0-9_-]/', '-', $name) ?? $name;

        if ($id !== $name) {
            $id .= '-'.substr(md5($name), 0, 6);
        }

        return $scope === null ? $id : $id.'-'.$scope;
    }

    /**
     * The id of the Livewire component being rendered, null outside Livewire. Livewire shares the component with every
     * view for the length of its render (islands included) and keeps the id across requests.
     */
    public static function componentId(Factory $view): ?string
    {
        $component = $view->shared('__livewire');

        return $component instanceof Component ? $component->getId() : null;
    }

    /**
     * What a button's loading state waits for: its wire:target, else its wire:click with any modifiers.
     */
    public static function loadingTarget(ComponentAttributeBag $attributes): ?string
    {
        return self::attributeText($attributes->get('wire:target'))
            ?? self::firstAttribute($attributes, 'wire:click');
    }

    public static function boolean(mixed $value, bool $default = false): bool
    {
        if ($value === null) {
            return $default;
        }

        if (is_bool($value)) {
            return $value;
        }

        // A valueless HTML attribute (e.g. plain "required") reaches us as "".
        if ($value === '') {
            return true;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    /**
     * The value of a directive, with or without modifiers (wire:model, wire:model.live, ...).
     */
    protected static function firstAttribute(ComponentAttributeBag $attributes, string $directive): ?string
    {
        foreach ($attributes->getAttributes() as $key => $value) {
            if ($key === $directive || str_starts_with((string) $key, $directive.'.')) {
                return self::attributeText($value);
            }
        }

        return null;
    }

    /**
     * The plain text of a value from the attribute bag. Bound and echoed values arrive there already escaped, so
     * echoing one again would escape it twice.
     */
    protected static function attributeText(mixed $value): ?string
    {
        $value = self::stringOrNull($value);

        return $value !== null && str_contains($value, '&')
            ? html_entity_decode($value, ENT_QUOTES | ENT_HTML5)
            : $value;
    }

    protected static function optionKey(?string $name, mixed $option): ?string
    {
        return $name !== null && is_scalar($option) ? $name.'.'.$option : $name;
    }

    protected static function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * An explicit placeholder wins; an explicit empty string suppresses it; by
     * default the label produces one. Floating labels require a placeholder,
     * so the label is used even when auto placeholders are off.
     */
    protected static function resolvePlaceholder(mixed $placeholder, ?string $label, bool $floating, FieldDefaults $defaults): ?string
    {
        if (is_string($placeholder)) {
            return $placeholder === '' ? null : $placeholder;
        }

        if ($label === null) {
            return null;
        }

        if ($defaults->showPlaceholder) {
            return $defaults->placeholder($label);
        }

        return $floating ? $label : null;
    }

    /**
     * Read the validation error through the view factory's shared data, the
     * access path that works both with and without the web middleware (and the
     * one Blaze supports).
     *
     * @return array{0: bool, 1: string|null}
     */
    protected static function resolveError(?string $errorKey, Factory $view): array
    {
        if ($errorKey === null) {
            return [false, null];
        }

        $errors = $view->shared('errors');

        if (! $errors instanceof ViewErrorBag || ! $errors->has($errorKey)) {
            return [false, null];
        }

        return [true, $errors->first($errorKey)];
    }
}
