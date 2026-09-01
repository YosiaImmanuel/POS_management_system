# PRD - Unified Multibranch POS Platform - Modul Payment Management

# [PRD-007] - Payment Management

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Payment Management | Cashier, Outlet Manager, Head of Finance, Finance User | Web / POS | P0 / Must Have | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner |
| Approver | Head of Finance / Project Manager |
| Contributor | Business Analyst, UI/UX Designer, Frontend Developer, Backend Developer, QA Engineer |
| Informed | Head of Operations, Internal Audit, Stakeholder |

---

# Background Context

Payment Management merupakan modul yang menangani penerimaan pembayaran dari transaksi POS, status pembayaran, perhitungan kembalian untuk tunai, serta keterhubungan pembayaran dengan settlement dan proses rekonsiliasi keuangan.

BRD memasukkan pembayaran dan keuangan sebagai domain yang mencakup tunai, QRIS, kartu/debit, e-wallet, settlement, cash management, rekonsiliasi, dan integrasi akuntansi.

**Referensi BRD: 6.1 — Pembayaran dan Keuangan.**

BRD menetapkan bahwa sistem harus mendukung pembayaran tunai beserta perhitungan kembalian, QRIS, serta kartu kredit/debit melalui terminal yang disetujui.

**Referensi BRD: BR-POS-16, BR-POS-17, BR-POS-18.**

E-wallet dan transfer bank serta voucher/gift card ditetapkan sebagai **Should**.

**Referensi BRD: BR-POS-19, BR-POS-20.**

Untuk pembayaran digital, penerimaan harus dapat direkonsiliasi terhadap settlement dan biaya provider.

**Referensi BRD: BR-FIN-07.**

BRD juga menetapkan bahwa setiap transaksi harus dapat ditelusuri dari sumber pesanan hingga pembayaran, settlement, pencatatan keuangan, dan pelaporan.

**Referensi BRD: 8.1 Alur Bisnis Target.**

Dokumen ini menjadi acuan pengembangan modul Payment Management dan memisahkan detail payment dari lifecycle order pada **PRD-06 POS & Order Management**.

---

# Problem Definition

## Apa problem / job yang dituju?

Bisnis membutuhkan mekanisme pembayaran yang konsisten dan dapat ditelusuri untuk berbagai metode pembayaran, sekaligus menyediakan data yang dapat digunakan untuk settlement dan rekonsiliasi.

BRD menyebutkan bahwa transaksi, settlement, fee, dan jurnal sebelumnya membutuhkan pekerjaan manual, sehingga sistem target harus menghubungkan transaksi dengan pembayaran dan proses keuangan.

**Referensi BRD: PB-04, PB-06.**

## Siapa yang menghadapi problem ini & seberapa penting?

- Cashier.
- Outlet Manager.
- Head of Finance.
- Finance User.
- Internal Audit.

Modul ini merupakan **P0 / Must Have** untuk payment tunai, QRIS, dan kartu/debit karena BR-POS-16, BR-POS-17, dan BR-POS-18 berstatus **Must**.

BR-FIN-07 juga berstatus **Must** untuk rekonsiliasi pembayaran digital terhadap settlement dan biaya provider.

## Bagaimana mereka menyelesaikannya hari ini?

BRD menyatakan bahwa rekonsiliasi Payment, marketplace, dan jurnal sebelumnya dilakukan secara manual.

**Referensi BRD: PB-04.**

Target sistem adalah membuat transaksi, payment, settlement, fee, dan jurnal dapat ditelusuri dalam satu referensi.

---

# Jobs To Be Done

- Sebagai Cashier, saya ingin menerima pembayaran tunai dan menghitung kembalian agar transaksi dapat diselesaikan.
  - **Referensi BRD: BR-POS-16.**

- Sebagai Cashier, saya ingin menerima pembayaran QRIS agar transaksi digital dapat diproses.
  - **Referensi BRD: BR-POS-17.**

- Sebagai Cashier, saya ingin menerima pembayaran kartu kredit/debit melalui terminal yang disetujui.
  - **Referensi BRD: BR-POS-18.**

- Sebagai bisnis, saya ingin mendukung e-wallet dan transfer bank sebagai metode pembayaran tambahan.
  - **Referensi BRD: BR-POS-19.**

- Sebagai bisnis, saya ingin mendukung voucher dan gift card sebagai metode pembayaran tambahan.
  - **Referensi BRD: BR-POS-20.**

- Sebagai Finance, saya ingin penerimaan pembayaran digital dapat direkonsiliasi dengan settlement dan biaya provider.
  - **Referensi BRD: BR-FIN-07.**

- Sebagai Finance, saya ingin dapat menelusuri transaksi dari order hingga payment, settlement, dan status jurnal.
  - **Referensi BRD: BR-FIN-13.**

- Sebagai bisnis, saya ingin payment memiliki status yang jelas agar transaksi dapat dibedakan antara berhasil, tertunda, gagal, atau perlu ditangani.
  - Diturunkan dari kebutuhan traceability pada alur transaksi dan settlement BRD.

---

# Scope of Work

## 1. Payment Creation

Payment dibuat berdasarkan bill / transaksi yang berasal dari **PRD-06 POS & Order Management**.

Sistem harus menyimpan hubungan antara:

```text
Order / Bill
     ↓
Payment
     ↓
Settlement
     ↓
Finance / Reconciliation
```

Payment tidak boleh menjadi transaksi yang berdiri sendiri tanpa referensi transaksi asal.

**Referensi BRD: BRU-01, BR-FIN-13.**

---

## 2. Cash Payment

Sistem harus mendukung:

- Input nominal uang yang diterima.
- Perhitungan total yang harus dibayar.
- Perhitungan kembalian.
- Penyelesaian payment setelah nominal mencukupi.

**Referensi BRD: BR-POS-16.**

### Contoh Flow

```text
Bill Total
   ↓
Cash Received
   ↓
Validate Amount
   ↓
Calculate Change
   ↓
Payment Success
```

---

## 3. QRIS Payment

Sistem harus mendukung pembayaran QRIS.

QRIS dan pembayaran digital hanya boleh diproses melalui penyelenggara berizin.

Ketentuan tarif dan settlement mengikuti aturan yang berlaku.

**Referensi BRD: BR-POS-17, BR-FIN-07, REG terkait sistem pembayaran.**

PRD ini tidak menetapkan provider QRIS tertentu karena BRD tidak menentukan vendor/provider spesifik.

---

## 4. Credit / Debit Card Payment

Sistem harus mendukung pembayaran kartu kredit/debit melalui terminal yang disetujui.

Sistem **tidak menyimpan data kartu mentah**.

Pemrosesan kartu dialihkan ke terminal atau penyelenggara tersertifikasi untuk membatasi cakupan kepatuhan.

**Referensi BRD: BR-POS-18, NBR-06.**

---

## 5. E-wallet & Bank Transfer

Sistem mendukung:

- E-wallet.
- Transfer bank.

Keduanya berstatus **Should** pada BRD.

**Referensi BRD: BR-POS-19.**

---

## 6. Voucher & Gift Card

Sistem mendukung:

- Voucher.
- Gift card.

Keduanya berstatus **Should** pada BRD.

**Referensi BRD: BR-POS-20.**

Detail rule voucher/promo berada pada **PRD-11 Promotion & Discount** bila voucher tersebut merupakan bagian dari promotion engine.

---

## 7. Split Payment

Satu bill dapat dibayar menggunakan lebih dari satu metode pembayaran.

Split payment berasal dari requirement POS dan detail pemrosesan payment berada di modul ini.

**Referensi BRD: BR-POS-11.**

Contoh:

```text
Bill Rp100.000
      ↓
Cash Rp40.000
      ↓
QRIS Rp60.000
      ↓
Remaining = Rp0
      ↓
Payment Complete
```

Sistem tidak boleh memfinalisasi payment split apabila jumlah payment belum memenuhi total bill.

---

## 8. Payment Status

Payment harus memiliki status yang dapat membedakan kondisi proses pembayaran.

State minimum yang diperlukan:

- Pending.
- Processing.
- Paid / Success.
- Failed.
- Cancelled.
- Refunded.
- Partially Refunded.

Catatan:

BRD tidak memberikan daftar enum status teknis secara eksplisit. Daftar di atas merupakan turunan kebutuhan lifecycle payment dan harus divalidasi pada SRS/FRD sebelum implementasi final.

---

## 9. Refund Payment

Payment Management harus dapat menyimpan payment reference untuk refund.

Refund:

- Harus merujuk transaksi asal.
- Dapat full atau partial.
- Harus dapat dibedakan dari void.
- Harus dapat ditelusuri untuk kebutuhan audit dan finance.

**Referensi BRD: BR-POS-14, BRU-03, BRU-04.**

Detail approval refund berada pada **PRD-16 Approval & Audit**.

---

## 10. Payment Receipt Reference

Payment harus dapat dihubungkan dengan receipt/transaksi asal agar payment dapat ditelusuri.

**Referensi BRD: BR-POS-22, BR-POS-24, BRU-01.**

Receipt presentation tetap berada pada **PRD-06 POS & Order Management**.

---

## 11. Digital Payment Settlement

Payment digital harus menyediakan data yang dibutuhkan untuk mencocokkan:

- Transaksi.
- Payment.
- Settlement.
- Provider.
- Fee provider.

**Referensi BRD: BR-FIN-07.**

BRD tidak menentukan struktur teknis settlement file/API provider, sehingga detail tersebut ditentukan pada FRD dan **PRD-18 Integration Management / PRD-15 Finance & Reconciliation** sesuai boundary implementasi.

---

## 12. Payment Reconciliation Reference

Sistem harus menyediakan hubungan data agar Finance dapat menelusuri:

```text
Order
 ↓
Payment
 ↓
Provider / Channel
 ↓
Settlement
 ↓
Fee
 ↓
Finance / Journal Status
```

**Referensi BRD: BR-FIN-07, BR-FIN-13.**

Reconciliation dan accounting posting penuh dibahas pada **PRD-15 Finance & Reconciliation**.

---

## 13. Payment Security & Compliance

- Data payment harus dilindungi saat disimpan dan dikirim.
- Akses mengikuti prinsip least privilege.
- Data kartu mentah tidak boleh disimpan.
- Pemrosesan kartu menggunakan terminal atau penyelenggara tersertifikasi.
- QRIS/payment digital diproses melalui penyelenggara berizin.

**Referensi BRD: NBR-06, BR-POS-18, REG terkait sistem pembayaran.**

---

# Out of Scope

- Order creation, cart, hold/resume, split bill, merge order secara penuh.
  - **PRD-06 POS & Order Management.**

- Product dan pricing master.
  - **PRD-04 Product & Catalog Management.**

- Customer profile.
  - **PRD-05 Customer Management.**

- Promotion / discount rule engine.
  - **PRD-11 Promotion & Discount.**

- Loyalty points.
  - **PRD-12 Loyalty Management.**

- Shift open/close dan cash movement.
  - **PRD-08 Shift & Cash Management.**

- Inventory movement.
  - **PRD-09 Inventory Management.**

- Settlement reconciliation secara penuh.
  - **PRD-15 Finance & Reconciliation.**

- Accounting journal posting.
  - **PRD-15 Finance & Reconciliation.**

- External payment provider integration implementation.
  - **PRD-18 Integration Management.**

- Device / payment terminal management.
  - **PRD-19 Device Management.**

- Approval workflow dan audit trail platform.
  - **PRD-16 Approval & Audit.**

- Offline payment synchronization.
  - **PRD-17 Offline & Synchronization.**

---

# Spesifikasi Field

## Payment Header

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Payment ID | Identifier | Unik | Ya | Identitas payment | BRU-01 |
| Transaction / Bill | Reference | Harus mengacu transaksi asal | Ya | Tidak boleh orphan payment | BRU-01, BR-FIN-13 |
| Payment Method | Enum | Cash / QRIS / Card / E-wallet / Bank Transfer / Voucher / Gift Card | Ya | Sebagian method Should | BR-POS-16 s.d. BR-POS-20 |
| Amount | Numeric | Nilai payment tidak boleh melebihi aturan transaksi | Ya | Detail overpayment TBD | BR-POS-16 |
| Currency | Reference / Enum | Mengikuti konfigurasi bisnis | Ya | BRD tidak menentukan multi-currency | TBD |
| Status | Enum | Lifecycle payment | Ya | Enum final TBD | BRU-01 |
| Paid At | DateTime | Waktu payment | Ya | Untuk traceability | BRU-01 |
| Cash Received | Numeric | Hanya untuk cash | Kondisional | Nominal uang diterima | BR-POS-16 |
| Change | Numeric | Hanya untuk cash | Kondisional | Hasil perhitungan kembalian | BR-POS-16 |
| Provider Reference | String | Untuk payment digital bila tersedia | Kondisional | Reference dari provider | BR-FIN-07 |
| Provider Fee | Numeric | Untuk settlement/payment digital bila tersedia | Kondisional | Digunakan untuk reconciliation | BR-FIN-07 |
| Settlement Reference | String | Untuk payment yang sudah settlement | Kondisional | Referensi settlement | BR-FIN-07 |
| Original Payment | Reference | Wajib untuk refund | Kondisional | Mengacu payment asal | BRU-03 |

---

# Payment Method State

| Payment Method | Prioritas BRD | Kondisi / Perilaku | Catatan |
| :---- | :---- | :---- | :---- |
| Cash | Must | Terima nominal dan hitung kembalian | BR-POS-16 |
| QRIS | Must | Proses melalui penyelenggara yang sesuai | BR-POS-17 |
| Credit / Debit Card | Must | Melalui terminal yang disetujui | BR-POS-18 |
| E-wallet | Should | Payment digital | BR-POS-19 |
| Bank Transfer | Should | Payment digital | BR-POS-19 |
| Voucher | Should | Payment menggunakan voucher | BR-POS-20 |
| Gift Card | Should | Payment menggunakan gift card | BR-POS-20 |

---

# State Payment

| Komponen / State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Pending | Payment belum dimulai / menunggu proses | Menunggu payment | Process / Cancel | Derived |
| Processing | Payment sedang diproses | Menunggu hasil provider/terminal | Wait / Retry | BR-POS-17, BR-POS-18 |
| Success | Payment berhasil | Amount dicatat sebagai paid | Finalize | BRU-01 |
| Failed | Payment gagal | Tidak boleh dianggap paid | Retry / Change Method | Derived |
| Cancelled | Payment dibatalkan | Tidak dianggap paid | New Payment | Derived |
| Refunded | Payment sudah dikembalikan | Mengurangi nilai paid sesuai refund | View / Audit | BR-POS-14, BRU-03 |
| Partially Refunded | Sebagian payment dikembalikan | Remaining amount tetap tercatat | Refund / View | BR-POS-14 |

---

# Settlement State

| Komponen / State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Not Settled | Payment belum masuk settlement | Menunggu settlement | Monitor | BR-FIN-07 |
| Settled | Settlement cocok | Payment dapat ditandai settled | View | BR-FIN-07 |
| Fee Applied | Provider fee tersedia | Fee dicatat | Reconcile | BR-FIN-07 |
| Mismatch | Data payment dan settlement berbeda | Masuk exception | Investigate | BR-FIN-09 |
| Resolved | Exception sudah diselesaikan | Status mismatch ditutup | Close | BR-FIN-09 |

Catatan: Detail settlement lifecycle akan ditetapkan lebih lanjut pada PRD-15 Finance & Reconciliation dan integrasi provider pada PRD-18.

---

# Forecasted Impact Metrics

BRD menetapkan KPI pada level bisnis yang relevan dengan payment dan finance.

## KPI-02 — Waktu Rekonsiliasi Harian

Target:

- Maksimal **4 jam kerja** setelah business day ditutup.

**Referensi BRD: KPI-02.**

## KPI-06 — Otomasi Pencatatan Keuangan

Target:

- Minimal **95% transaksi standar diposting tanpa jurnal manual**.

**Referensi BRD: KPI-06.**

## Payment Digital Reconciliation

- Penerimaan pembayaran digital dapat direkonsiliasi terhadap settlement dan biaya provider.

**Referensi BRD: BR-FIN-07.**

PRD-07 tidak membuat KPI baru di luar BRD.

---

# User Flow

## Alur Cash Payment

1. Cashier memilih metode Cash.
2. Sistem menampilkan total bill.
3. Cashier memasukkan nominal uang diterima.
4. Sistem memvalidasi nominal.
5. Sistem menghitung kembalian.
6. Sistem menyimpan payment.
7. Payment menjadi Success.
8. Order dapat difinalisasi.

Flow:

```text
Bill
 ↓
Select Cash
 ↓
Input Cash Received
 ↓
Validate
 ↓
Calculate Change
 ↓
Save Payment
 ↓
Payment Success
 ↓
Finalize Transaction
```

**Referensi BRD: BR-POS-16.**

---

## Alur QRIS Payment

```text
Bill
 ↓
Select QRIS
 ↓
Create Payment Request
 ↓
QRIS Provider / Approved Channel
 ↓
Payment Processing
 ↓
Payment Result
 ↓
Success / Failed
 ↓
Settlement Reference
```

**Referensi BRD: BR-POS-17, BR-FIN-07.**

Detail integrasi provider berada pada PRD-18.

---

## Alur Card Payment

```text
Bill
 ↓
Select Card
 ↓
Approved Terminal
 ↓
Card Processing
 ↓
Payment Result
 ↓
Success / Failed
 ↓
Payment Reference
```

Data kartu mentah tidak disimpan oleh sistem.

**Referensi BRD: BR-POS-18, NBR-06.**

---

## Alur Split Payment

```text
Bill
 ↓
Select Split Payment
 ↓
Payment Method #1
 ↓
Partial Amount
 ↓
Payment Method #2
 ↓
Remaining Amount
 ↓
Remaining = 0
 ↓
Payment Complete
```

**Referensi BRD: BR-POS-11.**

---

## Alur Digital Payment Reconciliation

```text
Transaction
     ↓
Payment
     ↓
Provider
     ↓
Settlement
     ↓
Compare Amount / Fee
     ↓
Matched?
  ↙       ↘
Yes       No
 ↓         ↓
Settled   Exception
           ↓
       Investigation
```

**Referensi BRD: BR-FIN-07, BR-FIN-09.**

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

- Payment Method Selection.
- Cash Payment.
- Cash Received.
- Change Calculation.
- QRIS Payment.
- QRIS Processing.
- Card Payment.
- Card Processing.
- E-wallet Payment.
- Bank Transfer.
- Voucher.
- Gift Card.
- Split Payment.
- Payment Pending.
- Payment Processing.
- Payment Success.
- Payment Failed.
- Payment Cancelled.
- Refund Payment.
- Partial Refund.
- Payment Detail.
- Settlement Status.
- Reconciliation Status.
- Payment Exception.
- Loading State.
- Error State.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai Cashier saya ingin menerima pembayaran tunai. | - Cash payment dapat dipilih.<br>- Nominal uang dapat dimasukkan.<br>- Kembalian dihitung dengan benar.<br>- Payment hanya success jika nominal memenuhi aturan. | TBD | High — BR-POS-16 |
| Sebagai Cashier saya ingin menerima QRIS. | - QRIS dapat dipilih.<br>- Payment diproses melalui channel yang sesuai.<br>- Status payment dapat diketahui. | TBD | High — BR-POS-17 |
| Sebagai Cashier saya ingin menerima kartu kredit/debit. | - Card payment menggunakan terminal yang disetujui.<br>- Data kartu mentah tidak disimpan. | TBD | High — BR-POS-18, NBR-06 |
| Sebagai bisnis saya ingin menerima e-wallet dan transfer bank. | - Metode tersedia sesuai konfigurasi.<br>- Status payment dapat ditelusuri. | TBD | Medium — BR-POS-19 |
| Sebagai bisnis saya ingin menerima voucher/gift card. | - Metode dapat digunakan sesuai rule yang berlaku.<br>- Payment tercatat sebagai bagian transaksi. | TBD | Medium — BR-POS-20 |
| Sebagai Cashier saya ingin split payment. | - Satu bill dapat memiliki beberapa payment.<br>- Total payment harus memenuhi bill sebelum finalisasi. | TBD | High — BR-POS-11 |
| Sebagai bisnis saya ingin payment dapat direfund. | - Refund merujuk payment/transaksi asal.<br>- Full/partial refund dapat dibedakan.<br>- Refund dapat ditelusuri. | TBD | High — BR-POS-14, BRU-03 |
| Sebagai Finance saya ingin payment digital dapat direkonsiliasi. | - Payment dapat dicocokkan dengan settlement.<br>- Provider fee dapat dibandingkan.<br>- Mismatch menjadi exception. | TBD | High — BR-FIN-07, BR-FIN-09 |
| Sebagai Finance saya ingin menelusuri transaksi sampai status jurnal. | - Transaction → Payment → Settlement → Journal dapat ditelusuri. | TBD | High — BR-FIN-13 |
| Sebagai bisnis saya ingin payment aman. | - Data payment dilindungi.<br>- Data kartu mentah tidak disimpan.<br>- Akses mengikuti least privilege. | TBD | High — NBR-06 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Select Payment | "Pilih metode pembayaran." | Instruction |
| Cash Received | "Masukkan uang yang diterima." | Input |
| Change | "Kembalian: Rp..." | Calculation |
| Cash Success | "Pembayaran tunai berhasil." | Success |
| QRIS Processing | "Menunggu konfirmasi pembayaran QRIS." | Processing |
| QRIS Success | "Pembayaran QRIS berhasil." | Success |
| Card Processing | "Memproses pembayaran melalui terminal." | Processing |
| Payment Success | "Pembayaran berhasil." | Success |
| Payment Failed | "Pembayaran gagal. Silakan coba lagi atau pilih metode pembayaran lain." | Error |
| Payment Cancelled | "Pembayaran dibatalkan." | Warning |
| Insufficient Cash | "Nominal pembayaran belum mencukupi." | Validation |
| Split Payment Incomplete | "Pembayaran belum memenuhi total tagihan." | Validation |
| Refund Success | "Refund berhasil diproses." | Success |
| Settlement Matched | "Settlement sesuai dengan data pembayaran." | Finance |
| Settlement Mismatch | "Terdapat selisih antara pembayaran dan settlement." | Exception |
| Provider Fee | "Biaya provider tercatat." | Finance |
| Card Data Restricted | "Data kartu tidak disimpan oleh sistem." | Security |

---

# Dependency

## Dependency dari PRD-07

### PRD-01 Authentication & Access

- Authentication.
- Session.
- Access control.

**Referensi BRD: NBR-06, BRU-12.**

### PRD-02 Organization & Outlet Management

- Organization.
- Outlet.
- Register context.

Payment harus memiliki konteks outlet/register transaksi.

**Referensi BRD: BRU-01.**

### PRD-03 User, Role & Permission

- Cashier permission.
- Finance access.
- Sensitive action access.

**Referensi BRD: NBR-06, BRU-08, BRU-12.**

### PRD-06 POS & Order Management

- Order.
- Bill.
- Transaction.
- Split payment context.
- Refund context.

**Referensi BRD: BR-POS-11, BR-POS-14, BR-POS-16 s.d. BR-POS-24.**

---

## Modul yang bergantung pada PRD-07

- **PRD-08 Shift & Cash Management**
  - Menggunakan cash payment dan cash transaction untuk cash management.

- **PRD-10 Reporting & Dashboard**
  - Menggunakan payment status dan payment method untuk reporting.

- **PRD-15 Finance & Reconciliation**
  - Menggunakan payment, settlement, provider fee, dan reconciliation reference.
  - BR-FIN-07, BR-FIN-09, BR-FIN-13.

- **PRD-16 Approval & Audit**
  - Menangani approval/audit untuk refund dan aktivitas sensitif.

- **PRD-17 Offline & Synchronization**
  - Menangani payment-related synchronization sesuai aturan offline.

- **PRD-18 Integration Management**
  - Menangani integrasi QRIS, payment provider, bank, e-wallet, dan channel eksternal.

- **PRD-19 Device Management**
  - Menangani device/terminal context yang digunakan untuk payment.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-POS-11 | Sistem mendukung split payment | Scope, Flow, Acceptance Criteria |
| BR-POS-14 | Sistem mendukung refund penuh/parsial | Refund, State, Acceptance Criteria |
| BR-POS-16 | Pembayaran tunai dan perhitungan kembalian | Cash Payment, Flow, Fields, Acceptance Criteria |
| BR-POS-17 | Pembayaran QRIS | QRIS Payment, Flow, Security |
| BR-POS-18 | Kartu kredit/debit melalui terminal disetujui | Card Payment, Security |
| BR-POS-19 | E-wallet dan transfer bank | Scope, Payment Method |
| BR-POS-20 | Voucher dan gift card | Scope, Payment Method |
| BR-POS-21 | Konsistensi nilai transaksi | Dependency terhadap calculation dari PRD-06 |
| BR-POS-22 | Cetak struk | Payment Receipt Reference |
| BR-POS-24 | Receipt dapat ditelusuri ke transaksi asal | Payment Traceability |
| BRU-01 | Transaksi final memiliki identitas dan konteks lengkap | Payment Header, Traceability |
| BRU-03 | Refund merujuk transaksi asal | Refund |
| BRU-04 | Refund dan void merupakan proses berbeda | Refund |
| BRU-08 | Aktivitas sensitif mencatat pelaku, alasan, waktu, nilai, approval | Dependency PRD-16 |
| BRU-12 | Akses data mengikuti role dan organization scope | Access / Security |
| BR-FIN-05 | Reporting dapat dibandingkan berdasarkan payment | Dependency PRD-10 |
| BR-FIN-06 | Definisi tunggal metrik penjualan/keuangan | Reporting / Finance Dependency |
| BR-FIN-07 | Digital payment direkonsiliasi dengan settlement dan provider fee | Settlement / Reconciliation |
| BR-FIN-09 | Selisih rekonsiliasi dicatat sebagai exception | Settlement State |
| BR-FIN-13 | Finance dapat menelusuri transaksi dari order hingga payment, settlement, stok, dan jurnal | Payment Traceability |
| NBR-06 | Security payment dan data kartu | Card Payment Security |
| PB-04 | Rekonsiliasi payment/marketplace/jurnal sebelumnya manual | Problem Definition |
| PB-06 | POS dan accounting terpisah | Problem Definition |
| KPI-02 | Waktu rekonsiliasi harian maksimal 4 jam kerja setelah business day ditutup | Impact Metrics |
| KPI-06 | Minimal 95% transaksi standar diposting tanpa jurnal manual | Impact Metrics |

---

# Catatan Penutup

PRD-007 merupakan turunan dari **BRD Sistem POS Multicabang Terpadu**, khususnya domain **Pembayaran dan Keuangan** serta requirement POS terkait payment.

Requirement utama yang menjadi dasar modul ini:

- **BR-POS-16 — Must**
- **BR-POS-17 — Must**
- **BR-POS-18 — Must**
- **BR-POS-19 — Should**
- **BR-POS-20 — Should**
- **BR-POS-11 — Split Payment**
- **BR-POS-14 — Refund**
- **BR-FIN-07 — Must**
- **BR-FIN-09 — Must**
- **BR-FIN-13 — Must**
- **BRU-01**
- **BRU-03**
- **BRU-04**
- **BRU-08**
- **BRU-12**
- **NBR-06**
- **PB-04**
- **PB-06**

BRD secara eksplisit menyatakan bahwa payment acquiring, core banking, dan penyimpanan data kartu mentah berada di luar scope sistem. Karena itu PRD ini tidak mendefinisikan sistem sebagai payment processor/acquirer.

**Referensi BRD:** BRD Sistem POS Multicabang Terpadu v3.0 Corporate, terutama bagian 6.1, 8.1, BR-POS-11, BR-POS-14, BR-POS-16 s.d. BR-POS-20, BR-FIN-07, BR-FIN-09, BR-FIN-13, NBR-06, dan PB-04/PB-06.

PRD ini juga tidak menetapkan provider payment tertentu, format settlement provider tertentu, maupun struktur database final karena hal tersebut tidak ditentukan secara eksplisit oleh BRD dan perlu ditetapkan pada SRS/FRD, API contract, serta technical design.

