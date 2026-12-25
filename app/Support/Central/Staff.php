<?php

namespace App\Support\Central;

use App\Models\User;

/** The staff of Fida Technologies and what each role may do in the control panel. */
class Staff
{
    public const ROLES = ['owner' => 'Owner', 'sales' => 'Sales', 'accountant' => 'Accountant', 'support' => 'Support'];

    /** Not listed under a role: only the owner has them (e.g. clients.delete). */
    public const ABILITIES = [
        'owner' => ['*'],
        'sales' => ['dashboard', 'clients.view', 'clients.manage', 'billing.view', 'announcements'],
        'accountant' => ['dashboard', 'clients.view', 'billing.view', 'billing.manage', 'reports'],
        'support' => ['dashboard', 'clients.view', 'tickets', 'announcements', 'enter', 'backups', 'health'],
    ];

    public static function allows(?User $user, string $ability): bool
    {
        if (! $user) {
            return false;
        }
        $mine = self::ABILITIES[$user->staff_role ?: 'owner'] ?? [];

        return in_array('*', $mine, true) || in_array($ability, $mine, true);
    }
}
