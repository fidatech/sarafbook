<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\ImportController;
use App\Livewire\Admin\Import;
use App\Models\TenantImport;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Feature\Concerns\UsesClient;
use Tests\TestCase;

/** The SQL file of the old system arrives in pieces, whatever the upload limit of the web server is. */
class ImportUploadTest extends TestCase
{
    use UsesClient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeClient('phpunit_up');
        $boss = User::query()->updateOrCreate(['email' => 'boss@fida.af'], ['name' => 'Boss', 'password' => 'secret123', 'is_active' => true]);
        $boss->forceFill(['staff_role' => 'owner'])->save();
        $this->actingAs($boss);
    }

    protected function tearDown(): void
    {
        TenantImport::query()->where('tenant_id', 'phpunit_up')->delete();
        File::deleteDirectory(storage_path('app/private/imports/phpunit_up'));
        $this->dropClient();
        User::query()->where('email', 'boss@fida.af')->delete();
        parent::tearDown();
    }

    private function piece(string $id, string $all, int $offset, int $length, array $change = [])
    {
        return $this->post('/admin/clients/phpunit_up/import', $change + [
            'upload' => $id, 'name' => 'kochai old.sql', 'size' => strlen($all), 'offset' => $offset,
            'piece' => UploadedFile::fake()->createWithContent('piece', substr($all, $offset, $length)),
        ], ['Accept' => 'application/json']);
    }

    public function test_pieces_become_the_same_file_and_it_is_checked(): void
    {
        $sql = File::get(base_path('tests/Fixtures/legacy-sample.sql'));
        $id = (string) Str::uuid();
        $third = intdiv(strlen($sql), 3);

        $this->piece($id, $sql, 0, $third)->assertOk()->assertJson(['received' => $third]);
        // the second piece twice, as after a lost answer; then one from too far ahead
        $this->piece($id, $sql, $third, $third)->assertOk()->assertJson(['received' => 2 * $third]);
        $this->piece($id, $sql, $third, $third)->assertOk()->assertJson(['received' => 2 * $third]);
        $this->piece($id, $sql, 2 * $third + 5, 10)->assertStatus(409)->assertJson(['received' => 2 * $third]);
        $last = $this->piece($id, $sql, 2 * $third, strlen($sql))->assertOk();

        $rec = TenantImport::query()->where('tenant_id', 'phpunit_up')->sole();
        $last->assertJson(['url' => route('admin.import', ['tenant' => 'phpunit_up', 'import' => $rec->id])]);
        $this->assertSame(hash('sha256', $sql), $rec->file_hash);
        $this->assertSame('kochai old.sql', $rec->file_name);
        $this->assertSame('checked', $rec->status, (string) $rec->error);
        $this->piece($id, $sql, 2 * $third, strlen($sql))->assertOk()->assertJson($last->json());   // the last answer was lost
        $this->assertSame(1, TenantImport::query()->where('tenant_id', 'phpunit_up')->count());
        $this->get($last->json('url'))->assertOk();
    }

    public function test_currencies_appear_when_the_check_ends_while_the_page_waits(): void
    {
        $rec = TenantImport::query()->create(['tenant_id' => 'phpunit_up', 'file_name' => 'a.sql', 'file_path' => '/none', 'file_hash' => 'x', 'file_size' => 1, 'status' => 'uploaded']);
        $page = Livewire::test(Import::class, ['tenant' => $this->client, 'import' => $rec->id])->assertSeeHtml('wire:poll');
        $rec->update(['status' => 'checked', 'precheck' => ['counts' => [], 'issues' => [], 'currencies' => [
            ['legacy_id' => 7, 'name' => 'Dollar', 'symbol' => '$', 'code' => 'USD', 'rate' => '1', 'rate_ok' => true, 'deleted' => false],
        ]]]);
        $page->call('$refresh')->assertSet('codes.7', 'USD')->assertDontSeeHtml('wire:poll');
    }

    public function test_the_limit_is_100_mb_and_only_sql_files(): void
    {
        $id = (string) Str::uuid();
        $mb = 1048576;
        $this->assertSame(100, ImportController::MAX_MB);
        $this->piece($id, 'select 1;', 0, 9, ['size' => 100 * $mb])->assertOk();
        $this->piece($id, 'select 1;', 0, 9, ['size' => 100 * $mb + 1])->assertStatus(422)->assertJsonValidationErrors('size');
        $this->piece($id, 'select 1;', 0, 9, ['name' => 'a.php'])->assertStatus(422);
    }
}
