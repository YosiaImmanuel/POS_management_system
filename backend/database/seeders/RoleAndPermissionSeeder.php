<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            // Auth & Access
            ['name' => 'auth:login', 'group_name' => 'auth', 'description' => 'Dapat melakukan login ke sistem'],
            ['name' => 'auth:supervisor_override', 'group_name' => 'auth', 'description' => 'Dapat memberikan otorisasi PIN supervisor di kasir'],

            // Organization & Outlet
            ['name' => 'org:view', 'group_name' => 'organization', 'description' => 'Melihat data organisasi'],
            ['name' => 'org:manage', 'group_name' => 'organization', 'description' => 'Mengelola profil organisasi dan brand'],
            ['name' => 'org:create', 'group_name' => 'organization', 'description' => 'Membuat organisasi baru (khusus PLATFORM_ADMIN)'],
            ['name' => 'template:view', 'group_name' => 'organization', 'description' => 'Melihat daftar template konfigurasi outlet (PRD-02)'],
            ['name' => 'template:manage', 'group_name' => 'organization', 'description' => 'Mengelola template konfigurasi outlet (PRD-02)'],
            ['name' => 'distribution:view', 'group_name' => 'organization', 'description' => 'Melihat kelompok outlet & riwayat distribusi konfigurasi (PRD-02)'],
            ['name' => 'distribution:manage', 'group_name' => 'organization', 'description' => 'Mengelola kelompok outlet & publish distribusi konfigurasi (PRD-02)'],
            ['name' => 'override:view', 'group_name' => 'organization', 'description' => 'Melihat kebijakan & daftar override aktif (PRD-02)'],
            ['name' => 'override:manage', 'group_name' => 'organization', 'description' => 'Mengelola kebijakan override & revert override outlet (PRD-02)'],
            ['name' => 'outlet:view', 'group_name' => 'organization', 'description' => 'Melihat daftar outlet'],
            ['name' => 'outlet:manage', 'group_name' => 'organization', 'description' => 'Membuat dan mengedit data outlet'],
            ['name' => 'warehouse:view', 'group_name' => 'organization', 'description' => 'Melihat data gudang'],
            ['name' => 'warehouse:manage', 'group_name' => 'organization', 'description' => 'Mengelola gudang dan central kitchen'],

            // User & RBAC
            ['name' => 'user:view', 'group_name' => 'user', 'description' => 'Melihat daftar pengguna'],
            ['name' => 'user:create', 'group_name' => 'user', 'description' => 'Membuat pengguna baru'],
            ['name' => 'user:update', 'group_name' => 'user', 'description' => 'Mengubah profil, role, scope, dan status (nonaktifkan/aktifkan) pengguna'],
            ['name' => 'role:view', 'group_name' => 'user', 'description' => 'Melihat daftar role'],
            ['name' => 'role:manage', 'group_name' => 'user', 'description' => 'Mengelola role dan matriks permission'],

            // Catalog & Product
            ['name' => 'product:view', 'group_name' => 'catalog', 'description' => 'Melihat katalog produk'],
            ['name' => 'product:create', 'group_name' => 'catalog', 'description' => 'Membuat produk baru'],
            ['name' => 'product:update', 'group_name' => 'catalog', 'description' => 'Mengedit informasi produk dan varian'],
            ['name' => 'product:delete', 'group_name' => 'catalog', 'description' => 'Menonaktifkan produk'],
            ['name' => 'category:manage', 'group_name' => 'catalog', 'description' => 'Mengelola kategori produk'],
            ['name' => 'price:manage', 'group_name' => 'catalog', 'description' => 'Mengelola penetapan harga per outlet'],

            // Customer
            ['name' => 'customer:view', 'group_name' => 'customer', 'description' => 'Melihat database pelanggan'],
            ['name' => 'customer:create', 'group_name' => 'customer', 'description' => 'Menambahkan pelanggan baru'],
            ['name' => 'customer:update', 'group_name' => 'customer', 'description' => 'Mengubah data pelanggan'],
            ['name' => 'customer:delete', 'group_name' => 'customer', 'description' => 'Menghapus data pelanggan'],

            // POS & Order
            ['name' => 'pos:access', 'group_name' => 'pos', 'description' => 'Akses terminal kasir POS'],
            ['name' => 'pos:create_order', 'group_name' => 'pos', 'description' => 'Membuat order pesanan baru'],
            ['name' => 'pos:hold_order', 'group_name' => 'pos', 'description' => 'Menyimpan dan melanjutkan keranjang belanja'],
            ['name' => 'pos:split_bill', 'group_name' => 'pos', 'description' => 'Pecah tagihan pesanan'],
            ['name' => 'pos:apply_discount', 'group_name' => 'pos', 'description' => 'Menerapkan diskon manual'],
            ['name' => 'pos:void_item', 'group_name' => 'pos', 'description' => 'Membatalkan item dalam pesanan'],
            ['name' => 'pos:void_order', 'group_name' => 'pos', 'description' => 'Membatalkan seluruh pesanan kasir'],
            ['name' => 'pos:refund', 'group_name' => 'pos', 'description' => 'Memproses pengembalian dana transaksi'],

            // Payment
            ['name' => 'payment:process', 'group_name' => 'payment', 'description' => 'Memproses pembayaran (Cash, QRIS, EDC)'],
            ['name' => 'payment:void', 'group_name' => 'payment', 'description' => 'Membatalkan transaksi pembayaran'],
            ['name' => 'payment-method:manage', 'group_name' => 'payment', 'description' => 'Mengelola metode pembayaran organisasi (PRD-07)'],

            // Shift & Cash
            ['name' => 'shift:open', 'group_name' => 'shift', 'description' => 'Membuka shift kasir & input kas awal'],
            ['name' => 'shift:close', 'group_name' => 'shift', 'description' => 'Menutup shift kasir & blind count'],
            ['name' => 'shift:cash_in_out', 'group_name' => 'shift', 'description' => 'Mencatat kas masuk dan pengeluaran operasional'],
            ['name' => 'shift:view_summary', 'group_name' => 'shift', 'description' => 'Melihat rekap laporan X/Z-Report kasir'],

            // Inventory
            ['name' => 'inventory:view', 'group_name' => 'inventory', 'description' => 'Melihat saldo stok fisik & pergerakan'],
            ['name' => 'inventory:adjust', 'group_name' => 'inventory', 'description' => 'Melakukan penyesuaian stok rusak/hilang'],
            ['name' => 'inventory:transfer', 'group_name' => 'inventory', 'description' => 'Membuat dan menerima transfer stok antar cabang'],
            ['name' => 'inventory:opname', 'group_name' => 'inventory', 'description' => 'Menjalankan penghitungan stock opname'],

            // Reports & Dashboard
            ['name' => 'report:view_sales', 'group_name' => 'report', 'description' => 'Melihat laporan penjualan dan analitik'],
            ['name' => 'report:view_financial', 'group_name' => 'report', 'description' => 'Melihat laporan finansial & rekonsiliasi'],
            ['name' => 'report:view_audit', 'group_name' => 'report', 'description' => 'Melihat laporan audit & exception (Internal Audit)'],
            ['name' => 'report:export', 'group_name' => 'report', 'description' => 'Mengunduh ekspor data ke Excel/CSV/PDF'],

            // Device Management
            ['name' => 'device:view', 'group_name' => 'device', 'description' => 'Melihat daftar mesin kasir terdaftar'],
            ['name' => 'device:pair', 'group_name' => 'device', 'description' => 'Generate kode pairing aktivasi perangkat'],
            ['name' => 'device:manage', 'group_name' => 'device', 'description' => 'Mengelola register kasir dan konfigurasi printer'],

            // F&B Operations (Fase 2)
            ['name' => 'fnb:view_tables', 'group_name' => 'fnb', 'description' => 'Melihat denah meja, pindah & gabung meja'],
            ['name' => 'fnb:manage_tables', 'group_name' => 'fnb', 'description' => 'Mengelola area, meja, dan layout denah'],
            ['name' => 'fnb:manage_recipes', 'group_name' => 'fnb', 'description' => 'Mengelola resep & BOM produk'],
            ['name' => 'fnb:manage_kds', 'group_name' => 'fnb', 'description' => 'Mengelola stasiun dapur & routing kategori'],
            ['name' => 'fnb:operate_kds', 'group_name' => 'fnb', 'description' => 'Mengoperasikan layar KDS & update status tiket'],

            // Purchasing & Supplier (Fase 2 - FRD-14)
            ['name' => 'purchasing:view', 'group_name' => 'purchasing', 'description' => 'Melihat supplier, PO, dan penerimaan barang'],
            ['name' => 'purchasing:manage', 'group_name' => 'purchasing', 'description' => 'Membuat & mengelola supplier dan purchase order'],
            ['name' => 'purchasing:approve', 'group_name' => 'purchasing', 'description' => 'Menyetujui purchase order (manajer)'],
            ['name' => 'purchasing:receive', 'group_name' => 'purchasing', 'description' => 'Mencatat penerimaan barang fisik di gudang (GRN)'],

            // Retail Operations (Fase 2 - FRD-21)
            ['name' => 'retail:view', 'group_name' => 'retail', 'description' => 'Melihat batch, kadaluarsa, serial, dan stok antar cabang'],
            ['name' => 'retail:return', 'group_name' => 'retail', 'description' => 'Memproses retur / tukar barang pelanggan di kasir'],
            ['name' => 'retail:manage', 'group_name' => 'retail', 'description' => 'Mendaftarkan nomor seri produk'],
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm['name']], $perm);
        }

        // Roles Definition
        $roles = [
            'SUPERADMIN_HQ' => [
                'description' => 'Akses penuh ke seluruh sistem tanpa batasan outlet',
                'is_system_role' => true,
                // Permission platform (platform:*) sengaja tidak diwariskan ke HQ:
                // PLATFORM_ADMIN berada di atas semua tenant (PlatformAdminSeeder).
                'permissions' => Permission::where('group_name', '!=', 'platform')->pluck('name')->toArray(),
            ],
            'FINANCE_HEAD' => [
                'description' => 'Head of Finance: mengelola metode pembayaran & melihat laporan finansial (PRD-07)',
                'is_system_role' => false,
                'permissions' => [
                    'auth:login', 'org:view', 'outlet:view',
                    'payment-method:manage',
                    'payment:process', 'payment:void',
                    // Approver belanja org-wide (PRD-14 + PRD-16 BRU-17).
                    'purchasing:view', 'purchasing:approve',
                    'report:view_sales', 'report:view_financial', 'report:export',
                ],
            ],
            'BRAND_MANAGER' => [
                'description' => 'Mengelola brand, katalog produk, dan laporan cabang dalam brand terkait',
                'is_system_role' => false,
                // Tanpa org:view — Brand Manager tidak mengelola profil organisasi,
                // daftar brand, maupun daftar region (brand miliknya ada di payload login).
                'permissions' => [
                    'outlet:view', 'product:view', 'product:create', 'product:update',
                    'category:manage', 'price:manage', 'customer:view', 'report:view_sales', 'report:export',
                    'fnb:manage_recipes',
                    // Approver PO outlet brand-nya (budget owner); pembuatan PO tetap
                    // di outlet manager, jadi tidak ada self-approval.
                    'purchasing:view', 'purchasing:approve',
                    // Governance HQ (template & distribusi) tidak diberikan ke brand.
                    // Override tetap read-only untuk memantau outlet brand-nya.
                    'override:view',
                ],
            ],
            'AREA_MANAGER' => [
                // Satu-satunya job Regional Manager di dokumen adalah MELIHAT data
                // sesuai region (PRD-10:86, acceptance PRD-10:728). Tidak ada job
                // mengelola staf, gudang, brand, region, atau override — semuanya
                // milik HQ (PRD-02) — jadi permission-nya sengaja read-only.
                'description' => 'Regional Manager: melihat data outlet pada region yang ditugaskan',
                'is_system_role' => false,
                'permissions' => [
                    'auth:login',
                    'outlet:view',
                    'report:view_sales', 'report:export',
                ],
            ],
            'STORE_MANAGER' => [
                'description' => 'Manajer toko dengan wewenang operasional penuh dan otorisasi supervisor',
                'is_system_role' => false,
                'permissions' => [
                    'auth:login', 'auth:supervisor_override', 'outlet:view', 'warehouse:view', 'warehouse:manage',
                    // Outlet Manager mengelola staf outletnya sendiri (PRD-03) —
                    // batas role & outlet ditegakkan RoleScope di backend.
                    'user:view', 'user:create', 'user:update', 'role:view',
                    'product:view', 'customer:view', 'customer:create', 'customer:update', 'customer:delete',
                    'pos:access', 'pos:create_order', 'pos:hold_order', 'pos:split_bill', 'pos:apply_discount',
                    'pos:void_item', 'pos:void_order', 'pos:refund', 'payment:process', 'payment:void',
                    'shift:open', 'shift:close', 'shift:cash_in_out', 'shift:view_summary',
                    'inventory:view', 'inventory:adjust', 'inventory:transfer', 'inventory:opname',
                    'report:view_sales', 'report:export', 'device:view', 'device:manage', 'price:manage',
                    // Outlet Manager hanya memantau override outletnya sendiri (PRD-02 BR-HQ-08).
                    'override:view',
                    'fnb:view_tables', 'fnb:manage_tables', 'fnb:manage_recipes', 'fnb:manage_kds', 'fnb:operate_kds',
                    // Pembuat PO tidak memegang izin approve — approval oleh Brand
                    // Manager/Finance Head (PRD-16 BRU-17: approver ≠ actor).
                    'purchasing:view', 'purchasing:manage', 'purchasing:receive',
                    'retail:view', 'retail:return', 'retail:manage',
                ],
            ],
            'CASHIER' => [
                'description' => 'Staf kasir operasional transaksi harian',
                'is_system_role' => false,
                'permissions' => [
                    'auth:login', 'product:view', 'customer:view', 'customer:create',
                    'pos:access', 'pos:create_order', 'pos:hold_order', 'pos:split_bill',
                    'payment:process', 'shift:open', 'shift:close', 'shift:cash_in_out', 'shift:view_summary',
                    'fnb:view_tables',
                    'retail:view', 'retail:return',
                ],
            ],
            'KITCHEN_STAFF' => [
                'description' => 'Staf dapur penerima tiket KDS',
                'is_system_role' => false,
                'permissions' => [
                    'auth:login', 'pos:access', 'fnb:operate_kds',
                ],
            ],
            'WAITER' => [
                'description' => 'Pramusaji pencatat pesanan meja',
                'is_system_role' => false,
                'permissions' => [
                    'auth:login', 'product:view', 'pos:access', 'pos:create_order', 'pos:hold_order',
                    'fnb:view_tables',
                ],
            ],
            'AUDITOR' => [
                'description' => 'Akses pemeriksaan laporan dan log audit (Read-Only)',
                'is_system_role' => false,
                'permissions' => [
                    'org:view', 'outlet:view', 'user:view', 'product:view', 'customer:view',
                    'inventory:view', 'report:view_sales', 'report:view_financial', 'report:view_audit', 'report:export',
                ],
            ],
        ];

        foreach ($roles as $roleName => $roleData) {
            $role = Role::firstOrCreate(
                ['name' => $roleName, 'organization_id' => null],
                [
                    'guard_name' => 'web',
                    'description' => $roleData['description'],
                    'is_system_role' => $roleData['is_system_role'],
                ]
            );

            $permIds = Permission::whereIn('name', $roleData['permissions'])->pluck('id');
            $role->permissions()->sync($permIds);
        }
    }
}
