<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Double-entry ledger. Amounts are DECIMAL(20,4).
 *
 * Sign convention: on customer, saraf and bank accounts a credit is جمع (we owe them more)
 * and a debit is بنام. On the cash account a debit is cash in and a credit is cash out.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();          // ISO code: AFN, USD, PKR ...
            $table->string('symbol', 10)->nullable();
            $table->string('name_ps')->nullable();
            $table->string('name_fa')->nullable();
            $table->string('name_en')->nullable();
            $table->unsignedTinyInteger('decimals')->default(0);
            // Units of this currency per 1 USD (AFN 69.4, PKR 284, EUR 0.917).
            $table->decimal('rate_to_usd', 20, 8)->default(1);
            // How the rate is shown and entered: multiply (up) or divide (down), as in the old system.
            $table->string('display_mode', 10)->default('multiply');
            $table->boolean('is_base')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->unsignedBigInteger('legacy_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('currency_id')->constrained()->cascadeOnDelete();
            $table->decimal('rate', 20, 8);                 // units per 1 USD
            $table->decimal('buy_rate', 20, 8)->nullable();
            $table->decimal('sell_rate', 20, 8)->nullable();
            $table->timestamp('effective_at')->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('account_grades', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name_ps')->nullable();
            $table->string('name_fa')->nullable();
            $table->string('name_en')->nullable();
            $table->string('color', 20)->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('number')->unique();  // shown to users; old customer id for imported accounts
            $table->string('type', 20)->index();            // customer, saraf, bank, cash, income, expense, equity, system
            $table->string('system_key', 40)->nullable()->unique();
            $table->string('name');
            $table->string('phone', 50)->nullable();
            $table->string('whatsapp', 50)->nullable();
            $table->string('address')->nullable();
            $table->foreignId('grade_id')->nullable()->constrained('account_grades')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('legacy_customer_id')->nullable()->unique();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('number')->unique();
            $table->string('type', 30)->index();            // deposit, withdrawal, transfer, exchange, hawala_out, hawala_in, hawala_payout, expense, opening, adjustment, legacy
            $table->dateTime('posted_at')->index();
            $table->text('description')->nullable();
            $table->string('status', 10)->default('posted'); // posted, voided
            $table->dateTime('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('void_reason')->nullable();
            $table->nullableMorphs('reference');             // App\Models\Exchange, App\Models\Hawala
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('legacy_entry_id')->nullable()->unique();
            $table->string('legacy_action', 10)->nullable();
            $table->boolean('legacy_is_safe')->nullable();
            $table->timestamps();
        });

        Schema::create('transaction_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained();
            $table->foreignId('currency_id')->constrained();
            $table->decimal('debit', 20, 4)->default(0);
            $table->decimal('credit', 20, 4)->default(0);
            $table->decimal('rate_to_usd', 20, 8)->nullable();
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('line_no')->default(1);
            // Copied from the transaction so statements read one table.
            $table->dateTime('posted_at');
            $table->string('status', 10)->default('posted');
            $table->timestamps();

            $table->index(['account_id', 'currency_id', 'status', 'posted_at', 'transaction_id'], 'lines_statement_idx');
            $table->index(['currency_id', 'status']);
        });

        Schema::create('account_balances', function (Blueprint $table) {
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('currency_id')->constrained()->cascadeOnDelete();
            $table->decimal('debit_total', 22, 4)->default(0);
            $table->decimal('credit_total', 22, 4)->default(0);
            $table->integer('line_count')->default(0);
            $table->timestamp('updated_at')->nullable();
            $table->primary(['account_id', 'currency_id']);
        });

        Schema::create('exchanges', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('number')->unique();
            $table->dateTime('posted_at')->index();
            $table->foreignId('account_id')->nullable()->constrained()->nullOnDelete(); // null = walk-in
            // "buy" = what the shop receives, "sell" = what the shop gives.
            $table->foreignId('buy_currency_id')->constrained('currencies');
            $table->decimal('buy_amount', 20, 4);
            $table->foreignId('sell_currency_id')->constrained('currencies');
            $table->decimal('sell_amount', 20, 4);
            $table->decimal('rate', 20, 8)->nullable();
            $table->string('display_mode', 10)->default('multiply');
            $table->decimal('buy_usd', 20, 4)->nullable();
            $table->decimal('sell_usd', 20, 4)->nullable();
            $table->decimal('profit_usd', 20, 4)->nullable();
            $table->string('settlement', 20)->default('cash'); // cash, account, mixed, opening
            $table->string('status', 10)->default('posted');
            $table->text('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('legacy_exchange_id')->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('hawalas', function (Blueprint $table) {
            $table->id();
            $table->string('number', 50)->nullable()->index(); // hawala number written on the slip
            $table->string('direction', 3);                    // in, out
            $table->string('status', 10)->default('pending');  // pending, paid, cancelled
            $table->dateTime('posted_at')->index();
            $table->foreignId('partner_account_id')->constrained('accounts');
            $table->foreignId('customer_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->string('sender_name')->nullable();
            $table->string('sender_phone', 50)->nullable();
            $table->string('receiver_name')->nullable();
            $table->string('receiver_phone', 50)->nullable();
            $table->string('origin')->nullable();
            $table->string('destination')->nullable();
            $table->foreignId('currency_id')->constrained('currencies');
            $table->decimal('amount', 20, 4);
            $table->foreignId('payout_currency_id')->constrained('currencies');
            $table->decimal('payout_amount', 20, 4);
            $table->decimal('rate', 20, 8)->nullable();
            $table->decimal('commission', 20, 4)->default(0);
            $table->decimal('partner_commission', 20, 4)->default(0);
            $table->string('funding', 10)->default('cash');    // cash, account
            $table->dateTime('paid_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('legacy_remittance_id')->nullable()->unique();
            $table->string('legacy_status', 20)->nullable();
            $table->timestamps();

            $table->index(['direction', 'status']);
        });

        Schema::create('cash_closings', function (Blueprint $table) {
            $table->id();
            $table->dateTime('closed_at')->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->json('balances');            // {currency_id: balance}
            $table->boolean('is_locked')->default(false);
            $table->unsignedBigInteger('legacy_id')->nullable()->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['cash_closings', 'hawalas', 'exchanges', 'account_balances', 'transaction_lines',
            'transactions', 'accounts', 'account_grades', 'exchange_rates', 'currencies'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
