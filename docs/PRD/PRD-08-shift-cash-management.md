# PRD - Unified Multibranch POS Platform - Modul Shift & Cash Management

# [PRD-008] - Shift & Cash Management

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Shift & Cash Management | Cashier, Outlet Manager, Finance User, Internal Audit | Web / POS | P0 / Must Have | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner |
| Approver | Head of Operations / Project Manager |
| Contributor | Business Analyst, UI/UX Designer, Frontend Developer, Backend Developer, QA Engineer |
| Informed | Head of Finance, Internal Audit, Stakeholder |

---

# Background Context

Shift & Cash Management merupakan modul yang mengatur siklus kerja kasir dalam satu shift serta pencatatan pergerakan kas di outlet.

BRD secara eksplisit menetapkan bahwa kasir harus dapat menjalankan proses **buka shift, tutup shift, serta pencatatan kas masuk dan kas keluar**.

**Referensi BRD: BR-POS-27.**

Modul ini juga berkaitan dengan tujuan bisnis untuk mengurangi pekerjaan manual, selisih data, dan aktivitas berisiko yang tidak terpantau.

**Referensi BRD: OBJ-05, PB-05.**

Aktivitas sensitif seperti **cash payout** harus memiliki alasan dan persetujuan sesuai kewenangan role serta muncul pada exception report.

**Referensi BRD: BR-POS-25, BR-POS-26, BRU-08.**

Shift dan cash juga harus menggunakan konteks outlet, register, cashier, dan business date yang konsisten dengan transaksi POS.

**Referensi BRD: BRU-01, BRU-11, BRU-12.**

Dokumen ini menjadi acuan pengembangan modul Shift & Cash Management dan menjadi boundary antara operasional shift/cash dengan modul POS, Payment, Finance, Approval & Audit, serta Offline & Synchronization.

---

# Problem Definition

## Apa problem / job yang dituju?

Bisnis membutuhkan mekanisme yang terstruktur untuk membuka dan menutup shift kasir serta mencatat seluruh pergerakan kas sehingga aktivitas kas dapat ditelusuri dan tidak bergantung pada pencatatan manual.

BRD mengidentifikasi kebutuhan untuk mengurangi pekerjaan manual, selisih data, dan aktivitas berisiko yang tidak terpantau.

**Referensi BRD: OBJ-05, PB-05.**

## Siapa yang menghadapi problem ini & seberapa penting?

- Cashier.
- Outlet Manager.
- Finance User.
- Internal Audit.

Modul ini merupakan **P0 / Must Have** karena BR-POS-27 berstatus **Must**.

## Bagaimana mereka menyelesaikannya hari ini?

BRD mengidentifikasi pekerjaan manual dan selisih data sebagai bagian dari problem bisnis. PRD ini tidak mengasumsikan bentuk proses manual spesifik yang tidak disebutkan dalam BRD.

Target sistem adalah menyediakan alur shift dan cash movement yang terstruktur, memiliki konteks pengguna/outlet/register/business date, serta dapat ditelusuri.

---

# Jobs To Be Done

- Sebagai Cashier, saya ingin membuka shift agar saya dapat mulai menjalankan aktivitas kas pada register.
  - **Referensi BRD: BR-POS-27.**

- Sebagai Cashier, saya ingin mencatat kas masuk agar setiap penambahan kas dapat ditelusuri.
  - **Referensi BRD: BR-POS-27.**

- Sebagai Cashier, saya ingin mencatat kas keluar agar setiap pengurangan kas dapat ditelusuri.
  - **Referensi BRD: BR-POS-27.**

- Sebagai Cashier, saya ingin menutup shift agar aktivitas kas pada shift tersebut dapat diselesaikan.
  - **Referensi BRD: BR-POS-27.**

- Sebagai Outlet Manager, saya ingin melihat status shift dan cash movement agar aktivitas kas outlet dapat dipantau.

- Sebagai Finance, saya ingin data cash movement memiliki konteks yang jelas agar dapat digunakan dalam proses rekonsiliasi.
  - **Referensi BR-FIN-13 sebagai kebutuhan traceability finance.**

- Sebagai bisnis, saya ingin cash payout tercatat sebagai aktivitas sensitif dengan alasan dan approval sesuai kewenangan.
  - **Referensi BR-POS-25, BR-POS-26, BRU-08.**

---

# Scope of Work

## 1. Shift Opening

Sistem harus mendukung proses buka shift kasir.

Informasi shift harus memiliki konteks minimal:

- Outlet.
- Register.
- Cashier.
- Business date.
- Waktu mulai shift.
- Status shift.

**Referensi BRD: BR-POS-27, BRU-01, BRU-11.**

### Flow

```text
Login
 ↓
Select Outlet / Register
 ↓
Open Shift
 ↓
Shift Active
 ↓
POS Operation
```

Detail field seperti nominal opening cash tidak ditentukan secara eksplisit dalam BRD dan harus dikunci pada SRS/FRD.

---

## 2. Active Shift

Setelah shift dibuka, sistem harus dapat mengetahui bahwa cashier memiliki shift aktif.

Shift aktif menjadi konteks operasional bagi transaksi kas yang dilakukan cashier pada register tersebut.

Hubungan data:

```text
Organization
 ↓
Outlet
 ↓
Register
 ↓
Shift
 ↓
Cashier
 ↓
Cash Movement / POS Transaction
```

**Referensi BRD: BR-POS-27, BRU-01, BRU-12.**

---

## 3. Cash In

Sistem harus mendukung pencatatan kas masuk.

Contoh kategori cash movement dapat berupa:

- Cash In.

Jenis kategori yang lebih detail tidak ditentukan dalam BRD dan harus dikonfirmasi pada SRS/FRD.

Setiap cash movement harus memiliki:

- Shift.
- Outlet.
- Register.
- Actor.
- Waktu.
- Nilai.
- Keterangan/alasan bila diperlukan.

**Referensi BRD: BR-POS-27, BRU-08, BRU-12.**

---

## 4. Cash Out

Sistem harus mendukung pencatatan kas keluar.

**Referensi BRD: BR-POS-27.**

Cash out harus dibedakan dari payment customer karena keduanya memiliki tujuan bisnis berbeda:

```text
Customer Payment
      ↓
Payment Management
      ↓
Cash Payment

Cash Out / Cash Payout
      ↓
Shift & Cash Management
```

Untuk aktivitas yang tergolong sensitif seperti **cash payout**, sistem harus meminta alasan dan approval sesuai kewenangan role.

**Referensi BRD: BR-POS-25, BR-POS-26, BRU-08.**

---

## 5. Cash Movement History

Sistem harus menyediakan histori cash movement dalam konteks shift.

Minimum informasi yang perlu dapat ditelusuri:

- Movement ID.
- Shift.
- Outlet.
- Register.
- Actor.
- Movement type.
- Amount.
- Timestamp.
- Reason/notes bila diperlukan.
- Approval reference bila diperlukan.

**Referensi BRD: BR-POS-27, BRU-08.**

---

## 6. Shift Closing

Sistem harus mendukung proses tutup shift.

**Referensi BRD: BR-POS-27.**

Tutup shift harus mengubah status shift sehingga shift tidak lagi dapat digunakan sebagai shift aktif.

Flow:

```text
Active Shift
 ↓
Request Close Shift
 ↓
Validate Closing
 ↓
Record Closing
 ↓
Shift Closed
```

Detail mekanisme perhitungan expected cash vs actual cash tidak ditentukan secara eksplisit pada BRD, sehingga tidak dipaksakan sebagai requirement final dalam PRD ini.

---

## 7. Shift Status

Minimum state yang dibutuhkan untuk lifecycle shift:

| State | Kondisi / Data | Perilaku | Aksi |
| :---- | :---- | :---- | :---- |
| Not Open | Belum ada shift aktif | Tidak dapat menggunakan shift tersebut | Open Shift |
| Open | Shift berhasil dibuka | Shift aktif | Operate / Cash Movement |
| Closing | Proses tutup sedang dilakukan | Validasi closing | Confirm / Cancel |
| Closed | Shift sudah ditutup | Tidak dapat melakukan transaksi baru pada shift | View |
| Exception | Terdapat kondisi yang membutuhkan penanganan | Shift dapat ditandai untuk review | Investigate |

Catatan:

State **Closing** dan **Exception** merupakan turunan lifecycle operasional dan harus divalidasi pada SRS/FRD karena BRD hanya menyatakan kebutuhan buka/tutup shift dan cash movement.

---

## 8. Cash Movement Validation

Sistem harus menjaga agar cash movement memiliki konteks shift yang valid.

Aturan minimum:

- Cash movement harus mengacu shift.
- Shift harus terkait outlet dan register.
- Actor harus dapat diidentifikasi.
- Nilai cash movement harus tersimpan.
- Cash movement tidak boleh kehilangan referensi konteks.

**Referensi BRD: BR-POS-27, BRU-01.**

---

## 9. Sensitive Cash Payout

Cash payout merupakan aktivitas sensitif.

Sistem harus:

- Meminta alasan.
- Mengidentifikasi actor.
- Mengidentifikasi waktu.
- Mencatat nilai.
- Mengikuti approval sesuai kewenangan role.
- Memungkinkan aktivitas masuk ke exception report.

**Referensi BRD: BR-POS-25, BR-POS-26, BRU-08.**

Detail approval workflow berada pada **PRD-16 Approval & Audit**.

---

## 10. Business Date

Shift harus memiliki business date.

Business date dapat berbeda dari tanggal kalender.

**Referensi BRD: BRU-11.**

Contoh:

```text
Calendar Date : 2026-08-10 01:00
Business Date : 2026-08-09
```

Contoh tersebut hanya ilustrasi. Aturan pergantian business date final harus ditentukan pada konfigurasi bisnis dan SRS/FRD.

---

## 11. Outlet & Register Context

Shift harus terkait dengan outlet dan register.

Sistem tidak boleh menganggap shift sebagai data global tanpa konteks outlet/register.

**Referensi BRD: BRU-01.**

Register dan perangkat fisik yang terdaftar merupakan domain **PRD-19 Device Management**.

PRD-08 hanya menggunakan register sebagai konteks shift.

---

## 12. Cash Traceability

Data cash harus dapat ditelusuri berdasarkan:

```text
Organization
 ↓
Outlet
 ↓
Register
 ↓
Business Date
 ↓
Shift
 ↓
Cashier
 ↓
Cash Movement
```

Hubungan ini penting untuk kebutuhan operasional, audit, dan finance.

**Referensi BRD: BRU-01, BRU-08, BR-FIN-13.**

---

# Out of Scope

- Order creation dan order lifecycle.
  - **PRD-06 POS & Order Management.**

- Payment processing.
  - **PRD-07 Payment Management.**

- Product, price, catalog.
  - **PRD-04 Product & Catalog Management.**

- Customer profile.
  - **PRD-05 Customer Management.**

- Inventory movement.
  - **PRD-09 Inventory Management.**

- Reporting/dashboard secara penuh.
  - **PRD-10 Reporting & Dashboard.**

- Promotion dan discount.
  - **PRD-11 Promotion & Discount.**

- Loyalty.
  - **PRD-12 Loyalty Management.**

- F&B operations.
  - **PRD-13 F&B Operations.**

- Purchasing/supplier.
  - **PRD-14 Purchasing & Supplier.**

- Accounting posting dan reconciliation secara penuh.
  - **PRD-15 Finance & Reconciliation.**

- Approval workflow dan audit trail platform.
  - **PRD-16 Approval & Audit.**

- Offline transaction synchronization.
  - **PRD-17 Offline & Synchronization.**

- External payment integration.
  - **PRD-18 Integration Management.**

- Register/device management.
  - **PRD-19 Device Management.**

- Monitoring dan support.
  - **PRD-20 Monitoring & Support.**

---

# Spesifikasi Field

## Shift Header

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Shift ID | Identifier | Unik | Ya | Identitas shift | BRU-01 |
| Outlet | Reference | Harus mengacu outlet | Ya | Konteks operasional | BRU-01 |
| Register | Reference | Harus mengacu register | Ya | Register transaksi | BRU-01 |
| Cashier | Reference | User yang menjalankan shift | Ya | Actor | BRU-01 |
| Business Date | Date | Mengikuti business date outlet | Ya | Dapat berbeda dari kalender | BRU-11 |
| Opened At | DateTime | Waktu shift dibuka | Ya | Timestamp | BRU-01 |
| Closed At | DateTime | Waktu shift ditutup | Kondisional | Diisi ketika closed | BR-POS-27 |
| Status | Enum | Not Open / Open / Closing / Closed / Exception | Ya | Lifecycle shift | BR-POS-27 |
| Opening Cash | Numeric | Detail final TBD | Kondisional | Tidak ditentukan eksplisit BRD | TBD |
| Closing Cash | Numeric | Detail final TBD | Kondisional | Tidak ditentukan eksplisit BRD | TBD |
| Notes | Text | Keterangan tambahan | Tidak | Untuk konteks operasional | TBD |

---

## Cash Movement

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Movement ID | Identifier | Unik | Ya | Identitas movement | BRU-01 |
| Shift | Reference | Harus mengacu shift aktif/valid | Ya | Context | BR-POS-27 |
| Outlet | Reference | Mengikuti shift | Ya | Context | BRU-01 |
| Register | Reference | Mengikuti shift | Ya | Context | BRU-01 |
| Actor | Reference | User harus teridentifikasi | Ya | Pelaku | BRU-08 |
| Movement Type | Enum | Cash In / Cash Out | Ya | Jenis pergerakan | BR-POS-27 |
| Amount | Numeric | Nilai > 0 | Ya | Nilai cash movement | BR-POS-27 |
| Reason | Text | Wajib untuk aktivitas yang membutuhkan alasan | Kondisional | Terutama cash payout | BR-POS-25 |
| Approval Reference | Reference | Wajib jika memerlukan approval | Kondisional | Dikelola PRD-16 | BR-POS-25 |
| Occurred At | DateTime | Timestamp movement | Ya | Traceability | BRU-08 |
| Notes | Text | Keterangan tambahan | Tidak | Operational note | TBD |

---

# Cash Movement State

| Komponen / State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Draft | Data movement sedang dibuat | Belum memengaruhi final record | Edit / Cancel | Derived |
| Pending Approval | Movement membutuhkan approval | Tidak boleh difinalisasi sebelum approval | Approve / Reject | BR-POS-25 |
| Posted | Movement berhasil dicatat | Masuk histori cash movement | View | BR-POS-27 |
| Rejected | Approval ditolak | Tidak dicatat sebagai movement final | View | BR-POS-25 |
| Cancelled | Input dibatalkan | Tidak menjadi movement final | View | Derived |

Catatan:

State teknis di atas merupakan turunan kebutuhan bisnis. BRD tidak menetapkan enum state cash movement secara eksplisit.

---

# Cash Calculation Reference

Sistem harus menyediakan data yang memungkinkan perhitungan posisi kas dalam shift.

Secara konseptual:

```text
Opening Cash
    +
Cash In
    +
Cash Payment
    -
Cash Out
    -
Cash Refund / Cash Adjustment
    =
Expected Cash
```

Catatan penting:

BRD yang tersedia secara eksplisit menetapkan **buka/tutup shift dan pencatatan cash in/cash out**, tetapi tidak menetapkan formula final expected cash, aturan cash refund, atau mekanisme cash variance secara rinci.

Karena itu formula di atas adalah **conceptual model**, bukan acceptance criteria final.

Detail final harus ditetapkan pada SRS/FRD setelah business rule finance disepakati.

---

# Forecasted Impact Metrics

## KPI-05 — Kontrol Transaksi Sensitif

Target:

- **100%** refund, void, diskon override, cash payout, dan adjustment memiliki actor, alasan, dan approval.

PRD-08 berkontribusi khusus pada bagian **cash payout** dan cash movement yang termasuk aktivitas sensitif.

**Referensi BRD: KPI-05, BR-POS-25, BR-POS-26, BRU-08.**

## KPI-02 — Waktu Rekonsiliasi Harian

Target:

- Maksimal **4 jam kerja setelah business day ditutup**.

PRD-08 menyediakan konteks shift/business date/cash movement yang dapat digunakan oleh proses rekonsiliasi.

Rekonsiliasi penuh tetap berada pada **PRD-15 Finance & Reconciliation**.

**Referensi BRD: KPI-02.**

PRD-08 tidak membuat KPI baru di luar BRD.

---

# User Flow

## Alur Open Shift

1. Cashier login.
2. Cashier memilih outlet/register sesuai akses.
3. Cashier memilih Open Shift.
4. Sistem memvalidasi apakah terdapat shift aktif yang konflik.
5. Sistem membuat shift.
6. Shift menjadi Active/Open.
7. Cashier dapat menjalankan aktivitas POS.

Flow:

```text
Login
 ↓
Outlet / Register
 ↓
Open Shift
 ↓
Validate
 ↓
Create Shift
 ↓
Shift Open
 ↓
POS Operation
```

**Referensi BRD: BR-POS-27, BRU-01, BRU-12.**

---

## Alur Cash In

1. Cashier membuka fungsi cash movement.
2. Memilih Cash In.
3. Memasukkan nominal.
4. Memasukkan keterangan jika diperlukan.
5. Sistem memvalidasi shift.
6. Sistem menyimpan cash movement.
7. Movement masuk ke histori.

Flow:

```text
Active Shift
 ↓
Cash Movement
 ↓
Cash In
 ↓
Input Amount
 ↓
Validate Shift
 ↓
Save Movement
 ↓
Posted
```

**Referensi BRD: BR-POS-27.**

---

## Alur Cash Out

1. Cashier membuka fungsi cash movement.
2. Memilih Cash Out.
3. Memasukkan nominal.
4. Sistem meminta alasan jika aktivitas termasuk sensitive cash payout.
5. Sistem memeriksa permission/approval sesuai kewenangan.
6. Setelah memenuhi aturan, cash movement dicatat.
7. Movement masuk histori dan dapat ditelusuri.

Flow:

```text
Active Shift
 ↓
Cash Movement
 ↓
Cash Out
 ↓
Input Amount
 ↓
Reason
 ↓
Approval Required?
 ↙             ↘
No              Yes
 ↓               ↓
Post          Approval
                 ↓
              Approved
                 ↓
               Post
```

**Referensi BRD: BR-POS-25, BR-POS-27, BRU-08.**

---

## Alur Close Shift

1. Cashier memilih Close Shift.
2. Sistem memvalidasi shift aktif.
3. Sistem memeriksa kondisi closing sesuai business rules.
4. Sistem menyimpan data closing.
5. Shift berubah menjadi Closed.

Flow:

```text
Active Shift
 ↓
Close Shift
 ↓
Validate
 ↓
Record Closing
 ↓
Shift Closed
```

**Referensi BRD: BR-POS-27.**

Detail rekonsiliasi actual vs expected cash belum ditentukan secara eksplisit dalam BRD dan akan dikunci pada SRS/FRD.

---

## Alur Cash Traceability

```text
Outlet
 ↓
Register
 ↓
Business Date
 ↓
Shift
 ↓
Cashier
 ↓
Cash Movement
 ↓
Payment / Operational Context
 ↓
Finance / Reconciliation
```

**Referensi BRD: BRU-01, BRU-08, BR-FIN-13.**

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

- Shift Status.
- Open Shift.
- Opening Shift Form.
- Active Shift.
- Shift Detail.
- Cash Movement.
- Cash In.
- Cash Out.
- Cash Movement History.
- Cash Payout Reason.
- Approval Required State.
- Approval Pending State.
- Close Shift.
- Closing Summary.
- Shift Closed.
- Shift Exception.
- Validation Error.
- Loading State.
- Empty State.

Catatan:

Tampilan **actual cash, expected cash, dan variance** tidak dikunci sebagai final UI karena BRD tidak memberikan formula dan business rule detail untuk ketiganya.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai Cashier saya ingin membuka shift. | - Open Shift tersedia.<br>- Shift memiliki outlet, register, cashier, dan business date.<br>- Shift menjadi aktif setelah berhasil dibuat. | TBD | High — BR-POS-27, BRU-01 |
| Sebagai Cashier saya ingin mencatat cash in. | - Cash In dapat dibuat pada shift yang valid.<br>- Nominal tercatat.<br>- Actor dan waktu tercatat. | TBD | High — BR-POS-27, BRU-08 |
| Sebagai Cashier saya ingin mencatat cash out. | - Cash Out dapat dibuat pada shift yang valid.<br>- Nominal tercatat.<br>- Actor dan waktu tercatat. | TBD | High — BR-POS-27, BRU-08 |
| Sebagai Cashier saya ingin cash payout mengikuti approval. | - Reason diminta jika diperlukan.<br>- Approval mengikuti kewenangan role.<br>- Aktivitas dapat masuk exception report. | TBD | High — BR-POS-25, BR-POS-26, BRU-08 |
| Sebagai Cashier saya ingin menutup shift. | - Close Shift tersedia untuk shift aktif.<br>- Shift berubah menjadi Closed setelah proses berhasil.<br>- Closed shift tidak dapat digunakan sebagai shift aktif. | TBD | High — BR-POS-27 |
| Sebagai Outlet Manager saya ingin melihat histori cash movement. | - Movement dapat dilihat berdasarkan shift/outlet/register.<br>- Actor, amount, type, dan timestamp tersedia. | TBD | High — BR-POS-27, BRU-08 |
| Sebagai Finance saya ingin cash movement memiliki konteks yang dapat ditelusuri. | - Data dapat dikaitkan dengan outlet, register, business date, shift, dan actor. | TBD | High — BRU-01, BR-FIN-13 |
| Sebagai bisnis saya ingin aktivitas cash sensitif terkontrol. | - Cash payout memiliki actor, alasan, dan approval sesuai aturan. | TBD | High — KPI-05, BR-POS-25 |
| Sebagai sistem saya ingin business date tersimpan pada shift. | - Shift memiliki business date.<br>- Business date dapat berbeda dari calendar date sesuai konfigurasi. | TBD | High — BRU-11 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Open Shift | "Buka shift" | Action |
| Open Shift Success | "Shift berhasil dibuka." | Success |
| Active Shift | "Shift sedang aktif." | Status |
| Shift Already Open | "Masih terdapat shift aktif pada register ini." | Validation |
| Cash In | "Kas masuk" | Action |
| Cash In Success | "Kas masuk berhasil dicatat." | Success |
| Cash Out | "Kas keluar" | Action |
| Cash Out Success | "Kas keluar berhasil dicatat." | Success |
| Cash Payout Reason | "Masukkan alasan kas keluar." | Validation |
| Approval Required | "Transaksi kas ini memerlukan persetujuan." | Approval |
| Approval Pending | "Menunggu persetujuan." | Pending |
| Approval Rejected | "Permintaan kas ditolak." | Error |
| Close Shift | "Tutup shift" | Action |
| Close Shift Success | "Shift berhasil ditutup." | Success |
| No Active Shift | "Tidak ada shift aktif." | Empty State |
| Invalid Shift | "Shift tidak valid atau sudah ditutup." | Error |
| Invalid Amount | "Nominal harus lebih dari 0." | Validation |
| Missing Reason | "Alasan wajib diisi untuk aktivitas ini." | Validation |
| Forbidden | "Anda tidak memiliki hak akses untuk melakukan tindakan ini." | 403 |
| Cash Movement Saved | "Pergerakan kas berhasil dicatat." | Success |

---

# Dependency

## Dependency dari PRD-08

### PRD-01 Authentication & Access

- Authentication.
- Session.
- Access control.

Shift harus mengetahui actor yang sedang menjalankan aktivitas.

**Referensi BRD: BR-OPS-01, BRU-12.**

### PRD-02 Organization & Outlet Management

- Organization.
- Outlet.
- Register context.

Shift harus memiliki konteks outlet/register.

**Referensi BRD: BRU-01.**

### PRD-03 User, Role & Permission

- Cashier role.
- Outlet scope.
- Permission untuk cash operation.
- Sensitive action permission.

**Referensi BRD: BR-OPS-01, BR-OPS-02, BRU-08.**

### PRD-06 POS & Order Management

- Transaction context.
- Cashier.
- Register.
- Business date.
- POS transaction.

PRD-06 secara eksplisit menjadikan shift open/close dan cash movement sebagai dependency ke PRD-08.

**Referensi BRD: BR-POS-27, BRU-01, BRU-11.**

### PRD-07 Payment Management

- Cash payment.
- Payment status.
- Payment reference.

PRD-07 menggunakan PRD-08 untuk konteks cash management.

**Referensi BRD: BR-POS-16, BR-POS-27.**

---

## Modul yang bergantung pada PRD-08

- **PRD-10 Reporting & Dashboard**
  - Menggunakan shift/cash context untuk reporting operasional.

- **PRD-15 Finance & Reconciliation**
  - Menggunakan cash movement dan business date sebagai bagian dari rekonsiliasi.
  - BR-FIN-13.

- **PRD-16 Approval & Audit**
  - Menangani approval dan audit aktivitas cash payout.
  - BR-POS-25, BR-POS-26, BRU-08.

- **PRD-17 Offline & Synchronization**
  - Dapat membutuhkan sinkronisasi cash transaction ketika outlet offline.
  - Detail offline tetap berada pada PRD-17.

- **PRD-19 Device Management**
  - Menyediakan register/device context yang digunakan oleh shift.
  - Detail device management tetap berada pada PRD-19.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-POS-25 | Refund, void, discount override, dan cash payout memerlukan alasan dan approval sesuai kewenangan role | Sensitive Cash Payout, User Stories, Flow |
| BR-POS-26 | Aktivitas sensitif masuk exception report | Sensitive Cash Payout, Impact, Acceptance Criteria |
| BR-POS-27 | Kasir dapat buka shift, tutup shift, serta mencatat cash in dan cash out | Core Scope, JTBD, Fields, User Flow, Acceptance Criteria |
| BRU-01 | Transaksi final memiliki identitas dan konteks lengkap | Shift Context, Cash Movement, Traceability |
| BRU-08 | Aktivitas sensitif mencatat actor, alasan, waktu, nilai, approval | Cash Movement, Cash Payout, Security |
| BRU-11 | Business date dapat berbeda dari tanggal kalender | Shift Header, Business Date |
| BRU-12 | Akses data mengikuti role dan organization scope | Access, Dependency |
| BR-FIN-13 | Finance dapat menelusuri transaksi dari order hingga payment, settlement, stok, dan status jurnal | Cash Traceability / Finance Dependency |
| PB-05 | Mengurangi pekerjaan manual, selisih data, dan aktivitas berisiko yang tidak terpantau | Background / Problem Definition |
| OBJ-05 | Mengurangi pekerjaan manual, selisih data, dan aktivitas berisiko yang tidak terpantau | Background / Problem Definition |
| KPI-02 | Rekonsiliasi harian maksimal 4 jam kerja setelah business day ditutup | Impact Metrics / Finance Dependency |
| KPI-05 | 100% transaksi sensitif memiliki actor, alasan, dan approval | Impact Metrics / Cash Payout |

---

# Catatan Boundary Antar Modul

Agar tidak terjadi overlap antar PRD:

### PRD-06 POS & Order Management
Bertanggung jawab atas order, transaksi, dan konteks POS.

### PRD-07 Payment Management
Bertanggung jawab atas proses pembayaran customer dan payment status.

### PRD-08 Shift & Cash Management
Bertanggung jawab atas lifecycle shift kasir dan cash movement outlet.

### PRD-15 Finance & Reconciliation
Bertanggung jawab atas rekonsiliasi keuangan, settlement, dan accounting.

### PRD-16 Approval & Audit
Bertanggung jawab atas approval workflow dan audit trail aktivitas sensitif.

### PRD-17 Offline & Synchronization
Bertanggung jawab atas transaksi saat offline dan sinkronisasi setelah koneksi pulih.

### PRD-19 Device Management
Bertanggung jawab atas register/device yang digunakan di outlet.

---

# Catatan Penutup

PRD-008 merupakan turunan dari **BRD Sistem POS Multicabang Terpadu v3.0 Corporate**, terutama:

- **BR-POS-27 — Must:** buka shift, tutup shift, cash in, cash out.
- **BR-POS-25 — Must:** cash payout sebagai aktivitas sensitif.
- **BR-POS-26 — Must:** aktivitas sensitif masuk exception report.
- **BRU-01:** konteks transaksi.
- **BRU-08:** traceability aktivitas sensitif.
- **BRU-11:** business date.
- **BRU-12:** role dan organization scope.
- **KPI-05:** kontrol transaksi sensitif.
- **KPI-02:** target rekonsiliasi harian.

BRD tidak memberikan formula teknis final untuk expected cash, actual cash, cash variance, opening balance, atau closing balance. Karena itu PRD ini **tidak menganggap formula tersebut sebagai requirement final**. Bagian tersebut harus dikunci pada SRS/FRD setelah business rule Finance/Operations disepakati.

PRD-08 juga tidak mengambil alih payment processing, accounting/reconciliation, approval workflow, offline synchronization, maupun device management karena masing-masing sudah memiliki modul tersendiri.

PRD ini tidak menetapkan:

- Laravel controller/service structure.
- Next.js component structure.
- PostgreSQL schema final.
- API endpoint.
- Database migration.
- Device protocol.
- Offline synchronization algorithm.
- Accounting journal implementation.

Detail tersebut ditentukan pada SRS/FRD, API contract, data model, architecture, dan technical design.

**Sumber utama:** BRD Sistem POS Multicabang Terpadu v3.0 Corporate, khususnya BR-POS-25 s.d. BR-POS-27, BRU-01, BRU-08, BRU-11, BRU-12, PB-05, OBJ-05, KPI-02, dan KPI-05.
