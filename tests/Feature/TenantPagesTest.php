<?php

namespace Tests\Feature;

use App\Livewire\Tenant\Accounts\ExchangeForm;
use App\Livewire\Tenant\Accounts\Form;
use App\Livewire\Tenant\Accounts\Show;
use App\Livewire\Tenant\Dashboard;
use App\Livewire\Tenant\Entries\Create;
use App\Livewire\Tenant\Entries\Multi;
use App\Livewire\Tenant\Expenses;
use App\Livewire\Tenant\Hawalas\Index;
use App\Livewire\Tenant\Journal;
use App\Livewire\Tenant\Rates;
use App\Livewire\Tenant\Reports\BalanceSheet;
use App\Livewire\Tenant\Reports\Changes;
use App\Livewire\Tenant\Reports\ClosingBalances;
use App\Livewire\Tenant\Reports\Movement;
use App\Livewire\Tenant\Reports\UsdBalances;
use App\Livewire\Tenant\Settings\Company;
use App\Models\Account;
use App\Models\ClosingBalance;
use App\Models\Currency;
use App\Models\Exchange;
use App\Models\ExchangeRate;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Ledger\Posting;
use App\Services\Ledger\Statement;
use App\Support\Cal;
use App\Support\Countries;
use App\Support\Lookups;
use App\Support\WhatsApp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Feature\Concerns\UsesClient;
use Tests\TestCase;

/** Every client page answers for the owner, and the cashier is kept out of management pages. */
class TenantPagesTest extends TestCase
{
    use UsesClient;

    private string $base = 'http://phpunit_pages.localhost';

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeClient('phpunit_pages');
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $a = Account::create(['number' => 2, 'type' => 'customer', 'name' => 'Kamal', 'whatsapp' => '+93700000000']);
            $p = app(Posting::class);
            $p->entry($a, Currency::where('code', 'USD')->first(), '100', 'credit', true, 'first');
            $p->exchange($a, Currency::where('code', 'USD')->first(), '10', Currency::where('code', 'AFN')->first(), '700', 'account');
            $p->hawalaIn(Account::system(Account::CASH), Currency::where('code', 'USD')->first(), '50', '0', ['receiver_name' => 'Gul']);
        });
        auth()->forgetGuards();
    }

    protected function tearDown(): void
    {
        $this->dropClient();
        parent::tearDown();
    }

    private function as(string $email): static
    {
        $user = $this->client->run(fn () => User::where('email', $email)->first());

        return $this->actingAs($user);
    }

    public function test_guest_is_sent_to_login_and_can_sign_in(): void
    {
        $this->get($this->base.'/')->assertRedirect($this->base.'/login');
        $this->get($this->base.'/login')->assertOk()->assertSee('Test Sarafi');
        $this->post($this->base.'/login', ['email' => 'owner@test.af', 'password' => 'secret123'])->assertRedirect($this->base);
    }

    public function test_owner_sees_every_page(): void
    {
        $this->as('owner@test.af');
        $accountId = $this->client->run(fn () => Account::where('number', 2)->value('id'));
        $usd = $this->client->run(fn () => Currency::where('code', 'USD')->value('id'));
        foreach (['/', '/more', '/accounts', '/accounts/new', "/accounts/{$accountId}", "/accounts/{$accountId}/edit", '/entry', '/entry?mode=transfer',
            '/journal', '/exchanges', '/exchanges/new', '/hawalas', '/hawalas?tab=all', '/hawalas/new', '/expenses', '/reports', '/administration', '/reports/cash',
            '/reports/debtors', '/reports/creditors', '/reports/profit', '/notifications', '/profile', '/settings', '/settings/currencies', '/settings/grades',
            '/settings/users', '/settings/roles', '/settings/activity', '/manifest.webmanifest', '/lookup/accounts?q=Kam'] as $path) {
            $this->get($this->base.$path)->assertOk();
        }
        $this->get($this->base."/accounts/{$accountId}/statement.csv?c={$usd}")->assertOk()->assertDownload();
        $this->get($this->base.'/lookup/accounts?q=Kam')->assertJsonFragment(['name' => 'Kamal']);
    }

    /** Header buttons are drawn outside the page component: the script passes on only those inside [data-page-actions]. */
    public function test_header_buttons_are_marked_for_the_page_component(): void
    {
        $this->as('owner@test.af');
        $html = $this->get($this->base.'/settings/users')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<div data-page-actions[^>]*>\s*<button type="button" wire:click="edit"/', $html);
        $js = file_get_contents(resource_path('js/app.js'));
        $this->assertStringContainsString("closest('[data-page-actions] [wire\\\\:click]')", $js);
        foreach (['app', 'admin'] as $layout) {
            $this->assertStringContainsString('data-page-actions', file_get_contents(resource_path("views/layouts/{$layout}.blade.php")));
        }
    }

    public function test_account_lookup_finds_full_names_in_any_order_and_spelling(): void
    {
        $this->as('owner@test.af');
        $this->client->run(fn () => Account::create(['number' => 7001, 'name' => 'ولي محمد کريمي', 'type' => 'customer', 'is_active' => true]));
        foreach (['ولی محمد', 'محمد ولي', 'کریمی', 'كريمي', '7001'] as $q) {
            $this->get($this->base.'/lookup/accounts?q='.rawurlencode($q))->assertOk()->assertJsonFragment(['n' => 7001]);
        }
        $this->get($this->base.'/lookup/accounts?q='.rawurlencode('ولی احمد'))->assertOk()->assertJsonMissing(['n' => 7001]);
        $this->assertStringContainsString('encodeURIComponent(latinDigits(this.q).trim())', file_get_contents(resource_path('js/app.js')));
    }

    public function test_cashier_cannot_open_management_pages(): void
    {
        $this->as('cashier@test.af');
        $this->get($this->base.'/entry')->assertOk();
        foreach (['/settings', '/settings/users', '/settings/roles', '/reports/profit', '/administration'] as $path) {
            $this->get($this->base.$path)->assertForbidden();
        }
    }

    public function test_journal_shows_today_yesterday_and_the_difference(): void
    {
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $usd = Currency::where('code', 'USD')->first();
            $a = Account::where('number', 2)->first();
            app(Posting::class)->entry($a, $usd, '40', 'debit', true, 'yesterday', now()->subDay()->setTime(10, 0));
            Livewire::test(Journal::class)
                ->assertViewHas('days', function ($d) {
                    $usd = collect($d['rows'])->first(fn ($r) => $r['currency']->code === 'USD');

                    // today: 100 credit and 10 USD sold in an account exchange; yesterday: 40 debit
                    return $usd['today']['cr'] === '100.0000' && $usd['today']['dr'] === '10.0000'
                        && $usd['prev']['dr'] === '40.0000' && $usd['diff']['bal'] === '130.0000';
                });
        });
    }

    public function test_dashboard_filters_by_period_and_covers_every_currency(): void
    {
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $usd = Currency::where('code', 'USD')->first();
            $a = Account::where('number', 2)->first();
            app(Posting::class)->entry($a, $usd, '40', 'debit', true, 'older', now()->subDays(3)->setTime(10, 0));

            // the chart is never narrowed to one currency: every currency counts, valued in dollars
            $expected = function (string $col, $from) {
                $all = Currency::all()->keyBy('id');

                return DB::table('transaction_lines as l')->join('accounts as a', 'a.id', '=', 'l.account_id')->where('l.status', 'posted')->where('a.is_system', false)
                    ->whereIn('a.type', ['customer', 'saraf', 'bank'])->where('l.posted_at', '>=', $from)->selectRaw("l.currency_id, SUM(l.$col) v")->groupBy('l.currency_id')->get()
                    ->sum(fn ($r) => (float) $all[$r->currency_id]->toUsd((string) $r->v));
            };
            $week = now()->subDays(6)->startOfDay();
            $this->assertGreaterThan(100.0, $expected('credit', $week));   // the dollar credit and the afghani bought in the exchange

            Livewire::test(Dashboard::class)
                ->assertDontSee('wire:change="$set(\'currency\'', false)
                ->assertViewHas('days', fn ($d) => count($d) === 7)
                ->assertViewHas('totalCr', fn ($v) => abs($v - $expected('credit', $week)) < 0.01)
                ->assertViewHas('totalDr', fn ($v) => abs($v - $expected('debit', $week)) < 0.01)
                ->assertViewHas('topCreditors', fn ($t) => $t->isNotEmpty() && $t->first()->usd > 0)
                ->assertViewHas('owe', fn ($o) => $o['credit']['n'] >= 1)
                ->assertViewHas('positions', function ($p) {
                    $usd = $p->first(fn ($r) => $r['currency']->code === 'USD');

                    // 100 credit, less 10 sold and 40 withdrawn: a credit balance of 50
                    return $usd['net'] === '50.0000' && $p->contains(fn ($r) => $r['currency']->code === 'AFN' && $r['net'] === '700.0000');
                })
                ->assertSee(__('Final balance by currency'))
                ->assertSee(__('Credit and debit, day by day'))
                ->set('period', 'today')
                ->assertViewHas('days', fn ($d) => count($d) === 1)
                ->assertViewHas('totalDr', fn ($v) => abs($v - $expected('debit', now()->startOfDay())) < 0.01)
                ->assertViewHas('txCount', 2)         // an incoming hawala is not in the books until it is paid
                ->set('from', now()->subDays(400)->toDateString())
                ->assertSet('period', 'custom')
                ->assertViewHas('days', fn ($d) => count($d) <= 94);
        });
    }

    public function test_rates_dialog_in_the_top_bar_saves_changed_rates(): void
    {
        $this->as('owner@test.af')->get($this->base.'/')->assertOk()->assertSee(__('Rates'));
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $afn = Currency::where('code', 'AFN')->first();
            $before = ExchangeRate::count();

            Livewire::test(Rates::class)
                ->assertSee(__('Quick conversion'))->assertSet('rates.'.$afn->id, '')   // the dialog comes with the page and opens in the browser
                ->set('rates.'.$afn->id, '0')
                ->call('save')
                ->assertHasErrors('rates.'.$afn->id)
                ->set('rates.'.$afn->id, '71.25')
                ->call('save')
                ->assertHasNoErrors()
                ->assertSet('open', false);

            $this->assertSame('71.25000000', (string) $afn->fresh()->rate_to_usd);
            $this->assertSame($before + 1, ExchangeRate::count());   // only the changed currency gets a history line

            $this->actingAs(User::where('email', 'cashier@test.af')->first());
            Livewire::test(Rates::class)->assertSee('71.25')->call('save')->assertForbidden();
        });
    }

    public function test_transactions_page_lists_today_and_saves_from_dialogs(): void
    {
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $usd = Currency::where('code', 'USD')->first();
            $afn = Currency::where('code', 'AFN')->first();
            $a = Account::where('number', 2)->first();
            $b = Account::create(['number' => 3, 'type' => 'customer', 'name' => 'Nasir']);
            app(Posting::class)->entry($a, $usd, '40', 'debit', true, 'an older day', now()->subDay()->setTime(10, 0));

            Livewire::test(Create::class)
                ->assertViewHas('today', fn ($t) => $t->count() === 2 && $t->every(fn ($x) => $x->posted_at->isToday()))
                ->assertSee('first')->assertDontSee('an older day')
                ->assertSee('open-entry', false)->assertSee('id="entry-title"', false)->assertSee('id="multi-title"', false);

            // the dialog is a component of its own: its kind and currency are set in the browser and arrive with the save
            Livewire::test(\App\Livewire\Tenant\Entries\Form::class)
                ->assertSet('open', false)
                ->set('accountId', $a->id)->assertSet('balances.'.$usd->id, '50.0000')
                ->set('side', 'debit')->set('currencyId', $usd->id)->set('amount', '0')
                ->call('save')->assertHasErrors('amount')
                ->set('amount', '25')
                ->call('save')->assertHasNoErrors()->assertSet('open', false)->assertSet('amount', '')
                ->assertDispatched('entry-saved')->assertSet('balances.'.$usd->id, '25.0000')
                ->set('mode', 'transfer')->set('toAccountId', $b->id)->set('amount', '5')
                ->call('save', true)->assertHasNoErrors()->assertSet('open', true);
            $this->assertSame('5.0000', (string) Lookups::balances($b->fresh())[$usd->id]);
            Livewire::test(Create::class)->assertViewHas('today', fn ($t) => $t->count() === 4)
                ->dispatch('entry-saved', last: ['id' => 1, 'wa' => false, 'number' => 9, 'account' => $a->id, 'name' => 'Kamal', 'currency' => $usd->id])->assertSee(__('Print slip'));

            // multiple entries: a bad row saves nothing, then all rows are saved together and empty rows are skipped
            $before = Transaction::count();
            $row = fn ($account, $side, $amount, $currency, $description = '') => ['key' => uniqid(), 'account' => $account, 'side' => $side, 'amount' => $amount, 'currency' => $currency, 'description' => $description];
            $multi = Livewire::test(Multi::class)
                ->set('rows', [$row($a->id, 'credit', '1,500', $afn->id, 'row one'), $row($b->id, 'debit', '0', $usd->id), $row(null, 'credit', '', $usd->id)])
                ->call('save')->assertSet('rowErrors.1', __('Enter an amount greater than zero.'));
            $this->assertSame($before, Transaction::count());

            $multi->set('rows.1.amount', '70')->call('save')->assertSet('rowErrors', [])->assertSet('open', false)->assertSet('rows', [])->assertDispatched('entry-saved');
            $this->assertSame($before + 2, Transaction::count());
            $this->assertSame('-65.0000', bcsub((string) Lookups::balances($b->fresh())[$usd->id], '0', 4));
            $this->assertSame('row one', Transaction::query()->where('description', 'row one')->value('description'));

            // each row says for itself whether it goes through the till: only the cash row moves the cash
            $till = fn () => (string) (Lookups::balances(Account::system(Account::CASH)->fresh())[$usd->id] ?? '0');
            $cashBefore = $till();
            Livewire::test(Multi::class)->set('rows', [
                $row($a->id, 'credit', '40', $usd->id, 'with-cash-row') + ['cash' => true],
                $row($a->id, 'credit', '25', $usd->id, 'no-cash-row') + ['cash' => false],
            ])->call('save')->assertSet('rowErrors', []);
            $this->assertSame(0, bccomp(bcsub($till(), $cashBefore, 4), bccomp($till(), $cashBefore, 4) >= 0 ? '40' : '-40', 4));
            $cashLine = fn (string $d) => DB::table('transaction_lines as l')->join('transactions as t', 't.id', '=', 'l.transaction_id')
                ->where('t.description', $d)->where('l.account_id', Account::system(Account::CASH)->id)->exists();
            $this->assertTrue($cashLine('with-cash-row'));
            $this->assertFalse($cashLine('no-cash-row'));
        });
    }

    public function test_hawala_lists_start_on_today_and_filter_by_date_currency_and_saraf(): void
    {
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $usd = Currency::where('code', 'USD')->first();
            $afn = Currency::where('code', 'AFN')->first();
            $s1 = Account::create(['number' => 20, 'type' => 'saraf', 'name' => 'Saraf One']);
            $s2 = Account::create(['number' => 21, 'type' => 'saraf', 'name' => 'Saraf Two']);
            $p = app(Posting::class);
            $p->hawalaOut($s1, $usd, '300', '0', 'cash', null, ['receiver_name' => 'Today Out']);
            $p->hawalaOut($s2, $afn, '9000', '0', 'cash', null, ['receiver_name' => 'Old Out'], now()->subDays(5));
            $p->hawalaIn($s2, $usd, '80', '0', ['receiver_name' => 'Old Waiting'], now()->subDays(9));

            // pending: everything that waits, whatever its date (the set-up adds one more incoming hawala)
            Livewire::test(Index::class)
                ->assertSet('tab', 'pending')->assertSet('from', '')
                ->assertSee('Old Waiting')->assertSee('Gul')->assertDontSee('Today Out')
                // outgoing: today only, until the dates are changed
                ->call('show', 'out')->assertSet('from', now()->toDateString())
                ->assertSee('Today Out')->assertDontSee('Old Out')
                ->call('period', 'all')->assertSee('Old Out')
                ->set('currency', (string) $afn->id)->assertSee('Old Out')->assertDontSee('Today Out')
                ->set('currency', '')->set('saraf', (string) $s1->id)->assertSee('Today Out')->assertDontSee('Old Out')
                // all hawalas: today by default, both directions
                ->call('show', 'all')->call('clearFilters')->assertSee('Today Out')->assertDontSee('Old Waiting')
                ->set('from', now()->subDays(10)->toDateString())->assertSee('Old Waiting')->assertSee('Old Out');
        });
    }

    public function test_expenses_page_filters_and_saves_from_the_dialog(): void
    {
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $usd = Currency::where('code', 'USD')->first();
            $afn = Currency::where('code', 'AFN')->first();
            $general = Account::system(Account::GENERAL_EXPENSE);
            $rent = Account::create(['number' => 30, 'type' => 'expense', 'name' => 'Rent']);
            $p = app(Posting::class);
            $p->entry(Account::where('number', 2)->first(), $afn, '50000', 'credit', true);
            $p->expense($rent, $afn, '7000', 'shop rent');
            $p->expense($general, $usd, '20', 'tea last month', now()->subMonthNoOverflow()->startOfMonth()->addDays(2));

            $page = Livewire::test(Expenses::class)
                ->assertSee('shop rent')->assertDontSee('tea last month')
                ->assertViewHas('count', 1)
                ->set('period', 'last')->assertSee('tea last month')->assertDontSee('shop rent')
                ->set('period', 'month')->set('type', (string) $general->id)->assertDontSee('shop rent')
                ->set('type', '')->set('currency', (string) $afn->id)->assertSee('shop rent')
                ->set('currency', '')
                ->assertSee('id="expense-title"', false)->assertSet('showForm', false)
                ->set('expenseAccountId', $rent->id)->set('currencyId', $afn->id)->set('amount', '0')->set('description', 'paper')
                ->call('save')->assertHasErrors('amount')
                ->set('amount', '1,200')->call('save')->assertHasNoErrors()->assertSet('showForm', false)
                ->assertSee('paper')->assertViewHas('count', 2);

            $tx = Transaction::where('description', 'paper')->first();
            $this->assertSame('expense', $tx->type);
            $page->call('void', $tx->id)->assertDontSee('paper');
        });
    }

    public function test_account_movements_and_final_balances_in_dollars(): void
    {
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $usd = Currency::where('code', 'USD')->first();
            $afn = Currency::where('code', 'AFN')->first();
            $afn->update(['rate_to_usd' => '70']);
            $kamal = Account::where('number', 2)->first();           // set-up: +100 USD, then sold 10 USD for 700 AFN
            $nasir = Account::create(['number' => 3, 'type' => 'customer', 'name' => 'Nasir']);
            $p = app(Posting::class);
            $p->entry($nasir, $afn, '14000', 'debit', true, 'loan');   // owes 14,000 AFN = 200 USD
            $p->entry($nasir, $usd, '50', 'credit', true);             // and has 50 USD with us
            $p->entry($nasir, $usd, '30', 'credit', true, 'older', now()->subDays(10));

            // movements of today, one block per account in the order of the numbers, one row per currency
            $d = Movement::compute(['from' => now()->toDateString(), 'to' => now()->toDateString()]);
            $this->assertSame([3, 2], $d['accounts']->pluck('number')->map(fn ($n) => (int) $n)->all(), 'the account that moved the most money comes first');
            $n = $d['accounts'][0]['rows']->keyBy(fn ($r) => $r['currency']->code);
            $this->assertSame(['50.0000', '0.0000', '50.0000'], [$n['USD']['credit'], $n['USD']['debit'], $n['USD']['net']], 'the entry of ten days ago is outside the period');
            $this->assertSame(['0.0000', '14000.0000', '-14000.0000'], [$n['AFN']['credit'], $n['AFN']['debit'], $n['AFN']['net']]);
            $k = $d['accounts'][1]['rows']->keyBy(fn ($r) => $r['currency']->code);
            $this->assertSame(['100.0000', '10.0000'], [$k['USD']['credit'], $k['USD']['debit']]);
            $this->assertSame('150.0000', $d['totals']->first(fn ($t) => $t['currency']->code === 'USD')['credit']);

            Livewire::test(Movement::class)->assertSee('Nasir')->assertSee('Kamal')
                ->set('type', 'saraf')->assertDontSee('Nasir')
                ->set('type', '')->set('currency', (string) $afn->id)->assertSee('14,000')
                ->set('from', now()->subDays(10)->toDateString())->set('to', now()->subDays(10)->toDateString())->set('currency', '')->assertSee('Nasir')->assertDontSee('Kamal');

            // final balances: Nasir +80 USD and −14,000 AFN (200 USD) is 120 USD in debit; Kamal +90 USD and +700 AFN (10 USD) is 100 USD in credit
            $b = UsdBalances::compute([]);
            $byName = $b['accounts']->keyBy('name');
            $this->assertSame(['80.0000', '200.0000', '-120.0000'], [$byName['Nasir']['credit'], $byName['Nasir']['debit'], $byName['Nasir']['net']]);
            $this->assertSame('100.0000', $byName['Kamal']['net']);
            $this->assertSame(['100.0000', '120.0000', '-20.0000', 1, 1], [$b['credit'], $b['debit'], $b['net'], $b['creditors'], $b['debtors']]);
            $this->assertSame(['Nasir'], UsdBalances::compute(['side' => 'debit'])['accounts']->pluck('name')->all());

            Livewire::test(UsdBalances::class)->assertSee('Nasir')->assertSee('120')
                ->set('side', 'credit')->assertDontSee('Nasir')->assertSee('Kamal');
        });
        $this->as('owner@test.af');
        $this->get($this->base.'/reports/movement')->assertOk()->assertSee('/export/movement.pdf', false);
        $this->get($this->base.'/reports/balances-usd')->assertOk()->assertSee('/export/balances-usd.xlsx', false);
        $this->as('cashier@test.af');
        $this->get($this->base.'/export/movement.pdf')->assertForbidden();
    }

    public function test_journal_filters_search_page_length_and_filtered_exports(): void
    {
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $usd = Currency::where('code', 'USD')->first();
            $afn = Currency::where('code', 'AFN')->first();
            $kamal = Account::where('number', 2)->first();
            $nasir = Account::create(['number' => 3, 'type' => 'customer', 'name' => 'Nasir']);
            $p = app(Posting::class);
            $p->entry($nasir, $afn, '12345', 'credit', true, 'carpet money');
            $old = now()->subDays(20)->setTime(11, 0);
            $p->entry($nasir, $usd, '77', 'debit', true, 'old loan', $old);
            for ($i = 0; $i < 30; $i++) {
                $p->entry($kamal, $usd, '1', 'credit', true, 'small '.$i);
            }
            $names = fn (array $f) => Journal::filtered($f)->get()->map(fn ($t) => $t->description)->all();

            // the search looks in the description, the account name, the amount, the currency and the date
            $this->assertSame(['carpet money'], $names(['q' => 'carpet']));
            $this->assertEqualsCanonicalizing(['carpet money', 'old loan'], $names(['q' => 'Nasir']));
            $this->assertSame(['carpet money'], $names(['q' => '12,345']));
            $this->assertSame(['old loan'], $names(['q' => '77']));
            $this->assertContains('carpet money', $names(['q' => 'afn']));
            $this->assertNotContains('old loan', $names(['q' => 'afn']));
            $this->assertSame(['old loan'], $names(['q' => $old->toDateString()]));
            $this->assertSame(['old loan'], $names(['q' => Cal::format($old, false, 'shamsi')]));
            // the filters
            $this->assertEqualsCanonicalizing(['carpet money', 'old loan'], $names(['account' => $nasir->id]));
            $this->assertSame(['carpet money'], $names(['account' => $nasir->id, 'currency' => $afn->id]));
            $this->assertSame(['old loan'], $names(['type' => 'withdrawal', 'from' => $old->toDateString(), 'to' => $old->toDateString()]));

            Livewire::test(Journal::class)
                ->assertViewHas('txs', fn ($t) => $t->count() === 25 && $t->total() === 34)
                ->set('per', '50')->assertViewHas('txs', fn ($t) => $t->count() === 34)
                ->set('per', 'all')->assertViewHas('txs', fn ($t) => $t->count() === 34 && ! $t->hasPages())
                ->set('account', (string) $nasir->id)->assertViewHas('txs', fn ($t) => $t->total() === 2)->assertSee('old loan')
                ->set('currency', (string) $afn->id)->assertDontSee('old loan')->assertSee('carpet money')
                ->assertSee('account='.$nasir->id, false)
                ->call('clearFilters')->assertSet('account', '')->assertViewHas('txs', fn ($t) => $t->total() === 34)
                ->call('period', 'today')->assertViewHas('txs', fn ($t) => $t->total() === 33);
        });

        // the Excel file holds what the filters show, and nothing else
        $this->as('owner@test.af');
        $nasirId = $this->client->run(fn () => Account::where('number', 3)->value('id'));
        $xlsx = $this->get($this->base.'/export/journal.xlsx?account='.$nasirId)->assertOk()->streamedContent();
        $file = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($file, $xlsx);
        $zip = new \ZipArchive;
        $zip->open($file);
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml').$zip->getFromName('xl/sharedStrings.xml');
        $zip->close();
        unlink($file);
        $this->assertStringContainsString('carpet money', $sheet);
        $this->assertStringContainsString('old loan', $sheet);
        $this->assertStringNotContainsString('small 3', $sheet);
        $pdf = $this->get($this->base.'/export/journal.pdf?print=1&q=carpet')->assertOk()->getContent();
        $this->assertTrue(str_contains($pdf, '/JavaScript'), 'the paper opened by Print asks for the printer dialog');
        $this->assertFalse(str_contains($this->get($this->base.'/export/journal.pdf?q=carpet')->getContent(), '/JavaScript'));
        $this->get($this->base.'/journal')->assertOk()->assertSee('journal.pdf?print=1', false);
    }

    public function test_closing_balance_is_saved_from_the_dashboard_and_listed_in_reports(): void
    {
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $usd = Currency::where('code', 'USD')->first();
            Livewire::test(Dashboard::class)->assertSee('$wire.close('.$usd->id.')', false)->call('close', $usd->id);
            $c = ClosingBalance::query()->sole();
            $this->assertSame(['90.0000', '0.0000', '90.0000'], [(string) $c->credit, (string) $c->debit, (string) $c->balance]);   // +100 USD, then 10 USD sold

            // the figure stays as it was closed, whatever is posted afterwards
            app(Posting::class)->entry(Account::where('number', 2)->first(), $usd, '500', 'debit', true);
            Livewire::test(ClosingBalances::class)->assertSee('USD')->assertSee('90')
                ->set('from', now()->addDays(2)->toDateString())->assertViewHas('rows', fn ($r) => $r->total() === 0)
                ->set('from', '')->call('remove', $c->id)->assertViewHas('rows', fn ($r) => $r->total() === 0);
            Livewire::test(Dashboard::class)->call('close', $usd->id);

            $this->actingAs(User::where('email', 'cashier@test.af')->first());
            Livewire::test(Dashboard::class)->call('close', $usd->id)->assertForbidden();
        });
        $this->as('owner@test.af');
        $this->get($this->base.'/reports/closing-balances')->assertOk()->assertSee('USD');
        $this->assertStringStartsWith('%PDF', $this->get($this->base.'/export/closing-balances.pdf')->assertOk()->getContent());
        $this->assertStringStartsWith('PK', $this->get($this->base.'/export/closing-balances.xlsx')->assertOk()->streamedContent());
    }

    public function test_statement_lists_every_currency_with_its_own_running_balance(): void
    {
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $usd = Currency::where('code', 'USD')->first();
            $afn = Currency::where('code', 'AFN')->first();
            $afn->update(['rate_to_usd' => '70']);
            $n = Account::create(['number' => 3, 'type' => 'customer', 'name' => 'Nasir']);
            $p = app(Posting::class);
            $at = now()->subHours(5);
            $p->entry($n, $afn, '100', 'credit', true, 'line-alpha', $at->copy()->addMinutes(1));
            $p->entry($n, $usd, '50', 'credit', true, 'line-bravo', $at->copy()->addMinutes(2));
            $p->entry($n, $afn, '300', 'credit', true, 'line-charlie', $at->copy()->addMinutes(3));
            $p->entry($n, $usd, '20', 'debit', true, 'line-delta', $at->copy()->addMinutes(4));

            // all currencies: each line carries the balance of its own currency
            $all = app(Statement::class)->for($n, null);
            $this->assertSame([['line-alpha', '100.0000'], ['line-bravo', '50.0000'], ['line-charlie', '400.0000'], ['line-delta', '30.0000']], array_map(fn ($l) => [$l->description, $l->balance], $all['lines']));
            $this->assertSame(['400.0000', '30.0000'], [$all['currencies'][$afn->id]['closing'], $all['currencies'][$usd->id]['closing']]);
            // one currency: only its lines
            $one = app(Statement::class)->for($n, $usd->id);
            $this->assertSame(['line-bravo', 'line-delta'], array_map(fn ($l) => $l->description, $one['lines']));
            $this->assertSame('30.0000', $one['closing']);
            // an opening balance per currency when the period starts later
            $late = app(Statement::class)->for($n, null, $at->copy()->addMinutes(3)->subSeconds(10)->toDateTimeString());
            $this->assertSame(['100.0000', '50.0000'], [$late['currencies'][$afn->id]['opening'], $late['currencies'][$usd->id]['opening']]);

            // the page: summary with the final balance in dollars (400 AFN at 70 + 30 USD), and the filter
            Livewire::test(Show::class, ['account' => $n])
                ->assertSet('currency', null)->assertSee(['line-alpha', 'line-bravo', 'line-charlie', 'line-delta'])->assertSee(__('Final balance in dollars'))
                ->assertViewHas('usd', fn ($v) => bccomp($v, '35.7142', 4) === 0)
                ->assertSee('open-account-exchange', false)->assertDontSee('/entry?account=', false)
                ->set('currency', $usd->id)->assertSee('line-bravo')->assertDontSee('line-alpha')->assertDontSee('line-charlie');

            // the dialogs of the page: an entry tied to this account, and an exchange inside it
            Livewire::test(\App\Livewire\Tenant\Entries\Form::class, ['fixedAccount' => $n->id])
                ->assertSet('accountId', $n->id)->assertSet('open', false)
                ->set('side', 'credit')->set('currencyId', $usd->id)->set('amount', '10')->call('save')
                ->assertHasNoErrors()->assertSet('accountId', $n->id)->assertSet('open', false)->assertDispatched('entry-saved');
            Livewire::test(ExchangeForm::class, ['account' => $n])
                ->set('fromId', $usd->id)->set('toId', $afn->id)->set('fromAmount', '10')->set('toAmount', '')->call('save')->assertHasErrors('fromAmount')
                ->set('toAmount', '700')->set('rate', '70')->call('save')->assertHasNoErrors()->assertSet('open', false)->assertDispatched('entry-saved');
            $b = Lookups::balances($n->fresh());
            $this->assertSame(['30.0000', '1100.0000'], [$b[$usd->id], $b[$afn->id]], '30 + 10 credited − 10 exchanged; 400 + 700 received');
        });

        $this->as('owner@test.af');
        [$id, $usdId] = $this->client->run(fn () => [Account::where('number', 3)->value('id'), Currency::where('code', 'USD')->value('id')]);
        foreach (["/export/statement/{$id}.pdf", "/export/statement/{$id}.pdf?c={$usdId}"] as $path) {
            $this->assertStringStartsWith('%PDF', $this->get($this->base.$path)->assertOk()->getContent());
        }
        $xlsx = $this->get($this->base."/export/statement/{$id}.xlsx")->assertOk()->streamedContent();
        $file = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($file, $xlsx);
        $zip = new \ZipArchive;
        $zip->open($file);
        $styles = $zip->getFromName('xl/styles.xml');
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml').$zip->getFromName('xl/sharedStrings.xml');
        $zip->close();
        unlink($file);
        $this->assertStringContainsString('AFN', $styles, 'amounts carry their currency in the number format');
        $this->assertStringContainsString('line-charlie', $sheet);
        $this->assertStringContainsString(__('Final balance in dollars'), $sheet);
    }

    public function test_pdf_and_excel_files_slip_and_whatsapp(): void
    {
        $this->as('owner@test.af');
        [$accountId, $usd, $txId] = $this->client->run(fn () => [Account::where('number', 2)->value('id'), Currency::where('code', 'USD')->value('id'),
            Transaction::where('type', 'deposit')->value('id')]);
        foreach (["/export/statement/{$accountId}.pdf?c={$usd}", '/export/journal.pdf', "/export/creditors.pdf?c={$usd}", "/export/debtors.pdf?c={$usd}", '/export/creditors.pdf', '/export/cash.pdf', '/export/profit.pdf', '/export/movement.pdf', '/export/balances-usd.pdf', "/transactions/{$txId}/slip?pdf=1", "/transactions/{$txId}/slip?pdf=1&w=80"] as $path) {
            $r = $this->get($this->base.$path)->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $r->getContent());
        }
        foreach (["/export/statement/{$accountId}.xlsx?c={$usd}", '/export/journal.xlsx', "/export/creditors.xlsx?c={$usd}", '/export/creditors.xlsx', '/export/debtors.xlsx', '/export/cash.xlsx', '/export/profit.xlsx', '/export/movement.xlsx', '/export/balances-usd.xlsx'] as $path) {
            $this->assertStringStartsWith('PK', $this->get($this->base.$path)->assertOk()->streamedContent());
        }
        $this->get($this->base.'/export/journal.docx')->assertNotFound();
        $this->get($this->base."/transactions/{$txId}/slip")->assertOk()->assertSee('Kamal')->assertSee('100');
        $to = $this->get($this->base."/transactions/{$txId}/whatsapp")->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://wa.me/93700000000?text=', $to);
        $this->assertStringContainsString('Kamal', rawurldecode($to));
        $text = rawurldecode(substr($to, strpos($to, 'text=') + 5));
        foreach (['🔖 *'.__('Code').':* 2', '📄 *'.__('Transaction type').':* 🟢', '+*100 USD*', '📊 *'.__('Balance').':*', __('Thank you for choosing us!'), '📌'] as $part) {
            $this->assertStringContainsString($part, $text);
        }
        // an account without a number: the message itself comes back, and the page copies it
        $plain = $this->client->run(function () {
            $n = Account::create(['number' => 9, 'type' => 'saraf', 'name' => 'No Number']);
            $this->actingAs(User::where('email', 'owner@test.af')->first());

            return app(Posting::class)->entry($n, Currency::where('code', 'USD')->first(), '70', 'debit', true)->id;
        });
        $this->as('owner@test.af');
        $this->get($this->base."/transactions/{$plain}/whatsapp")->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')->assertSee('No Number')->assertSee('-*70 USD*', false);
        $this->get($this->base."/transactions/{$txId}/whatsapp?text=1")->assertOk()->assertSee('Kamal');
        $this->get($this->base.'/journal')->assertOk()->assertSee('data-wa="copy"', false)->assertSee('data-wa="send"', false);
        $this->get($this->base.'/administration')->assertOk()->assertDontSee(__('Ask Fida for help and read the answers; WhatsApp support.'));
        $this->get($this->base.'/reports')->assertOk()->assertDontSee(__('Every transaction, filtered by type, user or date; deleted ones too.'));
        $this->get($this->base.'/journal')->assertOk()->assertSee("/transactions/{$txId}/whatsapp", false)->assertSee("/transactions/{$txId}/slip", false);
        $this->get($this->base.'/reports/balances')->assertRedirect();
        $this->get($this->base.'/reports/creditors')->assertOk()->assertSee('Kamal');
        $this->get($this->base.'/reports/debtors')->assertOk()->assertDontSee('Kamal');

        $this->as('cashier@test.af');
        $this->get($this->base.'/export/profit.pdf')->assertForbidden();
    }

    public function test_whatsapp_numbers_are_normalised_with_the_country_code(): void
    {
        $this->assertSame('+93700111222', Countries::normalize('0700 111 222'));
        $this->assertSame('+971501234567', Countries::normalize('00971 50 123 4567'));
        $this->assertSame('+923001234567', Countries::normalize('+92 (300) 123-4567'));
        $this->assertNull(Countries::normalize(' '));
        $this->assertSame('ae', Countries::isoFor('+971 50 123'));
        $this->assertSame('93700111222', WhatsApp::number('0700111222'));
    }

    public function test_dates_show_in_the_calendar_the_user_chose(): void
    {
        $this->assertSame([1405, 9, 25], Cal::toShamsi(2026, 12, 16));
        $this->assertSame([1405, 1, 1], Cal::toShamsi(2026, 3, 21));
        $this->assertSame([1403, 12, 30], Cal::toShamsi(2025, 3, 20));
        $this->assertSame([1448, 7, 6], Cal::toQamari(2026, 12, 16));
        $this->assertSame('1405-09-25 14:30', Cal::format('2026-12-16 14:30:00', true, 'shamsi'));

        $this->as('owner@test.af');
        Cal::forget();
        $today = now();
        $this->get($this->base.'/journal')->assertOk()->assertSee($today->format('Y-m-d'))->assertSee("dateRange('gregorian'", false);
        $this->get($this->base.'/calendar/shamsi')->assertRedirect();
        $this->get($this->base.'/calendar/martian')->assertNotFound();
        Cal::forget();
        auth()->forgetGuards();
        $this->as('owner@test.af');
        $shamsi = Cal::format($today, false, 'shamsi');
        $this->get($this->base.'/journal')->assertOk()->assertSee($shamsi)->assertSee("dateRange('shamsi'", false)->assertDontSee('type="date"', false);
        $this->get($this->base.'/entry?side=credit')->assertOk()->assertSee("datePick('shamsi'", false)->assertDontSee('datetime-local', false);
        Cal::forget();
    }

    public function test_the_menu_has_one_line_per_group_and_tabs_on_the_page(): void
    {
        $this->as('owner@test.af');
        // the journal is its own page; Transactions is one menu line, its forms open from buttons on the page
        $this->get($this->base.'/journal')->assertOk()->assertDontSee('tabs tabs-bar', false)->assertDontSee('menu-sublink', false);
        $this->get($this->base.'/entry')->assertOk()->assertDontSee('tabs tabs-bar', false)->assertSee(__('Multiple entries'))->assertSee(__("Today's transactions"))->assertSee('open-multi', false);
        $this->get($this->base.'/entry?side=debit')->assertOk()->assertSee('id="entry-title"', false);
        $this->get($this->base.'/settings/users')->assertOk()->assertSee('tabs tabs-bar', false)->assertSee(__('Roles & permissions'));
        $this->get($this->base.'/')->assertOk()->assertDontSee('tabs tabs-bar', false);
    }

    public function test_hub_pages_show_only_the_cards_the_user_may_open(): void
    {
        $this->as('owner@test.af');
        $this->get($this->base.'/reports')->assertOk()->assertSee(__('Profit & loss'))->assertSee(__('Debtors'))->assertSee(__('Creditors'));
        $this->get($this->base.'/administration')->assertOk()->assertSee(__('Roles & permissions'))->assertSee(__('Currencies & rates'));
        $this->get($this->base.'/')->assertSee(route('administration', [], false), false);

        $this->as('cashier@test.af');
        $page = $this->get($this->base.'/');
        $page->assertOk()->assertDontSee('/administration"', false);
        if ($this->client->run(fn () => User::where('email', 'cashier@test.af')->first()->can('reports.view'))) {
            $this->get($this->base.'/reports')->assertOk()->assertDontSee(__('Profit & loss'));
        }
    }

    public function test_expired_subscription_is_blocked(): void
    {
        Subscription::where('tenant_id', 'phpunit_pages')->update(['ends_at' => now()->subDay()]);
        Cache::forget('tenant:phpunit_pages:subscription');
        $this->as('owner@test.af');
        $this->get($this->base.'/')->assertRedirect($this->base.'/subscription-expired');
        $this->get($this->base.'/subscription-expired')->assertOk();
    }

    public function test_an_account_is_saved_with_one_whatsapp_number_and_no_grade(): void
    {
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            Livewire::test(Form::class)
                ->assertDontSee(__('Grade'))
                ->set('name', 'Gul Agha')->set('whatsapp', '+93 700 111 222')
                ->call('save')->assertHasNoErrors();
            $a = Account::where('name', 'Gul Agha')->first();
            $this->assertSame('+93700111222', $a->whatsapp);
            $this->assertSame('+93700111222', $a->phone);
            $this->assertNull($a->grade_id);
        });
    }

    public function test_company_settings_keep_logo_phones_email_and_address(): void
    {
        Storage::fake('local');
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $png = UploadedFile::fake()->image('logo.png', 900, 600);
            Livewire::test(Company::class)
                ->set('logo', $png)->assertHasNoErrors()
                ->set('phones', ['+93 700 000 001', ''])->call('addPhone')->set('phones.2', '+93 700 000 002')
                ->set('company_email', 'info@sarafi.af')->set('company_address', 'Sarai Shahzada, Kabul')
                ->call('save')->assertHasNoErrors();

            $this->assertSame(['+93 700 000 001', '+93 700 000 002'], Setting::list('company_phones'));
            $this->assertSame('info@sarafi.af', Setting::get('company_email'));
            $this->assertNotNull(Setting::get('logo_version'));
            [$w, $h] = getimagesizefromstring(Storage::disk('local')->get('branding/logo.png'));
            $this->assertSame([512, 341], [$w, $h]);
        });
        $this->get($this->base.'/brand/logo.png')->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_deleted_and_updated_entries_have_reports_and_an_audit_log(): void
    {
        [$txId, $exId] = $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $p = app(Posting::class);
            $usd = Currency::where('code', 'USD')->first();
            $a = Account::where('name', 'Kamal')->first();
            $tx = $p->entry($a, $usd, '33', 'debit', true, 'wrong-amount-line');
            $p->editEntry($tx, $a, $usd, '35', 'debit', true, 'right-amount-line', now());
            $gone = $p->entry($a, $usd, '7', 'credit', true, 'mistake-line');
            $p->void($gone, 'typed twice');
            // deleting the transaction of an exchange takes the exchange with it
            $ex = DB::table('exchanges')->first();
            $p->void(Transaction::query()->where('reference_type', Exchange::class)->where('reference_id', $ex->id)->firstOrFail(), 'bad rate');

            return [$gone->id, $ex->id];
        });
        $this->client->run(fn () => $this->assertSame('voided', (string) DB::table('exchanges')->where('id', $exId)->value('status')));
        auth()->forgetGuards();
        $this->as('owner@test.af');
        $this->get($this->base.'/reports/deleted')->assertOk()->assertSee('mistake-line')->assertSee('typed twice')->assertDontSee('wrong-amount-line');
        $this->get($this->base.'/reports/updated')->assertOk()->assertSee('wrong-amount-line')->assertSee('right-amount-line')->assertDontSee('mistake-line');
        $this->get($this->base.'/settings/activity')->assertOk()->assertSee(__('Audit log'))->assertSee(__('log.voided'))->assertSee('Kamal');
        $this->get($this->base.'/reports')->assertOk()->assertSee(__('Deleted entries'))->assertSee(__('Updated entries'));

        // put the deleted entry back from the report
        Livewire::test(Changes::class, ['kind' => 'deleted'])->call('restore', $txId);
        $this->client->run(fn () => $this->assertSame(Transaction::POSTED, Transaction::find($txId)->status));
    }

    public function test_accounts_show_a_column_per_currency_and_can_be_deleted_safely(): void
    {
        $ids = $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $empty = Account::create(['number' => 30, 'type' => 'customer', 'name' => 'Unused-Person']);
            $settled = Account::create(['number' => 31, 'type' => 'customer', 'name' => 'Settled-Person']);
            $p = app(Posting::class);
            $usd = Currency::where('code', 'USD')->first();
            $p->entry($settled, $usd, '20', 'credit', true, 'in');
            $p->entry($settled, $usd, '20', 'debit', true, 'out');

            return ['empty' => $empty->id, 'settled' => $settled->id, 'kamal' => Account::where('name', 'Kamal')->value('id'), 'cash' => Account::system(Account::CASH)->id, 'walk' => Account::system(Account::WALK_IN)->id];
        });
        auth()->forgetGuards();
        $this->as('owner@test.af');
        $this->get($this->base.'/accounts')->assertOk()->assertSee('Kamal')->assertSee('act-del', false)->assertSee('>USD</th>', false)->assertSee('>AFN</th>', false);

        $c = Livewire::test(\App\Livewire\Tenant\Accounts\Index::class);
        foreach (['cash', 'walk', 'kamal', 'settled', 'empty'] as $k) {
            $c->call('delete', $ids[$k]);
        }
        $this->client->run(function () use ($ids) {
            $this->assertNotNull(Account::find($ids['cash']));
            $this->assertNotNull(Account::find($ids['walk']));
            $this->assertTrue((bool) Account::find($ids['kamal'])->is_active);      // has a balance: refused
            $this->assertFalse((bool) Account::find($ids['settled'])->is_active);   // history, zero balance: closed
            $this->assertNull(Account::find($ids['empty']));                        // never used: removed
        });
    }

    public function test_a_client_downloads_a_backup_of_its_own_database_only(): void
    {
        $this->as('owner@test.af');
        $this->get($this->base.'/administration')->assertOk()->assertSee(__('Download backup'))->assertSee('/backup/download', false);
        $r = $this->get($this->base.'/backup/download')->assertOk();
        $file = $r->baseResponse->getFile()->getPathname();
        $sql = gzdecode(file_get_contents($file));
        $this->assertStringContainsString('CREATE TABLE `transactions`', $sql);
        $this->assertStringContainsString('Kamal', $sql);
        $this->assertStringNotContainsString('CREATE TABLE `tenants`', $sql);
        @unlink($file);
    }

    public function test_commissions_have_a_report(): void
    {
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $saraf = Account::create(['number' => 40, 'type' => 'saraf', 'name' => 'Herat-Saraf']);
            app(Posting::class)->hawalaOut($saraf, Currency::where('code', 'USD')->first(), '1000', '12.5', 'cash', null, ['sender_name' => 'Sender-One', 'receiver_name' => 'Receiver-One']);
        });
        auth()->forgetGuards();
        $this->as('owner@test.af');
        $this->get($this->base.'/reports/commissions')->assertOk()->assertSee('Herat-Saraf')->assertSee('12.5')->assertSee('Sender-One')->assertSee(__('Commission by saraf'));
        $this->get($this->base.'/reports/commissions?direction=in')->assertOk()->assertDontSee('Sender-One');
        $this->get($this->base.'/export/commissions.xlsx')->assertOk();
        $this->assertStringStartsWith('%PDF', $this->get($this->base.'/export/commissions.pdf')->assertOk()->getContent());
        $this->get($this->base.'/reports')->assertOk()->assertSee(__('Commissions'));
    }

    public function test_paid_incoming_hawalas_have_their_own_tab(): void
    {
        $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $p = app(Posting::class);
            $h = $p->hawalaIn(Account::system(Account::CASH), Currency::where('code', 'USD')->first(), '80', '0', ['receiver_name' => 'Paid-Receiver']);
            $p->payHawala($h);
        });
        auth()->forgetGuards();
        $this->as('owner@test.af');
        // Gul's hawala is still waiting, so only the paid one is listed
        $this->get($this->base.'/hawalas?tab=in')->assertOk()->assertSee(__('Received hawalas'))->assertSee('Paid-Receiver')->assertDontSee('Gul');
    }

    public function test_the_balance_sheet_is_laid_out_like_the_old_system(): void
    {
        $d = $this->client->run(function () {
            $this->actingAs(User::where('email', 'owner@test.af')->first());
            $sheet = fn (?string $date = null) => BalanceSheet::compute($date);
            $col = fn (array $s, string $code) => collect($s['columns'])->firstWhere('code', $code);
            $now = $sheet();
            // the same sheet worked out from the lines for today agrees with the running totals
            $this->assertSame(0, bccomp($now['final'], $sheet(now()->toDateString())['final'], 2));
            $this->assertSame([], $sheet('2001-01-01')['columns']);
            // total = accounts + unpaid hawalas - cash, in every currency; the final figure is the totals in dollars
            $final = '0';
            foreach ($now['columns'] as $c) {
                $this->assertSame(0, bccomp($c['total'], bcsub(bcadd($c['accounts'], $c['pending'], 4), $c['cash'], 4), 4));
                $final = bcadd($final, $c['usd'], 4);
            }
            $this->assertSame(0, bccomp($final, $now['final'], 2));

            $p = app(Posting::class);
            $usd = Currency::where('code', 'USD')->first();
            $before = $col($now, 'USD');
            // a customer leaves 5,000 dollars in cash: accounts and cash both go up, the total stays
            $p->entry(Account::where('name', 'Kamal')->first(), $usd, '5000', 'credit', true, 'deposit');
            $a = $col($sheet(), 'USD');
            $this->assertSame(0, bccomp(bcadd($before['accounts'], '5000', 4), $a['accounts'], 2));
            $this->assertSame(0, bccomp(bcadd($before['cash'], '5000', 4), $a['cash'], 2));
            $this->assertSame(0, bccomp($before['total'], $a['total'], 2));
            // an incoming hawala that is not paid yet is counted on its own line
            $p->hawalaIn(Account::system(Account::CASH), $usd, '700', '0', ['receiver_name' => 'Waiting']);
            $b = $col($sheet(), 'USD');
            $this->assertSame(0, bccomp(bcadd($a['pending'], '700', 4), $b['pending'], 2));
            $this->assertSame(0, bccomp(bcadd($a['total'], '700', 4), $b['total'], 2));

            return $sheet();
        });
        auth()->forgetGuards();
        $this->as('owner@test.af');
        $this->get($this->base.'/reports/balance-sheet')->assertOk()
            ->assertSeeInOrder([__('Balance of the accounts'), __('Unpaid hawalas'), __('Cash in the till'), __('Total of the account'), __('Rate'), __('In dollars'), __('Final balance in dollars')])
            ->assertSee(money($d['final']))->assertSee('x-model="c.rate"', false);
        $this->get($this->base.'/reports')->assertOk()->assertSee(__('Balance sheet'));
        $this->get($this->base.'/export/balance-sheet.xlsx')->assertOk();
        $this->assertStringStartsWith('%PDF', $this->get($this->base.'/export/balance-sheet.pdf')->assertOk()->getContent());
    }
}
