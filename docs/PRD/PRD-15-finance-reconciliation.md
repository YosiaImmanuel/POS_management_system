# PRD - Unified Multibranch POS Platform - Modul Finance & Reconciliation

# [PRD-015] - Finance & Reconciliation

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Finance & Reconciliation | Head of Finance, Finance Staff, HQ Finance, Management, Auditor | Web | P0 / Must | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Head of Finance |
| Approver | Head of Finance / Project Manager |
| Contributor | Finance Staff, Business Analyst, Backend Developer, Frontend Developer, QA Engineer, Internal Audit |
| Informed | Management, HQ, Outlet Manager, Operations, Stakeholder |

BRD secara eksplisit menempatkan Head of Finance sebagai pemilik rekonsiliasi dan kebijakan akuntansi, termasuk persetujuan pajak, settlement, mapping akun, dan financial acceptance.

---

# Background Context

Finance & Reconciliation merupakan modul yang menangani domain keuangan setelah transaksi terjadi.

Modul ini menjadi penghubung antara:

```text
Order
  ↓
Payment
  ↓
Settlement
  ↓
Reconciliation
  ↓
Finance
  ↓
Accounting / Journal Status
```

BRD menyatakan bahwa domain Pelaporan, Keuangan, dan Akuntansi memiliki nilai bisnis berupa:

- satu definisi angka yang digunakan seluruh organisasi;
- rekonsiliasi penerimaan dana yang dapat dibuktikan;
- pengurangan pekerjaan jurnal manual.

BRD juga menetapkan bahwa Finance harus dapat menelusuri transaksi dari order → payment → settlement → stok → jurnal melalui satu rangkaian referensi. Requirement tersebut digunakan oleh **PRD-07** sebagai dependency ke **PRD-15**.

---

# Problem Definition

## Apa problem / job yang dituju?

Bisnis membutuhkan sistem keuangan yang dapat:

- Menyatukan data transaksi dan pembayaran.
- Melakukan rekonsiliasi terhadap settlement.
- Mencatat selisih sebagai exception.
- Menyediakan status penyelesaian exception.
- Menyediakan data yang dapat ditelusuri sampai jurnal.
- Mengurangi pekerjaan jurnal manual.
- Menjaga satu definisi resmi untuk metrik keuangan.

BRD menyebut bahwa sebelumnya rekonsiliasi payment, marketplace, dan jurnal dilakukan secara manual.

## Siapa yang menghadapi problem ini & seberapa penting?

- Head of Finance.
- Finance Staff.
- HQ Finance.
- Management.
- Internal Audit.

Modul ini merupakan **P0 / Must** untuk kebutuhan finance dan reconciliation yang ditetapkan BRD.

## Bagaimana mereka menyelesaikannya hari ini?

BRD secara eksplisit menyebut bahwa rekonsiliasi:

- Payment.
- Marketplace.
- Jurnal.

sebelumnya dilakukan secara manual.

Target sistem adalah membuat transaksi, payment, settlement, fee, dan jurnal dapat ditelusuri dalam satu referensi.

---

# Jobs To Be Done

- Sebagai Finance, saya ingin menelusuri transaksi dari order sampai payment dan settlement agar penerimaan dana dapat diverifikasi.
  - **Referensi BRD: BR-FIN-13.**

- Sebagai Finance, saya ingin melakukan rekonsiliasi payment dengan settlement agar selisih dapat diketahui.
  - **Referensi BRD: BR-FIN-07.**

- Sebagai Finance, saya ingin mencatat provider fee agar nilai settlement dapat dibandingkan dengan nilai payment.
  - **Referensi BRD: BR-FIN-07.**

- Sebagai Finance, saya ingin mencatat marketplace settlement dan potongan terkait agar penerimaan marketplace dapat direkonsiliasi.
  - **Referensi BRD: BR-FIN-08.**

- Sebagai Finance, saya ingin melihat exception rekonsiliasi agar selisih dapat ditindaklanjuti.
  - **Referensi BRD: BR-FIN-09.**

- Sebagai Finance, saya ingin mengetahui status penyelesaian exception.
  - **Referensi BRD: BR-FIN-09.**

- Sebagai Finance, saya ingin menelusuri transaksi sampai status jurnal.
  - **Referensi BRD: BR-FIN-13.**

- Sebagai bisnis, saya ingin memiliki definisi tunggal untuk setiap metrik penjualan dan keuangan.
  - **Referensi BRD: BR-FIN-06.**

- Sebagai Finance, saya ingin mengurangi kebutuhan pencatatan jurnal manual.
  - **Referensi BRD: BR-FIN-13.**

---

# Scope of Work

## 1. Finance Transaction Traceability

Sistem harus menyediakan hubungan data yang memungkinkan Finance menelusuri transaksi.

Flow:

```text
Order
  ↓
Payment
  ↓
Settlement
  ↓
Fee
  ↓
Finance
  ↓
Journal Status
```

Untuk kebutuhan yang lebih lengkap, traceability juga dapat menghubungkan inventory context:

```text
Order
  ↓
Payment
  ↓
Settlement
  ↓
Inventory
  ↓
Finance
  ↓
Journal
```

**Referensi BRD: BR-FIN-13.**

BRD menyatakan bahwa Finance harus dapat menelusuri transaksi dari order hingga payment, settlement, stok, dan jurnal.

---

## 2. Digital Payment Reconciliation

Sistem harus mendukung rekonsiliasi penerimaan pembayaran digital dengan:

- Payment.
- Settlement.
- Provider.
- Provider fee.

Flow:

```text
Payment
   ↓
Provider
   ↓
Settlement
   ↓
Provider Fee
   ↓
Reconciliation
```

**Prioritas: Must.**

**Referensi BRD: BR-FIN-07.**

BRD secara eksplisit menetapkan bahwa penerimaan pembayaran digital harus dapat direkonsiliasi terhadap settlement dan biaya provider.

---

## 3. Marketplace Reconciliation

Sistem harus mendukung rekonsiliasi penerimaan marketplace terhadap:

- Settlement.
- Commission.
- Other deductions.

**Prioritas: Should.**

**Referensi BRD: BR-FIN-08.**

BRD menetapkan bahwa penerimaan marketplace harus dapat direkonsiliasi terhadap settlement, komisi, dan potongan lainnya.

Karena statusnya Should, fitur ini bukan core Must untuk tahap paling awal.

---

## 4. Reconciliation Exception

Setiap selisih hasil rekonsiliasi harus dapat dicatat sebagai exception.

Contoh:

```text
Expected Amount
       ↓
Actual Settlement
       ↓
Compare
       ↓
Match / Mismatch
```

Jika mismatch:

```text
Mismatch
   ↓
Exception
   ↓
Investigation
   ↓
Resolution
   ↓
Closed
```

**Prioritas: Must.**

**Referensi BRD: BR-FIN-09.**

BRD menyatakan bahwa selisih rekonsiliasi harus tercatat sebagai exception dengan status penyelesaian.

---

## 5. Reconciliation Status

Sistem harus dapat membedakan setidaknya kondisi:

- Belum direkonsiliasi.
- Sesuai.
- Selisih.
- Sedang ditangani.
- Selesai.

Namun BRD tidak menetapkan enum teknis final.

Karena itu enum final harus dikunci pada SRS/FRD.

---

## 6. Finance Journal Status

Finance harus dapat mengetahui status pencatatan jurnal yang berkaitan dengan transaksi.

Contoh context:

```text
Transaction
     ↓
Payment
     ↓
Settlement
     ↓
Finance
     ↓
Journal Status
```

PRD-15 bertanggung jawab terhadap accounting/reconciliation.

Namun detail chart of accounts, journal entry structure, debit/credit mapping, dan posting rule tidak ditentukan secara lengkap pada BRD, sehingga tidak dikunci di PRD ini.

---

## 7. Financial Metrics Definition

Sistem harus memiliki definisi tunggal dan terdokumentasi untuk setiap metrik penjualan dan keuangan.

**Prioritas: Must.**

**Referensi BRD: BR-FIN-06.**

BRD secara eksplisit menyatakan bahwa bisnis harus memiliki definisi tunggal dan terdokumentasi atas setiap metrik penjualan dan keuangan.

Tujuannya:

```text
POS
  ↓
Finance
  ↓
Reporting
  ↓
Dashboard
```

menggunakan definisi angka yang konsisten.

---

## 8. Finance Reporting Data

PRD-15 menjadi source domain finance, sedangkan penyajian dashboard/reporting berada di **PRD-10 Reporting & Dashboard**.

PRD-10 hanya mengambil hasil finance/reconciliation dari PRD-15.

---

## 9. Accounting Posting Context

Sistem harus menyediakan konteks yang dibutuhkan untuk pencatatan accounting.

Namun perlu dibedakan:

**PRD-15** bertanggung jawab atas:

- Finance.
- Reconciliation.
- Settlement.
- Accounting.
- Journal status/context.

**Bukan PRD-15:**

- Payment processing → PRD-07.
- Order → PRD-06.
- Shift/cash movement → PRD-08.
- External accounting integration → PRD-18.

---

# Out of Scope

- Order creation, cart, hold/resume, split bill, merge order.
  - **PRD-06 POS & Order Management.**

- Cash payment processing, QRIS processing, card processing, e-wallet payment processing.
  - **PRD-07 Payment Management.**

  PRD-07 memang menegaskan bahwa settlement reconciliation secara penuh dan accounting journal posting berada di PRD-15.

- Shift open, shift close, cash in, cash out, cash movement.
  - **PRD-08 Shift & Cash Management.**

- Stock movement, stock position, stock opname.
  - **PRD-09 Inventory Management.**

- Supplier, purchase order, receiving purchasing, supplier return.
  - **PRD-14 Purchasing & Supplier.**

- Dashboard UI, sales dashboard, HQ reporting presentation.
  - **PRD-10 Reporting & Dashboard.**

- Approval workflow, approval matrix engine, audit trail platform.
  - **PRD-16 Approval & Audit.**

- Integrasi langsung dengan software accounting, API vendor accounting.
  - **PRD-18 Integration Management.**

---

# Spesifikasi Field

## Finance Transaction Reference

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan |
| :---- | :---- | :---- | :---- | :---- |
| Finance Transaction ID | Identifier | Unik | Ya | Internal reference |
| Order ID | Reference | Harus mengacu order | Ya | PRD-06 |
| Payment ID | Reference | Harus mengacu payment | Ya | PRD-07 |
| Settlement ID | Reference | Jika tersedia | Kondisional | Settlement reference |
| Outlet | Reference | Outlet valid | Ya | PRD-02 |
| Business Date | Date | Mengikuti business date | Ya | PRD-08 |
| Finance Status | Enum | Lifecycle finance | Ya | Enum final TBD |
| Journal Status | Enum | Status accounting | Kondisional | Detail TBD |

## Settlement

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan |
| :---- | :---- | :---- | :---- | :---- |
| Settlement ID | Identifier | Unik | Ya | Settlement reference |
| Payment ID | Reference | Payment valid | Ya | PRD-07 |
| Provider | Reference | Provider valid | Kondisional | Payment digital |
| Settlement Amount | Numeric | Nilai settlement | Ya | Detail calculation TBD |
| Provider Fee | Numeric | Jika ada fee | Kondisional | BR-FIN-07 |
| Settlement Date | Date/Time | Timestamp | Ya | Traceability |
| Settlement Status | Enum | Lifecycle settlement | Ya | Enum final TBD |

## Reconciliation

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan |
| :---- | :---- | :---- | :---- | :---- |
| Reconciliation ID | Identifier | Unik | Ya | Internal reference |
| Source Type | Enum | Payment / Marketplace / Other | Ya | Detail TBD |
| Source Reference | Reference | Harus dapat ditelusuri | Ya | Traceability |
| Expected Amount | Numeric | Nilai yang diharapkan | Ya | Source dependent |
| Actual Amount | Numeric | Nilai aktual | Ya | Settlement dependent |
| Difference | Numeric | Hasil comparison | Ya | Formula TBD |
| Status | Enum | Match / Mismatch / etc. | Ya | Enum final TBD |
| Reconciled At | Date/Time | Timestamp | Kondisional | Saat proses |
| Reconciled By | Reference | Actor | Kondisional | Finance user |

## Reconciliation Exception

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan |
| :---- | :---- | :---- | :---- | :---- |
| Exception ID | Identifier | Unik | Ya | Exception reference |
| Reconciliation ID | Reference | Harus mengacu reconciliation | Ya | Traceability |
| Difference | Numeric | Selisih tercatat | Ya | Source comparison |
| Reason | Text | Alasan/penjelasan | Kondisional | Investigation |
| Status | Enum | Open / Investigating / Resolved | Ya | Enum final TBD |
| Assigned To | Reference | Finance user | Kondisional | Detail workflow TBD |
| Resolution | Text | Hasil penyelesaian | Kondisional | Saat resolved |
| Created At | Date/Time | Timestamp | Ya | Audit |
| Resolved At | Date/Time | Timestamp | Kondisional | Saat selesai |

## Journal Status

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan |
| :---- | :---- | :---- | :---- | :---- |
| Journal Reference | Identifier / Reference | Jika tersedia | Kondisional | Accounting reference |
| Journal Status | Enum | Lifecycle journal | Ya | Enum final TBD |
| Posted At | Date/Time | Saat posting | Kondisional | Traceability |
| Posted By | Reference | Actor | Kondisional | Finance |
| Posting Error | Text | Jika gagal | Kondisional | Error context |

### Catatan Field

BRD tidak menetapkan secara lengkap:

- Chart of Accounts.
- Account Code.
- Debit Account.
- Credit Account.
- Journal Entry Structure.
- Tax Account Mapping.
- Provider Fee Account Mapping.
- Settlement Import Schema.
- Marketplace Settlement Schema.

Karena itu detail tersebut jangan langsung dianggap requirement final.

Detailnya harus ditentukan bersama Head of Finance pada SRS/FRD dan accounting design.

---

# State Finance

## Settlement State

| State | Kondisi | Perilaku | Aksi |
| :---- | :---- | :---- | :---- |
| Not Settled | Payment belum masuk settlement | Menunggu settlement | Monitor |
| Settled | Settlement tersedia | Dapat direkonsiliasi | Reconcile |
| Fee Applied | Provider fee tersedia | Fee tercatat | Reconcile |
| Mismatch | Data berbeda | Membuat exception | Investigate |
| Resolved | Exception selesai | Ditutup | View |

State ini konsisten dengan boundary settlement yang sudah digunakan pada PRD-07.

## Reconciliation State

| State | Kondisi | Perilaku | Aksi |
| :---- | :---- | :---- | :---- |
| Pending | Belum direkonsiliasi | Menunggu proses | Reconcile |
| Matched | Nilai sesuai | Reconciliation berhasil | View |
| Mismatch | Terdapat selisih | Membuat exception | Investigate |
| Investigating | Selisih sedang diperiksa | Menunggu penyelesaian | Update |
| Resolved | Selisih sudah diselesaikan | Reconciliation ditutup | View |

## Exception State

| State | Kondisi | Perilaku | Aksi |
| :---- | :---- | :---- | :---- |
| Open | Exception baru dibuat | Menunggu investigasi | Investigate |
| Investigating | Sedang diperiksa | Menunggu hasil | Update |
| Resolved | Penyelesaian dicatat | Exception ditutup | View |
| Reopened | Masalah muncul kembali | Investigasi ulang | Investigate |

Reopened merupakan state turunan untuk kebutuhan operasional dan harus dikonfirmasi pada SRS/FRD.

## Journal State

| State | Kondisi | Perilaku | Aksi |
| :---- | :---- | :---- | :---- |
| Pending | Belum diposting | Menunggu posting | Post |
| Posted | Jurnal berhasil dicatat | Status final | View |
| Failed | Posting gagal | Perlu penanganan | Retry / Investigate |

State ini merupakan decomposition level PRD dan bukan enum eksplisit yang diberikan BRD.

---

# Forecasted Impact Metrics

## KPI-02 — Waktu Rekonsiliasi Harian

Target: **Maksimal 4 jam kerja setelah business day ditutup.**

Ini merupakan KPI yang secara eksplisit ditetapkan BRD.

## KPI-06 — Otomasi Pencatatan Keuangan

Target: **Minimal 95% transaksi standar diposting tanpa jurnal manual.**

## Finance Reconciliation

Sistem harus mampu menyediakan data sehingga:

- Payment dapat direkonsiliasi.
- Settlement dapat dibandingkan.
- Provider fee dapat diperhitungkan.
- Mismatch dapat menjadi exception.
- Exception memiliki status penyelesaian.

---

# User Flow

## Alur Finance Traceability

```text
Order
  ↓
Payment
  ↓
Settlement
  ↓
Finance Transaction
  ↓
Reconciliation
  ↓
Journal Status
```

**Referensi BRD: BR-FIN-13.**

---

## Alur Digital Payment Reconciliation

```text
Payment
   ↓
Provider
   ↓
Settlement
   ↓
Get Provider Fee
   ↓
Compare
   ↓
Match?
 ┌───────┴────────┐
 Yes              No
 ↓                 ↓
Reconciled       Exception
                   ↓
               Investigation
                   ↓
                Resolved
```

**Referensi BRD: BR-FIN-07.**

---

## Alur Marketplace Reconciliation

```text
Marketplace Transaction
          ↓
Marketplace Settlement
          ↓
Commission
          ↓
Other Deductions
          ↓
Expected Net Amount
          ↓
Compare Actual
          ↓
Match / Mismatch
```

Fitur marketplace reconciliation berstatus Should, berdasarkan **BR-FIN-08**.

---

## Alur Exception

```text
Reconciliation
      ↓
Mismatch
      ↓
Create Exception
      ↓
Investigation
      ↓
Input Resolution
      ↓
Resolved
```

**Referensi BRD: BR-FIN-09.**

---

## Alur Journal

```text
Finance Transaction
       ↓
Accounting Context
       ↓
Journal Preparation
       ↓
Posting
       ↓
Success / Failed
       ↓
Journal Status
```

Detail posting dan mapping akun belum ditentukan pada level BRD.

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

## Finance Dashboard

- Finance Summary.
- Settlement Summary.
- Reconciliation Summary.
- Exception Summary.
- Journal Status Summary.

## Settlement

- Settlement List.
- Settlement Detail.
- Settlement Status.
- Provider Fee.
- Settlement Reference.

## Reconciliation

- Reconciliation List.
- Reconciliation Detail.
- Match.
- Mismatch.
- Reconciliation History.

## Exception

- Exception List.
- Exception Detail.
- Investigation.
- Resolution.
- Exception Status.

## Finance Transaction

- Transaction Detail.
- Order Reference.
- Payment Reference.
- Settlement Reference.
- Inventory Reference.
- Journal Reference.

## Journal

- Journal Status.
- Journal Reference.
- Posting Status.
- Posting Error.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai Finance saya ingin menelusuri transaksi dari order hingga jurnal. | - Order dapat ditelusuri.<br>- Payment dapat ditelusuri.<br>- Settlement dapat ditelusuri.<br>- Journal status dapat ditelusuri. | TBD | High — BR-FIN-13 |
| Sebagai Finance saya ingin merekonsiliasi payment digital dengan settlement. | - Payment tersedia.<br>- Settlement tersedia.<br>- Provider fee tersedia jika ada.<br>- Hasil comparison dapat diketahui. | TBD | High — BR-FIN-07 |
| Sebagai Finance saya ingin mengetahui selisih rekonsiliasi. | - Expected amount tersedia.<br>- Actual amount tersedia.<br>- Difference dapat diketahui. | TBD | High — BR-FIN-09 |
| Sebagai Finance saya ingin mencatat exception. | - Mismatch menghasilkan exception.<br>- Exception memiliki status.<br>- Exception dapat diselesaikan. | TBD | High — BR-FIN-09 |
| Sebagai Finance saya ingin merekonsiliasi marketplace. | - Settlement marketplace tersedia.<br>- Commission dapat diperhitungkan.<br>- Deductions dapat ditelusuri. | TBD | Medium — BR-FIN-08 |
| Sebagai Finance saya ingin memiliki definisi metrik yang konsisten. | - Metrik memiliki definisi resmi.<br>- Definisi dapat digunakan lintas reporting. | TBD | High — BR-FIN-06 |
| Sebagai Finance saya ingin mengetahui status jurnal. | - Journal reference dapat ditelusuri.<br>- Status posting tersedia.<br>- Error posting dapat diketahui. | TBD | High — BR-FIN-13 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Reconciliation Success | "Rekonsiliasi berhasil." | Success |
| Settlement Matched | "Settlement sesuai dengan data pembayaran." | Success |
| Settlement Mismatch | "Terdapat selisih antara pembayaran dan settlement." | Exception |
| Exception Created | "Exception rekonsiliasi berhasil dibuat." | Toast |
| Exception Resolved | "Exception berhasil diselesaikan." | Success |
| Settlement Pending | "Settlement belum tersedia." | Info |
| Provider Fee | "Biaya provider tercatat." | Finance |
| Journal Posted | "Jurnal berhasil diposting." | Success |
| Journal Failed | "Jurnal gagal diposting." | Error |
| Journal Pending | "Jurnal menunggu proses posting." | Info |
| Empty Settlement | "Belum ada data settlement." | Empty |
| Empty Reconciliation | "Belum ada data rekonsiliasi." | Empty |
| Empty Exception | "Tidak ada exception rekonsiliasi." | Empty |
| Empty Journal | "Belum ada data jurnal." | Empty |
| Forbidden | "Anda tidak memiliki hak akses untuk mengakses data keuangan." | 403 |
| Invalid Reference | "Referensi transaksi tidak ditemukan." | Error |

---

# Dependency

## Dependency dari PRD-15

### PRD-01 Authentication & Access

- Authentication.
- Session.
- Access control.

Finance merupakan data sensitif sehingga akses harus mengikuti role.

### PRD-02 Organization & Outlet Management

- Organization.
- Brand.
- Region.
- Outlet.

PRD-15 membutuhkan struktur organisasi dan outlet sebagai konteks keuangan.

PRD-02 secara eksplisit menyebut PRD-15 membutuhkan struktur outlet dan organization untuk konteks keuangan.

### PRD-03 User, Role & Permission

Menentukan:

- Finance role.
- Finance permission.
- Organization scope.
- Outlet scope.

### PRD-06 POS & Order Management

Menyediakan:

- Order.
- Transaction.
- Business transaction context.

Finance menggunakan order sebagai source transaction.

### PRD-07 Payment Management

Menyediakan:

- Payment.
- Payment status.
- Provider reference.
- Provider fee.
- Settlement reference.

PRD-07 secara eksplisit menyatakan bahwa PRD-15 menggunakan payment, settlement, provider fee, dan reconciliation reference.

### PRD-08 Shift & Cash Management

Menyediakan:

- Cash movement.
- Business date.
- Shift context.

PRD-08 menyatakan PRD-15 menggunakan cash movement dan business date sebagai bagian dari rekonsiliasi.

### PRD-09 Inventory Management

Menyediakan inventory context yang dapat digunakan Finance untuk traceability.

### PRD-14 Purchasing & Supplier

Menyediakan:

- Purchase transaction context.
- Supplier.
- Purchase Order.
- Receiving.
- Supplier Return.

Finance dapat menggunakan data tersebut untuk costing/reconciliation sesuai business requirement.

### PRD-16 Approval & Audit

Menangani:

- Approval workflow.
- Audit trail.
- Sensitive activity.

PRD-15 tidak mengambil alih approval engine.

### PRD-18 Integration Management

Menangani:

- Payment provider integration.
- Marketplace integration.
- Accounting system integration.
- External settlement source.

PRD-15 menggunakan hasil data integration tersebut untuk finance/reconciliation.

---

# Modul yang Bergantung pada PRD-15

### PRD-10 Reporting & Dashboard

Menggunakan:

- Finance data.
- Settlement.
- Reconciliation.
- Exception.
- Journal status.

PRD-10 hanya menyajikan hasil finance sebagai reporting layer, bukan menjalankan reconciliation.

### PRD-16 Approval & Audit

Dapat menggunakan finance activity sebagai source untuk approval/audit sesuai policy.

---

# BRD Reference / Traceability

| BRD ID | Requirement | Prioritas | PRD Coverage |
| :---- | :---- | :---- | :---- |
| BR-FIN-01 | Dashboard penjualan diperbarui mendekati real-time | Must | Finance Reporting Dependency |
| BR-FIN-02 | Metrik order, average transaction value, refund, discount | Must | Finance Reporting Dependency |
| BR-FIN-03 | Ranking outlet dan tren penjualan antarperiode | Must | Finance Reporting Dependency |
| BR-FIN-04 | Perbandingan berdasarkan brand, region, outlet | Must | Finance Reporting Dependency |
| BR-FIN-05 | Perbandingan berdasarkan channel, product, staff, customer, period | Must | Finance Reporting Dependency |
| BR-FIN-06 | Definisi tunggal dan terdokumentasi untuk metrik | Must | Metric Definition |
| BR-FIN-07 | Rekonsiliasi digital payment terhadap settlement dan provider fee | Must | Digital Payment Reconciliation |
| BR-FIN-08 | Rekonsiliasi marketplace terhadap settlement, commission, deductions | Should | Marketplace Reconciliation |
| BR-FIN-09 | Selisih rekonsiliasi sebagai exception dengan status penyelesaian | Must | Reconciliation Exception |
| BR-FIN-10 | Komponen transaksi dipetakan ke akun pendapatan, diskon, pajak, dan service charge | Must | Account Mapping |
| BR-FIN-11 | Komponen transaksi dipetakan ke akun kas, clearing, biaya, persediaan, dan HPP | Must | Account Mapping |
| BR-FIN-12 | Posting jurnal periodik beserta penguncian periode akuntansi | Should | Journal Posting & Period Lock |
| BR-FIN-13 | Traceability order → payment → settlement → stock → journal | Must | Finance Traceability |
| BRU-15 | Pajak, pemetaan akun, penguncian periode, dan kebijakan posting harus disetujui Finance sebelum go-live | Business Rule | Accounting Governance |
| BRU-16 | Satu metrik hanya boleh memiliki satu definisi resmi untuk seluruh laporan dan dashboard | Business Rule | Metric Definition |

BR-FIN-01 sampai BR-FIN-06 sebenarnya lebih banyak menjadi source/consumer relationship dengan **PRD-10 Reporting & Dashboard**, bukan berarti seluruh dashboard harus dibuat ulang di PRD-15. BRD memang menempatkan kebutuhan tersebut dalam domain Pelaporan, Keuangan, dan Akuntansi. BR-FIN-10, BR-FIN-11, dan BR-FIN-12 ditetapkan BRD sebagai kebutuhan pemetaan akun dan posting jurnal; detail chart of accounts, struktur jurnal debit/kredit, dan formula posting tetap dikunci pada SRS/FRD sesuai aturan akuntansi Finance.

---

# Boundary Antar Modul

| Modul | Tanggung Jawab |
| :---- | :---- |
| PRD-06 | Order & Transaction |
| PRD-07 | Payment |
| PRD-08 | Shift & Cash |
| PRD-09 | Inventory |
| PRD-14 | Purchasing & Supplier |
| PRD-15 | Finance, Settlement, Reconciliation & Accounting |
| PRD-16 | Approval & Audit |
| PRD-18 | External Integration |
| PRD-10 | Reporting & Dashboard |

## Contoh Boundary yang Harus Dijaga

### Payment

```text
PRD-07
Payment
   ↓
Settlement Reference
   ↓
PRD-15
Reconciliation
```

PRD-07 tidak melakukan full reconciliation.

### Cash

```text
PRD-08
Cash Movement
   ↓
Business Date
   ↓
PRD-15
Finance Reconciliation
```

PRD-08 tetap bertanggung jawab atas lifecycle shift dan cash movement.

### Marketplace

```text
PRD-18
Marketplace Integration
        ↓
Settlement Data
        ↓
PRD-15
Reconciliation
        ↓
Exception
```

### Reporting

```text
PRD-15
Finance Source Data
       ↓
PRD-10
Dashboard / Reporting
```

PRD-10 tidak boleh membuat ulang logic reconciliation sendiri.

---

# Prioritas Requirement

| Requirement | Prioritas BRD | Prioritas PRD |
| :---- | :---- | :---- |
| Finance Transaction Traceability | Must | P0 |
| Digital Payment Reconciliation | Must | P0 |
| Reconciliation Exception | Must | P0 |
| Financial Metric Definition | Must | P0 |
| Account Mapping (Pendapatan / Diskon / Pajak / Service Charge) | Must — BR-FIN-10 | P0 |
| Account Mapping (Kas / Clearing / Biaya / Persediaan / HPP) | Must — BR-FIN-11 | P0 |
| Journal Posting & Period Lock | Should — BR-FIN-12 | P1 |
| Marketplace Reconciliation | Should | P1 |
| Advanced Finance Analytics | Tidak dirinci BRD | TBD |
| Automated External Accounting Integration | Tidak dirinci sebagai detail teknis | PRD-18 |

---

# Catatan Penting untuk Implementasi

PRD-15 tidak boleh langsung mengarang accounting system hanya berdasarkan asumsi umum.

BRD belum menetapkan secara detail:

- Chart of Accounts.
- Account mapping.
- Journal debit/credit.
- Tax journal mapping.
- COGS journal mapping.
- Settlement journal mapping.
- Marketplace commission journal mapping.
- Period closing workflow.
- Adjustment journal workflow.
- Accounting approval threshold.

Maka hal tersebut harus dikunci pada SRS/FRD + Finance Accounting Rules.

Yang sudah jelas dari BRD adalah:

- **BR-FIN-10** dan **BR-FIN-11** mewajibkan komponen transaksi dapat dipetakan ke akun (pendapatan, diskon, pajak, service charge, kas, clearing, biaya, persediaan, dan HPP).
- **BR-FIN-12** mewajibkan posting jurnal periodik dan penguncian periode akuntansi.
- **BRU-15** mensyaratkan pajak, pemetaan akun, penguncian periode, dan kebijakan posting disetujui Finance sebelum go-live.

Detail Chart of Accounts, struktur jurnal debit/kredit, dan formula posting tetap dikunci pada SRS/FRD + Finance Accounting Rules.

```text
Finance harus bisa:
    ↓
Trace transaction
    ↓
Reconcile payment
    ↓
Compare settlement
    ↓
Record exception
    ↓
Track resolution
    ↓
Map to accounting account
    ↓
Track journal status
```

---

# Catatan Penutup

PRD-015 merupakan turunan dari domain **9.7 Pelaporan, Keuangan, dan Akuntansi** pada BRD.

Requirement utama yang menjadi dasar:

- **BR-FIN-01 — Must**
- **BR-FIN-02 — Must**
- **BR-FIN-03 — Must**
- **BR-FIN-04 — Must**
- **BR-FIN-05 — Must**
- **BR-FIN-06 — Must**
- **BR-FIN-07 — Must**
- **BR-FIN-08 — Should**
- **BR-FIN-09 — Must**
- **BR-FIN-10 — Must:** pemetaan komponen transaksi ke akun pendapatan, diskon, pajak, dan service charge.
- **BR-FIN-11 — Must:** pemetaan komponen transaksi ke akun kas, clearing, biaya, persediaan, dan HPP.
- **BR-FIN-12 — Should:** posting jurnal periodik dan penguncian periode akuntansi.
- **BR-FIN-13 — Must**
- **BRU-15 — Business Rule:** pajak, pemetaan akun, penguncian periode, dan kebijakan posting disetujui Finance sebelum go-live.
- **BRU-16 — Business Rule:** satu metrik hanya memiliki satu definisi resmi.

BRD mendefinisikan BR-FIN-01 sampai BR-FIN-07 secara eksplisit pada domain keuangan, termasuk dashboard, metrik, definisi tunggal, dan rekonsiliasi payment digital.

Untuk BR-FIN-09, BRD menetapkan bahwa selisih rekonsiliasi harus dicatat sebagai exception dengan status penyelesaian.

Dan BR-FIN-13 menjadi requirement penting untuk traceability Finance dari order sampai payment, settlement, stok, dan jurnal.

Jadi secara sederhana:

```text
                    PRD-15
                      │
        ┌─────────────┼─────────────┐
        ↓             ↓             ↓
   Settlement   Reconciliation   Accounting
        │             │             │
        └─────────────┼─────────────┘
                      ↓
              Finance Traceability
                      ↓
                PRD-10 Reporting
```

Inti PRD-15: memastikan uang yang diterima bisnis bisa ditelusuri, dicocokkan, selisihnya tercatat, penyelesaiannya diketahui, dan status accounting-nya dapat dipantau, tanpa mengambil alih fungsi Payment, POS, Shift/Cash, Inventory, atau Integration.