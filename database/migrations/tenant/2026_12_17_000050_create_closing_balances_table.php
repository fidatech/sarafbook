<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A closing balance: the final balance of one currency (all customers, sarafs and banks) kept as it was at one moment. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('closing_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('currency_id')->constrained()->cascadeOnDelete();
            $table->decimal('credit', 20, 4);               // total of the accounts in credit
            $table->decimal('debit', 20, 4);                // total of the accounts in debit
            $table->decimal('balance', 20, 4);              // credit − debit
            $table->decimal('cash', 20, 4)->default(0);     // cash in the till in this currency
            $table->decimal('rate_to_usd', 20, 8);
            $table->dateTime('closed_at')->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['currency_id', 'closed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('closing_balances');
    }
};
