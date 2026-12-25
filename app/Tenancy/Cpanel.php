<?php

namespace App\Tenancy;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * On cPanel a database or a subdomain is not made with SQL: the account asks cPanel for it (UAPI).
 * With CPANEL_USER and CPANEL_TOKEN in the .env, Atlas does this by itself for each client.
 */
class Cpanel
{
    public function enabled(): bool
    {
        return filled(config('atlas.cpanel.user')) && filled(config('atlas.cpanel.token'));
    }

    /** One UAPI call, e.g. call('Mysql', 'create_database', ['name' => 'user_atlas_kochai']). */
    public function call(string $module, string $function, array $params = []): array
    {
        $response = Http::withHeaders(['Authorization' => 'cpanel '.config('atlas.cpanel.user').':'.config('atlas.cpanel.token')])
            ->withoutVerifying()   // the panel is asked on this same server
            ->timeout(60)->asForm()
            ->post(rtrim((string) config('atlas.cpanel.url'), '/').'/execute/'.$module.'/'.$function, $params);

        $answer = $response->json();
        if (! $response->successful() || ! is_array($answer) || (int) ($answer['status'] ?? 0) !== 1) {
            $why = is_array($answer) ? implode(' ', (array) ($answer['errors'] ?? [])) : '';

            throw new RuntimeException('cPanel '.$module.'::'.$function.' failed: '.($why !== '' ? $why : 'HTTP '.$response->status()));
        }

        return $answer;
    }

    /** A database with every right on it for the MySQL user of Atlas. */
    public function createDatabase(string $name): void
    {
        $this->call('Mysql', 'create_database', ['name' => $name]);
        $this->call('Mysql', 'set_privileges_on_database', [
            'user' => (string) config('database.connections.'.config('tenancy.database.central_connection').'.username'),
            'database' => $name,
            'privileges' => 'ALL PRIVILEGES',
        ]);
    }

    public function dropDatabase(string $name): void
    {
        $this->call('Mysql', 'delete_database', ['name' => $name]);
    }

    /**
     * kochai.sarafbook.com → a subdomain of the account that shows Atlas's public folder, with its certificate.
     * With CPANEL_WILDCARD the address *.sarafbook.com already does this for every client (made by the deploy), so
     * a new address is there and secure from its first second and nothing has to be asked.
     */
    public function addSubdomain(string $domain): bool
    {
        $root = (string) config('atlas.client_domain');
        if ($root === '' || ! str_ends_with($domain, '.'.$root)) {
            return false;
        }
        $name = substr($domain, 0, -strlen('.'.$root));
        if (config('atlas.cpanel.wildcard') && ! str_contains($name, '.')) {
            return false;
        }
        try {
            $this->call('SubDomain', 'addsubdomain', [
                'domain' => $name,
                'rootdomain' => $root,
                'dir' => (string) config('atlas.cpanel.docroot'),
            ]);
        } catch (RuntimeException $e) {
            if (! str_contains(strtolower($e->getMessage()), 'exist')) {
                throw $e;
            }
        }
        // the account's own certificate now (the one for *.sarafbook.com), so nobody meets a warning while
        // AutoSSL is still getting the address its own
        try {
            $this->installCertificate($domain);
        } catch (RuntimeException $e) {
            report($e);
        }
        try {
            $this->startAutoSsl();
        } catch (RuntimeException $e) {
            report($e);
        }

        return true;
    }

    public function startAutoSsl(): void
    {
        $this->call('SSL', 'start_autossl_check');
    }

    /** Puts the best certificate the account already holds on this address. False when it holds none that fits. */
    public function installCertificate(string $domain): bool
    {
        $best = $this->call('SSL', 'fetch_best_for_domain', ['domain' => $domain])['data'] ?? [];
        $certificate = (string) ($best['crt'] ?? '');
        $key = (string) ($best['key'] ?? '');
        if ($key === '' || ! self::fits($certificate, $domain)) {
            return false;
        }
        $this->call('SSL', 'install_ssl', array_filter([
            'domain' => $domain, 'cert' => $certificate, 'key' => $key, 'cabundle' => (string) ($best['cab'] ?? $best['cabundle'] ?? ''),
        ]));

        return true;
    }

    /** A certificate from an authority (not self-signed), good for some days more, that names this address. */
    public static function fits(string $certificate, string $domain, int $days = 3): bool
    {
        $c = $certificate === '' ? false : @openssl_x509_parse($certificate);
        if (! $c || ($c['subject'] ?? null) === ($c['issuer'] ?? null) || ($c['validTo_time_t'] ?? 0) < time() + $days * 86400) {
            return false;
        }
        $names = array_map(fn ($n) => strtolower(trim(str_replace('DNS:', '', $n))), explode(',', (string) ($c['extensions']['subjectAltName'] ?? '')));
        $domain = strtolower($domain);
        if (! str_contains($domain, '.')) {
            return false;
        }

        return in_array($domain, $names, true) || in_array('*.'.explode('.', $domain, 2)[1], $names, true);
    }

    /** Would a browser show this address as secure? Asked the way a browser asks: name, authority and dates are all checked. */
    public function isSecure(string $domain, int $days = 3): bool
    {
        $domain = str_replace('*', 'check'.random_int(1000, 99999), $domain);   // *.sarafbook.com: any name under it
        $context = stream_context_create(['ssl' => [
            'verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $domain, 'SNI_enabled' => true, 'capture_peer_cert' => true,
        ]]);
        $line = @stream_socket_client('ssl://'.$domain.':443', $no, $why, 10, STREAM_CLIENT_CONNECT, $context);
        if (! $line) {
            return false;
        }
        $certificate = stream_context_get_params($line)['options']['ssl']['peer_certificate'] ?? null;
        fclose($line);

        return $certificate && (openssl_x509_parse($certificate)['validTo_time_t'] ?? 0) > time() + $days * 86400;
    }
}
