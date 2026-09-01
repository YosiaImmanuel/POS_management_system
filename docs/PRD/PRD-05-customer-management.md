# PRD - Unified Multibranch POS Platform - Modul Customer Management

# [PRD-005] - Customer Management

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Customer Management | HQ / Central Administrator, Customer Service / CRM User, Outlet Manager, Business Owner / Franchise Owner | Web | P0 / Must Have — Phase 1 Core POS & HQ | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner |
| Approver | Project Manager |
| Contributor | Business Analyst, UI/UX Designer, Frontend Developer, Backend Developer, QA Engineer |
| Informed | Stakeholder, Head of Operations, Marketing / CRM, Legal / DPO, Finance |

---

# Background Context

Customer Management merupakan modul untuk mengelola data pelanggan secara terpusat, mencatat persetujuan komunikasi, serta menyediakan riwayat transaksi pelanggan lintas outlet.

BRD menetapkan bahwa domain Pelanggan, Promosi, dan Loyalitas memiliki nilai bisnis berupa pengelolaan pelanggan dan promosi secara terpusat dengan biaya promosi yang terkendali serta penggunaan data pelanggan yang sah menurut kebijakan privasi.

**Referensi BRD: Domain 9.6 — Pelanggan, Promosi, dan Loyalitas.**

BRD secara eksplisit mewajibkan bisnis untuk:
- menyimpan profil pelanggan beserta atribut yang disetujui;
- mencatat dan memperbarui persetujuan komunikasi pelanggan;
- melihat riwayat transaksi pelanggan lintas outlet.

**Referensi BRD: BR-CRM-01, BR-CRM-02, BR-CRM-03.**

BRD juga menyatakan bahwa data pribadi pelanggan hanya boleh diproses untuk tujuan yang telah diberitahukan dan disetujui oleh pemiliknya.

**Referensi BRD: BRU-18.**

Untuk komunikasi pelanggan, persetujuan harus tercatat dan dapat ditarik.

**Referensi BRD: BRU-13, BRU-18, REG-01.**

Modul ini menjadi fondasi data pelanggan untuk POS, Promotion & Discount, Loyalty Management, Reporting & Dashboard, serta kebutuhan operasional lain yang membutuhkan konteks pelanggan.

---

# Problem Definition

## Apa problem / job yang dituju?

Bisnis membutuhkan pengelolaan customer profile secara terpusat agar data pelanggan dapat digunakan secara konsisten di seluruh outlet, sekaligus tetap mengikuti kebijakan privasi dan persetujuan komunikasi.

Tanpa pengelolaan terpusat, data pelanggan dan riwayat transaksi dapat terfragmentasi antaroutlet sehingga bisnis sulit memperoleh gambaran hubungan pelanggan secara menyeluruh.

**Referensi BRD: BR-CRM-01, BR-CRM-03, PB-02, PB-08.**

## Siapa yang menghadapi problem ini & seberapa penting?

- HQ / Central Administrator.
- Customer Service / CRM User.
- Outlet Manager.
- Business Owner / Franchise Owner.
- Tim yang membutuhkan data pelanggan untuk transaksi, promosi, loyalitas, dan reporting.

Modul ini merupakan **P0 / Must Have** karena BR-CRM-01, BR-CRM-02, dan BR-CRM-03 berstatus **Must**.

## Bagaimana mereka menyelesaikannya hari ini?

BRD tidak menjelaskan proses sistem lama secara rinci. Karena itu PRD ini tidak mengasumsikan aplikasi atau workflow existing tertentu.

Target sistem adalah menyediakan customer profile terpusat, consent management, dan customer transaction history lintas outlet.

---

# Jobs To Be Done

- Sebagai bisnis, saya ingin menyimpan profil pelanggan beserta atribut yang disetujui agar data pelanggan dapat dikelola secara terpusat.
  - **Referensi BRD: BR-CRM-01.**

- Sebagai bisnis, saya ingin mencatat persetujuan komunikasi pelanggan agar komunikasi hanya dilakukan sesuai persetujuan.
  - **Referensi BRD: BR-CRM-02.**

- Sebagai bisnis, saya ingin memperbarui persetujuan komunikasi pelanggan agar status consent selalu mengikuti keputusan pelanggan.
  - **Referensi BRD: BR-CRM-02.**

- Sebagai bisnis, saya ingin melihat riwayat transaksi pelanggan lintas outlet agar aktivitas pelanggan dapat dipahami secara menyeluruh.
  - **Referensi BRD: BR-CRM-03.**

- Sebagai bisnis, saya ingin memproses data pribadi pelanggan hanya untuk tujuan yang telah diberitahukan dan disetujui.
  - **Referensi BRD: BRU-18.**

- Sebagai bisnis, saya ingin komunikasi kepada pelanggan hanya dilakukan berdasarkan consent yang tercatat.
  - **Referensi BRD: BRU-13.**

---

# Scope of Work

## 1. Customer Profile Management

- Create customer profile.
- View customer profile.
- Update customer profile.
- Menyimpan atribut pelanggan yang disetujui.
- Menampilkan status data pelanggan.
- Menjaga data pelanggan sesuai scope akses pengguna.

**Referensi BRD: BR-CRM-01, BRU-12, BRU-18.**

### Catatan

BRD tidak menetapkan daftar field customer profile secara lengkap. Karena itu, PRD tidak mengunci nama field tambahan seperti tanggal lahir, alamat, gender, atau nomor telepon sebagai requirement wajib kecuali atribut tersebut telah disetujui dalam kebijakan bisnis.

Field final ditentukan pada SRS/FRD dan kebijakan data/privacy.

---

## 2. Customer Search & Lookup

- Mencari customer profile.
- Membuka detail customer.
- Menemukan customer berdasarkan identifier yang tersedia pada profile.
- Menampilkan data sesuai organization / access scope.

**Referensi BRD: BR-CRM-01, BRU-12.**

Catatan: BRD menetapkan kebutuhan penyimpanan dan akses data pelanggan, tetapi tidak menetapkan algoritma atau field pencarian tertentu. Detail pencarian ditentukan pada SRS/FRD.

---

## 3. Communication Consent Management

- Mencatat persetujuan komunikasi pelanggan.
- Memperbarui persetujuan komunikasi.
- Menampilkan status consent.
- Menyimpan perubahan consent.
- Menyediakan mekanisme agar consent dapat ditarik.

**Referensi BRD: BR-CRM-02, BRU-13, BRU-18, REG-01.**

Consent harus menjadi data yang dapat ditelusuri sehingga sistem dapat membedakan pelanggan yang menyetujui dan tidak menyetujui komunikasi tertentu.

---

## 4. Customer Transaction History

- Melihat riwayat transaksi customer.
- Menampilkan transaksi lintas outlet.
- Menyediakan konteks outlet pada riwayat transaksi.
- Menampilkan data transaksi sesuai hak akses pengguna.

**Referensi BRD: BR-CRM-03, BRU-12.**

### Batasan

Modul ini tidak menjadi sumber utama proses transaksi. Data transaksi berasal dari **PRD-06 POS & Order Management** dan ditampilkan pada Customer Management sebagai customer history.

---

## 5. Customer Membership Reference

BRD menetapkan bahwa bisnis dapat mengelola keanggotaan dan tingkatan pelanggan.

Namun, requirement ini berstatus **Should** dan pengelolaan loyalty memiliki modul terpisah.

Karena itu PRD-05 hanya menyediakan kebutuhan integrasi / referensi customer terhadap membership dan tidak mengambil alih pengelolaan program loyalty.

**Referensi BRD: BR-CRM-04.**

Detail membership, tier, point earning, point redemption, expiry, dan pembatalan poin akan dibahas pada **PRD-12 Loyalty Management**.

---

## 6. Customer Data Privacy

- Data pelanggan hanya diproses untuk tujuan yang telah diberitahukan dan disetujui.
- Akses data mengikuti role dan organization scope.
- Data komunikasi mengikuti consent yang tercatat.
- Permintaan terkait hak subjek data harus dapat dilayani sesuai kebijakan dan regulasi yang berlaku.

**Referensi BRD: BRU-18, NBR-07, REG-01.**

BRD menyebutkan bahwa persetujuan pemrosesan data pelanggan harus tercatat dan dapat ditarik, serta hak subjek data atas akses, koreksi, dan penghapusan harus dapat dilayani.

**Referensi BRD: REG-01.**

---

# Out of Scope

- Product, category, SKU, barcode, variant, dan catalog.
  - Dibahas pada **PRD-04 Product & Catalog Management**.

- POS checkout dan order creation.
  - Dibahas pada **PRD-06 POS & Order Management**.

- Payment processing.
  - Dibahas pada **PRD-07 Payment Management**.

- Membership / loyalty program secara penuh.
  - Dibahas pada **PRD-12 Loyalty Management**.
  - BR-CRM-04, BR-CRM-13, dan BR-CRM-14.

- Promotion engine, discount, voucher, bundling, happy hour, dan promo rules.
  - Dibahas pada **PRD-11 Promotion & Discount**.
  - BR-CRM-05 s.d. BR-CRM-12.

- Customer segmentation engine.
  - BR-CRM-15 berstatus **Could** dan akan dibahas sesuai scope **PRD-11 Promotion & Discount** / kebutuhan CRM lanjutan, bukan sebagai core Customer Profile Management.

- Finance/accounting customer posting.
  - Dibahas pada **PRD-15 Finance & Reconciliation**.

- Audit trail platform secara keseluruhan.
  - Dibahas pada **PRD-16 Approval & Audit**.

- User, role, permission, dan organization scope definition.
  - Dibahas pada **PRD-03 User, Role & Permission**.
  - PRD-05 hanya menerapkan access scope tersebut.

---

# Spesifikasi Field

## Customer Profile

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Customer Identifier | Identifier | Harus dapat membedakan customer | Ya | Bentuk identifier final tidak ditentukan BRD | BR-CRM-01 |
| Customer Attributes | Data sesuai kebijakan | Hanya atribut yang disetujui | Kondisional | Daftar final ditentukan SRS/FRD | BR-CRM-01 |
| Organization Scope | Reference | Mengikuti scope akses organisasi | Ya | Bukan field yang ditentukan customer; merupakan access context | BRU-12 |
| Status | State | Status customer mengikuti kebijakan bisnis | Ya | Enum final TBD | BR-CRM-01 |

### Catatan

BRD hanya menetapkan bahwa customer profile beserta atribut yang disetujui harus dapat disimpan. BRD tidak menetapkan field teknis lengkap. Karena itu daftar field di atas tidak boleh dianggap sebagai keputusan final database.

---

## Communication Consent

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Customer | Reference | Harus mengacu customer profile | Ya | Consent milik customer | BR-CRM-02 |
| Consent Status | Boolean / State | Menunjukkan consent diberikan atau tidak | Ya | Detail state TBD | BR-CRM-02 |
| Consent Purpose | Reference / Enum | Tujuan komunikasi harus dapat dibedakan | Ya | Daftar tujuan final TBD | BRU-18 |
| Consent Updated At | DateTime | Mencatat perubahan consent | Ya | Untuk traceability | BR-CRM-02 |
| Withdrawal Status | State | Consent dapat ditarik | Kondisional | Mekanisme detail TBD | REG-01 |

### Catatan

BRD tidak menetapkan format database consent maupun daftar channel komunikasi. Detail tersebut ditentukan pada SRS/FRD berdasarkan kebijakan Legal/DPO.

---

## Customer Transaction History

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Customer | Reference | Mengacu customer profile | Ya | Relasi ke customer | BR-CRM-03 |
| Transaction | Reference | Mengacu transaksi | Ya | Sumber data dari POS | BR-CRM-03 |
| Outlet | Reference | Outlet tempat transaksi | Ya | Harus dapat dibedakan lintas outlet | BR-CRM-03 |
| Transaction Date | DateTime | Mengikuti transaksi | Ya | Detail business date ditentukan pada POS | BR-CRM-03 |
| Transaction Summary | Derived Data | Ringkasan transaksi | Ya | Detail field mengikuti PRD-06 | BR-CRM-03 |

---

# State Customer & Consent

| Komponen / State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Customer Active | Profile dapat digunakan | Customer dapat ditemukan dan digunakan sesuai policy | View / Update | BR-CRM-01 |
| Customer Inactive | Profile tidak aktif | Penggunaan customer mengikuti policy | Reactivate / View | BR-CRM-01 |
| Consent Granted | Customer memberikan consent | Komunikasi untuk tujuan tersebut diperbolehkan sesuai policy | Update / Withdraw | BR-CRM-02, BRU-13 |
| Consent Not Granted | Consent tidak diberikan | Komunikasi untuk tujuan tersebut tidak boleh dilakukan | Request Consent | BR-CRM-02, BRU-13 |
| Consent Withdrawn | Consent ditarik | Komunikasi untuk tujuan tersebut harus dihentikan sesuai policy | View / Re-consent | REG-01 |
| Transaction History Available | Customer memiliki transaksi | Riwayat lintas outlet dapat ditampilkan sesuai access scope | View | BR-CRM-03 |
| Transaction History Empty | Tidak ada transaksi terkait | Menampilkan empty state | View | BR-CRM-03 |

---

# Forecasted Impact Metrics

BRD tidak menetapkan KPI numerik khusus untuk modul Customer Management. Karena itu PRD ini tidak membuat target numerik baru.

Indikator keberhasilan yang dapat diturunkan dari requirement:

- Customer profile dapat disimpan beserta atribut yang disetujui.
  - **Referensi BRD: BR-CRM-01.**

- Consent komunikasi dapat dicatat dan diperbarui.
  - **Referensi BRD: BR-CRM-02.**

- Riwayat transaksi customer dapat dilihat lintas outlet.
  - **Referensi BRD: BR-CRM-03.**

- Data pelanggan diproses sesuai consent dan kebijakan privasi.
  - **Referensi BRD: BRU-13, BRU-18, NBR-07, REG-01.**

- Akses data customer mengikuti role dan organization scope.
  - **Referensi BRD: BRU-12.**

---

# User Flow

### Alur Create Customer

1. User membuka Customer Management.
2. User memilih Create Customer.
3. User memasukkan atribut customer yang diperbolehkan.
4. Sistem melakukan validasi.
5. Sistem menyimpan customer profile.
6. Customer profile dapat digunakan oleh modul yang membutuhkan data customer.

**Referensi BRD: BR-CRM-01.**

Flow:

```text
Customer Management
        ↓
Create Customer
        ↓
Input Approved Attributes
        ↓
Validation
        ↓
Save Customer
        ↓
Customer Profile
```

---

### Alur Update Customer Profile

1. User mencari customer.
2. User membuka customer profile.
3. User memilih Edit.
4. User mengubah atribut yang diperbolehkan.
5. Sistem melakukan validasi.
6. Sistem menyimpan perubahan.
7. Customer profile diperbarui.

**Referensi BRD: BR-CRM-01.**

Flow:

```text
Customer Search
      ↓
Customer Detail
      ↓
Edit
      ↓
Update Approved Attributes
      ↓
Validation
      ↓
Save
      ↓
Updated Profile
```

---

### Alur Communication Consent

1. User membuka customer profile.
2. User membuka bagian Communication Consent.
3. Sistem menampilkan status consent.
4. User memperbarui consent sesuai keputusan customer.
5. Sistem menyimpan perubahan consent.
6. Status consent terbaru menjadi acuan komunikasi.

**Referensi BRD: BR-CRM-02, BRU-13, BRU-18.**

Flow:

```text
Customer Profile
      ↓
Communication Consent
      ↓
View Current Status
      ↓
Update Consent
      ↓
Save
      ↓
Current Consent State
```

---

### Alur Melihat Riwayat Transaksi Lintas Outlet

1. User mencari customer.
2. User membuka customer profile.
3. User memilih Transaction History.
4. Sistem mengambil transaksi customer dari sumber transaksi.
5. Sistem menampilkan riwayat berdasarkan outlet.
6. Sistem menerapkan access scope user.
7. User dapat melihat transaksi yang diizinkan.

**Referensi BRD: BR-CRM-03, BRU-12.**

Flow:

```text
Customer Profile
      ↓
Transaction History
      ↓
Load Transactions
      ↓
Apply Access Scope
      ↓
Group / Display by Outlet
      ↓
Transaction History
```

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

- Customer List.
- Customer Search.
- Customer Detail.
- Create Customer.
- Edit Customer.
- Customer Attributes.
- Communication Consent.
- Consent History / Status.
- Customer Transaction History.
- Transaction by Outlet.
- Empty State.
- Validation State.
- Error State.
- Privacy / Restricted Data State.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai bisnis saya ingin menyimpan profil pelanggan beserta atribut yang disetujui. | - Customer profile dapat dibuat.<br>- Hanya atribut yang diizinkan yang disimpan.<br>- Data dapat dilihat sesuai access scope. | TBD | High — BR-CRM-01 |
| Sebagai bisnis saya ingin memperbarui profil pelanggan. | - Profile dapat diedit.<br>- Perubahan hanya dilakukan pada atribut yang diizinkan.<br>- Data terbaru tersimpan. | TBD | High — BR-CRM-01 |
| Sebagai bisnis saya ingin mencatat consent komunikasi pelanggan. | - Consent dapat dicatat.<br>- Status consent dapat dilihat.<br>- Consent dikaitkan dengan customer dan tujuan yang sesuai. | TBD | High — BR-CRM-02 |
| Sebagai bisnis saya ingin memperbarui consent komunikasi pelanggan. | - Status consent dapat diperbarui.<br>- Perubahan consent tersimpan.<br>- Status terbaru menjadi acuan komunikasi. | TBD | High — BR-CRM-02 |
| Sebagai bisnis saya ingin melihat riwayat transaksi customer lintas outlet. | - Riwayat transaksi dapat dilihat.<br>- Outlet transaksi dapat diidentifikasi.<br>- Data mengikuti access scope user. | TBD | High — BR-CRM-03 |
| Sebagai bisnis saya ingin data pribadi customer hanya diproses untuk tujuan yang disetujui. | - Data tidak digunakan di luar tujuan yang diizinkan.<br>- Consent dapat ditarik.<br>- Sistem mempertahankan status consent terbaru. | TBD | High — BRU-18, REG-01 |
| Sebagai bisnis saya ingin komunikasi hanya dilakukan berdasarkan consent. | - Customer tanpa consent tidak dianggap eligible untuk komunikasi yang memerlukan consent.<br>- Status consent dapat diverifikasi. | TBD | High — BRU-13 |
| Sebagai bisnis saya ingin customer data mengikuti access scope. | - User hanya melihat customer data sesuai role/scope.<br>- Data lintas organization tidak terbuka tanpa hak akses. | TBD | High — BRU-12 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Customer Created | "Data pelanggan berhasil disimpan." | Toast |
| Customer Updated | "Data pelanggan berhasil diperbarui." | Toast |
| Consent Granted | "Persetujuan komunikasi berhasil disimpan." | Success |
| Consent Updated | "Persetujuan komunikasi berhasil diperbarui." | Success |
| Consent Withdrawn | "Persetujuan komunikasi telah ditarik." | Warning |
| Customer Not Found | "Pelanggan tidak ditemukan." | Empty / Error |
| No Transaction History | "Belum ada riwayat transaksi untuk pelanggan ini." | Empty state |
| Restricted Customer Data | "Anda tidak memiliki akses untuk melihat data pelanggan ini." | 403 / Scope |
| Invalid Customer Data | "Periksa kembali data pelanggan yang Anda masukkan." | Validation |
| Consent Required | "Persetujuan pelanggan diperlukan untuk proses ini." | Privacy |
| Customer Search Empty | "Tidak ada pelanggan yang sesuai dengan pencarian." | Empty state |

---

# Dependency

## Dependency dari PRD-05

- **PRD-01 Authentication & Access**
  - Menyediakan authentication dan access control dasar.
  - Customer data tidak boleh diakses tanpa authentication sesuai policy.
  - **Referensi BRD: BR-OPS-01, BRU-12.**

- **PRD-03 User, Role & Permission**
  - Menentukan role, permission, dan organization scope yang digunakan ketika mengakses customer data.
  - **Referensi BRD: BRU-12, BR-HQ-12.**

- **PRD-02 Organization & Outlet Management**
  - Menyediakan organization, brand, region, dan outlet context untuk riwayat transaksi lintas outlet.
  - **Referensi BRD: BR-CRM-03, BRU-12.**

## Modul yang bergantung pada PRD-05

- **PRD-06 POS & Order Management**
  - Menggunakan customer profile ketika transaksi dikaitkan dengan customer.
  - Menghasilkan data transaksi yang menjadi customer transaction history.

- **PRD-11 Promotion & Discount**
  - Dapat menggunakan customer context untuk kebutuhan promo yang terkait pelanggan.
  - BR-CRM-09 menetapkan harga khusus anggota dan BR-CRM-15 menetapkan segmentasi pelanggan sebagai requirement terpisah.

- **PRD-12 Loyalty Management**
  - Menggunakan customer profile sebagai identitas pemilik membership, tier, dan point.
  - BR-CRM-04, BR-CRM-13, BR-CRM-14.

- **PRD-10 Reporting & Dashboard**
  - Menggunakan customer sebagai salah satu dimensi reporting.
  - **Referensi BR-FIN-05.**

- **PRD-16 Approval & Audit**
  - Berkaitan dengan pencatatan aktivitas sensitif yang melibatkan data pelanggan.
  - **Referensi NBR-11.**

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-CRM-01 | Bisnis harus dapat menyimpan profil pelanggan beserta atribut yang disetujui | Background, Customer Profile, Fields, User Flow, Acceptance Criteria |
| BR-CRM-02 | Bisnis harus dapat mencatat dan memperbarui persetujuan komunikasi pelanggan | Consent Management, State, User Flow, Acceptance Criteria |
| BR-CRM-03 | Bisnis harus dapat melihat riwayat transaksi pelanggan lintas outlet | Transaction History, User Flow, Acceptance Criteria |
| BR-CRM-04 | Bisnis dapat mengelola keanggotaan dan tingkatan pelanggan | Dependency / PRD-12; tidak menjadi core implementation PRD-05 |
| BR-CRM-05 s.d. BR-CRM-12 | Promotion engine | Out of Scope / PRD-11 |
| BR-CRM-13 s.d. BR-CRM-14 | Program loyalitas, perolehan/penukaran/expiry/pembatalan poin | Out of Scope / PRD-12 |
| BR-CRM-15 | Segmentasi pelanggan berdasarkan atribut transaksi dan kunjungan yang diizinkan | Out of Scope; prioritas Could |
| BRU-12 | Akses data dan ekspor mengikuti role serta cakupan organisasi yang sama | Access Scope, Acceptance Criteria |
| BRU-13 | Komunikasi kepada pelanggan hanya dilakukan berdasarkan persetujuan yang tercatat | Consent Management, User Flow, Acceptance Criteria |
| BRU-18 | Data pribadi pelanggan hanya diproses untuk tujuan yang telah diberitahukan dan disetujui | Privacy, Consent, Acceptance Criteria |
| NBR-07 | Pengelolaan data pelanggan mengikuti regulasi dan kebijakan perusahaan | Privacy / Compliance |
| REG-01 | Consent harus tercatat dan dapat ditarik; hak akses, koreksi, dan penghapusan data harus dapat dilayani | Privacy / Compliance |
| PB-02 | Standardisasi pusat dan pengelolaan customer/promosi secara terpusat | Background / Problem Definition |
| PB-08 | Pengelolaan pelanggan sebagai bagian dari scope bisnis | Background |
| BR-FIN-05 | Laporan dapat dibandingkan berdasarkan pelanggan | Dependency PRD-10 |

---

# Catatan Penutup

PRD-005 merupakan turunan dari **BRD Sistem POS Multicabang Terpadu**, khususnya requirement pada domain **Pelanggan, Promosi, dan Loyalitas**.

PRD ini menetapkan kebutuhan produk untuk:

- Customer Profile Management.
- Customer Search & Lookup.
- Communication Consent Management.
- Customer Transaction History lintas outlet.
- Customer Data Privacy.
- Reference terhadap Membership / Loyalty.

Requirement utama yang menjadi dasar modul ini adalah:

- **BR-CRM-01 — Must**
- **BR-CRM-02 — Must**
- **BR-CRM-03 — Must**
- **BRU-12**
- **BRU-13**
- **BRU-18**
- **NBR-07**
- **REG-01**

BRD menetapkan BR-CRM-04 sebagai **Should**, sehingga membership/tier tidak dijadikan core requirement PRD-05 dan akan ditangani pada **PRD-12 Loyalty Management**.

PRD ini tidak menetapkan detail teknis seperti:

- PostgreSQL schema.
- Laravel model/controller/service.
- Next.js component structure.
- API endpoint.
- Permission code.
- Encryption implementation.
- Consent database structure final.
- Data retention implementation.
- Customer segmentation algorithm.

Detail tersebut ditentukan pada SRS/FRD, solution architecture, API contract, data model, privacy policy, dan dokumen teknis implementasi.

**Sumber utama:** BRD Sistem POS Multicabang Terpadu v3.0 Corporate, terutama BR-CRM-01 s.d. BR-CRM-04, BRU-12, BRU-13, BRU-18, NBR-07, REG-01, PB-02, PB-08, dan BR-FIN-05.
