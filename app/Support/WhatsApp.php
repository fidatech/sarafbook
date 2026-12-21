<?php

namespace App\Support;

use App\Models\Account;
use App\Models\Currency;
use App\Models\Setting;
use App\Models\Transaction;

/** WhatsApp links (wa.me) and the messages sent to customers. */
class WhatsApp
{
    /** Digits only, with the country code: a local Afghan number (07XXXXXXXX) gets 93. */
    public static function number(?string $raw): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $raw);
        if (str_starts_with($d, '00')) {
            $d = substr($d, 2);
        } elseif (strlen($d) === 10 && $d[0] === '0') {
            $d = '93'.substr($d, 1);
        } elseif (strlen($d) === 9 && $d[0] === '7') {
            $d = '93'.$d;
        }

        return strlen($d) >= 8 ? $d : null;
    }

    public static function link(?string $raw, string $text = ''): ?string
    {
        $n = self::number($raw);

        return $n ? 'https://wa.me/'.$n.($text !== '' ? '?text='.rawurlencode($text) : '') : null;
    }

    /** The customer, saraf or bank a transaction can be told about (whether or not a number is saved). */
    public static function partyOf(Transaction $tx): ?Account
    {
        $a = $tx->summary()['account'];

        return $a && ! $a->is_system && in_array($a->type, ['customer', 'saraf', 'bank'], true) ? $a : null;
    }

    /** The same, but only when the account has a number the message can be sent to. */
    public static function accountOf(Transaction $tx): ?Account
    {
        $a = self::partyOf($tx);

        return $a && self::number($a->whatsapp ?: $a->phone) ? $a : null;
    }

    /**
     * The message for a credit or a debit, in the form the older Fida Sarafi systems sent it: company, code and name,
     * what happened and how much, the date, the balance after it, a thank-you with the company's contacts, and the
     * request to check the balance. Labels are in the language of the system; *stars* are WhatsApp bold.
     */
    public static function transactionText(Transaction $tx): string
    {
        $s = $tx->summary();
        $a = $s['account'];
        $credit = $s['side'] === 'credit';
        $lines = ['*'.setting('company_name', tenant('name')).'*', ''];
        if ($a) {
            $lines[] = '🔖 *'.__('Code').':* '.$a->number;
            $lines[] = '👤 *'.__('Name').':* '.$a->name;
        }
        if ($s['pair']) {
            $lines[] = '📄 *'.__('Transaction type').':* 🔁 '.__('Exchange');
            $lines[] = '💰 *'.__('Amount').':* *'.money($s['pair']['in']).' '.$s['pair']['in_currency'].' → '.money($s['pair']['out']).' '.$s['pair']['out_currency'].'*';
        } else {
            $lines[] = '📄 *'.__('Transaction type').':* '.($credit ? '🟢 '.__('Credit (received)') : '🔴 '.__('Debit (paid)'));
            $lines[] = '💰 *'.__('Amount').':* '.($credit ? '+' : '-').'*'.money($s['amount']).' '.$s['currency'].'*';
        }
        if ($tx->description) {
            $lines[] = '📝 *'.__('Description').':* '.$tx->description;
        }
        $lines[] = '📅 *'.__('Date').':* '.$tx->posted_at->cal(true).' · #'.$tx->number;
        if ($a && ! $s['pair'] && ($cur = Currency::query()->where('code', $s['currency'])->first())) {
            $bal = Lookups::balances($a)[$cur->id] ?? '0';
            $cmp = bccomp($bal, '0', 4);
            $lines[] = '📊 *'.__('Balance').':* *'.money(ltrim($bal, '-')).' '.$cur->code.'*'.($cmp === 0 ? '' : ' ('.($cmp > 0 ? __('Credit') : __('Debit')).')');
        }
        $lines[] = '';
        $lines[] = '🙏 '.__('Thank you for choosing us!');
        $phones = Setting::list('company_phones') ?: array_filter([setting('company_phone')]);
        if ($phones || setting('company_email')) {
            $lines[] = __('For more information, contact us:');
            if (setting('company_email')) {
                $lines[] = '📧 '.setting('company_email');
            }
            foreach ($phones as $phone) {
                $lines[] = '📞 '.$phone;
            }
        }
        $lines[] = '';
        $lines[] = '📌 '.__('Dear customer, please check that the balance of your account is correct and confirm it.');

        return implode("\n", $lines);
    }

    /** A polite reminder to someone who owes us. */
    public static function reminderText(string $name, string $amount, string $code): string
    {
        return implode("\n", [setting('company_name', tenant('name')), __('Dear :name,', ['name' => $name]),
            __('Your account shows :amount :cur due. Please settle it when you can. Thank you.', ['amount' => money($amount), 'cur' => $code])]);
    }
}
