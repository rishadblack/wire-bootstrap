<?php

namespace Rishadblack\WireBootstrap\Support;

use Illuminate\Filesystem\Filesystem;
use JsonException;
use RuntimeException;
use stdClass;

/**
 * Minimal, non-destructive package.json editing: adds missing dependency
 * entries, never downgrades or removes anything, and leaves every other key,
 * empty objects, the indentation and the line endings untouched.
 */
class NodePackages
{
    public function __construct(protected Filesystem $files) {}

    /**
     * The contents of package.json with the missing entries added.
     *
     * @param  array<string, string>  $dependencies
     * @param  array<string, string>  $devDependencies
     */
    public function merged(string $path, array $dependencies = [], array $devDependencies = []): string
    {
        $source = $this->source($path);
        $package = $this->decode($path, $source);
        $changed = false;

        foreach (['dependencies' => $dependencies, 'devDependencies' => $devDependencies] as $section => $additions) {
            foreach ($additions as $name => $constraint) {
                if (isset($package->dependencies->{$name}) || isset($package->devDependencies->{$name})) {
                    continue;
                }

                $entries = (array) ($package->{$section} ?? []);
                $entries[$name] = $constraint;
                ksort($entries);

                $package->{$section} = (object) $entries;
                $changed = true;
            }
        }

        return $changed ? $this->encode($package, $source) : $source;
    }

    /**
     * The version constraint package.json has for a package.
     */
    public function constraint(string $path, string $name): ?string
    {
        $package = $this->decode($path, $this->source($path));
        $constraint = $package->dependencies->{$name} ?? $package->devDependencies->{$name} ?? null;

        return is_string($constraint) ? $constraint : null;
    }

    protected function source(string $path): string
    {
        if (! $this->files->exists($path)) {
            throw new RuntimeException("package.json not found at [{$path}].");
        }

        return $this->files->get($path);
    }

    protected function decode(string $path, string $source): stdClass
    {
        try {
            // Objects, not arrays: PHP cannot tell an empty {} from [] once it is an array.
            $package = json_decode($source, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $package = null;
        }

        if (! $package instanceof stdClass) {
            throw new RuntimeException("package.json at [{$path}] is not valid JSON.");
        }

        return $package;
    }

    /**
     * Encode with the indentation, line endings and final newline the file already uses.
     */
    protected function encode(stdClass $package, string $source): string
    {
        $json = json_encode($package, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR);
        $indent = preg_match('/^([ \t]+)"/m', $source, $matches) === 1 ? $matches[1] : '    ';

        if ($indent !== '    ') {
            $json = (string) preg_replace_callback(
                '/^(?: {4})+/m',
                fn (array $match): string => str_repeat($indent, intdiv(strlen($match[0]), 4)),
                $json,
            );
        }

        if (str_ends_with($source, "\n")) {
            $json .= "\n";
        }

        return str_contains($source, "\r\n") ? str_replace("\n", "\r\n", $json) : $json;
    }
}
