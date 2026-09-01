# PRD - Unified Multibranch POS Platform - Modul Reporting & Dashboard

# [PRD-010] - Reporting & Dashboard

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Reporting & Dashboard | HQ / Management, Regional Manager, Outlet Manager, Operations, Finance, Internal Audit | Web | P0 / Must Have | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner |
| Approver | Project Manager / Business Owner |
| Contributor | Business Analyst, UI/UX Designer, Frontend Developer, Backend Developer, Data/BI Developer, QA Engineer |
| Informed | Operations, Finance, Internal Audit, Outlet Manager, Stakeholder |

---

# Background Context

Reporting & Dashboard merupakan modul yang menyediakan satu sumber informasi untuk memantau performa bisnis, operasional, transaksi, inventaris, pelanggan, pembayaran, keuangan, dan audit.

BRD secara eksplisit memasukkan **Dashboard HQ dan outlet, penjualan, produk, staf, inventaris, pelanggan, payment, finance, dan audit** sebagai cakupan pelaporan.

**Referensi BRD: Bab 6.1 — Pelaporan.**

BRD juga menetapkan bahwa HQ harus dapat memantau performa penjualan dan status operasional seluruh outlet dari satu dashboard.

**Referensi BRD: BR-HQ-10.**

Nilai bisnis yang diharapkan adalah tersedianya satu sumber data untuk penjualan, stok, pembayaran, pelanggan, staf, margin, dan performa outlet.

**Referensi BRD: Bab 1.2 Nilai Bisnis yang Diharapkan.**

BRD menetapkan **KPI-01** bahwa data penjualan outlet harus tersedia di HQ maksimal 5 menit sejak transaksi, dengan pengukuran berdasarkan selisih timestamp transaksi dan dashboard.

**Referensi BRD: KPI-01.**

Dokumen ini menjadi acuan pengembangan modul Reporting & Dashboard. Detail query, model data analitik, API, algoritma agregasi, caching, dan implementasi teknis tidak ditetapkan di PRD ini karena BRD menurunkan detail teknis tersebut ke SRS dan solution design.

---

# Problem Definition

## Apa problem / job yang dituju?

Bisnis membutuhkan informasi yang konsisten untuk memantau performa outlet dan mengambil keputusan berdasarkan data transaksi serta data operasional.

Tanpa dashboard terpusat, data dari penjualan, stok, pembayaran, pelanggan, staf, finance, dan audit berpotensi sulit dipantau secara terpadu.

Target sistem adalah menyediakan dashboard dan laporan berdasarkan scope pengguna sehingga HQ dapat melihat performa seluruh outlet, sementara pengguna outlet hanya melihat data sesuai kewenangan dan organization scope.

**Referensi BRD: BR-HQ-10, BR-HQ-12, BRU-12.**

## Siapa yang menghadapi problem ini & seberapa penting?

- HQ / Management.
- Regional Manager.
- Outlet Manager.
- Operations.
- Finance.
- Internal Audit.

Modul ini merupakan **P0 / Must Have** karena BRD memasukkan laporan inti sebagai bagian dari **Phase 1 Core POS & HQ**, dan menyebut laporan dasar sebagai bagian dari kebutuhan go-live.

**Referensi BRD: Bab 15.1–15.2.**

## Bagaimana mereka menyelesaikannya hari ini?

BRD tidak menjelaskan secara spesifik tools atau aplikasi yang digunakan untuk pelaporan saat ini.

BRD hanya menyatakan kebutuhan target untuk menyediakan satu sumber data dan dashboard terpusat.

Karena itu PRD ini tidak mengasumsikan penggunaan spreadsheet, BI tool, atau aplikasi tertentu sebagai kondisi existing.

---

# Jobs To Be Done

- Sebagai HQ, saya ingin melihat performa penjualan seluruh outlet dari satu dashboard.
  - **Referensi BRD: BR-HQ-10.**

- Sebagai Regional Manager, saya ingin melihat data berdasarkan region dan outlet yang menjadi tanggung jawab saya.
  - **Referensi BRD: BR-HQ-12, BRU-12.**

- Sebagai Outlet Manager, saya ingin melihat performa outlet saya.
  - **Referensi BRD: BR-HQ-10, BR-HQ-12.**

- Sebagai Management, saya ingin melihat data penjualan, produk, staf, inventaris, pelanggan, payment, finance, dan audit dalam laporan yang sesuai scope.
  - **Referensi BRD: Bab 6.1 — Pelaporan.**

- Sebagai Finance, saya ingin melihat data yang dapat digunakan untuk rekonsiliasi.
  - **Referensi BRD: KPI-02 dan nilai bisnis single source of truth.**

- Sebagai Internal Audit, saya ingin melihat aktivitas sensitif dan exception yang relevan untuk pengawasan.
  - **Referensi BRD: KPI-05 dan BRU-08.**

- Sebagai System, saya ingin data penjualan tersedia di dashboard HQ secara cepat setelah transaksi.
  - **Referensi BRD: KPI-01.**

---

# Scope of Work

## 1. Dashboard Scope

Dashboard harus menyesuaikan scope pengguna.

Hierarchy data:

```text
Organization
   ↓
Brand
   ↓
Region
   ↓
Outlet
   ↓
Operational Data
```

Pengguna hanya boleh melihat data sesuai organization/region/outlet scope yang diberikan.

**Referensi BRD: BR-HQ-12, BR-HQ-13, BRU-12.**

---

## 2. HQ Dashboard

HQ Dashboard menyediakan ringkasan performa seluruh outlet yang berada dalam scope pengguna.

Minimum cakupan:

- Sales performance.
- Outlet performance.
- Operational status.
- Product performance.
- Inventory overview.
- Customer overview.
- Payment overview.
- Finance-related overview.
- Audit / exception overview sesuai permission.

**Referensi BRD: BR-HQ-10 dan Bab 6.1 Pelaporan.**

---

## 3. Outlet Dashboard

Outlet Dashboard menyediakan informasi performa outlet.

Minimum cakupan:

- Sales.
- Product.
- Payment.
- Inventory.
- Customer.
- Operational information sesuai modul yang tersedia.

Data harus mengikuti outlet scope pengguna.

**Referensi BRD: BR-HQ-12 dan Bab 6.1 Pelaporan.**

---

## 4. Sales Reporting

Laporan penjualan harus dapat menggunakan data transaksi dari POS.

Minimum konteks:

- Organization.
- Region.
- Outlet.
- Business date.
- Transaction.
- Product.
- Payment.

Detail dimensi dan metrik tambahan harus mengikuti data yang tersedia pada modul sumber.

**Referensi BRD: BR-POS-01 s.d. BR-POS-24 dan KPI-01.**

---

## 5. Product Reporting

Laporan produk digunakan untuk melihat performa produk/menu.

Contoh informasi:

- Product.
- Category.
- Quantity sold.
- Sales value.

Formula final untuk setiap metric tidak ditentukan secara eksplisit dalam BRD dan harus dikunci pada SRS/FRD.

---

## 6. Staff / Operational Reporting

BRD memasukkan **staf** sebagai bagian dari cakupan pelaporan.

Reporting dapat menyediakan data performa atau aktivitas staf sesuai data sumber dan permission.

Detail KPI staf tidak ditentukan secara eksplisit oleh BRD sehingga tidak dibuat sebagai business rule baru pada PRD ini.

---

## 7. Inventory Reporting

Reporting harus dapat menggunakan data inventory untuk kebutuhan:

- Stock overview.
- Stock movement.
- Stock variance.
- Inventory accuracy.

KPI utama yang terkait adalah **KPI-04**, yaitu selisih stok sistem dan aktual maksimal 1,5% per periode opname.

**Referensi BRD: KPI-04.**

Sumber inventory berasal dari **PRD-09 Inventory Management**.

---

## 8. Customer Reporting

Reporting harus menyediakan informasi customer sesuai data dan permission.

Minimum konteks:

- Customer.
- Membership/loyalty bila tersedia.
- Transaction relationship.
- Customer activity.

Detail segmentasi dan loyalty metric berada pada modul customer/loyalty terkait.

---

## 9. Payment Reporting

Reporting harus menyediakan ringkasan payment berdasarkan data payment.

Minimum konteks:

- Payment method.
- Payment status.
- Amount.
- Outlet.
- Business date.
- Settlement status bila tersedia.

Settlement dan reconciliation detail tetap menjadi tanggung jawab **PRD-15 Finance & Reconciliation**.

---

## 10. Finance Reporting

Reporting dapat menyediakan ringkasan data finance yang diperlukan oleh role berwenang.

Namun:

- Accounting posting bukan tanggung jawab PRD-10.
- Reconciliation bukan tanggung jawab PRD-10.
- Settlement workflow bukan tanggung jawab PRD-10.

Detail tersebut berada pada **PRD-15 Finance & Reconciliation**.

---

## 11. Audit & Exception Reporting

Reporting harus dapat menampilkan informasi audit/exception sesuai permission.

Aktivitas sensitif yang relevan antara lain:

- Refund.
- Void.
- Discount override.
- Cash payout.
- Adjustment.

BRD menetapkan bahwa aktivitas sensitif memiliki actor, reason, dan approval.

**Referensi BRD: KPI-05 dan BRU-08.**

Audit trail utama dikelola oleh **PRD-16 Approval & Audit**.

PRD-10 hanya menyediakan sisi reporting/monitoring atas data tersebut.

---

## 12. Filter & Scope

Laporan harus dapat difilter berdasarkan dimensi yang tersedia dan diizinkan oleh scope pengguna.

Minimum:

- Date / business date.
- Organization.
- Brand.
- Region.
- Outlet.

Filter tambahan dapat mengikuti domain laporan:

- Product.
- Category.
- Payment method.
- Staff.
- Transaction status.

Filter final per report harus ditentukan pada SRS/FRD.

---

## 13. Dashboard Data Freshness

Data penjualan pada HQ dashboard harus tersedia maksimal **5 menit sejak transaksi** sebagai target KPI awal.

**Referensi BRD: KPI-01.**

PRD ini tidak menentukan apakah implementasinya menggunakan:

- polling,
- event,
- queue,
- cache,
- materialized view,
- atau mekanisme lain.

Teknis tersebut ditentukan pada solution design / SRS.

---

## 14. Report Viewing

User dapat:

- Membuka dashboard.
- Membuka report.
- Menggunakan filter.
- Melihat detail data sesuai permission.
- Melihat data berdasarkan periode.
- Melihat status/loading/error ketika data belum tersedia.

---

## 15. Report Export

BRD memasukkan pelaporan sebagai cakupan sistem, tetapi tidak menetapkan format export tertentu sebagai requirement bisnis.

Karena itu:

- Export CSV/PDF/Excel **tidak dianggap Must Have berdasarkan BRD**.
- Jika diperlukan, format export harus dikunci melalui requirement tambahan/SRS/FRD atau change request.

---

# Out of Scope

- Membuat atau mengubah transaksi POS.
  - **PRD-06 POS & Order Management.**

- Mengelola product master.
  - **PRD-04 Product & Catalog Management.**

- Mengelola stock transaction.
  - **PRD-09 Inventory Management.**

- Mengelola customer master.
  - **PRD-05 Customer Management.**

- Mengelola payment processing.
  - **PRD-07 Payment Management.**

- Mengelola shift dan cash movement.
  - **PRD-08 Shift & Cash Management.**

- Mengelola promotion.
  - **PRD-11 Promotion & Discount.**

- Mengelola loyalty point/tier.
  - **PRD-12 Loyalty Management.**

- Mengelola F&B operations.
  - **PRD-13 F&B Operations.**

- Mengelola purchasing dan supplier.
  - **PRD-14 Purchasing & Supplier.**

- Melakukan accounting posting dan reconciliation.
  - **PRD-15 Finance & Reconciliation.**

- Mengelola approval workflow dan audit trail.
  - **PRD-16 Approval & Audit.**

- Offline synchronization.
  - **PRD-17 Offline & Synchronization.**

- External integration.
  - **PRD-18 Integration Management.**

- Device monitoring/management.
  - **PRD-19 Device Management.**

- Monitoring dan support platform.
  - **PRD-20 Monitoring & Support.**

- Advanced AI demand forecasting.
  - BRD secara eksplisit memasukkannya sebagai **WH-01 Won't Have Now**.

---

# Spesifikasi Field

## Dashboard Filter

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Date / Business Date | Date / Date Range | Mengikuti business date/reporting policy | Ya | Filter periode | BRU-11 |
| Organization | Reference | Hanya organization dalam scope user | Ya | Scope | BR-HQ-12 |
| Brand | Reference | Hanya brand dalam scope user | Kondisional | Multi-brand | BR-HQ-13 |
| Region | Reference | Hanya region dalam scope user | Kondisional | Scope regional | BR-HQ-12 |
| Outlet | Reference | Hanya outlet dalam scope user | Kondisional | Scope outlet | BR-HQ-12 |
| Product | Reference | Mengikuti product scope | Kondisional | Product report | BR-INV-01 |
| Category | Reference | Mengikuti product/category master | Kondisional | Product report | BR-INV-01 |
| Payment Method | Enum / Reference | Mengikuti payment method yang tersedia | Kondisional | Payment report | BR-POS-16 s.d. BR-POS-20 |
| Staff | Reference | Mengikuti permission | Kondisional | Staff report | Pelaporan |
| Transaction Status | Enum | Mengikuti status transaksi | Kondisional | Sales report | BR-POS |

Catatan: field yang **Kondisional** hanya digunakan pada report yang relevan.

---

## Dashboard Summary Metric

| Field | Tipe | Aturan & Batasan | Wajib | Catatan |
| :---- | :---- | :---- | :---- | :---- |
| Total Sales | Numeric | Formula final TBD | Ya | Sales summary |
| Transaction Count | Integer | Berdasarkan transaction source | Ya | Sales summary |
| Product Quantity | Numeric | Berdasarkan transaction source | Kondisional | Product report |
| Inventory Variance | Numeric | Berdasarkan stock count/system balance | Kondisional | KPI-04 |
| Payment Amount | Numeric | Berdasarkan payment source | Kondisional | Payment report |
| Customer Count | Integer | Berdasarkan customer source | Kondisional | Customer report |
| Outlet Count | Integer | Berdasarkan scope | Kondisional | HQ dashboard |
| Last Updated At | DateTime | Menunjukkan freshness data | Ya | Penting untuk monitoring KPI-01 |

**Catatan:** Formula final metric tidak ditetapkan oleh BRD dan harus dikunci pada SRS/FRD.

---

# Dashboard State

| Komponen / State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Dashboard Loading | Data sedang dimuat | Tampilkan loading state | Menunggu | Derived |
| Dashboard Success | Data tersedia | Tampilkan metric/chart/table | Filter / Detail | BR-HQ-10 |
| No Data | Tidak ada data pada filter | Tampilkan empty state | Ubah filter | Derived |
| Data Delayed | Data belum mencapai freshness target | Tampilkan status freshness | Refresh / Wait | KPI-01 |
| Unauthorized | User tidak memiliki scope | Jangan tampilkan data | Kembali | BR-HQ-12 |
| Forbidden | User tidak memiliki permission | Tampilkan 403 | Kembali | BRU-12 |
| Error | Data gagal dimuat | Tampilkan error | Retry | Derived |

---

# Report State

| State | Kondisi / Data | Perilaku | Aksi |
| :---- | :---- | :---- | :---- |
| Ready | Report siap | Tampilkan data | Filter |
| Loading | Query berjalan | Disable action yang relevan | Wait |
| Empty | Tidak ada hasil | Tampilkan empty state | Change Filter |
| Error | Query/report gagal | Tampilkan error | Retry |
| Filtered | Filter diterapkan | Tampilkan data sesuai filter | Reset / Change |
| Restricted | Data di luar scope | Tidak menampilkan data | Kembali |

---

# Forecasted Impact Metrics

## KPI-01 — Ketersediaan Data Penjualan Outlet di HQ

Target BRD:

- Maksimal **5 menit sejak transaksi**.

Metode:

- Selisih timestamp transaksi dan dashboard.
- Diukur harian.

Owner:

- Head of Technology.

**Referensi BRD: KPI-01.**

---

## KPI-02 — Waktu Rekonsiliasi Harian

Target BRD:

- Maksimal **4 jam kerja setelah business day ditutup**.

Owner:

- Head of Finance.

PRD-10 menyediakan reporting data yang dapat mendukung proses monitoring, sedangkan rekonsiliasi merupakan tanggung jawab PRD-15.

**Referensi BRD: KPI-02.**

---

## KPI-04 — Akurasi Persediaan

Target BRD:

- Selisih stok sistem dan aktual maksimal **1,5% per periode opname**.

PRD-10 dapat menampilkan KPI/reporting-nya, sedangkan source inventory dan stock opname berasal dari PRD-09.

**Referensi BRD: KPI-04.**

---

## KPI-05 — Kontrol Transaksi Sensitif

Target BRD:

- **100%** refund, void, discount override, cash payout, dan adjustment memiliki actor, alasan, dan approval.

PRD-10 menyediakan reporting/monitoring terhadap hasil kontrol tersebut. Detail audit dan approval berada pada PRD-16.

**Referensi BRD: KPI-05.**

---

## KPI-09 — Adopsi Pengguna

Target BRD:

- Minimal **90% pengguna target aktif pada bulan pertama go-live**.

PRD-10 dapat menyediakan usage reporting bila data analytics tersedia, tetapi instrumentasi detail tidak ditetapkan dalam BRD.

**Referensi BRD: KPI-09.**

---

## KPI-10 — Kesalahan Pesanan

Target BRD:

- Turun minimal **30% dalam 6 bulan dibanding baseline**.

Metode BRD:

- Tren komplain, void, dan kitchen exception; bulanan.

PRD-10 dapat menjadi consumer untuk reporting KPI ini.

**Referensi BRD: KPI-10.**

---

# User Flow

## Alur Membuka Dashboard HQ

1. User login.
2. Sistem membaca role dan organization scope.
3. User membuka Dashboard.
4. Sistem menentukan data yang boleh dilihat.
5. Sistem mengambil summary sesuai scope.
6. Sistem menampilkan dashboard.
7. Sistem menampilkan timestamp/freshness data.

Flow:

```text
Login
 ↓
Load Role & Scope
 ↓
Open Dashboard
 ↓
Resolve Data Scope
 ↓
Load Dashboard Data
 ↓
Validate Freshness
 ↓
Display Dashboard
```

**Referensi BR-HQ-10, BR-HQ-12, BRU-12, KPI-01.**

---

## Alur Filtering Report

```text
Open Report
    ↓
Select Date
    ↓
Select Organization / Region / Outlet
    ↓
Optional Product / Category / Payment / Staff
    ↓
Validate Scope
    ↓
Load Data
    ↓
Display Result
```

---

## Alur Monitoring Sales Data Freshness

```text
Transaction Created
      ↓
Data Available to Reporting
      ↓
Dashboard Updated
      ↓
Compare Timestamp
      ↓
≤ 5 Minutes?
   ↙       ↘
 Yes       No
  ↓         ↓
Normal    Delayed
```

**Referensi KPI-01.**

---

## Alur Inventory Report

```text
Inventory Source
      ↓
Stock Position / Movement / Opname
      ↓
Reporting Aggregation
      ↓
Inventory Dashboard
      ↓
Variance / Accuracy Monitoring
```

**Referensi KPI-04 dan PRD-09.**

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

## HQ

- HQ Dashboard.
- Sales Overview.
- Outlet Performance.
- Product Performance.
- Inventory Overview.
- Customer Overview.
- Payment Overview.
- Finance Overview.
- Audit / Exception Overview.

## Outlet

- Outlet Dashboard.
- Sales Summary.
- Product Summary.
- Payment Summary.
- Inventory Summary.
- Customer Summary.

## Common

- Date Filter.
- Organization Filter.
- Brand Filter.
- Region Filter.
- Outlet Filter.
- Product Filter.
- Category Filter.
- Payment Filter.
- Staff Filter.
- Loading State.
- Empty State.
- Error State.
- Delayed Data / Freshness State.
- Forbidden State.

Catatan:

BRD tidak menetapkan desain visual, jenis chart, atau layout dashboard tertentu. Detail tersebut menunggu UI/UX design.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai HQ saya ingin melihat performa seluruh outlet dari satu dashboard. | - Dashboard menampilkan data outlet dalam scope.<br>- Data dapat difilter berdasarkan hierarchy organisasi. | TBD | High — BR-HQ-10 |
| Sebagai Regional Manager saya ingin melihat data sesuai region saya. | - Region scope diterapkan.<br>- Data di luar scope tidak ditampilkan. | TBD | High — BR-HQ-12 |
| Sebagai Outlet Manager saya ingin melihat performa outlet saya. | - Dashboard hanya menampilkan outlet yang diizinkan. | TBD | High — BR-HQ-12 |
| Sebagai Management saya ingin melihat sales reporting. | - Report menggunakan data transaksi.<br>- Periode dapat dipilih.<br>- Scope diterapkan. | TBD | High — Pelaporan |
| Sebagai Management saya ingin melihat product reporting. | - Product/category dapat digunakan sebagai dimensi report.<br>- Data mengikuti source transaction/product. | TBD | High — Pelaporan |
| Sebagai Management saya ingin melihat inventory reporting. | - Stock position/movement/variance dapat ditampilkan dari source inventory. | TBD | High — KPI-04 / PRD-09 |
| Sebagai Finance saya ingin melihat payment/finance reporting. | - Payment data dapat dilihat sesuai permission.<br>- Data settlement/reconciliation detail tetap berasal dari PRD-15. | TBD | High — KPI-02 / PRD-15 |
| Sebagai Internal Audit saya ingin melihat exception reporting. | - Aktivitas sensitif dapat ditampilkan sesuai permission.<br>- Actor/reason/approval dapat ditelusuri melalui source audit. | TBD | High — KPI-05 / PRD-16 |
| Sebagai HQ saya ingin data sales dashboard tersedia maksimal 5 menit setelah transaksi. | - Timestamp transaksi dan dashboard dapat dibandingkan.<br>- Freshness dapat dimonitor. | TBD | Critical — KPI-01 |
| Sebagai User saya ingin menggunakan filter report. | - Filter hanya menampilkan scope yang diizinkan.<br>- Reset filter tersedia. | TBD | High — BR-HQ-12 |
| Sebagai User saya ingin mengetahui kapan data terakhir diperbarui. | - Last Updated At ditampilkan.<br>- Data freshness dapat diketahui. | TBD | High — KPI-01 |
| Sebagai User saya ingin mendapatkan feedback ketika report tidak memiliki data. | - Empty state ditampilkan.<br>- User dapat mengubah filter. | TBD | Medium |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Dashboard | "Dashboard" | Page title |
| Sales Overview | "Ringkasan Penjualan" | Section |
| Outlet Performance | "Performa Outlet" | Section |
| Product Performance | "Performa Produk" | Section |
| Inventory Overview | "Ringkasan Persediaan" | Section |
| Customer Overview | "Ringkasan Pelanggan" | Section |
| Payment Overview | "Ringkasan Pembayaran" | Section |
| Finance Overview | "Ringkasan Keuangan" | Section |
| Audit Overview | "Ringkasan Audit" | Section |
| Last Updated | "Terakhir diperbarui" | Timestamp |
| Data Fresh | "Data terbaru." | Status |
| Data Delayed | "Data belum diperbarui sepenuhnya." | Warning |
| Loading | "Memuat data..." | Loading |
| No Data | "Tidak ada data untuk filter yang dipilih." | Empty state |
| Filter Applied | "Filter berhasil diterapkan." | Toast |
| Reset Filter | "Filter berhasil direset." | Toast |
| Report Loaded | "Laporan berhasil dimuat." | Success |
| Report Error | "Laporan tidak dapat dimuat. Silakan coba lagi." | Error |
| Unauthorized | "Anda tidak memiliki akses ke data ini." | 403 |
| Forbidden | "Anda tidak memiliki hak akses untuk melihat laporan ini." | 403 |
| Data Scope | "Data yang ditampilkan mengikuti cakupan akses Anda." | Info |

---

# Dependency

## Dependency dari PRD-10

### PRD-01 Authentication & Access

- Login/session.
- Authentication context.

### PRD-02 Organization & Outlet Management

- Organization.
- Brand.
- Region.
- Outlet.
- Warehouse hierarchy.

PRD-02 secara eksplisit menyatakan PRD-10 membutuhkan hierarchy organization/region/outlet untuk pelaporan.

**Referensi BRD: BR-HQ-10.**

### PRD-03 User, Role & Permission

- Role.
- Permission.
- Organization scope.

PRD-03 menyatakan Reporting & Dashboard membutuhkan pembatasan data sesuai scope.

**Referensi BRD: BR-HQ-12, BR-HQ-13.**

### PRD-04 Product & Catalog Management

- Product.
- Category.
- Price/catalog context.

### PRD-05 Customer Management

- Customer data.

### PRD-06 POS & Order Management

- Transaction.
- Order.
- Sales data.

### PRD-07 Payment Management

- Payment.
- Payment method.
- Payment status.

### PRD-08 Shift & Cash Management

- Shift.
- Cash movement.
- Business date context.

### PRD-09 Inventory Management

- Stock position.
- Stock movement.
- Stock variance.
- Stock opname.

### PRD-11 Promotion & Discount

- Promotion/discount information yang relevan untuk sales reporting.

### PRD-12 Loyalty Management

- Loyalty/member data yang relevan untuk customer reporting.

### PRD-13 F&B Operations

- F&B operational data.
- Kitchen exception.
- Table/order operational data jika digunakan dalam report.

### PRD-14 Purchasing & Supplier

- Purchasing/supplier/inventory procurement data bila dibutuhkan dalam reporting.

### PRD-15 Finance & Reconciliation

- Settlement.
- Reconciliation.
- Finance data.

### PRD-16 Approval & Audit

- Approval history.
- Audit trail.
- Sensitive activity/exception.

### PRD-17 Offline & Synchronization

- Sinkronisasi data yang memengaruhi availability/freshness reporting.

### PRD-18 Integration Management

- External data source bila reporting mengambil data dari integration.

### PRD-19 Device Management

- Device/register status bila digunakan dalam operational reporting.

### PRD-20 Monitoring & Support

- Monitoring/support data jika diperlukan untuk operational dashboard.

---

# Modul yang bergantung pada PRD-10

PRD-10 terutama menjadi consumer/reporting layer bagi:

- Management / HQ operations.
- Outlet operations.
- Finance.
- Internal Audit.
- Stakeholder yang membutuhkan business reporting.

PRD lain tidak seharusnya menulis ulang business transaction hanya untuk kebutuhan dashboard. Reporting menggunakan data dari source module masing-masing.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-HQ-10 | Manajemen dapat memantau performa penjualan dan status operasional seluruh outlet dari satu dashboard | HQ Dashboard |
| BR-HQ-11 | Manajemen dapat memantau kesiapan outlet meliputi perangkat, koneksi, dan versi konfigurasi | Operational Reporting / Dependency PRD-19 & PRD-20 |
| BR-HQ-12 | Hak akses berdasarkan fungsi kerja dan cakupan organization, region, atau outlet | Data Scope |
| BR-HQ-13 | Data antar-brand/franchise dipisahkan sesuai hak akses | Data Scope |
| BR-FIN-15 | Laporan harus dapat dijadwalkan pengirimannya kepada penerima yang berhak | Scheduled Report — Could |
| BRU-01 | Transaksi memiliki identitas dan konteks yang lengkap | Reporting Source |
| BRU-08 | Aktivitas sensitif memiliki actor, alasan, waktu, nilai, approval | Audit / Exception Reporting |
| BRU-11 | Business date | Reporting Date |
| BRU-12 | Role dan organization scope | Authorization / Data Scope |
| KPI-01 | Data penjualan outlet di HQ maksimal 5 menit sejak transaksi | Data Freshness |
| KPI-02 | Rekonsiliasi harian maksimal 4 jam kerja setelah business day ditutup | Finance Reporting Dependency |
| KPI-04 | Selisih stok sistem dan aktual maksimal 1,5% per periode opname | Inventory Reporting |
| KPI-05 | 100% refund, void, discount override, cash payout, adjustment memiliki actor, alasan, approval | Audit / Exception Reporting |
| KPI-09 | Minimal 90% pengguna target aktif pada bulan pertama go-live | Usage Reporting bila instrumentation tersedia |
| KPI-10 | Kesalahan pesanan turun minimal 30% dalam 6 bulan dibanding baseline | Operational Reporting |
| PB-03 | Order dan payment perlu satu alur dan data terpadu | Sales / Payment Reporting |
| PB-04 | Stok per lokasi transparan dan movement tercatat | Inventory Reporting |
| PB-06 | Payment, marketplace, dan jurnal dapat ditelusuri dalam satu referensi | Payment / Finance Reporting |
| OBJ-02 | Standardisasi product, price, promotion, access, policy | Reporting sebagai visibility layer |
| OBJ-05 | Mengurangi pekerjaan manual, selisih data, dan aktivitas berisiko yang tidak terpantau | Reporting / Exception Monitoring |

---

# Prioritas Requirement

| Requirement | Prioritas BRD | Prioritas PRD |
| :---- | :---- | :---- |
| HQ Sales Dashboard | Must / P0 | P0 |
| Outlet Dashboard | Must / P0 | P0 |
| Basic Sales Reporting | Must / P0 | P0 |
| Organization / Outlet Scope | Must | P0 |
| Data Freshness Monitoring | Must terkait KPI-01 | P0 |
| Product Reporting | Must dalam cakupan reporting | P0 |
| Inventory Overview | Must dalam cakupan reporting | P0 |
| Payment Overview | Must dalam cakupan reporting | P0 |
| Finance Reporting | Must dalam cakupan reporting | P0 |
| Customer Reporting | Must dalam cakupan reporting | P0 |
| Audit / Exception Reporting | Must untuk kontrol sensitif | P0 |
| Staff Reporting | Must dalam cakupan reporting | P0 |
| Advanced Analytics | Tidak dirinci BRD | TBD |
| Scheduled Report | Could — BR-FIN-15 | P2 |
| CSV/PDF/Excel Export | Turunan BR-FIN-14 (ekspor sesuai hak akses dan cakupan data) | P1 |
| Advanced AI Forecasting | WH-01 — Won't Have Now | Out of Scope |

Catatan: BRD menyebut **laporan dasar** sebagai bagian dari Phase 1 Core POS & HQ, sedangkan laporan/analitik yang lebih lanjut dapat berkembang pada fase berikutnya.

**Referensi BRD: Bab 15.1–15.2.**

---

# Catatan Boundary Antar Modul

### PRD-06 POS & Order Management

Mengelola transaksi/order sebagai **source data**.

### PRD-07 Payment Management

Mengelola payment sebagai **source data payment**.

### PRD-08 Shift & Cash Management

Mengelola shift dan cash movement sebagai **source data operasional kas**.

### PRD-09 Inventory Management

Mengelola inventory sebagai **source data stok dan movement**.

### PRD-10 Reporting & Dashboard

Mengelola **penyajian, agregasi, filtering, dan monitoring data bisnis** dari berbagai source module.

### PRD-15 Finance & Reconciliation

Mengelola finance/reconciliation sebagai source domain finance; PRD-10 hanya menyajikan hasil/reporting.

### PRD-16 Approval & Audit

Mengelola approval dan audit trail; PRD-10 hanya menyediakan reporting/monitoring atas data tersebut.

### PRD-19 Device Management

Mengelola device/register; PRD-10 dapat menggunakan status device sebagai operational reporting bila tersedia.

---

# Catatan Penutup

PRD-010 merupakan turunan dari **BRD Sistem POS Multicabang Terpadu v3.0 Corporate**, terutama cakupan pelaporan pada Bab 6.1, BR-HQ-10, BR-HQ-12, BR-HQ-13, BRU-01, BRU-08, BRU-11, BRU-12, serta KPI-01, KPI-02, KPI-04, KPI-05, KPI-09, dan KPI-10.

BRD menetapkan bahwa platform menyediakan:

- Dashboard HQ dan outlet.
- Pelaporan penjualan.
- Pelaporan produk.
- Pelaporan staf.
- Pelaporan inventaris.
- Pelaporan pelanggan.
- Pelaporan payment.
- Pelaporan finance.
- Pelaporan audit.

**Referensi BRD: Bab 6.1 — Pelaporan.** fileciteturn35file0L98-L107

BRD juga menetapkan bahwa HQ dapat memantau performa penjualan dan status operasional seluruh outlet dari satu dashboard melalui **BR-HQ-10**, dan PRD-02 telah menetapkan PRD-10 sebagai modul yang menangani dashboard performa penjualan seluruh outlet. fileciteturn34file0L70-L78

Target freshness data penjualan adalah maksimal **5 menit sejak transaksi** berdasarkan **KPI-01**. fileciteturn35file4L338-L354

Reporting & Dashboard termasuk kebutuhan **laporan dasar pada Phase 1 Core POS & HQ**, sementara analitik yang lebih matang berkembang pada fase berikutnya. fileciteturn35file7L670-L722

PRD ini tidak menetapkan:

- Formula final setiap metric.
- SQL/query.
- Struktur tabel PostgreSQL.
- Endpoint Laravel.
- Component Next.js.
- Teknologi chart.
- Mekanisme caching.
- Mekanisme event/queue.
- Format export tertentu.
- Algoritma forecasting.

Hal tersebut mengikuti batas BRD bahwa detail layar, API, model data, validasi, algoritma, dan test case rinci diturunkan ke SRS dan dokumen desain. fileciteturn35file1L177-L186

**Sumber utama:** BRD Sistem POS Multicabang Terpadu v3.0 Corporate.
