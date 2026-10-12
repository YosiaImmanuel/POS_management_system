# Roadmap & Tahapan Pengerjaan Platform POS Multibranch Terpadu

Dokumen ini merupakan panduan master urutan implementasi pembangunan **Platform POS Multibranch Terpadu** berbasis **Laravel 11+ (Backend API)** dan **Nuxt.js 3 (Frontend Web/POS)**. 

Roadmap ini memetakan seluruh **22 Functional Requirement Documents (FRD-01 s.d. FRD-22)** ke dalam **6 Fase Berjenjang** yang dirancang berdasarkan prinsip *dependency-first* (fondasi dan alur transaksi inti diselesaikan terlebih dahulu sebelum fitur operasional kompleks, promosi, dan rekonsiliasi).

---

## 1. Peta Navigasi Dokumen Tahapan

| File Tahapan | Nama Fase | Cakupan Modul FRD | Fokus Utama |
| :--- | :--- | :--- | :--- |
| [FASE-0-fondasi-setup.md](file:///c:/PKL/POS-Restaurant-Management-System/docs/tahapan/FASE-0-fondasi-setup.md) | **Fase 0: Fondasi & Setup Awal** | FRD-01, FRD-02, FRD-03, FRD-19 | Auth, Struktur Multi-Outlet/Brand, Role & Permission RBAC, Registrasi Device Register POS. |
| [FASE-1-core-pos-katalog.md](file:///c:/PKL/POS-Restaurant-Management-System/docs/tahapan/FASE-1-core-pos-katalog.md) | **Fase 1: Core POS & Katalog** | FRD-04, FRD-05, FRD-06, FRD-07, FRD-08, FRD-09, FRD-16 (Core), FRD-17 | Master Produk & Harga, Pelanggan, Inventori Multi-Lokasi, Order POS, Pembayaran Multi-Metode, Shift Kasir, Approval Sensitif, Mode Offline. |
| [FASE-2-operasional-industri.md](file:///c:/PKL/POS-Restaurant-Management-System/docs/tahapan/FASE-2-operasional-industri.md) | **Fase 2: Operasional Industri (F&B & Retail)** | FRD-13, FRD-21, FRD-14 | Table/Layout F&B, Station & KDS, Resep & Raw Materials, Retail Exchange/Return, Batch/Expiry, Purchasing & Supplier PO. |
| [FASE-3-finance-crm-governance.md](file:///c:/PKL/POS-Restaurant-Management-System/docs/tahapan/FASE-3-finance-crm-governance.md) | **Fase 3: Finance, CRM & Governance** | FRD-10, FRD-11, FRD-12, FRD-15, FRD-16 (Full) | Dashboard & Laporan Analitik, Engine Promosi Dinamis, Loyalty & Membership Poin, Rekonsiliasi Finansial & Jurnal Akuntansi, Audit Trail Imutabel. |
| [FASE-4-integrasi-monitoring.md](file:///c:/PKL/POS-Restaurant-Management-System/docs/tahapan/FASE-4-integrasi-monitoring.md) | **Fase 4: Integrasi & Monitoring** | FRD-18, FRD-20 | Integrasi Payment Gateway/QRIS, Marketplace/Aggregator, Software Akuntansi Eksternal, Health Check & Monitoring Outlet Realtime. |
| [FASE-5-delivery-golive.md](file:///c:/PKL/POS-Restaurant-Management-System/docs/tahapan/FASE-5-delivery-golive.md) | **Fase 5: Migrasi Data, Pengujian & Go-Live** | FRD-22 | Skrip Migrasi Data Master, Load Testing, User Acceptance Test (UAT), Pelatihan Staf, Checklist Cut-over & Go-Live. |

---

## 2. Diagram Pohon Ketergantungan Modul (Dependency Tree)

```mermaid
flowchart TD
    subgraph Fase0 [Fase 0: Fondasi & Akses]
        FRD01["FRD-01: Auth & Access"]
        FRD03["FRD-03: User, Role & Permission"]
        FRD02["FRD-02: Organization & Outlet"]
        FRD19["FRD-19: Device Management"]
        FRD01 --> FRD03
        FRD03 --> FRD02
        FRD02 --> FRD19
    end

    subgraph Fase1 [Fase 1: Transaksi Inti & POS]
        FRD04["FRD-04: Product & Catalog"]
        FRD05["FRD-05: Customer Management"]
        FRD09["FRD-09: Inventory Management"]
        FRD06["FRD-06: POS & Order Engine"]
        FRD07["FRD-07: Payment Management"]
        FRD08["FRD-08: Shift & Cash Management"]
        FRD16_Core["FRD-16: Core Approval (Void/Refund)"]
        FRD17["FRD-17: Offline & Synchronization"]

        FRD02 --> FRD04
        FRD04 --> FRD09
        FRD04 --> FRD06
        FRD05 --> FRD06
        FRD09 --> FRD06
        FRD06 --> FRD07
        FRD07 --> FRD08
        FRD06 --> FRD16_Core
        FRD06 --> FRD17
    end

    subgraph Fase2 [Fase 2: Operasional Khusus]
        FRD13["FRD-13: F&B Ops (Table, KDS, Resep)"]
        FRD21["FRD-21: Retail Ops (Return, Expiry, Serial)"]
        FRD14["FRD-14: Purchasing & Supplier PO"]

        FRD06 --> FRD13
        FRD04 --> FRD13
        FRD09 --> FRD13
        FRD06 --> FRD21
        FRD09 --> FRD21
        FRD09 --> FRD14
    end

    subgraph Fase3 [Fase 3: Finance, CRM & Governance]
        FRD10["FRD-10: Reporting & Analytics Dashboard"]
        FRD11["FRD-11: Promotion & Discount Engine"]
        FRD12["FRD-12: Loyalty & Point Engine"]
        FRD15["FRD-15: Finance, Recon & Jurnal"]
        FRD16_Full["FRD-16: Full Audit Trail & Multi-Level Approval"]

        FRD06 --> FRD10
        FRD07 --> FRD10
        FRD06 --> FRD11
        FRD05 --> FRD12
        FRD06 --> FRD12
        FRD07 --> FRD15
        FRD08 --> FRD15
        FRD16_Core --> FRD16_Full
    end

    subgraph Fase4 [Fase 4: Integrasi Platform & Monitoring]
        FRD18["FRD-18: External Integrations (Payment/Accounting)"]
        FRD20["FRD-20: Monitoring, Readiness & SLA"]

        FRD07 --> FRD18
        FRD15 --> FRD18
        FRD19 --> FRD20
        FRD02 --> FRD20
    end

    subgraph Fase5 [Fase 5: Implementasi & Go-Live]
        FRD22["FRD-22: Migration, Pilot & Handover"]
        Fase0 & Fase1 & Fase2 & Fase3 & Fase4 --> FRD22
    end
```

---

## 3. Standar Arsitektur & Aturan Coding

### 3.1 Backend (Laravel 11+ / PHP 8.3)
- **Database Engine**: PostgreSQL atau MySQL 8.0+.
- **Multi-tenancy / Scope Isolation**: Seluruh query data outlet/transaksi **wajib** menggunakan `OrganizationScope` atau `OutletScope` (Global Scope Eloquent) berdasarkan active context pengguna/register agar data tidak bocor antar outlet.
  - Registry Global Scope terpusat di `AppServiceProvider::boot()` — setiap model tabel tenant inti yang baru **wajib** didaftarkan di sana.
  - `CheckActiveOutlet` dipasang global pada grup route terproteksi: setiap `X-Outlet-Id` / `outlet_id` dari klien divalidasi ke `user_outlet_scopes` + satu organisasi (`User::canAccessOutlet`).
  - `Rule::exists` tidak melewati Global Scope, sehingga seluruh FK tenant pada validasi request **wajib** memakai helper `Controller::orgExists()/outletExists()/roleExists()`.
  - `CheckUserPermission` menerima daftar permission (logika OR, dipisah koma) dan dipasang pada seluruh route read/write; sisi frontend memakai default-deny untuk `/admin/**` (`middleware/auth.global.ts`).
- **Transactions & Concurrency**: Transaksi yang mengubah stok atau status keuangan wajib dibungkus dalam `DB::transaction()` dan menggunakan pessimisitic locking (`lockForUpdate()`) jika diperlukan.
- **Format API**: Konsisten menggunakan JSON API Envelope:
  ```json
  {
    "success": true,
    "message": "Operasi berhasil",
    "data": { ... },
    "errors": null,
    "meta": { "page": 1, "total": 50 }
  }
  ```
- **Error Handling**: Menghasilkan status HTTP yang sesuai (400 Bad Request, 401 Unauthorized, 403 Forbidden, 404 Not Found, 422 Unprocessable Content, 500 Server Error).
- **Audit Logging**: Aktivitas CRUD pada entitas sensitif (harga, user, shift, pembayaran, adjustment stok) wajib otomatis memicu logging audit trail.

### 3.2 Frontend (Nuxt.js 3 / Vue 3)
- **State Management**: Gunakan Pinia dengan store terpisah per domain (`useAuthStore`, `usePosStore`, `useCatalogStore`, `useShiftStore`, `useTableStore`, dll.).
- **Data Fetching**: Gunakan composables seperti `useFetch` / `$fetch` yang dibungkus dalam repository/service client dengan auto-attach Authorization Bearer Token.
- **Role & Scope Middleware**: Client-side route middleware (`auth.ts`, `permission.ts`, `active-outlet.ts`) untuk memastikan pengguna hanya dapat membuka layar yang sesuai dengan permission dan hak akses lokasinya.
- **Offline Resilience**: LocalStorage / IndexedDB (Dexie.js atau localforage) untuk caching katalog produk dan antrean transaksi offline saat koneksi kasir terputus.
