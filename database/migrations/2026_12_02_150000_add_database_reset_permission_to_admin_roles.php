<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;

/**
 * Give "Database Reset" to admin roles that can already run migrations (top-level admins).
 */
return new class extends Migration
{
    public function up(): void
    {
        Role::query()
            ->where('can_access_admin', true)
            ->each(function (Role $role) {
                $permissions = is_array($role->permissions) ? $role->permissions : [];

                if (in_array('database_migration', $permissions, true) && ! in_array('database_reset', $permissions, true)) {
                    $permissions[] = 'database_reset';
                    $role->update(['permissions' => array_values($permissions)]);
                }
            });
    }

    public function down(): void
    {
        Role::query()
            ->where('can_access_admin', true)
            ->each(function (Role $role) {
                if (! is_array($role->permissions)) {
                    return;
                }

                $role->update([
                    'permissions' => array_values(array_filter($role->permissions, fn ($key) => $key !== 'database_reset')),
                ]);
            });
    }
};
