<?php

use App\Models\Tenant;
use App\Services\Central\Backups;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('atlas:notify-subscriptions')->dailyAt('08:30');

// Imports from the control panel run on the queue. Shared hosting has no supervisor, so the scheduler
// starts a worker each minute that stops when the queue is empty (one at a time).
Schedule::command('queue:work --stop-when-empty --timeout=3600 --max-time=3500 --tries=1')
    ->everyMinute()->withoutOverlapping(60)->runInBackground();

// Every client address opens as secure: checked each hour, and repaired when its certificate is missing or ending.
Schedule::command('atlas:ssl')->hourly()->withoutOverlapping(30)->runInBackground();

// One automatic copy of every client's database each night, keeping the last few (Settings → backups kept).
Artisan::command('atlas:backups', function () {
    foreach (app(Backups::class)->nightly() as $id => $result) {
        $this->line("{$id}: {$result}");
    }
})->purpose('Back up every client database');
Schedule::command('atlas:backups')->dailyAt('02:15')->withoutOverlapping(120);
Schedule::call(fn () => Cache::put('atlas:scheduler:last', now()->toDateTimeString(), 86400))->everyMinute()->name('heartbeat');

// The public demo clients are filled again every night, so what visitors changed goes away.
Schedule::call(function () {
    foreach (Tenant::query()->get()->filter(fn ($t) => $t->is_demo) as $t) {
        Artisan::call('atlas:demo', ['tenant' => $t->id, '--fresh' => true]);
    }
})->dailyAt('03:30')->name('demo-reset')->withoutOverlapping(60);
