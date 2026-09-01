# PRD - Unified Multibranch POS Platform - Modul Approval & Audit

# [PRD-016] - Approval & Audit

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Approval & Audit | Approver, Outlet Manager, HQ / Operations, Finance, Internal Audit, Administrator | Web / POS | P0 / Must Have | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner / Head of Operations |
| Approver | Project Manager / Business Owner |
| Contributor | Business Analyst, UI/UX Designer, Frontend Developer, Backend Developer, QA Engineer, Finance, Internal Audit |
| Informed | Management, Operations, Finance, Outlet Manager, Stakeholder |

---

# Background Context

Approval & Audit merupakan modul governance yang mengatur dua kebutuhan utama:

- Approval Workflow.
- Audit Trail.

Modul ini diperlukan untuk aktivitas yang memiliki risiko bisnis atau finansial dan membutuhkan persetujuan berdasarkan kewenangan pengguna.

BRD menetapkan bahwa aktivitas sensitif harus memiliki informasi seperti:

- pelaku;
- alasan;
- waktu;
- nilai;
- approval jika dipersyaratkan.

Requirement tersebut dirujuk sebagai **BRU-08**.

Selain itu, BRD menetapkan bahwa aktivitas sensitif seperti:

- Refund.
- Void.
- Discount Override.
- Cash Payout.

memerlukan alasan/approval sesuai kewenangan role dan harus dapat masuk ke exception report.

BRD juga menetapkan prinsip **BRU-17**, yaitu persetujuan aktivitas tidak boleh diberikan oleh pelaku aktivitas tersebut.

---

# Problem Definition

## Apa problem / job yang dituju?

Bisnis membutuhkan mekanisme terstruktur untuk memastikan aktivitas sensitif:

- dapat meminta persetujuan;
- hanya dapat disetujui oleh pihak yang berwenang;
- tidak dapat disetujui oleh pelaku aktivitas itu sendiri;
- memiliki alasan;
- memiliki identitas pelaku;
- memiliki waktu;
- memiliki nilai;
- memiliki status approval;
- memiliki riwayat aktivitas yang dapat ditelusuri.

Selain itu, sistem membutuhkan audit trail agar aktivitas sensitif dapat ditelusuri kembali.

BRD mengaitkan kebutuhan ini dengan tujuan mengurangi pekerjaan manual, selisih data, dan aktivitas berisiko yang tidak terpantau.

## Siapa yang menghadapi problem ini & seberapa penting?

- Approver.
- Outlet Manager.
- HQ / Operations.
- Finance.
- Internal Audit.
- Administrator.
- User yang melakukan aktivitas sensitif.

Modul ini merupakan **P0 / Must Have** karena menjadi fondasi governance untuk aktivitas sensitif.

## Bagaimana mereka menyelesaikannya hari ini?

BRD tidak menetapkan mekanisme operasional lama secara rinci.

Yang dinyatakan adalah adanya masalah pekerjaan manual, selisih data, dan aktivitas berisiko yang tidak terpantau.

Karena itu PRD ini tidak mengasumsikan bahwa approval sebelumnya dilakukan melalui:

- WhatsApp;
- email;
- spreadsheet;
- kertas;
- atau sistem tertentu.

Target sistem adalah menyediakan approval dan audit trail secara terstruktur.

---

# Jobs To Be Done

- Sebagai User, saya ingin mengajukan aktivitas yang membutuhkan approval agar aktivitas dapat diproses sesuai kewenangan.
  - **Referensi BRD: BR-POS-25.**

- Sebagai Approver, saya ingin melihat permintaan approval agar dapat memutuskan apakah aktivitas tersebut disetujui atau ditolak.
  - **Referensi BRD: BRU-08.**

- Sebagai Approver, saya ingin sistem mencegah saya menyetujui aktivitas yang saya lakukan sendiri.
  - **Referensi BRD: BRU-17.**

- Sebagai System, saya ingin menyimpan actor, waktu, nilai, dan alasan aktivitas sensitif.
  - **Referensi BRD: BRU-08.**

- Sebagai Internal Audit, saya ingin melihat histori aktivitas sensitif agar aktivitas dapat ditelusuri.
  - **Referensi BRD: BR-OPS-05.**

- Sebagai Finance/Operations, saya ingin aktivitas sensitif dapat masuk ke exception report.
  - **Referensi BRD: BR-POS-26.**

- Sebagai Administrator, saya ingin approval mengikuti role dan permission yang berlaku.
  - **Referensi BRD: BRU-12.**

---

# Scope of Work

## 1. Approval Request

Sistem harus menyediakan mekanisme untuk membuat approval request ketika suatu aktivitas membutuhkan persetujuan.

Approval request harus memiliki referensi terhadap aktivitas sumber.

Contoh:

```text
Refund
   ↓
Approval Required
   ↓
Approval Request
```

atau:

```text
Cash Payout
      ↓
Reason
      ↓
Approval Request
```

Approval request bukan transaksi utama.

Transaksi utama tetap dimiliki oleh modul sumber.

**Referensi BRD: BRU-08.**

---

## 2. Approval Review

Approver dapat melihat approval request yang menjadi kewenangannya.

Informasi yang ditampilkan harus cukup untuk membuat keputusan.

Minimal mencakup:

- aktivitas;
- actor;
- nilai;
- alasan;
- waktu;
- source reference;
- status.

---

## 3. Approve

Approver yang memiliki kewenangan dapat menyetujui approval request.

Flow:

```text
Approval Request
      ↓
Validate Approver
      ↓
Validate Self-Approval Rule
      ↓
Approve
      ↓
Approval Recorded
      ↓
Source Activity Can Continue
```

---

## 4. Reject

Approver dapat menolak approval request.

Flow:

```text
Approval Request
      ↓
Review
      ↓
Reject
      ↓
Approval Rejected
      ↓
Source Activity Cannot Be Finalized
```

Alasan penolakan dapat dicatat sebagai bagian dari approval decision apabila diperlukan oleh business rule.

BRD tidak menetapkan apakah alasan reject selalu wajib, sehingga aturan final perlu dikunci pada SRS/FRD.

---

## 5. Self-Approval Prevention

Sistem wajib mencegah pelaku aktivitas menyetujui aktivitasnya sendiri.

Contoh:

```text
User A
  ↓
Melakukan Refund
  ↓
Approval Required
  ↓
User A mencoba Approve
  ↓
REJECTED
```

Sedangkan:

```text
User A
  ↓
Melakukan Refund
  ↓
Approval Required
  ↓
User B
  ↓
Approve
```

diperbolehkan apabila User B memiliki kewenangan.

**Requirement ini berasal dari BRU-17.**

---

## 6. Approval Authority

Approval harus mengikuti:

- Role.
- Permission.
- Organization scope.
- Kewenangan aktivitas.

PRD-16 tidak mendefinisikan role baru.

Role dan permission tetap menjadi tanggung jawab **PRD-03 User, Role & Permission**.

PRD-03 menyediakan role/permission yang kemudian digunakan PRD-16 untuk menentukan siapa yang dapat mengajukan, menyetujui, dan meninjau aktivitas.

---

## 7. Sensitive Activity Audit Trail

Sistem harus mencatat aktivitas sensitif agar dapat ditelusuri.

Minimal informasi:

- Actor.
- Activity.
- Timestamp.
- Value.
- Reason.
- Approval.
- Source Reference.

**BRU-08** secara eksplisit menetapkan kebutuhan traceability aktivitas sensitif tersebut.

---

## 8. Immutable Audit Trail

Audit trail untuk aktivitas sensitif harus dapat ditelusuri dan tidak boleh diubah secara sembarangan.

**BR-OPS-05** menetapkan bahwa aktivitas sensitif harus terekam dalam jejak audit yang tidak dapat diubah.

Artinya:

```text
Activity
   ↓
Audit Event
   ↓
Recorded
   ↓
Historical Record
```

Audit record tidak boleh diperlakukan seperti data master biasa yang dapat diedit.

Mekanisme teknis immutability belum ditentukan BRD dan harus ditentukan pada technical design.

---

## 9. Sensitive Activity Context

PRD-16 harus dapat menerima aktivitas sensitif dari modul lain.

Contoh yang secara eksplisit muncul di BRD:

### POS

- Refund.
- Void.
- Discount Override.
- Cash Payout.

**Requirement: BR-POS-25 — Must.** Aktivitas sensitif memerlukan alasan/approval.

### POS Exception

Aktivitas sensitif harus dapat masuk exception report.

**BR-POS-26 — Must.**

### Inventory

Stock opname variance membutuhkan approval sebelum posting.

**BR-INV-12** menjadi dependency ke PRD-16.

### Cash

Cash payout dapat membutuhkan approval.

PRD-08 mencatat bahwa approval reference untuk cash movement dikelola oleh PRD-16.

---

## 10. Approval History

Sistem harus menyimpan histori keputusan approval.

Minimal:

```text
Request
   ↓
Submitted
   ↓
Reviewed
   ↓
Approved / Rejected
```

Histori harus menunjukkan:

- siapa yang melakukan decision;
- kapan;
- decision;
- source request.

---

## 11. Audit Search & Review

Internal Audit dan role yang berwenang harus dapat menelusuri audit trail.

Filter yang secara konseptual dapat digunakan:

- Actor.
- Activity.
- Source Reference.
- Organization.
- Outlet.
- Date / Time.
- Approval Status.

Namun BRD tidak menetapkan seluruh filter UI secara eksplisit.

Karena itu filter final merupakan detail SRS/FRD.

---

# Out of Scope

- User master, role master, permission master, organization scope definition.
  - **PRD-03 User, Role & Permission.**

- Login, session, authentication, layered authentication.
  - **PRD-01 Authentication & Access.**

- Refund execution, void execution, discount calculation, cash payout execution.
  - **Modul sumber masing-masing.** PRD-16 hanya menangani approval/audit context, bukan menjalankan transaksi sumber.

- Stock opname, stock adjustment, stock movement.
  - **PRD-09 Inventory Management.** PRD-16 hanya menangani approval yang diperlukan sebelum posting.

- Settlement, reconciliation, accounting posting.
  - **PRD-15 Finance & Reconciliation.**

- Device registration, device lifecycle, register management.
  - **PRD-19 Device Management.**

- Dashboard, report generation, report presentation.
  - **PRD-10 Reporting & Dashboard.** PRD-16 menyediakan audit/approval data sebagai source.

---

# Spesifikasi Field

## Approval Request

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Approval Request ID | Identifier | Unik | Ya | Identitas request | BRU-08 |
| Activity Type | Enum / Reference | Aktivitas sumber | Ya | Refund/Void/etc. | BR-POS-25 |
| Source Reference | Reference | Harus mengacu aktivitas sumber | Ya | Traceability | BRU-08 |
| Actor | Reference | User yang melakukan aktivitas | Ya | Pelaku aktivitas | BRU-08 |
| Organization Scope | Reference | Mengikuti source activity | Ya | Scope | BRU-12 |
| Value | Numeric | Nilai aktivitas jika relevan | Kondisional | Sensitive value | BRU-08 |
| Reason | Text | Alasan aktivitas | Kondisional | Wajib jika policy mensyaratkan | BR-POS-25 / BRU-08 |
| Status | Enum | Lifecycle approval | Ya | Enum final TBD | BRU-17 |
| Created At | Date/Time | Timestamp | Ya | Traceability | BRU-08 |

## Approval Decision

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Decision ID | Identifier | Unik | Ya | Approval decision | BRU-08 |
| Approval Request ID | Reference | Harus valid | Ya | Source request | BRU-08 |
| Approver | Reference | User yang memiliki kewenangan | Ya | Tidak boleh actor | BRU-17 |
| Decision | Enum | Approve / Reject | Ya | Final enum TBD | BRU-17 |
| Decision Reason | Text | Alasan decision | Kondisional | Detail policy TBD | BRU-08 |
| Decided At | Date/Time | Timestamp | Ya | Traceability | BRU-08 |

## Audit Event

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Audit Event ID | Identifier | Unik | Ya | Identitas event | BR-OPS-05 |
| Actor | Reference | Pelaku aktivitas | Ya | User | BRU-08 |
| Activity Type | Enum / Reference | Jenis aktivitas | Ya | Source activity | BRU-08 |
| Source Reference | Reference | Harus dapat ditelusuri | Ya | Transaction/request | BRU-08 |
| Organization | Reference | Scope aktivitas | Ya | Organization context | BRU-12 |
| Outlet | Reference | Jika relevan | Kondisional | Outlet context | BRU-12 |
| Value | Numeric | Jika aktivitas memiliki nilai | Kondisional | Sensitive value | BRU-08 |
| Reason | Text | Jika aktivitas membutuhkan alasan | Kondisional | Activity reason | BRU-08 |
| Approval Reference | Reference | Jika membutuhkan approval | Kondisional | PRD-16 | BRU-08 |
| Occurred At | Date/Time | Timestamp aktivitas | Ya | Audit timestamp | BRU-08 |

### Catatan Field

BRD tidak menentukan:

- UUID atau integer ID.
- Struktur tabel.
- Format audit payload.
- JSON schema audit metadata.
- Hashing audit record.
- Event sourcing.
- Retention period.
- Database partitioning.
- API contract.

Jadi hal-hal tersebut tidak dikunci di PRD.

---

# State Approval

| State | Kondisi | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Draft | Request sedang dibuat | Belum diajukan | Edit / Cancel | Derived |
| Pending Approval | Menunggu approver | Source activity belum dapat difinalisasi jika approval wajib | Approve / Reject | BRU-17 |
| Approved | Disetujui | Source activity dapat melanjutkan sesuai rule | View | BRU-17 |
| Rejected | Ditolak | Source activity tidak dapat difinalisasi sesuai rule | View | BRU-17 |
| Cancelled | Request dibatalkan | Tidak diproses | View | Derived |

Catatan: BRD tidak memberikan enum final untuk lifecycle approval. State di atas merupakan turunan kebutuhan bisnis.

---

# State Audit

Audit event bersifat historis.

| State | Kondisi | Perilaku |
| :---- | :---- | :---- |
| Recorded | Event sudah dicatat | Dapat ditelusuri |
| Historical | Event sudah menjadi histori | Tidak boleh diedit |
| Archived | Jika terdapat policy retention/archive | Tetap dapat ditelusuri sesuai policy |

Archived belum ditetapkan BRD sebagai requirement. Jika digunakan, harus dikonfirmasi pada SRS/FRD.

---

# Forecasted Impact Metrics

## KPI-05 — Kontrol Transaksi Sensitif

Target: **100% refund, void, discount override, cash payout, dan adjustment memiliki actor, alasan, dan approval.**

PRD-16 menjadi salah satu modul utama yang menyediakan mekanisme approval dan audit untuk memenuhi kontrol tersebut.

## Audit Coverage

Target yang berasal dari kebutuhan BRD:

- Aktivitas sensitif memiliki actor.
- Aktivitas sensitif memiliki alasan jika diperlukan.
- Aktivitas sensitif memiliki approval jika dipersyaratkan.
- Aktivitas sensitif dapat ditelusuri.

## Security Acceptance Gate

PRD-16 juga menjadi bagian dari **AG-08 — Security & Access** acceptance gate, yang mencakup persetujuan, cakupan data, akses perangkat, dan jejak audit.

---

# User Flow

## Alur Approval

```text
Sensitive Activity
       ↓
Check Approval Requirement
       ↓
Approval Required?
    ┌──────┴──────┐
   No             Yes
    ↓              ↓
Continue      Create Request
                   ↓
             Pending Approval
                   ↓
              Select Approver
                   ↓
                 Review
               ┌───┴───┐
            Approve   Reject
               ↓         ↓
            Approved   Rejected
               ↓         ↓
        Continue Source  Stop
```

---

## Alur Self-Approval Prevention

```text
Activity Actor
      ↓
Approval Request
      ↓
Approver Selected
      ↓
Is Approver = Actor?
      ↓
   ┌───┴────┐
  Yes       No
   ↓         ↓
Reject     Continue
   ↓         ↓
Forbidden   Review
```

Requirement ini langsung berkaitan dengan **BRU-17**.

---

## Alur Approval Rejection

```text
Approval Request
      ↓
Approver Review
      ↓
Reject
      ↓
Record Decision
      ↓
Record Approver
      ↓
Record Timestamp
      ↓
Rejected
      ↓
Source Activity Cannot Finalize
```

---

## Alur Audit Trail

```text
Sensitive Activity
       ↓
Capture Actor
       ↓
Capture Reason
       ↓
Capture Value
       ↓
Capture Timestamp
       ↓
Capture Approval Reference
       ↓
Create Audit Event
       ↓
Immutable History
```

---

## Alur Approval + Audit

```text
Sensitive Activity
       ↓
Approval Request
       ↓
Approval Decision
       ↓
Audit Event
       ↓
Source Transaction
       ↓
Exception / Reporting
```

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

## Approval

- Approval Inbox.
- Approval Detail.
- Approval Context.
- Approve Confirmation.
- Reject Confirmation.
- Approval Status.
- Approval History.

## Audit

- Audit Trail List.
- Audit Detail.
- Activity Timeline.
- Actor Information.
- Source Reference.
- Approval Reference.

## Sensitive Activity

- Reason Input.
- Approval Required State.
- Pending Approval.
- Approved.
- Rejected.
- Self-Approval Blocked.

## UI State

- Loading.
- Empty.
- Error.
- Forbidden.
- Pending.
- Approved.
- Rejected.
- Audit Record.
- No Approval Required.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes |
| :---- | :---- | :---- | :---- |
| Sebagai User saya ingin mengajukan aktivitas yang membutuhkan approval. | - Approval request dibuat.<br>- Actor tercatat.<br>- Source reference tercatat.<br>- Status menjadi Pending Approval. | TBD | High — BR-POS-25 |
| Sebagai Approver saya ingin melihat request yang menjadi kewenangan saya. | - Request dapat dilihat.<br>- Source activity tersedia.<br>- Actor tersedia.<br>- Value tersedia jika relevan.<br>- Reason tersedia jika diperlukan. | TBD | High |
| Sebagai Approver saya ingin menyetujui request. | - Approver memiliki permission.<br>- Approver bukan actor aktivitas.<br>- Decision tercatat.<br>- Timestamp tercatat. | TBD | High — BRU-17 |
| Sebagai Approver saya ingin menolak request. | - Request dapat ditolak.<br>- Decision tercatat.<br>- Approver tercatat.<br>- Source activity tidak difinalisasi jika approval wajib. | TBD | High |
| Sebagai System saya ingin mencegah self-approval. | - Actor tidak dapat menjadi approver untuk aktivitasnya sendiri.<br>- Sistem menolak decision tersebut. | TBD | High — BRU-17 |
| Sebagai Internal Audit saya ingin melihat audit trail. | - Activity dapat ditelusuri.<br>- Actor tersedia.<br>- Timestamp tersedia.<br>- Source reference tersedia.<br>- Approval reference tersedia jika ada. | TBD | High — BR-OPS-05, BRU-08 |
| Sebagai bisnis saya ingin aktivitas sensitif masuk exception reporting. | - Aktivitas sensitif dapat ditandai.<br>- Audit/approval context tersedia untuk reporting. | TBD | High — BR-POS-26 |
| Sebagai Operations saya ingin stock variance membutuhkan approval sebelum posting. | - Variance dibuat.<br>- Approval request dibuat jika policy membutuhkan.<br>- Posting tidak dilakukan sebelum approval. | TBD | High — BR-INV-12 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Approval Required | "Aktivitas ini memerlukan persetujuan." | Warning |
| Approval Submitted | "Permintaan persetujuan berhasil diajukan." | Success |
| Approval Pending | "Menunggu persetujuan." | Pending |
| Approval Approved | "Permintaan berhasil disetujui." | Success |
| Approval Rejected | "Permintaan ditolak." | Error |
| Self Approval | "Anda tidak dapat menyetujui aktivitas yang Anda lakukan sendiri." | Validation |
| Missing Reason | "Alasan wajib diisi untuk aktivitas ini." | Validation |
| Unauthorized Approval | "Anda tidak memiliki kewenangan untuk menyetujui aktivitas ini." | 403 |
| Audit Recorded | "Aktivitas berhasil dicatat pada audit trail." | System |
| Audit Detail | "Detail aktivitas" | Page |
| No Approval | "Tidak ada permintaan persetujuan." | Empty |
| No Audit | "Belum ada aktivitas yang dapat ditampilkan." | Empty |
| Approval Error | "Permintaan persetujuan tidak dapat diproses." | Error |
| Source Not Found | "Aktivitas sumber tidak ditemukan." | Error |

---

# Dependency

## Dependency dari PRD-16

### PRD-01 Authentication & Access

Menyediakan:

- Authentication.
- Session.
- User identity.
- Access control.

PRD-16 membutuhkan identitas actor dan approver.

### PRD-02 Organization & Outlet Management

Menyediakan:

- Organization.
- Brand.
- Region.
- Outlet.

Approval dan audit harus mempertahankan organization scope.

### PRD-03 User, Role & Permission

Dependency utama PRD-16.

Menyediakan:

- User.
- Role.
- Permission.
- Organization Scope.

PRD-16 menggunakan data tersebut untuk menentukan:

- Who can request?
- Who can approve?
- Who can review?
- What scope can they access?

PRD-03 sendiri menyebut PRD-16 membutuhkan role/permission untuk menentukan siapa yang dapat mengajukan, menyetujui, dan meninjau aktivitas.

### PRD-06 POS & Order Management

Menyediakan aktivitas sensitif seperti:

- Refund.
- Void.
- Discount Override.

PRD-16 menyediakan approval/audit layer.

PRD-06 secara eksplisit menyerahkan approval workflow dan audit trail platform kepada PRD-16.

### PRD-08 Shift & Cash Management

Menyediakan:

- Cash Movement.
- Cash Payout.

Approval reference untuk aktivitas cash yang membutuhkan approval dikelola oleh PRD-16.

### PRD-09 Inventory Management

Menyediakan:

- Stock Opname.
- Stock Variance.
- Stock Adjustment Context.

PRD-16 menangani approval sebelum variance diposting jika policy membutuhkan.

**BR-INV-12** menyebut hasil opname yang memiliki variance membutuhkan approval sebelum posting.

### PRD-10 Reporting & Dashboard

Menggunakan:

- Approval History.
- Audit Trail.
- Sensitive Activity.
- Exception Context.

PRD-10 memang mencantumkan approval history, audit trail, dan sensitive activity/exception sebagai source reporting.

### PRD-15 Finance & Reconciliation

Dapat menggunakan:

- Approval context.
- Finance activity.
- Sensitive financial activity.
- Audit trail.

PRD-16 tidak mengambil alih accounting/reconciliation.

### PRD-19 Device Management

Device-related sensitive activity dapat menggunakan approval/audit context jika diperlukan.

Device lifecycle tetap berada di PRD-19.

---

# Modul yang Bergantung pada PRD-16

PRD-16 menjadi dependency untuk beberapa modul yang memiliki aktivitas sensitif.

### PRD-06 POS & Order Management

Untuk:

- Refund.
- Void.
- Discount Override.

### PRD-08 Shift & Cash Management

Untuk:

- Cash Payout.

### PRD-09 Inventory Management

Untuk:

- Stock Opname Variance Approval.

### PRD-10 Reporting & Dashboard

Untuk:

- Approval History.
- Audit Trail.
- Sensitive Activity.
- Exception Reporting.

### PRD-15 Finance & Reconciliation

Untuk audit/approval context terhadap aktivitas finance yang membutuhkan governance.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | PRD Coverage |
| :---- | :---- | :---- |
| BR-OPS-05 | Aktivitas sensitif harus terekam pada jejak audit yang tidak dapat diubah | Audit Trail |
| BR-OPS-02 | Bisnis harus dapat menetapkan matriks persetujuan untuk setiap aktivitas sensitif | Approval Matrix |
| BR-POS-25 | Aktivitas sensitif memerlukan alasan/approval | Approval Workflow |
| BR-POS-26 | Aktivitas sensitif masuk exception report | Sensitive Activity / Reporting |
| BR-INV-12 | Variance stock opname memerlukan approval sebelum posting | Inventory Approval |
| BRU-08 | Aktivitas sensitif mencatat pelaku, alasan, waktu, nilai, dan approval | Audit Event |
| BRU-17 | Persetujuan aktivitas tidak boleh dilakukan oleh pelaku aktivitas | Self-Approval Prevention |
| BRU-12 | Akses data mengikuti role dan organization scope | Approval/Audit Scope |
| NBR-11 | Jejak audit aktivitas sensitif dapat ditelusuri | Audit Trail |
| KPI-05 | 100% refund, void, discount override, cash payout, adjustment memiliki actor, alasan, approval | Approval & Audit Coverage |
| AG-08 | Security & Access harus diuji dan disetujui | Acceptance Gate |

BRD/PRD sebelumnya secara eksplisit mencatat bahwa BR-OPS-05 mengharuskan aktivitas sensitif memiliki audit trail, sementara BRU-08 menentukan informasi traceability seperti actor, reason, timestamp, value, dan approval.

---

# Boundary Antar Modul

| Modul | Tanggung Jawab |
| :---- | :---- |
| PRD-03 | User, Role & Permission |
| PRD-16 | Approval Workflow & Audit Trail |
| PRD-06 | Refund / Void / Discount Override execution |
| PRD-08 | Cash Movement / Cash Payout execution |
| PRD-09 | Stock Opname / Inventory execution |
| PRD-10 | Reporting & Dashboard |
| PRD-15 | Finance & Reconciliation |
| PRD-19 | Device Management |

## Contoh Boundary Refund

```text
PRD-06
Create Refund
     ↓
Check Approval Required
     ↓
PRD-16
Approval Request
     ↓
Approver
     ↓
Approve / Reject
     ↓
PRD-06
Finalize Refund
     ↓
PRD-16
Audit Trail
```

PRD-16 tidak menjalankan refund.

## Contoh Boundary Cash Payout

```text
PRD-08
Cash Payout
     ↓
Reason
     ↓
PRD-16
Approval
     ↓
Approved
     ↓
PRD-08
Post Cash Movement
     ↓
PRD-16
Audit Trail
```

PRD-08 tetap menjadi pemilik cash movement. PRD-16 hanya menangani approval dan audit context.

## Contoh Boundary Stock Variance

```text
PRD-09
Stock Opname
     ↓
Variance
     ↓
PRD-16
Approval
     ↓
Approved
     ↓
PRD-09
Post Adjustment
     ↓
PRD-16
Audit Trail
```

Requirement approval sebelum posting variance berasal dari **BR-INV-12**.

## Contoh Boundary Audit

```text
Any Sensitive Activity
        ↓
Source Module
        ↓
PRD-16
Audit Event
        ↓
Immutable History
        ↓
PRD-10 Reporting
        ↓
Exception / Audit Report
```

---

# Prioritas Requirement

| Requirement | BRD Priority | PRD Priority |
| :---- | :---- | :---- |
| Sensitive Activity Audit Trail | Must | P0 |
| Sensitive Activity Approval | Must | P0 |
| Approval Matrix / Matriks Persetujuan | Must — BR-OPS-02 | P0 |
| Actor / Reason / Timestamp / Value / Approval Traceability | Must | P0 |
| Self-Approval Prevention | Must / Business Rule | P0 |
| POS Sensitive Activity Governance | Must | P0 |
| Inventory Variance Approval | Must | P0 |
| Exception Reporting Context | Must | P0 |
| Advanced Approval Routing | Tidak ditentukan BRD | TBD |
| Multi-Level Approval | Tidak ditentukan BRD | TBD |
| Approval Delegation | Tidak ditentukan BRD | TBD |
| SLA / Escalation Approval | Tidak ditentukan BRD | TBD |

---

# Catatan Penting untuk Implementasi

Ada beberapa hal yang sengaja tidak dimasukkan sebagai requirement final, karena BRD yang digunakan tidak menjelaskannya secara eksplisit.

Jangan langsung menganggap PRD-16 harus memiliki:

- Multi-level approval.
- Approval matrix berdasarkan nominal.
- Approval delegation.
- Approval escalation.
- Approval SLA.
- Auto-approval.
- Sequential approval.
- Parallel approval.
- Email notification.
- WhatsApp notification.
- Push notification.
- Digital signature.

Hal-hal tersebut mungkin berguna secara teknis, tetapi bukan requirement yang boleh diklaim berasal dari BRD.

Kalau nanti bisnis memang membutuhkan salah satunya, hal tersebut bisa ditambahkan pada SRS/FRD setelah ada keputusan.

## Catatan Audit Trail

BRD memang meminta audit trail yang dapat ditelusuri dan tidak dapat diubah, tetapi tidak menentukan cara teknis untuk mencapai immutability.

Jadi PRD ini tidak menentukan apakah implementasinya menggunakan:

- append-only table;
- event log;
- database restriction;
- hash chain;
- event sourcing;
- atau mekanisme lainnya.

Itu masuk technical design.

---

# Catatan Penutup

PRD-016 merupakan modul governance yang menangani **Approval Workflow** dan **Audit Trail** untuk aktivitas sensitif lintas modul.

Ringkasan PRD-16:

```text
PRD-16 Approval & Audit
│
├── Approval Request
│
├── Approval Review
│
├── Approve
│
├── Reject
│
├── Self-Approval Prevention
│
├── Approval History
│
├── Sensitive Activity Audit
│
├── Immutable Audit Trail
│
└── Audit Search / Review
```

Dan hubungan antar modulnya:

```text
                 PRD-03
            User / Role / Permission
                    │
                    ↓
             ┌───────────────┐
             │   PRD-16      │
             │ Approval      │
             │ & Audit       │
             └───────┬───────┘
                     │
       ┌─────────────┼─────────────┐
       ↓             ↓             ↓
    PRD-06         PRD-08        PRD-09
     POS           Cash         Inventory
       │             │             │
 Refund/Void     Cash Payout   Stock Variance
       │             │             │
       └─────────────┼─────────────┘
                     ↓
               Audit Trail
                     ↓
                  PRD-10
              Reporting/Audit
```

Inti PRD-16: modul ini bukan tempat transaksi dilakukan. Ia menjadi lapisan governance yang memastikan aktivitas sensitif yang membutuhkan persetujuan benar-benar melalui approver yang berwenang, tidak bisa di-self-approve, dan seluruh aktivitas pentingnya meninggalkan jejak audit yang dapat ditelusuri. Ini konsisten dengan boundary yang sudah ditetapkan sebelumnya: PRD-06/08/09 tetap memiliki transaksi masing-masing, sedangkan PRD-16 memiliki approval workflow dan audit trail platform. Matriks persetujuan (siapa berwenang menyetujui jenis aktivitas tertentu) berasal dari **BR-OPS-02** dan menjadi dasar konfigurasi approval di modul ini.