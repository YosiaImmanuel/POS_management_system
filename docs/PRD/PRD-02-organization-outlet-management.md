# PRD - Unified Multibranch POS Platform - Modul Organization & Outlet Management

# [PRD-002] - Organization & Outlet Management

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Organization & Outlet Management | HQ / Central Administrator, Regional Manager, Outlet Manager, Business Owner / Franchise Owner | Web | P0 / Must Have — Phase 1 Core POS & HQ | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner |
| Approver | Project Manager |
| Contributor | Business Analyst, UI/UX Designer, Frontend Developer, Backend Developer, QA Engineer |
| Informed | Stakeholder, Head of Operations, Regional / Outlet Manager |

---

# Background Context

Unified Multibranch POS Platform digunakan untuk mengelola operasional dari satu hingga ratusan outlet. Sistem membutuhkan governance terpusat agar struktur organisasi, brand, region, outlet, warehouse, dan kebijakan pusat dapat dikelola secara konsisten.

BRD menetapkan bahwa bisnis harus dapat mengelola struktur organisasi dan brand secara terpusat serta mengelola region, outlet, dan warehouse beserta atributnya.

**Referensi BRD: BR-HQ-01, BR-HQ-02.**

BRD juga menetapkan bahwa HQ harus dapat membuat outlet baru berdasarkan template konfigurasi yang telah ditetapkan. Hal ini mendukung tujuan bisnis untuk menstandarkan konfigurasi outlet melalui Headquarter dengan fleksibilitas lokal yang terkontrol.

**Referensi BRD: BR-HQ-04, OBJ-02.**

HQ juga dapat mendistribusikan konfigurasi pusat kepada kelompok outlet yang dipilih dan menentukan area konfigurasi yang boleh di-override oleh outlet.

**Referensi BRD: BR-HQ-05, BR-HQ-06, BR-HQ-07, BRU-09.**

Modul ini menjadi fondasi struktur organisasi dan outlet yang akan digunakan oleh modul POS, inventory, purchasing, reporting, finance, user access, dan modul operasional lainnya.

---

# Problem Definition

## Apa problem / job yang dituju?

Pengelolaan banyak outlet membutuhkan struktur organisasi yang terpusat dan konsisten. Tanpa struktur master yang jelas, data outlet, region, brand, warehouse, dan konfigurasi pusat dapat tersebar atau berbeda antarunit.

BRD mengidentifikasi kondisi di mana harga, menu, promo, pajak, dan konfigurasi dapat berubah manual per outlet sehingga standar brand tidak konsisten dan risiko human error meningkat.

**Referensi BRD: PB-02, OBJ-02.**

## Siapa yang menghadapi problem ini & seberapa penting?

- HQ / Central Administrator.
- Regional Manager.
- Outlet Manager.
- Business Owner / Franchise Owner.
- Tim Operations yang mengelola pembukaan dan operasional outlet.
- Tim yang membutuhkan struktur organisasi sebagai cakupan data dan konfigurasi.

Modul ini merupakan **P0 / Must Have** karena domain Headquarter dan Multicabang secara langsung mencakup organization, brand, region, outlet, dan warehouse sebagai bagian dari ruang lingkup sistem.

**Referensi BRD: BR-HQ-01, BR-HQ-02, OBJ-02.**

## Bagaimana mereka menyelesaikannya hari ini?

BRD menggambarkan kondisi bisnis di mana konfigurasi seperti harga, menu, promo, pajak, dan konfigurasi dapat diubah manual per outlet. Kondisi tersebut menyebabkan standar brand tidak konsisten dan meningkatkan risiko human error.

**Referensi BRD: PB-02.**

Target sistem adalah governance terpusat dengan HQ sebagai penentu standar dan outlet hanya dapat melakukan override sesuai batas kewenangan yang ditetapkan.

**Referensi BRD: Prinsip Bisnis “Centralized governance, local execution”, BR-HQ-07, BRU-09.**

---

# Jobs To Be Done

- Sebagai HQ, saya ingin mengelola struktur organization dan brand secara terpusat agar struktur bisnis dapat digunakan secara konsisten.
  - **Referensi BRD: BR-HQ-01.**

- Sebagai HQ, saya ingin mengelola region, outlet, dan warehouse beserta atributnya agar seluruh lokasi operasional memiliki master data yang jelas.
  - **Referensi BRD: BR-HQ-02.**

- Sebagai HQ, saya ingin membuat outlet baru berdasarkan template konfigurasi agar proses setup outlet mengikuti standar pusat.
  - **Referensi BRD: BR-HQ-04, KPI-08.**

- Sebagai HQ, saya ingin menentukan kelompok outlet yang menerima konfigurasi pusat agar standar operasional dapat diterapkan secara terkontrol.
  - **Referensi BRD: BR-HQ-05, BR-HQ-06.**

- Sebagai HQ, saya ingin menentukan area konfigurasi yang boleh di-override oleh outlet agar fleksibilitas lokal tetap berada dalam batas kewenangan.
  - **Referensi BRD: BR-HQ-07, BRU-09.**

- Sebagai HQ, saya ingin melihat override yang aktif pada outlet beserta pelakunya agar perubahan konfigurasi dapat dipantau.
  - **Referensi BRD: BR-HQ-08.**

- Sebagai HQ, saya ingin mengembalikan konfigurasi outlet yang di-override ke standar pusat agar konsistensi konfigurasi dapat dipulihkan.
  - **Referensi BRD: BR-HQ-09.**

---

# Scope of Work

## 1. Organization Management

- Pengelolaan struktur organization.
  - **Referensi BRD: BR-HQ-01.**

- Pengelolaan brand dalam struktur organisasi.
  - **Referensi BRD: BR-HQ-01.**

- Pengelolaan hubungan organization, brand, region, outlet, dan warehouse.
  - **Referensi BRD: BR-HQ-01, BR-HQ-02.**

## 2. Region Management

- Pengelolaan region.
- Pengelolaan atribut region.
- Pengelolaan keterkaitan region dengan outlet.
  - **Referensi BRD: BR-HQ-02.**

## 3. Outlet Management

- Create outlet.
- View outlet.
- Update outlet.
- Pengelolaan atribut outlet.
- Pengelolaan status outlet.
- Pengelolaan hubungan outlet dengan organization, brand, dan region.
  - **Referensi BRD: BR-HQ-02.**

## 4. Warehouse Management

- Pengelolaan warehouse.
- Pengelolaan atribut warehouse.
- Pengelolaan hubungan warehouse dengan struktur organisasi/lokasi.
  - **Referensi BRD: BR-HQ-02.**

## 5. Outlet Setup & Configuration Template

- Pembuatan outlet baru berdasarkan template konfigurasi.
- Penerapan konfigurasi awal dari template ke outlet baru.
- Penyimpanan referensi template yang digunakan pada outlet.
  - **Referensi BRD: BR-HQ-04.**

## 6. Central Configuration Distribution

- Pemilihan kelompok outlet sebagai target distribusi konfigurasi.
- Distribusi katalog produk dan struktur harga kepada kelompok outlet.
  - **Referensi BRD: BR-HQ-05.**

- Distribusi konfigurasi pajak, service charge, promo, dan role kepada kelompok outlet.
  - **Referensi BRD: BR-HQ-06.**

### Catatan Scope

Detail isi katalog produk, struktur harga, pajak, service charge, promo, dan role bukan tanggung jawab penuh PRD-002. Modul ini berfungsi sebagai konteks organisasi/outlet dan mekanisme distribusi konfigurasi yang ditetapkan BRD.

Detail domain masing-masing akan dijelaskan pada:
- **PRD-03 User, Role & Permission** untuk role dan permission.
- **PRD-04 Product & Catalog Management** untuk katalog dan harga.
- **PRD-11 Promotion & Discount** untuk promo.
- **PRD-15 Finance & Reconciliation** untuk kebutuhan keuangan/reconciliation terkait konfigurasi yang relevan.

## 7. Outlet Override Governance

- HQ dapat menentukan area konfigurasi yang boleh di-override outlet.
  - **Referensi BRD: BR-HQ-07.**

- Sistem menyimpan status override yang aktif.
  - **Referensi BRD: BR-HQ-08.**

- Sistem dapat menampilkan outlet yang memiliki override beserta pelakunya.
  - **Referensi BRD: BR-HQ-08.**

- HQ dapat mengembalikan konfigurasi outlet yang di-override ke standar pusat.
  - **Referensi BRD: BR-HQ-09.**

- Override harus mengikuti batas kewenangan yang ditentukan HQ.
  - **Referensi BRD: BRU-09.**

---

# Out of Scope

- Pengelolaan user, role, dan permission secara penuh.
  - Dibahas pada **PRD-03 User, Role & Permission**.
  - **Referensi BRD: BR-HQ-12.**

- Pengelolaan register dan device secara detail.
  - Dibahas pada **PRD-19 Device Management**.
  - **Referensi BRD: BR-HQ-03.**

- Pengelolaan katalog produk secara detail.
  - Dibahas pada **PRD-04 Product & Catalog Management**.

- Pengelolaan promo secara detail.
  - Dibahas pada **PRD-11 Promotion & Discount**.

- Pengelolaan transaksi POS.
  - Dibahas pada **PRD-06 POS & Order Management**.

- Pengelolaan inventory warehouse secara operasional.
  - Dibahas pada **PRD-09 Inventory Management**.

- Dashboard performa penjualan seluruh outlet.
  - Dibahas pada **PRD-10 Reporting & Dashboard**.
  - **Referensi BRD: BR-HQ-10.**

- Monitoring kesiapan perangkat, koneksi, dan versi konfigurasi terakhir.
  - Dibahas pada **PRD-19 Device Management** dan **PRD-20 Monitoring & Support**.
  - **Referensi BRD: BR-HQ-11.**

- Penetapan hak akses berdasarkan fungsi kerja dan cakupan organisasi.
  - Dibahas pada **PRD-03 User, Role & Permission**.
  - **Referensi BRD: BR-HQ-12.**

---

# Spesifikasi Field

## Organization

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Organization Name | Text | Nama organization harus dapat diidentifikasi | Ya | Detail panjang/format belum ditentukan BRD | BR-HQ-01 |
| Organization Code | Text | Identifier organization | TBD | Format belum ditentukan BRD | BR-HQ-01 |
| Status | Select | Menunjukkan status organization | TBD | Nilai status final belum ditentukan BRD | BR-HQ-01 |

## Brand

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Brand Name | Text | Nama brand harus dapat diidentifikasi | Ya | Dikelola secara terpusat | BR-HQ-01 |
| Brand Code | Text | Identifier brand | TBD | Format belum ditentukan BRD | BR-HQ-01 |
| Organization | Reference | Brand harus terkait dengan struktur organization | Ya | Relasi organisasi | BR-HQ-01, BR-HQ-13 |

## Region

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Region Name | Text | Nama region | Ya | Atribut detail belum ditentukan BRD | BR-HQ-02 |
| Region Code | Text | Identifier region | TBD | Format belum ditentukan BRD | BR-HQ-02 |
| Organization | Reference | Region berada dalam struktur organization | Ya | Relasi organisasi | BR-HQ-02 |

## Outlet

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Outlet Name | Text | Nama outlet | Ya | Atribut detail outlet ditentukan pada desain data | BR-HQ-02 |
| Outlet Code | Text | Identifier outlet | Ya | Harus dapat membedakan outlet | BR-HQ-02 |
| Organization | Reference | Menentukan organization pemilik outlet | Ya | Scope organisasi | BR-HQ-01, BR-HQ-02 |
| Brand | Reference | Menentukan brand outlet | Ya | Mendukung multi-brand | BR-HQ-01, BR-HQ-13 |
| Region | Reference | Menentukan region outlet | Ya | Relasi region-outlet | BR-HQ-02 |
| Outlet Status | State | Menunjukkan kondisi operasional outlet | TBD | Nilai status final belum ditentukan BRD | BR-HQ-02 |
| Configuration Template | Reference | Template yang digunakan saat setup outlet | Kondisional | Digunakan saat outlet dibuat dari template | BR-HQ-04 |

## Warehouse

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Warehouse Name | Text | Nama warehouse | Ya | Detail atribut belum ditentukan BRD | BR-HQ-02 |
| Warehouse Code | Text | Identifier warehouse | TBD | Format belum ditentukan BRD | BR-HQ-02 |
| Organization / Location | Reference | Menentukan keterkaitan warehouse dengan struktur organisasi | Ya | Detail hierarchy TBD | BR-HQ-02 |

### Catatan

BRD hanya menetapkan bahwa organization, brand, region, outlet, dan warehouse beserta atributnya harus dapat dikelola. BRD tidak menetapkan secara rinci seluruh field, format kode, enum status, alamat, jam operasional, timezone, atau struktur database. Detail tersebut harus ditentukan pada SRS/FRD dan desain data.

**Referensi BRD: BR-HQ-01, BR-HQ-02.**

---

# State Organization & Outlet

| Komponen / State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Organization List | Organization tersedia | Menampilkan daftar organization | View / Manage | BR-HQ-01 |
| Brand List | Brand tersedia | Menampilkan brand dalam organization | View / Manage | BR-HQ-01 |
| Region List | Region tersedia | Menampilkan region | View / Manage | BR-HQ-02 |
| Outlet Draft | Outlet sedang dibuat | Menampilkan data outlet yang belum selesai | Continue / Save | BR-HQ-02, BR-HQ-04 |
| Outlet Active | Outlet siap digunakan | Outlet tersedia dalam struktur organisasi | View / Manage | BR-HQ-02 |
| Outlet Inactive | Outlet tidak aktif | Outlet tidak digunakan sebagai outlet operasional aktif | View / Manage | BR-HQ-02 |
| Template Applied | Template konfigurasi diterapkan | Konfigurasi awal outlet berasal dari template | Review / Continue | BR-HQ-04 |
| Configuration Published | Konfigurasi pusat didistribusikan | Outlet menerima konfigurasi yang ditetapkan | View status | BR-HQ-05, BR-HQ-06 |
| Override Allowed | Area konfigurasi boleh diubah outlet | Outlet dapat melakukan override sesuai batas | Override | BR-HQ-07, BRU-09 |
| Override Active | Outlet memiliki konfigurasi berbeda dari pusat | Sistem menampilkan override dan pelaku | Review / Revert | BR-HQ-08 |
| Override Reverted | Override dikembalikan | Konfigurasi outlet kembali ke standar pusat | View | BR-HQ-09 |

Catatan: nilai status seperti `Active`, `Inactive`, atau `Draft` pada tabel state merupakan representasi perilaku produk untuk kebutuhan PRD. BRD tidak menetapkan enum status final.

---

# Forecasted Impact Metrics

- **KPI-08 — Waktu setup outlet baru:** maksimal **1 hari kerja** setelah master data dan perangkat siap.
  - **Referensi BRD: KPI-08.**

- **KPI-03 — Penerapan konfigurasi pusat:** minimal **95% outlet online menerima perubahan dalam 15 menit**.
  - **Referensi BRD: KPI-03.**

- **100% outlet yang dibuat melalui proses setup** memiliki struktur organization/brand/region dan konfigurasi awal yang dapat ditelusuri.
  - Turunan dari **BR-HQ-01, BR-HQ-02, BR-HQ-04**.

- **100% override aktif** dapat diidentifikasi beserta outlet dan pelakunya.
  - Turunan dari **BR-HQ-08**.

- **Security & Access acceptance gate** tetap terpenuhi untuk akses terhadap pengelolaan organization, outlet, konfigurasi, dan override.
  - **Referensi BRD: AG-08.**

Catatan: KPI-03 dan KPI-08 merupakan target BRD. Metric 100% pada dua poin terakhir adalah acceptance metric PRD untuk memastikan requirement BRD dapat diverifikasi; bukan KPI baru yang menggantikan KPI BRD.

---

# User Flow

### Alur Membuat Organization

1. Pengguna dengan hak akses yang sesuai membuka Organization Management.
2. Sistem menampilkan daftar organization.
3. Pengguna memilih Create Organization.
4. Pengguna mengisi informasi organization.
5. Sistem melakukan validasi.
6. Sistem menyimpan organization.
7. Organization tersedia untuk struktur brand, region, outlet, dan warehouse sesuai kewenangan.

**Referensi BRD: BR-HQ-01.**

Flow:

```text
Organization Management
        ↓
Create Organization
        ↓
Input Organization
        ↓
Validation
        ↓
Save
        ↓
Organization Created
```

---

### Alur Membuat Brand

1. Pengguna membuka organization yang dipilih.
2. Pengguna memilih Create Brand.
3. Pengguna mengisi informasi brand.
4. Sistem memvalidasi data.
5. Sistem menyimpan brand di bawah organization.
6. Brand dapat digunakan pada struktur outlet sesuai kewenangan.

**Referensi BRD: BR-HQ-01, BR-HQ-13.**

Flow:

```text
Organization
    ↓
Create Brand
    ↓
Input Brand
    ↓
Validation
    ↓
Save
    ↓
Brand Created
```

---

### Alur Membuat Region

1. Pengguna membuka organization.
2. Pengguna memilih Create Region.
3. Pengguna mengisi informasi region.
4. Sistem melakukan validasi.
5. Sistem menyimpan region.
6. Outlet dapat dikaitkan dengan region tersebut.

**Referensi BRD: BR-HQ-02.**

---

### Alur Membuat Outlet dari Template

1. HQ membuka Outlet Management.
2. HQ memilih Create Outlet.
3. Sistem menampilkan template konfigurasi yang tersedia.
4. HQ memilih template.
5. HQ mengisi atau meninjau data outlet.
6. Sistem melakukan validasi struktur organization, brand, dan region.
7. Sistem membuat outlet.
8. Sistem menerapkan konfigurasi awal berdasarkan template.
9. Outlet tersedia untuk proses setup berikutnya.

**Referensi BRD: BR-HQ-04.**

Flow:

```text
Outlet Management
        ↓
Create Outlet
        ↓
Select Configuration Template
        ↓
Input / Review Outlet Data
        ↓
Validation
        ↓
Create Outlet
        ↓
Apply Template
        ↓
Outlet Ready
```

---

### Alur Distribusi Konfigurasi Pusat

1. HQ memilih jenis konfigurasi yang akan didistribusikan.
2. HQ memilih kelompok outlet target.
3. Sistem menampilkan target outlet.
4. HQ melakukan konfirmasi distribusi.
5. Sistem menerapkan konfigurasi ke outlet target.
6. Sistem menyediakan status penerapan konfigurasi.
7. Outlet menggunakan konfigurasi yang diterima sesuai kebijakan.

**Referensi BRD: BR-HQ-05, BR-HQ-06.**

Flow:

```text
Central Configuration
        ↓
Select Configuration
        ↓
Select Outlet Group
        ↓
Review
        ↓
Publish
        ↓
Configuration Distributed
        ↓
Outlet Status
```

---

### Alur Override Configuration

1. HQ menentukan area konfigurasi yang dapat di-override.
2. Outlet melakukan perubahan pada area yang diperbolehkan.
3. Sistem memvalidasi apakah area tersebut boleh di-override.
4. Jika diperbolehkan, sistem menyimpan override.
5. Sistem mencatat outlet dan pelaku override.
6. HQ dapat melihat daftar override aktif.
7. HQ dapat mengembalikan override ke standar pusat.

**Referensi BRD: BR-HQ-07, BR-HQ-08, BR-HQ-09, BRU-09.**

Flow:

```text
HQ Define Override Area
        ↓
Outlet Override
        ↓
Check Allowed Area
        ↓
Save Override
        ↓
Record Actor
        ↓
HQ Review Override
        ↓
Revert?
  ├── Ya → Restore Central Standard
  └── Tidak → Override Remains Active
```

---

### Catatan

- HQ menetapkan standar pusat; outlet hanya dapat melakukan override sesuai batas kewenangan.
  - **Referensi BRD: Centralized governance, local execution; BR-HQ-07; BRU-09.**
- Distribusi konfigurasi harus dapat dipantau statusnya.
  - **Referensi BRD: BR-HQ-05, BR-HQ-06, KPI-03.**
- Pengelolaan device/register tidak dilakukan di PRD-002.
  - **Referensi BRD: BR-HQ-03.**

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

- Organization List.
- Organization Detail.
- Brand Management.
- Region Management.
- Outlet List.
- Outlet Detail.
- Create Outlet.
- Configuration Template Selection.
- Outlet Configuration.
- Central Configuration Distribution.
- Outlet Group Selection.
- Override Configuration.
- Active Override List.
- Revert to Central Standard.
- Loading State.
- Empty State.
- Validation Error.
- Success State.
- Permission / Forbidden State.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai HQ saya ingin mengelola organization agar struktur bisnis dapat dikelola secara terpusat. | - Organization dapat dibuat dan dikelola.<br>- Organization menjadi bagian dari struktur bisnis yang dapat digunakan oleh entitas terkait. | TBD | High — BR-HQ-01 |
| Sebagai HQ saya ingin mengelola brand agar struktur brand dapat dikelola secara terpusat. | - Brand dapat dibuat dan dikelola.<br>- Brand terkait dengan organization.<br>- Data antar-brand dapat dipisahkan sesuai hak akses. | TBD | High — BR-HQ-01, BR-HQ-13 |
| Sebagai HQ saya ingin mengelola region, outlet, dan warehouse agar seluruh lokasi operasional memiliki master data. | - Region dapat dikelola.<br>- Outlet dapat dikelola beserta atributnya.<br>- Warehouse dapat dikelola beserta atributnya. | TBD | High — BR-HQ-02 |
| Sebagai HQ saya ingin membuat outlet berdasarkan template agar setup outlet mengikuti standar pusat. | - Template dapat dipilih saat membuat outlet.<br>- Data outlet divalidasi.<br>- Konfigurasi awal template diterapkan pada outlet. | TBD | High — BR-HQ-04, KPI-08 |
| Sebagai HQ saya ingin mendistribusikan katalog dan struktur harga ke kelompok outlet. | - HQ dapat memilih kelompok outlet.<br>- Konfigurasi dapat dipublish ke target outlet.<br>- Status penerapan dapat dipantau. | TBD | High — BR-HQ-05, KPI-03 |
| Sebagai HQ saya ingin mendistribusikan pajak, service charge, promo, dan role ke kelompok outlet. | - HQ dapat memilih target outlet.<br>- Konfigurasi dapat didistribusikan sesuai kewenangan.<br>- Detail domain konfigurasi mengikuti modul masing-masing. | TBD | High — BR-HQ-06 |
| Sebagai HQ saya ingin menentukan area konfigurasi yang dapat di-override outlet. | - HQ dapat menentukan area yang boleh di-override.<br>- Area di luar kewenangan tidak dapat di-override. | TBD | High — BR-HQ-07, BRU-09 |
| Sebagai HQ saya ingin melihat override aktif beserta pelakunya. | - Sistem menampilkan outlet yang memiliki override.<br>- Sistem menampilkan pelaku override.<br>- Daftar dapat digunakan untuk review. | TBD | High — BR-HQ-08 |
| Sebagai HQ saya ingin mengembalikan konfigurasi outlet ke standar pusat. | - HQ dapat memilih override aktif.<br>- Sistem mengembalikan konfigurasi ke standar pusat.<br>- Override tidak lagi berstatus aktif. | TBD | Medium — BR-HQ-09 |
| Sebagai outlet saya ingin melakukan override hanya pada konfigurasi yang diperbolehkan. | - Sistem memeriksa area konfigurasi.<br>- Override hanya dapat dilakukan pada area yang diizinkan HQ. | TBD | High — BR-HQ-07, BRU-09 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Organization Created | "Organization berhasil dibuat." | Toast |
| Brand Created | "Brand berhasil dibuat." | Toast |
| Region Created | "Region berhasil dibuat." | Toast |
| Outlet Created | "Outlet berhasil dibuat." | Toast |
| Warehouse Created | "Warehouse berhasil dibuat." | Toast |
| Template Applied | "Template konfigurasi berhasil diterapkan." | Success |
| Configuration Published | "Konfigurasi berhasil didistribusikan ke outlet yang dipilih." | Success |
| Override Success | "Perubahan konfigurasi berhasil disimpan." | Success |
| Override Restricted | "Konfigurasi ini tidak dapat diubah oleh outlet." | Error |
| Revert Success | "Konfigurasi outlet berhasil dikembalikan ke standar pusat." | Success |
| Validation Error | "Periksa kembali data yang Anda masukkan." | Validation |
| Empty Organization | "Belum ada organization." | Empty state |
| Empty Outlet | "Belum ada outlet." | Empty state |
| Forbidden | "Anda tidak memiliki hak akses untuk melakukan tindakan ini." | 403 |

---

# Dependency

Modul ini menjadi dependency bagi:

- **PRD-03 User, Role & Permission**
  - Membutuhkan struktur organization, brand, region, dan outlet sebagai cakupan akses.
  - **Referensi BRD: BR-HQ-12.**

- **PRD-04 Product & Catalog Management**
  - Membutuhkan outlet/group outlet sebagai target distribusi katalog dan harga.
  - **Referensi BRD: BR-HQ-05.**

- **PRD-06 POS & Order Management**
  - Membutuhkan outlet sebagai lokasi operasional transaksi.
  - **Referensi BRD: BR-POS-01 s.d. BR-POS-24.**

- **PRD-09 Inventory Management**
  - Membutuhkan warehouse dan lokasi sebagai bagian dari struktur inventory.
  - **Referensi BRD: BR-HQ-02, BR-INV-01 s.d. BR-INV-19.**

- **PRD-10 Reporting & Dashboard**
  - Membutuhkan hierarchy organization/region/outlet untuk pelaporan.
  - **Referensi BRD: BR-HQ-10.**

- **PRD-11 Promotion & Discount**
  - Membutuhkan kelompok outlet sebagai target konfigurasi/promosi.
  - **Referensi BRD: BR-HQ-06.**

- **PRD-13 F&B Operations**
  - Membutuhkan outlet sebagai konteks operasional F&B.
  - **Referensi BRD: BR-FNB-01 s.d. BR-FNB-15.**

- **PRD-15 Finance & Reconciliation**
  - Membutuhkan struktur outlet dan organization untuk konteks keuangan.
  - **Referensi BRD: BR-FIN-01 s.d. BR-FIN-15.**

- **PRD-19 Device Management**
  - Membutuhkan outlet sebagai konteks register dan device.
  - Detail device dikelola pada PRD-19.
  - **Referensi BRD: BR-HQ-03.**

Modul ini sendiri bergantung pada:

- **PRD-01 Authentication & Access** untuk memastikan hanya pengguna dengan hak akses yang sesuai yang dapat mengelola organization dan outlet.
- **PRD-03 User, Role & Permission** untuk definisi role dan permission yang dapat diberikan pada struktur organisasi/outlet.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| OBJ-02 | Menstandarkan konfigurasi outlet melalui Headquarter dengan fleksibilitas lokal yang terkontrol | Background, Problem, Scope, Metrics |
| OBJ-07 | Menyediakan fondasi pertumbuhan multi-brand, franchise, regional, dan omnichannel | Background, Organization, Brand |
| PB-02 | Harga, menu, promo, pajak, dan konfigurasi diubah manual per outlet sehingga standar tidak konsisten | Problem Definition |
| BR-HQ-01 | Bisnis harus dapat mengelola struktur organisasi dan brand secara terpusat | Background, Scope, Field, User Flow, Acceptance Criteria |
| BR-HQ-02 | Bisnis harus dapat mengelola region, outlet, dan warehouse beserta atributnya | Scope, Field, State, Acceptance Criteria |
| BR-HQ-03 | Bisnis harus dapat mengelola register dan perangkat yang terdaftar pada setiap outlet | Out of Scope, Dependency |
| BR-HQ-04 | HQ harus dapat membuat outlet baru berdasarkan template konfigurasi yang telah ditetapkan | Scope, User Flow, Acceptance Criteria, KPI |
| BR-HQ-05 | HQ harus dapat mendistribusikan katalog produk dan struktur harga ke kelompok outlet yang dipilih | Scope, User Flow, Acceptance Criteria |
| BR-HQ-06 | HQ harus dapat mendistribusikan konfigurasi pajak, service charge, promo, dan role ke kelompok outlet yang dipilih | Scope, User Flow, Acceptance Criteria |
| BR-HQ-07 | HQ harus dapat menetapkan area konfigurasi mana yang boleh di-override oleh outlet | Scope, User Flow, Acceptance Criteria |
| BR-HQ-08 | Bisnis harus dapat melihat daftar override aktif pada setiap outlet beserta pelakunya | Scope, State, User Flow, Acceptance Criteria |
| BR-HQ-09 | HQ dapat mengembalikan konfigurasi outlet yang di-override ke standar pusat | Scope, State, User Flow, Acceptance Criteria |
| BR-HQ-10 | Manajemen dapat memantau performa penjualan dan status operasional seluruh outlet dari satu dashboard | Out of Scope, Dependency |
| BR-HQ-11 | Manajemen dapat memantau kesiapan outlet meliputi status perangkat, koneksi, dan versi konfigurasi | Out of Scope, Dependency |
| BR-HQ-12 | Hak akses berdasarkan fungsi kerja dan cakupan organization, region, atau outlet | Out of Scope, Dependency PRD-03 |
| BR-HQ-13 | Sistem harus dapat memisahkan data antar-brand atau antar-pemilik franchise sesuai hak akses | Scope, Field, Acceptance Criteria |
| BRU-09 | HQ menentukan area yang dapat di-override outlet beserta batas kewenangan persetujuannya | Scope, User Flow, Acceptance Criteria |
| KPI-03 | Minimal 95% outlet online menerima perubahan konfigurasi dalam 15 menit | Forecasted Impact Metrics |
| KPI-08 | Waktu setup outlet baru maksimal 1 hari kerja setelah master data dan perangkat siap | Forecasted Impact Metrics, Acceptance Criteria |
| AG-08 | Security & Access harus diuji dan disetujui | Forecasted Impact Metrics |

---

# Catatan Penutup

PRD-002 merupakan turunan dari **BRD Sistem POS Multicabang Terpadu**, khususnya domain **Headquarter dan Multicabang**.

PRD ini menetapkan kebutuhan produk untuk pengelolaan:

- Organization.
- Brand.
- Region.
- Outlet.
- Warehouse.
- Outlet setup menggunakan configuration template.
- Distribusi konfigurasi pusat ke kelompok outlet.
- Governance terhadap outlet override.

PRD ini **tidak menetapkan detail teknis implementasi** seperti struktur tabel PostgreSQL, endpoint Laravel, component Next.js, mekanisme caching, atau format API.

Detail teknis akan ditentukan pada SRS/FRD, solution architecture, data model, API contract, dan dokumen implementasi.

**Sumber utama:** BRD Sistem POS Multicabang Terpadu v3.0, terutama OBJ-02, OBJ-07, PB-02, BR-HQ-01 s.d. BR-HQ-13, BRU-09, KPI-03, KPI-08, dan AG-08.
