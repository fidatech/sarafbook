<?php

namespace App\Services\Ledger;

use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

/**
 * Account statement with running balance: one currency, or all of them with a balance per currency.
 *
 * Order: posted_at, then transaction id, then line id — the same order the old system used
 * (entries.created_at, entries.id), because imported transactions keep the old order of ids.
 * Balance is credit − debit for customer-side accounts and debit − credit for cash and expenses.
 */
class Statement
{
    /**
     * One currency ($currencyId) or, with null, every currency of the account in one list: each line then carries
     * the running balance of its own currency (100 AFN, 50 USD, 400 AFN, 30 USD …).
     *
     * opening and closing are those of the single currency (of nothing, when all are listed); the per-currency
     * figures are in currencies: id => [opening, credit, debit, closing, count].
     *
     * @return array{opening:string, closing:string, lines:list<object>, currencies:array<int,array{opening:string,credit:string,debit:string,closing:string,count:int}>}
     */
    public function for(Account $account, ?int $currencyId, ?string $from = null, ?string $to = null): array
    {
        $sign = $account->isDebitNormal() ? -1 : 1;

        $base = DB::table('transaction_lines as l')
            ->join('transactions as t', 't.id', '=', 'l.transaction_id')
            ->where('l.account_id', $account->id)
            ->when($currencyId, fn ($q) => $q->where('l.currency_id', $currencyId))
            ->where('l.status', Transaction::POSTED);

        $per = [];
        $blank = fn (string $opening = '0.0000') => ['opening' => $opening, 'credit' => '0', 'debit' => '0', 'closing' => $opening, 'count' => 0];
        if ($from) {
            foreach ((clone $base)->where('l.posted_at', '<', $from)->groupBy('l.currency_id')
                ->selectRaw('l.currency_id, COALESCE(SUM(l.credit),0) c, COALESCE(SUM(l.debit),0) d')->get() as $o) {
                $per[$o->currency_id] = $blank(self::signed(bcsub((string) $o->c, (string) $o->d, 4), $sign));
            }
        }

        $rows = (clone $base)
            ->when($from, fn ($q) => $q->where('l.posted_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('l.posted_at', '<=', $to))
            ->orderBy('l.posted_at')->orderBy('l.transaction_id')->orderBy('l.id')
            ->select('l.id', 'l.transaction_id', 'l.currency_id', 't.number', 't.type', 'l.posted_at', 'l.debit', 'l.credit',
                DB::raw('COALESCE(l.description, t.description) as description'), 't.legacy_entry_id')
            ->get();

        foreach ($rows as $row) {
            $c = &$per[$row->currency_id];
            $c ??= $blank();
            $c['credit'] = bcadd($c['credit'], (string) $row->credit, 4);
            $c['debit'] = bcadd($c['debit'], (string) $row->debit, 4);
            $c['closing'] = bcadd($c['closing'], self::signed(bcsub((string) $row->credit, (string) $row->debit, 4), $sign), 4);
            $c['count']++;
            $row->balance = $c['closing'];     // the balance of this line's own currency after it
            unset($c);
        }
        if ($currencyId) {
            $per[$currencyId] ??= $blank();
        }

        return ['opening' => $currencyId ? $per[$currencyId]['opening'] : '0.0000', 'closing' => $currencyId ? $per[$currencyId]['closing'] : '0.0000',
            'lines' => $rows->all(), 'currencies' => $per];
    }

    private static function signed(string $value, int $sign): string
    {
        return $sign > 0 ? $value : bcmul($value, '-1', 4);
    }
}
