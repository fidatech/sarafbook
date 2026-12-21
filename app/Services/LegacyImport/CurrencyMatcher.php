<?php

namespace App\Services\LegacyImport;

/**
 * Matches an old currency row (free-text name and symbol) to an ISO code, and checks its rate.
 * Old ids are not reliable: id 18 is GBP at one client and KWD at another.
 */
final class CurrencyMatcher
{
    /** code => [symbols, names (ps/fa/en, lowercase), typical units per USD [min, max], default rate, ps, fa, en] */
    public const KNOWN = [
        'USD' => [['$', 'usd'], ['ډالر', 'دالر', 'دلار', 'usd', 'dollar'], [1, 1], '1', 'ډالر', 'دالر', 'US Dollar'],
        'AFN' => [['؋', 'afn', 'af'], ['افغانی', 'افغانۍ', 'افغانئ', 'afghani', 'afn'], [40, 150], '70', 'افغانی', 'افغانی', 'Afghani'],
        'PKR' => [['₨', 'pkr', 'rs'], ['کلداری', 'کلدار', 'روپیه', 'pkr', 'rupee'], [150, 400], '280', 'کلداری', 'کلداری', 'Pakistani Rupee'],
        'EUR' => [['€', 'eur'], ['ایرو', 'یورو', 'یوروو', 'euro', 'eur'], [0.7, 1.3], '0.92', 'ایرو', 'یورو', 'Euro'],
        'AED' => [['aed', 'د.إ'], ['درهم', 'dirham', 'aed'], [3.5, 3.8], '3.6725', 'درهم', 'درهم', 'UAE Dirham'],
        'SAR' => [['sar', '﷼'], ['ریال', 'ریال سعودی', 'riyal', 'sar'], [3.6, 3.9], '3.75', 'ریال', 'ریال', 'Saudi Riyal'],
        'GBP' => [['£', 'gbp'], ['پونډ', 'پوند', 'pound', 'gbp'], [0.6, 1.1], '0.79', 'پونډ', 'پوند', 'British Pound'],
        'KWD' => [['kwd', 'د.ك'], ['دینار', 'دینار کویتی', 'کویتی', 'kwd', 'dinar'], [0.25, 0.35], '0.307', 'کویتي دینار', 'دینار کویتی', 'Kuwaiti Dinar'],
        'IRR' => [['irr', 'irt'], ['تومن', 'تومان', 'ریال ایرانی', 'toman'], [10000, 2000000], '42000', 'تومن', 'تومان', 'Iranian Rial'],
        'TRY' => [['₺', 'try', 'tl'], ['لیره', 'lira'], [10, 60], '34', 'لیره', 'لیره', 'Turkish Lira'],
        'CNY' => [['¥', 'cny', 'rmb'], ['یوان', 'yuan'], [6, 8], '7.2', 'یوان', 'یوان', 'Chinese Yuan'],
        'INR' => [['₹', 'inr'], ['هندی', 'کلداری هندی', 'inr'], [70, 100], '84', 'هندي روپۍ', 'روپیه هندی', 'Indian Rupee'],
    ];

    /** @return string|null ISO code, or null when nothing matches */
    public static function match(?string $name, ?string $symbol): ?string
    {
        $sym = mb_strtolower(trim((string) $symbol));
        $nm = mb_strtolower(trim((string) $name));

        // Symbol first: it was usually picked from a list, names are typed freely.
        foreach (self::KNOWN as $code => [$symbols]) {
            if ($sym !== '' && in_array($sym, $symbols, true)) {
                return $code;
            }
        }
        foreach (self::KNOWN as $code => [, $names]) {
            if ($nm !== '' && in_array($nm, $names, true)) {
                return $code;
            }
        }

        return null;
    }

    public static function plausible(string $code, mixed $rate): bool
    {
        if (! isset(self::KNOWN[$code]) || ! is_numeric($rate) || (float) $rate <= 0) {
            return isset(self::KNOWN[$code]) ? false : is_numeric($rate) && (float) $rate > 0;
        }
        [$min, $max] = self::KNOWN[$code][2];

        return (float) $rate >= $min && (float) $rate <= $max;
    }

    public static function defaultRate(string $code): ?string
    {
        return self::KNOWN[$code][3] ?? null;
    }

    /** @return array{0:?string,1:?string,2:?string} ps, fa, en names */
    public static function names(string $code): array
    {
        return isset(self::KNOWN[$code]) ? [self::KNOWN[$code][4], self::KNOWN[$code][5], self::KNOWN[$code][6]] : [null, null, null];
    }
}
