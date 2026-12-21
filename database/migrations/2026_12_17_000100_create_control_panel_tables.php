<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The control panel of Fida Technologies: staff roles, resellers, invoices and payments, announcements,
 * support tickets, backups, settings and the log of what the staff did.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('staff_role', 20)->default('owner')->after('email'); // owner, sales, accountant, support
        });

        Schema::create('sellers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('phone', 40)->nullable();
            $table->string('email', 190)->nullable()->unique();
            $table->string('password')->nullable();                 // empty: may not sign in to the reseller panel
            $table->string('commission_type', 10)->default('percent'); // percent of each payment, or flat per payment
            $table->decimal('commission_value', 14, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('note', 500)->nullable();
            $table->rememberToken();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->foreignId('seller_id')->nullable()->after('status')->constrained('sellers')->nullOnDelete();
            $table->string('owner_name', 150)->nullable();
            $table->string('owner_phone', 40)->nullable();
            $table->string('owner_email', 190)->nullable();
            $table->string('province', 100)->nullable();
            $table->text('notes')->nullable();
            $table->string('review', 12)->nullable();   // website sign-ups: new, contacted, rejected; empty for clients added by staff
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->foreignId('plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('number', 30)->unique();
            $table->date('from_date');
            $table->date('to_date');
            $table->unsignedSmallInteger('months')->default(12);
            $table->json('lines')->nullable();              // [{label, quantity, price, amount}]
            $table->decimal('total', 14, 2);
            $table->string('status', 12)->default('unpaid')->index(); // unpaid, paid, cancelled
            $table->date('due_on')->nullable();
            $table->date('paid_on')->nullable();
            $table->string('note', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnUpdate()->restrictOnDelete();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->string('number', 30)->unique();
            $table->decimal('amount', 14, 2);                   // US dollars
            $table->string('method', 20);                       // cash, bank, hesabpay, hawala, other
            $table->string('reference', 120)->nullable();
            $table->date('paid_on');
            $table->unsignedSmallInteger('months')->default(0); // the subscription was extended by
            $table->string('note', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('seller_id')->nullable()->constrained('sellers')->nullOnDelete();
            $table->boolean('collected_by_seller')->default(false);
            $table->decimal('commission', 14, 2)->default(0);
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnUpdate()->restrictOnDelete();
            $table->index(['tenant_id', 'paid_on']);
        });

        Schema::create('seller_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('sellers')->restrictOnDelete();
            $table->string('number', 30)->unique();
            $table->string('direction', 3);                     // out: we paid him his commission; in: he handed us money he collected
            $table->decimal('amount', 14, 2);
            $table->string('method', 20);
            $table->string('reference', 120)->nullable();
            $table->date('paid_on');
            $table->string('note', 500)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('seller_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seller_id')->constrained('sellers')->cascadeOnDelete();
            $table->string('tenant_id');
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('method', 20);
            $table->string('reference', 120)->nullable();
            $table->date('paid_on');
            $table->string('note', 500)->nullable();
            $table->string('status', 12)->default('pending')->index(); // pending, confirmed, rejected
            $table->string('reason', 500)->nullable();
            $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnUpdate()->cascadeOnDelete();
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id')->nullable();            // empty: every client
            $table->string('title', 150);
            $table->text('body');
            $table->string('level', 10)->default('info');       // info, warning, danger
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnUpdate()->cascadeOnDelete();
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->string('number', 20)->unique();
            $table->string('subject', 200);
            $table->string('status', 12)->default('open')->index(); // open (waiting for us), answered (waiting for the client), closed
            $table->string('priority', 10)->default('normal');      // normal, urgent
            $table->string('opened_by', 150);
            $table->string('opened_email', 190)->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnUpdate()->cascadeOnDelete();
        });

        Schema::create('ticket_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('side', 10);                         // client, support
            $table->string('author', 150);
            $table->text('body');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('backups', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->string('file', 255);                        // under storage/app/backups
            $table->unsignedBigInteger('size')->default(0);
            $table->string('kind', 10)->default('auto');        // auto, manual, safety (taken before a restore)
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnUpdate()->cascadeOnDelete();
        });

        Schema::create('central_settings', function (Blueprint $table) {
            $table->string('key', 60)->primary();
            $table->text('value')->nullable();
        });

        Schema::create('admin_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tenant_id')->nullable()->index();
            $table->string('action', 40);
            $table->string('description', 500)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });

        // Payments recorded before this panel existed move to the new payments table.
        if (Schema::hasTable('subscription_payments')) {
            foreach (DB::table('subscription_payments as p')->join('subscriptions as s', 's.id', '=', 'p.subscription_id')->select('p.*', 's.tenant_id')->orderBy('p.id')->get() as $i => $p) {
                DB::table('payments')->insert([
                    'tenant_id' => $p->tenant_id, 'number' => 'P-'.str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                    'amount' => $p->amount, 'method' => $p->method ?: 'cash', 'paid_on' => substr((string) $p->paid_at, 0, 10),
                    'note' => $p->note, 'user_id' => $p->recorded_by, 'created_at' => $p->created_at, 'updated_at' => $p->updated_at,
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (['admin_logs', 'central_settings', 'backups', 'ticket_messages', 'tickets', 'announcements', 'seller_claims', 'seller_settlements', 'payments', 'invoices'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('seller_id');
            $table->dropColumn(['owner_name', 'owner_phone', 'owner_email', 'province', 'notes', 'review']);
        });
        Schema::dropIfExists('sellers');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('staff_role'));
    }
};
