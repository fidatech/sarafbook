<?php

namespace App\Console\Commands;

use App\Tenancy\Cpanel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Stancl\Tenancy\Database\Models\Domain;

/** Every client address must open as secure. Runs each hour; an address without a good certificate gets one. */
class CheckCertificates extends Command
{
    protected $signature = 'atlas:ssl {domain? : only this address} {--check : only look, repair nothing}';

    protected $description = 'Check the certificate of every client address and repair the ones that are not secure';

    public function handle(Cpanel $cpanel): int
    {
        $domains = $this->argument('domain') ? collect([$this->argument('domain')]) : Domain::query()->orderBy('id')->pluck('domain');
        $bad = $domains->reject(fn (string $d) => $cpanel->isSecure($d))->values();
        $this->info('Secure: '.($domains->count() - $bad->count()).' of '.$domains->count());
        if ($bad->isEmpty()) {
            return self::SUCCESS;
        }
        $this->warn('Not secure: '.$bad->implode(', '));
        if ($this->option('check') || ! $cpanel->enabled()) {
            return self::FAILURE;
        }
        Log::warning('Addresses without a good certificate', $bad->all());
        foreach ($bad as $domain) {
            try {
                $this->line($domain.': '.($cpanel->installCertificate($domain) ? 'certificate installed' : 'left to AutoSSL'));
            } catch (RuntimeException $e) {
                $this->line($domain.': '.$e->getMessage());   // e.g. an outside domain that is not on this account
            }
        }
        try {
            $cpanel->startAutoSsl();
        } catch (RuntimeException $e) {
            $this->line($e->getMessage());
        }

        return self::SUCCESS;
    }
}
