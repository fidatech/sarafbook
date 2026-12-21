<?php

namespace App\Support\Central;

use App\Models\Central\SellerClaim;
use App\Models\Central\Ticket;
use App\Models\Tenant;

/** The control-panel menu: heading => [label, icon, route, routes that light it, ability, count]. */
class Menu
{
    public static function sections(): array
    {
        $u = auth()->user();
        $can = fn ($a) => Staff::allows($u, $a);
        $tickets = $can('tickets') ? Ticket::query()->where('status', 'open')->count() : 0;
        $signups = $can('clients.view') ? Tenant::query()->where('review', 'new')->count() : 0;
        $claims = $can('billing.view') ? SellerClaim::query()->where('status', 'pending')->count() : 0;
        $menu = [
            __('Overview') => [[__('Dashboard'), 'home', 'admin.home', 'admin.home', 'dashboard', 0]],
            __('Clients') => [
                [__('Clients'), 'building', 'admin.tenants', 'admin.tenants|admin.clients.*|admin.import', 'clients.view', 0],
                [__('Website sign-ups'), 'plus', 'admin.signups', 'admin.signups', 'clients.view', $signups],
                [__('Support tickets'), 'mail', 'admin.tickets', 'admin.tickets*', 'tickets', $tickets],
                [__('Announcements'), 'bell', 'admin.announcements', 'admin.announcements', 'announcements', 0],
            ],
            __('Billing') => [
                [__('Invoices'), 'file', 'admin.invoices', 'admin.invoices*', 'billing.view', 0],
                [__('Payments'), 'cash', 'admin.payments', 'admin.payments*', 'billing.view', 0],
                [__('Subscriptions'), 'clock', 'admin.subscriptions', 'admin.subscriptions', 'billing.view', 0],
                [__('Renewals'), 'undo', 'admin.renewals', 'admin.renewals', 'billing.view', 0],
                [__('Plans'), 'receipt', 'admin.plans', 'admin.plans', 'billing.view', 0],
                [__('Resellers'), 'users', 'admin.sellers', 'admin.sellers*', 'billing.view', $claims],
                [__('Income report'), 'chart', 'admin.income', 'admin.income', 'reports', 0],
            ],
            __('System') => [
                [__('Backups'), 'upload', 'admin.backups', 'admin.backups', 'backups', 0],
                [__('System health'), 'check', 'admin.health', 'admin.health', 'health', 0],
                [__('Activity log'), 'journal', 'admin.logs', 'admin.logs', 'logs', 0],
                [__('Staff'), 'lock', 'admin.staff', 'admin.staff', 'staff', 0],
                [__('Settings'), 'gear', 'admin.settings', 'admin.settings', 'settings', 0],
            ],
        ];
        foreach ($menu as $h => $items) {
            $menu[$h] = array_values(array_filter($items, fn ($i) => $can($i[4])));
            if (! $menu[$h]) {
                unset($menu[$h]);
            }
        }

        return $menu;
    }
}
