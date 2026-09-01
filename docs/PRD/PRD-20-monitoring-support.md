# PRD - Unified Multibranch POS Platform - Modul Monitoring & Support

# [PRD-020] - Monitoring & Support

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Monitoring & Support | Super Admin, Organization Admin, Outlet Manager, IT / Support, Operations, Management / HQ | Web | P0 / Must Have | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner / Head of Technology |
| Approver | Project Manager / Business Owner |
| Contributor | Business Analyst, Frontend Developer, Backend Developer, QA Engineer, DevOps / IT Support |
| Informed | Management, Operations, Outlet Manager, Finance, Stakeholder |

---

# Background Context

Monitoring & Support merupakan modul yang digunakan untuk memantau kondisi operasional sistem dan membantu proses penanganan insiden.

BRD menetapkan melalui **BR-OPS-16** bahwa operasional harus dipantau melalui mekanisme monitoring dan proses penanganan insiden yang disepakati. Requirement ini memiliki prioritas **Must**.

Selain itu, **BR-OPS-13** menetapkan bahwa bisnis harus memperoleh model dukungan beserta jalur eskalasi dan tingkat layanan yang disepakati.

Pada level Headquarter, **BR-HQ-11** menetapkan bahwa manajemen harus dapat memantau kesiapan outlet yang meliputi:

- status perangkat;
- koneksi;
- versi konfigurasi.

Modul ini menjadi bagian dari fondasi operational visibility agar kondisi outlet, perangkat, koneksi, dan masalah operasional dapat dipantau serta ditindaklanjuti.

---

# Problem Definition

## Apa problem / job yang dituju?

Bisnis membutuhkan mekanisme untuk mengetahui kondisi operasional sistem dan outlet serta menangani masalah yang terjadi secara terstruktur.

Tanpa monitoring dan support yang terpusat:

- masalah operasional sulit diketahui;
- kondisi outlet sulit dipantau;
- status perangkat sulit diketahui;
- masalah koneksi sulit diidentifikasi;
- insiden tidak memiliki proses penanganan yang konsisten;
- eskalasi masalah menjadi tidak terstruktur.

## Siapa yang menghadapi problem ini & seberapa penting?

- Management / HQ
- Operations
- IT / Support
- Organization Admin
- Outlet Manager
- Stakeholder

Modul ini merupakan **P0 / Must Have** karena **BR-OPS-16** berstatus **Must**.

## Bagaimana mereka menyelesaikannya hari ini?

BRD tidak menjelaskan mekanisme existing yang digunakan bisnis untuk monitoring dan support.

Karena itu PRD ini tidak mengasumsikan apakah saat ini bisnis menggunakan:

- spreadsheet;
- chat;
- email;
- ticketing system;
- monitoring tools;
- atau metode lainnya.

---

# Jobs To Be Done

- Sebagai Management, saya ingin melihat kondisi operasional outlet agar dapat mengetahui outlet mana yang mengalami masalah.
  - **Referensi BRD: BR-HQ-11.**

- Sebagai Operations, saya ingin mengetahui status perangkat dan koneksi outlet agar masalah operasional dapat segera ditindaklanjuti.
  - **Referensi BRD: BR-HQ-11.**

- Sebagai IT / Support, saya ingin mengetahui incident yang terjadi agar dapat melakukan troubleshooting.
  - **Referensi BRD: BR-OPS-16.**

- Sebagai Support, saya ingin mencatat incident agar proses penanganannya dapat ditelusuri.
  - **Referensi BRD: BR-OPS-16.**

- Sebagai Support, saya ingin melakukan eskalasi incident agar masalah dapat ditangani oleh pihak yang sesuai.
  - **Referensi BRD: BR-OPS-13.**

- Sebagai Management, saya ingin mengetahui status incident agar dapat memantau masalah yang masih terbuka.
  - **Referensi BRD: BR-OPS-16.**

- Sebagai System, saya ingin menghasilkan monitoring information agar kondisi operasional dapat diketahui.
  - **Referensi BRD: BR-OPS-16.**

---

# Scope of Work

## 1. Operational Monitoring

Sistem menyediakan informasi mengenai kondisi operasional yang perlu dipantau.

Monitoring mencakup informasi yang relevan dengan:

- outlet;
- device;
- koneksi;
- konfigurasi;
- incident.

Scope ini diturunkan terutama dari **BR-HQ-11** dan **BR-OPS-16**.

---

## 2. Outlet Readiness Monitoring

Sistem menyediakan informasi kesiapan outlet.

Minimal mencakup:

- status perangkat;
- status koneksi;
- versi konfigurasi.

BRD secara eksplisit menetapkan ketiga aspek tersebut pada **BR-HQ-11**.

---

## 3. Device Status Monitoring

Sistem dapat menampilkan status device yang berasal dari **PRD-19 Device Management**.

PRD-19 bertanggung jawab atas device registration dan device control.

PRD-20 menggunakan informasi tersebut untuk kebutuhan monitoring/support.

---

## 4. Connectivity Monitoring

Sistem menyediakan informasi status konektivitas outlet/device jika informasi tersebut tersedia dari mekanisme monitoring.

Status final dan cara pengukurannya belum ditentukan oleh BRD.

**Referensi BRD: BR-HQ-11.**

---

## 5. Configuration Version Monitoring

Sistem dapat menunjukkan versi konfigurasi yang digunakan outlet.

Tujuannya untuk mengetahui apakah outlet menggunakan konfigurasi yang sesuai.

**BR-HQ-11** secara eksplisit memasukkan versi konfigurasi sebagai bagian dari outlet readiness monitoring.

---

## 6. Incident Management

Sistem mendukung pencatatan dan pemantauan incident operasional.

Incident minimal memiliki:

- identitas incident;
- sumber/area masalah;
- waktu;
- status;
- severity/prioritas jika ditentukan;
- penanggung jawab;
- catatan penanganan.

Detail field incident yang diwajibkan BRD belum ditentukan secara lengkap sehingga sebagian bersifat TBD.

---

## 7. Incident Lifecycle

Sistem mendukung lifecycle incident dari:

```text
Detected
   ↓
Reported
   ↓
Assigned
   ↓
Investigating
   ↓
Resolved
   ↓
Closed
```

Status final perlu disepakati pada tahap SRS/FRD karena BRD hanya menetapkan kebutuhan proses penanganan insiden, bukan state machine teknis.

---

## 8. Support & Escalation

Sistem mendukung proses support dan eskalasi incident.

**BR-OPS-13** menetapkan kebutuhan:

- model dukungan;
- jalur eskalasi;
- tingkat layanan yang disepakati.

Detail SLA dan escalation matrix belum ditentukan secara eksplisit dalam BRD.

---

## 9. Operational Issue Tracking

Incident yang belum selesai dapat dipantau berdasarkan statusnya.

Contoh kategori:

- Open
- In Progress
- Escalated
- Resolved
- Closed

Enum final tetap TBD.

---

## 10. Monitoring Overview

Sistem menyediakan overview untuk membantu user mengetahui:

- jumlah outlet bermasalah;
- jumlah device bermasalah;
- incident aktif;
- incident yang telah dieskalasikan;
- status konektivitas;
- status konfigurasi.

Catatan: daftar metric dashboard final harus mengikuti kebutuhan monitoring yang disepakati dan tidak boleh dianggap sebagai requirement BRD apabila belum disebutkan secara eksplisit.

---

# Out of Scope

## PRD-01 Authentication & Access

- Login.
- Session.
- Authentication.

## PRD-02 Organization & Outlet Management

- CRUD organization.
- CRUD brand.
- CRUD region.
- CRUD outlet.

PRD-20 hanya menggunakan struktur outlet sebagai konteks monitoring.

## PRD-03 User, Role & Permission

- User management.
- Role management.
- Permission management.
- Organization scope management.

PRD-20 menggunakan role dan scope dari PRD-03.

## PRD-16 Approval & Audit

- Approval workflow.
- Audit trail platform.

PRD-20 dapat menampilkan informasi audit/actor jika dibutuhkan untuk support, tetapi audit trail utama tetap menjadi tanggung jawab PRD-16.

## PRD-19 Device Management

- Device registration.
- Device activation/deactivation.
- Register management.
- Device lifecycle utama.

PRD-20 hanya membaca status device untuk monitoring.

## PRD-17 Offline & Synchronization

- Offline transaction.
- Sync engine.
- Conflict resolution.

PRD-20 hanya dapat memonitor kondisi/incident terkait synchronization jika data tersebut tersedia.

## PRD-18 Integration Management

- Provider integration.
- Credential management.
- Integration lifecycle.

PRD-20 hanya memonitor status/error integration jika diperlukan.

## Tidak termasuk

- Remote hardware repair.
- Remote desktop/control device.
- Penggantian hardware.
- Asset procurement.
- Network engineering.
- Infrastruktur cloud secara detail.
- Implementasi observability technology tertentu.
- Incident automation technology tertentu.

BRD tidak menetapkan teknologi monitoring tertentu.

---

# Spesifikasi Field

## Outlet Monitoring

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Outlet | Reference | Harus mengacu outlet valid | Ya | Konteks monitoring | BR-HQ-11 |
| Device Status | Status | Mengikuti PRD-19 | Ya | Status device | BR-HQ-11 |
| Connectivity Status | Status | Enum final TBD | Ya | Status koneksi | BR-HQ-11 |
| Configuration Version | Text / Version | Mengikuti versi konfigurasi | Ya | Versi konfigurasi outlet | BR-HQ-11 |
| Overall Readiness | Status | Formula final TBD | Tidak | Ringkasan readiness | BR-HQ-11 |
| Last Updated | DateTime | Timestamp monitoring | Ya | Informasi freshness | TBD |

## Incident

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Incident ID | Identifier | Unik | Ya | Identitas incident | BR-OPS-16 |
| Title | Text | Ringkas dan jelas | Ya | Judul incident | Derived |
| Description | Text | Menjelaskan masalah | Ya | Detail incident | BR-OPS-16 |
| Source | Enum / Reference | Outlet / Device / Integration / System / TBD | Ya | Sumber masalah | Derived |
| Outlet | Reference | Jika terkait outlet | Kondisional | Konteks outlet | BR-HQ-11 |
| Device | Reference | Jika terkait device | Kondisional | Konteks device | BR-HQ-11 / PRD-19 |
| Status | Enum | Mengikuti lifecycle incident | Ya | Status penanganan | BR-OPS-16 |
| Priority / Severity | Enum | Final TBD | Kondisional | Tingkat urgensi | BR-OPS-13 |
| Assigned To | Reference | Support/owner yang bertanggung jawab | Kondisional | PIC incident | BR-OPS-13 |
| Created At | DateTime | Timestamp | Ya | Waktu incident dibuat | BR-OPS-16 |
| Resolved At | DateTime | Timestamp | Kondisional | Saat resolved | BR-OPS-16 |
| Closed At | DateTime | Timestamp | Kondisional | Saat closed | BR-OPS-16 |
| Notes | Text | Catatan penanganan | Tidak | Support notes | BR-OPS-13 |

### Catatan Field

BRD tidak menentukan secara eksplisit:

- severity enum;
- priority enum;
- SLA per severity;
- incident category;
- escalation level;
- support team structure;
- ticket numbering format;
- monitoring interval;
- heartbeat interval;
- uptime calculation formula;
- alert threshold.

Karena itu hal-hal tersebut tidak dikunci pada PRD.

Detailnya harus ditentukan pada SRS / FRD / operational support policy.

---

# State Monitoring

| Komponen / State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Healthy / Ready | Outlet memenuhi kondisi monitoring | Ditampilkan normal | Monitor | BR-HQ-11 |
| Attention | Terdapat kondisi yang perlu diperiksa | Ditampilkan sebagai perhatian | Review | Derived |
| Issue | Terdapat masalah operasional | Ditampilkan sebagai issue | Create / View Incident | BR-OPS-16 |
| Unknown | Status monitoring belum tersedia | Menampilkan status tidak diketahui | Refresh / Investigate | Derived |
| Incident Open | Incident telah dibuat dan belum ditangani | Masuk queue support | Assign | BR-OPS-16 |
| Incident In Progress | Incident sedang ditangani | Menampilkan PIC/status | Update | BR-OPS-16 |
| Incident Escalated | Incident membutuhkan pihak lebih tinggi | Masuk escalation path | Escalate | BR-OPS-13 |
| Incident Resolved | Masalah sudah ditangani | Menunggu closure | Close | BR-OPS-16 |
| Incident Closed | Penanganan selesai | Tidak masuk active incident | Reopen jika policy mengizinkan | TBD |

---

# Forecasted Impact Metrics

BRD memberikan beberapa target yang relevan dengan operational monitoring, namun tidak semuanya menjadi KPI eksklusif PRD-20.

## Availability

**NBR-01** menetapkan:

- Layanan cloud kritis tersedia minimal 99,9% per bulan di luar maintenance terjadwal.

## Data Freshness

**NBR-04** menetapkan bahwa pada kondisi online normal, data transaksi tersedia di dashboard HQ maksimal 5 menit.

**KPI-01** juga menggunakan target data penjualan outlet di HQ maksimal 5 menit sejak transaksi.

## Recoverability

**NBR-08** menetapkan bahwa target waktu pemulihan layanan kritis dan toleransi kehilangan data harus disepakati dan diuji sebelum production.

PRD-20 dapat menjadi consumer informasi recovery/incident, tetapi target final RTO/RPO tidak ditentukan dalam PRD ini.

## Supportability

**NBR-10** menetapkan bahwa perangkat, browser, sistem operasi, printer, scanner, KDS, dan terminal pembayaran yang didukung harus didokumentasikan dan dapat dipantau.

---

# User Flow

## Alur Monitoring Outlet

```text
Monitoring Dashboard
        ↓
Select Organization / Region / Outlet
        ↓
Load Operational Status
        ↓
Check
├── Device Status
├── Connectivity Status
└── Configuration Version
        ↓
Display Outlet Readiness
        ↓
Issue Detected?
   ├── No → Continue Monitoring
   │
   └── Yes → Create / View Incident
```

**BR-HQ-11** menjadi dasar untuk tiga komponen utama readiness: device, connection, dan configuration version.

---

## Alur Incident

```text
Issue Detected
      ↓
Create Incident
      ↓
Classify / Prioritize
      ↓
Assign Support
      ↓
Investigate
      ↓
Issue Resolved?
   ├── No
   │    ↓
   │  Escalate
   │    ↓
   │  Continue Investigation
   │
   └── Yes
        ↓
     Resolve
        ↓
      Close
```

Flow ini merupakan interpretasi produk dari kebutuhan **BR-OPS-16** dan **BR-OPS-13**. BRD sendiri tidak menetapkan state machine detail tersebut.

---

## Alur Escalation

```text
Incident
   ↓
Assigned Support
   ↓
Issue Can Be Resolved?
   ├── Yes → Resolve
   │
   └── No
        ↓
     Escalate
        ↓
 Higher Support / Owner
        ↓
     Investigate
        ↓
      Resolve
```

Level escalation dan SLA final masih TBD karena BRD hanya mensyaratkan adanya jalur eskalasi dan tingkat layanan yang disepakati.

**Referensi BRD: BR-OPS-13.**

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

- Monitoring Dashboard.
- Outlet Readiness List.
- Outlet Readiness Detail.
- Device Status.
- Connectivity Status.
- Configuration Version.
- Incident List.
- Incident Detail.
- Create Incident.
- Assign Incident.
- Escalation.
- Incident Timeline.
- Incident Resolution.
- Incident Closure.
- Loading State.
- Empty State.
- Error State.
- No Monitoring Data State.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai Management saya ingin melihat kondisi operasional outlet agar dapat mengetahui outlet yang bermasalah. | - Outlet dapat ditampilkan.<br>- Status operasional dapat diketahui.<br>- Data mengikuti scope user. | TBD | High — BR-HQ-11 |
| Sebagai Operations saya ingin melihat status perangkat outlet agar dapat mengetahui perangkat yang bermasalah. | - Device status tersedia.<br>- Device dapat dikaitkan dengan outlet.<br>- Status mengikuti data PRD-19. | TBD | High — BR-HQ-11, PRD-19 |
| Sebagai Operations saya ingin mengetahui status koneksi outlet. | - Connectivity status ditampilkan jika tersedia.<br>- Status dapat menunjukkan kondisi terakhir yang diketahui. | TBD | High — BR-HQ-11 |
| Sebagai Management saya ingin mengetahui versi konfigurasi outlet. | - Configuration version ditampilkan.<br>- Outlet dapat dibandingkan berdasarkan versi jika diperlukan. | TBD | High — BR-HQ-11 |
| Sebagai Support saya ingin membuat incident agar masalah operasional dapat ditangani secara terstruktur. | - Incident memiliki ID unik.<br>- Incident memiliki deskripsi.<br>- Incident memiliki status.<br>- Incident dapat ditugaskan. | TBD | High — BR-OPS-16 |
| Sebagai Support saya ingin memperbarui status incident. | - Status dapat diperbarui sesuai lifecycle.<br>- Perubahan status dapat diketahui. | TBD | High — BR-OPS-16 |
| Sebagai Support saya ingin melakukan eskalasi incident. | - Incident dapat dieskalasikan sesuai escalation path.<br>- PIC/owner dapat diperbarui. | TBD | High — BR-OPS-13 |
| Sebagai Management saya ingin melihat incident yang masih terbuka. | - Active incident dapat ditampilkan.<br>- Status dan PIC dapat diketahui. | TBD | Medium — BR-OPS-16 |
| Sebagai Support saya ingin menutup incident setelah masalah selesai. | - Incident yang telah resolved dapat ditutup sesuai policy.<br>- Status menjadi Closed. | TBD | Medium — BR-OPS-16 |
| Sebagai System saya ingin menjaga operational monitoring agar kondisi sistem dapat diketahui. | - Monitoring mechanism tersedia.<br>- Status monitoring dapat dikonsumsi oleh operational user. | TBD | High — BR-OPS-16 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Monitoring Healthy | "Semua kondisi operasional terpantau normal." | Dashboard |
| Outlet Ready | "Outlet siap beroperasi." | Status |
| Device Issue | "Terdapat perangkat yang memerlukan perhatian." | Warning |
| Connection Issue | "Koneksi outlet mengalami gangguan." | Warning |
| Configuration Issue | "Versi konfigurasi outlet perlu diperiksa." | Warning |
| Incident Created | "Incident berhasil dibuat." | Toast |
| Incident Assigned | "Incident berhasil ditugaskan." | Toast |
| Incident Escalated | "Incident berhasil dieskalasikan." | Toast |
| Incident Resolved | "Incident ditandai sebagai selesai." | Toast |
| Incident Closed | "Incident berhasil ditutup." | Toast |
| No Incident | "Tidak ada incident aktif." | Empty |
| No Monitoring Data | "Data monitoring belum tersedia." | Empty |
| Monitoring Error | "Data monitoring tidak dapat dimuat." | Error |
| Access Restricted | "Anda tidak memiliki hak akses untuk melihat data monitoring ini." | 403 |
| Support Escalation | "Incident ini memerlukan penanganan lebih lanjut." | Warning |

---

# Dependency

## Dependency dari PRD-20

### PRD-01 Authentication & Access

PRD-20 membutuhkan:

- authentication;
- session;
- authenticated user context.

### PRD-02 Organization & Outlet Management

PRD-20 menggunakan:

- organization;
- brand;
- region;
- outlet.

BR-HQ-11 menggunakan outlet sebagai unit yang dipantau.

### PRD-03 User, Role & Permission

PRD-20 membutuhkan:

- role;
- permission;
- organization scope.

PRD-03 secara eksplisit menyatakan bahwa Monitoring & Support membutuhkan role dan scope untuk operational monitoring/support.

### PRD-16 Approval & Audit

PRD-20 membutuhkan informasi audit apabila aktivitas support/incident termasuk aktivitas yang harus ditelusuri.

PRD-16 tetap menjadi owner untuk audit trail.

### PRD-17 Offline & Synchronization

PRD-20 dapat menggunakan informasi synchronization untuk mendeteksi operational issue atau freshness issue.

PRD-17 tetap menjadi owner untuk synchronization.

### PRD-18 Integration Management

PRD-20 dapat menggunakan status integration/error sebagai sumber monitoring.

PRD-18 tetap menjadi owner integration lifecycle.

### PRD-19 Device Management

PRD-20 menggunakan:

- device;
- register;
- device status.

PRD-19 tetap menjadi owner device management.

PRD-10 juga secara eksplisit menyatakan bahwa status device/register dari PRD-19 dapat digunakan untuk operational reporting.

---

# Modul yang Bergantung pada PRD-20

PRD-20 pada dasarnya menjadi consumer/operational support layer, sehingga beberapa modul dapat menyediakan data untuk monitoring.

### PRD-19 Device Management

Menyediakan:

- device status;
- register status;
- device information.

### PRD-17 Offline & Synchronization

Menyediakan informasi terkait:

- synchronization;
- availability;
- freshness;
- conflict/error.

### PRD-18 Integration Management

Menyediakan:

- integration status;
- integration error;
- provider communication status jika tersedia.

### PRD-10 Reporting & Dashboard

PRD-10 dapat menggunakan monitoring/support data untuk operational dashboard.

PRD-10 secara eksplisit mencantumkan PRD-20 sebagai sumber monitoring/support data jika diperlukan dalam operational dashboard.

---

# Boundary Antar Modul

### PRD-19 vs PRD-20

PRD-19:

- Mengelola device.

PRD-20:

- Memantau kondisi device.

Contoh:

```text
PRD-19
Register Device
     ↓
Activate Device
     ↓
Device Status
     ↓
PRD-20
Monitor Device Status
     ↓
Issue Detected
```

---

### PRD-17 vs PRD-20

PRD-17:

- Mengelola offline & synchronization.

PRD-20:

- Memantau issue/condition terkait synchronization.

```text
PRD-17
Sync Engine
     ↓
Sync Status / Error
     ↓
PRD-20
Monitoring
     ↓
Incident
```

---

### PRD-18 vs PRD-20

PRD-18:

- Mengelola integration.

PRD-20:

- Memantau kondisi integration.

```text
PRD-18
Integration
     ↓
Integration Status
     ↓
PRD-20
Monitoring
     ↓
Incident
```

---

### PRD-16 vs PRD-20

PRD-16:

- Approval & Audit.

PRD-20:

- Incident & Support.

Jangan menjadikan incident log sebagai pengganti audit trail.

Jika suatu aktivitas merupakan aktivitas sensitif yang harus diaudit, pencatatannya tetap mengikuti PRD-16 dan BRU-08/BR-OPS-05. BRD menetapkan bahwa aktivitas sensitif harus mencatat pelaku, alasan, waktu, nilai, dan pemberi persetujuan bila dipersyaratkan.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-HQ-11 | Manajemen dapat memantau kesiapan outlet meliputi status perangkat, koneksi, dan versi konfigurasi | Outlet Readiness Monitoring |
| BR-OPS-13 | Bisnis memperoleh model dukungan, jalur eskalasi, dan tingkat layanan yang disepakati | Support & Escalation |
| BR-OPS-16 | Operasional dipantau melalui mekanisme monitoring dan proses penanganan insiden yang disepakati | Operational Monitoring & Incident |
| NBR-01 | Availability layanan cloud kritis minimal 99,9% per bulan di luar maintenance terjadwal | Availability Monitoring |
| NBR-08 | Target recovery dan toleransi kehilangan data disepakati dan diuji | Recovery / Incident Dependency |
| NBR-10 | Perangkat, browser, OS, printer, scanner, KDS, dan terminal pembayaran yang didukung didokumentasikan dan dapat dipantau | Supportability |
| NBR-11 | Audit trail aktivitas sensitif dapat ditelusuri | Audit Dependency |
| BRU-01 | Transaksi memiliki identitas dan konteks yang lengkap | Operational Investigation |
| BRU-08 | Aktivitas sensitif memiliki actor, alasan, waktu, nilai, approval | Audit / Incident Context |
| BRU-12 | Akses data mengikuti role dan organization scope | Monitoring Access |
| KPI-01 | Data penjualan outlet di HQ maksimal 5 menit sejak transaksi | Data Freshness Dependency |
| KPI-05 | 100% refund, void, discount override, cash payout, adjustment memiliki actor, alasan, approval | Audit / Exception Dependency |

BRD secara langsung menetapkan BR-OPS-16 sebagai Must, sementara BR-HQ-11 menjadi requirement penting untuk outlet readiness dan BR-OPS-13 menjadi dasar support/escalation.

---

# Prioritas Requirement

| Requirement | Prioritas BRD | Prioritas PRD |
| :---- | :---- | :---- |
| Operational Monitoring | Must — BR-OPS-16 | P0 |
| Incident Handling | Must — BR-OPS-16 | P0 |
| Outlet Readiness Monitoring | Requirement — BR-HQ-11 | P0 |
| Device Status Monitoring | Requirement — BR-HQ-11 | P0 |
| Connectivity Monitoring | Requirement — BR-HQ-11 | P0 |
| Configuration Version Monitoring | Requirement — BR-HQ-11 | P0 |
| Support Model | Must — BR-OPS-13 | P0 |
| Escalation Path | Must — BR-OPS-13 | P0 |
| SLA Monitoring | Must — BR-OPS-13 | P1 / TBD |
| Compatibility Monitoring | NBR-10 / BR-OPS-15 | P1 |
| Recovery Monitoring | NBR-08 | P1 |
| Automated Alerting | Tidak ditentukan BRD | TBD |
| Remote Device Control | Tidak ditentukan BRD | TBD |
| Advanced Observability | Tidak ditentukan BRD | TBD |
| AI Incident Detection | Tidak ditentukan BRD | TBD |

---

# Catatan Penting untuk Implementasi

PRD-20 tidak mengunci teknologi monitoring.

BRD hanya menetapkan bahwa:

> Operasional harus dipantau melalui mekanisme monitoring dan proses penanganan insiden yang disepakati.

Jadi PRD ini tidak menentukan apakah implementasinya menggunakan:

- application monitoring;
- log monitoring;
- uptime monitoring;
- metrics;
- heartbeat;
- alerting;
- queue monitoring;
- infrastructure monitoring;
- APM;
- observability platform tertentu.

Teknologi tersebut harus ditentukan pada SRS / Solution Architecture / Technical Design.

Begitu juga PRD ini tidak menentukan angka SLA incident karena BRD hanya menyatakan bahwa tingkat layanan yang disepakati harus tersedia.

---

# Catatan Penutup

PRD-020 merupakan turunan dari BRD Sistem POS Multicabang Terpadu v3.0 Corporate, terutama requirement:

- **BR-HQ-11** — Outlet readiness monitoring.
- **BR-OPS-13** — Support model, escalation path, dan service level.
- **BR-OPS-16** — Operational monitoring dan incident handling.
- **NBR-01** — Availability.
- **NBR-08** — Recoverability.
- **NBR-10** — Compatibility & Supportability.
- **NBR-11** — Auditability.
- **BRU-08** — Sensitive activity traceability.
- **BRU-12** — Role dan organization scope.

BRD juga menempatkan BR-OPS-16 sebagai requirement Must, sehingga monitoring dan incident handling merupakan bagian penting dari operasional platform.

PRD-20 harus dipahami sebagai lapisan monitoring dan support, bukan sebagai owner dari data bisnis yang dipantau.

```text
PRD-02
Organization / Outlet
        ↓
PRD-19
Device / Register
        ↓
PRD-17
Synchronization
        ↓
PRD-18
Integration
        ↓
PRD-20
Monitoring & Support
        ↓
Operational Visibility
        ↓
Incident / Support / Escalation
```

Dengan begitu, seluruh 20 PRD yang kita buat sekarang sudah memiliki pembagian responsibility yang jelas: PRD-20 menjadi modul terakhir untuk monitoring kondisi operasional dan penanganan incident/support, sementara sumber data dan proses bisnis tetap dimiliki oleh masing-masing modul.