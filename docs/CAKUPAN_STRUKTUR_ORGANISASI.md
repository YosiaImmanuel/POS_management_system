# Cakupan Struktur Organisasi, Brand, Region & Akses Data

**Status:** Acuan implementasi
**Sumber utama:** BRD Sistem POS Multicabang Terpadu v3.0, PRD-01, PRD-02, PRD-03, PRD-10
**Terakhir diperbarui:** 2026-11-05

---

## 1. Tujuan dan cara membaca

Dokumen ini menjelaskan **struktur nyata** yang dipakai sistem: bagaimana organization, brand, region, dan outlet berhubungan, data apa yang dimiliki masing-masing, dan siapa yang boleh melihat atau mengubahnya.

Gunakan dokumen ini sebelum menambah fitur baru, supaya scope tidak salah tempat (misalnya menganggap region milik brand).

Setiap pernyataan diberi label:

| Label | Arti |
|---|---|
| **[DOKUMEN]** | Diwajibkan atau ditetapkan BRD/PRD, disertai sitasi |
| **[KEPUTUSAN]** | Pilihan desain implementasi untuk mengisi hal yang tidak diatur dokumen |
| **[STATUS]** | Kondisi kode saat ini, bisa berubah |

> Catatan penting: BRD hanya menetapkan kemampuan bisnis dan secara eksplisit menyerahkan model data ke dokumen turunan.
> BRD: *"Detail teknis seperti struktur API, model data, ... diturunkan ke SRS serta dokumen desain solusi."*
> PRD-02:268: *"BRD tidak menetapkan secara rinci seluruh field ... Detail tersebut harus ditentukan pada SRS/FRD dan desain data."*
> Karena itu, **PRD-02 adalah acuan struktur data**, bukan BRD.

---

## 2. Ringkasan

```
Organization  (batas tenant)
│
├── Brand        (banyak)   ← lini bisnis
├── Region       (banyak)   ← wilayah geografis, level organisasi
│
├── Outlet = Brand + Region + Configuration Template
│     └── business_type: FNB | RETAIL | HYBRID  (dari template)
│
├── Warehouse    (outlet_id opsional; NULL = gudang pusat)
└── Register / Device (melekat pada outlet)
```

**Brand dan Region adalah dua sumbu paralel**, bukan parent-child. Outlet adalah titik temu keduanya.

---

## 3. Aturan per entitas

### 3.1 Organization

**[DOKUMEN]** Organization adalah pemilik seluruh master data. Semua tabel operasional memiliki `organization_id`.
Sitasi: `docs/PRD/PRD-02-organization-outlet-management.md:236`, `:244-246`.

**[STATUS]** Setiap query di backend memfilter `organization_id` user. Ini batas tenant yang sebenarnya — bukan brand, bukan region.

### 3.2 Brand

**[DOKUMEN]** Satu organisasi boleh punya **banyak brand**.
Sitasi:
- `PRD-02:253` — field Brand pada outlet: *"Mendukung multi-brand"*
- `PRD-02:623` — OBJ-07: *"fondasi pertumbuhan multi-brand, franchise, regional, dan omnichannel"*
- `PRD-02:353` — *"Sistem menyimpan brand di bawah organization"*

**[DOKUMEN]** Data antar-brand harus dapat dipisahkan sesuai hak akses (BR-HQ-13).
Sitasi: `PRD-03:652`, `PRD-03:30`.

**[STATUS]** `brands.organization_id`, unique `(organization_id, code)`. Outlet wajib punya `brand_id`.

### 3.3 Region

**[DOKUMEN]** Region berada di level **organisasi**, bukan di bawah brand.
Sitasi:
- `PRD-02:244-246` — field Region hanya punya referensi **Organization**; tidak ada referensi Brand
- `PRD-02:254` — outlet punya Brand dan Region sebagai dua referensi terpisah
- `PRD-01:150` — scope akses: *"Dapat terkait organization, brand, region, dan/atau outlet"*

**[DOKUMEN]** BRD tidak mengatur hierarki region. BRD hanya menetapkan bahwa region harus bisa dikelola (BR-HQ-02) dan dapat menjadi cakupan akses (BR-HQ-12). BR-FIN-04 memakai brand, region, dan outlet sebagai **tiga dimensi laporan yang terpisah**.

**[KEPUTUSAN]** Region dibuat **sekali di level organisasi** dan dipakai bersama semua brand.

Alasan:
1. Mengikuti model data PRD-02 (region → organization).
2. Menjaga dimensi "Region" tetap tunggal untuk perbandingan laporan lintas brand (BR-FIN-04).
3. Menghindari duplikasi data seperti "Bandung (Brand A)" dan "Bandung (Brand B)" yang memecah filter dan laporan.

**Contoh yang benar:**

| Langkah | Aksi |
|---|---|
| 1 | Organisasi punya Brand A (retail) dan Brand B (F&B) |
| 2 | Buat region sekali: Bandung, Depok, Surabaya, Bogor, Ciliwung |
| 3 | Brand A buat outlet di Bandung → pilih region "Bandung" |
| 4 | Brand B buat outlet di Bandung → **pilih region "Bandung" yang sama**, tidak membuat region baru |

**Yang salah:** membuat region "Bandung" terpisah untuk setiap brand.

**[STATUS]** `regions` menyimpan `organization_id`, `name`, `code` (`backend/database/migrations/2026_09_17_000003_create_regions_table.php:16-23`). Region belum punya atribut operasional sendiri — fungsinya mengelompokkan outlet dan menjadi cakupan akses Regional Manager melalui `user_region_scopes` (bagian 5.5).

### 3.4 Outlet

**[DOKUMEN]** Outlet wajib terikat pada satu Brand dan satu Region.
Sitasi: `PRD-02:253-254`.

**[DOKUMEN]** Outlet dapat dibuat dari template konfigurasi (BR-HQ-04).
Sitasi: `PRD-02:85`, `PRD-02:284`.

**[STATUS]** `outlets.brand_id` dan `outlets.region_id` wajib diisi (`backend/app/Http/Controllers/Api/OutletController.php:54-57`).

### 3.5 Warehouse, Register, Device

**[DOKUMEN]** Warehouse berada di organisasi; dapat terkait outlet atau bersifat pusat.
**[STATUS]** `warehouses.outlet_id` nullable — `NULL` berarti gudang pusat. Register/device selalu melekat pada outlet.

---

## 4. Tipe operasional outlet (F&B / Retail / Hybrid)

**[DOKUMEN]** Profil operasional mengikuti template konfigurasi (BR-HQ-04).

**[STATUS]** Disimpan di `configuration_templates.config.business_type` dengan nilai `FNB`, `RETAIL`, atau `HYBRID`.
Dibaca oleh `Outlet::getBusinessTypeAttribute()` (`backend/app/Models/Outlet.php`), fallback `HYBRID` bila template tidak ada atau tidak punya key tersebut.

Efek yang sudah berjalan:

| Area | Efek |
|---|---|
| Sidebar | Menu F&B/Retail difilter; outlet `HYBRID` melihat keduanya (`frontend/app/layouts/default.vue`). Brand Manager memakai `data.user.business_type` karena tidak punya outlet aktif |
| Form produk | Select brand menampilkan `Nama (Tipe)`; Modifier Groups mengikuti tipe brand yang dipilih (bukan tipe user) |
| Guard URL | `routeRules[].businessType` di `auth.global.ts` menolak URL modul F&B untuk retail (dan sebaliknya) |
| Kartu dashboard | Disaring per permission + tipe operasional (`frontend/app/pages/index.vue`) |
| POS | Outlet retail menyembunyikan pilihan tipe order dan memaksa `TAKE_AWAY` |
| Provisioning outlet baru | Outlet retail **tidak** mewarisi katalog F&B (`OutletController::store`) |
| Katalog POS | Produk dipilih berdasarkan brand outlet (bukan business_type) |

Catatan: `business_type` bukan pembatas katalog. Pemisahan katalog dilakukan oleh **brand**, bukan tipe operasional. `business_type` hanya mengatur fitur yang tampil (modifier, resep, menu F&B).

---

## 5. Cakupan akses user

### 5.1 Tingkat scope

| Tingkat | Arti | Penegakan |
|---|---|---|
| Organization | Semua data dalam tenant | `organization_id` di setiap query |
| Org-wide | Melihat seluruh outlet organisasi | `RoleScope::isOrgWide()` |
| Brand-scoped | Hanya katalog brand yang di-assign | `RoleScope::isBrandScoped()` + `manageableBrandIds()` |
| Outlet-scoped | Hanya outlet yang di-assign | `user_outlet_scopes`, `RoleScope::isOutletScoped()` |
| Region-scoped | Semua outlet di region yang di-assign (melintasi brand) | `user_region_scopes`, `RoleScope::isRegionScoped()` |

### 5.2 Role dan cakupannya

| Role | Tingkat | Data yang dilihat | Yang boleh diubah |
|---|---|---|---|
| `SUPERADMIN_HQ` | Org-wide | Semua | Semua (kecuali `platform:*`) |
| `PLATFORM_ADMIN` | Lintas tenant | Daftar organisasi di panel platform | Onboarding/suspend tenant |
| `BRAND_MANAGER` | Brand-scoped | Katalog brand-nya + katalog bersama (read-only), outlet brand-nya, override outlet brand-nya, PO & supplier brand-nya | Produk/kategori/harga/resep/modifier brand-nya; menyetujui PO outlet brand-nya |
| `FINANCE_HEAD` | Org-wide | Outlet, laporan penjualan & keuangan, PO & supplier seluruh organisasi | Metode pembayaran; menyetujui PO seluruh brand |
| `AUDITOR` | Org-wide | Seluruh data (read-only) | — |
| `AREA_MANAGER` | Region-scoped | Outlet di region-nya (lintas brand), read-only | — (hanya melihat; PRD-10) |
| `STORE_MANAGER` | Outlet-scoped | Outlet miliknya, staf outletnya, gudang outletnya, PO outletnya | Operasional outlet, staf outlet (role terbatas), gudang outlet, membuat/menerima PO (tanpa approve) |
| `CASHIER` | Outlet-scoped | POS outletnya | Transaksi, shift, pelanggan |
| `WAITER` | Outlet-scoped | POS & meja outletnya | Pesanan |
| `KITCHEN_STAFF` | Outlet-scoped | KDS outletnya | Status tiket KDS |
| `KDS_DISPLAY` | Outlet-scoped | Layar KDS read-only | — |

`AREA_MANAGER` = **Regional Manager** (istilah PRD: PRD-02:55, PRD-10:86). Role ini hanya diberi region, bukan outlet: cakupannya adalah seluruh outlet yang `region_id`-nya termasuk region tersebut. Karena region berada di level organisasi, cakupan ini **melintasi brand** — Regional Manager Bandung melihat outlet Brand A dan Brand B di Bandung.

### 5.3 Katalog bersama

**[KEPUTUSAN]** `products.brand_id = NULL` dan `categories.brand_id = NULL` berarti katalog **bersama organisasi**.
- Dibuat dan diubah hanya oleh HQ (`SUPERADMIN_HQ`).
- Brand Manager hanya dapat **melihat**, tidak dapat mengubah.
- Katalog bersama tampil di outlet semua brand.

### 5.4 Brand Manager dan outlet

**[KEPUTUSAN]** Brand Manager otomatis berhak pada **semua outlet milik brand yang dikelolanya**, tanpa perlu di-assign per outlet.
Implementasi: `User::canAccessOutlet()` (`backend/app/Models/User.php:104-138`).

**[STATUS]** Menu yang tampil untuk `BRAND_MANAGER` (diverifikasi dari `frontend/app/layouts/default.vue` dan `routeRules`):

| Menu | Syarat permission | Batas |
|---|---|---|
| Dashboard | `report:view_sales` | — |
| Produk & Menu | `product:view` | Buat/ubah hanya produk brand-nya; `product:delete` tidak diberikan |
| Kategori Menu | `category:manage` | Hanya kategori brand-nya; kategori katalog bersama (`brand_id = NULL`) read-only |
| Modifier & Topping | `category:manage` | Hanya tampil bila tipe brand FNB/HYBRID |
| Resep & BOM | `fnb:manage_recipes` | Hanya resep produk brand-nya; bahan baku boleh dari katalog bersama |
| Pelanggan (CRM) | `customer:view` | Hanya lihat — tanpa tambah/ubah/hapus |
| Outlet & Cabang | `outlet:view` | Hanya outlet brand-nya, read-only (tanpa `outlet:manage`) |
| Monitoring Override | `override:view` | Hanya override outlet brand-nya; revert butuh `override:manage` (HQ) |
| Pembelian | `purchasing:view` | Hanya PO outlet brand-nya; tombol Setujui butuh `purchasing:approve` dan PO bukan buatannya sendiri |
| Supplier | `purchasing:view` | Melihat master supplier organisasi; tambah/ubah butuh `purchasing:manage` (tidak diberikan) |

**[KEPUTUSAN] Cakupan katalog per brand.** Katalog (`/products`, `/categories`, export CSV) dan dropdown produk di inventori dibatasi ke brand outlet aktor; produk katalog bersama (`brand_id = NULL`) tetap terlihat semua role. Role org-wide (HQ, Finance, Auditor) tanpa batas brand. Backend juga menolak penyesuaian stok, transfer, dan opname untuk produk brand lain (`InventoryController::assertProductInScope`).

**[KEPUTUSAN] Retur pemasok (PRD-14 FR-PUR-05/06).** Retur wajib merujuk satu surat jalan (GRN); kuantitas yang boleh diretur = kuantitas diterima pada GR tersebut dikurangi retur yang masih aktif (status selain REJECTED). Saat retur ditolak pemasok (REJECTED), stok yang dipotong ketika retur dibuat dipulihkan sebagai mutasi RETURN. REJECTED dan REFUNDED bersifat terminal, sehingga stok tidak dapat dipulihkan dua kali.

**[KEPUTUSAN] Approval retur pemasok berbasis ambang nilai.** Dokumen tidak menetapkan nominal approval, sehingga dipilih ambang agar operasional tidak tersendat: retur dengan nilai **≥ Rp 1.000.000** (dapat diubah lewat `PURCHASE_RETURN_APPROVAL_THRESHOLD`) wajib disetujui pemegang `purchasing:approve` — yaitu `BRAND_MANAGER` atau `FINANCE_HEAD` — sebelum berstatus SHIPPED (barang keluar gudang). Di bawah ambang, `STORE_MANAGER` boleh langsung memproses. Approver tidak boleh pembuat retur (BRU-17), dan approver tidak otomatis boleh memproses retur bernilai kecil karena transisi itu tetap butuh `purchasing:manage`. Bukti approval disimpan di `purchase_returns.approved_by/approved_at`.

**[KEPUTUSAN] Approval PO (PRD-14 FR-PUR-09 + PRD-16 BRU-17).** Pembuat PO tidak boleh menyetujui PO-nya sendiri. Karena itu `purchasing:approve` **tidak** diberikan ke `STORE_MANAGER`; approval dipegang `BRAND_MANAGER` (outlet brand-nya) dan `FINANCE_HEAD` (seluruh brand). Backend menolak 403 bila approver = `created_by` (`PurchasingController::approveOrder`).

Menu yang **tidak** diberikan: Profil Organisasi, Brand, Region, Template Konfigurasi, Kelompok Outlet, Distribusi Konfigurasi, Kebijakan Override (kewenangan HQ), Gudang, Metode Pembayaran, Staf & Hak Akses, Perangkat Register, Inventori, POS/KDS.

Catatan: data pelanggan masih level organisasi (tabel `customers` belum punya `brand_id`), sehingga Brand Manager melihat seluruh pelanggan tenant.

### 5.5 Regional Manager dan region

**[KEPUTUSAN]** Regional Manager **tidak** di-assign per outlet. Ia di-assign ke satu atau lebih region, dan otomatis berwenang pada semua outlet di region itu.

| Hal | Aturan |
|---|---|
| Penyimpanan | `user_region_scopes` (user_id, region_id) |
| Wajib region | Ya — akun `AREA_MANAGER` tanpa region ditolak saat dibuat |
| Role yang boleh diberikan | `STORE_MANAGER`, `CASHIER`, `KITCHEN_STAFF`, `WAITER`, `KDS_DISPLAY` |
| Outlet yang terlihat | Semua outlet dengan `region_id` di region-nya |
| Batas ubah staf | Staf harus berada di outlet region-nya |
| Menu yang tampil | Dashboard, Outlet & Cabang (read-only) |
| Menu yang tidak diberikan | Profil Organisasi, Brand, Region, Template, Distribusi, Katalog, Inventori, Pelanggan, Gudang, Pembayaran, Perangkat, Staf & Hak Akses, Override |
| Gudang yang terlihat | — (tidak diberi `warehouse:view`) |
| Override yang terlihat | — (tidak diberi `override:view`) |

Contoh: RM ditugaskan ke region **Bandung**. Ia melihat Outlet Bandung (Brand A) dan Outlet Bandung (Brand B), tetapi tidak melihat Outlet Surabaya.

**[DOKUMEN]** Dasar pembatasan ini: PRD-10:86 hanya memberi job *"melihat data berdasarkan region dan outlet yang menjadi tanggung jawab saya"*, dan acceptance PRD-10:728 menuntut data di luar scope tidak ditampilkan. PRD-02, PRD-03, dan PRD-04 hanya mencantumkan Regional Manager sebagai persona, bukan sebagai pelaku pengelolaan — seluruh job di modul tersebut milik HQ. Karena itu role ini tidak diberi permission mengelola staf, gudang, katalog, brand, region, maupun override.

---

## 6. Penegakan di kode

| Aturan | Lokasi |
|---|---|
| Daftar role yang boleh diberikan aktor | `RoleScope::assignableRoleIds()` — `backend/app/Support/RoleScope.php:42` |
| Role org-wide | `RoleScope::isOrgWide()` — `:87` |
| Brand scope | `RoleScope::isBrandScoped()`, `manageableBrandIds()`, `manageableOutletIds()` (outlet brand) |
| Outlet scope | `RoleScope::isOutletScoped()`, `manageableOutletIds()` |
| Region scope | `RoleScope::isRegionScoped()`, `manageableRegionIds()`, `manageableOutletIds()` |
| Akses outlet user | `User::canAccessOutlet()` (cabang `AREA_MANAGER`) |
| Batas ubah user | `RoleScope::canManageUser()` `:112` |
| Batas kelola gudang | `RoleScope::canManageWarehouse()` `:133` |
| Daftar outlet | `OutletController::index` |
| Detail outlet per ID | `OutletController::show` (guard region/outlet-scoped) |
| Cakupan baca outlet | `RoleScope::readableOutletIds()` — `null` untuk role org-wide, selain itu outlet dalam cakupan |
| Batas baca gudang | `RoleScope::canAccessWarehouse()` |
| Daftar gudang | `OrganizationController::getWarehouses` (outlet/brand/region scope) |
| Purchase order & retur | `PurchasingController::findOrder/indexOrders/indexReturns/storeOrder/storeReturn/updateReturnStatus` |
| Anti self-approval PO | `PurchasingController::approveOrder` (PRD-16 BRU-17) |
| Stok, transfer, opname | `InventoryController::stocks/movements/indexTransfers/sendTransfer/receiveTransfer/indexOpnames/findOpname` |
| Monitoring override | `OverrideController::activeOverrides` (`backend/app/Http/Controllers/Api/OverrideController.php:30-42`) |
| Staf (list/detail/ubah) | `UserController::index/show/update/changeStatus` |
| Katalog brand | `CatalogController::brandFilter/resolveBrandId/guardProductScope/guardCategoryScope/guardOutletProductBrand` |
| Modifier brand | `CatalogController::guardModifierGroupScope/guardModifierGroupsForProduct`; `modifier_groups.brand_id` |
| Tipe operasional user | `AuthController::resolveBusinessType` (`data.user.business_type`) |
| Tipe brand turunan | `Brand::getBusinessTypeAttribute()`; dikirim `OrganizationController::getBrands` |
| Guard URL per tipe | `frontend/app/middleware/auth.global.ts` (`routeRules`, `allowsBusinessType`) |
| Katalog POS per brand | `ProductCatalogService::getPoscatalog` (`backend/app/Services/ProductCatalogService.php:26-36`) |
| Distribusi katalog | `ConfigDistributionService::applyCatalog` — hanya produk brand outlet + bersama; outlet retail dilewati |
| Provisioning outlet baru | `OutletController::store` |
| Payload brand & region saat login | `AuthController::login` dan `me` (`data.user.brands`, `data.user.regions`) |
| Sembunyikan aksi di UI | `can()` pada halaman produk, kategori, brand, outlet, staf, gudang |

Aturan umum: **scope ditegakkan di query backend**, bukan hanya dengan menyembunyikan tombol. Frontend hanya lapisan kenyamanan.

---

## 7. Alur end-to-end

### 7.1 Setup struktur

1. **HQ membuat brand** — `POST /brands` (`org:manage`). Contoh: Brand A, Brand B.
2. **HQ membuat region** — `POST /regions` (`org:manage`). Sekali saja: Bandung, Depok, Surabaya, Bogor, Ciliwung.
3. **HQ membuat template konfigurasi** — `POST /config-templates`, isi `config.business_type` = `FNB` / `RETAIL` / `HYBRID`.
4. **HQ membuat outlet** — `POST /outlets` dengan `brand_id`, `region_id`, dan `configuration_template_id`.
   - Outlet mewarisi `business_type` dari template.
   - Outlet retail tidak mendapat katalog F&B otomatis.
   - Outlet non-retail mendapat produk bersama + produk brand-nya.

### 7.2 Setup akses

5. **HQ membuat user** — pilih role, lalu:
   - role outlet-scoped → pilih outlet (`outlet_ids`),
   - role `BRAND_MANAGER` → pilih brand (`brand_ids`), **wajib minimal satu**.
6. **STORE_MANAGER membuat staf outletnya** — hanya boleh memberi role `CASHIER`, `KITCHEN_STAFF`, `WAITER`, `KDS_DISPLAY`, dan hanya outlet miliknya.

### 7.3 Setelah login

7. Payload login membawa `roles`, `permissions`, `active_outlet`, `available_outlets`, dan `brands`.
8. Sidebar difilter berdasarkan permission **dan** `business_type` outlet aktif.
9. Katalog POS difilter berdasarkan brand outlet + ketersediaan per outlet.
10. Brand Manager hanya melihat produk/kategori brand-nya (plus katalog bersama read-only).

### 7.4 Contoh lengkap

```
Organisasi: PT Contoh
├── Brand A (RETAIL)
│   └── Outlet Alfamart Bandung  → brand A + region Bandung + template Retail
├── Brand B (FNB)
│   ├── Outlet Chicken Bogor     → brand B + region Bogor   + template F&B
│   └── Outlet Chicken Bandung   → brand B + region Bandung + template F&B
└── Region: Bandung, Depok, Surabaya, Bogor, Ciliwung (dibuat sekali)
```

- Brand B membuka outlet di Bandung → pakai region Bandung yang sudah ada.
- Brand Manager A tidak melihat produk Brand B.
- Kasir Alfamart Bandung tidak melihat menu Chicken.

---

## 8. Keputusan desain (decision log)

| # | Keputusan | Alasan | Konsekuensi |
|---|---|---|---|
| 1 | Region level organisasi, bukan per brand | PRD-02:244-246; menjaga dimensi laporan BR-FIN-04 | Semua brand berbagi region |
| 2 | Katalog dipisah per brand (`brand_id`) | BR-HQ-13 | Brand Manager terbatas pada brand-nya |
| 3 | `brand_id NULL` = katalog bersama | Data lama yang dipakai lintas brand | Hanya HQ yang boleh mengubah |
| 4 | `business_type` disimpan di template | BR-HQ-04 | Satu outlet satu template; fallback HYBRID |
| 5 | Brand Manager melihat semua outlet brand-nya | Operasional lintas cabang | Tidak perlu assign outlet |
| 6 | Scope ditegakkan di backend | BR-HQ-12, least privilege | UI hanya pelengkap |

---

## 9. Yang belum diimplementasikan

| Item | Dampak |
|---|---|
| Modul laporan (PRD-10) | Belum ada, sehingga filter brand/region/outlet belum punya sasaran |
| `brand_id` pada customer | Belum terpisah per brand |
| Laporan per brand/region | Menunggu modul laporan |

Jangan menganggap item di atas sudah berjalan. Kalau fitur baru menyentuhnya, tambahkan scope-nya sekalian.

---

## 10. Checklist fitur baru

Sebelum menambah fitur, jawab lima pertanyaan:

1. **Siapa pemilik data?** Organization, brand, region, atau outlet?
2. **Siapa yang boleh melihat?** Tentukan level scope-nya.
3. **Apakah guard ada di query?** Jangan hanya menyembunyikan tombol.
4. **Apakah memakai `RoleScope`?** Jangan menulis cek role ad-hoc di controller.
5. **Apakah ada test scope?** Contoh: `backend/tests/Feature/BrandCatalogScopeTest.php`, `StaffManagementScopeTest.php`, `RegionScopeTest.php`.

Aturan tambahan:
- Data baru yang dimiliki brand → tambahkan `brand_id` dan filter di daftar/detail/simpan/hapus.
- Data baru yang dimiliki outlet → gunakan `canAccessOutlet()` dan `X-Outlet-Id`.
- Aksi tulis → sembunyikan di frontend dengan `can('permission')` **dan** tolak di backend.

---

## 11. Referensi

### Dokumen

| Sumber | Isi |
|---|---|
| BRD BR-HQ-01 | Mengelola struktur organisasi dan brand secara terpusat |
| BRD BR-HQ-02 | Mengelola region, outlet, dan warehouse beserta atributnya |
| BRD BR-HQ-12 | Hak akses berdasarkan fungsi kerja dan cakupan organisasi, region, atau outlet |
| `backend/app/Support/RoleScope.php` | Satu sumber aturan scope (org, brand, region, outlet) |
| `backend/database/migrations/2026_11_05_000002_add_region_scope_to_users.php` | Tabel `user_region_scopes` |
| `backend/tests/Feature/RegionScopeTest.php` | Test cakupan Regional Manager |
| BRD BR-HQ-13 | Memisahkan data antar-brand atau antar-pemilik franchise |
| BRD BR-FIN-04 | Laporan dibandingkan berdasarkan brand, region, dan outlet |
| `PRD-02:236` | Brand harus terkait organization |
| `PRD-02:244-246` | Region hanya terkait organization |
| `PRD-02:253-254` | Outlet wajib brand dan region |
| `PRD-02:268` | BRD tidak menetapkan detail field; ditentukan PRD/SRS |
| `PRD-02:623` | OBJ-07 multi-brand |
| `PRD-01:150` | Organization scope dapat terkait organization/brand/region/outlet |
| `PRD-01:408` | BR-HQ-12 |
| `PRD-03:30` | Pemisahan data antar-brand sesuai hak akses |
| `PRD-03:652` | BR-HQ-13 |
| `PRD-10:86` | Regional Manager melihat data per region |
| `PRD-10:432` | Filter region mengikuti scope user |
| `PRD-10:728` | Acceptance: data di luar scope region tidak ditampilkan |

### Kode

| File | Peran |
|---|---|
| `backend/app/Support/RoleScope.php` | Pusat aturan scope |
| `backend/app/Models/User.php` | `canAccessOutlet`, relasi brand/outlet |
| `backend/app/Http/Controllers/Api/OutletController.php` | Daftar outlet, provisioning, override guard |
| `backend/app/Http/Controllers/Api/CatalogController.php` | Brand scope katalog |
| `backend/app/Services/ProductCatalogService.php` | Katalog POS per brand |
| `backend/app/Http/Controllers/Api/UserController.php` | Guard pengelolaan staf |
| `backend/app/Http/Controllers/Api/OverrideController.php` | Scope monitoring override |
| `backend/database/migrations/2026_09_17_000003_create_regions_table.php` | Region level organisasi |
| `backend/database/migrations/2026_11_05_000001_add_brand_scope_to_catalog.php` | Brand scope katalog + user_brand_scopes |
