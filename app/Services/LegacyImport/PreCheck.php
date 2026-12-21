<?php

namespace App\Services\LegacyImport;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Reads the staging database and lists what will be imported and every problem found,
 * before anything is written to the client database.
 */
class PreCheck
{
    public const REQUIRED_TABLES = ['customers', 'currencies', 'entries'];

    public const OPTIONAL_TABLES = ['remittances', 'exchanges', 'users', 'details', 'balances', 'notifications', 'currency_lists', 'prices'];

    public function __construct(private string $connection = 'legacy') {}

    private function db(): Connection
    {
        return DB::connection($this->connection);
    }

    /** @return array<string,mixed> */
    public function run(): array
    {
        $db = $this->db();
        $tables = array_map(fn ($r) => array_values((array) $r)[0], $db->select('SHOW TABLES'));
        $missing = array_values(array_diff(self::REQUIRED_TABLES, $tables));
        if ($missing) {
            return ['ok' => false, 'blocking' => ['Missing tables: '.implode(', ', $missing)], 'tables' => $tables];
        }
        $has = fn (string $t) => in_array($t, $tables, true);

        $issues = [];
        $warn = function (string $code, string $message, array $rows = []) use (&$issues) {
            $issues[] = ['code' => $code, 'message' => $message, 'rows' => array_slice($rows, 0, 50), 'count' => count($rows)];
        };

        $counts = [
            'accounts' => $db->table('customers')->count(),
            'entries' => $db->table('entries')->count(),
            'entries_active' => $db->table('entries')->where('status', 'active')->count(),
            'entries_deleted' => $db->table('entries')->where('status', '<>', 'active')->count(),
            'hawalas' => $has('remittances') ? $db->table('remittances')->count() : 0,
            'exchanges' => $has('exchanges') ? $db->table('exchanges')->count() : 0,
            'users' => $has('users') ? $db->table('users')->count() : 0,
            'activity_log' => $has('notifications') ? $db->table('notifications')->count() : 0,
            'cash_snapshots' => $has('balances') ? $db->table('balances')->count() : 0,
        ];
        $range = $db->table('entries')->selectRaw('MIN(created_at) a, MAX(created_at) b')->first();

        $company = $has('details') ? $db->table('details')->orderBy('id')->first() : null;

        // Accounts 0 and 1
        foreach ([1 => 'cash account (دخل)', 0 => 'walk-in customer'] as $id => $label) {
            if (! $db->table('customers')->where('id', $id)->exists()) {
                $n = $db->table('entries')->where('customer_id', $id)->count();
                $warn('missing_system_account', "Account $id ($label) is missing from customers; $n ledger rows use it. It will be created.");
            }
        }

        // Ledger rows pointing at accounts or currencies that do not exist
        $orphanAcc = $db->table('entries as e')->leftJoin('customers as c', 'c.id', '=', 'e.customer_id')
            ->whereNull('c.id')->whereNotIn('e.customer_id', [0, 1])->distinct()->pluck('e.customer_id')->all();
        if ($orphanAcc) {
            $warn('unknown_account', 'Ledger rows use accounts that do not exist; placeholder accounts will be created.', $orphanAcc);
        }
        $orphanCur = $db->table('entries as e')->leftJoin('currencies as c', 'c.id', '=', 'e.currency_id')
            ->whereNull('c.id')->distinct()->pluck('e.currency_id')->all();
        if ($orphanCur) {
            $warn('unknown_currency', 'Ledger rows use currencies that do not exist; placeholder currencies will be created.', $orphanCur);
        }

        // Amounts
        $dirty = [];
        $both = [];
        $db->table('entries')->select('id', 'customer_id', 'currency_id', 'credit', 'debit', 'status')->orderBy('id')
            ->chunk(5000, function ($rows) use (&$dirty, &$both) {
                foreach ($rows as $r) {
                    foreach (['credit', 'debit'] as $f) {
                        if (! LegacyAmount::isClean($r->$f)) {
                            $dirty[] = ['id' => $r->id, 'account' => $r->customer_id, 'field' => $f, 'stored' => $r->$f, 'read_as' => LegacyAmount::parse($r->$f), 'status' => $r->status];
                        }
                    }
                    if (bccomp(LegacyAmount::parse($r->credit), '0', 4) !== 0 && bccomp(LegacyAmount::parse($r->debit), '0', 4) !== 0) {
                        $both[] = ['id' => $r->id, 'credit' => $r->credit, 'debit' => $r->debit];
                    }
                }
            });
        if ($dirty) {
            $warn('dirty_amount', 'Amounts with characters other than digits. They are read the way the old system read them (the leading number only); check them with the client.', $dirty);
        }
        if ($both) {
            $warn('credit_and_debit', 'Rows with both a credit and a debit; imported as the net amount.', $both);
        }
        $nullDates = $db->table('entries')->whereNull('created_at')->pluck('id')->all();
        if ($nullDates) {
            $warn('missing_date', 'Ledger rows without a date; they get 1970-01-01 so they stay first in statements, as before.', $nullDates);
        }
        $restored = $db->table('entries')->where('status', 'active')->where('deleted_by', '<>', 0)->get(['id', 'customer_id', 'currency_id', 'credit', 'debit'])->map(fn ($r) => (array) $r)->all();
        if ($restored) {
            $warn('restored_entry', 'Entries deleted and then restored (active, deleted_by set). They count in balances; the old statement page hid them.', $restored);
        }
        $cashNonSafe = $db->table('entries')->where('customer_id', 1)->where('is_safe', '<>', '1')->pluck('id')->all();
        if ($cashNonSafe) {
            $warn('cash_row_not_safe', 'Rows on the cash account marked as not moving cash; posted to legacy clearing.', $cashNonSafe);
        }

        // Currencies
        $currencies = [];
        foreach ($db->table('currencies')->orderBy('id')->get() as $c) {
            $code = CurrencyMatcher::match($c->name, $c->symbol);
            $rate = $c->rate;
            $currencies[] = [
                'legacy_id' => $c->id, 'name' => $c->name, 'symbol' => $c->symbol, 'type' => $c->type, 'rate' => $rate,
                'code' => $code, 'rate_ok' => $code ? CurrencyMatcher::plausible($code, $rate) : false,
                'suggested_rate' => $code ? CurrencyMatcher::defaultRate($code) : null,
                'deleted' => ! empty($c->deleted_by),
            ];
        }
        $unmatched = array_values(array_filter($currencies, fn ($c) => $c['code'] === null));
        if ($unmatched) {
            $warn('currency_unmatched', 'Currencies that could not be matched to an ISO code; confirm them before importing.', $unmatched);
        }
        $badRate = array_values(array_filter($currencies, fn ($c) => $c['code'] !== null && ! $c['rate_ok']));
        if ($badRate) {
            $warn('currency_rate', 'Currencies whose rate is missing or not a units-per-USD rate. Confirm a rate; balances do not depend on it.', $badRate);
        }
        $codes = array_count_values(array_filter(array_column($currencies, 'code')));
        $dupes = array_keys(array_filter($codes, fn ($n) => $n > 1));
        if ($dupes) {
            $warn('currency_duplicate', 'More than one old currency matches the same code: '.implode(', ', $dupes).'. They are kept apart.');
        }

        // Hawalas and exchanges
        if ($has('remittances')) {
            $pending = $db->table('remittances')->whereIn('status', ['pending', '0'])->count();
            if ($pending) {
                $warn('pending_hawala', "$pending hawalas are pending; they are imported as pending.");
            }
            $noRows = $db->table('remittances as r')->leftJoin('entries as e', 'e.remittance_id', '=', 'r.id')->whereNull('e.id')->pluck('r.id')->all();
            if ($noRows) {
                $warn('hawala_without_entries', 'Hawalas with no ledger rows; imported as records only.', $noRows);
            }
        }
        if ($has('exchanges')) {
            $noRows = $db->table('exchanges as x')->leftJoin('entries as e', 'e.exchange_id', '=', 'x.id')->whereNull('e.id')->pluck('x.id')->all();
            if ($noRows) {
                $warn('exchange_without_entries', 'Exchanges with no ledger rows; imported as records only.', $noRows);
            }
            $opening = $db->table('exchanges')->where(fn ($q) => $q->where('purchase_amount', 0)->orWhere('sale_amount', 0))->pluck('id')->all();
            if ($opening) {
                $warn('opening_exchange', 'Exchanges with 0 on one side are cash adjustments, not trades (e.g. opening cash); their cash rows go to capital and opening balances so they do not count as exchange profit.', $opening);
            }
        }
        if ($has('users')) {
            $dup = $db->table('users')->select('email')->groupBy('email')->havingRaw('COUNT(*) > 1')->pluck('email')->all();
            if ($dup) {
                $warn('duplicate_email', 'Users sharing an email; later ones get a suffix.', $dup);
            }
        }

        return [
            'ok' => empty($unmatched),
            'blocking' => $unmatched ? ['Confirm the ISO code of every currency.'] : [],
            'company' => $company ? ['name' => $company->company_name ?? null, 'lang' => $company->lang ?? null] : null,
            'counts' => $counts,
            'date_range' => [$range->a ?? null, $range->b ?? null],
            'currencies' => $currencies,
            'issues' => $issues,
        ];
    }
}
