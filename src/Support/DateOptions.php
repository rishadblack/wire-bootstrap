<?php

namespace Rishadblack\WireBootstrap\Support;

use DateTimeInterface;

/**
 * Builds the flatpickr mount data for the date field: the base options from
 * the component props and config, plus normalised enable/disable date lists.
 * flatpickr's dateFormat is the wire format (what wire:model receives) and
 * its altFormat the display format. All conversion happens here so the Alpine
 * component stays a thin consumer.
 */
class DateOptions
{
    /**
     * Sentinel accepted inside enableDates to disable every date.
     */
    public const DISABLE_ALL = 'disable_all';

    /**
     * @param array{
     *     date?: mixed,
     *     time?: mixed,
     *     format?: string|null,
     *     wireFormat?: string|null,
     *     minDate?: DateTimeInterface|string|null,
     *     maxDate?: DateTimeInterface|string|null,
     *     inline?: mixed,
     *     defaultDate?: DateTimeInterface|string|null,
     *     enableDates?: array<int, DateTimeInterface|string>|null,
     *     disableDates?: array<int, DateTimeInterface|string>|null,
     *     range?: mixed,
     * } $props
     * @return array{
     *     options: array<string, mixed>,
     *     enable: array<int, string>,
     *     disable: array<int, string>,
     *     disableAll: bool
     * }
     */
    public static function build(array $props): array
    {
        $date = FieldState::boolean($props['date'] ?? true, true);
        $time = FieldState::boolean($props['time'] ?? false);
        $inline = FieldState::boolean($props['inline'] ?? false);
        $range = FieldState::boolean($props['range'] ?? false);

        $format = $props['format'] ?? match (true) {
            ! $date && $time => 'h:i K',
            $date && $time => (string) config('wire-bootstrap.date.display_format_time', 'd-M-Y h:i K'),
            default => (string) config('wire-bootstrap.date.display_format', 'd-M-Y'),
        };

        $options = array_merge(
            [
                'dateFormat' => self::wireFormat($props['wireFormat'] ?? null, $format, $date, $time),
                'altInput' => true,
                'altFormat' => $format,
                'enableTime' => $time,
                'noCalendar' => ! $date,
                'monthSelectorType' => 'static',
                'inline' => $inline,
            ],
            $range ? ['mode' => 'range'] : [],
            self::limits($props['minDate'] ?? null, $props['maxDate'] ?? null, $date, $time),
            filled($props['defaultDate'] ?? null) ? ['defaultDate' => self::convertMoment($props['defaultDate'], $date, $time)] : [],
            (array) config('wire-bootstrap.date.flatpickr', []),
        );

        $enableDates = $props['enableDates'] ?? null;
        $disableAll = is_array($enableDates) && in_array(self::DISABLE_ALL, $enableDates, true);

        return [
            'options' => $options,
            'enable' => $disableAll ? [] : self::convertDates($enableDates),
            'disable' => self::convertDates($props['disableDates'] ?? null),
            'disableAll' => $disableAll,
        ];
    }

    /**
     * Normalise a list of dates in Y-m-d, d-M-Y, d-m-Y or any strtotime-able
     * form into Y-m-d strings. A time is dropped: the lists hold whole days.
     * Unparseable values are kept as-is.
     *
     * @param  array<int, DateTimeInterface|string>|null  $dates
     * @return array<int, string>
     */
    public static function convertDates(?array $dates): array
    {
        if ($dates === null) {
            return [];
        }

        $converted = [];

        foreach ($dates as $value) {
            if ($value === self::DISABLE_ALL) {
                continue;
            }

            $converted[] = self::convertDate($value);
        }

        return $converted;
    }

    /**
     * What wire:model receives: "iso", "display" (the display format) or
     * flatpickr tokens. A null in the config means the display format; a
     * config published by 1.x has no such key and gets ISO.
     */
    protected static function wireFormat(?string $wireFormat, string $display, bool $date, bool $time): string
    {
        $wireFormat ??= config('wire-bootstrap.date.wire_format', 'iso') ?? 'display';

        return match ($wireFormat) {
            'iso' => match (true) {
                ! $date && $time => 'H:i',
                $date && $time => 'Y-m-d H:i',
                default => 'Y-m-d',
            },
            'display' => $display,
            default => (string) $wireFormat,
        };
    }

    /**
     * The limits as flatpickr options. A field without a calendar has times to
     * limit, not dates, and a last day given without a time lasts until midnight.
     *
     * @return array<string, string>
     */
    protected static function limits(DateTimeInterface|string|null $min, DateTimeInterface|string|null $max, bool $date, bool $time): array
    {
        $limits = [];

        if (filled($min)) {
            $limits[$date ? 'minDate' : 'minTime'] = self::convertMoment($min, $date, $time);
        }

        if (filled($max)) {
            $max = self::convertMoment($max, $date, $time);

            if ($date && $time && preg_match('/^\d{4}-\d{2}-\d{2}$/', $max)) {
                $max .= ' 23:59';
            }

            $limits[$date ? 'maxDate' : 'maxTime'] = $max;
        }

        return $limits;
    }

    /**
     * Normalise a value to what the field picks: Y-m-d, "Y-m-d H:i" when the
     * field has a time and the value names one, or H:i for a time only.
     */
    protected static function convertMoment(DateTimeInterface|string $value, bool $date, bool $time): string
    {
        $value = self::text($value);
        $timestamp = $time ? strtotime($value) : false;

        if ($timestamp === false) {
            return self::convertDate($value);
        }

        if (! $date) {
            return date('H:i', $timestamp);
        }

        return date(date('H:i', $timestamp) === '00:00' ? 'Y-m-d' : 'Y-m-d H:i', $timestamp);
    }

    protected static function convertDate(DateTimeInterface|string $date): string
    {
        $date = self::text($date);
        // d-M-Y, d-m-Y and Y-m-d are all forms strtotime() reads as written.
        $timestamp = strtotime($date);

        return $timestamp === false ? $date : date('Y-m-d', $timestamp);
    }

    protected static function text(DateTimeInterface|string $value): string
    {
        return $value instanceof DateTimeInterface ? $value->format('Y-m-d H:i:s') : $value;
    }
}
