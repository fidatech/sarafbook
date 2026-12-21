<?php

namespace App\Support;

/** Country calling codes for the WhatsApp number field, the ones a Sarafi's customers use first. Flags in public/img/flags. */
class Countries
{
    /** iso => [dial code, English name, local name] */
    public const LIST = [
        'af' => ['93', 'Afghanistan', 'افغانستان'], 'pk' => ['92', 'Pakistan', 'پاکستان'], 'ir' => ['98', 'Iran', 'ایران'],
        'ae' => ['971', 'UAE', 'امارات'], 'sa' => ['966', 'Saudi Arabia', 'سعودی'], 'tr' => ['90', 'Türkiye', 'ترکیه'],
        'us' => ['1', 'USA', 'امریکا'], 'ca' => ['1', 'Canada', 'کانادا'], 'gb' => ['44', 'United Kingdom', 'انگلستان'], 'de' => ['49', 'Germany', 'آلمان'],
        'in' => ['91', 'India', 'هند'], 'cn' => ['86', 'China', 'چین'], 'qa' => ['974', 'Qatar', 'قطر'], 'kw' => ['965', 'Kuwait', 'کویت'],
        'om' => ['968', 'Oman', 'عمان'], 'bh' => ['973', 'Bahrain', 'بحرین'], 'tj' => ['992', 'Tajikistan', 'تاجکستان'], 'uz' => ['998', 'Uzbekistan', 'ازبکستان'],
        'tm' => ['993', 'Turkmenistan', 'ترکمنستان'], 'kz' => ['7', 'Kazakhstan', 'قزاقستان'], 'ru' => ['7', 'Russia', 'روسیه'], 'au' => ['61', 'Australia', 'آسترالیا'],
        'fr' => ['33', 'France', 'فرانسه'], 'nl' => ['31', 'Netherlands', 'هالند'], 'se' => ['46', 'Sweden', 'سویدن'], 'no' => ['47', 'Norway', 'ناروی'],
        'dk' => ['45', 'Denmark', 'دنمارک'], 'be' => ['32', 'Belgium', 'بلجیم'], 'at' => ['43', 'Austria', 'اتریش'], 'ch' => ['41', 'Switzerland', 'سویس'],
        'it' => ['39', 'Italy', 'ایتالیا'], 'es' => ['34', 'Spain', 'هسپانیه'], 'gr' => ['30', 'Greece', 'یونان'], 'fi' => ['358', 'Finland', 'فنلند'],
        'pl' => ['48', 'Poland', 'پولند'], 'my' => ['60', 'Malaysia', 'مالیزیا'], 'id' => ['62', 'Indonesia', 'اندونیزیا'], 'jp' => ['81', 'Japan', 'جاپان'],
        'kr' => ['82', 'South Korea', 'کوریا'], 'eg' => ['20', 'Egypt', 'مصر'], 'iq' => ['964', 'Iraq', 'عراق'], 'sy' => ['963', 'Syria', 'سوریه'],
        'jo' => ['962', 'Jordan', 'اردن'], 'lb' => ['961', 'Lebanon', 'لبنان'], 'az' => ['994', 'Azerbaijan', 'آذربایجان'],
    ];

    /** For the page: [{iso, dial, name}] */
    public static function forJs(): array
    {
        $en = app()->getLocale() === 'en';
        $out = [];
        foreach (self::LIST as $iso => [$dial, $name, $local]) {
            $out[] = ['iso' => $iso, 'dial' => $dial, 'name' => $en ? $name : $local, 'find' => mb_strtolower($name.' '.$local.' +'.$dial)];
        }

        return $out;
    }

    /** The country of a number written with its code ("+93…"), longest code first. */
    public static function isoFor(?string $phone): ?string
    {
        $raw = trim((string) $phone);
        if (! str_starts_with($raw, '+') && ! str_starts_with($raw, '00')) {
            return null;
        }
        $d = preg_replace('/\D+/', '', $raw);
        $d = str_starts_with($raw, '00') ? substr($d, 2) : $d;
        $best = null;
        foreach (self::LIST as $iso => [$dial]) {
            if (str_starts_with($d, $dial) && (! $best || strlen($dial) > strlen(self::LIST[$best][0]))) {
                $best = $iso;
            }
        }

        return $best;
    }

    /** "+93 (0)700 111 222", "0093…", "0700111222" → "+93700111222". Empty when there are no digits. */
    public static function normalize(?string $raw, string $defaultDial = '93'): ?string
    {
        $raw = trim((string) $raw);
        $plus = str_starts_with($raw, '+') || str_starts_with($raw, '00');
        $d = preg_replace('/\D+/', '', $raw);
        if ($d === '') {
            return null;
        }
        if (str_starts_with($raw, '00')) {
            $d = substr($d, 2);
        }
        if (! $plus) {
            $d = $defaultDial.ltrim($d, '0');
        }

        return '+'.$d;
    }
}
