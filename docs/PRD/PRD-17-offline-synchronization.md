# PRD - Unified Multibranch POS Platform - Modul Offline & Synchronization

# [PRD-017] - Offline & Synchronization

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Offline & Synchronization | Cashier, Outlet Manager, System | POS / Web | P0 / Must Have | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner / Head of Operations |
| Approver | Project Manager / Business Owner |
| Contributor | Business Analyst, Frontend Developer, Backend Developer, QA Engineer, DevOps |
| Informed | Outlet Manager, HQ Operations, Finance, Stakeholder |

---

# Background Context

Offline & Synchronization merupakan modul yang memastikan operasional POS tetap dapat berjalan ketika koneksi jaringan tidak tersedia dan memastikan transaksi yang dibuat saat offline dapat dikirim kembali ke sistem ketika koneksi pulih.

BRD secara eksplisit menetapkan bahwa transaksi tunai harus tetap berjalan saat offline melalui **BR-POS-28**, kemudian transaksi offline harus tersinkron dan direkonsiliasi setelah koneksi pulih melalui **BR-POS-29**.

Modul ini menjadi penting karena POS merupakan sistem operasional outlet yang harus tetap dapat digunakan ketika koneksi mengalami gangguan.

---

# Problem Definition

## Apa problem / job yang dituju?

Ketika koneksi internet atau jaringan tidak tersedia, operasional POS berpotensi berhenti dan transaksi tidak dapat diproses.

Selain itu, transaksi yang dilakukan ketika offline harus dapat dikirim kembali ke sistem setelah koneksi pulih tanpa kehilangan data dan tetap dapat direkonsiliasi.

## Siapa yang menghadapi problem ini & seberapa penting?

- Cashier
- Outlet Manager
- Operations
- Finance
- System

Modul ini merupakan **P0 / Must Have** karena BRD secara eksplisit menetapkan offline cash transaction dan synchronization sebagai requirement **Must**.

## Bagaimana mereka menyelesaikannya hari ini?

BRD tidak menjelaskan secara spesifik mekanisme yang digunakan saat ini.

Karena itu PRD ini tidak mengasumsikan apakah proses sebelumnya menggunakan:

- pencatatan manual;
- spreadsheet;
- kertas;
- sistem lokal;
- atau metode lainnya.

---

# Jobs To Be Done

- Sebagai Cashier, saya ingin tetap memproses transaksi tunai ketika koneksi tidak tersedia.
  - **Referensi BRD: BR-POS-28.**

- Sebagai Cashier, saya ingin mengetahui bahwa POS sedang berada dalam kondisi offline.
  - **Referensi BRD: BR-POS-28.**

- Sebagai System, saya ingin menyimpan transaksi offline agar tidak hilang.
  - **Referensi BRD: BR-POS-28, BRU-01.**

- Sebagai System, saya ingin mengirim transaksi offline ketika koneksi kembali.
  - **Referensi BRD: BR-POS-29.**

- Sebagai Outlet Manager, saya ingin mengetahui status sinkronisasi transaksi outlet.
  - **Referensi BRD: BR-POS-29.**

- Sebagai System, saya ingin transaksi offline dapat direkonsiliasi setelah koneksi pulih.
  - **Referensi BRD: BR-POS-29.**

---

# Scope of Work

## 1. Offline Detection

Sistem dapat mengetahui kondisi ketika koneksi ke sistem pusat tidak tersedia.

POS harus memberikan indikasi bahwa sistem sedang berada dalam kondisi offline.

**Referensi BRD: BR-POS-28.**

---

## 2. Offline Transaction

Cash transaction tetap dapat dilakukan ketika offline.

Requirement ini berasal langsung dari **BR-POS-28**.

Scope transaksi offline pada BRD secara eksplisit menyebut cash transaction.

Karena itu PRD ini tidak menganggap seluruh payment method otomatis dapat digunakan offline.

**Referensi BRD: BR-POS-28.**

---

## 3. Local Transaction Storage

Transaksi yang dibuat ketika offline harus disimpan sehingga dapat diproses untuk synchronization setelah koneksi kembali.

Detail teknologi penyimpanan lokal belum ditentukan oleh BRD.

**Referensi BRD: BR-POS-28.**

---

## 4. Synchronization

Ketika koneksi kembali tersedia, transaksi offline harus dapat disinkronkan ke sistem pusat.

Requirement ini berasal dari **BR-POS-29**.

**Referensi BRD: BR-POS-29.**

---

## 5. Synchronization Status

Sistem perlu menyediakan status transaksi synchronization sehingga transaksi dapat diketahui apakah:

- masih menunggu sinkronisasi;
- berhasil disinkronkan;
- mengalami kegagalan.

Enum final belum ditentukan BRD.

**Referensi BRD: BR-POS-29.**

---

## 6. Reconciliation

Transaksi offline yang telah dikirim ke sistem pusat harus dapat direkonsiliasi setelah koneksi pulih.

BR-POS-29 secara eksplisit menggunakan istilah tersinkron dan terekonsiliasi.

**Referensi BRD: BR-POS-29.**

---

## 7. Duplicate Prevention

Synchronization tidak boleh menyebabkan transaksi offline tercatat sebagai transaksi ganda.

Catatan: kebutuhan pencegahan duplikasi merupakan konsekuensi dari kebutuhan synchronization/reconciliation, tetapi mekanisme teknisnya belum ditentukan oleh BRD.

**Referensi BRD: BR-POS-29.**

---

## 8. Sync Failure Handling

Jika transaksi gagal disinkronkan, sistem harus mempertahankan informasi bahwa transaksi belum berhasil disinkronkan sehingga dapat ditangani kembali.

Mekanisme retry otomatis/manual belum ditentukan BRD.

**Referensi BRD: BR-POS-29.**

---

# Out of Scope

- Payment method selain cash untuk offline transaction jika tidak ditetapkan BRD.

- Payment processing engine.
  - **PRD-07 Payment Management.**

- Order lifecycle utama.
  - **PRD-06 POS & Order Management.**

- Shift dan cash movement.
  - **PRD-08 Shift & Cash Management.**

- Approval workflow.
  - **PRD-16 Approval & Audit.**

- Audit trail platform.
  - **PRD-16 Approval & Audit.**

- Device registration dan device lifecycle.
  - **PRD-19 Device Management.**

- External integration.
  - **PRD-18 Integration Management.**

- Finance reconciliation secara keseluruhan.
  - **PRD-15 Finance & Reconciliation.**

PRD-06 sendiri menegaskan bahwa offline transaction synchronization berada di PRD-17, sementara payment, shift/cash, approval/audit, integration, dan device management berada pada modul masing-masing.

---

# Spesifikasi Field

## Offline Transaction Context

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Offline Transaction ID | Identifier | Unik | Ya | Identitas transaksi offline | BR-POS-28, BRU-01 |
| Source Transaction ID | Identifier / Reference | Harus dapat ditelusuri | Kondisional | ID transaksi ketika sudah tersedia | BRU-01 |
| Outlet | Reference | Mengacu outlet transaksi | Ya | Outlet asal transaksi | BRU-01 |
| Register | Reference | Mengacu register | Ya | Register transaksi | BRU-01 |
| Business Date | Date | Mengikuti business date | Ya | Dapat berbeda dari tanggal kalender | BRU-11 |
| Cashier | Reference | User yang melakukan transaksi | Ya | Actor | BRU-01, BRU-08 |
| Transaction Value | Numeric | Nilai transaksi harus dipertahankan | Ya | Nilai transaksi offline | BRU-01 |
| Created At | DateTime | Timestamp lokal | Ya | Waktu transaksi dibuat | BRU-08 |
| Sync Status | Enum | Lifecycle synchronization | Ya | Enum final TBD | BR-POS-29 |
| Synced At | DateTime | Diisi setelah berhasil sync | Kondisional | Waktu sync berhasil | BR-POS-29 |
| Sync Error | Text | Diisi jika synchronization gagal | Kondisional | Detail error | TBD |

### Catatan Field

BRD tidak menentukan:

- format ID;
- database lokal;
- teknologi local storage;
- format synchronization payload;
- API endpoint;
- retry interval;
- conflict resolution algorithm;
- encryption mechanism;
- queue technology.

Karena itu hal tersebut tidak dikunci dalam PRD dan harus ditentukan pada SRS/FRD serta technical design.

---

# State Offline

| Komponen / State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Online | Koneksi tersedia | POS berjalan normal | Process Transaction | BR-POS-28/29 |
| Offline | Koneksi tidak tersedia | Cash transaction tetap dapat diproses | Process Cash Transaction | BR-POS-28 |
| Pending Sync | Transaksi offline tersimpan | Menunggu koneksi/synchronization | Sync | BR-POS-29 |
| Syncing | Synchronization sedang berlangsung | Data dikirim ke sistem pusat | Wait | BR-POS-29 |
| Synced | Data berhasil dikirim | Transaksi tersedia di sistem pusat | View | BR-POS-29 |
| Sync Failed | Synchronization gagal | Transaksi tetap tercatat sebagai belum tersinkron | Retry / Resolve | BR-POS-29 |
| Reconciled | Transaksi sudah dicocokkan setelah sync | Transaksi dianggap telah direkonsiliasi | View | BR-POS-29 |

Catatan: beberapa state seperti Syncing, Sync Failed, dan Reconciled merupakan turunan proses yang diperlukan untuk merepresentasikan BR-POS-29. BRD tidak memberikan enum final.

---

# Forecasted Impact Metrics

PRD-17 tidak memiliki KPI numerik khusus yang secara eksplisit menetapkan:

- maksimal waktu synchronization;
- maksimal retry;
- synchronization success rate;
- maksimal offline duration.

Karena itu target tersebut TBD.

Metric bisnis yang terkait dengan modul ini antara lain:

## KPI-01 — Data Freshness

BRD menetapkan bahwa data penjualan outlet di HQ tersedia maksimal 5 menit sejak transaksi.

Offline synchronization menjadi salah satu dependency untuk menjaga freshness setelah transaksi offline kembali terhubung.

Catatan: KPI-01 tidak berarti transaksi offline harus selalu tersinkron dalam 5 menit ketika perangkat masih offline.

---

# User Flow

## Alur Offline Transaction

```text
POS
 ↓
Detect Connection
 ↓
Offline
 ↓
Cash Transaction
 ↓
Create Transaction
 ↓
Store Locally
 ↓
Pending Sync
```

**Referensi BRD: BR-POS-28.**

---

## Alur Synchronization

```text
Connection Restored
       ↓
Detect Online
       ↓
Load Pending Transactions
       ↓
Send Transaction
       ↓
Validate
       ↓
Synchronization
       ↓
Update Sync Status
       ↓
Reconciliation
```

**Referensi BRD: BR-POS-29.**

---

## Alur Synchronization Failure

```text
Pending Sync
     ↓
Send Transaction
     ↓
Synchronization Failed
     ↓
Keep Transaction
     ↓
Sync Failed
     ↓
Retry / Resolve
```

Mekanisme retry final belum ditentukan BRD.

**Referensi BRD: BR-POS-29.**

---

## Alur Offline → Online

```text
ONLINE
  ↓
Connection Lost
  ↓
OFFLINE
  ↓
Cash Transaction
  ↓
Local Storage
  ↓
Connection Restored
  ↓
ONLINE
  ↓
Synchronization
  ↓
Reconciliation
  ↓
Synced
```

**Referensi BRD: BR-POS-28, BR-POS-29.**

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

- Online Status Indicator.
- Offline Status Indicator.
- Offline Transaction.
- Pending Synchronization.
- Synchronization Progress.
- Synchronization Success.
- Synchronization Failed.
- Sync Error.
- Last Synchronization Status.
- Reconciliation Status.
- Empty State.
- Loading State.
- Error State.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai Cashier saya ingin tetap melakukan transaksi tunai ketika offline. | - POS dapat mendeteksi kondisi offline.<br>- Cash transaction tetap dapat diproses.<br>- Transaksi tidak hilang. | TBD | High — BR-POS-28 |
| Sebagai Cashier saya ingin mengetahui bahwa POS sedang offline. | - Status koneksi ditampilkan.<br>- User mengetahui bahwa sistem sedang offline. | TBD | High — BR-POS-28 |
| Sebagai System saya ingin menyimpan transaksi offline. | - Transaksi memiliki identitas.<br>- Outlet, register, cashier, business date, dan nilai transaksi tetap tersedia. | TBD | High — BR-POS-28, BRU-01 |
| Sebagai System saya ingin mengirim transaksi ketika koneksi kembali. | - Pending transaction dapat ditemukan.<br>- Data dikirim ke sistem pusat.<br>- Status synchronization diperbarui. | TBD | High — BR-POS-29 |
| Sebagai System saya ingin mencegah transaksi offline tercatat ganda. | - Transaction identity dapat digunakan untuk membedakan transaksi yang sama.<br>- Synchronization tidak menghasilkan duplicate transaction. | TBD | High — BR-POS-29, BRU-01 |
| Sebagai Outlet Manager saya ingin mengetahui status synchronization transaksi. | - Status pending/success/failed dapat diketahui. | TBD | Medium — BR-POS-29 |
| Sebagai bisnis saya ingin transaksi offline direkonsiliasi setelah koneksi pulih. | - Transaksi offline dapat ditelusuri setelah synchronization.<br>- Status reconciliation dapat diketahui. | TBD | High — BR-POS-29 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Online | "Koneksi tersedia." | Status |
| Offline | "Koneksi terputus. Transaksi tunai tetap dapat diproses." | Warning |
| Offline Transaction | "Transaksi diproses secara offline." | Info |
| Saved Offline | "Transaksi berhasil disimpan dan akan disinkronkan saat koneksi tersedia." | Success |
| Pending Sync | "Menunggu sinkronisasi." | Status |
| Syncing | "Sedang menyinkronkan transaksi..." | Loading |
| Sync Success | "Transaksi berhasil disinkronkan." | Success |
| Sync Failed | "Transaksi belum berhasil disinkronkan." | Error |
| Reconciliation | "Transaksi sedang direkonsiliasi." | Status |
| Reconciled | "Transaksi berhasil direkonsiliasi." | Success |
| No Pending Sync | "Tidak ada transaksi yang menunggu sinkronisasi." | Empty |
| Sync Error | "Sinkronisasi gagal. Silakan coba lagi." | Error |

---

# Dependency

## Dependency dari PRD-17

### PRD-06 POS & Order Management

PRD-06 merupakan dependency utama karena transaksi POS yang berjalan ketika offline berasal dari lifecycle POS.

BR-POS-28 dan BR-POS-29 secara eksplisit ditempatkan sebagai out of scope PRD-06 dan menjadi tanggung jawab PRD-17.

### PRD-07 Payment Management

PRD-17 membutuhkan konteks payment untuk mengetahui transaksi cash yang diperbolehkan berjalan saat offline.

Namun PRD-17 tidak mengambil alih payment processing.

### PRD-08 Shift & Cash Management

Transaksi cash offline dapat berdampak pada cash movement dan shift.

PRD-08 sendiri menyatakan bahwa sinkronisasi cash transaction ketika outlet offline berada pada PRD-17.

### PRD-15 Finance & Reconciliation

Setelah transaksi offline tersinkron, data dapat digunakan untuk proses finance/reconciliation.

PRD-17 tidak menggantikan financial reconciliation.

### PRD-19 Device Management

Offline capability berjalan pada device/register yang digunakan POS.

PRD-19 tetap bertanggung jawab atas device/register management.

### PRD-20 Monitoring & Support

Monitoring dapat menggunakan status synchronization untuk mengetahui kondisi operasional outlet.

---

# Modul yang Bergantung pada PRD-17

### PRD-06 POS & Order Management

Membutuhkan kemampuan transaksi offline untuk:

- BR-POS-28
- BR-POS-29

PRD-06 sudah menetapkan offline synchronization sebagai dependency PRD-17.

### PRD-08 Shift & Cash Management

Membutuhkan synchronization untuk cash transaction yang dilakukan saat outlet offline.

### PRD-10 Reporting & Dashboard

Membutuhkan data synchronization untuk menjaga freshness reporting.

PRD-10 secara eksplisit mencatat PRD-17 sebagai sumber sinkronisasi data yang memengaruhi availability/freshness reporting.

### PRD-15 Finance & Reconciliation

Membutuhkan transaksi offline yang sudah tersinkron untuk proses rekonsiliasi.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-POS-28 | Cash transaction tetap berjalan saat offline | Offline Transaction |
| BR-POS-29 | Offline transaction tersinkron dan direkonsiliasi setelah koneksi pulih | Synchronization & Reconciliation |
| BRU-01 | Transaksi final memiliki identitas dan konteks lengkap | Offline Transaction Context |
| BRU-08 | Aktivitas sensitif memiliki actor, alasan, waktu, nilai, approval | Transaction Traceability |
| BRU-10 | Transaksi offline sah berdasarkan konfigurasi terakhir di perangkat dan tidak boleh dihapus karena konflik sinkronisasi | Offline Transaction Validity |
| BRU-11 | Business date dapat berbeda dari tanggal kalender | Offline Transaction Context |
| BRU-12 | Akses data mengikuti role dan organization scope | Access / Dependency |
| NBR-02 | Transaksi tunai outlet berjalan minimal 24 jam dalam mode offline pada perangkat yang memenuhi syarat | Offline Continuity |
| KPI-01 | Data penjualan outlet di HQ maksimal 5 menit sejak transaksi | Data Freshness |
| PB-03 | Pesanan berbagai kanal tidak berada dalam satu alur | Operational Context |

BR-POS-28 dan BR-POS-29 merupakan requirement inti yang secara eksplisit dialokasikan ke PRD-17.

---

# Prioritas Requirement

| Requirement | Prioritas BRD | Prioritas PRD |
| :---- | :---- | :---- |
| Cash Transaction saat Offline | Must | P0 |
| Offline Transaction Synchronization | Must | P0 |
| Offline Transaction Reconciliation | Must | P0 |
| Offline Status Indicator | Turunan BR-POS-28 | P0 |
| Synchronization Status | Turunan BR-POS-29 | P0 |
| Duplicate Prevention | Turunan BR-POS-29 | P0 |
| Offline Validity / No-Deletion on Conflict | Must — BRU-10 | P0 |
| Offline Continuity 24 Jam | Must — NBR-02 | P0 |
| Retry Mechanism | Tidak ditentukan BRD | TBD |
| Conflict Resolution | Tidak ditentukan BRD | TBD |
| Background Sync | Tidak ditentukan BRD | TBD |
| Sync Scheduling | Tidak ditentukan BRD | TBD |
| Advanced Offline Payment Methods | Tidak ditentukan BRD | Out of Scope / TBD |

---

# Boundary Antar Modul

Agar tidak terjadi overlap:

### PRD-06 POS & Order Management

Bertanggung jawab atas:

- Order.
- Transaction lifecycle.
- Checkout.
- Transaction value.

### PRD-07 Payment Management

Bertanggung jawab atas:

- Payment method.
- Payment processing.
- Payment status.

### PRD-08 Shift & Cash Management

Bertanggung jawab atas:

- Shift.
- Cash movement.
- Cash balance/context.

### PRD-17 Offline & Synchronization

Bertanggung jawab atas:

- Offline detection.
- Offline cash transaction support.
- Local pending transaction.
- Synchronization.
- Synchronization status.
- Reconciliation context setelah synchronization.

### PRD-15 Finance & Reconciliation

Bertanggung jawab atas:

- Financial reconciliation.
- Settlement.
- Accounting.

### PRD-19 Device Management

Bertanggung jawab atas:

- Device.
- Register.
- Device lifecycle.

---

## Contoh Boundary Transaksi Offline

```text
PRD-06
Create POS Transaction
        ↓
Connection Check
        ↓
Offline
        ↓
PRD-17
Offline Transaction Storage
        ↓
Pending Sync
        ↓
Connection Restored
        ↓
PRD-17
Synchronization
        ↓
PRD-06
Transaction Available
        ↓
PRD-15
Finance / Reconciliation
```

---

# Catatan Penting untuk Implementasi

BRD tidak menentukan algoritma synchronization.

Karena itu PRD-17 tidak mengunci apakah sistem akan menggunakan:

- queue;
- background worker;
- retry exponential backoff;
- WebSocket;
- polling;
- event sourcing;
- local database tertentu;
- UUID tertentu;
- checksum/hash tertentu.

Begitu juga conflict resolution belum ditentukan BRD.

Jadi jangan langsung menganggap sistem harus menggunakan salah satu pendekatan tersebut pada tahap PRD.

Detail tersebut harus ditentukan pada:

- SRS;
- FRD;
- API Contract;
- Data Model;
- Architecture;
- Technical Design.

---

# Catatan Penutup

PRD-017 merupakan turunan dari BRD Sistem POS Multicabang Terpadu, terutama:

- **BR-POS-28 — Must:** Cash transaction tetap berjalan saat offline.
- **BR-POS-29 — Must:** Offline transaction tersinkron dan direkonsiliasi setelah koneksi pulih.
- **BRU-01:** Transaction identity.
- **BRU-08:** Traceability aktivitas.
- **BRU-10 — Business Rule:** transaksi offline sah berdasarkan konfigurasi terakhir dan tidak boleh dihapus karena konflik sinkronisasi.
- **BRU-11:** Business date.
- **BRU-12:** Role dan organization scope.
- **NBR-02:** transaksi tunai berjalan minimal 24 jam dalam mode offline.
- **KPI-01:** Data freshness.

BRD dan PRD-06 secara konsisten menempatkan offline transaction dan synchronization sebagai tanggung jawab PRD-17, sementara order, payment, shift/cash, finance, approval/audit, dan device tetap menjadi tanggung jawab modul masing-masing.

Inti PRD-17:

```text
Offline
   ↓
Cash Transaction Tetap Berjalan
   ↓
Simpan Transaksi
   ↓
Connection Restored
   ↓
Synchronization
   ↓
Reconciliation
```

Jadi PRD-17 bukan modul POS baru dan bukan modul payment baru. Ia adalah lapisan yang memastikan transaksi POS tertentu tetap dapat berjalan saat koneksi bermasalah dan kemudian kembali masuk ke sistem pusat secara terkontrol setelah koneksi pulih.