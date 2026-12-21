<?php

namespace App\Console\Commands;

use App\Livewire\Tenant\Journal;
use App\Livewire\Tenant\Reports\Balances;
use App\Models\Account;
use App\Models\Currency;
use App\Models\Tenant;
use App\Services\Ledger\Posting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Times the usual work on this server (database round trip, lists, saving an entry). Changes nothing: the entry is rolled back. */
class Bench extends Command
{
    protected $signature = 'atlas:bench {tenant=demo}';

    protected $description = 'Measure how fast this server does the usual work of a client';

    public function handle(): int
    {
        $time = function (string $label, callable $work, int $times = 1) {
            $t = microtime(true);
            for ($i = 0; $i < $times; $i++) {
                $work();
            }
            $this->line(sprintf('Bench %-34s %7.1f ms%s', $label, (microtime(true) - $t) * 1000 / $times, $times > 1 ? " (average of $times)" : ''));
        };
        $time('central database round trip', fn () => DB::select('select 1'), 50);
        $tenant = Tenant::query()->find($this->argument('tenant'));
        if (! $tenant) {
            $this->line('Bench: no such client');

            return self::SUCCESS;
        }
        $time('open the client database', fn () => tenancy()->initialize($tenant));
        $time('client database round trip', fn () => DB::select('select 1'), 50);
        $time('currencies', fn () => Currency::query()->get(), 10);
        $time('journal, 25 rows', fn () => Journal::filtered([])->limit(25)->get()->each->summary());
        $time('totals of debtors and creditors', fn () => [Balances::totals('debit'), Balances::totals('credit')]);
        $time('debtors, every currency', fn () => Balances::matrix('debit'));
        $account = Account::query()->where('is_system', false)->where('type', 'customer')->first();
        $currency = Currency::query()->where('is_active', true)->first();
        if ($account && $currency) {
            $time('save one entry (rolled back)', function () use ($account, $currency) {
                DB::beginTransaction();
                try {
                    app(Posting::class)->entry($account, $currency, '1', 'credit', true, 'bench');
                } finally {
                    DB::rollBack();
                }
            });
        }
        $this->line('Bench rows: '.DB::table('transactions')->count().' transactions, '.DB::table('accounts')->count().' accounts');

        return self::SUCCESS;
    }
}
