<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the permissions listed in config/admin.php. Safe to run again, in production too.
 */
class AccessSeeder extends Seeder
{
    public function run(PermissionRegistrar $registrar): void
    {
        $registrar->forgetCachedPermissions();

        foreach (config('admin.modules') as $name => $module) {
            foreach ($module['abilities'] as $ability) {
                Permission::findOrCreate("{$name}.{$ability}");
            }
        }

        Role::findOrCreate(User::ADMIN_ROLE);

        $registrar->forgetCachedPermissions();
    }
}
