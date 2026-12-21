<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Indexes for the journal's day totals, the journal list and the debtor/creditor pages. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaction_lines', function (Blueprint $table) {
            $table->index(['status', 'posted_at'], 'lines_day_idx');
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->index(['status', 'posted_at', 'id'], 'tx_journal_idx');
        });
        Schema::table('account_balances', function (Blueprint $table) {
            $table->index(['currency_id', 'account_id'], 'balances_currency_idx');
        });
    }

    public function down(): void
    {
        Schema::table('transaction_lines', fn (Blueprint $table) => $table->dropIndex('lines_day_idx'));
        Schema::table('transactions', fn (Blueprint $table) => $table->dropIndex('tx_journal_idx'));
        Schema::table('account_balances', fn (Blueprint $table) => $table->dropIndex('balances_currency_idx'));
    }
};
