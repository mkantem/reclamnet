<?php

namespace App\Support;

final class Duration
{
    public static function fullDays(int $minutes): int
    {
        return intdiv(max(0, $minutes), 1440);
    }

    public static function formatDays(int $minutes, ?string $locale = null): string
    {
        $lang = $locale ?? app()->getLocale();
        $minutes = max(0, $minutes);
        $days = intdiv($minutes, 1440);
        $remainingMinutes = $minutes % 1440;
        $remainingHours = round($remainingMinutes / 60, 1);

        if ($remainingHours >= 24.0) {
            $days++;
            $remainingHours = 0.0;
            $remainingMinutes = 0;
        }

        if ($lang === 'fr') {
            $dayLabel = $days <= 1 ? "{$days} jour" : "{$days} jours";

            if ($remainingHours <= 0.0) {
                if ($days === 0 && $remainingMinutes > 0) {
                    return "0 jour ({$remainingMinutes} min)";
                }

                return $dayLabel;
            }

            $hoursText = self::trimDecimal($remainingHours);

            if ($days === 0) {
                return "0 jour ({$hoursText} h)";
            }

            return "{$dayLabel} {$hoursText} h";
        }

        $dayLabel = $days === 1 ? '1 day' : "{$days} days";

        if ($remainingHours <= 0.0) {
            if ($days === 0 && $remainingMinutes > 0) {
                return "0 days ({$remainingMinutes} min)";
            }

            return $dayLabel;
        }

        $hoursText = self::trimDecimal($remainingHours);
        $hourUnit = $remainingHours === 1.0 ? 'hr' : 'hrs';

        if ($days === 0) {
            return "0 days ({$hoursText} {$hourUnit})";
        }

        return "{$dayLabel} {$hoursText} {$hourUnit}";
    }

    public static function formatUnits(int|float $units, string $unit, ?string $locale = null): string
    {
        $lang = $locale ?? app()->getLocale();
        $clamped = max(0, $units);
        $rounded = is_int($clamped) ? (float) $clamped : round((float) $clamped, 2);
        $formatted = is_int($clamped) ? (string) $clamped : self::trimDecimal($rounded);

        if ($lang === 'fr') {
            $singular = $unit === 'hour' ? 'heure' : 'jour';
            $plural = $unit === 'hour' ? 'heures' : 'jours';
            $label = ($rounded === 1.0) ? $singular : $plural;

            return "{$formatted} {$label}";
        }

        $singular = $unit === 'hour' ? 'hour' : 'day';
        $plural = $unit === 'hour' ? 'hours' : 'days';
        $label = ($rounded === 1.0) ? $singular : $plural;

        return "{$formatted} {$label}";
    }

    private static function trimDecimal(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }
}
