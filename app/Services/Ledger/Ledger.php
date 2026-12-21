<?php

namespace App\Services\Ledger;

use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only way money moves: every screen posts one balanced transaction through here.
 *
 * A line is ['account_id', 'currency_id', 'debit' => '0', 'credit' => '0', 'description' => ?].
 * In each currency the debits must equal the credits.
 */
class Ledger
{
    public const SCALE = 4;

    /**
     * @param  array{type:string, posted_at?:mixed, description?:?string, reference_type?:?string, reference_id?:?int, created_by?:?int}  $header
     * @param  list<array{account_id:int, currency_id:int, debit?:string|int|float, credit?:string|int|float, description?:?string, rate_to_usd?:?string}>  $lines
     */
    public function post(array $header, array $lines): Transaction
    {
        $lines = $this->normaliseLines($lines);
        $this->assertBalanced($lines);

        return DB::transaction(function () use ($header, $lines) {
            $postedAt = $header['posted_at'] ?? now();

            $transaction = Transaction::query()->create([
                'number' => $this->nextNumber(),
                'type' => $header['type'],
                'posted_at' => $postedAt,
                'description' => $header['description'] ?? null,
                'status' => Transaction::POSTED,
                'reference_type' => $header['reference_type'] ?? null,
                'reference_id' => $header['reference_id'] ?? null,
                'created_by' => $header['created_by'] ?? auth()->id(),
            ]);

            $now = now();
            $rows = [];
            foreach ($lines as $i => $line) {
                $rows[] = [
                    'transaction_id' => $transaction->id,
                    'account_id' => $line['account_id'],
                    'currency_id' => $line['currency_id'],
                    'debit' => $line['debit'],
                    'credit' => $line['credit'],
                    'rate_to_usd' => $line['rate_to_usd'] ?? null,
                    'description' => $line['description'] ?? null,
                    'line_no' => $i + 1,
                    'posted_at' => $transaction->posted_at,
                    'status' => Transaction::POSTED,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            DB::table('transaction_lines')->insert($rows);

            $this->applyToBalances($lines, 1);

            return $transaction;
        });
    }

    /** Voiding keeps the transaction but removes it from every balance. */
    public function void(Transaction $transaction, ?int $userId = null, ?string $reason = null): void
    {
        if ($transaction->status === Transaction::VOIDED) {
            return;
        }

        DB::transaction(function () use ($transaction, $userId, $reason) {
            $transaction->forceFill([
                'status' => Transaction::VOIDED,
                'voided_at' => now(),
                'voided_by' => $userId ?? auth()->id(),
                'void_reason' => $reason,
            ])->save();
            $transaction->lines()->update(['status' => Transaction::VOIDED]);
            $this->applyToBalances($transaction->lines()->get()->toArray(), -1);
        });
    }

    public function restore(Transaction $transaction): void
    {
        if ($transaction->status === Transaction::POSTED) {
            return;
        }

        DB::transaction(function () use ($transaction) {
            $transaction->forceFill([
                'status' => Transaction::POSTED,
                'voided_at' => null,
                'voided_by' => null,
                'void_reason' => null,
            ])->save();
            $transaction->lines()->update(['status' => Transaction::POSTED]);
            $this->applyToBalances($transaction->lines()->get()->toArray(), 1);
        });
    }

    /**
     * Rebuild account_balances from the posted lines.
     *
     * @return list<array{account_id:int, currency_id:int, cached:string, actual:string}> differences found before the rebuild
     */
    public function rebuildBalances(): array
    {
        $actual = DB::table('transaction_lines')
            ->where('status', Transaction::POSTED)
            ->groupBy('account_id', 'currency_id')
            ->selectRaw('account_id, currency_id, SUM(debit) AS d, SUM(credit) AS c')
            ->get()
            ->keyBy(fn ($r) => $r->account_id.':'.$r->currency_id);

        $diffs = [];
        foreach (DB::table('account_balances')->get() as $cached) {
            $key = $cached->account_id.':'.$cached->currency_id;
            $a = $actual->get($key);
            $cachedBal = bcsub((string) $cached->credit_total, (string) $cached->debit_total, self::SCALE);
            $actualBal = $a ? bcsub((string) $a->c, (string) $a->d, self::SCALE) : '0.0000';
            if (bccomp($cachedBal, $actualBal, self::SCALE) !== 0) {
                $diffs[] = ['account_id' => $cached->account_id, 'currency_id' => $cached->currency_id, 'cached' => $cachedBal, 'actual' => $actualBal];
            }
        }

        DB::transaction(function () {
            DB::table('account_balances')->delete();
            DB::statement(
                'INSERT INTO account_balances (account_id, currency_id, debit_total, credit_total, line_count, updated_at)
                 SELECT account_id, currency_id, SUM(debit), SUM(credit), COUNT(*), NOW()
                 FROM transaction_lines WHERE status = ? GROUP BY account_id, currency_id',
                [Transaction::POSTED]
            );
        });

        return $diffs;
    }

    /** @param list<array<string,mixed>> $lines */
    protected function applyToBalances(array $lines, int $sign): void
    {
        $totals = [];
        foreach ($lines as $line) {
            $key = $line['account_id'].':'.$line['currency_id'];
            $totals[$key] ??= ['account_id' => $line['account_id'], 'currency_id' => $line['currency_id'], 'd' => '0', 'c' => '0', 'n' => 0];
            $totals[$key]['d'] = bcadd($totals[$key]['d'], (string) $line['debit'], self::SCALE);
            $totals[$key]['c'] = bcadd($totals[$key]['c'], (string) $line['credit'], self::SCALE);
            $totals[$key]['n']++;
        }

        foreach ($totals as $t) {
            $d = $sign > 0 ? $t['d'] : bcmul($t['d'], '-1', self::SCALE);
            $c = $sign > 0 ? $t['c'] : bcmul($t['c'], '-1', self::SCALE);
            DB::statement(
                'INSERT INTO account_balances (account_id, currency_id, debit_total, credit_total, line_count, updated_at)
                 VALUES (?, ?, ?, ?, ?, NOW())
                 ON DUPLICATE KEY UPDATE debit_total = debit_total + VALUES(debit_total),
                     credit_total = credit_total + VALUES(credit_total),
                     line_count = line_count + VALUES(line_count), updated_at = NOW()',
                [$t['account_id'], $t['currency_id'], $d, $c, $sign * $t['n']]
            );
        }
    }

    /** @return list<array<string,mixed>> */
    protected function normaliseLines(array $lines): array
    {
        if (count($lines) < 2) {
            throw new InvalidArgumentException('A transaction needs at least two lines.');
        }

        return array_map(function (array $line) {
            $debit = self::amount($line['debit'] ?? 0);
            $credit = self::amount($line['credit'] ?? 0);
            if (bccomp($debit, '0', self::SCALE) < 0 || bccomp($credit, '0', self::SCALE) < 0) {
                throw new InvalidArgumentException('Line amounts cannot be negative.');
            }
            if (bccomp($debit, '0', self::SCALE) > 0 && bccomp($credit, '0', self::SCALE) > 0) {
                throw new InvalidArgumentException('A line is either a debit or a credit, not both.');
            }

            return array_merge($line, ['debit' => $debit, 'credit' => $credit]);
        }, array_values($lines));
    }

    /** @param list<array<string,mixed>> $lines */
    protected function assertBalanced(array $lines): void
    {
        $per = [];
        foreach ($lines as $line) {
            $per[$line['currency_id']] = bcadd($per[$line['currency_id']] ?? '0', bcsub($line['debit'], $line['credit'], self::SCALE), self::SCALE);
        }
        foreach ($per as $currencyId => $diff) {
            if (bccomp($diff, '0', self::SCALE) !== 0) {
                throw new UnbalancedTransaction("Debits and credits differ by {$diff} in currency {$currencyId}.");
            }
        }
    }

    protected function nextNumber(): int
    {
        $max = DB::table('transactions')->lockForUpdate()->max('number');

        return ((int) $max) + 1;
    }

    public static function amount(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '0.0000';
        }

        return bcadd((string) $value, '0', self::SCALE);
    }
}
