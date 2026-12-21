<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\LegacyImport\LegacyImportRunner;
use Illuminate\Console\Command;

class ImportLegacy extends Command
{
    protected $signature = 'atlas:import-legacy
        {tenant : Client id (slug), e.g. kochai}
        {file : Path to the old system\'s .sql dump}
        {--create= : Create the client with this name if it does not exist}
        {--domain= : Domain for a newly created client}
        {--currency=* : Confirm an old currency, oldId=CODE (e.g. 18=KWD)}
        {--rate=* : Units per USD for a currency, CODE=RATE (e.g. EUR=0.92)}
        {--precheck : Only load the file and show the pre-check report}
        {--report= : Write the full JSON report to this path}';

    protected $description = 'Import an old Sarafi system SQL dump into a client database and reconcile every balance';

    public function handle(LegacyImportRunner $runner): int
    {
        ini_set('memory_limit', '2G');
        set_time_limit(0);
        $runner->onProgress(fn ($m) => $this->line("  <fg=gray>{$m}</>"));

        $file = $this->argument('file');
        if (! is_file($file)) {
            $this->error("File not found: $file");

            return self::FAILURE;
        }

        if ($this->option('precheck')) {
            $pre = $runner->precheck($file);
            $this->printPrecheck($pre);
            $this->writeReport(['precheck' => $pre]);

            return empty($pre['blocking']) ? self::SUCCESS : self::FAILURE;
        }

        $tenant = Tenant::find($this->argument('tenant'));
        if (! $tenant) {
            if (! $this->option('create')) {
                $this->error('Client not found. Pass --create="Client name" to create it.');

                return self::FAILURE;
            }
            $tenant = Tenant::create(['id' => $this->argument('tenant'), 'name' => $this->option('create')]);
            if ($this->option('domain')) {
                $tenant->domains()->create(['domain' => $this->option('domain')]);
            }
            $this->info("Created client {$tenant->id}.");
        }

        $options = ['currency_codes' => [], 'rates' => []];
        foreach ($this->option('currency') as $pair) {
            [$id, $code] = array_map('trim', explode('=', $pair, 2) + [1 => null]);
            $options['currency_codes'][(int) $id] = strtoupper((string) $code);
        }
        foreach ($this->option('rate') as $pair) {
            [$code, $rate] = array_map('trim', explode('=', $pair, 2) + [1 => null]);
            $options['rates'][strtoupper($code)] = $rate;
        }

        $record = $runner->import($tenant, $file, $options);

        if ($record->precheck) {
            $this->printPrecheck($record->precheck);
        }
        $report = $record->report ?? [];
        if (! empty($report['checks'])) {
            $this->newLine();
            $this->table(['Check', 'Compared', 'Differences', 'Result'], array_map(fn ($c) => [
                $c['name'], number_format($c['compared']), $c['mismatches'], $c['passed'] ? '<fg=green>passed</>' : '<fg=red>FAILED</>',
            ], $report['checks']));
        }
        foreach ($report['notes'] ?? [] as $note) {
            $this->line("  • $note");
        }
        $this->writeReport(['import_id' => $record->id, 'status' => $record->status, 'error' => $record->error, 'precheck' => $record->precheck, 'report' => $report]);

        if ($record->status !== 'succeeded') {
            $this->error('Import failed, nothing was kept: '.$record->error);
            foreach ($report['checks'] ?? [] as $c) {
                if (! $c['passed']) {
                    $this->line("  {$c['name']}: ".json_encode(array_slice($c['examples'], 0, 5), JSON_UNESCAPED_UNICODE));
                }
            }

            return self::FAILURE;
        }

        $c = $report['counts'];
        $this->info("Imported {$c['transactions']} ledger rows ({$c['voided']} voided), {$c['accounts']} accounts, {$c['hawalas']} hawalas, {$c['exchanges']} exchanges, {$c['users']} users in {$report['seconds']}s. Every check passed.");

        return self::SUCCESS;
    }

    private function printPrecheck(array $pre): void
    {
        $this->newLine();
        $this->line('<options=bold>Pre-check</>'.(isset($pre['company']['name']) ? ' — '.$pre['company']['name'] : ''));
        foreach ($pre['counts'] ?? [] as $k => $v) {
            $this->line(sprintf('  %-16s %s', $k, number_format($v)));
        }
        if (! empty($pre['date_range'])) {
            $this->line('  dates            '.implode(' → ', array_map('strval', $pre['date_range'])));
        }
        if (! empty($pre['currencies'])) {
            $this->table(['Old id', 'Name', 'Symbol', 'Old rate', 'Matched', 'Rate OK'], array_map(fn ($c) => [
                $c['legacy_id'], $c['name'], $c['symbol'], $c['rate'], $c['code'] ?? '<fg=red>?</>', $c['rate_ok'] ? 'yes' : '<fg=yellow>no</>',
            ], $pre['currencies']));
        }
        foreach ($pre['issues'] ?? [] as $i) {
            $this->line("  <fg=yellow>!</> {$i['message']}".($i['count'] ? " ({$i['count']})" : ''));
        }
        foreach ($pre['blocking'] ?? [] as $b) {
            $this->line("  <fg=red>✗</> $b");
        }
    }

    private function writeReport(array $data): void
    {
        if ($path = $this->option('report')) {
            file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            $this->line("Report written to $path");
        }
    }
}
