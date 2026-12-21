<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Currency;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Ledger\Ledger;
use App\Services\Ledger\Posting;
use App\Support\Lookups;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Concerns\UsesClient;
use Tests\TestCase;

/** Every money operation of the app: balances, cash, notifications, voids and edits. */
class PostingTest extends TestCase
{
    use UsesClient;

    private Posting $posting;

    private Currency $usd;

    private Currency $afn;

    private Account $kamal;

    private Account $saraf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeClient('phpunit_ops');
        tenancy()->initialize($this->client);
        $this->posting = app(Posting::class);
        $this->usd = Currency::where('code', 'USD')->first();
        $this->afn = Currency::where('code', 'AFN')->first();
        $this->afn->update(['rate_to_usd' => '70']);
        $this->kamal = Account::create(['number' => 2, 'type' => 'customer', 'name' => 'Kamal']);
        $this->saraf = Account::create(['number' => 3, 'type' => 'saraf', 'name' => 'Dubai Saraf']);
        $this->actingAs(User::where('email', 'cashier@test.af')->first());
    }

    protected function tearDown(): void
    {
        $this->dropClient();
        parent::tearDown();
    }

    private function bal(Account $a, Currency $c): string
    {
        return bcadd(Lookups::balances($a->fresh())[$c->id] ?? '0', '0', 4);
    }

    private function cash(Currency $c): string
    {
        return bcadd(Lookups::cash()[$c->id] ?? '0', '0', 4);
    }

    private function assertLedgerBalanced(): void
    {
        $this->assertSame([], app(Ledger::class)->rebuildBalances(), 'balance cache differs from lines');
        foreach (DB::select("SELECT currency_id, SUM(debit) - SUM(credit) d FROM transaction_lines WHERE status = 'posted' GROUP BY currency_id") as $r) {
            $this->assertSame(0, bccomp((string) $r->d, '0', 4), "currency {$r->currency_id} does not balance");
        }
    }

    public function test_credit_and_debit_entries_with_and_without_cash(): void
    {
        $this->posting->entry($this->kamal, $this->afn, '12500', 'credit', true, 'by hand of Ahmad');
        $this->posting->entry($this->kamal, $this->afn, '2500.5', 'debit', true);
        $this->posting->entry($this->kamal, $this->usd, '100', 'debit', false);

        $this->assertSame('9999.5000', $this->bal($this->kamal, $this->afn));
        $this->assertSame('-100.0000', $this->bal($this->kamal, $this->usd));
        $this->assertSame('9999.5000', $this->cash($this->afn));
        $this->assertSame('0.0000', $this->cash($this->usd), 'a non-cash entry must not move the till');
        $this->assertLedgerBalanced();

        // The owner is told; the cashier who did it is not.
        $owner = User::where('email', 'owner@test.af')->first();
        $this->assertSame(3, $owner->notifications()->count());
        $this->assertSame(0, auth()->user()->notifications()->count());
    }

    public function test_transfer_moves_balance_between_accounts(): void
    {
        $this->posting->transfer($this->kamal, $this->saraf, $this->usd, '250');
        $this->assertSame('-250.0000', $this->bal($this->kamal, $this->usd));
        $this->assertSame('250.0000', $this->bal($this->saraf, $this->usd));
        $this->assertSame('0.0000', $this->cash($this->usd));
        $this->assertLedgerBalanced();
    }

    public function test_cash_exchange_moves_the_till_and_records_profit(): void
    {
        // Customer gives 100 USD, gets 6,950 AFN; at 70 AFN/USD we keep 50 AFN ≈ 0.7143 USD.
        $ex = $this->posting->exchange(null, $this->usd, '100', $this->afn, '6950', 'cash', '69.5');
        $this->assertSame('100.0000', $this->cash($this->usd));
        $this->assertSame('-6950.0000', $this->cash($this->afn));
        $this->assertSame('0.7143', (string) $ex->profit_usd);
        $this->assertLedgerBalanced();

        $tx = $ex->transactions()->first();
        $this->assertSame(['in' => '100.0000', 'in_currency' => 'USD', 'out' => '6950.0000', 'out_currency' => 'AFN'], $tx->summary()['pair']);
    }

    public function test_account_exchange_moves_customer_balances(): void
    {
        $this->posting->exchange($this->kamal, $this->usd, '100', $this->afn, '7000', 'account');
        $this->assertSame('-100.0000', $this->bal($this->kamal, $this->usd));
        $this->assertSame('7000.0000', $this->bal($this->kamal, $this->afn));
        $this->assertSame('0.0000', $this->cash($this->usd));
        $this->assertLedgerBalanced();
    }

    public function test_outgoing_hawala_with_commission_and_cancel(): void
    {
        $h = $this->posting->hawalaOut($this->saraf, $this->usd, '1000', '10', 'cash', null, ['receiver_name' => 'Gul']);
        $this->assertSame('1010.0000', $this->cash($this->usd));
        $this->assertSame('1000.0000', $this->bal($this->saraf, $this->usd), 'we owe the partner who pays it out');
        $this->assertSame('10.0000', $this->bal(Account::system(Account::COMMISSION_INCOME), $this->usd));
        $this->assertSame('paid', $h->status, 'an outgoing hawala is approved as it is saved');
        $this->assertNotNull($h->paid_at);

        $this->posting->cancelHawala($h);
        $this->assertSame('cancelled', $h->fresh()->status);
        $this->assertSame('0.0000', $this->cash($this->usd));
        $this->assertLedgerBalanced();
    }

    public function test_incoming_hawala_waits_then_is_paid_to_an_account(): void
    {
        $h = $this->posting->hawalaIn($this->saraf, $this->usd, '500', '5', ['receiver_name' => 'Kamal', 'number' => '7781']);
        $this->assertSame('0.0000', $this->bal($this->saraf, $this->usd), 'nothing moves while pending');
        $this->assertSame(1, User::where('email', 'owner@test.af')->first()->notifications()->where('data->event', 'hawala_pending')->count());

        $this->posting->payHawala($h, 'account', $this->kamal);
        $this->assertSame('paid', $h->fresh()->status);
        $this->assertSame('-505.0000', $this->bal($this->saraf, $this->usd));
        $this->assertSame('500.0000', $this->bal($this->kamal, $this->usd));
        $this->assertSame('5.0000', $this->bal(Account::system(Account::COMMISSION_INCOME), $this->usd));
        $this->assertLedgerBalanced();

        $this->expectException(\InvalidArgumentException::class);
        $this->posting->payHawala($h->fresh());
    }

    public function test_expense_is_paid_from_cash(): void
    {
        $this->posting->expense(Account::system(Account::GENERAL_EXPENSE), $this->afn, '1500', 'rent');
        $this->assertSame('-1500.0000', $this->cash($this->afn));
        $this->assertSame('1500.0000', $this->bal(Account::system(Account::GENERAL_EXPENSE), $this->afn));
        $this->assertLedgerBalanced();
    }

    public function test_void_restore_and_edit(): void
    {
        $tx = $this->posting->entry($this->kamal, $this->usd, '300', 'credit', true);
        $this->posting->void($tx, 'typo');
        $this->assertSame('0.0000', $this->bal($this->kamal, $this->usd));
        $this->posting->restore($tx->fresh());
        $this->assertSame('300.0000', $this->bal($this->kamal, $this->usd));

        $new = $this->posting->editEntry($tx->fresh(), $this->kamal, $this->usd, '350', 'credit', false, 'corrected', now());
        $this->assertSame('350.0000', $this->bal($this->kamal, $this->usd));
        $this->assertSame('0.0000', $this->cash($this->usd), 'edited to not go through the till');
        $this->assertSame(Transaction::VOIDED, $tx->fresh()->status);
        $this->assertStringStartsWith('edited', $tx->fresh()->void_reason);
        $this->assertNotSame($tx->number, $new->number);
        $this->assertLedgerBalanced();

        $owner = User::where('email', 'owner@test.af')->first();
        $this->assertSame(1, $owner->notifications()->where('data->event', 'edited')->count());
        $this->assertSame(1, $owner->notifications()->where('data->event', 'voided')->count());
    }

    public function test_bad_amounts_are_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->posting->entry($this->kamal, $this->usd, '0', 'credit', true);
    }

    public function test_switched_off_notifications_are_not_sent(): void
    {
        $owner = User::where('email', 'owner@test.af')->first();
        $owner->update(['notify_prefs' => ['created' => false]]);
        $this->posting->entry($this->kamal, $this->usd, '1', 'credit', true);
        $this->assertSame(0, $owner->notifications()->count());
    }
}
