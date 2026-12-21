<?php

namespace App\Services\LegacyImport;

/**
 * Old amounts are stored as text. MySQL read them by taking the leading number and ignoring the rest
 * ("2000`" = 2000, "645900?" = 645900, "?6010" = 0, "" = 0), so the old balances were built that way.
 * To keep every balance identical we read them the same way, rounded half away from zero to 4 decimals
 * like CAST(... AS DECIMAL(20,4)), and report every value that is not a clean number.
 */
final class LegacyAmount
{
    public static function parse(?string $raw): string
    {
        if ($raw === null) {
            return '0.0000';
        }
        if (! preg_match('/^\s*([+-]?)(\d*)(?:\.(\d*))?/', $raw, $m) || ($m[2] === '' && ($m[3] ?? '') === '')) {
            return '0.0000';
        }
        $int = $m[2] === '' ? '0' : ltrim($m[2], '0');
        $int = $int === '' ? '0' : $int;
        $frac = $m[3] ?? '';
        $value = $int.'.'.str_pad(substr($frac, 0, 4), 4, '0');
        if (strlen($frac) > 4 && $frac[4] >= '5') {
            $value = bcadd($value, '0.0001', 4);
        }
        if ($m[1] === '-' && bccomp($value, '0', 4) !== 0) {
            $value = '-'.$value;
        }

        return $value;
    }

    /** True when the stored text is empty, NULL or a plain number. */
    public static function isClean(?string $raw): bool
    {
        return $raw === null || trim($raw) === '' || preg_match('/^\s*-?\d+(\.\d+)?\s*$/', $raw) === 1;
    }
}
