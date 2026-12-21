<?php

namespace App\Tenancy;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/** Create and drop databases: through cPanel when Atlas runs on cPanel, with SQL elsewhere. */
class Databases
{
    public function __construct(private Cpanel $cpanel) {}

    private function db(): Connection
    {
        return DB::connection(config('tenancy.database.central_connection'));
    }

    public function create(string $name): void
    {
        if ($this->cpanel->enabled()) {
            $this->cpanel->createDatabase($name);

            return;
        }
        $this->db()->statement("CREATE DATABASE `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }

    public function drop(string $name): void
    {
        if (! $this->exists($name)) {
            return;
        }
        if ($this->cpanel->enabled()) {
            $this->cpanel->dropDatabase($name);

            return;
        }
        $this->db()->statement("DROP DATABASE `{$name}`");
    }

    public function exists(string $name): bool
    {
        return (bool) $this->db()->select('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?', [$name]);
    }
}
