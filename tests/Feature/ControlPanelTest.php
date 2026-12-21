<?php

namespace Tests\Feature;

use App\Livewire\Admin\ClientShow;
use App\Livewire\Admin\Sellers;
use App\Livewire\Reseller\Home as ResellerHome;
use App\Livewire\Tenant\Support;
use App\Models\Account;
use App\Models\Central\AdminLog;
use App\Models\Central\Announcement;
use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use App\Models\Central\Seller;
use App\Models\Central\SellerClaim;
use App\Models\Central\Ticket;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Central\Billing;
use App\Support\Central\Staff;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\Feature\Concerns\UsesClient;
use Tests\TestCase;

/** The control panel: every page for the owner, roles, billing that extends subscriptions, resellers, support, suspension. */
class ControlPanelTest extends TestCase
{
    use UsesClient;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeClient('phpunit_cp');
        $this->owner = User::query()->updateOrCreate(['email' => 'boss@fida.af'], ['name' => 'Boss', 'password' => 'secret123', 'is_active' => true]);
        $this->owner->forceFill(['staff_role' => 'owner'])->save();
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        SellerClaim::query()->where('tenant_id', 'phpunit_cp')->delete();
        Payment::query()->where('tenant_id', 'phpunit_cp')->delete();
        Invoice::query()->where('tenant_id', 'phpunit_cp')->delete();
        $this->dropClient();
        Seller::query()->where('email', 'seller@test.af')->delete();
        User::query()->whereIn('email', ['boss@fida.af', 'help@fida.af'])->delete();
        Announcement::query()->where('title', 'New feature')->delete();
        parent::tearDown();
    }

    public function test_owner_opens_every_page(): void
    {
        $this->actingAs($this->owner);
        $inv = app(Billing::class)->invoice($this->client, null, 12, '300.00');
        $pay = app(Billing::class)->pay($this->client, '300.00', 'cash', now()->toDateString(), $inv->id);
        $seller = Seller::query()->create(['name' => 'Ahmad', 'email' => 'seller@test.af', 'commission_type' => 'percent', 'commission_value' => 20]);
        foreach (['/admin', '/admin/clients', '/admin/clients/phpunit_cp', '/admin/clients/phpunit_cp?tab=billing', '/admin/clients/phpunit_cp?tab=system',
            '/admin/clients/phpunit_cp?tab=support', '/admin/clients-new', '/admin/sign-ups', '/admin/invoices', '/admin/payments', '/admin/subscriptions',
            '/admin/renewals', '/admin/plans', '/admin/resellers', '/admin/resellers/'.$seller->id, '/admin/income', '/admin/announcements', '/admin/tickets',
            '/admin/backups', '/admin/health', '/admin/logs', '/admin/staff', '/admin/settings',
            '/admin/invoices/'.$inv->id.'/print', '/admin/payments/'.$pay->id.'/receipt'] as $path) {
            $this->get('http://localhost'.$path)->assertOk();
        }
    }

    public function test_roles_limit_the_panel(): void
    {
        $support = User::query()->create(['name' => 'Help', 'email' => 'help@fida.af', 'password' => 'secret123', 'is_active' => true]);
        $support->forceFill(['staff_role' => 'support'])->save();
        $this->actingAs($support);
        $this->get('http://localhost/admin/tickets')->assertOk();
        foreach (['/admin/payments', '/admin/staff', '/admin/settings', '/admin/resellers', '/admin/income'] as $path) {
            $this->get('http://localhost'.$path)->assertForbidden();
        }
        $this->get('http://localhost/admin')->assertOk()->assertDontSee(route('admin.payments'), false);
    }

    public function test_paying_an_invoice_extends_the_subscription_and_pays_the_reseller(): void
    {
        $this->actingAs($this->owner);
        $plan = Plan::query()->create(['name' => 'Standard', 'price' => 300, 'period' => 'year']);
        $seller = Seller::query()->create(['name' => 'Ahmad', 'email' => 'seller@test.af', 'commission_type' => 'percent', 'commission_value' => 20, 'password' => 'secret123']);
        $this->client->forceFill(['seller_id' => $seller->id])->save();
        $end = $this->client->subscription->ends_at->copy();

        Livewire::test(ClientShow::class, ['tenant' => $this->client])
            ->set('invPlan', (string) $plan->id)->call('createInvoice')->assertHasNoErrors()
            ->set('payMethod', 'bank')->call('recordPayment')->assertHasNoErrors();

        $inv = Invoice::query()->where('tenant_id', 'phpunit_cp')->sole();
        $this->assertSame('paid', $inv->status);
        $this->assertSame('300.00', (string) $inv->total);
        $p = Payment::query()->where('tenant_id', 'phpunit_cp')->sole();
        $this->assertSame('60.00', (string) $p->commission);
        $this->assertSame($end->copy()->addYear()->subDay()->toDateString(), $this->client->fresh()->subscription->ends_at->toDateString());
        $this->assertSame('60.00', $seller->account()['balance']);

        // the reseller reports money he took; staff confirm it
        $this->actingAs($seller, 'seller');
        Livewire::test(ResellerHome::class)->set('tenantId', 'phpunit_cp')->set('amount', '100')->call('claim')->assertHasNoErrors();
        $this->actingAs($this->owner);
        Livewire::test(Sellers::class)->call('confirm', SellerClaim::query()->sole()->id);
        $this->assertSame('confirmed', SellerClaim::query()->sole()->status);
        // earned 60 + 20; holds 100 of ours → he owes us 20
        $this->assertSame('-20.00', $seller->fresh()->account()['balance']);

        app(Billing::class)->cancel($p->fresh());
        $this->assertSame('unpaid', $inv->fresh()->status);
    }

    public function test_client_asks_for_help_and_sees_announcements_and_suspension(): void
    {
        Announcement::query()->create(['title' => 'New feature', 'body' => 'Hawala reports are here', 'level' => 'info']);
        $owner = $this->client->run(fn () => User::where('email', 'owner@test.af')->first());
        $this->actingAs($owner);
        $this->get('http://phpunit_cp.localhost/')->assertOk()->assertSee('New feature');

        $this->client->run(fn () => Livewire::test(Support::class)->set('subject', 'Printer')->set('body', 'It does not print')->call('create')->assertHasNoErrors());
        $t = Ticket::query()->where('tenant_id', 'phpunit_cp')->sole();
        $this->assertSame('open', $t->status);
        $this->actingAs($this->owner);
        $this->get('http://localhost/admin/tickets/'.$t->id)->assertOk()->assertSee('It does not print');

        $this->client->forceFill(['status' => 'suspended'])->save();
        Cache::forget('tenant:phpunit_cp:status');
        tenancy()->end(); // the next request finds the client afresh, as a real request does
        $this->actingAs($owner);
        $this->get('http://phpunit_cp.localhost/')->assertRedirect('http://phpunit_cp.localhost/subscription-expired');
        $this->get('http://phpunit_cp.localhost/support')->assertOk();
    }

    public function test_demo_data_is_posted_through_the_ledger(): void
    {
        $this->artisan('atlas:demo', ['tenant' => 'phpunit_cp', '--days' => 6])->assertSuccessful();
        $this->client->run(function () {
            $this->assertGreaterThan(40, Account::query()->where('is_system', false)->count());
            $this->assertGreaterThan(20, DB::table('transactions')->count());
            $off = DB::select('SELECT b.account_id FROM account_balances b LEFT JOIN (SELECT account_id, currency_id, SUM(debit) d, SUM(credit) c FROM transaction_lines WHERE status = ? GROUP BY account_id, currency_id) l ON l.account_id = b.account_id AND l.currency_id = b.currency_id WHERE ROUND(b.debit_total - COALESCE(l.d, 0), 4) <> 0 OR ROUND(b.credit_total - COALESCE(l.c, 0), 4) <> 0', ['posted']);
            $this->assertSame([], $off);
            $this->assertTrue(User::query()->where('email', 'demo@sarafbook.com')->first()->hasRole('Owner'));
        });
        $this->assertTrue((bool) $this->client->fresh()->is_demo);
    }

    public function test_staff_can_open_a_client_as_its_owner(): void
    {
        $this->actingAs($this->owner);
        $to = $this->post('http://localhost/admin/clients/phpunit_cp/enter')->assertRedirect()->headers->get('Location');
        $this->assertStringContainsString('phpunit_cp.localhost/enter/', $to);
        auth()->forgetGuards();
        $path = parse_url($to, PHP_URL_PATH);
        $this->get('http://phpunit_cp.localhost'.$path)->assertRedirect('http://phpunit_cp.localhost');
        $this->get('http://phpunit_cp.localhost'.$path)->assertForbidden();
    }

    public function test_admin_wipes_the_data_a_client_entered_while_trying(): void
    {
        $this->artisan('atlas:demo', ['tenant' => 'phpunit_cp', '--days' => 3])->assertSuccessful();
        $before = $this->client->run(fn () => ['users' => User::query()->count(), 'currencies' => DB::table('currencies')->count()]);
        $this->actingAs($this->owner);
        $page = Livewire::test(ClientShow::class, ['tenant' => $this->client->fresh()]);

        // a wrong id wipes nothing
        $page->set('wipeConfirm', 'something-else')->call('wipe')->assertHasErrors('wipeConfirm');
        $this->client->run(fn () => $this->assertGreaterThan(0, DB::table('transactions')->count()));

        $page->set('wipeConfirm', 'phpunit_cp')->call('wipe')->assertHasNoErrors();
        $this->client->run(function () use ($before) {
            foreach (['transactions', 'transaction_lines', 'account_balances', 'exchanges', 'hawalas'] as $t) {
                $this->assertSame(0, DB::table($t)->count(), $t);
            }
            $this->assertGreaterThan(2, Account::query()->where('is_system', false)->count());   // accounts stay unless asked
            $this->assertSame($before['users'], User::query()->count());
            $this->assertSame($before['currencies'], DB::table('currencies')->count());
        });
        $safety = $this->client->backups()->where('kind', 'safety')->latest('id')->first();
        $this->assertNotNull($safety);
        $this->assertFileExists(storage_path('app/backups/'.$safety->file));

        $page->set('wipeConfirm', 'phpunit_cp')->set('wipeAccounts', true)->call('wipe')->assertHasNoErrors();
        $this->client->run(function () {
            $this->assertSame(0, Account::query()->where('is_system', false)->count());
            $this->assertNotNull(Account::system(Account::CASH));
            $this->assertNotNull(Account::system(Account::WALK_IN));
        });
        foreach ($this->client->backups as $b) {
            @unlink(storage_path('app/backups/'.$b->file));
            $b->delete();
        }
    }

    public function test_staff_preview_a_sarafi_in_a_view_only_window(): void
    {
        $this->artisan('atlas:demo', ['tenant' => 'phpunit_cp', '--days' => 3])->assertSuccessful();
        $name = $this->client->run(fn () => Account::query()->where('type', 'customer')->where('is_system', false)->value('name'));
        $before = $this->client->run(fn () => DB::table('transactions')->count());
        $this->actingAs($this->owner);
        $base = 'http://localhost/admin/clients/phpunit_cp';
        $this->get($base)->assertOk()->assertSee('/preview', false);
        $this->get($base.'/preview')->assertOk()->assertSee(__('View only'))->assertSee('phpunit_cp.localhost')->assertSee(__('Balances by currency'));
        $this->get($base.'/preview/accounts')->assertOk()->assertSee($name);
        foreach (['cash', 'transactions', 'exchanges', 'hawalas', 'expenses', 'users', 'activity'] as $section) {
            $this->get($base.'/preview/'.$section)->assertOk()->assertSee('phpunit_cp.localhost');
        }
        $this->get($base.'/preview/users')->assertSee('demo@sarafbook.com');
        $this->get($base.'/preview/accounts?q=no-such-person-zz')->assertOk()->assertDontSee($name);
        // looking changes nothing, leaves the client's database, and is written down
        $this->assertFalse(tenancy()->initialized);
        $this->client->run(fn () => $this->assertSame($before, DB::table('transactions')->count()));
        $this->assertTrue(AdminLog::query()->where('tenant_id', 'phpunit_cp')->where('action', 'client.previewed')->exists());
        AdminLog::query()->where('tenant_id', 'phpunit_cp')->delete();

        // staff without the right to see clients cannot look
        $help = User::query()->updateOrCreate(['email' => 'help@fida.af'], ['name' => 'Help', 'password' => 'secret123', 'is_active' => true]);
        $help->forceFill(['staff_role' => 'support'])->save();
        $ok = Staff::allows($help, 'clients.view');
        $this->actingAs($help)->get($base.'/preview')->assertStatus($ok ? 200 : 403);
    }

    public function test_admin_sees_a_clients_users_and_sets_a_new_password(): void
    {
        $this->artisan('atlas:demo', ['tenant' => 'phpunit_cp', '--days' => 2])->assertSuccessful();
        [$id, $old] = $this->client->run(fn () => [User::query()->where('email', 'demo@sarafbook.com')->value('id'), DB::table('users')->where('email', 'demo@sarafbook.com')->value('password')]);
        $this->actingAs($this->owner);
        $page = Livewire::test(ClientShow::class, ['tenant' => $this->client->fresh()])->set('tab', 'users')
            ->assertSee('demo@sarafbook.com')->assertSee(__('Change password'));

        $page->call('askPassword', $id)->assertSet('showPassword', true)->set('newPassword', 'short')->call('savePassword')->assertHasErrors('newPassword');
        $this->client->run(fn () => $this->assertSame($old, DB::table('users')->where('id', $id)->value('password')));

        $page->set('newPassword', 'Brand-New-Pass-77')->call('savePassword')->assertHasNoErrors()->assertSet('showPassword', false)->assertSet('newPassword', '');
        $this->client->run(function () use ($id) {
            $hash = DB::table('users')->where('id', $id)->value('password');
            $this->assertTrue(Hash::check('Brand-New-Pass-77', $hash));
            $this->assertFalse(Hash::check('demo12345', $hash));
        });
        $log = AdminLog::query()->where('tenant_id', 'phpunit_cp')->where('action', 'client.password')->latest('id')->first();
        $this->assertSame('demo@sarafbook.com', $log->description);
        $this->assertStringNotContainsString('Brand-New-Pass-77', json_encode($log->toArray()));
        AdminLog::query()->where('tenant_id', 'phpunit_cp')->delete();

        // staff who may only look cannot change a password
        $help = User::query()->updateOrCreate(['email' => 'acct@fida.af'], ['name' => 'Acct', 'password' => 'secret123', 'is_active' => true]);
        $help->forceFill(['staff_role' => 'accountant'])->save();
        $this->actingAs($help);
        Livewire::test(ClientShow::class, ['tenant' => $this->client->fresh()])->call('askPassword', $id)->assertForbidden();
    }

    public function test_every_address_of_the_system_is_https_only(): void
    {
        config(['app.force_https' => true, 'tenancy.central_domains' => ['localhost', '127.0.0.1', 'atlas-erp.example']]);
        // a visitor on http:// is sent to the same page on https://, on the main domain and on any client subdomain
        $this->get('http://atlas-erp.example/admin/login')->assertStatus(301)->assertRedirect('https://atlas-erp.example/admin/login');
        $this->get('http://anything-new.atlas-erp.example/login?email=a%40b.af')->assertStatus(301)->assertRedirect('https://anything-new.atlas-erp.example/login?email=a%40b.af');
        // behind the proxy the server is reached over HTTPS, the visitor's own scheme comes in a header
        $this->withHeaders(['CF-Visitor' => '{"scheme":"http"}'])->get('https://atlas-erp.example/admin/login')->assertStatus(301);
        $this->withHeaders(['X-Forwarded-Proto' => 'http', 'CF-Visitor' => ''])->get('https://atlas-erp.example/admin/login')->assertStatus(301);
        // a form is not turned into a GET
        $this->withHeaders(['CF-Visitor' => '', 'X-Forwarded-Proto' => ''])->post('http://atlas-erp.example/admin/login')->assertStatus(308);
        // over HTTPS: no redirect, and browsers are told to stay on HTTPS
        $this->withHeaders(['CF-Visitor' => '{"scheme":"https"}', 'X-Forwarded-Proto' => 'https'])->get('https://atlas-erp.example/admin/login')
            ->assertOk()->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        // development addresses and a client's outside domain without a certificate are left alone
        $this->withHeaders(['CF-Visitor' => '', 'X-Forwarded-Proto' => ''])->get('http://localhost/admin/login')->assertOk();
        $this->assertNotSame(301, $this->get('http://some-own-domain.example/login')->getStatusCode());
        // the host a proxy claims is never believed: it decides whose books open
        $this->withHeaders(['X-Forwarded-Host' => 'phpunit_cp.localhost'])->get('http://localhost/admin/login')->assertOk()->assertSee(__('Control panel'));

        config(['app.force_https' => false]);
        $this->get('http://atlas-erp.example/admin/login')->assertOk();
    }

    public function test_the_whole_system_moves_to_another_server_in_one_encrypted_file(): void
    {
        $this->artisan('atlas:demo', ['tenant' => 'phpunit_cp', '--days' => 2])->assertSuccessful();
        $file = storage_path('app/move-test.bin');
        @unlink($file);
        // without a key nothing is written
        putenv('TRANSFER_KEY');
        $this->artisan('atlas:move', ['direction' => 'out', 'file' => $file])->assertFailed();
        $this->assertFileDoesNotExist($file);

        putenv('TRANSFER_KEY='.str_repeat('k9', 20));
        $before = $this->client->run(fn () => [DB::table('transactions')->count(), (string) DB::table('transaction_lines')->sum('debit'), DB::table('users')->where('email', 'demo@sarafbook.com')->value('password')]);
        $this->artisan('atlas:move', ['direction' => 'out', 'file' => $file])->assertSuccessful();
        // the file is encrypted: no table name, no client name can be read in it
        $raw = file_get_contents($file);
        $this->assertStringStartsWith('Salted__', $raw);
        $this->assertStringNotContainsString('transactions', $raw);
        $this->assertStringNotContainsString('phpunit_cp', $raw);

        // after the copy was made, the books change and are even emptied
        $this->client->run(fn () => DB::table('transaction_lines')->delete());
        $this->client->run(fn () => DB::table('transactions')->delete());

        // loaded on the "new server": the client is back as it was, under the new domain, with the same logins
        config(['atlas.client_domain' => 'new-home.example']);
        $this->artisan('atlas:move', ['direction' => 'in', 'file' => $file, '--from' => 'localhost'])->assertSuccessful()
            ->expectsOutputToContain('figures match');
        $client = Tenant::find('phpunit_cp');
        $this->assertSame('phpunit_cp.new-home.example', $client->domains()->first()->domain);
        $this->assertSame(config('tenancy.database.prefix').'phpunit_cp', $client->database()->getName());
        $this->assertSame($before, $client->run(fn () => [DB::table('transactions')->count(), (string) DB::table('transaction_lines')->sum('debit'), DB::table('users')->where('email', 'demo@sarafbook.com')->value('password')]));

        // a wrong key opens nothing and changes nothing
        putenv('TRANSFER_KEY='.str_repeat('zz', 20));
        $this->artisan('atlas:move', ['direction' => 'in', 'file' => $file, '--from' => 'localhost'])->assertFailed();
        $this->assertSame($before[0], $client->run(fn () => DB::table('transactions')->count()));
        putenv('TRANSFER_KEY');
        @unlink($file);
        File::deleteDirectory(storage_path('app/backups'));
    }
}
