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

    // ──────────────────────────────────────────────
    // Period / range helpers
    // ──────────────────────────────────────────────

    /**
     * Convert a BS month key ("2082-03") to an AD date range [Y-m-d, Y-m-d].
     */
    public static function bsMonthToAdRange(string $bsMonthKey): array
    {
        [$y, $m] = array_map('intval', explode('-', $bsMonthKey));
        $padded = str_pad($m, 2, '0', STR_PAD_LEFT);

        $adStart = LaravelNepaliDate::from("{$y}-{$padded}-01", 'Y-m-d', 'np')
            ->toEnglishDate('Y-m-d');

        // End = day before the next BS month starts
        [$ny, $nm] = self::nextBsMonth($y, $m);
        $nPadded = str_pad($nm, 2, '0', STR_PAD_LEFT);
        $nextStart = LaravelNepaliDate::from("{$ny}-{$nPadded}-01", 'Y-m-d', 'np')
            ->toEnglishDate('Y-m-d');

        return [$adStart, Carbon::parse($nextStart)->subDay()->toDateString()];
    }

    /**
     * The BS month after the given one, handling year wrap.
     * @return array{0: int, 1: int}
     */
    public static function nextBsMonth(int $year, int $month): array
    {
        if ($month === 12) {
            return [$year + 1, 1];
        }
        return [$year, $month + 1];
    }

    /**
     * Nepali fiscal year quarters (FY starts Shrawan):
     *   Q1: Shrawan–Ashwin   (months 4-6 of FY start year)
     *   Q2: Kartik–Poush     (months 7-9)
     *   Q3: Magh–Chaitra     (months 10-12)
     *   Q4: Baisakh–Asar     (months 1-3 of FY end year)
     *
     * @return array{0: int, 1: int, 2: int, 3: int}  [startYear, startMonth, endYear, endMonth]
     */
    public static function quarterMonths(int $fyYear, int $quarter): array
    {
        return match ($quarter) {
            1 => [$fyYear, 4,  $fyYear, 6],
            2 => [$fyYear, 7,  $fyYear, 9],
            3 => [$fyYear, 10, $fyYear, 12],
            4 => [$fyYear + 1, 1, $fyYear + 1, 3],
        };
    }

    /**
     * Convert a fiscal quarter ("2083", 2) to an AD date range [Y-m-d, Y-m-d].
     */
    public static function bsQuarterToAdRange(int $fyYear, int $quarter): array
    {
        [$y1, $m1, $y2, $m2] = self::quarterMonths($fyYear, $quarter);

        $start = LaravelNepaliDate::from(sprintf('%d-%02d-01', $y1, $m1), 'Y-m-d', 'np')
            ->toEnglishDate('Y-m-d');

        // End = day before the month after the quarter's last month starts
        [$ny, $nm] = self::nextBsMonth($y2, $m2);
        $nextStart = LaravelNepaliDate::from(sprintf('%d-%02d-01', $ny, $nm), 'Y-m-d', 'np')
            ->toEnglishDate('Y-m-d');

        return [$start, Carbon::parse($nextStart)->subDay()->toDateString()];
    }

    /**
     * Fiscal year label: 2083 → "2083/84"
     */
    public static function fyLabel(int $fyYear): string
    {
        return $fyYear . '/' . str_pad((($fyYear + 1) % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Quarter label: "Q1 FY2083/84 (Shrawan–Ashwin)"
     */
    public static function quarterLabel(int $fyYear, int $quarter): string
    {
        $ranges = [
            1 => 'Shrawan–Ashwin',
            2 => 'Kartik–Poush',
            3 => 'Magh–Chaitra',
            4 => 'Baisakh–Asar',
        ];
        return sprintf('Q%d FY%s (%s)', $quarter, self::fyLabel($fyYear), $ranges[$quarter]);
    }

    /**
     * The fiscal year (start year) for a given BS year + month.
     * Shrawan (month 4) onwards belongs to FY starting that year.
     */
    public static function fiscalYearFor(int $bsYear, int $bsMonth): int
    {
        return $bsMonth >= 4 ? $bsYear : $bsYear - 1;
    }

    /**
     * The quarter (1-4) a BS month falls in, given its fiscal year.
     */
    public static function quarterFor(int $bsMonth): int
    {
        return match (true) {
            $bsMonth >= 4 && $bsMonth <= 6   => 1,
            $bsMonth >= 7 && $bsMonth <= 9   => 2,
            $bsMonth >= 10                   => 3,
            default                          => 4,   // months 1-3 (Baisakh-Asar)
        };
    }
}
