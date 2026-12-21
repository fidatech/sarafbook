<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ResellerAuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login', ['company' => __('SarafBook').' · '.__('Reseller panel'), 'action' => url('/reseller/login')]);
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::guard('seller')->attempt($data + ['is_active' => true], $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))->withErrors(['email' => __('Email or password is wrong.')]);
        }
        $request->session()->regenerate();
        Auth::guard('seller')->user()->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('reseller.home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('seller')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('reseller.login');
    }
}
