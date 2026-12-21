<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\LedgerActivity;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/** Daily: tell each client's managers when their subscription ends within 7 days (once a day at most). */
class NotifySubscriptions extends Command
{
    protected $signature = 'atlas:notify-subscriptions {--days=7}';

    protected $description = 'Notify clients whose subscription ends soon';

    public function handle(): int
    {
        $limit = now()->addDays((int) $this->option('days'));
        $n = 0;
        foreach (Tenant::all() as $tenant) {
            $sub = Subscription::query()->where('tenant_id', $tenant->id)->latest('id')->first();
            $until = $sub ? ($sub->status === 'trial' ? $sub->trial_ends_at : $sub->ends_at) : null;
            if (! $sub || ! $sub->isUsable() || ! $until || $until->gt($limit)) {
                continue;
            }
            $tenant->run(function () use ($until, &$n) {
                $users = User::query()->where('is_active', true)->get()
                    ->filter(fn (User $u) => $u->can('settings.manage') || $u->hasRole('Owner'))
                    ->filter(fn (User $u) => $u->wantsNotification('subscription'))
                    ->filter(fn (User $u) => ! $u->notifications()->where('data->event', 'subscription')->where('created_at', '>=', now()->startOfDay())->exists());
                Notification::sendNow($users, new LedgerActivity('subscription', ['date' => $until->format('Y-m-d'), 'url' => '/notifications']));
                $n += $users->count();
            });
        }
        $this->info("Sent {$n} reminders.");

        return self::SUCCESS;
    }
}
