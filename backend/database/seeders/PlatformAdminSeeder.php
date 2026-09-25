<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PlatformAdminSeeder extends Seeder
{
    /**
     * Seed role & akun Platform Admin (operator penyedia SaaS).
     * Platform admin berada DI ATAS semua tenant dan tidak terikat organisasi mana pun.
     */
    public function run(): void
    {
        // 1. Permissions khusus platform
        $permissions = [
            ['name' => 'platform:view', 'group_name' => 'platform', 'description' => 'Melihat daftar organisasi tenant dari panel platform'],
            ['name' => 'platform:manage', 'group_name' => 'platform', 'description' => 'Onboarding, suspend, dan aktivasi organisasi tenant'],
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm['name']], $perm);
        }

        // 2. Role system global PLATFORM_ADMIN (organization_id = NULL)
        $role = Role::firstOrCreate(
            ['name' => 'PLATFORM_ADMIN', 'organization_id' => null],
            [
                'guard_name' => 'web',
                'description' => 'Operator platform SaaS: mengelola onboarding & status tenant, di luar semua organisasi',
                'is_system_role' => true,
            ]
        );
        $role->permissions()->sync(Permission::whereIn('name', ['platform:view', 'platform:manage'])->pluck('id'));

        // 3. Akun platform admin default (kredensial dari .env)
        $email = env('PLATFORM_ADMIN_EMAIL', 'platform@pos.com');
        $password = env('PLATFORM_ADMIN_PASSWORD', 'platform123');

        $admin = User::firstOrCreate(
            ['email' => $email],
            [
                'organization_id' => null,
                'name' => 'Platform Administrator',
                'username' => 'platform_admin',
                'password' => Hash::make($password),
                'pin_hash' => Hash::make('123456'),
                'status' => 'ACTIVE',
            ]
        );
        $admin->roles()->syncWithoutDetaching([$role->id]);
    }
}
