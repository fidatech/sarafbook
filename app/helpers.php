<?php

use App\Models\Setting;
use App\Support\Cal;

if (! function_exists('money')) {
    /**
     * Format an amount for display: thousands separators, no trailing zeros (up to $decimals places).
     * Always Western digits so numbers line up and read the same on every phone.
     */
    function money(string|int|float|null $amount, int $decimals = 2, bool $signed = false): string
    {
        $amount = (string) ($amount ?? '0');
        if (! is_numeric($amount)) {
            return $amount;
        }
        $negative = str_starts_with($amount, '-');
        $abs = ltrim($amount, '-');
        $rounded = bcadd($abs, '0.'.str_repeat('0', $decimals).'5', $decimals);
        [$int, $frac] = array_pad(explode('.', $rounded), 2, '');
        $frac = rtrim($frac, '0');
        $int = number_format((float) $int, 0, '.', ',');
        $out = $int.($frac !== '' ? '.'.$frac : '');
        if ($out === '0') {
            return '0';
        }

        return ($negative ? '−' : ($signed ? '+' : '')).$out;
    }
}

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('icon')) {
    /** Inline reference to the cached icon sprite (one 4 KB download for all icons). */
    function icon(string $name, string $class = 'w-5 h-5'): string
    {
        // Stroke settings live on the outer <svg>: attributes on the sprite file do not reach a <use> copy.
        return '<svg class="'.e($class).'" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use href="/icons.svg#'.e($name).'"/></svg>';
    }
}

if (! function_exists('cal_date')) {
    /** A stored (Gregorian) date in the user's calendar: "1405-09-25", with $time "1405-09-25 14:30". */
    function cal_date(DateTimeInterface|string|null $date, bool $time = false): string
    {
        return Cal::format($date, $time);
    }
}

if (! function_exists('fa')) {
    /** A solid icon from public/fa.svg (the set of the Fida Sarafi template), used in the menu and form headings. */
    function fa(string $name, string $class = ''): string
    {
        return '<svg class="fa '.e($class).'" fill="currentColor" aria-hidden="true"><use href="/fa.svg?v=1#'.e($name).'"/></svg>';
    }
}

if (! function_exists('parse_amount')) {
    /** "12,500.50", "۱۲٬۵۰۰" or " 12500 " → "12500.50"; anything else → "" (so validation fails clearly). */
    function parse_amount(string|int|float|null $value): string
    {
        $s = strtr((string) $value, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.', '٬' => '', ',' => '', ' ' => '']);

        return preg_match('/^\d+(\.\d{1,4})?$/', $s) ? $s : (preg_match('/^\d+\.\d+$/', $s) ? bcadd($s, '0', 4) : '');
    }
}

if (! function_exists('company_logo_url')) {
    /** URL of the client's logo, or null when it has none (the first letter of the name is shown instead). */
    function company_logo_url(): ?string
    {
        if (! tenancy()->initialized || ! ($v = setting('logo_version'))) {
            return null;
        }

        return route('brand.logo', ['v' => $v]);
    }
}
