<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/**
 * [OOS-001] Role KDS Display read-only — di luar PRD-03/FRD-03.
 * Lihat docs/OUT_OF_SCOPE.md.
 *
 * Seeder terpisah (bukan bagian RoleAndPermissionSeeder) agar tidak
 * melakukan sync ulang ke seluruh role yang sudah ada di database.
 */
class KdsDisplayRoleSeeder extends Seeder
{
    public function run(): void
    {
        $permission = Permission::firstOrCreate(
            ['name' => 'fnb:view_kds_display'],
            [
                'guard_name' => 'web',
                'group_name' => 'fnb',
                'description' => 'Melihat layar KDS Display (TV) secara read-only',
            ]
        );

        $role = Role::firstOrCreate(
            ['name' => 'KDS_DISPLAY', 'organization_id' => null],
            [
                'guard_name' => 'web',
                'description' => 'Hanya akses layar KDS Display (TV), read-only',
                'is_system_role' => false,
            ]
        );

        $permissionIds = Permission::whereIn('name', ['auth:login', 'fnb:view_kds_display'])
            ->pluck('id');

        $role->permissions()->sync($permissionIds);
    }
}
