# PRD - Unified Multibranch POS Platform - Modul Promotion & Discount

# [PRD-011] - Promotion & Discount

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Promotion & Discount | HQ / Management, Marketing / Business, Outlet Manager, Cashier, Customer Context | Web / POS | P0 / Must Have | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner / Business Owner |
| Approver | Project Manager / Business Owner |
| Contributor | Business Analyst, UI/UX Designer, Frontend Developer, Backend Developer, QA Engineer, Finance/Operations |
| Informed | HQ, Outlet Manager, Cashier, Finance, Reporting, Stakeholder |

---

# Background Context

Promotion & Discount merupakan modul yang mengelola aturan promosi dan diskon yang digunakan pada proses transaksi.

BRD menempatkan domain ini pada **Pelanggan, Promosi, dan Loyalitas** dengan nilai bisnis berupa pengelolaan pelanggan dan promosi secara terpusat, biaya promosi yang terkendali, serta penggunaan data pelanggan yang sah sesuai kebijakan privasi.

**Referensi BRD: Bab 9.6 — Pelanggan, Promosi, dan Loyalitas.**

Promotion engine harus mendukung diskon pada tingkat item maupun keseluruhan order.

**Referensi BRD: BR-CRM-05 — Must.**

BRD juga menetapkan voucher berkode dengan masa berlaku serta setiap promo wajib memiliki kriteria kelayakan, periode, cakupan outlet dan kanal, batas penggunaan, anggaran, dan aturan kombinasi dengan promo lain.

**Referensi BRD: BR-CRM-08, BR-CRM-11, BR-CRM-12 — Must.**

Promo berbasis waktu seperti happy hour dan bundling / beli-X-dapat-Y merupakan requirement **Should**, sedangkan harga khusus anggota dan bonus point merupakan requirement **Should/Could** pada BRD.

**Referensi BRD: BR-CRM-06 s.d. BR-CRM-10.**

Modul ini menjadi sumber promotion/discount rules yang digunakan oleh **PRD-06 POS & Order Management** dalam perhitungan transaksi. PRD-06 secara eksplisit menyatakan bahwa promotion dan discount rule berasal dari PRD-11.

**Referensi BRD: BR-POS-21.**

---

# Problem Definition

## Apa problem / job yang dituju?

Bisnis membutuhkan mekanisme promosi dan diskon yang terpusat dan terkontrol agar aturan promo dapat diterapkan secara konsisten pada transaksi.

Tanpa promotion engine yang terpusat, aturan diskon berpotensi berbeda antar outlet, sulit dikontrol berdasarkan periode/channel/outlet, dan sulit ditelusuri penggunaannya.

## Siapa yang menghadapi problem ini & seberapa penting?

- HQ / Management.
- Marketing / Business.
- Outlet Manager.
- Cashier.
- Customer, melalui eligibility promo.
- Finance / Reporting, sebagai consumer hasil transaksi.

Modul ini merupakan **P0 / Must Have** untuk requirement inti:

- Diskon item/order.
- Voucher dengan kode dan masa berlaku.
- Eligibility, periode, outlet/channel.
- Usage limit, budget, dan kombinasi promo.

**Referensi BRD: BR-CRM-05, BR-CRM-08, BR-CRM-11, BR-CRM-12.**

## Bagaimana mereka menyelesaikannya hari ini?

BRD tidak menjelaskan secara spesifik mekanisme existing yang digunakan bisnis saat ini untuk mengelola promo.

Karena itu PRD ini tidak mengasumsikan penggunaan spreadsheet, konfigurasi manual per outlet, atau tools tertentu sebagai kondisi existing.

---

# Jobs To Be Done

- Sebagai HQ / Business, saya ingin membuat aturan diskon agar promo dapat diterapkan secara konsisten.
- Sebagai Business, saya ingin memberikan diskon pada item atau keseluruhan order.
  - **Referensi BRD: BR-CRM-05.**
- Sebagai Business, saya ingin membuat voucher dengan kode dan masa berlaku.
  - **Referensi BRD: BR-CRM-08.**
- Sebagai Business, saya ingin menentukan kriteria kelayakan, periode, outlet, dan channel promo.
  - **Referensi BRD: BR-CRM-11.**
- Sebagai Business, saya ingin membatasi penggunaan, anggaran, dan kombinasi promo.
  - **Referensi BRD: BR-CRM-12.**
- Sebagai Cashier, saya ingin sistem menghitung promo yang valid pada transaksi.
- Sebagai System, saya ingin hanya menerapkan promo ketika seluruh eligibility rule terpenuhi.
- Sebagai System, saya ingin menyimpan konteks promo yang diterapkan pada transaksi agar hasil transaksi dapat ditelusuri.
- Sebagai Customer, saya ingin mendapatkan benefit promo ketika memenuhi kriteria yang ditetapkan.

---

# Scope of Work

## 1. Promotion Master

Sistem harus mendukung pembuatan dan pengelolaan promo.

Minimum konteks:

- Promotion name.
- Promotion status.
- Promotion period.
- Eligibility criteria.
- Outlet scope.
- Channel scope.
- Usage limit.
- Budget.
- Combination rule.

Detail field teknis final ditentukan pada SRS/FRD karena BRD hanya menetapkan atribut bisnis yang wajib ada.

**Referensi BRD: BR-CRM-11, BR-CRM-12.**

---

## 2. Discount Level

Promotion engine harus mendukung:

- Diskon pada tingkat item.
- Diskon pada keseluruhan order.

**Referensi BRD: BR-CRM-05 — Must.**

Promotion yang diterapkan harus masuk ke perhitungan transaksi yang dilakukan oleh PRD-06.

---

## 3. Voucher

Sistem harus mendukung voucher:

- Memiliki kode.
- Memiliki masa berlaku.
- Memiliki eligibility.
- Memiliki usage limit sesuai konfigurasi promo.

**Referensi BRD: BR-CRM-08 — Must.**

Format kode voucher, case sensitivity, uniqueness rule, dan mekanisme distribusi kode tidak ditentukan BRD dan harus dikunci pada SRS/FRD.

---

## 4. Eligibility Rule

Setiap promo harus memiliki kriteria kelayakan.

Eligibility dapat bergantung pada konteks yang disediakan oleh source module, misalnya:

- Product.
- Category.
- Customer context.
- Membership context.
- Outlet.
- Channel.
- Period.

BRD tidak menetapkan seluruh jenis condition secara rinci. Karena itu PRD tidak membuat rule tambahan yang tidak didukung BRD.

**Referensi BRD: BR-CRM-11.**

---

## 5. Outlet & Channel Scope

Setiap promo harus memiliki cakupan:

- Outlet.
- Channel.

Target outlet menggunakan struktur organization/outlet dari **PRD-02 Organization & Outlet Management**.

PRD-02 menyatakan bahwa HQ dapat mendistribusikan konfigurasi promo ke kelompok outlet yang dipilih.

**Referensi BRD: BR-HQ-06.**

---

## 6. Promotion Period

Promo harus memiliki periode berlaku.

Minimum:

- Start.
- End.

Promo berbasis waktu seperti **happy hour** didukung sebagai requirement Should.

**Referensi BRD: BR-CRM-07.**

Detail timezone dan boundary waktu harus dikunci pada SRS/FRD.

---

## 7. Usage Limit

Setiap promo harus dapat memiliki batas penggunaan.

**Referensi BRD: BR-CRM-12 — Must.**

BRD tidak menetapkan apakah limit berlaku per customer, per voucher, per outlet, atau global. Jenis limit tersebut harus ditentukan pada SRS/FRD berdasarkan business clarification.

---

## 8. Promotion Budget

Setiap promo harus memiliki anggaran.

**Referensi BRD: BR-CRM-12 — Must.**

Formula konsumsi budget, reservasi budget, dan perilaku ketika budget habis tidak ditentukan BRD dan harus dikunci pada SRS/FRD.

---

## 9. Promotion Combination

Setiap promo harus memiliki aturan kombinasi dengan promo lain.

**Referensi BRD: BR-CRM-12 — Must.**

PRD ini menetapkan kebutuhan rule combination, tetapi tidak mengasumsikan jenis kombinasi seperti stackable/non-stackable atau priority order tertentu karena BRD tidak merinci mekanismenya.

---

## 10. Bundling & Buy-X-Get-Y

Promotion engine mendukung:

- Bundling.
- Beli-X-dapat-Y.

Requirement ini berstatus **Should**.

**Referensi BRD: BR-CRM-06.**

---

## 11. Time-Based Promotion

Promotion engine mendukung promo berbasis waktu seperti:

- Happy hour.

Requirement ini berstatus **Should**.

**Referensi BRD: BR-CRM-07.**

---

## 12. Member Price

Promotion engine mendukung harga khusus anggota.

Requirement ini berstatus **Should**.

**Referensi BRD: BR-CRM-09.**

Membership/tier/customer ownership tetap berasal dari **PRD-12 Loyalty Management** dan **PRD-05 Customer Management**.

---

## 13. Bonus Point Promotion

Promotion engine mendukung pemberian poin bonus.

Requirement ini berstatus **Could**.

**Referensi BRD: BR-CRM-10.**

Implementasi point earning/ledger tetap berada pada **PRD-12 Loyalty Management**. PRD-11 hanya menyediakan promotion rule/context yang dapat memicu bonus point jika requirement tersebut diaktifkan.

---

## 14. Promotion Evaluation on POS

Pada saat transaksi:

1. POS mengirimkan konteks transaksi.
2. Promotion engine mengevaluasi promo yang tersedia.
3. Sistem memeriksa eligibility.
4. Sistem memeriksa periode.
5. Sistem memeriksa outlet/channel.
6. Sistem memeriksa usage/budget.
7. Sistem menerapkan promo yang valid.
8. Hasil discount dikembalikan ke POS.
9. POS menggunakan hasil tersebut dalam transaction calculation.

**Referensi BRD: BR-POS-21 dan BR-CRM-05 s.d. BR-CRM-12.**

---

## 15. Historical Transaction Integrity

Perubahan promotion/discount rule tidak boleh mengubah nilai transaksi yang telah final.

PRD-06 juga menetapkan bahwa perubahan master data tidak boleh mengubah nilai transaksi historis.

**Referensi BRD: BRU-02.**

---

# Out of Scope

- Product/category/SKU/barcode master.
  - **PRD-04 Product & Catalog Management.**

- POS checkout dan order creation.
  - **PRD-06 POS & Order Management.**

- Payment processing.
  - **PRD-07 Payment Management.**

- Customer profile dan consent.
  - **PRD-05 Customer Management.**

- Membership/tier/loyalty ledger secara penuh.
  - **PRD-12 Loyalty Management.**

- Customer segmentation engine sebagai core feature.
  - BR-CRM-15 berstatus **Could** dan bukan core promotion requirement pada PRD ini.

- Accounting posting dan reconciliation.
  - **PRD-15 Finance & Reconciliation.**

- Approval workflow dan audit trail platform.
  - **PRD-16 Approval & Audit.**

- Inventory movement.
  - **PRD-09 Inventory Management.**

- F&B recipe/production workflow.
  - **PRD-13 F&B Operations.**

- External promotion integration.
  - **PRD-18 Integration Management.**

- Device management.
  - **PRD-19 Device Management.**

---

# Spesifikasi Field

## Promotion

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Promotion ID | Identifier | Unik | Ya | Identifier internal | BR-CRM-11 |
| Promotion Name | Text | Nama promo | Ya | Label promo | BR-CRM-11 |
| Status | Enum | Status lifecycle promo | Ya | Enum final TBD | Derived |
| Start Date/Time | DateTime | Awal periode berlaku | Ya | Time boundary TBD | BR-CRM-11 |
| End Date/Time | DateTime | Akhir periode berlaku | Ya | Time boundary TBD | BR-CRM-11 |
| Eligibility Criteria | Rule / JSON-like configuration | Harus dapat menentukan kelayakan promo | Ya | Struktur final TBD | BR-CRM-11 |
| Outlet Scope | Reference | Outlet/group outlet yang ditargetkan | Ya | Mengikuti organization scope | BR-CRM-11, BR-HQ-06 |
| Channel Scope | Enum / Reference | Channel yang diizinkan | Ya | Daftar final TBD | BR-CRM-11 |
| Usage Limit | Numeric / Rule | Batas penggunaan | Ya | Jenis limit TBD | BR-CRM-12 |
| Budget | Numeric | Anggaran promo | Ya | Currency mengikuti business config | BR-CRM-12 |
| Combination Rule | Rule | Aturan kombinasi promo | Ya | Rule final TBD | BR-CRM-12 |
| Discount Level | Enum | Item / Order | Ya | Tipe diskon | BR-CRM-05 |
| Voucher Code | Text | Diperlukan untuk promo voucher | Kondisional | Harus unik bila digunakan | BR-CRM-08 |
| Voucher Validity | DateTime / Period | Masa berlaku voucher | Kondisional | Mengikuti promo period | BR-CRM-08 |

### Catatan

BRD tidak menetapkan field teknis lengkap, struktur database, tipe data PostgreSQL, maupun format rule engine.

Daftar field di atas adalah **business-level specification**, bukan keputusan schema database final.

---

# Promotion State

| State | Kondisi / Data | Perilaku | Aksi |
| :---- | :---- | :---- | :---- |
| Draft | Promo belum aktif | Belum dapat digunakan pada transaksi | Edit / Configure |
| Scheduled | Periode mulai di masa depan | Menunggu waktu mulai | Edit / View |
| Active | Dalam periode dan memenuhi konfigurasi | Dapat dievaluasi pada transaksi | View / Manage |
| Exhausted | Limit/budget sudah tercapai | Tidak dapat digunakan | View |
| Expired | Periode berakhir | Tidak dapat digunakan | View |
| Disabled | Dinonaktifkan sesuai governance | Tidak dapat digunakan | View / Re-enable jika diizinkan |
| Invalid Configuration | Rule wajib belum lengkap/valid | Tidak dapat dipublish/aktif | Fix Configuration |

Catatan: status lifecycle di atas merupakan turunan operasional dari requirement BRD; enum final harus dikunci pada SRS/FRD.

---

# Promotion Evaluation State

| State | Kondisi / Data | Perilaku | Aksi |
| :---- | :---- | :---- | :---- |
| Eligible | Semua rule terpenuhi | Promo dapat diterapkan | Apply |
| Not Eligible | Eligibility tidak terpenuhi | Promo tidak diterapkan | Show Reason |
| Expired | Di luar periode | Promo ditolak | Show Reason |
| Outlet Restricted | Outlet tidak termasuk scope | Promo ditolak | Show Reason |
| Channel Restricted | Channel tidak termasuk scope | Promo ditolak | Show Reason |
| Usage Limit Reached | Limit tercapai | Promo ditolak | Show Reason |
| Budget Exhausted | Budget tercapai | Promo ditolak | Show Reason |
| Combination Restricted | Tidak boleh digabung | Promo ditolak/ditentukan sesuai rule | Show Reason |
| Invalid Voucher | Voucher tidak valid | Promo ditolak | Show Reason |

---

# Voucher State

| State | Kondisi | Perilaku |
| :---- | :---- | :---- |
| Available | Voucher valid dan memenuhi rule | Dapat digunakan |
| Invalid | Kode tidak valid | Ditolak |
| Expired | Masa berlaku habis | Ditolak |
| Restricted | Tidak memenuhi outlet/channel/eligibility | Ditolak |
| Limit Reached | Batas penggunaan tercapai | Ditolak |
| Budget Exhausted | Budget promo habis | Ditolak |

---

# Forecasted Impact Metrics

BRD tidak menetapkan KPI khusus untuk mengukur conversion atau ROI promotion secara eksplisit.

Karena itu PRD ini **tidak mengarang target angka** seperti conversion rate atau promotion ROI.

Metric berikut dapat menjadi output reporting setelah requirement analytics dikunci:

- Promotion usage.
- Voucher usage.
- Discount value.
- Promotion cost / budget consumption.
- Promo usage by outlet.
- Promo usage by channel.
- Promo usage by period.

Detail metric dan formula harus ditentukan pada SRS/FRD atau requirement reporting lanjutan.

Untuk konsistensi reporting, PRD-10 menggunakan promotion/discount information sebagai salah satu data source yang relevan terhadap sales reporting.

---

# User Flow

## Alur Membuat Promotion

```text
Open Promotion Management
        ↓
Create Promotion
        ↓
Input Basic Information
        ↓
Set Discount / Promotion Type
        ↓
Set Eligibility
        ↓
Set Period
        ↓
Set Outlet & Channel Scope
        ↓
Set Usage Limit & Budget
        ↓
Set Combination Rule
        ↓
Validate Configuration
        ↓
Save / Publish
```

---

## Alur Voucher

```text
Create Promotion
      ↓
Select Voucher
      ↓
Set Voucher Code
      ↓
Set Validity
      ↓
Set Eligibility
      ↓
Set Usage Limit / Budget
      ↓
Publish
      ↓
Voucher Available
```

**Referensi BRD: BR-CRM-08, BR-CRM-11, BR-CRM-12.**

---

## Alur Evaluasi Promo pada POS

```text
POS Transaction
      ↓
Send Transaction Context
      ↓
Load Active Promotions
      ↓
Check Period
      ↓
Check Outlet
      ↓
Check Channel
      ↓
Check Eligibility
      ↓
Check Usage Limit
      ↓
Check Budget
      ↓
Check Combination Rule
      ↓
Eligible Promotion?
   ↙          ↘
 Yes          No
 ↓             ↓
Apply        Reject
 ↓             ↓
Return Discount Result
      ↓
POS Transaction Calculation
```

**Referensi BRD: BR-POS-21, BR-CRM-05 s.d. BR-CRM-12.**

---

## Alur Penggunaan Voucher

```text
Enter Voucher Code
       ↓
Find Promotion
       ↓
Validate Code
       ↓
Validate Period
       ↓
Validate Outlet
       ↓
Validate Channel
       ↓
Validate Eligibility
       ↓
Validate Usage / Budget
       ↓
Apply Voucher
       ↓
Return Discount Result
```

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

## Promotion Management

- Promotion List.
- Create Promotion.
- Edit Promotion.
- Promotion Detail.
- Promotion Configuration.
- Eligibility Configuration.
- Outlet Scope.
- Channel Scope.
- Usage Limit.
- Budget.
- Combination Rule.
- Promotion Status.

## Voucher

- Voucher Configuration.
- Voucher Code.
- Voucher Validity.
- Voucher Status.
- Voucher Usage State.

## POS Integration

- Applied Promotion.
- Applied Discount.
- Voucher Input.
- Voucher Validation.
- Promotion Rejection Reason.

## State

- Loading.
- Empty.
- Validation Error.
- Eligible.
- Not Eligible.
- Expired.
- Usage Limit Reached.
- Budget Exhausted.
- Restricted.
- Success.

Catatan:

BRD tidak menentukan desain visual, layout, komponen UI, atau bentuk rule builder tertentu. Detail visual menunggu UI/UX sign-off.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai Business saya ingin membuat diskon pada item. | - Promo dapat dikonfigurasi pada level item.<br>- Rule dapat dievaluasi oleh POS. | TBD | High — BR-CRM-05 |
| Sebagai Business saya ingin membuat diskon pada keseluruhan order. | - Promo dapat dikonfigurasi pada level order.<br>- Hasil discount masuk ke transaction calculation. | TBD | High — BR-CRM-05 |
| Sebagai Business saya ingin membuat voucher dengan kode dan masa berlaku. | - Voucher memiliki code.<br>- Voucher memiliki validity period.<br>- Voucher hanya dapat digunakan ketika valid. | TBD | High — BR-CRM-08 |
| Sebagai Business saya ingin menentukan eligibility promo. | - Promo memiliki eligibility criteria.<br>- Promo hanya diterapkan jika criteria terpenuhi. | TBD | High — BR-CRM-11 |
| Sebagai Business saya ingin membatasi promo berdasarkan outlet. | - Promo memiliki outlet scope.<br>- Outlet di luar scope tidak dapat menggunakan promo. | TBD | High — BR-CRM-11 |
| Sebagai Business saya ingin membatasi promo berdasarkan channel. | - Promo memiliki channel scope.<br>- Channel di luar scope tidak dapat menggunakan promo. | TBD | High — BR-CRM-11 |
| Sebagai Business saya ingin menentukan periode promo. | - Start dan end period tersedia.<br>- Promo tidak berlaku di luar periode. | TBD | High — BR-CRM-11 |
| Sebagai Business saya ingin membatasi penggunaan promo. | - Usage limit dapat dikonfigurasi.<br>- Promo tidak dapat digunakan setelah limit tercapai. | TBD | High — BR-CRM-12 |
| Sebagai Business saya ingin menentukan budget promo. | - Budget dapat dikonfigurasi.<br>- Sistem dapat mengetahui ketika budget mencapai batas. | TBD | High — BR-CRM-12 |
| Sebagai Business saya ingin menentukan aturan kombinasi promo. | - Combination rule tersimpan.<br>- Evaluation mengikuti rule tersebut. | TBD | High — BR-CRM-12 |
| Sebagai Business saya ingin membuat bundling / beli-X-dapat-Y. | - Rule bundling dapat dikonfigurasi sesuai kemampuan yang ditetapkan.<br>- Requirement bersifat Should. | TBD | Medium — BR-CRM-06 |
| Sebagai Business saya ingin membuat happy hour. | - Promo memiliki time-based period.<br>- Requirement bersifat Should. | TBD | Medium — BR-CRM-07 |
| Sebagai Business saya ingin memberikan harga khusus anggota. | - Member context dapat digunakan untuk menentukan eligibility/price.<br>- Requirement bersifat Should. | TBD | Medium — BR-CRM-09 |
| Sebagai Business saya ingin memberikan bonus point melalui promo. | - Promotion dapat menyediakan context untuk bonus point.<br>- Implementasi loyalty ledger berada di PRD-12.<br>- Requirement bersifat Could. | TBD | Low — BR-CRM-10 |
| Sebagai Cashier saya ingin sistem otomatis menghitung promo yang valid. | - POS menerima hasil promotion evaluation.<br>- Discount masuk ke transaction calculation. | TBD | Critical — BR-POS-21 |
| Sebagai System saya ingin transaksi historis tidak berubah ketika promo diubah. | - Transaksi final mempertahankan nilai saat transaksi terjadi. | TBD | High — BRU-02 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Promotion Created | "Promo berhasil dibuat." | Toast |
| Promotion Updated | "Promo berhasil diperbarui." | Toast |
| Promotion Published | "Promo berhasil dipublikasikan." | Success |
| Promotion Disabled | "Promo berhasil dinonaktifkan." | Success |
| Promotion Active | "Promo sedang aktif." | Status |
| Promotion Expired | "Promo sudah berakhir." | Status |
| Promotion Not Eligible | "Promo tidak memenuhi kriteria transaksi." | Validation |
| Outlet Restricted | "Promo tidak berlaku di outlet ini." | Validation |
| Channel Restricted | "Promo tidak berlaku pada channel ini." | Validation |
| Voucher Invalid | "Kode voucher tidak valid." | Error |
| Voucher Expired | "Voucher sudah tidak berlaku." | Error |
| Voucher Limit Reached | "Batas penggunaan voucher sudah tercapai." | Error |
| Budget Exhausted | "Anggaran promo sudah tercapai." | Error |
| Combination Restricted | "Promo tidak dapat digabungkan dengan promo lainnya." | Error |
| Promotion Applied | "Promo berhasil diterapkan." | Success |
| Promotion Not Applied | "Promo tidak dapat diterapkan." | Error |
| Validation Error | "Periksa kembali konfigurasi promo." | Validation |
| Empty Promotion | "Belum ada promo." | Empty state |
| Scope Restricted | "Promo ini berada di luar cakupan outlet atau channel Anda." | Access / Scope |
| Discount Calculation | "Diskon berhasil dihitung." | POS |
| Member Price | "Harga khusus anggota diterapkan." | POS |

---

# Dependency

## Dependency dari PRD-11

### PRD-01 Authentication & Access

- Authentication.
- Session.
- Access control.

Promotion management harus hanya dapat digunakan oleh user yang memiliki permission.

### PRD-02 Organization & Outlet Management

- Organization.
- Brand.
- Region.
- Outlet.
- Outlet group.

PRD-02 menyatakan PRD-11 membutuhkan kelompok outlet sebagai target konfigurasi/promosi.

**Referensi BRD: BR-HQ-06.**

### PRD-03 User, Role & Permission

- Permission untuk membuat/mengubah/mengelola promotion.
- Organization scope.
- Outlet scope.

### PRD-04 Product & Catalog Management

- Product.
- Category.
- Price/catalog context.

PRD-04 menyatakan PRD-11 menggunakan product/category sebagai target promotion.

### PRD-05 Customer Management

- Customer context.
- Customer eligibility.

PRD-05 menyatakan PRD-11 dapat menggunakan customer context untuk kebutuhan promo terkait pelanggan.

### PRD-06 POS & Order Management

- Transaction context.
- Order.
- Order items.
- Price calculation.

PRD-06 menyatakan discount/promotion rules berasal dari PRD-11.

**Referensi BRD: BR-POS-21.**

### PRD-12 Loyalty Management

- Membership.
- Tier.
- Point context.

Diperlukan untuk member pricing dan bonus point bila requirement tersebut diaktifkan.

### PRD-10 Reporting & Dashboard

- Promotion/discount data untuk sales reporting.

### PRD-15 Finance & Reconciliation

- Transaction values.
- Financial reporting/reconciliation context.

### PRD-16 Approval & Audit

- Audit trail.
- Approval untuk aktivitas sensitif bila promotion/discount override membutuhkan approval.

---

# Modul yang bergantung pada PRD-11

### PRD-06 POS & Order Management

Menggunakan:

- Discount rules.
- Promotion rules.
- Voucher.
- Pricing rules.

**Referensi BRD: BR-CRM-05 s.d. BR-CRM-12, BR-POS-21.**

### PRD-10 Reporting & Dashboard

Menggunakan promotion/discount information untuk reporting sales.

### PRD-12 Loyalty Management

Dapat menggunakan promotion context untuk bonus point jika requirement BR-CRM-10 diaktifkan.

### PRD-15 Finance & Reconciliation

Menggunakan hasil discount/promotion yang sudah tercermin pada transaksi.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| OBJ-02 | Standardisasi konfigurasi bisnis secara terpusat | Background / Scope |
| OBJ-05 | Mengurangi pekerjaan manual, selisih data, dan aktivitas berisiko | Problem / Governance |
| OBJ-07 | Mendukung pertumbuhan multi-brand, franchise, regional, omnichannel | Outlet / Channel Scope |
| BR-HQ-06 | HQ dapat mendistribusikan konfigurasi promo ke kelompok outlet | Outlet Scope / Dependency |
| BR-CRM-05 | Diskon pada tingkat item maupun keseluruhan order | Discount Level |
| BR-CRM-06 | Bundling dan beli-X-dapat-Y | Bundling |
| BR-CRM-07 | Promo berbasis waktu seperti happy hour | Time-Based Promotion |
| BR-CRM-08 | Voucher dengan kode dan masa berlaku | Voucher |
| BR-CRM-09 | Harga khusus anggota | Member Price |
| BR-CRM-10 | Pemberian poin bonus | Bonus Point Context |
| BR-CRM-11 | Kriteria kelayakan, periode, cakupan outlet dan kanal | Eligibility / Scope |
| BR-CRM-12 | Batas penggunaan, anggaran, dan aturan kombinasi promo | Usage / Budget / Combination |
| BR-CRM-13 | Perolehan dan penukaran poin | Dependency PRD-12, bukan core PRD-11 |
| BR-CRM-14 | Expiry dan pembatalan poin | Dependency PRD-12, bukan core PRD-11 |
| BR-CRM-15 | Segmentasi pelanggan | Out of Scope / Could |
| BR-POS-21 | Konsistensi perhitungan harga, diskon, pajak, service charge, tip, pembulatan | POS Integration |
| BRU-02 | Perubahan master data tidak mengubah nilai transaksi historis | Historical Integrity |
| BRU-12 | Akses data mengikuti role dan organization scope | Access Scope |

---

# Prioritas Requirement

| Requirement | Prioritas BRD | Prioritas PRD |
| :---- | :---- | :---- |
| Item-level discount | Must | P0 |
| Order-level discount | Must | P0 |
| Voucher code & validity | Must | P0 |
| Eligibility criteria | Must | P0 |
| Promotion period | Must | P0 |
| Outlet scope | Must | P0 |
| Channel scope | Must | P0 |
| Usage limit | Must | P0 |
| Promotion budget | Must | P0 |
| Promotion combination rule | Must | P0 |
| Bundling | Should | P1 |
| Buy-X-Get-Y | Should | P1 |
| Time-based / Happy Hour | Should | P1 |
| Member price | Should | P1 |
| Bonus point promotion | Could | P2 |
| Customer segmentation | Could | Out of Scope / Future |
| Advanced promotion analytics | Tidak dirinci BRD | TBD |

---

# Catatan Boundary Antar Modul

### PRD-04 Product & Catalog Management

Mengelola product, category, price, availability, dan catalog.

PRD-11 hanya menggunakan data tersebut sebagai konteks target promo.

### PRD-05 Customer Management

Mengelola customer profile dan consent.

PRD-11 hanya menggunakan customer context untuk eligibility yang relevan.

### PRD-06 POS & Order Management

Mengelola transaksi/order.

PRD-11 menyediakan promotion/discount rule dan hasil evaluasi promo.

### PRD-11 Promotion & Discount

Mengelola:

- Promotion.
- Discount rule.
- Voucher.
- Eligibility.
- Period.
- Outlet/channel scope.
- Usage limit.
- Budget.
- Combination rule.

### PRD-12 Loyalty Management

Mengelola:

- Membership.
- Tier.
- Point earning.
- Point redemption.
- Point expiry.
- Point cancellation.

PRD-11 tidak mengambil alih loyalty ledger.

### PRD-16 Approval & Audit

Mengelola approval workflow dan audit trail.

PRD-11 hanya menyediakan business event/context yang membutuhkan approval/audit bila ditentukan oleh policy.

---

# Catatan Penutup

PRD-011 merupakan turunan dari **BRD Sistem POS Multicabang Terpadu v3.0 Corporate**, terutama domain **9.6 Pelanggan, Promosi, dan Loyalitas**.

Requirement utama yang menjadi dasar modul ini:

- **BR-CRM-05** — diskon item maupun order.
- **BR-CRM-08** — voucher dengan kode dan masa berlaku.
- **BR-CRM-11** — eligibility, periode, outlet, channel.
- **BR-CRM-12** — usage limit, budget, dan combination rule.

Requirement tambahan:

- **BR-CRM-06** — bundling / beli-X-dapat-Y — Should.
- **BR-CRM-07** — time-based promotion / happy hour — Should.
- **BR-CRM-09** — member price — Should.
- **BR-CRM-10** — bonus point — Could.

Requirement tersebut tercantum langsung pada BRD. fileciteturn37file0L11-L49

PRD-06 juga menetapkan bahwa **promotion dan discount rule berasal dari PRD-11**, sedangkan POS menggunakan hasilnya dalam perhitungan transaksi. fileciteturn36file1L183-L205

PRD-04 menyediakan product/category yang menjadi target promotion, dan secara eksplisit menjadikan PRD-11 sebagai consumer dari data tersebut. fileciteturn36file5L640-L665

PRD-02 menyediakan kelompok outlet sebagai target konfigurasi/promosi melalui BR-HQ-06. fileciteturn37file8L675-L692

Dokumen ini **tidak menetapkan** detail yang belum ditentukan BRD, seperti:

- formula discount tertentu,
- priority antar promo,
- struktur rule engine,
- jenis usage limit secara spesifik,
- formula budget consumption,
- format voucher code,
- schema PostgreSQL,
- endpoint Laravel,
- component Next.js,
- mekanisme caching,
- algoritma promotion evaluation.

Detail tersebut harus dikunci pada SRS/FRD/technical design setelah business rule yang belum ditentukan mendapat keputusan.

**Sumber utama:** BRD Sistem POS Multicabang Terpadu v3.0 Corporate.
