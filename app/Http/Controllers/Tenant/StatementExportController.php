<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Currency;
use App\Services\Ledger\Statement;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Statement as a CSV file (opens in Excel; UTF-8 with BOM so Pashto and Dari show correctly). */
class StatementExportController extends Controller
{
    public function csv(Request $request, Account $account, Statement $statement): StreamedResponse
    {
        $currency = Currency::query()->findOrFail((int) $request->query('c'));
        $from = $request->query('from') ?: null;
        $to = $request->query('to') ? $request->query('to').' 23:59:59' : null;
        $data = $statement->for($account, $currency->id, $from, $to);
        $name = preg_replace('/[^\pL\pN\-_ ]+/u', '', $account->name).' '.$currency->code.' '.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($data, $account, $currency) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [__('Account'), $account->name.' #'.$account->number, __('Currency'), $currency->code]);
            fputcsv($out, [__('Date'), '#', __('Type'), __('Description'), __('Credit'), __('Debit'), __('Balance')]);
            fputcsv($out, ['', '', '', __('Opening balance'), '', '', $data['opening']]);
            foreach ($data['lines'] as $l) {
                fputcsv($out, [$l->posted_at, $l->number, __('tx.'.$l->type), $l->description, (float) $l->credit ?: '', (float) $l->debit ?: '', $l->balance]);
            }
            fputcsv($out, ['', '', '', __('Closing balance'), '', '', $data['closing']]);
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
