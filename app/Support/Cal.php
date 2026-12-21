<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;

/**
 * The three calendars of the system: Hijri Shamsi (the Afghan solar year: Hamal … Hut), Hijri Qamari (lunar, tabular)
 * and Gregorian. Dates are always stored Gregorian; this only changes how they are shown and typed.
 * The same arithmetic is in resources/js/app.js for the date boxes.
 */
class Cal
{
    public const ALL = ['gregorian', 'shamsi', 'qamari'];

    public const MONTHS = [
        'shamsi' => [
            'fa' => ['حمل', 'ثور', 'جوزا', 'سرطان', 'اسد', 'سنبله', 'میزان', 'عقرب', 'قوس', 'جدی', 'دلو', 'حوت'],
            'ps' => ['وری', 'غویی', 'غبرګولی', 'چنګاښ', 'زمری', 'وږی', 'تله', 'لړم', 'لیندۍ', 'مرغومی', 'سلواغه', 'کب'],
            'en' => ['Hamal', 'Sawr', 'Jawza', 'Saratan', 'Asad', 'Sunbula', 'Mizan', 'Aqrab', 'Qaws', 'Jadi', 'Dalw', 'Hut'],
        ],
        'qamari' => [
            'fa' => ['محرم', 'صفر', 'ربیع‌الاول', 'ربیع‌الثانی', 'جمادی‌الاول', 'جمادی‌الثانی', 'رجب', 'شعبان', 'رمضان', 'شوال', 'ذوالقعده', 'ذوالحجه'],
            'ps' => ['محرم', 'صفر', 'ربیع‌الاول', 'ربیع‌الثاني', 'جمادی‌الاول', 'جمادی‌الثاني', 'رجب', 'شعبان', 'رمضان', 'شوال', 'ذوالقعده', 'ذوالحجه'],
            'en' => ['Muharram', 'Safar', 'Rabi I', 'Rabi II', 'Jumada I', 'Jumada II', 'Rajab', 'Shaban', 'Ramadan', 'Shawwal', 'Dhu al-Qadah', 'Dhu al-Hijjah'],
        ],
        'gregorian' => [
            'fa' => ['جنوری', 'فبروری', 'مارچ', 'اپریل', 'می', 'جون', 'جولای', 'اگست', 'سپتمبر', 'اکتوبر', 'نومبر', 'دسمبر'],
            'ps' => ['جنوري', 'فبروري', 'مارچ', 'اپرېل', 'مۍ', 'جون', 'جولای', 'اګست', 'سپتمبر', 'اکتوبر', 'نومبر', 'دسمبر'],
            'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        ],
    ];

    private static ?string $current = null;

    /** The calendar of the signed-in user, else the company's, else Gregorian. */
    public static function current(): string
    {
        if (self::$current !== null) {
            return self::$current;
        }
        $c = null;
        try {
            if (function_exists('tenancy') && tenancy()->initialized) {
                $c = auth()->user()?->calendar ?: setting('calendar');
            }
        } catch (\Throwable) {
            // central pages and the console stay Gregorian
        }

        return self::$current = in_array($c, self::ALL, true) ? $c : 'gregorian';
    }

    public static function forget(): void
    {
        self::$current = null;
    }

    public static function months(?string $cal = null): array
    {
        $loc = in_array(app()->getLocale(), ['fa', 'ps', 'en'], true) ? app()->getLocale() : 'en';

        return self::MONTHS[$cal ?? self::current()][$loc];
    }

    /** Gregorian → [year, month, day] of a calendar. */
    public static function convert(int $gy, int $gm, int $gd, ?string $cal = null): array
    {
        return match ($cal ?? self::current()) {
            'shamsi' => self::toShamsi($gy, $gm, $gd),
            'qamari' => self::toQamari($gy, $gm, $gd),
            default => [$gy, $gm, $gd],
        };
    }

    /** "1405-09-25" or "1405-09-25 14:30" (always Latin digits, year first, so lists sort and line up). */
    public static function format(DateTimeInterface|string|null $date, bool $time = false, ?string $cal = null): string
    {
        if ($date === null || $date === '') {
            return '';
        }
        $d = $date instanceof DateTimeInterface ? $date : Carbon::parse($date);
        [$y, $m, $day] = self::convert((int) $d->format('Y'), (int) $d->format('n'), (int) $d->format('j'), $cal);

        return sprintf('%04d-%02d-%02d', $y, $m, $day).($time ? ' '.$d->format('H:i') : '');
    }

    /**
     * Read a date someone typed ("1405-09-25", "2026/12/16", "25-9-1405") in any of the calendars.
     * A year from 1700 on is Gregorian; otherwise the day is looked for in the chosen calendar, then the others.
     */
    public static function parse(string $text, ?string $cal = null): ?Carbon
    {
        $text = strtr(trim($text), ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']);
        if (! preg_match('/^(\d{1,4})[\/\-.](\d{1,2})[\/\-.](\d{1,4})$/', $text, $m)) {
            return null;
        }
        [$y, $mo, $d] = strlen($m[1]) >= 3 ? [(int) $m[1], (int) $m[2], (int) $m[3]] : [(int) $m[3], (int) $m[2], (int) $m[1]];
        if ($y < 100 || $mo < 1 || $mo > 12 || $d < 1 || $d > 31) {
            return null;
        }
        if ($y >= 1700) {
            return checkdate($mo, $d, $y) ? Carbon::create($y, $mo, $d)->startOfDay() : null;
        }
        $cal ??= self::current();
        foreach (array_unique([$cal === 'gregorian' ? 'shamsi' : $cal, 'shamsi', 'qamari']) as $c) {
            $guess = $c === 'shamsi' ? $y + 621 : (int) floor($y * 0.970224 + 621.5774);
            $day = Carbon::create($guess, 1, 1)->subDays(40);
            for ($i = 0; $i < 480; $i++, $day->addDay()) {
                if (self::convert($day->year, $day->month, $day->day, $c) === [$y, $mo, $d]) {
                    return $day->copy()->startOfDay();
                }
            }
        }

        return null;
    }

    /** "25 قوس 1405" */
    public static function long(DateTimeInterface|string $date, ?string $cal = null): string
    {
        $d = $date instanceof DateTimeInterface ? $date : Carbon::parse($date);
        [$y, $m, $day] = self::convert((int) $d->format('Y'), (int) $d->format('n'), (int) $d->format('j'), $cal);

        return $day.' '.self::months($cal)[$m - 1].' '.$y;
    }

    // ---- arithmetic (Julian day numbers) ----

    private static function g2d(int $y, int $m, int $d): int
    {
        $a = intdiv(14 - $m, 12);
        $yy = $y + 4800 - $a;
        $mm = $m + 12 * $a - 3;

        return $d + intdiv(153 * $mm + 2, 5) + 365 * $yy + intdiv($yy, 4) - intdiv($yy, 100) + intdiv($yy, 400) - 32045;
    }

    /** Solar Hijri by the 33-year arithmetic rule (the same as the jalaali-js breaks table for 1206–1498). */
    public static function toShamsi(int $gy, int $gm, int $gd): array
    {
        $gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = $gm > 2 ? $gy + 1 : $gy;
        $days = 355666 + 365 * $gy + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $gdm[$gm - 1];
        $jy = -1595 + 33 * intdiv($days, 12053);
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        [$jm, $jd] = $days < 186 ? [1 + intdiv($days, 31), 1 + $days % 31] : [7 + intdiv($days - 186, 30), 1 + ($days - 186) % 30];

        return [$jy, $jm, $jd];
    }

    /** Lunar Hijri, tabular (civil) calendar. The sighted month can differ by a day. */
    public static function toQamari(int $gy, int $gm, int $gd): array
    {
        $l = self::g2d($gy, $gm, $gd) - 1948440 + 10632;
        $n = intdiv($l - 1, 10631);
        $l = $l - 10631 * $n + 354;
        $j = intdiv(10985 - $l, 5316) * intdiv(50 * $l, 17719) + intdiv($l, 5670) * intdiv(43 * $l, 15238);
        $l = $l - intdiv(30 - $j, 15) * intdiv(17719 * $j, 50) - intdiv($j, 16) * intdiv(15238 * $j, 43) + 29;
        $m = intdiv(24 * $l, 709);
        $d = $l - intdiv(709 * $m, 24);

        return [30 * $n + $j - 30, $m, $d];
    }
}
