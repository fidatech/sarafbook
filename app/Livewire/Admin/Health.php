<?php

namespace App\Livewire\Admin;

use App\Models\Central\AdminLog;
use App\Models\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

/** Is everything working: server, scheduler, queue, disk, and each client's database and migrations. */
#[Layout('layouts::admin')]
class Health extends Component
{
    public string $output = '';

    public function migrate(): void
    {
        Artisan::call('tenants:migrate', ['--force' => true]);
        $this->output = Artisan::output();
        AdminLog::record('health.migrated');
        $this->dispatch('toast', message: __('Client databases are up to date.'));
    }

    public function clearCache(): void
    {
        Artisan::call('optimize:clear');
        Artisan::call('optimize');
        $this->output = Artisan::output();
        AdminLog::record('health.cleared');
        $this->dispatch('toast', message: __('Caches rebuilt.'));
    }

    public function retryFailed(): void
    {
        Artisan::call('queue:retry', ['id' => ['all']]);
        $this->output = Artisan::output();
    }

    public function render()
    {
        $files = collect(glob(database_path('migrations/tenant/*.php')))->map(fn ($f) => basename($f, '.php'));
        $clients = Tenant::query()->with('domains')->orderBy('name')->get()->map(function ($t) use ($files) {
            try {
                $r = $t->run(fn () => ['ran' => DB::table('migrations')->pluck('migration'), 'size' => DB::selectOne('SELECT COALESCE(SUM(data_length + index_length),0) s FROM information_schema.tables WHERE table_schema = DATABASE()')->s]);

                return ['t' => $t, 'ok' => true, 'pending' => $files->diff($r['ran'])->count(), 'size' => (int) $r['size']];
            } catch (Throwable $e) {
                return ['t' => $t, 'ok' => false, 'error' => $e->getMessage(), 'pending' => null, 'size' => 0];
            }
        });
        $beat = Cache::get('atlas:scheduler:last');
        $log = storage_path('logs/laravel.log');
        $errors = [];
        if (is_file($log)) {
            $fh = fopen($log, 'r');
            fseek($fh, max(0, filesize($log) - 60000));
            $tail = stream_get_contents($fh);
            fclose($fh);
            preg_match_all('/^\[(\d{4}-\d\d-\d\d \d\d:\d\d:\d\d)\] \w+\.(ERROR|CRITICAL|ALERT|EMERGENCY): (.{0,220})/m', $tail, $m, PREG_SET_ORDER);
            $errors = array_slice(array_reverse(array_map(fn ($x) => ['at' => $x[1], 'msg' => $x[3]], $m)), 0, 15);
        }

        $checks = [
            [__('PHP version'), PHP_VERSION, version_compare(PHP_VERSION, '8.3', '>=')],
            [__('Laravel'), app()->version(), true],
            [__('Database'), DB::connection()->getDatabaseName(), true],
            [__('Scheduler (cron)'), $beat ? Carbon::parse($beat)->diffForHumans() : __('never ran'), $beat && Carbon::parse($beat)->gt(now()->subMinutes(5))],
            [__('Jobs waiting'), (string) DB::table('jobs')->count(), DB::table('jobs')->count() < 20],
            [__('Failed jobs'), (string) DB::table('failed_jobs')->count(), DB::table('failed_jobs')->count() === 0],
            [__('Free disk space'), ($f = @disk_free_space(base_path())) ? number_format($f / 1073741824, 1).' GB' : '—', ! $f || $f > 1073741824],
            [__('Storage writable'), is_writable(storage_path()) ? __('Yes') : __('No'), is_writable(storage_path())],
            [__('Backups can run'), ($proc = function_exists('proc_open') && ! in_array('proc_open', array_map('trim', explode(',', (string) ini_get('disable_functions'))), true)) ? __('Yes') : __('No'), $proc],
            [__('PDF and Excel files'), ($ext = array_filter(['gd', 'mbstring', 'zip', 'xmlwriter'], fn ($e) => ! extension_loaded($e))) ? __('Missing').': '.implode(', ', $ext) : __('Yes'), ! $ext],
            [__('Debug mode'), config('app.debug') ? __('On') : __('Off'), ! config('app.debug') || app()->environment('local')],
        ];

        return view('livewire.admin.health', ['checks' => $checks, 'clients' => $clients, 'errors' => $errors, 'pendingTotal' => $clients->sum('pending')])
            ->title(__('System health'))->layoutData(['icon' => 'check']);
    }
}
