# FASE 0: Fondasi, Organisasi, Akses & Manajemen Perangkat

> **Fokus Utama:** Menyediakan fondasi identitas, struktur kepemilikan bisnis bertingkat (*organization hierarchy*), hak akses (*RBAC & scope isolation*), serta registrasi mesin kasir (*POS registers/devices*).  
> **Modul Terkait:** FRD-01 (Auth), FRD-02 (Org & Outlet), FRD-03 (User & RBAC), FRD-19 (Device Management).  
> **Estimasi Prioritas:** P0 (Must Have - Prasyarat Mutlak Sebelum Transaksi).  
> **Status:** SELESAI (Completed)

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
- [x] **Migration Database Schema**:
  - [x] Tabel `organizations` (`id`, `name`, `code`, `tax_id`, `is_active`, `timestamps`).
  - [x] Tabel `brands` (`id`, `organization_id`, `name`, `code`, `logo_url`, `is_active`, `timestamps`).
  - [x] Tabel `regions` (`id`, `organization_id`, `name`, `code`, `timestamps`).
  - [x] Tabel `outlets` (`id`, `organization_id`, `brand_id`, `region_id`, `code`, `name`, `address`, `phone`, `email`, `timezone`, `currency`, `tax_rate`, `service_charge_rate`, `status [ACTIVE, INACTIVE, SUSPENDED]`, `operating_hours [JSON]`, `timestamps`).
  - [x] Tabel `warehouses` (`id`, `organization_id`, `outlet_id [nullable]`, `code`, `name`, `type [STORE_STORAGE, CENTRAL_WAREHOUSE, CENTRAL_KITCHEN]`, `is_active`, `timestamps`).
  - [x] Tabel `outlet_settings` (`id`, `outlet_id`, `setting_key`, `setting_value [JSON]`, `timestamps`).
- [x] **Eloquent Models & Relationships**:
  - [x] Model `Organization` (hasMany: Brands, Regions, Outlets).
  - [x] Model `Brand` (belongsTo: Organization, hasMany: Outlets).
  - [x] Model `Region` (belongsTo: Organization, hasMany: Outlets).
  - [x] Model `Outlet` (belongsTo: Organization, Brand, Region; hasMany: Warehouses, Registers).
  - [x] Model `Warehouse` (belongsTo: Organization, Outlet).
- [x] **Form Requests & Validations**:
  - [x] Validasi kode outlet unik per organisasi, timezone, format nomor telepon, jam operasional.
  - [x] Update outlet & update outlet settings.
  - [x] Validasi relasi (Brand dan Region berada di Organisasi yang sama).
- [x] **API Controllers & Routing**:
  - [x] `GET /api/v1/organization` & `PUT /api/v1/organization`.
  - [x] CRUD API untuk Brands: `/api/v1/brands`.
  - [x] CRUD API untuk Regions: `/api/v1/regions`.
  - [x] CRUD API untuk Outlets: `/api/v1/outlets` (support filter by brand, region, status).
  - [x] CRUD API untuk Warehouses: `/api/v1/warehouses`.
  - [x] `PUT /api/v1/outlets/{id}/settings` (konfigurasi tarif pajak/service, jam buka).

#### Checklist Frontend (Nuxt.js)
- [x] **State & Auth Composable**:
  - [x] `useAuth`: Menyimpan list outlet aktif, brand, token, user session, dan outlet switcher.
- [x] **Halaman Web (Backoffice / HQ Admin)**:
  - [x] `pages/index.vue`: Profil organisasi & detail bisnis aktif.
  - [x] `pages/admin/outlets.vue`: Tabel daftar outlet dengan status, pajak/service, dan modal form tambah outlet.
- [x] **Komponen UI Fungsional**:
  - [x] Status badge visual status aktif/nonaktif/suspend.
  - [x] Dropdown switch outlet context untuk multi-cabang.

---

### 3.2 Modul 0.2: User, Role & Permission Management (FRD-03)
*Mengatur hak akses pengguna sistem berbasis RBAC (Role-Based Access Control) dan batasan data (Scope Organisasi/Outlet).*

#### Checklist Backend (Laravel)
- [x] **Migration Database Schema**:
  - [x] Tabel `roles` (`id`, `organization_id [nullable for global]`, `name`, `guard_name`, `description`, `is_system_role`, `timestamps`).
  - [x] Tabel `permissions` (`id`, `name`, `guard_name`, `group_name`, `description`, `timestamps`).
  - [x] Tabel pivot `role_has_permissions` (`role_id`, `permission_id`).
  - [x] Tabel pivot `user_has_roles` (`user_id`, `role_id`).
  - [x] Tabel `user_outlet_scopes` (`id`, `user_id`, `outlet_id`, `is_primary`, `timestamps`) — membatasi outlet mana saja yang bisa diakses staf.
- [x] **Database Seeder**:
  - [x] Seeder Master Permissions (47 granular permissions: auth, org, user, catalog, pos, payment, shift, inventory, report, device).
  - [x] Seeder Default Roles: `SUPERADMIN_HQ`, `BRAND_MANAGER`, `AREA_MANAGER`, `STORE_MANAGER`, `CASHIER`, `KITCHEN_STAFF`, `WAITER`, `AUDITOR`.
- [x] **Eloquent Models & Trait**:
  - [x] Helper method `hasRole`, `hasPermission`, `canAccessOutlet`, `verifyPin` pada Model User.
  - [x] Relasi Role, Permission, UserOutletScope.
- [x] **API Controllers & Routing**:
  - [x] CRUD `/api/v1/roles` (dengan daftar permission terlampir).
  - [x] `GET /api/v1/permissions` (list seluruh izin sistem dikelompokkan berdasarkan modul).
  - [x] CRUD `/api/v1/users` (buat pengguna, assign role, assign cakupan outlet).
  - [x] `PATCH /api/v1/users/{id}/status` (aktifkan/nonaktifkan/suspend akun).

#### Checklist Frontend (Nuxt.js)
- [x] **Halaman Web (Backoffice)**:
  - [x] `pages/admin/users.vue`: Daftar staf/pengguna, role, outlet assigned, filter status, dan modal buat user dengan checkbox role & outlet scope.
  - [x] Aksi toggle status (aktif/suspend) langsung dari antarmuka.

---

### 3.3 Modul 0.3: Authentication & Access (FRD-01)
*Autentikasi multi-guard (Web Backoffice & Kasir POS), sesi login, token JWT/Sanctum, autentikasi berlapis (Layered Auth/PIN), dan proteksi resource 401/403.*

#### Checklist Backend (Laravel)
- [x] **Migration & Schema Setup**:
  - [x] Tabel `users` (`id`, `organization_id`, `name`, `username`, `email`, `phone`, `password`, `pin_hash [6 digit untuk POS]`, `status [ACTIVE, INACTIVE, SUSPENDED]`, `last_login_at`, `failed_login_attempts`, `locked_until`, `timestamps`).
  - [x] Konfigurasi `Laravel Sanctum` / `personal_access_tokens`.
- [x] **Security & Business Rules**:
  - [x] Rate limiting & lock akun otomatis setelah 5x percobaan gagal (15 menit).
  - [x] Support login via: `email/username + password` (HQ Web) dan `PIN / Cashier Code` (POS Terminal).
  - [x] Mekanisme Layered Authentication (verifikasi supervisor PIN untuk otorisasi aksi sensitif).
- [x] **Middleware & Policies**:
  - [x] Middleware `EnsureAccountActive` (blokir akses user suspend/nonaktif seketika).
  - [x] Middleware `CheckUserPermission` (handle 403 Forbidden bila tidak memiliki permission).
  - [x] Middleware `CheckActiveOutlet` (handle 403 Forbidden bila mengakses data di luar outlet scope staf).
- [x] **API Endpoints**:
  - [x] `POST /api/v1/auth/login` (kembalikan token, user profile, role, list permissions, dan available outlet scopes).
  - [x] `POST /api/v1/auth/pos-login` (login cepat kasir via PIN perangkat).
  - [x] `POST /api/v1/auth/verify-supervisor` (autentikasi berlapis untuk persetujuan supervisor di kasir).
  - [x] `POST /api/v1/auth/logout` (revoke active token).
  - [x] `GET /api/v1/auth/me` (refresh data sesi pengguna saat ini).
  - [x] `POST /api/v1/auth/switch-outlet` (berganti outlet aktif bagi pengguna multi-outlet).

#### Checklist Frontend (Nuxt.js)
- [x] **Auth Composable & Interceptor**:
  - [x] `useAuth.ts` (token, user, currentOutlet, permissions, isAuthenticated, role checker `can()`).
- [x] **Layar Sesuai FRD-01 (Screen Inventory)**:
  - [x] `pages/login.vue` (SC-AUTH-01: Form login standar email/password dengan tombol demo auto-fill).
  - [x] `pages/pos/login.vue` (Layar login kasir numpad PIN 6 digit yang responsif touchscreen).
  - [x] `pages/index.vue` (Menyediakan widget uji coba otorisasi supervisor SC-AUTH-02 langsung dengan PIN).

---

### 3.4 Modul 0.4: Device Management (FRD-19)
*Mendaftarkan mesin kasir (POS Register/Terminal), binding dengan outlet fisik, kode pairing/aktivasi, dan status perangkat.*

#### Checklist Backend (Laravel)
- [x] **Migration Database Schema**:
  - [x] Tabel `registers` (`id`, `outlet_id`, `register_number [e.g. REG-01]`, `name`, `is_active`, `current_shift_id [nullable]`, `timestamps`).
  - [x] Tabel `devices` (`id`, `register_id [nullable]`, `outlet_id`, `device_uid [UUID]`, `device_name`, `platform [ANDROID, WINDOWS, WEB, IOS]`, `app_version`, `pairing_code [hash/string 6 char]`, `pairing_code_expires_at`, `status [PENDING_PAIRING, ACTIVE, MAINTENANCE, DECOMMISSIONED]`, `last_heartbeat_at`, `ip_address`, `timestamps`).
  - [x] Tabel `device_peripherals` (`id`, `device_id`, `peripheral_type [PRINTER_RECEIPT, PRINTER_KITCHEN, CASH_DRAWER, BARCODE_SCANNER, CUSTOMER_DISPLAY]`, `connection_type [LAN, USB, BLUETOOTH]`, `ip_address`, `config [JSON]`, `is_active`, `timestamps`).
- [x] **Business Logic & Pairing Flow**:
  - [x] Generate Pairing Code 6 karakter acak di Backoffice (masa aktif 15 menit).
  - [x] Endpoint aktivasi mesin kasir (`POST /api/v1/devices/activate`).
  - [x] Heartbeat updater (`POST /api/v1/devices/heartbeat`).
- [x] **API Controllers & Routing**:
  - [x] CRUD `/api/v1/outlets/{outlet_id}/registers`.
  - [x] `POST /api/v1/outlets/{outlet_id}/devices/pairing-code`.
  - [x] `POST /api/v1/devices/activate`.
  - [x] `GET /api/v1/outlets/{outlet_id}/devices`.
  - [x] `POST /api/v1/devices/heartbeat`.
  - [x] `PUT /api/v1/devices/{id}/peripherals`.

#### Checklist Frontend (Nuxt.js)
- [x] **Halaman Web (Backoffice HQ/Store)**:
  - [x] `pages/admin/devices.vue`: Tabel status perangkat (online/offline, register terkait, platform, versi), form penambahan register kasir, dan generator kode pairing aktivasi baru.

---

## 4. Kriteria Selesai Fase 0 (Definition of Done)

- [x] Skema database fondasi berhasil dimigrasi tanpa error pada fresh install (24 tabel PostgreSQL).
- [x] Seeder permission (47 granular permissions), 7 role default, dan 3 akun pengguna (Superadmin, Store Manager, Cashier) berhasil dibuat.
- [x] Pengguna dapat login via Backoffice Web dan mendapatkan token dengan scope outlet yang benar.
- [x] Percobaan akses API tanpa token menghasilkan HTTP 401 Unauthorized.
- [x] Pengguna dengan role kasir yang mencoba mengakses menu manajemen outlet menghasilkan HTTP 403 Forbidden.
- [x] Perangkat kasir baru dapat dipasangkan (*paired*) menggunakan kode aktivasi dari backoffice dan terikat ke satu outlet tertentu.
