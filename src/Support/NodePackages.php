<?php

namespace Rishadblack\WireBootstrap\Support;

use Illuminate\Filesystem\Filesystem;
use JsonException;
use RuntimeException;
use stdClass;

/**
 * Minimal, non-destructive package.json editing: adds missing dependency
 * entries, never downgrades or removes anything, and leaves every other key,
 * empty objects and the indentation untouched.
 */
class NodePackages
{
    public function __construct(protected Filesystem $files) {}

    /**
     * @param  array<string, string>  $dependencies
     * @param  array<string, string>  $devDependencies
     * @return bool whether the file changed
     */
    public function merge(string $path, array $dependencies = [], array $devDependencies = []): bool
    {
        if (! $this->files->exists($path)) {
            throw new RuntimeException("package.json not found at [{$path}].");
        }

        $source = $this->files->get($path);

        try {
            // Objects, not arrays: PHP cannot tell an empty {} from [] once it is an array.
            $package = json_decode($source, false, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $package = null;
        }

        if (! $package instanceof stdClass) {
            throw new RuntimeException("package.json at [{$path}] is not valid JSON.");
        }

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

        if ($changed) {
            $this->files->put($path, $this->encode($package, $source));
        }

        return $changed;
    }

    /**
     * Encode with the indentation the file already uses.
     */
    protected function encode(stdClass $package, string $source): string
    {
        $json = json_encode($package, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $indent = preg_match('/^([ \t]+)"/m', $source, $matches) === 1 ? $matches[1] : '    ';

        if ($indent !== '    ') {
            $json = (string) preg_replace_callback(
                '/^(?: {4})+/m',
                fn (array $match): string => str_repeat($indent, intdiv(strlen($match[0]), 4)),
                $json,
            );
        }

        return $json."\n";
    }
}
