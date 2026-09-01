# PRD - Unified Multibranch POS Platform - Modul Loyalty Management

# [PRD-012] - Loyalty Management

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Loyalty Management | HQ / Management, Marketing / CRM, Outlet Manager, Customer | Web / POS | P1 / Should Have | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner / Business Owner |
| Approver | Project Manager / Business Owner |
| Contributor | Business Analyst, UI/UX Designer, Frontend Developer, Backend Developer, QA Engineer, Marketing / CRM |
| Informed | HQ, Outlet Manager, Cashier, Finance, Reporting, Stakeholder |

---

# Background Context

Loyalty Management merupakan modul untuk mengelola keanggotaan, tingkatan pelanggan, serta program loyalitas berbasis poin.

BRD menempatkan loyalty bersama domain **Pelanggan, Promosi, dan Loyalitas**. Domain tersebut memiliki nilai bisnis berupa pengelolaan pelanggan dan promosi secara terpusat, biaya promosi yang terkendali, dan penggunaan data pelanggan yang sah menurut kebijakan privasi.

**Referensi BRD: Bab 9.6 — Pelanggan, Promosi, dan Loyalitas.**

BRD menetapkan bahwa bisnis harus dapat mengelola keanggotaan dan tingkatan pelanggan.

**Referensi BRD: BR-CRM-04 — Should.**

BRD juga menetapkan bahwa program loyalitas harus mendukung:

- Perolehan dan penukaran poin.
- Kedaluwarsa poin.
- Pembatalan poin atas transaksi yang dibatalkan.

**Referensi BRD: BR-CRM-13 dan BR-CRM-14 — Should.** fileciteturn39file1L84-L140

PRD-05 Customer Management menetapkan bahwa membership/tier bukan bagian core Customer Management dan akan ditangani pada PRD-12 Loyalty Management. fileciteturn39file6L499-L509

Modul ini menjadi sumber utama data membership, tier, dan point ledger yang dapat digunakan oleh POS, Promotion & Discount, dan Reporting.

---

# Problem Definition

## Apa problem / job yang dituju?

Bisnis membutuhkan program loyalitas yang dapat mengelola keanggotaan pelanggan dan aktivitas poin secara terpusat.

Tanpa mekanisme loyalty yang terpusat, status membership, tingkatan pelanggan, perolehan poin, penukaran poin, dan perubahan saldo poin berpotensi tidak konsisten antar outlet.

## Siapa yang menghadapi problem ini & seberapa penting?

- HQ / Management.
- Marketing / CRM.
- Outlet Manager.
- Customer.
- Cashier / POS, sebagai consumer loyalty context.
- Reporting, sebagai consumer data loyalty.

Modul ini berstatus **P1 / Should Have**, mengikuti requirement BRD:

- BR-CRM-04 — Should.
- BR-CRM-13 — Should.
- BR-CRM-14 — Should.

## Bagaimana mereka menyelesaikannya hari ini?

BRD tidak menjelaskan sistem existing atau proses manual yang digunakan untuk loyalty.

Karena itu PRD ini tidak mengasumsikan penggunaan aplikasi, spreadsheet, kartu fisik, atau mekanisme existing tertentu.

---

# Jobs To Be Done

- Sebagai bisnis, saya ingin mengelola membership pelanggan agar status keanggotaan dapat digunakan secara konsisten.
  - **Referensi BRD: BR-CRM-04.**

- Sebagai bisnis, saya ingin mengelola tingkatan pelanggan agar customer dapat memiliki tier sesuai program loyalty.
  - **Referensi BRD: BR-CRM-04.**

- Sebagai customer, saya ingin memperoleh poin dari aktivitas/transaksi yang memenuhi aturan loyalty.
  - **Referensi BRD: BR-CRM-13.**

- Sebagai customer, saya ingin menukarkan poin sesuai program loyalty.
  - **Referensi BRD: BR-CRM-13.**

- Sebagai system, saya ingin mencatat perubahan saldo poin agar perolehan dan penukaran dapat ditelusuri.

- Sebagai system, saya ingin menangani poin yang kedaluwarsa.
  - **Referensi BRD: BR-CRM-14.**

- Sebagai system, saya ingin membatalkan poin yang berasal dari transaksi yang dibatalkan.
  - **Referensi BRD: BR-CRM-14.**

- Sebagai POS, saya ingin mendapatkan loyalty context customer agar transaksi dapat menggunakan informasi membership/point yang relevan.

- Sebagai Promotion & Discount, saya ingin mendapatkan membership/tier context untuk kebutuhan harga khusus anggota dan bonus point bila requirement tersebut digunakan.
  - **Referensi BRD: BR-CRM-09 dan BR-CRM-10.**

---

# Scope of Work

## 1. Membership Management

Sistem harus mendukung pengelolaan keanggotaan pelanggan.

Minimum scope:

- Membership status.
- Customer membership reference.
- Membership lifecycle sesuai business rule.

**Referensi BRD: BR-CRM-04.**

BRD tidak mendefinisikan jenis membership, nama program, maupun aturan lifecycle secara detail. Detail tersebut harus dikunci pada SRS/FRD.

---

## 2. Customer Tier Management

Sistem harus mendukung tingkatan pelanggan.

Minimum scope:

- Tier definition.
- Customer-to-tier relationship.
- Tier context untuk kebutuhan modul lain.

**Referensi BRD: BR-CRM-04.**

BRD tidak menetapkan jumlah tier, nama tier, kriteria naik/turun tier, atau formula evaluasinya.

---

## 3. Point Earning

Program loyalitas harus mendukung perolehan poin.

**Referensi BRD: BR-CRM-13 — Should.**

PRD ini menyediakan:

- Point earning event.
- Point transaction.
- Point amount.
- Reference ke source transaction/event.
- Point balance update.

Formula earning tidak ditentukan BRD dan harus dikunci pada SRS/FRD.

---

## 4. Point Redemption

Program loyalitas harus mendukung penukaran poin.

**Referensi BRD: BR-CRM-13 — Should.**

Minimum scope:

- Customer memilih/menjalankan redemption.
- Sistem memvalidasi saldo poin.
- Sistem mencatat redemption.
- Sistem mengurangi saldo poin.
- Redemption memiliki reference/event yang dapat ditelusuri.

Jenis reward yang dapat ditukar tidak ditentukan BRD.

---

## 5. Point Expiry

Program loyalitas harus mendukung kedaluwarsa poin.

**Referensi BRD: BR-CRM-14 — Should.**

Sistem harus dapat menandai atau memproses poin yang telah melewati masa berlaku sesuai rule loyalty.

BRD tidak menentukan:

- Durasi expiry.
- Apakah expiry dihitung per batch atau saldo.
- Jadwal proses expiry.
- Timezone.
- Urutan penggunaan poin.

Detail tersebut harus dikunci pada SRS/FRD.

---

## 6. Point Cancellation / Reversal

Program loyalitas harus mendukung pembatalan poin atas transaksi yang dibatalkan.

**Referensi BRD: BR-CRM-14 — Should.**

Minimum flow:

```text
Original Transaction
        ↓
Point Earned
        ↓
Transaction Cancelled
        ↓
Find Related Point Transaction
        ↓
Reverse / Cancel Earned Point
        ↓
Update Point Balance
```

PRD ini tidak menentukan apakah reversal menggunakan transaksi ledger baru atau mengubah record lama. Mekanisme tersebut merupakan detail teknis/SRS.

---

## 7. Point Ledger

Sistem harus memiliki catatan perubahan poin yang dapat digunakan untuk mengetahui:

- Perolehan.
- Penukaran.
- Kedaluwarsa.
- Pembatalan/reversal.

Point balance harus dapat diturunkan dari aktivitas loyalty yang tercatat.

Struktur ledger, accounting treatment, dan database schema tidak ditentukan BRD.

---

## 8. Loyalty Context for Other Modules

PRD-12 menyediakan context yang dapat digunakan oleh modul lain:

### PRD-05 Customer Management

Customer menjadi identitas pemilik membership/tier/point.

### PRD-06 POS & Order Management

POS dapat menggunakan loyalty context customer pada transaksi.

### PRD-11 Promotion & Discount

Membership/tier dapat digunakan untuk:

- Harga khusus anggota.
- Bonus point promotion.

**Referensi BRD: BR-CRM-09 dan BR-CRM-10.**

PRD-11 sendiri menyatakan bahwa membership, tier, dan point context berasal dari PRD-12. fileciteturn39file2L229-L238

### PRD-10 Reporting & Dashboard

Loyalty data dapat menjadi sumber reporting sesuai metric yang ditentukan.

---

# Out of Scope

- Customer profile master.
  - **PRD-05 Customer Management.**

- Customer communication consent.
  - **PRD-05 Customer Management.**

- Customer transaction history.
  - **PRD-05 Customer Management.**

- Promotion engine.
  - **PRD-11 Promotion & Discount.**

- Discount / voucher / bundling / happy hour.
  - **PRD-11 Promotion & Discount.**

- Product/category/catalog master.
  - **PRD-04 Product & Catalog Management.**

- POS checkout/order creation.
  - **PRD-06 POS & Order Management.**

- Payment processing.
  - **PRD-07 Payment Management.**

- Inventory movement.
  - **PRD-09 Inventory Management.**

- Finance/accounting posting.
  - **PRD-15 Finance & Reconciliation.**

- Approval workflow dan audit trail platform.
  - **PRD-16 Approval & Audit.**

- Customer segmentation sebagai core feature.
  - **BR-CRM-15 — Could**, bukan requirement inti loyalty pada BRD.

---

# Spesifikasi Field

## Membership

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Membership ID | Identifier | Unik | Ya | Identifier internal | BR-CRM-04 |
| Customer ID | Reference | Mengacu customer | Ya | Customer berasal dari PRD-05 | BR-CRM-04 |
| Membership Status | Enum | Status membership | Ya | Enum final TBD | BR-CRM-04 |
| Tier ID | Reference | Mengacu tier | Kondisional | Tier berasal dari loyalty configuration | BR-CRM-04 |
| Effective Period | Date/Time | Periode berlaku jika dibutuhkan | Kondisional | Detail TBD | BR-CRM-04 |

## Tier

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Tier ID | Identifier | Unik | Ya | Identifier internal | BR-CRM-04 |
| Tier Name | Text | Nama tier | Ya | Nama tidak ditentukan BRD | BR-CRM-04 |
| Status | Enum | Status tier | Ya | Enum final TBD | BR-CRM-04 |
| Eligibility Rule | Rule | Kriteria tier | Kondisional | Formula tidak ditentukan BRD | BR-CRM-04 |

## Point Ledger

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Point Transaction ID | Identifier | Unik | Ya | Identifier ledger | BR-CRM-13/14 |
| Customer ID | Reference | Pemilik poin | Ya | Mengacu customer | BR-CRM-13 |
| Transaction Type | Enum | Earn / Redeem / Expire / Cancel | Ya | Derived dari program loyalty | BR-CRM-13/14 |
| Point Amount | Numeric | Nilai poin | Ya | Formula earning/redeeming TBD | BR-CRM-13 |
| Source Reference | Reference | Transaksi/event sumber | Kondisional | Diperlukan untuk traceability | BR-CRM-13/14 |
| Expiry Date | Date/Time | Tanggal kedaluwarsa | Kondisional | Jika point memiliki expiry | BR-CRM-14 |
| Status | Enum | Status point transaction | Ya | Enum final TBD | BR-CRM-13/14 |

### Catatan

BRD hanya menetapkan kemampuan bisnis membership/tier dan program loyalty. BRD tidak menetapkan schema database, field teknis lengkap, formula earning, formula redemption, atau mekanisme ledger.

Karena itu field di atas merupakan **business-level specification**, bukan keputusan final PostgreSQL schema.

---

# Loyalty State

| State | Kondisi / Data | Perilaku | Aksi |
| :---- | :---- | :---- | :---- |
| Active | Membership aktif | Customer dapat menggunakan loyalty benefit sesuai rule | View / Use |
| Inactive | Membership tidak aktif | Benefit loyalty tidak dapat digunakan | View |
| Suspended | Membership ditangguhkan bila business rule mendukung | Loyalty activity dibatasi | View |
| Expired | Membership telah berakhir bila lifecycle menggunakan expiry | Membership tidak aktif | View |

Catatan: BRD tidak mendefinisikan enum lifecycle membership. State di atas merupakan business-level model dan enum final harus dikunci pada SRS/FRD.

---

# Tier State

| State | Kondisi | Perilaku |
| :---- | :---- | :---- |
| Active | Tier tersedia | Dapat diberikan kepada customer |
| Inactive | Tier tidak digunakan | Tidak diberikan kepada customer baru |
| Retired | Tier tidak lagi digunakan | Data historis tetap dipertahankan |

Status tersebut merupakan model operasional. BRD hanya menyatakan kebutuhan pengelolaan membership dan tingkatan pelanggan.

---

# Point Transaction State

| State | Kondisi | Perilaku |
| :---- | :---- | :---- |
| Earned | Poin berhasil diperoleh | Menambah point balance |
| Redeemed | Poin berhasil ditukarkan | Mengurangi point balance |
| Expired | Poin melewati masa berlaku | Tidak dapat digunakan |
| Cancelled | Poin dibatalkan karena transaksi terkait dibatalkan | Point earning terkait tidak lagi berlaku |
| Reversed | Koreksi/reversal tercatat | Balance mengikuti hasil reversal |

Detail perbedaan `Cancelled` dan `Reversed` harus dikunci pada SRS/FRD bila keduanya digunakan.

---

# Forecasted Impact Metrics

BRD tidak memberikan KPI numerik khusus untuk loyalty.

Karena itu PRD ini tidak menetapkan target angka seperti:

- jumlah member,
- redemption rate,
- retention rate,
- average points,
- loyalty ROI.

Metric berikut dapat disediakan sebagai candidate reporting output setelah formula bisnis disepakati:

- Active membership count.
- Customer count by tier.
- Points earned.
- Points redeemed.
- Points expired.
- Points cancelled/reversed.
- Outstanding point balance.
- Loyalty activity by period/outlet.

Formula dan definisi final harus dikunci pada SRS/FRD/Reporting requirement.

---

# User Flow

## Alur Membership

```text
Customer
   ↓
Customer Profile
   ↓
Membership
   ↓
Assign / Update Membership
   ↓
Validate
   ↓
Save Membership
   ↓
Active Membership
```

**Referensi BRD: BR-CRM-04.**

---

## Alur Tier

```text
Customer
   ↓
Membership
   ↓
Evaluate Tier Rule
   ↓
Determine Tier
   ↓
Assign / Update Tier
   ↓
Customer Loyalty Context
```

Catatan: BRD tidak menetapkan formula evaluasi tier.

---

## Alur Point Earning

```text
Eligible Transaction / Loyalty Event
          ↓
Identify Customer
          ↓
Evaluate Earning Rule
          ↓
Calculate Points
          ↓
Create Point Ledger Entry
          ↓
Update Point Balance
          ↓
Point Earned
```

**Referensi BRD: BR-CRM-13.**

---

## Alur Point Redemption

```text
Customer
   ↓
Request Redemption
   ↓
Check Point Balance
   ↓
Validate Redemption Rule
   ↓
Create Redemption Ledger
   ↓
Update Point Balance
   ↓
Redemption Success
```

**Referensi BRD: BR-CRM-13.**

---

## Alur Point Expiry

```text
Point Balance / Point Ledger
          ↓
Check Expiry
          ↓
Expired Point Found?
      ↙          ↘
    Yes           No
     ↓             ↓
Create Expiry   No Action
Ledger Entry
     ↓
Update Balance
```

**Referensi BRD: BR-CRM-14.**

---

## Alur Pembatalan Poin karena Transaksi Dibatalkan

```text
Transaction
    ↓
Transaction Cancelled
    ↓
Find Loyalty Point Event
    ↓
Point Earn Transaction Found?
      ↙             ↘
    Yes              No
     ↓                ↓
Create Cancellation  No Loyalty Action
/ Reversal Entry
     ↓
Update Point Balance
```

**Referensi BRD: BR-CRM-14.**

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

## Membership

- Membership List.
- Membership Detail.
- Customer Membership.
- Membership Status.
- Tier Information.

## Tier

- Tier List.
- Tier Configuration.
- Tier Detail.
- Tier Eligibility Context.

## Point

- Point Balance.
- Point Ledger.
- Point Earning.
- Point Redemption.
- Point Expiry.
- Point Cancellation / Reversal.

## Customer Loyalty View

- Customer Loyalty Summary.
- Membership.
- Current Tier.
- Point Balance.
- Point History.

## State

- Loading.
- Empty.
- Validation Error.
- Insufficient Points.
- Expired Points.
- Cancelled Points.
- Success.
- Error.

BRD tidak menentukan desain visual, layout, atau komponen UI tertentu.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai bisnis saya ingin mengelola membership pelanggan. | - Membership dapat dikaitkan dengan customer.<br>- Status membership dapat dikelola sesuai business rule. | TBD | High — BR-CRM-04 |
| Sebagai bisnis saya ingin mengelola tier pelanggan. | - Tier dapat didefinisikan.<br>- Customer dapat memiliki tier sesuai rule yang disepakati. | TBD | High — BR-CRM-04 |
| Sebagai customer saya ingin memperoleh poin. | - Point earning dapat dicatat.<br>- Saldo poin diperbarui.<br>- Source event dapat ditelusuri. | TBD | High — BR-CRM-13 |
| Sebagai customer saya ingin menukarkan poin. | - Saldo diverifikasi.<br>- Redemption dicatat.<br>- Saldo berkurang sesuai hasil redemption. | TBD | High — BR-CRM-13 |
| Sebagai system saya ingin menangani expiry poin. | - Poin yang melewati masa berlaku dapat diproses sebagai expired.<br>- Saldo loyalty diperbarui sesuai hasil expiry. | TBD | High — BR-CRM-14 |
| Sebagai system saya ingin membatalkan poin dari transaksi yang dibatalkan. | - Sistem dapat menemukan point earning terkait transaksi.<br>- Point cancellation/reversal dicatat.<br>- Saldo diperbarui. | TBD | High — BR-CRM-14 |
| Sebagai POS saya ingin mendapatkan loyalty context customer. | - Customer dapat dihubungkan dengan membership/tier/point context.<br>- POS tidak mengambil alih loyalty ledger. | TBD | Medium — Dependency |
| Sebagai Promotion Engine saya ingin menggunakan membership/tier context. | - Membership/tier dapat digunakan sebagai context untuk member price atau bonus point bila diaktifkan. | TBD | Medium — BR-CRM-09/10 |
| Sebagai bisnis saya ingin melihat riwayat aktivitas poin. | - Ledger dapat menampilkan earning, redemption, expiry, dan cancellation/reversal. | TBD | Medium — Derived from BR-CRM-13/14 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Membership Created | "Keanggotaan berhasil dibuat." | Toast |
| Membership Updated | "Keanggotaan berhasil diperbarui." | Toast |
| Membership Active | "Keanggotaan aktif." | Status |
| Membership Inactive | "Keanggotaan tidak aktif." | Status |
| Tier Updated | "Tingkatan pelanggan berhasil diperbarui." | Toast |
| Point Earned | "Poin berhasil ditambahkan." | Success |
| Point Redeemed | "Poin berhasil ditukarkan." | Success |
| Insufficient Point | "Saldo poin Anda tidak mencukupi." | Error |
| Point Expired | "Poin yang telah kedaluwarsa tidak dapat digunakan." | Warning |
| Point Cancelled | "Poin terkait transaksi telah dibatalkan." | Info |
| Point Reversed | "Poin telah dikoreksi sesuai pembatalan transaksi." | Info |
| Loyalty Error | "Proses loyalty tidak dapat dilakukan. Silakan coba kembali." | Error |
| Empty Point History | "Belum ada aktivitas poin." | Empty |
| Empty Membership | "Customer belum memiliki keanggotaan." | Empty |
| Empty Tier | "Belum ada tingkatan pelanggan." | Empty |
| Loyalty Updated | "Data loyalty berhasil diperbarui." | Toast |

---

# Dependency

## Dependency dari PRD-12

### PRD-01 Authentication & Access

- Authentication.
- Session.
- Access control.

### PRD-02 Organization & Outlet Management

- Organization.
- Brand.
- Region.
- Outlet context.

Diperlukan jika loyalty configuration atau reporting memiliki cakupan organisasi/outlet.

### PRD-03 User, Role & Permission

- Permission untuk mengelola membership/tier.
- Organization scope.
- Outlet scope.

### PRD-05 Customer Management

Customer profile menjadi identitas pemilik:

- Membership.
- Tier.
- Point balance.
- Point ledger.

PRD-05 secara eksplisit menyatakan bahwa PRD-12 menggunakan customer profile sebagai identitas pemilik membership, tier, dan point. fileciteturn39file0L20-L32

### PRD-06 POS & Order Management

- Transaction context.
- Order.
- Order cancellation.

Diperlukan terutama untuk point earning dan cancellation/reversal.

### PRD-11 Promotion & Discount

- Member price.
- Bonus point promotion.

PRD-11 menyediakan promotion context; PRD-12 tetap menjadi pemilik loyalty ledger.

### PRD-10 Reporting & Dashboard

- Loyalty reporting context.
- Membership/tier/point metrics bila requirement reporting ditetapkan.

### PRD-16 Approval & Audit

- Audit aktivitas sensitif jika policy mengharuskannya.

---

# Modul yang bergantung pada PRD-12

### PRD-05 Customer Management

Menggunakan reference membership/tier pada customer.

### PRD-06 POS & Order Management

Menggunakan loyalty context customer dan dapat menghasilkan event yang memicu earning atau cancellation.

### PRD-11 Promotion & Discount

Menggunakan:

- Membership context.
- Tier context.
- Point context.

Untuk kebutuhan:

- Member price.
- Bonus point promotion.

### PRD-10 Reporting & Dashboard

Menggunakan loyalty data sebagai source reporting bila metric loyalty diaktifkan.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-CRM-04 | Bisnis harus dapat mengelola keanggotaan dan tingkatan pelanggan | Membership / Tier Management |
| BR-CRM-09 | Promotion engine harus mendukung harga khusus anggota | Dependency PRD-11 |
| BR-CRM-10 | Promotion engine harus mendukung pemberian poin bonus | Dependency PRD-11 |
| BR-CRM-13 | Program loyalitas harus mendukung perolehan dan penukaran poin | Point Earning / Redemption |
| BR-CRM-14 | Program loyalitas harus mendukung kedaluwarsa poin dan pembatalan poin atas transaksi yang dibatalkan | Point Expiry / Cancellation |
| BRU-12 | Akses data mengikuti role dan organization scope | Access Control / Dependency |
| BRU-02 | Perubahan master data tidak mengubah nilai transaksi historis | Loyalty transaction integrity |
| BRU-14 | Poin loyalitas hanya diberikan untuk transaksi yang memenuhi status dan aturan yang disetujui | Point Earning Rule |
| BR-FIN-05 | Reporting dapat dibandingkan berdasarkan pelanggan | Reporting Dependency |

BRD secara langsung menetapkan BR-CRM-04 sebagai **Should**, serta BR-CRM-13 dan BR-CRM-14 sebagai **Should**. fileciteturn39file1L99-L140

---

# Prioritas Requirement

| Requirement | Prioritas BRD | Prioritas PRD |
| :---- | :---- | :---- |
| Membership management | Should | P1 |
| Customer tier management | Should | P1 |
| Point earning | Should | P1 |
| Point earning rule / eligibility | Must — BRU-14 | P0 |
| Point redemption | Should | P1 |
| Point expiry | Should | P1 |
| Point cancellation on cancelled transaction | Should | P1 |
| Member price context | Should | Dependency |
| Bonus point promotion | Could | Dependency / P2 |
| Advanced customer segmentation | Could | Out of Scope / Future |

---

# Boundary Antar Modul

### PRD-05 Customer Management

Mengelola customer profile.

PRD-12 menggunakan customer sebagai owner identity untuk membership, tier, dan point.

### PRD-11 Promotion & Discount

Mengelola promotion/discount rules.

PRD-12 menyediakan membership/tier/point context yang diperlukan promotion engine.

### PRD-12 Loyalty Management

Mengelola:

- Membership.
- Tier.
- Point earning.
- Point redemption.
- Point expiry.
- Point cancellation/reversal.
- Point ledger.

### PRD-06 POS & Order Management

Mengelola transaksi.

PRD-12 menerima event/context transaksi yang relevan untuk loyalty dan mengembalikan loyalty context jika dibutuhkan POS.

### PRD-16 Approval & Audit

Mengelola approval workflow dan audit trail.

PRD-12 hanya menghasilkan business event/context yang perlu dicatat atau diaudit berdasarkan policy.

---

# Catatan Penutup

PRD-012 merupakan turunan dari **BRD Sistem POS Multicabang Terpadu v3.0 Corporate**, terutama domain **9.6 Pelanggan, Promosi, dan Loyalitas**.

Requirement utama yang menjadi dasar modul ini:

- **BR-CRM-04** — pengelolaan keanggotaan dan tingkatan pelanggan — **Should**.
- **BR-CRM-13** — perolehan dan penukaran poin — **Should**.
- **BR-CRM-14** — kedaluwarsa poin dan pembatalan poin atas transaksi yang dibatalkan — **Should**.
- **BRU-14 — Business Rule:** poin loyalitas hanya diberikan untuk transaksi yang memenuhi status dan aturan yang disetujui. fileciteturn39file1L84-L140

PRD-05 juga menetapkan secara eksplisit bahwa membership/tier dan program loyalty berada pada **PRD-12**, bukan Customer Management. fileciteturn39file6L499-L509

PRD-11 menggunakan membership, tier, dan point context dari PRD-12 untuk kebutuhan member pricing dan bonus point. fileciteturn39file2L229-L238

Dokumen ini tidak menetapkan detail yang belum ditentukan BRD, seperti:

- jumlah dan nama tier,
- formula kenaikan/penurunan tier,
- formula earning point,
- formula redemption,
- jenis reward,
- durasi expiry,
- mekanisme batch expiry,
- aturan penggunaan point,
- struktur PostgreSQL,
- endpoint Laravel,
- component Next.js,
- mekanisme scheduler/job,
- strategi concurrency point balance.

Detail tersebut harus dikunci pada SRS/FRD/technical design setelah business rule yang belum ditentukan mendapat keputusan.
