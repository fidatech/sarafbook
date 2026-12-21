<?php

namespace App\Services\LegacyImport;

use App\Models\Account;
use App\Models\Exchange;
use App\Models\Hawala;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Ledger\Ledger;
use App\Services\Tenancy\TenantSetup;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/**
 * Copies an old-system database (already loaded into the staging connection) into the
 * current client database, following the mapping in the design spec:
 *
 *  - every old ledger row becomes one transaction with the same id: the row's own account line
 *    exactly as it was, plus a balancing line (cash when is_safe = 1, legacy clearing otherwise;
 *    for rows on the old cash account 1 the balancing line goes to FX position, commission income,
 *    general expense or opening equity by action code);
 *  - deleted rows come in voided; restored rows (active with deleted_by set) count;
 *  - accounts keep their old id as account number.
 *
 * Runs inside one database transaction; Reconciler then compares old and new figures and any
 * difference rolls everything back.
 */
class LegacyImporter
{
    private Connection $src;

    private Connection $dst;

    /** old customer id => new account id */
    private array $accounts = [];

    /** old currency id => new currency id */
    private array $currencies = [];

    /** old user id => new user id */
    private array $users = [];

    /** system_key => account id */
    private array $system = [];

    /** old exchange id => new exchange id */
    private array $exchanges = [];

    /** old remittance id => new hawala id */
    private array $hawalas = [];

    /** old exchange ids imported as opening balances */
    private array $openingExchanges = [];

    private array $notes = [];

    /** @var callable|null */
    private $progress;

    /**
     * @param  array{currency_codes?:array<int,string>, rates?:array<string,string>}  $options
     */
    public function __construct(private array $options = [], string $source = 'legacy')
    {
        $this->src = DB::connection($source);
        $this->dst = DB::connection();
    }

    public function onProgress(callable $cb): static
    {
        $this->progress = $cb;

        return $this;
    }

    private function step(string $message): void
    {
        $this->progress && ($this->progress)($message);
    }

    private function hasTable(string $table): bool
    {
        return $this->src->getSchemaBuilder()->hasTable($table);
    }

    /**
     * Imports and reconciles. The client database must be freshly migrated and empty.
     *
     * @return array<string,mixed> report
     */
    public function run(): array
    {
        if ($this->dst->table('transactions')->exists() || $this->dst->table('accounts')->where('is_system', false)->exists()) {
            throw new ImportFailed('The client database is not empty. Re-run with a fresh database.');
        }

        $started = microtime(true);
        $this->dst->disableQueryLog();

        $report = $this->dst->transaction(function () {
            $this->step('Setting up roles, grades and system accounts');
            app(TenantSetup::class)->run(false);
            $this->system = $this->dst->table('accounts')->whereNotNull('system_key')->pluck('id', 'system_key')->all();

            $this->step('Importing settings and users');
            $this->importSettings();
            $this->importUsers();
            $this->step('Importing currencies');
            $this->importCurrencies();
            $this->step('Importing accounts');
            $this->importAccounts();
            $this->step('Importing exchanges and hawalas');
            $this->importExchanges();
            $this->importHawalas();
            $this->step('Importing ledger rows');
            $counts = $this->importEntries();
            $this->step('Building balances');
            app(Ledger::class)->rebuildBalances();
            $this->step('Importing cash snapshots and activity log');
            $this->importCashClosings();
            $logs = $this->importActivityLog();

            $this->step('Reconciling against the old system');
            $checks = (new Reconciler($this->src, $this->dst))->run();
            $failed = array_filter($checks, fn ($c) => ! $c['passed']);

            $report = [
                'counts' => $counts + [
                    'accounts' => count($this->accounts),
                    'currencies' => count($this->currencies),
                    'users' => count($this->users),
                    'exchanges' => count($this->exchanges),
                    'hawalas' => count($this->hawalas),
                    'activity_log' => $logs,
                ],
                'checks' => $checks,
                'notes' => $this->notes,
            ];

            if ($failed) {
                // Throwing inside the transaction rolls back every row written.
                throw new ImportFailed('Reconciliation failed: '.implode('; ', array_map(fn ($c) => $c['name'].' ('.$c['mismatches'].' differences)', $failed)), $report);
            }

            return $report;
        });

        $report['seconds'] = round(microtime(true) - $started, 1);

        return $report;
    }

    private function importSettings(): void
    {
        if (! $this->hasTable('details')) {
            return;
        }
        $d = $this->src->table('details')->orderBy('id')->first();
        if (! $d) {
            return;
        }
        $map = [
            'company_name' => $d->company_name ?? null,
            'company_address' => $d->address ?? null,
            'company_contacts' => $d->contacts ?? null,
            'receipt_note_1' => $d->note1 ?? null,
            'receipt_note_2' => $d->note2 ?? null,
            'theme_color' => $d->background ?? null,
            // Old system: ps, en or pr (Persian = Dari). Anything else falls back to Dari.
            'locale' => in_array($d->lang ?? null, ['ps', 'en'], true) ? $d->lang : 'fa',
        ];
        $now = now();
        foreach ($map as $key => $value) {
            $this->dst->table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    private function importUsers(): void
    {
        if (! $this->hasTable('users')) {
            return;
        }
        $seen = [];
        $locale = null; // users follow the company language until they choose their own
        $ownerRole = $this->dst->table('roles')->where('name', 'Owner')->value('id');

        foreach ($this->src->table('users')->orderBy('id')->get() as $u) {
            $email = mb_strtolower(trim($u->email));
            if (isset($seen[$email])) {
                $email = preg_replace('/@/', '+'.$u->id.'@', $email, 1);
                $this->notes[] = "User {$u->id} shares an email with another user; imported as {$email}.";
            }
            $seen[$email] = true;
            $id = $this->dst->table('users')->insertGetId([
                'name' => $u->name,
                'email' => $email,
                'email_verified_at' => $u->email_verified_at ?? null,
                'password' => $u->password,          // bcrypt hash copied unchanged: old passwords keep working
                'locale' => $locale,
                'is_active' => true,
                'legacy_id' => $u->id,
                'created_at' => $u->created_at,
                'updated_at' => $u->updated_at,
            ]);
            $this->users[$u->id] = $id;
            if ($ownerRole) {
                $this->dst->table('model_has_roles')->insert(['role_id' => $ownerRole, 'model_type' => User::class, 'model_id' => $id]);
            }
        }
    }

    private function importCurrencies(): void
    {
        $codes = $this->options['currency_codes'] ?? [];
        $rates = $this->options['rates'] ?? [];
        $used = [];
        $sort = 0;

        foreach ($this->src->table('currencies')->orderBy('id')->get() as $c) {
            $code = strtoupper($codes[$c->id] ?? CurrencyMatcher::match($c->name, $c->symbol) ?? '');
            if ($code === '') {
                throw new ImportFailed("Currency {$c->id} ({$c->name} {$c->symbol}) has no ISO code. Confirm it before importing.");
            }
            if (isset($used[$code])) {
                $this->notes[] = "Currency {$c->id} ({$c->name}) matches {$code} like currency {$used[$code]}; kept apart as {$code}-{$c->id}.";
                $code = $code.'-'.$c->id;
            }
            $used[$code] = $c->id;
            $base = explode('-', $code)[0];

            $rate = $rates[$code] ?? $rates[$base] ?? null;
            if ($rate === null) {
                $rate = CurrencyMatcher::plausible($base, $c->rate) ? (string) $c->rate : CurrencyMatcher::defaultRate($base);
                if (! CurrencyMatcher::plausible($base, $c->rate)) {
                    $this->notes[] = "Currency {$code}: old rate {$c->rate} is not a units-per-USD rate; used {$rate}. Confirm it in settings.";
                }
            }
            [$ps, $fa, $en] = CurrencyMatcher::names($base);

            $id = $this->dst->table('currencies')->insertGetId([
                'code' => $code,
                'symbol' => $c->symbol,
                'name_ps' => $c->name ?: $ps,
                'name_fa' => $fa ?? $c->name,
                'name_en' => $en ?? $c->name,
                'decimals' => 0,
                'rate_to_usd' => $rate ?: '1',
                'display_mode' => ($c->type ?? 'up') === 'down' ? 'divide' : 'multiply',
                'is_base' => $base === 'USD',
                'is_active' => empty($c->deleted_by),
                'sort' => ++$sort,
                'legacy_id' => $c->id,
                'created_at' => $c->created_at ?? now(),
                'updated_at' => $c->updated_at ?? now(),
            ]);
            $this->currencies[$c->id] = $id;
            $this->dst->table('exchange_rates')->insert([
                'currency_id' => $id, 'rate' => $rate ?: '1', 'effective_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // Ledger rows pointing at a currency that no longer exists
        $orphans = $this->src->table('entries as e')->leftJoin('currencies as c', 'c.id', '=', 'e.currency_id')
            ->whereNull('c.id')->distinct()->pluck('e.currency_id');
        foreach ($orphans as $oid) {
            $this->currencies[$oid] = $this->dst->table('currencies')->insertGetId([
                'code' => 'OLD-'.$oid, 'name_ps' => "Old currency {$oid}", 'name_en' => "Old currency {$oid}",
                'rate_to_usd' => '1', 'is_active' => false, 'legacy_id' => $oid, 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->notes[] = "Ledger rows use currency {$oid}, which does not exist; created as OLD-{$oid}.";
        }
    }

    private function importAccounts(): void
    {
        $grades = $this->dst->table('account_grades')->pluck('id', 'code')->all();
        $now = now();

        // Old accounts 1 and 0 are the system cash and walk-in accounts.
        $this->accounts[1] = $this->system[Account::CASH];
        $this->accounts[0] = $this->system[Account::WALK_IN];
        $this->dst->table('accounts')->where('id', $this->system[Account::CASH])->update(['legacy_customer_id' => 1]);
        $this->dst->table('accounts')->where('id', $this->system[Account::WALK_IN])->update(['legacy_customer_id' => 0]);

        $rows = [];
        foreach ($this->src->table('customers')->orderBy('id')->get() as $c) {
            if ((int) $c->id === 1 || (int) $c->id === 0) {
                $this->dst->table('accounts')->where('legacy_customer_id', $c->id)->update(['name' => $c->name]);

                continue;
            }
            $grade = strtoupper(trim((string) ($c->grade ?? '')));
            $gradeId = null;
            if ($grade !== '') {
                if (! isset($grades[$grade])) {
                    $grades[$grade] = $this->dst->table('account_grades')->insertGetId([
                        'code' => $grade, 'name_ps' => $grade, 'name_fa' => $grade, 'name_en' => $grade,
                        'sort' => count($grades) + 1, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
                $gradeId = $grades[$grade];
            }
            $type = ! empty($c->is_saraf) ? 'saraf' : (! empty($c->is_bank) ? 'bank' : 'customer');
            $rows[] = [
                'number' => $c->id,
                'type' => $type,
                'name' => $c->name,
                'phone' => self::cleanText($c->contact ?? null),
                'whatsapp' => self::cleanText($c->contact ?? null),
                'address' => self::cleanText($c->address ?? null),
                'grade_id' => $gradeId,
                'is_system' => false,
                'is_active' => true,
                'legacy_customer_id' => $c->id,
                'created_at' => $c->created_at ?? $now,
                'updated_at' => $c->updated_at ?? $now,
            ];
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            $this->dst->table('accounts')->insert($chunk);
        }

        // Ledger rows or hawalas pointing at accounts that no longer exist
        $orphans = $this->src->table('entries')->select('customer_id as id')
            ->when($this->hasTable('remittances'), fn ($q) => $q->union($this->src->table('remittances')->select('saraf_id as id'))
                ->union($this->src->table('remittances')->select('customer_id as id')))
            ->get()->pluck('id')->unique()
            ->reject(fn ($id) => in_array((int) $id, [0, 1], true))
            ->diff($this->src->table('customers')->pluck('id'));
        foreach ($orphans as $oid) {
            $this->dst->table('accounts')->insert([
                'number' => $oid, 'type' => 'customer', 'name' => "Old account {$oid}", 'is_system' => false, 'is_active' => true,
                'legacy_customer_id' => $oid, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $this->notes[] = "Old account {$oid} is used but does not exist; created as 'Old account {$oid}'.";
        }

        $this->accounts += $this->dst->table('accounts')->whereNotNull('legacy_customer_id')->pluck('id', 'legacy_customer_id')->all();
    }

    private function importExchanges(): void
    {
        if (! $this->hasTable('exchanges')) {
            return;
        }
        $rates = $this->dst->table('currencies')->pluck('rate_to_usd', 'id')->all();
        $usd = fn ($amount, $cur) => ($r = (string) ($rates[$cur] ?? '0')) && bccomp($r, '0', 8) !== 0 ? bcdiv((string) $amount, $r, 4) : null;

        // Per old exchange: the first non-cash account used, whether any cash row exists, whether any row is active.
        $info = $this->src->table('entries')->whereNotNull('exchange_id')
            ->selectRaw("exchange_id, MIN(CASE WHEN customer_id NOT IN (0,1) THEN customer_id END) acc,
                         SUM(customer_id = 1) cash_rows, SUM(customer_id NOT IN (0,1)) acc_rows, SUM(status = 'active') active_rows")
            ->groupBy('exchange_id')->get()->keyBy('exchange_id');

        $rows = [];
        foreach ($this->src->table('exchanges')->orderBy('id')->get() as $x) {
            $i = $info->get($x->id);
            $buyCur = $this->currencies[$x->purchase_currency] ?? null;
            $sellCur = $this->currencies[$x->sale_currency] ?? null;
            if (! $buyCur || ! $sellCur) {
                $this->notes[] = "Exchange {$x->id} uses a currency that does not exist; skipped.";

                continue;
            }
            $opening = (int) $x->purchase_amount === 0 || (int) $x->sale_amount === 0;
            if ($opening) {
                $this->openingExchanges[$x->id] = true;
            }
            $settlement = $opening ? 'opening' : (! $i ? 'cash' : ($i->acc_rows > 0 && $i->cash_rows > 0 ? 'mixed' : ($i->acc_rows > 0 ? 'account' : 'cash')));
            $buyUsd = $usd($x->purchase_amount, $buyCur);
            $sellUsd = $usd($x->sale_amount, $sellCur);
            $rows[] = [
                'id' => $x->id,
                'number' => $x->id,
                'posted_at' => $x->created_at ?? '1970-01-01 00:00:00',
                'account_id' => $i && $i->acc ? ($this->accounts[$i->acc] ?? null) : null,
                'buy_currency_id' => $buyCur,
                'buy_amount' => $x->purchase_amount,
                'sell_currency_id' => $sellCur,
                'sell_amount' => $x->sale_amount,
                'rate' => (float) $x->rate === 1.0 ? null : $x->rate,
                'buy_usd' => $buyUsd,
                'sell_usd' => $sellUsd,
                'profit_usd' => ! $opening && $buyUsd !== null && $sellUsd !== null ? bcsub($buyUsd, $sellUsd, 4) : null,
                'settlement' => $settlement,
                'status' => $i && (int) $i->active_rows === 0 ? Transaction::VOIDED : Transaction::POSTED,
                'description' => $opening ? 'Cash adjustment entered as an exchange in the old system' : null,
                'legacy_exchange_id' => $x->id,
                'created_at' => $x->created_at,
                'updated_at' => $x->updated_at,
            ];
            $this->exchanges[$x->id] = $x->id;
        }
        foreach (array_chunk($rows, 1000) as $chunk) {
            $this->dst->table('exchanges')->insert($chunk);
        }
        if ($this->openingExchanges) {
            $this->notes[] = count($this->openingExchanges).' exchanges with 0 on one side imported as cash adjustments (capital and opening balances), not exchange profit: '.implode(', ', array_keys($this->openingExchanges)).'.';
        }
        $this->notes[] = 'Exchange profit for imported history is calculated at today\'s rates (the old system stored no rate per exchange).';
    }

    private function importHawalas(): void
    {
        if (! $this->hasTable('remittances')) {
            return;
        }
        $rows = [];
        foreach ($this->src->table('remittances')->orderBy('id')->get() as $r) {
            $status = match (strtolower((string) $r->status)) {
                'pending', '0' => 'pending',
                'cancelled', 'canceled', 'cancel' => 'cancelled',
                default => 'paid',      // '1', 'approved'
            };
            $cur = $this->currencies[$r->first_currency] ?? null;
            $payCur = $this->currencies[$r->second_currency] ?? $cur;
            $partner = $this->accounts[$r->saraf_id] ?? null;
            if (! $cur || ! $partner) {
                $this->notes[] = "Hawala {$r->id} has an unknown currency or partner; skipped.";

                continue;
            }
            $rows[] = [
                'id' => $r->id,
                'number' => $r->hawala_number,
                'direction' => strtoupper((string) $r->hawala_type) === 'IN' ? Hawala::IN : Hawala::OUT,
                'status' => $status,
                'posted_at' => $r->created_at ?? '1970-01-01 00:00:00',
                'partner_account_id' => $partner,
                'customer_account_id' => (int) $r->customer_id === 0 ? null : ($this->accounts[$r->customer_id] ?? null),
                'sender_name' => $r->from,
                'receiver_name' => $r->to,
                'currency_id' => $cur,
                'amount' => $r->first_amount,
                'payout_currency_id' => $payCur,
                'payout_amount' => $r->second_amount,
                'rate' => (float) $r->exchange_rate ?: null,
                'commission' => $r->commission ?? 0,
                'partner_commission' => 0,
                'funding' => (int) $r->marje === 2 ? 'account' : 'cash',
                'paid_at' => $r->received_at ?? null,
                'legacy_remittance_id' => $r->id,
                'legacy_status' => $r->status,
                'created_at' => $r->created_at,
                'updated_at' => $r->updated_at,
            ];
            $this->hawalas[$r->id] = $r->id;
        }
        foreach (array_chunk($rows, 1000) as $chunk) {
            $this->dst->table('hawalas')->insert($chunk);
        }
    }

    /** @return array<string,int> */
    private function importEntries(): array
    {
        $cash = $this->system[Account::CASH];
        $clearing = $this->system[Account::LEGACY_CLEARING];
        $counts = ['transactions' => 0, 'voided' => 0, 'lines' => 0];
        $typeByAction = ['1' => 'deposit', '2' => 'withdrawal', '7' => 'exchange', '8' => 'transfer', '9' => 'transfer',
            '10' => 'exchange', '11' => 'hawala_out', '12' => 'hawala_in', '13' => 'expense'];

        $this->src->table('entries')->orderBy('id')->chunk(2000, function ($rows) use (&$counts, $cash, $clearing, $typeByAction) {
            $tx = [];
            $lines = [];
            $now = now();
            foreach ($rows as $e) {
                $posted = $e->status === 'active';
                $net = bcsub(LegacyAmount::parse($e->credit), LegacyAmount::parse($e->debit), 4); // + = old credit
                $postedAt = $e->created_at ?? '1970-01-01 00:00:00';
                $action = (string) $e->action;
                $safe = (string) $e->is_safe === '1' || (int) $e->is_safe === 1;
                $old = (int) $e->customer_id;
                $currency = $this->currencies[$e->currency_id];

                if ($old === 1) {
                    if ($safe) {
                        // The row IS cash. Old credit = cash in = debit on the cash account.
                        $accountId = $cash;
                        $accountSide = 'debit_if_positive';
                        $balancing = match (true) {
                            $e->exchange_id && isset($this->openingExchanges[$e->exchange_id]) => $this->system[Account::OPENING_EQUITY],
                            in_array($action, ['10', '7'], true) => $this->system[Account::FX_POSITION],
                            in_array($action, ['11', '12'], true) => $this->system[Account::COMMISSION_INCOME],
                            $action === '13' => $this->system[Account::GENERAL_EXPENSE],
                            default => $this->system[Account::OPENING_EQUITY],
                        };
                    } else {
                        // A cash-account row that did not move cash: keep it out of cash.
                        $accountId = $clearing;
                        $accountSide = 'credit_if_positive';
                        $balancing = $this->system[Account::OPENING_EQUITY];
                    }
                } else {
                    $accountId = $this->accounts[$old];
                    $accountSide = 'credit_if_positive';
                    $balancing = $safe ? $cash : $clearing;
                }

                $abs = ltrim($net, '-');
                $positive = $net[0] !== '-';
                // Account line: old credit stays a credit, old debit a debit (cash account flips: old credit = cash in).
                $accDebit = $accountSide === 'credit_if_positive' ? ($positive ? '0' : $abs) : ($positive ? $abs : '0');
                $accCredit = $accountSide === 'credit_if_positive' ? ($positive ? $abs : '0') : ($positive ? '0' : $abs);

                $reference = null;
                if ($e->exchange_id && isset($this->exchanges[$e->exchange_id])) {
                    $reference = [Exchange::class, $this->exchanges[$e->exchange_id]];
                } elseif ($e->remittance_id && isset($this->hawalas[$e->remittance_id])) {
                    $reference = [Hawala::class, $this->hawalas[$e->remittance_id]];
                }

                $tx[] = [
                    'id' => $e->id,
                    'number' => $e->id,
                    'type' => $typeByAction[$action] ?? 'legacy',
                    'posted_at' => $postedAt,
                    'description' => $e->description,
                    'status' => $posted ? Transaction::POSTED : Transaction::VOIDED,
                    'voided_at' => $posted ? null : ($e->updated_at ?? $postedAt),
                    'voided_by' => $posted ? null : ($this->users[$e->deleted_by] ?? null),
                    'reference_type' => $reference[0] ?? null,
                    'reference_id' => $reference[1] ?? null,
                    'created_by' => $this->users[$e->created_by] ?? null,
                    'legacy_entry_id' => $e->id,
                    'legacy_action' => $action,
                    'legacy_is_safe' => $safe,
                    'created_at' => $postedAt,
                    'updated_at' => $e->updated_at ?? $postedAt,
                ];
                $status = $posted ? Transaction::POSTED : Transaction::VOIDED;
                $lines[] = ['transaction_id' => $e->id, 'account_id' => $accountId, 'currency_id' => $currency,
                    'debit' => $accDebit, 'credit' => $accCredit, 'line_no' => 1, 'posted_at' => $postedAt, 'status' => $status,
                    'created_at' => $now, 'updated_at' => $now];
                $lines[] = ['transaction_id' => $e->id, 'account_id' => $balancing, 'currency_id' => $currency,
                    'debit' => $accCredit, 'credit' => $accDebit, 'line_no' => 2, 'posted_at' => $postedAt, 'status' => $status,
                    'created_at' => $now, 'updated_at' => $now];

                $counts['transactions']++;
                $posted || $counts['voided']++;
            }
            $this->dst->table('transactions')->insert($tx);
            foreach (array_chunk($lines, 2000) as $chunk) {
                $this->dst->table('transaction_lines')->insert($chunk);
            }
            $counts['lines'] += count($lines);
            $this->step("Ledger rows: {$counts['transactions']}");
        });

        return $counts;
    }

    private function importCashClosings(): void
    {
        if (! $this->hasTable('balances')) {
            return;
        }
        $rows = [];
        foreach ($this->src->table('balances')->orderBy('id')->get() as $b) {
            $data = json_decode((string) $b->data, true) ?: [];
            $mapped = [];
            foreach ($data as $oldCur => $value) {
                if (isset($this->currencies[$oldCur])) {
                    $mapped[$this->currencies[$oldCur]] = $value;
                }
            }
            $rows[] = ['closed_at' => $b->created_at ?? now(), 'balances' => json_encode($mapped), 'is_locked' => false,
                'legacy_id' => $b->id, 'created_at' => $b->created_at, 'updated_at' => $b->updated_at];
        }
        foreach (array_chunk($rows, 1000) as $chunk) {
            $this->dst->table('cash_closings')->insert($chunk);
        }
    }

    private function importActivityLog(): int
    {
        if (! $this->hasTable('notifications')) {
            return 0;
        }
        $n = 0;
        $this->src->table('notifications')->orderBy('created_at')->orderBy('id')->chunk(5000, function ($rows) use (&$n) {
            $out = [];
            foreach ($rows as $r) {
                $data = json_decode((string) $r->data, true)['message'] ?? [];
                $txId = isset($data['transaction_id']) && is_numeric($data['transaction_id']) ? (int) $data['transaction_id'] : null;
                $out[] = [
                    'log_name' => 'legacy',
                    'description' => (string) ($data['action'] ?? 'legacy'),
                    'subject_type' => $txId ? Transaction::class : null,
                    'subject_id' => $txId,
                    'event' => $data['action'] ?? null,
                    'causer_type' => isset($this->users[$r->notifiable_id]) ? User::class : null,
                    'causer_id' => $this->users[$r->notifiable_id] ?? null,
                    'properties' => json_encode($data, JSON_UNESCAPED_UNICODE),
                    'created_at' => $r->created_at,
                    'updated_at' => $r->updated_at,
                ];
            }
            $this->dst->table('activity_log')->insert($out);
            $n += count($out);
        });

        return $n;
    }

    private static function cleanText(?string $v): ?string
    {
        $v = trim((string) $v);

        return $v === '' || preg_match('/^[0.\-\\\\\s]+$/u', $v) ? null : $v;
    }
}
