<?php

namespace App\Providers;

use App\Http\Middleware\InitializeTenancyUnlessCentral;
use App\Http\Middleware\SetLocale;
use App\Support\Cal;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // $date->cal() / $date->cal(true): the date (and time) in the user's calendar. See App\Support\Cal.
        Carbon::macro('cal', fn (bool $time = false) => Cal::format($this, $time));
        CarbonImmutable::macro('cal', fn (bool $time = false) => Cal::format($this, $time));

        // Links, form addresses and redirects are always written with https:// when the system is HTTPS only.
        if (config('app.force_https') && ! $this->app->runningInConsole()) {
            URL::forceScheme('https');
        }

        // Livewire's update endpoint serves both the control panel and the clients.
        Livewire::setUpdateRoute(fn ($handle) => Route::post('/livewire/update', $handle)
            ->middleware(['web', InitializeTenancyUnlessCentral::class, SetLocale::class]));

        // The client's Owner can do everything in their own system.
        Gate::before(fn ($user) => tenancy()->initialized && $user->hasRole('Owner') ? true : null);
    }
}
