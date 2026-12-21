<?php

namespace App\Http\Middleware;

use App\Support\Central\Staff;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** staff:ability — the signed-in member of staff must be active and his role must allow it. */
class StaffCan
{
    public function handle(Request $request, Closure $next, ?string $ability = null): Response
    {
        $user = $request->user();
        if ($user && ! $user->is_active) {
            auth()->logout();

            return redirect()->route('admin.login');
        }
        abort_unless($ability === null || Staff::allows($user, $ability), 403);

        return $next($request);
    }
}
