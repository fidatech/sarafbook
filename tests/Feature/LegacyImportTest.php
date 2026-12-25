<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Currency;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Ledger\Statement;
use App\Services\Tenancy\TenantSetup;
use Illuminate\Cache\Events\KeyForgetFailed;
use Illuminate\Cache\Events\KeyForgotten;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Imports tests/Fixtures/legacy-sample.sql (every edge case seen in the client databases)
 * into a throw-away client and checks the reconciliation and a few balances by hand.
 * Needs MySQL/MariaDB: the importer and the ledger use MySQL features.
 */
class LegacyImportTest extends TestCase
{
    private const TENANT = 'phpunit_fixture';

    protected function setUp(): void
    {
        parent::setUp();
        try {
            DB::connection()->getPdo();
            if (DB::connection()->getDriverName() !== 'mysql') {
                $this->markTestSkipped('Needs MySQL or MariaDB.');
            }
        } catch (\Throwable) {
            $this->markTestSkipped('Needs MySQL or MariaDB.');
        }
        $this->artisan('migrate', ['--force' => true]);
        Tenant::find(self::TENANT)?->delete();
    }

    protected function tearDown(): void
    {
        Tenant::find(self::TENANT)?->delete();
        // Re-imports keep the previous data in <db>_before_<time>; drop those too.
        $like = str_replace('_', '\\_', config('tenancy.database.prefix').self::TENANT).'\\_%';
        foreach (DB::select('SELECT schema_name AS n FROM information_schema.schemata WHERE schema_name LIKE ?', [$like]) as $row) {
            DB::statement("DROP DATABASE `{$row->n}`");
        }
        parent::tearDown();
    }

    /** The client's live site stays open during an import and fills the shared permission cache again whenever it is emptied. */
    public function test_an_open_live_site_does_not_disturb_the_import(): void
    {
        $options = ['tenant' => self::TENANT, 'file' => base_path('tests/Fixtures/legacy-sample.sql')];
        $this->artisan('atlas:import-legacy', $options + ['--create' => 'PHPUnit fixture'])->assertSuccessful();
        $tenant = Tenant::find(self::TENANT);
        $key = 'spatie.permission.cache.'.self::TENANT;
        $live = $tenant->run(function () use ($key) {
            app(PermissionRegistrar::class)->getPermissions();

            return Cache::get($key);
        });
        $this->assertCount(count(TenantSetup::PERMISSIONS), $live['permissions']);

        $this->travel(5)->seconds();   // the kept copy of the old data is named after the second
        // emptied by the migrations, then by the setup of the roles: a page of the live site opened just after each
        $visits = 0;
        Event::listen(function (KeyForgotten|KeyForgetFailed $e) use ($key, $live, &$visits) {
            if ($e->key === $key && $visits < 2) {
                $visits++;
                Cache::put($key, $live, 3600);
            }
        });
        $this->artisan('atlas:import-legacy', $options)->expectsOutputToContain('Every check passed.')->assertSuccessful();

        $visits = 2;
        $tenant->run(function () {
            $this->assertSame(count(TenantSetup::PERMISSIONS), DB::table('permissions')->count());
            $this->assertTrue(User::where('legacy_id', 1)->first()->can('accounts.view'));
        });
    }

    public function test_sample_dump_imports_with_every_check_passing(): void
    {
        $this->artisan('atlas:import-legacy', [
            'tenant' => self::TENANT,
            'file' => base_path('tests/Fixtures/legacy-sample.sql'),
            '--create' => 'PHPUnit fixture',
        ])->expectsOutputToContain('Every check passed.')->assertSuccessful();

        tenancy()->initialize(Tenant::find(self::TENANT));
        try {
            $usd = Currency::where('code', 'USD')->first();
            $afn = Currency::where('code', 'AFN')->first();
            $ahmad = Account::where('legacy_customer_id', 5)->first();
            $cash = Account::system(Account::CASH);

            // Ahmad, USD: 1000 − 200 − 50 (restored) − 50 + 0 (empty) − 505 + 10.1235 + 1 = 206.1235; the deleted 999 is out.
            $s = app(Statement::class)->for($ahmad, $usd->id);
            $this->assertSame('206.1235', $s['closing']);
            // Statement order follows the old date order: the 08:30 withdrawal comes before the 09:00 deposit.
            $this->assertSame('-200.0000', $s['lines'][0]->balance);

            // Ahmad, AFN: 3500 + 2000 (from "2000`") − 0 (from "?6010") + 11500 (12000 − 500) = 17000
            $this->assertSame('17000.0000', app(Statement::class)->for($ahmad, $afn->id)['closing']);

            // Cash AFN as the old dashboard counted it: 700000 + 7000 + 3500 + 2000 + 11500 − 1500 = 722500.
            // The 3500 credited to Ahmad by an exchange (is_safe = 1) counted as cash in the old system, so it does here.
            $this->assertSame('722500.0000', bcadd(app(Statement::class)->for($cash, $afn->id)['closing'], '0', 4));

            // Grades: A and C seeded, D created from the data.
            $this->assertSame('D', $ahmad->grade->code);
            $this->assertSame('saraf', Account::where('legacy_customer_id', 3)->value('type'));
            $this->assertSame('bank', Account::where('legacy_customer_id', 4)->value('type'));
            // Old passwords keep working: hash copied as-is.
            $this->assertSame('$2y$10$9t5PtworqTk5DsA//8qz2urAMK9uDxAuB5pcKD2RRSXzEpI4lhuhC', DB::table('users')->where('legacy_id', 1)->value('password'));
            $this->assertTrue(User::where('legacy_id', 1)->first()->hasRole('Owner'));
            $this->assertSame('pending', DB::table('hawalas')->where('legacy_remittance_id', 1)->value('status'));
        } finally {
            tenancy()->end();
        }
    }
}
