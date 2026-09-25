<?php

namespace App\Services;

use App\Models\Organization;
use App\Models\PaymentMethod;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Service onboarding tenant baru untuk model SaaS:
 * satu server, banyak organisasi (multi-tenant per organization_id).
 */
class TenantOnboardingService
{
    /**
     * Buat Organization baru beserta user SUPERADMIN_HQ pertamanya
     * dalam satu transaksi database.
     *
     * @param  array{name: string, code: string, tax_id?: ?string}  $orgData
     * @param  array{name: string, email: string, username?: ?string, password?: ?string, pin?: ?string}  $adminData
     * @return array{organization: Organization, user: User, password: string}
     */
    public function onboardTenant(array $orgData, array $adminData): array
    {
        return DB::transaction(function () use ($orgData, $adminData) {
            $organization = Organization::create([
                'name' => $orgData['name'],
                'code' => strtoupper($orgData['code']),
                'tax_id' => $orgData['tax_id'] ?? null,
                'is_active' => true,
            ]);

            // Password di-generate otomatis bila tidak diberikan (ditampilkan sekali ke operator).
            $password = $adminData['password'] ?? Str::password(12, symbols: false);

            $admin = User::create([
                'organization_id' => $organization->id,
                'name' => $adminData['name'],
                'username' => $adminData['username'] ?? null,
                'email' => $adminData['email'],
                'password' => $password, // di-hash otomatis oleh cast 'hashed'
                'pin_hash' => ! empty($adminData['pin']) ? Hash::make($adminData['pin']) : null,
                'status' => 'ACTIVE',
            ]);

            $superadminRole = Role::where('name', 'SUPERADMIN_HQ')
                ->whereNull('organization_id')
                ->firstOrFail();

            $admin->roles()->sync([$superadminRole->id]);

            // Seed 3 metode pembayaran berprioritas MUST sesuai PRD-07
            // (BR-POS-16 Cash, BR-POS-17 QRIS, BR-POS-18 Card).
            // Metode Should (e-wallet, transfer, voucher, gift card) dapat
            // diaktifkan superadmin via kelola metode pembayaran.
            $this->seedDefaultPaymentMethods($organization->id);

            return [
                'organization' => $organization,
                'user' => $admin,
                'password' => $password,
            ];
        });
    }

    /**
     * Metode pembayaran default (prioritas Must) untuk tenant baru,
     * supaya kasir langsung bisa memproses transaksi.
     */
    private function seedDefaultPaymentMethods(int $organizationId): void
    {
        $defaults = [
            ['type' => 'CASH', 'name' => 'Tunai (Cash)'],
            ['type' => 'QRIS', 'name' => 'QRIS'],
            ['type' => 'CARD', 'name' => 'Kartu Debit/Kredit (EDC)'],
        ];

        foreach ($defaults as $default) {
            PaymentMethod::firstOrCreate(
                ['organization_id' => $organizationId, 'code' => $default['type']],
                [
                    'name' => $default['name'],
                    'type' => $default['type'],
                    'is_cash' => $default['type'] === 'CASH',
                    'requires_trace_number' => in_array($default['type'], ['CARD'], true),
                    'is_active' => true,
                ]
            );
        }
    }
}
