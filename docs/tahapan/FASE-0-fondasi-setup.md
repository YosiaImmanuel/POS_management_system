# FASE 0: Fondasi, Organisasi, Akses & Manajemen Perangkat

> **Fokus Utama:** Menyediakan fondasi identitas, struktur kepemilikan bisnis bertingkat (*organization hierarchy*), hak akses (*RBAC & scope isolation*), serta registrasi mesin kasir (*POS registers/devices*).  
> **Modul Terkait:** FRD-01 (Auth), FRD-02 (Org & Outlet), FRD-03 (User & RBAC), FRD-19 (Device Management).  
> **Estimasi Prioritas:** P0 (Must Have - Prasyarat Mutlak Sebelum Transaksi).

---

## 1. Tujuan & Strategi Implementasi

Sebelum transaksi atau katalog dibuat, sistem membutuhkan kepastian:
1. **Siapa yang mengakses?** (Pengguna terverifikasi melalui autentikasi aman, token session, dan MFA/PIN untuk tindakan berisiko tinggi).
2. **Apa yang boleh dilakukan?** (Role & permission granular, misal: kasir tidak boleh mengedit harga master).
3. **Di mana aksi dilakukan?** (Cakupan organisasi: HQ melihat seluruh outlet, Store Manager hanya melihat outlet miliknya).
4. **Dari perangkat mana transaksi kasir berlangsung?** (Mesin register POS terdaftar dan berpasangan dengan outlet fisik tertentu).

---

## 2. Peta Urutan Pengerjaan Fase 0

```mermaid
flowchart LR
    Step1["0.1 Struktur Organisasi<br>(FRD-02)"] --> Step2["0.2 Role & Permission<br>(FRD-03)"]
    Step2 --> Step3["0.3 Autentikasi & Akun<br>(FRD-01)"]
    Step3 --> Step4["0.4 Registrasi Perangkat POS<br>(FRD-19)"]
```

---

## 3. Checklist Tugas Per Modul

### 3.1 Modul 0.1: Organization & Outlet Management (FRD-02)
*Mengelola struktur hierarki bisnis: Organisasi (Tenant) → Brand → Region → Outlet/Cabang → Warehouse/Central Kitchen.*

#### Checklist Backend (Laravel)
- [ ] **Migration Database Schema**:
  - [ ] Tabel `organizations` (`id`, `name`, `code`, `tax_id`, `is_active`, `timestamps`).
  - [ ] Tabel `brands` (`id`, `organization_id`, `name`, `code`, `logo_url`, `is_active`, `timestamps`).
  - [ ] Tabel `regions` (`id`, `organization_id`, `name`, `code`, `timestamps`).
  - [ ] Tabel `outlets` (`id`, `organization_id`, `brand_id`, `region_id`, `code`, `name`, `address`, `phone`, `email`, `timezone`, `currency`, `tax_rate`, `service_charge_rate`, `status [ACTIVE, INACTIVE, SUSPENDED]`, `operating_hours [JSON]`, `timestamps`).
  - [ ] Tabel `warehouses` (`id`, `organization_id`, `outlet_id [nullable]`, `code`, `name`, `type [STORE_STORAGE, CENTRAL_WAREHOUSE, CENTRAL_KITCHEN]`, `is_active`, `timestamps`).
  - [ ] Tabel `outlet_settings` (`id`, `outlet_id`, `setting_key`, `setting_value [JSON]`, `timestamps`).
- [ ] **Eloquent Models & Relationships**:
  - [ ] Model `Organization` (hasMany: Brands, Regions, Outlets).
  - [ ] Model `Brand` (belongsTo: Organization, hasMany: Outlets).
  - [ ] Model `Region` (belongsTo: Organization, hasMany: Outlets).
  - [ ] Model `Outlet` (belongsTo: Organization, Brand, Region; hasMany: Warehouses, Registers).
  - [ ] Model `Warehouse` (belongsTo: Organization, Outlet).
- [ ] **Form Requests & Validations**:
  - [ ] `CreateOutletRequest` (kode outlet unik per organisasi, validasi timezone, format nomor telepon, jam operasional).
  - [ ] `UpdateOutletRequest` & `UpdateOutletSettingsRequest`.
  - [ ] Validasi relasi (Brand dan Region harus berada di Organisasi yang sama).
- [ ] **API Controllers & Routing**:
  - [ ] `GET /api/v1/organizations` & `GET /api/v1/organizations/{id}`.
  - [ ] CRUD API untuk Brands: `/api/v1/brands`.
  - [ ] CRUD API untuk Regions: `/api/v1/regions`.
  - [ ] CRUD API untuk Outlets: `/api/v1/outlets` (support filter by brand, region, status).
  - [ ] CRUD API untuk Warehouses: `/api/v1/warehouses`.
  - [ ] `PUT /api/v1/outlets/{id}/settings` (konfigurasi tarif pajak/service, jam buka).

#### Checklist Frontend (Nuxt.js)
- [ ] **State & Store (Pinia)**:
  - [ ] `useOrganizationStore`: Menyimpan list outlet aktif, brand, dan selected active outlet context.
- [ ] **Halaman Web (Backoffice / HQ Admin)**:
  - [ ] `pages/admin/organization/index.vue`: Profil organisasi & detail bisnis.
  - [ ] `pages/admin/outlets/index.vue`: Tabel daftar outlet dengan search, filter region/brand, badge status.
  - [ ] `pages/admin/outlets/create.vue` & `pages/admin/outlets/[id]/edit.vue`: Form input data outlet, peta alamat, konfigurasi pajak, dan jam buka.
  - [ ] `pages/admin/warehouses/index.vue`: Pengelolaan gudang & dapur pusat per outlet.
- [ ] **Komponen UI**:
  - [ ] `OutletSelectorDropdown.vue`: Dropdown switch outlet aktif di navbar untuk admin multi-cabang.
  - [ ] `OperatingHoursInput.vue`: Komponen pemilihan jam buka/tutup per hari (Senin–Minggu).
  - [ ] `StatusBadge.vue`: Visual status aktif/nonaktif/suspend.

---

### 3.2 Modul 0.2: User, Role & Permission Management (FRD-03)
*Mengatur hak akses pengguna sistem berbasis RBAC (Role-Based Access Control) dan batasan data (Scope Organisasi/Outlet).*

#### Checklist Backend (Laravel)
- [ ] **Migration Database Schema**:
  - [ ] Tabel `roles` (`id`, `organization_id [nullable for global]`, `name`, `guard_name`, `description`, `is_system_role`, `timestamps`).
  - [ ] Tabel `permissions` (`id`, `name`, `guard_name`, `group_name`, `description`, `timestamps`).
  - [ ] Tabel pivot `role_has_permissions` (`role_id`, `permission_id`).
  - [ ] Tabel pivot `user_has_roles` (`user_id`, `role_id`).
  - [ ] Tabel `user_outlet_scopes` (`id`, `user_id`, `outlet_id`, `is_primary`, `timestamps`) — membatasi outlet mana saja yang bisa diakses staf.
- [ ] **Database Seeder**:
  - [ ] Seeder Master Permissions (granular: `pos:view`, `pos:order`, `pos:void`, `pos:discount`, `inventory:view`, `inventory:adjust`, `report:export`, dll.).
  - [ ] Seeder Default Roles: `SUPERADMIN_HQ`, `BRAND_MANAGER`, `AREA_MANAGER`, `STORE_MANAGER`, `CASHIER`, `KITCHEN_STAFF`, `WAITER`, `AUDITOR`.
- [ ] **Eloquent Models & Trait**:
  - [ ] Implementasi Trait `HasRolesAndPermissions` atau integrasi `spatie/laravel-permission`.
  - [ ] Scope Eloquent `OrganizationScope` & `OutletScope`: memfilter record query otomatis sesuai outlet/organisasi pengguna login.
- [ ] **API Controllers & Routing**:
  - [ ] CRUD `/api/v1/roles` (dengan daftar permission terlampir).
  - [ ] `GET /api/v1/permissions` (list seluruh izin sistem dikelompokkan berdasarkan modul).
  - [ ] CRUD `/api/v1/users` (buat pengguna, assign role, assign cakupan outlet).
  - [ ] `POST /api/v1/users/{id}/change-status` (aktifkan/nonaktifkan/suspend akun).
  - [ ] `POST /api/v1/users/{id}/reset-password`.

#### Checklist Frontend (Nuxt.js)
- [ ] **Halaman Web (Backoffice)**:
  - [ ] `pages/admin/users/index.vue`: Daftar staf/pengguna, avatar, role, outlet assigned, filter status.
  - [ ] `pages/admin/users/create.vue` & `[id]/edit.vue`: Form pembuatan user, pemilihan multi-outlet scope, pemilihan role, dan input PIN kasir (6 digit).
  - [ ] `pages/admin/roles/index.vue`: Daftar role sistem dan custom role.
  - [ ] `pages/admin/roles/create.vue` & `[id]/edit.vue`: Matriks checklist permission per modul (Check all, accordion group).
- [ ] **Komponen UI**:
  - [ ] `PermissionMatrix.vue`: Komponen grid checklist permission per modul yang interaktif.
  - [ ] `UserOutletScopeAssigner.vue`: Multi-select pemilihan outlet yang dapat diakses staf.
  - [ ] Directive atau Composable `v-can="'permission:name'"` dan `can(permission)` untuk menyembunyikan/menonaktifkan tombol UI.

---

### 3.3 Modul 0.3: Authentication & Access (FRD-01)
*Autentikasi multi-guard (Web Backoffice & Kasir POS), sesi login, token JWT/Sanctum, autentikasi berlapis (Layered Auth/PIN), dan proteksi resource 401/403.*

#### Checklist Backend (Laravel)
- [ ] **Migration & Schema Setup**:
  - [ ] Tabel `users` (`id`, `organization_id`, `name`, `username`, `email`, `phone`, `password`, `pin_hash [nullable, 6 digit untuk POS]`, `status [ACTIVE, INACTIVE, SUSPENDED]`, `last_login_at`, `failed_login_attempts`, `locked_until`, `timestamps`).
  - [ ] Konfigurasi `Laravel Sanctum` / Personal Access Tokens dengan expiry token yang terdefinisi.
- [ ] **Security & Business Rules**:
  - [ ] Rate limiting login (mencegah brute-force password/PIN, lock akun setelah 5x gagal).
  - [ ] Support login via: `email/username + password` (HQ Web) dan `PIN / Cashier Code` (POS Terminal).
  - [ ] Mekanisme Layered Authentication (verifikasi ulang password/supervisor PIN untuk aksi berisiko tinggi seperti void/refund).
  - [ ] Logging aktivitas login/logout ke database audit trail.
- [ ] **Middleware & Policies**:
  - [ ] Middleware `EnsureTokenIsValid` (handle 401 Unauthorized bila token expired/revoked).
  - [ ] Middleware `CheckUserPermission` & `CheckActiveOutlet` (handle 403 Forbidden).
  - [ ] Middleware `EnsureAccountActive` (blokir akses user suspend/nonaktif seketika).
- [ ] **API Endpoints**:
  - [ ] `POST /api/v1/auth/login` (kembalikan access_token, user profile, role, list permissions, dan available outlet scopes).
  - [ ] `POST /api/v1/auth/pos-login` (login cepat kasir via PIN perangkat).
  - [ ] `POST /api/v1/auth/verify-supervisor` (autentikasi berlapis untuk persetujuan supervisor di kasir).
  - [ ] `POST /api/v1/auth/logout` (revoke active token).
  - [ ] `GET /api/v1/auth/me` (refresh data sesi pengguna saat ini).
  - [ ] `POST /api/v1/auth/switch-outlet` (berganti outlet aktif bagi pengguna multi-outlet).

#### Checklist Frontend (Nuxt.js)
- [ ] **Auth Store & Client Middleware**:
  - [ ] `useAuthStore` (token, user, currentOutlet, permissions array, isAuthenticated).
  - [ ] Middleware Nuxt `auth.global.ts` (mengarahkan user belum login ke `/login`).
  - [ ] Middleware `permission.ts` (mencegah akses halaman di luar izin).
  - [ ] Axios/Fetch Interceptor (otomatis sematkan `Authorization: Bearer <token>` dan redirect ke `/login` jika respons 401).
- [ ] **Layar Sesuai FRD-01 (Screen Inventory)**:
  - [ ] `pages/login.vue` (SC-AUTH-01: Form login standar email/password dengan toggle remember me).
  - [ ] `pages/pos/login.vue` (Layar login kasir numpad PIN 6 digit yang responsif touchscreen).
  - [ ] `components/auth/LayeredAuthModal.vue` (SC-AUTH-02: Modal popup PIN supervisor ketika kasir memicu aksi sensitif).
  - [ ] `components/auth/SessionExpiredModal.vue` (SC-AUTH-03: Modal peringatan sesi berakhir).
  - [ ] `pages/error/401.vue` (SC-AUTH-04: Layar unauthorized).
  - [ ] `pages/error/403.vue` (SC-AUTH-05: Layar forbidden hak akses tidak cukup).
  - [ ] `components/auth/LogoutConfirmModal.vue` (SC-AUTH-06: Dialog konfirmasi keluar).

---

### 3.4 Modul 0.4: Device Management (FRD-19)
*Mendaftarkan mesin kasir (POS Register/Terminal), binding dengan outlet fisik, kode pairing/aktivasi, dan status perangkat.*

#### Checklist Backend (Laravel)
- [ ] **Migration Database Schema**:
  - [ ] Tabel `registers` (`id`, `outlet_id`, `register_number [e.g. REG-01]`, `name`, `is_active`, `current_shift_id [nullable]`, `timestamps`).
  - [ ] Tabel `devices` (`id`, `register_id [nullable]`, `outlet_id`, `device_uid [UUID/Fingerprint]`, `device_name`, `platform [ANDROID, WINDOWS, WEB, IOS]`, `app_version`, `pairing_code [hash/string 6-8 char]`, `pairing_code_expires_at`, `status [PENDING_PAIRING, ACTIVE, MAINTENANCE, DECOMMISSIONED]`, `last_heartbeat_at`, `ip_address`, `timestamps`).
  - [ ] Tabel `device_peripherals` (`id`, `device_id`, `peripheral_type [PRINTER_RECEIPT, PRINTER_KITCHEN, CASH_DRAWER, BARCODE_SCANNER, CUSTOMER_DISPLAY]`, `connection_type [LAN, USB, BLUETOOTH]`, `ip_address`, `config [JSON]`, `is_active`, `timestamps`).
- [ ] **Business Logic & Pairing Flow**:
  - [ ] Generate Pairing Code di Backoffice untuk mengikat mesin fisik baru.
  - [ ] Endpoint registrasi mesin: perangkat mengirim pairing code + UUID perangkat untuk verifikasi.
  - [ ] Heartbeat updater (mencatat waktu online terakhir perangkat).
- [ ] **API Controllers & Routing**:
  - [ ] CRUD `/api/v1/registers` (kelola daftar register per outlet).
  - [ ] `POST /api/v1/devices/generate-pairing-code` (Backoffice generate kode aktivasi).
  - [ ] `POST /api/v1/devices/activate` (POS Terminal submit pairing code untuk mendapatkan Device Token).
  - [ ] `GET /api/v1/devices` (daftar status perangkat per outlet).
  - [ ] `POST /api/v1/devices/{id}/heartbeat` (ping berkala dari terminal kasir).
  - [ ] `PUT /api/v1/devices/{id}/peripherals` (simpan konfigurasi printer & scanner).

#### Checklist Frontend (Nuxt.js)
- [ ] **Halaman Web (Backoffice HQ/Store)**:
  - [ ] `pages/admin/devices/index.vue`: Tabel status perangkat (online/offline indicator, register terkait, outlet, versi aplikasi).
  - [ ] `pages/admin/devices/registers.vue`: Kelola nomor kasir (Kasir 1, Kasir 2, Bar Register).
  - [ ] `components/devices/PairingModal.vue`: Modal generate kode aktivasi dengan QR Code & masa berlaku 15 menit.
- [ ] **Layar POS Terminal**:
  - [ ] `pages/pos/setup/pairing.vue`: Layar aktivasi mesin kasir pertama kali (input kode pairing atau scan QR).
  - [ ] `pages/pos/settings/peripherals.vue`: Halaman konfigurasi printer kasir, printer dapur, dan laci uang (*test print & open drawer*).
  - [ ] Composable `useDevice`: Menyimpan `device_uid` dan `register_id` pada storage lokal mesin POS.

---

## 4. Kriteria Selesai Fase 0 (Definition of Done)

- [ ] Skema database fondasi berhasil dimigrasi tanpa error pada fresh install.
- [ ] Seeder permission, role default, dan 1 user Superadmin berhasil dibuat.
- [ ] Pengguna dapat login via Backoffice Web dan mendapatkan token dengan scope outlet yang benar.
- [ ] Percobaan akses API tanpa token menghasilkan HTTP 401 Unauthorized.
- [ ] Pengguna dengan role kasir yang mencoba mengakses menu manajemen outlet menghasilkan HTTP 403 Forbidden.
- [ ] Perangkat kasir baru dapat dipasangkan (*paired*) menggunakan kode aktivasi dari backoffice dan terikat ke satu outlet tertentu.
