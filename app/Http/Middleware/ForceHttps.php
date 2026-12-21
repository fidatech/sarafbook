<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every address of the system is served over HTTPS only. A visitor who arrives on http:// (an old link, a typed
 * address) is sent to the same page on https://, and browsers are told to come back over HTTPS by themselves.
 *
 * It covers the system's own domain and every subdomain under it, which all share one certificate, so a client's
 * address is secure from the moment it is made. A client's own outside domain is only redirected once it has
 * answered over HTTPS, so a domain whose certificate is not ready yet is never locked out.
 */
class ForceHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('app.force_https')) {
            return $next($request);
        }
        $host = strtolower($request->getHost());
        $ours = $this->ours($host);
        if ($this->plain($request)) {
            if ($ours && ! $request->is('up')) {
                // 301 for pages, 308 for forms so a POST is not turned into a GET
                return redirect()->to('https://'.$host.$request->getRequestUri(), $request->isMethodSafe() ? 301 : 308);
            }

            return $next($request);
        }
        $response = $next($request);
        if ($ours) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        } elseif (! filter_var($host, FILTER_VALIDATE_IP)) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');   // an outside domain that works over HTTPS stays on it
        }

        return $response;
    }

    /** Did the visitor come over plain http? Behind Cloudflare the server itself is always reached over HTTPS, so the visitor's own scheme is read from the proxy's headers. */
    private function plain(Request $request): bool
    {
        $visitor = json_decode((string) $request->headers->get('CF-Visitor'), true);
        if (is_array($visitor) && isset($visitor['scheme'])) {
            return strtolower((string) $visitor['scheme']) === 'http';
        }
        $forwarded = strtolower(trim(explode(',', (string) $request->headers->get('X-Forwarded-Proto'))[0]));
        if ($forwarded !== '') {
            return $forwarded === 'http';
        }

        return ! $request->isSecure();
    }

    /** One of the system's own domains or a subdomain under one (not a development address). */
    private function ours(string $host): bool
    {
        foreach (config('tenancy.central_domains', []) as $domain) {
            $domain = strtolower($domain);
            if ($domain === 'localhost' || filter_var($domain, FILTER_VALIDATE_IP)) {
                continue;
            }
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }
}
