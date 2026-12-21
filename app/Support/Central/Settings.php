<?php

namespace App\Support\Central;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Settings of the control panel (company details on invoices, support contacts, defaults). */
class Settings
{
    public const DEFAULTS = [
        'company_name' => 'Fida Technologies',
        'company_phone' => '+93785115124',
        'company_email' => 'info@fida.af',
        'company_address' => 'Kabul, Afghanistan',
        'support_whatsapp' => '+12312934215',
        'bank_details' => '',
        'invoice_note' => 'Thank you for using SarafBook.',
        'invoice_due_days' => '15',
        'trial_days' => '14',
        'renewal_warning_days' => '30',
        'backup_keep' => '7',
    ];

    public static function all(): array
    {
        $saved = Cache::remember('central:settings', 600, fn () => DB::connection(config('tenancy.database.central_connection'))
            ->table('central_settings')->pluck('value', 'key')->all());

        return array_merge(self::DEFAULTS, array_filter($saved, fn ($v) => $v !== null));
    }

    public static function get(string $key): ?string
    {
        return self::all()[$key] ?? null;
    }

    public static function put(array $values): void
    {
        $db = DB::connection(config('tenancy.database.central_connection'));
        foreach ($values as $k => $v) {
            $db->table('central_settings')->updateOrInsert(['key' => $k], ['value' => $v]);
        }
        Cache::forget('central:settings');
    }
}
