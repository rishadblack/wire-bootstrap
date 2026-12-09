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
}
