<?php

namespace App\Tenancy;

use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\TenantDatabaseManagers\MySQLDatabaseManager;

/** stancl/tenancy's MySQL manager, but on cPanel the client databases are made through the cPanel API. */
class DatabaseManager extends MySQLDatabaseManager
{
    public function createDatabase(TenantWithDatabase $tenant): bool
    {
        app(Databases::class)->create($tenant->database()->getName());

        return true;
    }

    public function deleteDatabase(TenantWithDatabase $tenant): bool
    {
        app(Databases::class)->drop($tenant->database()->getName());

        return true;
    }
}
