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

    /** kochai.sarafbook.com → a subdomain of the account that shows Atlas's public folder, plus a certificate. */
    public function addSubdomain(string $domain): bool
    {
        $root = (string) config('atlas.client_domain');
        if ($root === '' || ! str_ends_with($domain, '.'.$root) || config('atlas.cpanel.wildcard')) {
            return false;
        }
        try {
            $this->call('SubDomain', 'addsubdomain', [
                'domain' => substr($domain, 0, -strlen('.'.$root)),
                'rootdomain' => $root,
                'dir' => (string) config('atlas.cpanel.docroot'),
            ]);
        } catch (RuntimeException $e) {
            if (! str_contains(strtolower($e->getMessage()), 'exist')) {
                throw $e;
            }
        }
        try {
            $this->call('SSL', 'start_autossl_check');
        } catch (RuntimeException $e) {
            report($e);
        }

        return true;
    }
}
