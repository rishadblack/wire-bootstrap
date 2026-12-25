<?php

namespace Rishadblack\WireBootstrap\Support;

/**
 * Quill toolbar presets for the editor field: `basic` (default), `full`,
 * `document` (with tables) and `inline`. An array passes through unchanged,
 * so any Quill toolbar spec works; the names `table`, `table-row-add`,
 * `table-column-add`, `table-row-delete`, `table-column-delete` and
 * `table-delete` add table buttons.
 */
class EditorOptions
{
    /**
     * @param  string|array<int, mixed>|null  $toolbar
     * @return array<int, mixed>
     */
    public static function toolbar(string|array|null $toolbar): array
    {
        if (is_array($toolbar)) {
            return $toolbar;
        }

        return match ($toolbar) {
            'full' => [
                [['header' => [1, 2, 3, false]]],
                ['bold', 'italic', 'underline', 'strike'],
                [['color' => []], ['background' => []]],
                [['list' => 'ordered'], ['list' => 'bullet']],
                [['align' => []]],
                ['blockquote', 'code-block'],
                ['link'],
                ['clean'],
            ],
            // Content for a web page: paragraph and section headings, colours, alignment, quotes, links and tables
            // (the table buttons switch on Quill's table module).
            'document' => [
                [['header' => [false, 2, 3, 4]]],
                ['bold', 'italic', 'underline', 'strike'],
                [['color' => []], ['background' => []]],
                [['list' => 'ordered'], ['list' => 'bullet']],
                [['align' => []]],
                ['blockquote', 'link'],
                ['table', 'table-row-add', 'table-column-add', 'table-row-delete', 'table-column-delete', 'table-delete'],
                ['clean'],
            ],
            // One line of text (a heading, a button label): emphasis, colour and links, no blocks.
            'inline' => [
                ['bold', 'italic', 'underline', 'strike'],
                [['color' => []], ['background' => []]],
                ['link', 'clean'],
            ],
            default => [
                ['bold', 'italic', 'underline'],
                [['list' => 'ordered'], ['list' => 'bullet']],
                ['link', 'clean'],
            ],
        };
    }

    /**
     * The Quill formats the editor accepts, so pasted or loaded content keeps
     * only what the toolbar offers: the formats of the toolbar's buttons plus
     * the extra ones, given as a list or a comma-separated string.
     *
     * @param  string|array<int, mixed>|null  $toolbar
     * @param  string|array<int, string>|null  $extra
     * @return list<string>
     */
    public static function formats(string|array|null $toolbar, string|array|null $extra = null): array
    {
        $names = self::toolbarNames(self::toolbar($toolbar));

        // Tab indents a list item, without a button for it.
        if (in_array('list', $names, true)) {
            $names[] = 'indent';
        }

        $extra = is_string($extra) ? explode(',', $extra) : ($extra ?? []);

        return array_values(array_unique(array_filter(
            [...$names, ...array_map(trim(...), $extra)],
            fn (string $name): bool => $name !== '' && $name !== 'clean' && ! str_starts_with($name, 'table-'),
        )));
    }

    /**
     * @param  array<int|string, mixed>  $toolbar
     * @return list<string>
     */
    protected static function toolbarNames(array $toolbar): array
    {
        $names = [];

        foreach ($toolbar as $key => $item) {
            if (is_string($key)) {
                $names[] = $key;
            } elseif (is_array($item)) {
                $names = [...$names, ...self::toolbarNames($item)];
            } elseif (is_string($item)) {
                $names[] = $item;
            }
        }

        return $names;
    }
}
