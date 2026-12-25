<?php

namespace Rishadblack\WireBootstrap\Support;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Translation\Translator;
use Illuminate\Support\Str;

/**
 * Config defaults and translated texts every field needs, read once per request (scoped binding) instead of once per
 * field. current() reads them again when the config or the locale changed in between.
 */
class FieldDefaults
{
    public ?string $size = null;

    public bool $floating = false;

    public bool $showPlaceholder = true;

    public bool $uniqueIds = true;

    public ?string $requiredMarker = null;

    public ?string $optionalMarker = null;

    protected string $placeholderLine = '';

    /** @var array<string, mixed>|null */
    protected ?array $config = null;

    protected ?string $locale = null;

    public function __construct(
        protected Repository $repository,
        protected Translator $translator,
    ) {}

    public static function current(): self
    {
        $defaults = app(self::class);

        $config = (array) $defaults->repository->get('wire-bootstrap');
        $locale = $defaults->translator->getLocale();

        // An unchanged config is the same array in memory, which PHP compares without looking inside.
        if ($config !== $defaults->config || $locale !== $defaults->locale) {
            $defaults->load($config, $locale);
        }

        return $defaults;
    }

    public function placeholder(string $label): string
    {
        return strtr($this->placeholderLine, [
            ':label' => $label,
            ':Label' => Str::ucfirst($label),
            ':LABEL' => Str::upper($label),
        ]);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    protected function load(array $config, string $locale): void
    {
        $this->config = $config;
        $this->locale = $locale;

        $size = $config['defaults']['size'] ?? null;

        $this->size = is_string($size) && $size !== '' ? $size : null;
        $this->floating = FieldState::boolean($config['defaults']['floating'] ?? false);
        $this->uniqueIds = (bool) ($config['defaults']['unique_ids'] ?? true);
        $this->showPlaceholder = (bool) ($config['defaults']['show_placeholder'] ?? true);
        $this->requiredMarker = ($config['markers']['required'] ?? true) ? $this->line('required_marker') : null;
        $this->optionalMarker = ($config['markers']['optional'] ?? true) ? $this->line('optional_marker') : null;
        $this->placeholderLine = $this->line('placeholder');
    }

    protected function line(string $key): string
    {
        $line = $this->translator->get('wire-bootstrap::wire-bootstrap.'.$key);

        return is_string($line) ? $line : '';
    }
}
