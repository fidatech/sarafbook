<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Livewire\Tenant\Journal;
use App\Livewire\Tenant\Reports\Balances;
use App\Livewire\Tenant\Reports\BalanceSheet;
use App\Livewire\Tenant\Reports\Cash;
use App\Livewire\Tenant\Reports\ClosingBalances;
use App\Livewire\Tenant\Reports\Commissions;
use App\Livewire\Tenant\Reports\Movement;
use App\Livewire\Tenant\Reports\Profit;
use App\Livewire\Tenant\Reports\UsdBalances;
use App\Models\Account;
use App\Models\Currency;
use App\Models\Exchange;
use App\Models\Hawala;
use App\Models\Setting;
use App\Models\Transaction;
use App\Services\Ledger\Statement;
use App\Support\Export\Pdf;
use App\Support\Export\Sheet;
use App\Support\Lookups;
use App\Support\WhatsApp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * PDF (mPDF) and Excel files of the statement, the journal, debtors, creditors, cash and profit;
 * the printable slip of one transaction; and the WhatsApp message about it.
 */
class ExportController extends Controller
{
    /** Company block for the head of every paper. */
    private function company(): array
    {
        $logo = extension_loaded('gd') && Setting::get('logo_version') && Storage::disk('local')->exists('branding/logo.png') ? Storage::disk('local')->path('branding/logo.png') : null;

        return [
            'company' => setting('company_name', tenant('name')),
            'logo' => $logo,
            'phones' => Setting::list('company_phones') ?: array_filter([setting('company_phone')]),
            'email' => setting('company_email'),
            'address' => setting('company_address'),
        ];
    }

    /** One table → PDF or Excel. $cols: [label, align, width%]; numbers in $rows are decimal strings. */
    private function table(string $format, string $title, array $meta, array $cols, array $rows, ?array $foot, array $numeric, bool $landscape = false, array $tones = [], int $boldLast = 0, ?array $summary = null, ?array $bands = null): Response
    {
        $name = $title.' '.now()->cal();
        abort_if($format === 'xlsx' && ! class_exists(\ZipArchive::class), 503, 'zip');
        abort_if($format === 'pdf' && ! extension_loaded('mbstring'), 503, 'pdf');
        if ($format === 'xlsx') {
            $conv = fn (array $r) => array_map(fn ($v, $i) => in_array($i, $numeric, true) && $v !== '-' ? Sheet::num($v, true) : (string) ($v ?? ''), $r, array_keys($r));

            return Sheet::download($name, array_merge([$this->company()['company'].' — '.$title], $meta), array_column($cols, 0),
                array_map($conv, $rows), $foot ? $conv($foot) : null, array_map(fn ($c) => (int) round(($c[2] ?? 12) * 1.1), $cols), $tones, $boldLast);
        }
        // a signed column (a balance) prints without the minus: its colour and the word say which side it is
        $fmt = fn (array $r) => array_map(fn ($v, $i) => in_array($i, $numeric, true) && $v !== '-' ? ((float) $v == 0.0 ? '' : money(($tones[$i] ?? '') === 'signed' ? ltrim((string) $v, '-') : $v)) : $v, $r, array_keys($r));
        $tone = fn (array $r) => array_map(fn ($v, $i) => match ($tones[$i] ?? '') {
            'credit' => $v === '-' ? '' : 'credit', 'debit' => $v === '-' ? '' : 'debit',
            'signed' => is_numeric($v) && (float) $v != 0.0 ? ((float) $v > 0 ? 'credit' : 'debit') : '',
            'word' => is_numeric($r[$i - 1] ?? null) && (float) $r[$i - 1] != 0.0 ? ((float) $r[$i - 1] > 0 ? 'credit' : 'debit') : '',   // "Credit"/"Debit" beside a signed figure
            default => '',
        }, $r, array_keys($r));

        // "Label: value" lines: keep each left-to-right value (dates, phones, codes) in one piece
        $meta = array_map(function (string $line) {
            [$label, $value] = array_pad(explode(': ', $line, 2), 2, null);

            return $value === null ? $line : $label.': '.implode(' · ', array_map([Pdf::class, 'ltr'], explode(' · ', $value)));
        }, $meta);

        return Pdf::view('exports.table', $this->company() + [
            'title' => $title, 'meta' => $meta, 'cols' => $cols, 'rows' => array_map($fmt, $rows), 'foot' => $foot ? $fmt($foot) : null,
            'rowTones' => array_map($tone, $rows), 'footTones' => $foot ? $tone($foot) : [], 'tones' => $tones, 'boldLast' => $boldLast, 'bands' => $bands, 'summary' => $summary,
        ], $name, 'A4', $landscape ? 'L' : 'P');
    }

    private function format(string $format): string
    {
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);
        @set_time_limit(120);

        return $format;
    }

    /**
     * Account statement the way a bank prints it: who, which period, a summary per currency, then every line with
     * the balance of its currency after it. One currency with ?c=, otherwise all of them.
     */
    public function statement(Request $request, Account $account, string $format, Statement $statement): Response
    {
        $format = $this->format($format);
        $currency = $request->query('c') ? Currency::query()->find((int) $request->query('c')) : null;
        $from = $request->query('from') ?: null;
        $to = $request->query('to') ?: null;
        $data = $statement->for($account, $currency?->id, $from, $to ? $to.' 23:59:59' : null);
        $all = Lookups::currencies(false)->keyBy('id');
        $code = fn ($id) => $all[$id]->code ?? '';
        $word = fn (string $v) => bccomp($v, '0', 4) === 0 ? '' : (bccomp($v, '0', 4) > 0 ? __('Credit') : __('Debit'));
        $period = ($from ? cal_date($from) : __('Beginning')).' → '.cal_date($to ?: now());
        $title = __('Account statement').' '.$account->name.($currency ? ' '.$currency->code : '');
        $name = $title.' '.now()->cal();

        if ($format === 'xlsx') {
            abort_unless(class_exists(\ZipArchive::class), 503, 'zip');
            $rows = [];
            foreach ($data['currencies'] as $cid => $t) {
                if ($from) {
                    $rows[] = [cal_date($from), '', '', __('Opening balance'), $code($cid), '', '', Sheet::num($t['opening']), $word($t['opening'])];
                }
            }
            foreach ($data['lines'] as $l) {
                $rows[] = [cal_date($l->posted_at, true), $l->number, __('tx.'.$l->type), (string) $l->description, $code($l->currency_id),
                    Sheet::num($l->credit, true), Sheet::num($l->debit, true), Sheet::num($l->balance), $word($l->balance)];
            }
            foreach ($data['currencies'] as $cid => $t) {
                $rows[] = ['', '', '', __('Closing balance').' '.$code($cid), $code($cid), Sheet::num($t['credit']), Sheet::num($t['debit']), Sheet::num($t['closing']), $word($t['closing'])];
            }
            $usd = collect($data['currencies'])->reduce(fn ($t, $c, $cid) => bcadd($t, isset($all[$cid]) ? $all[$cid]->toUsd($c['closing']) : '0', 4), '0');
            $rows[] = ['', '', '', __('Final balance in dollars'), 'USD', '', '', Sheet::num($usd), $word($usd)];
            $meta = [$this->company()['company'].' — '.__('Account statement'),
                __('Account').': '.$account->name.' · #'.$account->number.($account->phone ? ' · '.$account->phone : ''),
                __('Period').': '.$period, __('Currency').': '.($currency ? $currency->code.' — '.$currency->name() : __('All currencies')),
                __('Statement date').': '.cal_date(now(), true)];

            return Sheet::download($name, $meta, [__('Date'), '#', __('Type'), __('Description'), __('Currency'), __('Credit'), __('Debit'), __('Balance'), ''],
                $rows, null, [18, 9, 14, 42, 10, 18, 18, 20, 9], [5 => 'credit', 6 => 'debit', 7 => 'signed', 8 => 'word'], count($data['currencies']) + 1, ['col' => 4, 'cols' => [5, 6, 7]]);
        }

        abort_unless(extension_loaded('mbstring'), 503, 'pdf');
        $money = fn ($v, $cid) => money(ltrim((string) $v, '-')).' '.$code($cid);

        return Pdf::view('exports.statement', $this->company() + [
            'title' => __('Account statement'), 'subtitle' => $period, 'account' => $account, 'period' => $period,
            'currencyLabel' => $currency ? $currency->code.' — '.$currency->name() : __('All currencies'),
            'summary' => collect($data['currencies'])->map(fn ($t, $cid) => ['code' => $code($cid), 'opening' => $money($t['opening'], $cid), 'openingSide' => $word($t['opening']),
                'credit' => $money($t['credit'], $cid), 'debit' => $money($t['debit'], $cid), 'closing' => $money($t['closing'], $cid), 'side' => $word($t['closing']),
                'sign' => bccomp($t['closing'], '0', 4), 'count' => $t['count']])->values()->all(),
            'lines' => array_map(fn ($l) => ['date' => cal_date($l->posted_at, true), 'number' => $l->number, 'type' => __('tx.'.$l->type), 'description' => (string) $l->description,
                'credit' => bccomp((string) $l->credit, '0', 4) > 0 ? $money($l->credit, $l->currency_id) : '', 'debit' => bccomp((string) $l->debit, '0', 4) > 0 ? $money($l->debit, $l->currency_id) : '',
                'balance' => $money($l->balance, $l->currency_id), 'sign' => bccomp((string) $l->balance, '0', 4), 'side' => $word((string) $l->balance)], $data['lines']),
            'withOpening' => (bool) $from, 'note' => setting('statement_footer'),
            'usd' => ($usd = collect($data['currencies'])->reduce(fn ($t, $c, $cid) => bcadd($t, isset($all[$cid]) ? $all[$cid]->toUsd($c['closing']) : '0', 4), '0')),
            'usdSide' => $word($usd),
        ], $name, 'A4', 'P');
    }

    public function journal(Request $request, string $format): Response
    {
        $format = $this->format($format);
        // exactly what the journal page shows for the same filters (up to 5,000 transactions)
        $f = $request->only(['q', 'type', 'user', 'date', 'from', 'to', 'account']);
        $f['currency'] = $request->query('c');
        $f['status'] = $request->user()->can('transactions.view_voided') ? $request->query('status', 'posted') : 'posted';
        $txs = Journal::filtered($f)->limit(Journal::ALL_ROWS)->get()->reverse();
        $rows = [];
        foreach ($txs as $tx) {
            $s = $tx->summary();
            $credit = $s['side'] === 'credit';
            $rows[] = [
                $tx->posted_at->cal(true), $tx->number, __('tx.'.$tx->type),
                ($s['account']?->name ?? '—').($s['other'] ? ' → '.$s['other']->name : ''),
                $s['pair'] ? trim(money($s['pair']['in']).' '.$s['pair']['in_currency'].' → '.money($s['pair']['out']).' '.$s['pair']['out_currency'].' '.$tx->description) : $tx->description,
                $s['pair'] ? '' : $s['currency'],
                $s['pair'] || ! $credit ? '' : $s['amount'],
                $s['pair'] || $credit ? '' : $s['amount'],
            ];
        }
        $from = ($f['date'] ?? '') ?: ($f['from'] ?? '');
        $to = ($f['date'] ?? '') ?: ($f['to'] ?? '');
        $meta = [__('Period').': '.($from === '' && $to === '' ? __('All dates') : (($from !== '' ? cal_date($from) : '…').' → '.cal_date($to ?: now()))), __('Transactions').': '.count($rows)];
        if (! empty($f['account']) && ($a = Account::query()->find((int) $f['account']))) {
            $meta[] = __('Account').': '.$a->name.' · #'.$a->number;
        }
        if (! empty($f['currency']) && ($c = Currency::query()->find((int) $f['currency']))) {
            $meta[] = __('Currency').': '.$c->code;
        }
        if (! empty($f['type'])) {
            $meta[] = __('Type').': '.__('tx.'.$f['type']);
        }
        if (! empty($f['q'])) {
            $meta[] = __('Search').': '.$f['q'];
        }
        $totals = Journal::totals($txs);
        $summary = $totals ? ['title' => __('Totals by currency').' — '.__('Customers, sarafs and banks'), 'cols' => [__('Currency'), __('Credit'), __('Debit'), __('Balance')],
            'rows' => array_map(fn ($code, $t) => [$code, money($t['credit']), money($t['debit']), money(bcsub($t['credit'], $t['debit'], 4))], array_keys($totals), $totals)] : null;
        if ($format === 'xlsx') {     // in Excel the totals are rows under the table
            foreach ($totals as $code => $t) {
                $rows[] = ['', '', '', __('Total').' '.$code, '', $code, $t['credit'], $t['debit']];
            }
        }

        return $this->table($format, __('Journal'), $meta, [
            [__('Date'), 'l', 13], ['#', 'l', 6], [__('Type'), 'l', 10], [__('Account'), 'l', 20], [__('Description'), 'l', 23], [__('Currency'), 'l', 6], [__('Credit'), 'r', 11], [__('Debit'), 'r', 11],
        ], $rows, null, [6, 7], true, [6 => 'credit', 7 => 'debit'], $format === 'xlsx' ? count($totals) : 0, $summary);
    }

    public function balances(Request $request, string $side, string $format): Response
    {
        $format = $this->format($format);
        abort_unless(in_array($side, ['debtors', 'creditors'], true), 404);
        $currency = $request->query('c') ? Currency::query()->find((int) $request->query('c')) : null;
        $m = Balances::matrix($side === 'debtors' ? 'debit' : 'credit', (string) $request->query('grade', ''), trim((string) $request->query('q', '')), $currency?->id);
        $tone = $side === 'debtors' ? 'debit' : 'credit';
        // one column per currency; a dash where the account is not on this side in that currency
        $rows = [];
        foreach ($m['accounts'] as $i => $r) {
            $row = [$i + 1, $r->number, $r->name, $r->phone];
            foreach ($m['currencies'] as $c) {
                $row[] = $r->amounts[$c->id] ?? '-';
            }
            $rows[] = array_merge($row, [$r->usd]);
        }
        $foot = ['', '', __('Total'), ''];
        foreach ($m['currencies'] as $c) {
            $foot[] = $m['sums'][$c->id] ?? '0';
        }
        $foot[] = $m['usd'];
        $n = $m['currencies']->count();
        $w = max(8, (int) floor(48 / max(1, $n + 1)));
        $cols = [['', 'l', 4], [__('No.'), 'l', 8], [__('Name'), 'l', 26], [__('Phone'), 'l', 14]];
        $tones = [];
        foreach ($m['currencies'] as $k => $c) {
            $cols[] = [$c->code, 'r', $w];
            $tones[4 + $k] = $tone;
        }
        $cols[] = [__('Total').' $', 'r', $w];
        $title = $side === 'debtors' ? __('Debtors') : __('Creditors');
        $meta = [__('Date').': '.cal_date(now()), __('Accounts').': '.count($rows), __('Currency').': '.($currency ? $currency->code : __('All currencies'))];

        return $this->table($format, $title.($currency ? ' '.$currency->code : ''), $meta, $cols, $rows, $foot, range(4, 4 + $n), $n > 2, $tones);
    }

    /** Last balance of each account in dollars, all its currencies added up at today's rates. */
    public function balanceSheet(Request $request, string $format): Response
    {
        $format = $this->format($format);
        $d = BalanceSheet::compute($request->query('date'));
        $cols = [[__('Detail'), 'l', 20]];
        $n = count($d['columns']);
        $w = max(9, (int) floor(78 / max(1, $n)));
        foreach ($d['columns'] as $c) {
            $cols[] = [$c['name'].' '.$c['code'], 'r', $w];
        }
        $line = fn (string $label, string $key) => array_merge([$label], array_column($d['columns'], $key));
        $rate = fn ($v) => rtrim(rtrim(number_format((float) $v, 4, '.', ''), '0'), '.');
        $rows = [
            $line(__('Balance of the accounts'), 'accounts'),
            $line(__('Unpaid hawalas'), 'pending'),
            $line(__('Cash in the till'), 'cash'),
            $line(__('Total of the account'), 'total'),
            array_merge([__('Rate')], array_map(fn ($c) => $rate($c['rate']), $d['columns'])),
            $line(__('In dollars'), 'usd'),
        ];
        $sign = bccomp($d['final'], '0', 2);
        $meta = [__('As of').': '.cal_date($d['day'] ?? now()),
            __('Final balance in dollars').': '.money($d['final']).' USD ('.($sign < 0 ? __('Negative') : __('Positive')).')',
            __('Total = balance of accounts + unpaid hawalas − cash. In dollars = total ÷ rate.')];

        return $this->table($format, __('Balance sheet'), $meta, $cols, $rows,
            array_merge([__('Final balance in dollars'), $d['final']], array_fill(0, max(0, $n - 1), '')), range(1, max(1, $n)), true, array_fill(1, max(1, $n), 'signed'));
    }

    public function usdBalances(Request $request, string $format): Response
    {
        $format = $this->format($format);
        $d = UsdBalances::compute(['type' => $request->query('type'), 'side' => $request->query('side'), 'sort' => $request->query('sort'), 'q' => $request->query('q')]);
        $word = fn (string $net) => bccomp($net, '0', 2) === 0 ? '' : (bccomp($net, '0', 2) > 0 ? __('Credit') : __('Debit'));
        $codes = $d['codes'];
        $n = count($codes);
        // one column per currency: green in credit, red in debit, a dash where the account has no balance in it
        $rows = [];
        foreach ($d['accounts'] as $i => $a) {
            $by = array_column($a['parts'], 'amount', 'code');
            $rows[] = array_merge([$i + 1, $a['number'], $a['name']], array_map(fn ($code) => $by[$code] ?? '-', $codes), [$a['net'], $word($a['net'])]);
        }
        $w = max(8, (int) floor(50 / max(1, $n + 1)));
        $cols = [['', 'l', 4], [__('No.'), 'l', 8], [__('Account'), 'l', 24]];
        $tones = [];
        foreach ($codes as $k => $code) {
            $cols[] = [$code, 'r', $w];
            $tones[3 + $k] = 'signed';
        }
        $cols[] = [__('Final balance').' $', 'r', $w + 2];
        $cols[] = ['', 'l', 6];
        $tones[3 + $n] = 'signed';
        $tones[4 + $n] = 'word';
        $meta = [__('Date').': '.cal_date(now()), __('Accounts').': '.count($rows), __('Credit').' $: '.money($d['credit']), __('Debit').' $: '.money($d['debit']),
            __('Every balance valued at today\'s rate.').' '.__('All amounts in US dollars')];

        return $this->table($format, __('Final balances in dollars'), $meta, $cols, $rows,
            array_merge(['', '', __('Total')], array_fill(0, $n, ''), [$d['net'], $word($d['net'])]), range(3, 3 + $n), true, $tones);
    }

    /** The closing balances saved from the dashboard. */
    public function commissions(Request $request, string $format): Response
    {
        $format = $this->format($format);
        $f = ['from' => $request->query('from'), 'to' => $request->query('to'), 'currency' => $request->query('c'), 'saraf' => $request->query('saraf'), 'direction' => $request->query('direction')];
        $sum = Commissions::summary($f);
        $list = Commissions::filtered($f)->with('partner:id,name', 'currency:id,code')->orderByRaw('COALESCE(paid_at, posted_at) DESC')->limit(5000)->get();
        $rows = [];
        foreach ($list as $h) {
            $rows[] = [($h->paid_at ?? $h->posted_at)->cal(), $h->direction === 'out' ? __('Outgoing') : __('Incoming'), $h->number, $h->partner?->name, trim(($h->sender_name ?: '—').' → '.($h->receiver_name ?: '—')), $h->currency?->code, (string) $h->amount, (string) $h->commission];
        }
        foreach ($sum['totals'] as $t) {
            $rows[] = ['', '', '', __('Total').' '.$t['currency']->code, '', $t['currency']->code, $t['amount'], $t['commission']];
        }
        $meta = [__('Period').': '.(! $f['from'] && ! $f['to'] ? __('All dates') : (($f['from'] ? cal_date($f['from']) : '…').' → '.cal_date($f['to'] ?: now()))),
            __('Hawalas').': '.$sum['count'].' · '.__('All commission in dollars').': '.money($sum['usd'], 2).' USD'];

        return $this->table($format, __('Commissions'), $meta, [
            [__('Date'), 'l', 11], [__('Hawala'), 'l', 9], [__('No.'), 'l', 8], [__('Saraf'), 'l', 18], [__('Sender').' → '.__('Receiver'), 'l', 22], [__('Currency'), 'l', 8], [__('Amount'), 'r', 12], [__('Commission'), 'r', 12],
        ], $rows, null, [6, 7], false, [7 => 'credit'], $sum['totals']->count());
    }

    public function closingBalances(Request $request, string $format): Response
    {
        $format = $this->format($format);
        $list = ClosingBalances::filtered(['from' => $request->query('from'), 'to' => $request->query('to'), 'currency' => $request->query('c')])->limit(5000)->get();
        $rows = [];
        foreach ($list as $r) {
            $sign = bccomp((string) $r->balance, '0', 4);
            $rows[] = [$r->closed_at->cal(true), $r->currency?->code, (string) $r->credit, (string) $r->debit, (string) $r->balance, $sign === 0 ? '' : ($sign > 0 ? __('Credit') : __('Debit')), (string) $r->cash, $r->user?->name];
        }
        $from = $request->query('from');
        $to = $request->query('to');
        $meta = [__('Period').': '.(! $from && ! $to ? __('All dates') : (($from ? cal_date($from) : '…').' → '.cal_date($to ?: now()))), __('Closing balances').': '.count($rows)];

        return $this->table($format, __('Closing balances'), $meta, [
            [__('Date'), 'l', 17], [__('Currency'), 'l', 9], [__('Credit'), 'r', 15], [__('Debit'), 'r', 15], [__('Closing balance'), 'r', 15], ['', 'l', 7], [__('Cash in the till'), 'r', 13], [__('User'), 'l', 9],
        ], $rows, null, [2, 3, 4, 6], false, [2 => 'credit', 3 => 'debit', 4 => 'signed', 5 => 'word']);
    }

    /** Account movements: what each account was credited and debited between two dates, per currency. */
    public function movement(Request $request, string $format): Response
    {
        $format = $this->format($format);
        $d = Movement::compute(['from' => $request->query('from'), 'to' => $request->query('to'), 'type' => $request->query('type'), 'currency' => $request->query('c'), 'q' => $request->query('q')]);
        $rows = [];
        $bands = [];   // the rows of one account share a tint, so the accounts stand apart on paper
        foreach ($d['accounts']->values() as $k => $a) {
            foreach ($a['rows'] as $i => $r) {
                $bands[] = $k % 2;
                // on paper the account is named once per block; in Excel on every row, so the sheet can be sorted and filtered
                $named = $format === 'xlsx' || $i === 0;
                $rows[] = [$named ? $a['number'] : '', $named ? $a['name'] : '', $named ? __('account.'.$a['type']) : '', $r['currency']->code, $r['credit'], $r['debit'], $r['net'],
                    bccomp($r['net'], '0', 4) === 0 ? '' : (bccomp($r['net'], '0', 4) > 0 ? __('Credit') : __('Debit')), $r['n']];
            }
        }
        foreach ($d['totals'] as $i => $t) {
            $rows[] = ['', __('Total').' '.$t['currency']->code, '', $t['currency']->code, $t['credit'], $t['debit'], $t['net'],
                bccomp($t['net'], '0', 4) === 0 ? '' : (bccomp($t['net'], '0', 4) > 0 ? __('Credit') : __('Debit')), $t['n']];
        }
        $meta = [__('Period').': '.cal_date($d['from']).' → '.cal_date($d['to']), __('Accounts').': '.$d['accounts']->count().' · '.__('Entries').': '.$d['count']];

        return $this->table($format, __('Account movements'), $meta, [
            [__('No.'), 'l', 8], [__('Account'), 'l', 26], [__('Type'), 'l', 9], [__('Currency'), 'l', 8], [__('Credit'), 'r', 13], [__('Debit'), 'r', 13], [__('Difference'), 'r', 13], ['', 'l', 6], [__('Entries'), 'r', 6],
        ], $rows, null, [4, 5, 6], false, [4 => 'credit', 5 => 'debit', 6 => 'signed', 7 => 'word'], $d['totals']->count(), null, $bands);
    }

    public function cash(Request $request, string $format): Response
    {
        $format = $this->format($format);
        $d = Cash::compute($request->query('date') ?: now()->toDateString());
        $rows = $d['rows']->map(fn ($r) => [$r['currency']->code, $r['currency']->name(), $r['balance'], $r['in'], $r['out'], $r['usd']])->all();

        return $this->table($format, __('Cash'), [__('Date').': '.cal_date($d['day'])], [
            [__('Currency'), 'l', 10], [__('Name'), 'l', 22], [__('In the till'), 'r', 18], [__('In').' ↑', 'r', 16], [__('Out').' ↓', 'r', 16], ['USD', 'r', 18],
        ], $rows, ['', __('Total'), '', '', '', $d['totalUsd']], [2, 3, 4, 5], false, [3 => 'credit', 4 => 'debit']);
    }

    public function profit(Request $request, string $format): Response
    {
        $format = $this->format($format);
        $from = $request->query('from') ?: now()->startOfMonth()->toDateString();
        $to = $request->query('to') ?: now()->toDateString();
        $p = Profit::compute($from.' 00:00:00', $to.' 23:59:59');
        $rows = [
            [__('Exchange profit').' ('.$p['exchangeCount'].')', $p['exchange'], ''],
            [__('Hawala commissions'), $p['commission'], ''],
        ];
        if (bccomp($p['otherIncome'], '0', 4) !== 0) {
            $rows[] = [__('Other income'), $p['otherIncome'], ''];
        }
        foreach ($p['expenseBy'] as $id => $usd) {
            $rows[] = [__('Expenses').': '.($p['expenseAccounts'][$id]->name ?? ''), '', $usd];
        }

        return $this->table($format, __('Profit & loss'), [__('Period').': '.cal_date($from).' → '.cal_date($to), __('All amounts in US dollars')], [
            [__('Description'), 'l', 56], [__('Income'), 'r', 22], [__('Expenses'), 'r', 22],
        ], $rows, [__('Net profit'), $p['net'], ''], [1, 2], false, [1 => 'credit', 2 => 'debit']);
    }

    /** The slip of one transaction: a printable page, or ?pdf=1 for a PDF. ?w=80 for a receipt printer. */
    public function slip(Request $request, Transaction $transaction): Response
    {
        $tx = $transaction->load('lines.account', 'lines.currency', 'creator');
        $s = $tx->summary();
        $ref = $tx->reference_type && $tx->reference_id ? $tx->reference : null;
        $balance = null;
        if (! $s['pair'] && $s['account'] && ! $s['account']->is_system && ($cur = Currency::query()->where('code', $s['currency'])->first())) {
            $balance = [Lookups::balances($s['account'])[$cur->id] ?? '0', $cur->code];
        }
        $credit = $s['side'] === 'credit';
        $rtl = SetLocale::isRtl();
        $fields = [[__('Account'), ($s['account']?->name ?? '—').($s['account'] && ! $s['account']->is_system ? ' · #'.$s['account']->number : '')]];
        if ($s['other']) {
            $fields[] = [__('To account'), $s['other']->name.' · #'.$s['other']->number];
        }
        if ($ref instanceof Exchange) {
            $fields[] = [__('Rate'), $ref->rate ? rtrim(rtrim((string) $ref->rate, '0'), '.') : '—'];
        }
        if ($ref instanceof Hawala) {
            foreach ([[__('Hawala number'), $ref->number], [__('Sender'), trim($ref->sender_name.' '.$ref->sender_phone)], [__('Receiver'), trim($ref->receiver_name.' '.$ref->receiver_phone)],
                [__('From → to'), trim(($ref->origin ?? '').($rtl ? ' ← ' : ' → ').($ref->destination ?? ''), ' →←')], [__('Commission'), (float) $ref->commission ? money($ref->commission).' '.$s['currency'] : null]] as [$l, $v]) {
                if ($v) {
                    $fields[] = [$l, $v];
                }
            }
        }
        if ($tx->description) {
            $fields[] = [__('Description'), $tx->description];
        }
        $fields[] = [__('Recorded by'), $tx->creator?->name ?? '—'];
        $data = $this->company() + [
            'tx' => $tx, 's' => $s, 'balance' => $balance, 'narrow' => $request->query('w') === '80', 'fields' => $fields,
            'title' => __('tx.'.$tx->type), 'number' => '#'.$tx->number, 'credit' => $credit,
            'whatsapp' => ($a = WhatsApp::accountOf($tx)) ? WhatsApp::link($a->whatsapp ?: $a->phone, WhatsApp::transactionText($tx)) : null,
        ];
        if ($request->boolean('pdf')) {
            return Pdf::view('exports.slip-pdf', $data, __('Slip').' '.$tx->number, $data['narrow'] ? [80, 200] : 'A5', 'P', false);
        }

        return response()->view('exports.slip', $data);
    }

    /** Opens WhatsApp with the message about this transaction for its customer. */
    /**
     * The WhatsApp message of a transaction: opened in WhatsApp for the account's number; when no number is saved
     * (or with ?text=1) the text itself, which the page copies so it can be sent by hand.
     */
    public function whatsapp(Request $request, Transaction $transaction): Response
    {
        $tx = $transaction->load('lines.account', 'lines.currency');
        abort_unless(WhatsApp::partyOf($tx), 404);
        $text = WhatsApp::transactionText($tx);
        $a = WhatsApp::accountOf($tx);
        if (! $a || $request->boolean('text')) {
            return response($text, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        return redirect()->away(WhatsApp::link($a->whatsapp ?: $a->phone, $text));
    }
}
