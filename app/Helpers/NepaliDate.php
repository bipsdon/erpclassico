<?php

namespace App\Helpers;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use Illuminate\Support\Carbon;

/**
 * Thin wrapper around anuzpandey/laravel-nepali-date.
 * All methods accept a Carbon instance, date string, or Y-m-d string.
 */
class NepaliDate
{
    /**
     * Convert an AD date to a formatted BS string.
     * Default format: "15 Asar 2082"
     */
    public static function format(Carbon|string $date, string $format = 'd F Y'): string
    {
        $ymd = $date instanceof Carbon ? $date->format('Y-m-d') : $date;
        return LaravelNepaliDate::from($ymd)->toNepaliDate($format);
    }

    /**
     * Return the BS year, month (1-12), and day for an AD date.
     * @return array{year: int, month: int, day: int}
     */
    public static function toArray(Carbon|string $date): array
    {
        $ymd = $date instanceof Carbon ? $date->format('Y-m-d') : $date;
        $arr = LaravelNepaliDate::from($ymd)->toNepaliDateArray();
        return ['year' => (int) $arr->year, 'month' => (int) $arr->month, 'day' => (int) $arr->day];
    }

    /**
     * BS month names (1 = Baisakh).
     */
    public static function monthNames(): array
    {
        return [
            1  => 'Baisakh',
            2  => 'Jestha',
            3  => 'Asar',
            4  => 'Shrawan',
            5  => 'Bhadra',
            6  => 'Ashwin',
            7  => 'Kartik',
            8  => 'Mangsir',
            9  => 'Poush',
            10 => 'Magh',
            11 => 'Falgun',
            12 => 'Chaitra',
        ];
    }

    /**
     * "YYYY-MM" key for a given AD date in BS (used for grouping).
     */
    public static function monthKey(Carbon|string $date): string
    {
        $bs = self::toArray($date);
        return $bs['year'] . '-' . str_pad($bs['month'], 2, '0', STR_PAD_LEFT);
    }

    /**
     * Human label for a BS year-month key: "Asar 2082"
     */
    public static function monthLabel(string $key): string
    {
        [$year, $month] = explode('-', $key);
        return (self::monthNames()[(int) $month] ?? '?') . ' ' . $year;
    }

    /**
     * Short display: AD date + BS in parentheses.
     * e.g. "15 Jun 2025 (01 Asar 2082)"
     */
    public static function dual(Carbon|string $date): string
    {
        $carbon = $date instanceof Carbon ? $date : Carbon::parse($date);
        $ad = $carbon->format('d M Y');
        $bs = self::format($carbon);
        return $ad . ' (' . $bs . ')';
    }
}
