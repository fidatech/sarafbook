<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Language: the user's own choice, else the one picked on this device, else the company default, else Dari. */
class SetLocale
{
    public const LOCALES = ['fa' => 'دری', 'ps' => 'پښتو', 'en' => 'English'];

    public const DEFAULT = 'fa';

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale
            ?: $request->session()->get('locale')
            ?: (tenancy()->initialized ? (Setting::get('locale') ?: tenant('locale')) : null)
            ?: self::DEFAULT;

        app()->setLocale(array_key_exists($locale, self::LOCALES) ? $locale : self::DEFAULT);

        return $next($request);
    }

    public static function isRtl(?string $locale = null): bool
    {
        return in_array($locale ?? app()->getLocale(), ['ps', 'fa'], true);
    }
}
