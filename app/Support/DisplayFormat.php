<?php

namespace App\Support;

class DisplayFormat
{
    public static function number(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $raw = trim((string) $value);
        if (! is_numeric($raw)) {
            return $raw;
        }

        $negative = str_starts_with($raw, '-');
        $unsigned = ltrim($raw, '+-');

        [$intPart, $fracPart] = array_pad(explode('.', $unsigned, 2), 2, '');
        $intPart = ltrim($intPart, '0') ?: '0';
        $fracPart = rtrim($fracPart, '0');

        $formattedInt = strlen($intPart) > 15
            ? (preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $intPart) ?? $intPart)
            : number_format((float) $intPart, 0, '.', ',');

        $sign = ($negative && ($intPart !== '0' || $fracPart !== '')) ? '-' : '';

        return $fracPart !== '' ? $sign.$formattedInt.'.'.$fracPart : $sign.$formattedInt;
    }

    public static function currency(mixed $value, string $currency = 'LKR'): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $raw = trim((string) $value);
        if (! is_numeric($raw)) {
            return strtoupper($currency).' '.$raw;
        }

        $negative = str_starts_with($raw, '-');
        $unsigned = ltrim($raw, '+-');

        [$intPart, $fracPart] = array_pad(explode('.', $unsigned, 2), 2, '');
        $intPart = ltrim($intPart, '0') ?: '0';
        $fracPart = rtrim($fracPart, '0');

        if (strlen($fracPart) === 1) {
            $fracPart .= '0';
        }

        $formattedInt = strlen($intPart) > 15
            ? (preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $intPart) ?? $intPart)
            : number_format((float) $intPart, 0, '.', ',');

        $sign = ($negative && ($intPart !== '0' || $fracPart !== '')) ? '-' : '';
        $number = $fracPart !== '' ? $sign.$formattedInt.'.'.$fracPart : $sign.$formattedInt;

        return strtoupper($currency).' '.$number;
    }

    public static function percent(mixed $value): string
    {
        $formatted = self::number($value);

        return $formatted === '—' ? '—' : $formatted.'%';
    }

    public static function unitValue(mixed $value, string $singular, string $plural): string
    {
        $formatted = self::number($value);
        if ($formatted === '—') {
            return '—';
        }

        return $formatted.' '.($formatted === '1' ? $singular : $plural);
    }

    public static function criterionUnit(string $code, string $currency = 'LKR'): string
    {
        return match ($code) {
            'cost' => strtoupper($currency),
            'quality' => 'Level 1 to Level 5',
            'lead_time' => 'days',
            'warranty' => 'months',
            default => '',
        };
    }

    public static function criterionBound(mixed $value, string $code, string $currency = 'LKR'): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($code) {
            'cost' => self::currency($value, $currency),
            'quality' => 'Level '.self::number($value),
            'lead_time' => self::unitValue($value, 'day', 'days'),
            'warranty' => self::unitValue($value, 'month', 'months'),
            default => self::number($value),
        };
    }

    public static function directionLabel(string $direction): string
    {
        return match ($direction) {
            'cost' => 'Lower is better',
            'benefit' => 'Higher is better',
            default => ucfirst($direction),
        };
    }
}

