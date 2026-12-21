<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Support\Cal;
use App\Support\Central\Settings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login', ['company' => setting('company_name', tenant('name')), 'action' => url('/login')]);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|string', 'password' => 'required|string']);

        // Old-system users sign in with the same email and password; a few typed a user name, so accept either.
        $field = str_contains($data['email'], '@') ? 'email' : 'name';
        if (! Auth::attempt([$field => $data['email'], 'password' => $data['password'], 'is_active' => true], $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))->withErrors(['email' => __('Email or password is wrong.')]);
        }
        $request->session()->regenerate();
        activity('auth')->causedBy(Auth::user())->withProperties(['ip' => $request->ip()])->log('signed in');

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /** The calendar this user reads and types dates in: gregorian, shamsi or qamari. */
    public function calendar(Request $request, string $calendar): RedirectResponse
    {
        abort_unless(in_array($calendar, Cal::ALL, true), 404);
        $request->user()?->forceFill(['calendar' => $calendar])->save();

        return back();
    }

    public function language(Request $request, string $locale): RedirectResponse
    {
        abort_unless(array_key_exists($locale, SetLocale::LOCALES), 404);
        $request->session()->put('locale', $locale);
        $request->user()?->forceFill(['locale' => $locale])->save();

        return back();
    }

    public function expired(): View|RedirectResponse
    {
        return view('auth.expired', ['company' => setting('company_name', tenant('name')), 'suspended' => tenant('status') === 'suspended',
            'whatsapp' => preg_replace('/\D+/', '', (string) Settings::get('support_whatsapp'))]);
    }

    public function manifest(): JsonResponse
    {
        $name = setting('company_name', tenant('name')) ?: 'SarafBook';

        return response()->json([
            'name' => $name,
            'short_name' => mb_substr($name, 0, 12),
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'dir' => SetLocale::isRtl() ? 'rtl' : 'ltr',
            'lang' => app()->getLocale(),
            'background_color' => '#F1F5F7',
            'theme_color' => '#0E4A5C',
            'icons' => [
                ['src' => '/img/icon-192.png', 'sizes' => '192x192', 'type' => 'image/png'],
                ['src' => '/img/icon-512.png', 'sizes' => '512x512', 'type' => 'image/png'],
                ['src' => '/img/icon.svg', 'sizes' => 'any', 'type' => 'image/svg+xml'],
            ],
            'shortcuts' => [
                ['name' => __('New entry'), 'url' => '/entry'],
                ['name' => __('Accounts'), 'url' => '/accounts'],
            ],
        ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=86400']);
    }
}
