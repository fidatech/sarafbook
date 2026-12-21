<?php

namespace App\Http\Middleware;

use App\Models\Central\Announcement;
use App\Models\Subscription;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks a client whose subscription has ended (they can still sign in and see the renewal page)
 * and shares the subscription with every view for the "ends soon" banner.
 */
class CheckSubscription
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenantId = tenant('id');
        $sub = Cache::remember("tenant:{$tenantId}:subscription", 300, fn () => tenancy()->central(
            fn () => Subscription::query()->where('tenant_id', $tenantId)->latest('id')->first()
        ));

        View::share('subscription', $sub);
        View::share('announcements', Cache::remember("tenant:{$tenantId}:announcements", 120, fn () => tenancy()->central(
            fn () => Announcement::query()->showingFor($tenantId)->latest('id')->limit(3)->get(['id', 'title', 'body', 'level'])
        )));

        $suspended = Cache::remember("tenant:{$tenantId}:status", 120, fn () => tenant('status')) === 'suspended';
        if (($suspended || ($sub && ! $sub->isUsable())) && ! $request->routeIs('subscription.expired', 'logout', 'login', 'support')) {
            return redirect()->route('subscription.expired');
        }

        return $next($request);
    }
}
