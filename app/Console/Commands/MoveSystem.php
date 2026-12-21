<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Tenancy\Cpanel;
use App\Tenancy\Databases;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Moves the whole system to another server: every client with its database and files, the plans, subscriptions,
 * invoices and the control panel users.
 *
 *   atlas:move out  <file>                 on the old server: writes one encrypted file
 *   atlas:move in   <file> --from=old.com  on the new server: loads it and gives every client its new address
 *
 * The file is encrypted with the key in the environment variable TRANSFER_KEY (AES-256). What is printed holds
 * numbers only, never a client's name: the commands are run from a public repository.
 */
class MoveSystem extends Command
{
    protected $signature = 'atlas:move {direction : out or in} {file} {--from= : the old client domain, e.g. fidaerp.com}';

    protected $description = 'Move every client and the control panel data to another server';

    public function handle(Databases $databases, Cpanel $cpanel): int
    {
        if (strlen((string) getenv('TRANSFER_KEY')) < 32) {
            $this->error('TRANSFER_KEY is not set (at least 32 characters).');

            return self::FAILURE;
        }

        try {
            return match ($this->argument('direction')) {
                'out' => $this->out(),
                'in' => $this->in($databases, $cpanel),
                default => self::INVALID,
            };
        } catch (RuntimeException $e) {
            // the first line only: what a tool printed can be long, and never holds a password (those go in the environment)
            $this->error('Stopped: '.(str_contains($e->getMessage(), 'bad decrypt') ? 'the file could not be opened with this key; nothing was changed.' : strtok($e->getMessage(), "\n")));

            return self::FAILURE;
        }
    }

    private function central(): array
    {
        return config('database.connections.'.config('tenancy.database.central_connection'));
    }

    private function sh(string $cmd, array $env = [], int $timeout = 3600): string
    {
        $c = $this->central();
        $bin = function (string $name) {
            foreach (['/usr/bin/', '/usr/local/bin/', '/usr/local/mysql/bin/'] as $dir) {
                if (is_executable($dir.$name)) {
                    return $dir.$name;
                }
            }

            return $name;
        };
        $p = Process::fromShellCommandline('bash -c '.escapeshellarg('set -o pipefail; '.$cmd), null, $env + [
            'MYSQL_PWD' => (string) $c['password'], 'DB_HOST' => (string) $c['host'], 'DB_PORT' => (string) $c['port'], 'DB_USER' => (string) $c['username'],
            'DUMP' => $bin('mysqldump'), 'MYSQL' => $bin('mysql'), 'TRANSFER_KEY' => (string) getenv('TRANSFER_KEY'),
        ], null, $timeout);
        $p->run();
        if (! $p->isSuccessful()) {
            throw new RuntimeException(trim($p->getErrorOutput()) ?: 'command failed: '.substr($cmd, 0, 40));
        }

        return $p->getOutput();
    }

    private function dump(string $db, string $to): void
    {
        $cmd = '"$DUMP" --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" --single-transaction --quick --routines --no-tablespaces %s "$DB" | gzip -6 > "$OUT"';
        try {
            $this->sh(sprintf($cmd, ''), ['DB' => $db, 'OUT' => $to]);
        } catch (RuntimeException $e) {
            if (! str_contains($e->getMessage(), 'COLUMN_STATISTICS')) {
                throw $e;
            }
            $this->sh(sprintf($cmd, '--column-statistics=0'), ['DB' => $db, 'OUT' => $to]);
        }
    }

    /** What a client's books add up to: the same on both servers when nothing was lost. */
    private function figures(Tenant $tenant): array
    {
        return $tenant->run(fn () => [
            'accounts' => DB::table('accounts')->count(),
            'transactions' => DB::table('transactions')->count(),
            'lines' => DB::table('transaction_lines')->count(),
            'debit' => (string) DB::table('transaction_lines')->sum('debit'),
            'credit' => (string) DB::table('transaction_lines')->sum('credit'),
            'balances' => md5((string) DB::table('account_balances')->orderBy('account_id')->orderBy('currency_id')->get(['account_id', 'currency_id', 'credit_total', 'debit_total'])->toJson()),
            'users' => DB::table('users')->count(),
        ]);
    }

    private function out(): int
    {
        $work = storage_path('app/move-'.bin2hex(random_bytes(6)));
        mkdir($work.'/clients', 0700, true);
        try {
            $manifest = ['made_at' => now()->toIso8601String(), 'client_domain' => (string) config('atlas.client_domain'), 'clients' => []];
            $this->dump($this->central()['database'], $work.'/central.sql.gz');
            foreach (Tenant::query()->orderBy('id')->get() as $i => $tenant) {
                $this->dump($tenant->database()->getName(), $work.'/clients/'.$tenant->id.'.sql.gz');
                $manifest['clients'][$tenant->id] = $this->figures($tenant);
                $files = storage_path('tenant'.$tenant->id);
                if (is_dir($files)) {
                    // logos and uploads; the nightly backups stay where they are
                    $this->sh('tar czf "$OUT" -C "$DIR" --exclude="./app/backups" --exclude="./framework" --exclude="./logs" .', ['OUT' => $work.'/clients/'.$tenant->id.'.files.tgz', 'DIR' => $files]);
                }
                $this->line(sprintf('Client #%d: %d accounts, %d transactions', $i + 1, $manifest['clients'][$tenant->id]['accounts'], $manifest['clients'][$tenant->id]['transactions']));
            }
            file_put_contents($work.'/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT));
            $file = $this->argument('file');
            is_dir(dirname($file)) || mkdir(dirname($file), 0755, true);
            $this->sh('tar cf - -C "$DIR" . | openssl enc -aes-256-cbc -pbkdf2 -iter 200000 -salt -pass env:TRANSFER_KEY -out "$OUT"', ['DIR' => $work, 'OUT' => $file]);
            $this->info(sprintf('Written: %d clients, %.1f MB, encrypted.', count($manifest['clients']), filesize($file) / 1048576));
        } finally {
            $this->sh('rm -rf "$DIR"', ['DIR' => $work]);
        }

        return self::SUCCESS;
    }

    private function in(Databases $databases, Cpanel $cpanel): int
    {
        $old = strtolower(trim((string) $this->option('from')));
        $new = (string) config('atlas.client_domain');
        if ($old === '' || $new === '') {
            $this->error('Give the old client domain with --from, and set ATLAS_CLIENT_DOMAIN here.');

            return self::FAILURE;
        }
        $work = storage_path('app/move-'.bin2hex(random_bytes(6)));
        mkdir($work, 0700, true);
        try {
            $this->sh('openssl enc -d -aes-256-cbc -pbkdf2 -iter 200000 -pass env:TRANSFER_KEY -in "$IN" | tar xf - -C "$DIR"', ['IN' => $this->argument('file'), 'DIR' => $work]);
            $manifest = json_decode((string) file_get_contents($work.'/manifest.json'), true);
            if (! is_array($manifest) || ! isset($manifest['clients'])) {
                throw new RuntimeException('The file holds no list of clients.');
            }
            // what is here now is kept, in case this server already had something worth keeping
            $keep = storage_path('app/backups/before-move-'.now()->format('Ymd-His'));
            mkdir($keep, 0700, true);
            $this->dump($this->central()['database'], $keep.'/central.sql.gz');
            foreach (Tenant::query()->get() as $tenant) {
                if ($databases->exists($tenant->database()->getName())) {
                    $this->dump($tenant->database()->getName(), $keep.'/'.$tenant->id.'.sql.gz');
                }
            }

            // the control panel data: clients, addresses, plans, subscriptions, invoices, staff
            $this->sh('gzip -dc "$IN" | "$MYSQL" --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" "$DB"', ['IN' => $work.'/central.sql.gz', 'DB' => $this->central()['database']]);
            DB::connection(config('tenancy.database.central_connection'))->reconnect();
            $prefix = (string) config('tenancy.database.prefix');
            $moved = 0;
            $wrong = 0;
            foreach (Tenant::query()->orderBy('id')->get() as $i => $tenant) {
                $n = $i + 1;
                if (! isset($manifest['clients'][$tenant->id]) || ! is_file($work.'/clients/'.$tenant->id.'.sql.gz')) {
                    $this->warn("Client #$n is in the list but has no database in the file.");
                    $wrong++;

                    continue;
                }
                // its database is named after this server
                $name = $prefix.$tenant->id;
                $tenant->setInternal('db_name', $name);
                $tenant->saveQuietly();
                if ($databases->exists($name)) {
                    $databases->drop($name);
                }
                $databases->create($name);
                $this->sh('gzip -dc "$IN" | "$MYSQL" --host="$DB_HOST" --port="$DB_PORT" --user="$DB_USER" "$DB"', ['IN' => $work.'/clients/'.$tenant->id.'.sql.gz', 'DB' => $name]);
                // its address under the new domain
                foreach ($tenant->domains as $domain) {
                    if (str_ends_with($domain->domain, '.'.$old)) {
                        $domain->domain = substr($domain->domain, 0, -strlen($old)).$new;
                        $domain->save();
                    }
                    try {
                        $cpanel->enabled() && $cpanel->addSubdomain($domain->domain);
                    } catch (\Throwable $e) {
                        $this->warn("Client #$n: the address could not be made in cPanel (".substr($e->getMessage(), 0, 80).')');
                    }
                }
                if (is_file($files = $work.'/clients/'.$tenant->id.'.files.tgz')) {
                    $dir = storage_path('tenant'.$tenant->id);
                    is_dir($dir) || mkdir($dir, 0750, true);
                    $this->sh('tar xzf "$IN" -C "$DIR"', ['IN' => $files, 'DIR' => $dir]);
                }
                $same = $this->figures($tenant->fresh()) == $manifest['clients'][$tenant->id];
                $same ? $moved++ : $wrong++;
                $this->line(sprintf('Client #%d: %s (%d accounts, %d transactions)', $n, $same ? 'figures match' : 'FIGURES DIFFER', $manifest['clients'][$tenant->id]['accounts'], $manifest['clients'][$tenant->id]['transactions']));
            }
            $this->info(sprintf('Moved %d of %d clients with matching figures; %d need a look. What was here before is in %s', $moved, count($manifest['clients']), $wrong, basename($keep)));

            return $wrong ? self::FAILURE : self::SUCCESS;
        } finally {
            $this->sh('rm -rf "$DIR"', ['DIR' => $work]);
        }
    }
}
