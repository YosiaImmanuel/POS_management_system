<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Device;
use App\Models\Organization;
use App\Models\Outlet;
use App\Models\Region;
use App\Models\Register;
use App\Models\Role;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class InitialOrganizationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Organization
        $org = Organization::firstOrCreate(
            ['code' => 'RKN'],
            [
                'name' => 'PT Rasa Kuliner Nusantara',
                'tax_id' => '01.234.567.8-901.000',
                'is_active' => true,
            ]
        );

        // 2. Brand
        $brand = Brand::firstOrCreate(
            ['organization_id' => $org->id, 'code' => 'NB'],
            [
                'name' => 'Nusantara Bistro',
                'logo_url' => null,
                'is_active' => true,
            ]
        );

        // 3. Region
        $region = Region::firstOrCreate(
            ['organization_id' => $org->id, 'code' => 'JKT'],
            [
                'name' => 'DKI Jakarta',
            ]
        );

        // 4. Outlet
        $outlet = Outlet::firstOrCreate(
            ['organization_id' => $org->id, 'code' => 'NB-JKT-01'],
            [
                'brand_id' => $brand->id,
                'region_id' => $region->id,
                'name' => 'Nusantara Bistro - Sudirman',
                'address' => 'Jl. Jend. Sudirman Kav. 52, SCBD, Jakarta Selatan',
                'phone' => '021-5551234',
                'email' => 'sudirman@nusantarabistro.com',
                'timezone' => 'Asia/Jakarta',
                'currency' => 'IDR',
                'tax_rate' => 10.00,
                'service_charge_rate' => 5.00,
                'status' => 'ACTIVE',
                'operating_hours' => [
                    'monday' => ['open' => '10:00', 'close' => '22:00'],
                    'tuesday' => ['open' => '10:00', 'close' => '22:00'],
                    'wednesday' => ['open' => '10:00', 'close' => '22:00'],
                    'thursday' => ['open' => '10:00', 'close' => '22:00'],
                    'friday' => ['open' => '10:00', 'close' => '23:00'],
                    'saturday' => ['open' => '10:00', 'close' => '23:00'],
                    'sunday' => ['open' => '10:00', 'close' => '22:00'],
                ],
            ]
        );

        // 5. Warehouse
        $warehouse = Warehouse::firstOrCreate(
            ['organization_id' => $org->id, 'code' => 'WH-NB-01'],
            [
                'outlet_id' => $outlet->id,
                'name' => 'Gudang Utama Sudirman',
                'type' => 'STORE_STORAGE',
                'is_active' => true,
            ]
        );

        // 6. Register Kasir
        $register = Register::firstOrCreate(
            ['outlet_id' => $outlet->id, 'register_number' => 'REG-01'],
            [
                'name' => 'Kasir Utama 1',
                'is_active' => true,
            ]
        );

        // 7. Device POS Terdaftar
        Device::firstOrCreate(
            ['device_uid' => 'DEV-POS-001'],
            [
                'outlet_id' => $outlet->id,
                'register_id' => $register->id,
                'device_name' => 'Terminal POS Utama Sudirman',
                'platform' => 'WEB',
                'app_version' => '1.0.0',
                'status' => 'ACTIVE',
                'last_heartbeat_at' => now(),
                'ip_address' => '127.0.0.1',
            ]
        );

        // 8. Users
        $superadminRole = Role::where('name', 'SUPERADMIN_HQ')->first();
        $managerRole = Role::where('name', 'STORE_MANAGER')->first();
        $cashierRole = Role::where('name', 'CASHIER')->first();

        // 8a. Superadmin HQ
        $superadmin = User::firstOrCreate(
            ['email' => 'admin@pos.com'],
            [
                'organization_id' => $org->id,
                'name' => 'Super Administrator HQ',
                'username' => 'superadmin',
                'phone' => '081234567890',
                'password' => Hash::make('password123'),
                'pin_hash' => Hash::make('123456'),
                'status' => 'ACTIVE',
            ]
        );
        $superadmin->roles()->sync([$superadminRole->id]);

        // 8b. Store Manager
        $manager = User::firstOrCreate(
            ['email' => 'manager@pos.com'],
            [
                'organization_id' => $org->id,
                'name' => 'Budi Santoso (Store Manager)',
                'username' => 'budi_manager',
                'phone' => '081298765432',
                'password' => Hash::make('password123'),
                'pin_hash' => Hash::make('112233'),
                'status' => 'ACTIVE',
            ]
        );
        $manager->roles()->sync([$managerRole->id]);
        $manager->outlets()->syncWithoutDetaching([$outlet->id => ['is_primary' => true]]);

        // 8c. Cashier
        $cashier = User::firstOrCreate(
            ['email' => 'cashier@pos.com'],
            [
                'organization_id' => $org->id,
                'name' => 'Siti Rahma (Kasir)',
                'username' => 'siti_cashier',
                'phone' => '081311223344',
                'password' => Hash::make('password123'),
                'pin_hash' => Hash::make('998877'),
                'status' => 'ACTIVE',
            ]
        );
        $cashier->roles()->sync([$cashierRole->id]);
        $cashier->outlets()->syncWithoutDetaching([$outlet->id => ['is_primary' => true]]);
    }
}
