<?php

namespace App\Services\Ledger;

use App\Models\Account;
use App\Models\Currency;
use App\Models\Exchange;
use App\Models\Hawala;
use App\Models\Transaction;
use App\Notifications\LedgerActivity;
use App\Support\Lookups;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Business operations of a sarafi. Each one builds a balanced transaction and posts it through the Ledger.
 *
 * Sign convention (same as the old system): a credit on a person's account is جمع (we owe them),
 * a debit is بنام (they owe us). On the cash account a debit is money coming into the till.
 */
class Posting
{
    public function __construct(private Ledger $ledger) {}

    /**
     * A single جمع/بنام entry. With $cash the money goes through the till, otherwise it is booked
     * against the non-cash clearing account (the old system's "do not add to cash").
     */
    public function entry(Account $account, Currency $currency, string $amount, string $side, bool $cash, ?string $description = null, mixed $postedAt = null): Transaction
    {
        $this->positive($amount);
        if (! in_array($side, ['credit', 'debit'], true)) {
            throw new InvalidArgumentException('Side must be credit or debit.');
        }
        $other = $cash ? Account::system(Account::CASH) : Account::system(Account::LEGACY_CLEARING);
        $opposite = $side === 'credit' ? 'debit' : 'credit';

        $tx = $this->ledger->post([
            'type' => $side === 'credit' ? 'deposit' : 'withdrawal',
            'posted_at' => $postedAt,
            'description' => $description,
        ], [
            ['account_id' => $account->id, 'currency_id' => $currency->id, $side => $amount, 'rate_to_usd' => $currency->rate_to_usd],
            ['account_id' => $other->id, 'currency_id' => $currency->id, $opposite => $amount, 'rate_to_usd' => $currency->rate_to_usd],
        ]);

        return $this->announce($tx, 'created');
    }

    /** Move a balance from one account to another: the sender is debited, the receiver credited. */
    public function transfer(Account $from, Account $to, Currency $currency, string $amount, ?string $description = null, mixed $postedAt = null): Transaction
    {
        $this->positive($amount);
        if ($from->is($to)) {
            throw new InvalidArgumentException(__('Choose two different accounts.'));
        }

        $tx = $this->ledger->post([
            'type' => 'transfer',
            'posted_at' => $postedAt,
            'description' => $description,
        ], [
            ['account_id' => $from->id, 'currency_id' => $currency->id, 'debit' => $amount, 'rate_to_usd' => $currency->rate_to_usd],
            ['account_id' => $to->id, 'currency_id' => $currency->id, 'credit' => $amount, 'rate_to_usd' => $currency->rate_to_usd],
        ]);

        return $this->announce($tx, 'created');
    }

    /**
     * The customer gives us $buyAmount of $buy and receives $sellAmount of $sell.
     * Settlement "cash" moves the till; "account" moves the customer's balances.
     */
    public function exchange(?Account $account, Currency $buy, string $buyAmount, Currency $sell, string $sellAmount, string $settlement, ?string $rate = null, ?string $description = null, mixed $postedAt = null): Exchange
    {
        $this->positive($buyAmount);
        $this->positive($sellAmount);
        if ($buy->is($sell)) {
            throw new InvalidArgumentException(__('Choose two different currencies.'));
        }
        if ($settlement === 'account' && (! $account || $account->system_key === Account::WALK_IN)) {
            throw new InvalidArgumentException(__('Choose an account to settle through the account.'));
        }

        return DB::transaction(function () use ($account, $buy, $buyAmount, $sell, $sellAmount, $settlement, $rate, $description, $postedAt) {
            $fx = Account::system(Account::FX_POSITION);
            $party = $settlement === 'account' ? $account : Account::system(Account::CASH);
            $buyUsd = $buy->toUsd($buyAmount);
            $sellUsd = $sell->toUsd($sellAmount);

            $exchange = Exchange::query()->create([
                'number' => (int) Exchange::query()->max('number') + 1,
                'posted_at' => $postedAt ?? now(),
                'account_id' => $account?->id,
                'buy_currency_id' => $buy->id,
                'buy_amount' => $buyAmount,
                'sell_currency_id' => $sell->id,
                'sell_amount' => $sellAmount,
                'rate' => $rate,
                'buy_usd' => $buyUsd,
                'sell_usd' => $sellUsd,
                'profit_usd' => bcsub($buyUsd, $sellUsd, 4),
                'settlement' => $settlement,
                'description' => $description,
                'created_by' => auth()->id(),
            ]);

            $tx = $this->ledger->post([
                'type' => 'exchange',
                'posted_at' => $exchange->posted_at,
                'description' => $description,
                'reference_type' => Exchange::class,
                'reference_id' => $exchange->id,
            ], [
                ['account_id' => $party->id, 'currency_id' => $buy->id, 'debit' => $buyAmount, 'rate_to_usd' => $buy->rate_to_usd],
                ['account_id' => $fx->id, 'currency_id' => $buy->id, 'credit' => $buyAmount, 'rate_to_usd' => $buy->rate_to_usd],
                ['account_id' => $fx->id, 'currency_id' => $sell->id, 'debit' => $sellAmount, 'rate_to_usd' => $sell->rate_to_usd],
                ['account_id' => $party->id, 'currency_id' => $sell->id, 'credit' => $sellAmount, 'rate_to_usd' => $sell->rate_to_usd],
            ]);
            $this->announce($tx, 'created');

            return $exchange;
        });
    }

    /**
     * Outgoing hawala: the customer pays amount + commission (cash or from an account),
     * the partner saraf is credited with the amount and pays it out at the destination.
     *
     * @param  array<string,mixed>  $details  sender/receiver names and phones, number, origin, destination, notes
     */
    public function hawalaOut(Account $partner, Currency $currency, string $amount, string $commission, string $funding, ?Account $customer, array $details = [], mixed $postedAt = null): Hawala
    {
        $this->positive($amount);
        $commission = $commission === '' ? '0' : $commission;
        if ($funding === 'account' && ! $customer) {
            throw new InvalidArgumentException(__('Choose the customer account that pays for the hawala.'));
        }

        return DB::transaction(function () use ($partner, $currency, $amount, $commission, $funding, $customer, $details, $postedAt) {
            $hawala = Hawala::query()->create($this->hawalaFields($details) + [
                'direction' => Hawala::OUT,
                'status' => 'paid',                 // sent hawalas need no second approval
                'paid_at' => $postedAt ?? now(),
                'paid_by' => auth()->id(),
                'posted_at' => $postedAt ?? now(),
                'partner_account_id' => $partner->id,
                'customer_account_id' => $customer?->id,
                'currency_id' => $currency->id,
                'amount' => $amount,
                'payout_currency_id' => $currency->id,
                'payout_amount' => $amount,
                'commission' => $commission,
                'funding' => $funding,
                'created_by' => auth()->id(),
            ]);

            $payer = $funding === 'account' ? $customer : Account::system(Account::CASH);
            $lines = [
                ['account_id' => $payer->id, 'currency_id' => $currency->id, 'debit' => bcadd($amount, $commission, 4), 'rate_to_usd' => $currency->rate_to_usd],
                ['account_id' => $partner->id, 'currency_id' => $currency->id, 'credit' => $amount, 'rate_to_usd' => $currency->rate_to_usd],
            ];
            if (bccomp($commission, '0', 4) > 0) {
                $lines[] = ['account_id' => Account::system(Account::COMMISSION_INCOME)->id, 'currency_id' => $currency->id, 'credit' => $commission, 'rate_to_usd' => $currency->rate_to_usd];
            }

            $tx = $this->ledger->post([
                'type' => 'hawala_out',
                'posted_at' => $hawala->posted_at,
                'description' => $this->hawalaDescription($hawala),
                'reference_type' => Hawala::class,
                'reference_id' => $hawala->id,
            ], $lines);
            $this->announce($tx, 'created');

            return $hawala;
        });
    }

    /** Incoming hawala: recorded as pending; money moves only when it is paid out. */
    public function hawalaIn(Account $partner, Currency $currency, string $amount, string $commission, array $details = [], mixed $postedAt = null): Hawala
    {
        $this->positive($amount);

        $hawala = Hawala::query()->create($this->hawalaFields($details) + [
            'direction' => Hawala::IN,
            'status' => 'pending',
            'posted_at' => $postedAt ?? now(),
            'partner_account_id' => $partner->id,
            'currency_id' => $currency->id,
            'amount' => $amount,
            'payout_currency_id' => $currency->id,
            'payout_amount' => $amount,
            'commission' => $commission === '' ? '0' : $commission,
            'funding' => 'cash',
            'created_by' => auth()->id(),
        ]);

        LedgerActivity::dispatchFor('hawala_pending', [
            'number' => $hawala->number ?: $hawala->id,
            'amount' => $amount,
            'currency' => $currency->code,
            'name' => $hawala->receiver_name,
            'url' => route('hawalas.index', ['tab' => 'pending']),
        ], 'hawalas.pay');

        return $hawala;
    }

    /**
     * Pay out an incoming hawala (cash, or credited to a customer account) or confirm an outgoing one.
     */
    public function payHawala(Hawala $hawala, string $funding = 'cash', ?Account $customer = null): Hawala
    {
        if ($hawala->status !== 'pending') {
            throw new InvalidArgumentException(__('This hawala is not pending.'));
        }

        return DB::transaction(function () use ($hawala, $funding, $customer) {
            if ($hawala->direction === Hawala::IN) {
                $currency = $hawala->currency;
                $receiver = $funding === 'account' ? $customer : Account::system(Account::CASH);
                if (! $receiver) {
                    throw new InvalidArgumentException(__('Choose the customer account to credit.'));
                }
                $commission = (string) $hawala->commission;
                $lines = [
                    ['account_id' => $hawala->partner_account_id, 'currency_id' => $currency->id, 'debit' => bcadd((string) $hawala->amount, $commission, 4), 'rate_to_usd' => $currency->rate_to_usd],
                    ['account_id' => $receiver->id, 'currency_id' => $currency->id, 'credit' => (string) $hawala->amount, 'rate_to_usd' => $currency->rate_to_usd],
                ];
                if (bccomp($commission, '0', 4) > 0) {
                    $lines[] = ['account_id' => Account::system(Account::COMMISSION_INCOME)->id, 'currency_id' => $currency->id, 'credit' => $commission, 'rate_to_usd' => $currency->rate_to_usd];
                }
                $tx = $this->ledger->post([
                    'type' => 'hawala_in',
                    'description' => $this->hawalaDescription($hawala),
                    'reference_type' => Hawala::class,
                    'reference_id' => $hawala->id,
                ], $lines);
                $this->announce($tx, 'created');
                $hawala->customer_account_id = $customer?->id;
                $hawala->funding = $funding;
            }

            $hawala->forceFill(['status' => 'paid', 'paid_at' => now(), 'paid_by' => auth()->id()])->save();

            return $hawala;
        });
    }

    public function cancelHawala(Hawala $hawala, ?string $reason = null): void
    {
        // an incoming hawala can be cancelled until it is paid; an outgoing one (approved at once) any time
        if ($hawala->status === 'cancelled' || ($hawala->status === 'paid' && $hawala->direction !== Hawala::OUT)) {
            throw new InvalidArgumentException(__('This hawala is not pending.'));
        }
        DB::transaction(function () use ($hawala, $reason) {
            foreach ($hawala->transactions()->where('status', Transaction::POSTED)->get() as $tx) {
                $this->void($tx, $reason);
            }
            $hawala->forceFill(['status' => 'cancelled'])->save();
        });
    }

    public function expense(Account $expenseAccount, Currency $currency, string $amount, ?string $description = null, mixed $postedAt = null): Transaction
    {
        $this->positive($amount);
        if ($expenseAccount->type !== 'expense') {
            throw new InvalidArgumentException(__('Choose an expense account.'));
        }

        $tx = $this->ledger->post([
            'type' => 'expense',
            'posted_at' => $postedAt,
            'description' => $description,
        ], [
            ['account_id' => $expenseAccount->id, 'currency_id' => $currency->id, 'debit' => $amount, 'rate_to_usd' => $currency->rate_to_usd],
            ['account_id' => Account::system(Account::CASH)->id, 'currency_id' => $currency->id, 'credit' => $amount, 'rate_to_usd' => $currency->rate_to_usd],
        ]);

        return $this->announce($tx, 'created');
    }

    /**
     * Delete a transaction: every line of it leaves the balances at once (both sides of an entry, all four of an
     * exchange), and what it belongs to follows: its exchange is voided, a sent hawala is cancelled, a paid
     * incoming hawala goes back to waiting.
     */
    public function void(Transaction $tx, ?string $reason = null): void
    {
        DB::transaction(function () use ($tx, $reason) {
            $this->ledger->void($tx, auth()->id(), $reason);
            if ($tx->reference_type === Exchange::class) {
                Exchange::query()->whereKey($tx->reference_id)->update(['status' => 'voided']);
            }
            if ($tx->reference_type === Hawala::class && ($h = Hawala::query()->find($tx->reference_id))) {
                $h->forceFill($tx->type === 'hawala_out' ? ['status' => 'cancelled'] : ['status' => 'pending', 'paid_at' => null, 'paid_by' => null])->save();
                Lookups::forgetCounters();
            }
        });
        $this->announce($tx->fresh(), 'voided');
    }

    public function restore(Transaction $tx): void
    {
        DB::transaction(function () use ($tx) {
            $this->ledger->restore($tx);
            if ($tx->reference_type === Exchange::class) {
                Exchange::query()->whereKey($tx->reference_id)->update(['status' => 'posted']);
            }
            if ($tx->reference_type === Hawala::class && ($h = Hawala::query()->find($tx->reference_id))) {
                $h->forceFill(['status' => 'paid', 'paid_at' => $h->paid_at ?? now(), 'paid_by' => $h->paid_by ?? auth()->id()])->save();
                Lookups::forgetCounters();
            }
        });
        $this->announce($tx->fresh(), 'restored');
    }

    /**
     * Change a saved transaction: the old one is voided and the corrected one posted in the same step, so every
     * line and balance moves together; the old one keeps a pointer to its replacement (the Updated entries report).
     *
     * @param  callable():Transaction  $post  posts the corrected transaction
     */
    private function replace(Transaction $old, callable $post): Transaction
    {
        return DB::transaction(function () use ($old, $post) {
            $this->ledger->void($old, auth()->id(), 'edited');
            $new = $post();
            $new->forceFill(['updated_by' => auth()->id()])->save();
            $old->forceFill(['void_reason' => 'edited → #'.$new->number])->save();

            return $this->announce($new, 'edited', $old);
        });
    }

    public function editTransfer(Transaction $old, Account $from, Account $to, Currency $currency, string $amount, ?string $description, mixed $postedAt): Transaction
    {
        $this->positive($amount);
        if ($from->is($to)) {
            throw new InvalidArgumentException(__('Choose two different accounts.'));
        }

        return $this->replace($old, fn () => $this->ledger->post(['type' => 'transfer', 'posted_at' => $postedAt, 'description' => $description], [
            ['account_id' => $from->id, 'currency_id' => $currency->id, 'debit' => $amount, 'rate_to_usd' => $currency->rate_to_usd],
            ['account_id' => $to->id, 'currency_id' => $currency->id, 'credit' => $amount, 'rate_to_usd' => $currency->rate_to_usd],
        ]));
    }

    public function editExpense(Transaction $old, Account $expenseAccount, Currency $currency, string $amount, ?string $description, mixed $postedAt): Transaction
    {
        $this->positive($amount);
        if ($expenseAccount->type !== 'expense') {
            throw new InvalidArgumentException(__('Choose an expense account.'));
        }

        return $this->replace($old, fn () => $this->ledger->post(['type' => 'expense', 'posted_at' => $postedAt, 'description' => $description], [
            ['account_id' => $expenseAccount->id, 'currency_id' => $currency->id, 'debit' => $amount, 'rate_to_usd' => $currency->rate_to_usd],
            ['account_id' => Account::system(Account::CASH)->id, 'currency_id' => $currency->id, 'credit' => $amount, 'rate_to_usd' => $currency->rate_to_usd],
        ]));
    }

    public function editEntry(Transaction $old, Account $account, Currency $currency, string $amount, string $side, bool $cash, ?string $description, mixed $postedAt): Transaction
    {
        $this->positive($amount);

        return $this->replace($old, fn () => $this->ledger->post([
            'type' => $side === 'credit' ? 'deposit' : 'withdrawal',
            'posted_at' => $postedAt,
            'description' => $description,
        ], [
            ['account_id' => $account->id, 'currency_id' => $currency->id, $side => $amount, 'rate_to_usd' => $currency->rate_to_usd],
            ['account_id' => ($cash ? Account::system(Account::CASH) : Account::system(Account::LEGACY_CLEARING))->id, 'currency_id' => $currency->id, ($side === 'credit' ? 'debit' : 'credit') => $amount, 'rate_to_usd' => $currency->rate_to_usd],
        ]));
    }

    private function announce(Transaction $tx, string $event, ?Transaction $replaces = null): Transaction
    {
        $line = $tx->lines()->with('account:id,name,number,is_system', 'currency:id,code')->get()
            ->first(fn ($l) => ! $l->account->is_system) ?? $tx->lines()->with('account', 'currency')->first();

        $amount = $line ? (bccomp((string) $line->credit, '0', 4) > 0 ? (string) $line->credit : (string) $line->debit) : null;
        activity('ledger')->performedOn($tx)->withProperties(array_filter([
            'number' => $tx->number, 'type' => $tx->type, 'account' => $line?->account?->name, 'amount' => $amount, 'currency' => $line?->currency?->code,
            'side' => $line && bccomp((string) $line->credit, '0', 4) > 0 ? 'credit' : 'debit', 'replaces' => $replaces?->number, 'reason' => $event === 'voided' ? $tx->void_reason : null,
        ], fn ($v) => $v !== null && $v !== ''))->log($event);

        LedgerActivity::dispatchFor($event, [
            'number' => $tx->number,
            'old_number' => $replaces?->number,
            'type' => $tx->type,
            'account' => $line?->account?->name,
            'amount' => $line ? (bccomp((string) $line->credit, '0', 4) > 0 ? (string) $line->credit : (string) $line->debit) : null,
            'side' => $line && bccomp((string) $line->credit, '0', 4) > 0 ? 'credit' : 'debit',
            'currency' => $line?->currency?->code,
            'url' => $line && ! $line->account->is_system ? route('accounts.show', $line->account_id) : route('journal'),
        ]);

        return $tx;
    }

    private function positive(string $amount): void
    {
        if (! is_numeric($amount) || bccomp($amount, '0', 4) <= 0) {
            throw new InvalidArgumentException(__('Amount must be greater than zero.'));
        }
    }

    /** @param array<string,mixed> $details */
    private function hawalaFields(array $details): array
    {
        return array_intersect_key($details, array_flip(['number', 'sender_name', 'sender_phone', 'receiver_name', 'receiver_phone', 'origin', 'destination', 'notes']));
    }

    private function hawalaDescription(Hawala $h): string
    {
        return trim(__('Hawala').' '.($h->number ? '#'.$h->number.' ' : '').($h->direction === Hawala::OUT ? ($h->receiver_name ? '→ '.$h->receiver_name : '') : ($h->sender_name ? '← '.$h->sender_name : '')));
    }
}
