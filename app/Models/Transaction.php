<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Transaction extends Model
{
    public const POSTED = 'posted';

    public const VOIDED = 'voided';

    protected $guarded = [];

    protected $casts = ['posted_at' => 'datetime', 'voided_at' => 'datetime', 'legacy_is_safe' => 'boolean'];

    public function scopeWithSummary(Builder $q): Builder
    {
        return $q->with(['lines.account:id,name,number,type,is_system,system_key,phone,whatsapp', 'lines.currency:id,code,symbol', 'creator:id,name']);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(TransactionLine::class)->orderBy('line_no');
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Where this transaction is changed: a credit, debit or transfer in the entry dialog, an expense in the expense
     * dialog. Exchanges and hawalas are deleted and entered again (null).
     */
    public function editUrl(): ?string
    {
        if ($this->status !== self::POSTED) {
            return null;
        }
        $lines = $this->relationLoaded('lines') ? $this->lines->count() : $this->lines()->count();
        if (in_array($this->type, ['deposit', 'withdrawal', 'transfer'], true) && $lines === 2) {
            return route('entries.create', ['edit' => $this->id]);
        }

        return $this->type === 'expense' && $lines === 2 ? route('expenses.index', ['edit' => $this->id]) : null;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * What a list shows for this transaction: the customer-side line (not cash or an internal account),
     * its amount and side, and the other party for transfers.
     *
     * @return array{account:?Account, amount:string, currency:?string, side:string, other:?Account}
     */
    public function summary(): array
    {
        $lines = $this->relationLoaded('lines') ? $this->lines : $this->lines()->with('account', 'currency')->get();
        $nonZero = fn ($l) => bccomp((string) $l->credit, '0', 4) > 0 || bccomp((string) $l->debit, '0', 4) > 0;
        $people = $lines->filter(fn ($l) => $l->account && ! $l->account->is_system && $nonZero($l))->values();
        $main = $people->first() ?? $lines->first($nonZero) ?? $lines->first();
        $hasCredit = $main && bccomp((string) $main->credit, '0', 4) > 0;
        // For the till (and expenses) a debit is money in, so it reads as the "up" side.
        $credit = $main?->account?->isDebitNormal() ? ! $hasCredit : $hasCredit;
        $other = $this->type === 'transfer' ? $people->first(fn ($l) => $l->id !== $main?->id)?->account : null;

        // Exchanges read as "100 USD → 6,940 AFN": what came in, what went out (from the FX position lines).
        $pair = null;
        if ($this->type === 'exchange') {
            $fx = $lines->filter(fn ($l) => $l->account?->system_key === Account::FX_POSITION && $nonZero($l));
            $in = $fx->first(fn ($l) => bccomp((string) $l->credit, '0', 4) > 0);
            $out = $fx->first(fn ($l) => bccomp((string) $l->debit, '0', 4) > 0);
            if ($in && $out) {
                $pair = ['in' => (string) $in->credit, 'in_currency' => $in->currency?->code, 'out' => (string) $out->debit, 'out_currency' => $out->currency?->code];
            }
        }

        return [
            'account' => $main?->account,
            'amount' => $main ? ($hasCredit ? (string) $main->credit : (string) $main->debit) : '0',
            'currency' => $main?->currency?->code,
            'side' => $credit ? 'credit' : 'debit',
            'other' => $other,
            'pair' => $pair,
        ];
    }
}
