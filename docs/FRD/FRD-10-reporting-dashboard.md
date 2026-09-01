# FRD - Unified Multibranch POS Platform - Modul Reporting & Dashboard

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Reporting & Dashboard | PRD-10 (`docs/PRD/PRD-10-reporting-dashboard.md`) | P0 / Must Have — Phase 1 Core POS & HQ (laporan dasar) | Draft |

**Sumber BRD:** BR-HQ-10, BR-HQ-11, BR-HQ-12, BR-HQ-13, BR-FIN-15, BRU-01, BRU-08, BRU-11, BRU-12, KPI-01, KPI-02, KPI-04, KPI-05, KPI-09, KPI-10, PB-03, PB-04, PB-06, OBJ-02, OBJ-05.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk satu sumber informasi bisnis — HQ dashboard, outlet dashboard, sales reporting, product reporting, staff/operational reporting, inventory reporting, customer reporting, payment reporting, finance reporting, audit/exception reporting, filter & scope, serta data freshness; termasuk scheduled report (Could) dan export sesuai hak akses (P1).

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-RPT-01 | HQ Dashboard | Dashboard Scope, HQ Dashboard | HQ / Management | Web |
| SC-RPT-02 | Outlet Dashboard | Outlet Dashboard | Outlet Manager | Web |
| SC-RPT-03 | Sales Report | Sales Reporting | Management / Ops / Finance | Web |
| SC-RPT-04 | Product Report | Product Reporting | Management / Ops | Web |
| SC-RPT-05 | Staff / Operational Report | Staff Reporting | Management / Ops | Web |
| SC-RPT-06 | Inventory Report | Inventory Reporting | Ops / Inventory / Finance | Web |
| SC-RPT-07 | Customer Report | Customer Reporting | Marketing / Management | Web |
| SC-RPT-08 | Payment Report | Payment Reporting | Finance / Management | Web |
| SC-RPT-09 | Finance Report | Finance Reporting | Finance / Management | Web |
| SC-RPT-10 | Audit & Exception Report | Audit & Exception Reporting | Internal Audit | Web |
| SC-RPT-11 | Report Filter Panel | Filter & Scope | Semua | Web |
| SC-RPT-12 | Data Freshness Monitor | Freshness | HQ / Tech | Web |
| SC-RPT-13 | Scheduled Report Config | Scheduled Report (Could) | Management / Ops | Web |
| SC-RPT-14 | Report Export | Export (P1) | Semua (sesuai scope) | Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-RPT-01 | Sistem harus menyediakan dashboard & report sesuai scope (organization/brand/region/outlet). | Must | BR-HQ-12, BR-HQ-13, BRU-12 | BRU-12 | Data di luar scope tidak ditampilkan. |
| FR-RPT-02 | HQ Dashboard harus menampilkan perfringkas performa penjualan & status operasional seluruh outlet dalam scope. | Must | BR-HQ-10 | — | Sales, outlet, operational status, product, inventory, customer, payment, finance, audit overview. |
| FR-RPT-03 | Outlet Dashboard harus menampilkan performa outlet (sales, product, payment, inventory, customer). | Must | BR-HQ-12 | — | Scope outlet. |
| FR-RPT-04 | Sistem harus menyediakan sales report berbasis data transaksi POS (dimensi org/region/outlet, business date, product, payment). | Must | BR-POS-01 s.d. 24, KPI-01 | — | Data dari PRD-06; business date (BRU-11). |
| FR-RPT-05 | Sistem harus menyediakan product report (product, category, quantity sold, sales value). | Must | Pelaporan | — | Formula final di SRS. |
| FR-RPT-06 | Sistem harus menyediakan staff/operational report sesuai data sumber & permission. | Must | Pelaporan | — | KPI staf TBD (tidak dibikin baru). |
| FR-RPT-07 | Sistem harus menyediakan inventory report (stock overview, movement, variance, accuracy) dari PRD-09. | Must | KPI-04 | — | Mendukung KPI-04 ≤ 1,5%. |
| FR-RPT-08 | Sistem harus menyediakan customer report (customer, membership bila ada, transaksi, aktivitas). | Must | Pelaporan | — | Data dari PRD-05. |
| FR-RPT-09 | Sistem harus menyediakan payment report (payment method, status, amount, outlet, date, settlement status). | Must | Pelaporan | — | Settlement/recon detail di PRD-15. |
| FR-RPT-10 | Sistem harus menyediakan finance report sesuai role berwenang (tanpa posting/reconciliation). | Must | Pelaporan | — | Posting/recon di PRD-15. |
| FR-RPT-11 | Sistem harus menyediakan audit & exception report untuk aktivitas sensitif (refund, void, discount override, cash payout, adjustment). | Must | KPI-05, BRU-08 | BRU-08 | Actor/reason/approval dapat ditelusuri via PRD-16. |
| FR-RPT-12 | Sistem harus menyediakan filter & scope (date/org/brand/region/outlet + filter domain). | Must | BR-HQ-12 | — | Filter hanya dalam scope. |
| FR-RPT-13 | Sistem harus menampilkan data sales di dashboard HQ maksimal 5 menit sejak transaksi (KPI-01). | Must | KPI-01 | — | Freshness dapat dimonitor & dibandingkan timestamp. |
| FR-RPT-14 | Sistem harus menampilkan status data/dashboard (loading, no data, delayed, unauthorized, forbidden, error). | Must | KPI-01 | — | Last Updated At ditampilkan. |
| FR-RPT-15 | Sistem harus menjadwalkan pengiriman laporan kepada penerima yang berhak. | Could | BR-FIN-15 | — | Daftar penerima sesuai permission. |
| FR-RPT-16 | Sistem harus mengekspor laporan sesuai hak akses & cakupan data. | Should | BR-FIN-14 | BRU-12 | Export tidak melebihi scope. |
| FR-RPT-17 | Advanced AI forecasting tidak termasuk dalam scope (WH-01 Won't Have Now). | Must (kecuali) | WH-01 | — | Out of scope. |

---

## 3. Detail Layar

### SC-RPT-01/02 — HQ & Outlet Dashboard

| Elemen | Aturan & Validasi |
| :---- | :---- |
| Scope resolution | Role & organization scope (BR-HQ-12) |
| Summary metrics | Total Sales, Transaction Count, Product Quantity, Inventory Variance, Payment Amount, Customer Count, Outlet Count, Last Updated At |
| Freshness | Tampilkan timestamp; delayed state bila > 5 menit (KPI-01) |
| Overview sections | Sales, Outlet, Operational, Product, Inventory, Customer, Payment, Finance, Audit (sesuai permission) |

### SC-RPT-11 — Report Filter Panel

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Date / Business Date | Date Range | Periode | Ya |
| Organization | Reference | Dalam scope | Ya |
| Brand | Reference | Dalam scope | Kondisional |
| Region | Reference | Dalam scope | Kondisional |
| Outlet | Reference | Dalam scope | Kondisional |
| Product / Category / Payment / Staff / Status | Filter domain | Sesuai report | Kondisional |

### SC-RPT-12 — Data Freshness Monitor

- Bandingkan timestamp transaksi vs dashboard; ≤ 5 menit = normal, > 5 menit = delayed (KPI-01).

### SC-RPT-13 — Scheduled Report (Could)

- Konfigurasi jadwal & daftar penerima yang berhak; pengiriman sesuai permission.

### SC-RPT-14 — Report Export (P1)

- Ekspor CSV/PDF/Excel sesuai hak akses & cakupan data (BR-FIN-14, BRU-12).

---

## 4. Aturan Bisnis & Perhitungan

- **Scope (BRU-12, BR-HQ-12/13):** data antar-brand/franchise dipisahkan; dashboard/report hanya menampilkan data dalam scope pengguna.
- **Freshness (KPI-01):** data sales outlet tersedia di HQ ≤ 5 menit sejak transaksi; diukur dari selisih timestamp transaksi & dashboard, harian.
- **Exception (KPI-05, BRU-08):** aktivitas sensitif tampil pada audit/exception report dengan actor, alasan, approval (sumber PRD-16).
- **Inventory (KPI-04):** dukung monitoring selisih stok ≤ 1,5% per opname (sumber PRD-09).
- Formula final setiap metric, query, agregasi, caching, dan mekanisme freshness → SRS/Technical Design.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Dashboard | Title | "Dashboard" |
| Sales Overview | Section | "Ringkasan Penjualan" |
| Last Updated | Timestamp | "Terakhir diperbarui" |
| Data Fresh | Status | "Data terbaru." |
| Data Delayed | Warning | "Data belum diperbarui sepenuhnya." |
| Loading | Loading | "Memuat data..." |
| No Data | Empty | "Tidak ada data untuk filter yang dipilih." |
| Filter Applied | Toast | "Filter berhasil diterapkan." |
| Reset Filter | Toast | "Filter berhasil direset." |
| Report Loaded | Success | "Laporan berhasil dimuat." |
| Report Error | Error | "Laporan tidak dapat dimuat. Silakan coba lagi." |
| Unauthorized / Forbidden | Error | "Anda tidak memiliki akses ke data ini." |
| Data Scope | Info | "Data yang ditampilkan mengikuti cakupan akses Anda." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-RPT-01 | Dashboard/report hanya menampilkan data dalam scope. |
| FR-RPT-02 | HQ dashboard menampilkan performa & status seluruh outlet dalam scope. |
| FR-RPT-03 | Outlet dashboard menampilkan performa outlet sesuai scope. |
| FR-RPT-04/05 | Sales & product report dapat dibuka, difilter, dan menampilkan data transaksi/produk. |
| FR-RPT-06 | Staff report menyajikan data sesuai sumber & permission. |
| FR-RPT-07 | Inventory report menampilkan stock/position/movement/variance dari PRD-09. |
| FR-RPT-08 | Customer report menampilkan data sesuai sumber & permission. |
| FR-RPT-09 | Payment report menampilkan ringkasan sesuai data payment. |
| FR-RPT-10 | Finance report menyajikan data sesuai permission tanpa posting/recon. |
| FR-RPT-11 | Audit/exception report menampilkan aktivitas sensitif dengan trace ancestry actor/reason/approval. |
| FR-RPT-12 | Filter hanya menampilkan opsi dalam scope; reset tersedia. |
| FR-RPT-13/14 | Freshness ≤ 5 menit; last updated at & delayed state tampil. |
| FR-RPT-15 | Scheduled report dapat dikonfigurasi & dikirim ke penerima berhak. |
| FR-RPT-16 | Export dilakukan sesuai hak akses & scope. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-RPT-01, 12 | PRD-10 Filter & Scope | BR-HQ-12, BR-HQ-13, BRU-12 |
| FR-RPT-02 | PRD-10 HQ Dashboard | BR-HQ-10 |
| FR-RPT-03 | PRD-10 Outlet Dashboard | BR-HQ-12 |
| FR-RPT-04 | PRD-10 Sales Reporting | BR-POS-01 s.d. 24, KPI-01 |
| FR-RPT-05 | PRD-10 Product Reporting | Pelaporan |
| FR-RPT-06 | PRD-10 Staff Reporting | Pelaporan |
| FR-RPT-07 | PRD-10 Inventory Reporting | KPI-04 |
| FR-RPT-08 | PRD-10 Customer Reporting | Pelaporan |
| FR-RPT-09 | PRD-10 Payment Reporting | Pelaporan |
| FR-RPT-10 | PRD-10 Finance Reporting | Pelaporan |
| FR-RPT-11 | PRD-10 Audit & Exception | KPI-05, BRU-08 |
| FR-RPT-13, 14 | PRD-10 Freshness | KPI-01 |
| FR-RPT-15 | PRD-10 Scheduled Report | BR-FIN-15 |
| FR-RPT-16 | PRD-10 Export | BR-FIN-14 |
| FR-RPT-17 | PRD-10 Out of Scope | WH-01 |

---

## 8. Batas & Out of Scope

- Membuat/mengubah transaksi (PRD-06), product master (PRD-04), stock transaction (PRD-09), customer master (PRD-05), payment processing (PRD-07), shift/cash (PRD-08), promotion (PRD-11), loyalty (PRD-12), F&B (PRD-13), purchasing (PRD-14), accounting posting & reconciliation (PRD-15), approval/audit trail platform (PRD-16), offline sync (PRD-17), integration (PRD-18), device management (PRD-19), monitoring (PRD-20).
- Advanced AI demand forecasting — WH-01 Won't Have Now.
- Detail teknis: formula metric, query, caching, event/queue, teknologi chart, format export → SRS/Technical Design.

*Dokumen ini adalah turunan fungsional dari PRD-10; detail teknis ditentukan pada SRS/Technical Design.*