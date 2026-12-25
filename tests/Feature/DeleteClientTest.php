<?php

namespace Tests\Feature;

use App\Livewire\Admin\ClientShow;
use App\Models\Central\AdminLog;
use App\Models\Tenant;
use App\Models\TenantImport;
use App\Models\User;
use App\Services\Central\Backups;
use App\Services\Central\Billing;
use App\Services\Central\ClientEraser;
use App\Tenancy\Databases;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\Feature\Concerns\UsesClient;
use Tests\TestCase;

class DeleteClientTest extends TestCase
{
    use UsesClient;

    private User $boss;

    /** Databases that must survive: of clients whose id begins with the same letters. */
    private array $others = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeClient('phpunitdel');
        $this->boss = User::query()->updateOrCreate(['email' => 'boss@fida.af'], ['name' => 'Boss', 'password' => 'secret123', 'is_active' => true]);
        $this->boss->forceFill(['staff_role' => 'owner'])->save();
        $this->actingAs($this->boss);
        $live = $this->client->database()->getName();
        $this->others = [$live.'2', $live.'2_import', $live.'_before_party'];
        foreach ([...$this->others, $live.'_import', $live.'_before_20260101_101010'] as $name) {
            app(Databases::class)->drop($name);
            app(Databases::class)->create($name);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->others as $name) {
            app(Databases::class)->drop($name);
        }
        if (isset($this->client) && ($t = Tenant::find('phpunitdel'))) {
            TenantImport::query()->where('tenant_id', 'phpunitdel')->delete();
            app(ClientEraser::class)->erase($t);
        }
        AdminLog::query()->where('action', 'client.deleted')->where('description', 'like', '%phpunitdel%')->delete();
        User::query()->where('email', 'boss@fida.af')->delete();
        parent::tearDown();
    }

    public function test_the_owner_deletes_a_client_with_everything_it_has(): void
    {
        $live = $this->client->database()->getName();
        $backup = app(Backups::class)->create($this->client);
        $inv = app(Billing::class)->invoice($this->client, null, 12, '100.00');
        app(Billing::class)->pay($this->client, '100.00', 'cash', now()->toDateString(), $inv->id);
        TenantImport::query()->create(['tenant_id' => 'phpunitdel', 'file_name' => 'a.sql', 'file_path' => '/none', 'file_hash' => 'x', 'file_size' => 1, 'status' => 'succeeded']);
        $folders = array_map(storage_path(...), ['app/backups/phpunitdel', 'app/private/imports/phpunitdel', 'tenantphpunitdel']);
        foreach ($folders as $f) {
            File::ensureDirectoryExists($f);
            File::put($f.'/x.txt', 'x');
        }

        $page = Livewire::test(ClientShow::class, ['tenant' => $this->client->fresh()])->set('tab', 'system')->assertSee(__('Delete client'));
        $page->set('deleteConfirm', 'phpunitde')->call('deleteClient')->assertHasErrors('deleteConfirm');
        $this->assertNotNull(Tenant::find('phpunitdel'));
        $page->set('deleteConfirm', 'phpunitdel')->call('deleteClient')->assertHasNoErrors()->assertRedirect(route('admin.tenants'));

        $this->assertNull(Tenant::find('phpunitdel'));
        foreach (['', '_import', '_before_20260101_101010'] as $end) {
            $this->assertFalse(app(Databases::class)->exists($live.$end), $live.$end);
        }
        foreach ($this->others as $name) {
            $this->assertTrue(app(Databases::class)->exists($name), $name);
        }
        foreach ([...$folders, $backup->path()] as $f) {
            $this->assertFileDoesNotExist($f);
        }
        // every table of the control panel that knows clients
        $tables = DB::select("SELECT table_name AS t FROM information_schema.columns WHERE table_schema = DATABASE() AND column_name = 'tenant_id'");
        $this->assertNotEmpty($tables);
        foreach ($tables as $row) {
            $this->assertSame(0, DB::table($row->t)->where('tenant_id', 'phpunitdel')->count(), $row->t);
        }
        $this->assertSame($this->boss->id, AdminLog::query()->where('action', 'client.deleted')->latest('id')->first()->user_id);
        $this->get('/admin/clients')->assertOk();
        $this->get('http://phpunitdel.localhost/login')->assertNotFound();
        // the id is free again
        $this->makeClient('phpunitdel');
        $this->assertSame(2, $this->client->run(fn () => DB::table('users')->count()));
    }

    public function test_other_staff_cannot_delete(): void
    {
        foreach (['sales', 'accountant', 'support'] as $role) {
            $this->boss->forceFill(['staff_role' => $role])->save();
            Livewire::test(ClientShow::class, ['tenant' => $this->client->fresh()])->set('tab', 'system')->assertDontSee(__('Delete client'))
                ->set('deleteConfirm', 'phpunitdel')->call('deleteClient')->assertForbidden();
        }
        $this->assertTrue(app(Databases::class)->exists($this->client->database()->getName()));
    }

    public function test_not_while_an_import_runs(): void
    {
        TenantImport::query()->create(['tenant_id' => 'phpunitdel', 'file_name' => 'a.sql', 'file_path' => '/none', 'file_hash' => 'x', 'file_size' => 1, 'status' => 'importing']);
        Livewire::test(ClientShow::class, ['tenant' => $this->client->fresh()])->set('deleteConfirm', 'phpunitdel')->call('deleteClient')->assertHasErrors('deleteConfirm');
        $this->assertSame('active', Tenant::find('phpunitdel')->status);
        $this->assertTrue(app(Databases::class)->exists($this->client->database()->getName()));
    }
}
