<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/** Fida support opens the client's system as its owner, with a token made in the control panel. */
class EnterController extends Controller
{
    public function __invoke(string $token): RedirectResponse
    {
        $data = Cache::pull('enter:'.$token);
        abort_unless($data && $data['tenant'] === tenant('id'), 403);
        $owner = User::role('Owner')->where('is_active', true)->orderBy('id')->first() ?? User::query()->orderBy('id')->firstOrFail();
        Auth::login($owner);
        request()->session()->regenerate();
        activity()->causedBy($owner)->event('support')->log('Fida support ('.$data['by'].') opened the system');

        return redirect()->route('dashboard');
    }
}
