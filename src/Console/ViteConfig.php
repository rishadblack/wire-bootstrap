<?php

namespace Rishadblack\WireBootstrap\Console;

/**
 * Edits the source of a Vite config (JavaScript or TypeScript) without
 * reformatting it. Both edits return false, and change nothing, when the config
 * has a form this class cannot read; the installer then prints a manual step.
 */
class ViteConfig
{
    /** The source with the contents of comments blanked, so offsets stay the same. */
    protected string $code = '';

    /** The same, with the contents of strings and regular expressions blanked too. */
    protected string $structure = '';

    public function __construct(protected string $source)
    {
        $this->update($source);
    }

    public function source(): string
    {
        return $this->source;
    }

    public function mentions(string $entry): bool
    {
        return preg_match('~[\'"`](?:\./)?'.preg_quote($entry, '~').'[\'"`]~', $this->code) === 1;
    }

    /**
     * List the entries in the input of the laravel() plugin.
     *
     * @param  list<string>  $entries
     */
    public function addInputs(array $entries): bool
    {
        $missing = array_values(array_filter($entries, fn (string $entry): bool => ! $this->mentions($entry)));

        if ($missing === []) {
            return true;
        }

        $call = $this->laravelCall();

        if ($call === null) {
            return false;
        }

        $quote = preg_match('~[\'"]~', $this->code, $match, 0, $call) === 1 ? $match[0] : "'";
        $items = array_map(fn (string $entry): string => $quote.$entry.$quote, $missing);
        $value = $this->skipSpace($call + 1);

        if ($this->structure[$value] === '{') {
            $options = $value;
            $value = $this->property($options, 'input');

            if ($value === false) {
                return false;
            }

            if ($value === null) {
                $this->addProperty($options, 'input: ['.implode(', ', $items).']');

                return true;
            }
        }

        $first = $this->structure[$value];

        if ($first === '[') {
            $this->prepend($value, $items);

            return true;
        }

        if (! in_array($first, ["'", '"', '`'], true)) {
            return false;
        }

        $end = (int) strpos($this->structure, $first, $value + 1) + 1;

        if (! in_array($this->structure[$this->skipSpace($end)], [',', '}', ')'], true)) {
            return false;
        }

        $this->update(
            substr($this->source, 0, $value)
            .'['.implode(', ', $items).', '.substr($this->source, $value, $end - $value).']'
            .substr($this->source, $end)
        );

        return true;
    }

    /**
     * Silence the `@import` deprecation that Bootstrap 5.3 causes in Sass.
     */
    public function silenceSassImports(): bool
    {
        // Also covers options that live outside the config object, such as in a variable.
        if (preg_match('~\bquietDeps\s*:~', $this->code) === 1
            && preg_match('~\bsilenceDeprecations\s*:\s*\[[^\]]*[\'"]import[\'"]~', $this->code) === 1) {
            return true;
        }

        $object = $this->configObject();

        if ($object === null) {
            return false;
        }

        $options = ['quietDeps: true', "silenceDeprecations: ['import']"];
        $path = ['css', 'preprocessorOptions', 'scss'];

        foreach ($path as $depth => $key) {
            $value = $this->property($object, $key);

            if ($value === null) {
                $this->addProperty($object, ...$this->nested(array_slice($path, $depth), $options));

                return true;
            }

            if ($value === false || $this->structure[$value] !== '{') {
                return false;
            }

            $object = $value;
        }

        $silenced = $this->property($object, 'silenceDeprecations');

        if ($silenced === false || ($silenced !== null && $this->structure[$silenced] !== '[')) {
            return false;
        }

        if ($silenced === null) {
            $this->addProperty($object, $options[1]);
        } elseif (preg_match('~\G\[[^\]]*[\'"]import[\'"]~', $this->code, $match, 0, $silenced) !== 1) {
            $this->prepend($silenced, ["'import'"]);
        }

        if ($this->property($object, 'quietDeps') === null) {
            $this->addProperty($object, $options[0]);
        }

        return true;
    }

    /**
     * Blank the contents of comments, and of strings and regular expressions
     * unless they are kept. Works on SCSS as well.
     */
    public static function blank(string $source, bool $keepStrings): string
    {
        $output = $source;
        $length = strlen($source);
        $previous = '(';

        for ($offset = 0; $offset < $length;) {
            $character = $source[$offset];
            $pair = substr($source, $offset, 2);
            $keep = $keepStrings;
            $from = $offset;

            if ($pair === '//') {
                $offset += strcspn($source, "\r\n", $offset);
                $keep = false;
                $to = $offset;
            } elseif ($pair === '/*') {
                $end = strpos($source, '*/', $offset + 2);
                $offset = $to = $end === false ? $length : $end + 2;
                $keep = false;
            } elseif (in_array($character, ["'", '"', '`'], true)) {
                for ($offset++; $offset < $length && $source[$offset] !== $character; $offset++) {
                    $offset += $source[$offset] === '\\' ? 1 : 0;
                }

                $from++;
                $to = min($offset, $length);
                $offset++;
                $previous = $character;
            } elseif ($character === '/' && str_contains('(,=:[!&|?{};', $previous)
                && preg_match('~\G/(?:[^/\\\\\[\r\n]|\\\\.|\[(?:[^\]\\\\\r\n]|\\\\.)*\])+/~', $source, $match, 0, $offset) === 1) {
                $offset = $to = $offset + strlen($match[0]);
                $previous = ')';
            } else {
                $previous = ctype_space($character) ? $previous : $character;
                $offset++;

                continue;
            }

            if (! $keep) {
                $blank = (string) preg_replace('~[^\r\n]~', ' ', substr($source, $from, $to - $from));
                $output = substr_replace($output, $blank, $from, $to - $from);
            }
        }

        return $output;
    }

    protected function update(string $source): void
    {
        $this->source = $source;
        $this->code = self::blank($source, keepStrings: true);
        $this->structure = self::blank($source, keepStrings: false);
    }

    /**
     * Offset of the parenthesis that opens the laravel() plugin call.
     */
    protected function laravelCall(): ?int
    {
        $name = preg_match('~\bimport\s+(\w+)[^;\'"]*?\bfrom\s+[\'"]laravel-vite-plugin[\'"]~', $this->code, $match) === 1
            ? $match[1]
            : 'laravel';

        if (preg_match('~(?<![\w$.])'.$name.'\s*\(~', $this->structure, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return null;
        }

        $open = $match[0][1] + strlen($match[0][0]) - 1;

        return $this->openBrackets(strlen($this->structure)) === [] ? $open : null;
    }

    /**
     * Offset of the brace that opens the object with the `plugins` of Vite.
     */
    protected function configObject(): ?int
    {
        $call = $this->laravelCall();

        if ($call === null) {
            return null;
        }

        $brackets = $this->openBrackets($call) ?? [];

        foreach ($brackets as $index => $offset) {
            if ($index > 0 && $this->structure[$offset] === '[' && $this->structure[$brackets[$index - 1]] === '{'
                && preg_match('~\bplugins\s*:\s*$~', substr($this->structure, 0, $offset)) === 1) {
                return $brackets[$index - 1];
            }
        }

        if (preg_match('~\bdefineConfig\s*\(\s*\{~', $this->structure, $match, PREG_OFFSET_CAPTURE) === 1) {
            return $match[0][1] + strlen($match[0][0]) - 1;
        }

        return null;
    }

    /**
     * Offsets of the brackets that are open at an offset, outermost first; null when they do not pair up.
     *
     * @return list<int>|null
     */
    protected function openBrackets(int $until): ?array
    {
        $open = [];

        for ($offset = 0; $offset < $until; $offset++) {
            $character = $this->structure[$offset];

            if (str_contains('([{', $character)) {
                $open[] = $offset;
            } elseif (str_contains(')]}', $character)) {
                $start = array_pop($open);

                if ($start === null || ['(' => '()', '[' => '[]', '{' => '{}'][$this->structure[$start]] !== $this->structure[$start].$character) {
                    return null;
                }
            }
        }

        return $open;
    }

    /**
     * Offset of a property's value in the object that opens at an offset: null when the object has no such
     * property, false when it is there without a value (shorthand or a method).
     */
    protected function property(int $object, string $name): int|false|null
    {
        $depth = 0;
        $previous = '';

        for ($offset = $object; $offset < strlen($this->structure); $offset++) {
            $character = $this->structure[$offset];

            if ($depth === 1 && ($previous === '{' || $previous === ',')
                && preg_match('~\G([\'"]?)'.$name.'\1(?![\w$])\s*(:?)\s*~', $this->code, $match, 0, $offset) === 1
                && ! ctype_space($character)) {
                return $match[2] === ':' ? $this->skipSpace($offset + strlen($match[0])) : false;
            }

            if (str_contains('([{', $character)) {
                $depth++;
            } elseif (str_contains(')]}', $character) && --$depth === 0) {
                return null;
            }

            $previous = ctype_space($character) ? $previous : $character;
        }

        return null;
    }

    /**
     * Offset of the first code at or after an offset.
     */
    protected function skipSpace(int $offset): int
    {
        return min($offset + strspn($this->structure, " \t\r\n", $offset), strlen($this->structure) - 1);
    }

    /**
     * @param  list<string>  $items
     */
    protected function prepend(int $array, array $items): void
    {
        $onePerLine = preg_match('~\G\[(\s*[\r\n][ \t]*)[^\s\]]~', $this->source, $match, 0, $array) === 1;
        $empty = $this->structure[$this->skipSpace($array + 1)] === ']';

        $text = $onePerLine
            ? implode('', array_map(fn (string $item): string => $match[1].$item.',', $items))
            : implode(', ', $items).($empty ? '' : ', ');

        $this->update(substr_replace($this->source, $text, $array + 1, 0));
    }

    /**
     * Add a property, given as its lines with four-space indents, at the start of an object.
     */
    protected function addProperty(int $object, string ...$lines): void
    {
        $eol = str_contains($this->source, "\r\n") ? "\r\n" : "\n";
        $lineStart = (int) strrpos(substr($this->source, 0, $object), "\n");
        $base = preg_match('~\G\n?([ \t]*)~', $this->source, $match, 0, $lineStart) === 1 ? $match[1] : '';
        $unit = preg_match('~^(\t| {2,})\S~m', $this->source, $match) === 1 ? $match[1] : '    ';
        $indent = $base.$unit;

        // Follow the indentation of the object's own first line when it has one.
        if (preg_match('~\G\{[ \t]*\r?\n(?:[ \t]*\r?\n)*([ \t]+)[^\s}]~', $this->source, $match, 0, $object) === 1) {
            $indent = $match[1];
        }

        $text = '';

        foreach ($lines as $line) {
            $level = intdiv(strspn($line, ' '), 4);
            $text .= $eol.$indent.str_repeat($unit, $level).ltrim($line, ' ');
        }

        $text .= ',';
        $after = $object + 1;
        $spaces = strspn($this->source, " \t", $after);

        if (! in_array($this->source[$after + $spaces] ?? '', ["\r", "\n"], true)) {
            $text .= $eol.($this->source[$after + $spaces] === '}' ? $base : $indent);
        } else {
            $spaces = 0;
        }

        $this->update(substr_replace($this->source, $text, $after, $spaces));
    }

    /**
     * @param  non-empty-list<string>  $path
     * @param  list<string>  $options
     * @return list<string>
     */
    protected function nested(array $path, array $options): array
    {
        $lines = array_map(fn (string $option): string => $option.',', $options);

        foreach (array_reverse($path) as $index => $key) {
            $lines = [
                $key.': {',
                ...array_map(fn (string $line): string => '    '.$line, $lines),
                $index === count($path) - 1 ? '}' : '},',
            ];
        }

        return $lines;
    }
}
