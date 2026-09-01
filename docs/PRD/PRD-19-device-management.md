# PRD - Unified Multibranch POS Platform - Modul Device Management

# [PRD-019] - Device Management

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Device Management | Super Admin, Organization Admin, Outlet Manager, IT / Support | Web / POS | P0 / Must Have | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner / Head of Technology |
| Approver | Project Manager / Business Owner |
| Contributor | Business Analyst, Frontend Developer, Backend Developer, QA Engineer, DevOps / IT Support |
| Informed | Outlet Manager, Cashier, Operations, Finance, Stakeholder |

---

# Background Context

Device Management merupakan modul yang mengatur perangkat yang digunakan dalam operasional POS pada setiap outlet.

BRD menetapkan bahwa bisnis harus dapat mengelola register dan perangkat yang terdaftar pada setiap outlet melalui **BR-HQ-03**. BRD juga menetapkan melalui **BR-OPS-04** bahwa perangkat yang digunakan untuk transaksi harus terdaftar dan dapat dinonaktifkan oleh bisnis.

Selain itu, BRD menetapkan kebutuhan matriks kompatibilitas perangkat kasir, printer, scanner, KDS, dan terminal pembayaran melalui **BR-OPS-15**.

Modul ini menjadi fondasi agar perangkat yang digunakan dalam operasional POS dapat diketahui, dikaitkan dengan outlet/register, dan dikendalikan statusnya.

---

# Problem Definition

## Apa problem / job yang dituju?

Bisnis membutuhkan kontrol terhadap perangkat yang digunakan untuk menjalankan transaksi dan operasional outlet.

Tanpa device registration, sistem tidak memiliki dasar untuk mengetahui:

- perangkat mana yang digunakan;
- perangkat tersebut berada di outlet mana;
- register mana yang digunakan;
- apakah perangkat masih aktif;
- apakah perangkat diperbolehkan digunakan untuk transaksi.

## Siapa yang menghadapi problem ini & seberapa penting?

- Super Admin
- Organization Admin
- Outlet Manager
- IT / Support
- Cashier
- Operations

Modul ini merupakan **P0 / Must Have** karena **BR-OPS-04** berstatus **Must** dan menyatakan perangkat transaksi harus terdaftar serta dapat dinonaktifkan.

## Bagaimana mereka menyelesaikannya hari ini?

BRD tidak menjelaskan mekanisme existing yang digunakan untuk mengelola perangkat.

Karena itu PRD ini tidak mengasumsikan apakah sebelumnya bisnis menggunakan:

- spreadsheet;
- inventaris manual;
- aplikasi lain;
- pencatatan serial number manual;
- atau metode lainnya.

---

# Jobs To Be Done

- Sebagai Administrator, saya ingin mendaftarkan perangkat agar hanya perangkat yang dikenal sistem yang dapat digunakan.
  - **Referensi BRD: BR-OPS-04.**

- Sebagai Administrator, saya ingin menghubungkan perangkat dengan outlet agar lokasi perangkat dapat diketahui.
  - **Referensi BRD: BR-HQ-03.**

- Sebagai Administrator, saya ingin menghubungkan perangkat dengan register agar transaksi dapat ditelusuri ke perangkat operasional.
  - **Referensi BRD: BR-HQ-03, BRU-01.**

- Sebagai Outlet Manager, saya ingin melihat perangkat yang terdaftar di outlet saya.
  - **Referensi BRD: BR-HQ-03.**

- Sebagai Administrator, saya ingin menonaktifkan perangkat agar perangkat yang tidak lagi digunakan tidak dapat melakukan transaksi.
  - **Referensi BRD: BR-OPS-04.**

- Sebagai IT / Support, saya ingin mengetahui status perangkat untuk membantu troubleshooting.
  - **Referensi BRD: BR-OPS-04.**

- Sebagai bisnis, saya ingin mengetahui kompatibilitas perangkat yang digunakan pada operasional POS.
  - **Referensi BRD: BR-OPS-15.**

---

# Scope of Work

## 1. Device Registration

Sistem dapat mendaftarkan perangkat yang akan digunakan dalam operasional.

Device harus memiliki identitas yang dapat digunakan untuk membedakannya dari perangkat lain.

Requirement ini merupakan turunan dari **BR-OPS-04**.

---

## 2. Register Management

Sistem dapat mengelola register yang digunakan pada outlet.

Register menjadi konteks operasional tempat perangkat digunakan.

**BR-HQ-03** secara eksplisit mencakup pengelolaan register dan perangkat yang terdaftar pada setiap outlet.

---

## 3. Device–Register Association

Sistem dapat menghubungkan perangkat dengan register.

Tujuannya agar transaksi dapat memiliki konteks register dan perangkat yang jelas.

**BRU-01** menetapkan bahwa transaksi final harus memiliki identitas unik, outlet, register, business date, kasir, kanal sumber, dan nilai yang dapat ditelusuri.

---

## 4. Device–Outlet Association

Setiap perangkat harus memiliki konteks outlet.

Hal ini mengikuti struktur organisasi/outlet yang dikelola **PRD-02**.

---

## 5. Device Status Management

Sistem dapat mengelola status perangkat.

Status minimal:

- Active
- Inactive

Status Inactive penting karena **BR-OPS-04** menyatakan perangkat yang digunakan bertransaksi harus dapat dinonaktifkan oleh bisnis.

Status tambahan seperti Maintenance atau Blocked belum ditentukan BRD dan bersifat TBD.

---

## 6. Device Activation / Deactivation

Administrator dapat:

- mengaktifkan perangkat;
- menonaktifkan perangkat.

Perangkat yang dinonaktifkan tidak boleh digunakan untuk transaksi.

**Referensi BRD: BR-OPS-04.**

---

## 7. Device Information

Sistem menyimpan informasi dasar perangkat untuk kebutuhan:

- identifikasi;
- outlet;
- register;
- status;
- support;
- compatibility.

---

## 8. Device Compatibility

Sistem perlu mendukung informasi kompatibilitas perangkat yang digunakan pada operasional.

**BR-OPS-15** secara eksplisit mencakup:

- perangkat kasir;
- printer;
- scanner;
- KDS;
- terminal pembayaran.

Detail matriks compatibility belum ditentukan secara rinci oleh BRD.

---

## 9. Device Operational Context

Device digunakan sebagai bagian dari konteks operasional POS.

PRD-06 menegaskan bahwa device registration dan device control berada pada PRD-19.

---

# Out of Scope

- POS transaction lifecycle.
  - **PRD-06 POS & Order Management.**

- Payment lifecycle.
  - **PRD-07 Payment Management.**

- Shift lifecycle.
  - **PRD-08 Shift & Cash Management.**

- Offline synchronization.
  - **PRD-17 Offline & Synchronization.**

- External provider integration.
  - **PRD-18 Integration Management.**

- User, role, dan permission secara penuh.
  - **PRD-03 User, Role & Permission.**

- Organization dan outlet master secara penuh.
  - **PRD-02 Organization & Outlet Management.**

- Monitoring platform secara penuh.
  - **PRD-20 Monitoring & Support.**

- Device repair / physical maintenance.

- Asset accounting.

- Procurement perangkat.

- Inventory spare part perangkat.

BRD tidak memberikan requirement khusus bahwa PRD-19 harus menjadi asset management system.

---

# Spesifikasi Field

## Register

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Register ID | Identifier | Unik | Ya | Identitas register | BR-HQ-03, BRU-01 |
| Register Name / Number | Text | Harus dapat dibedakan dalam outlet | Ya | Identitas operasional | BR-HQ-03 |
| Organization | Reference | Mengikuti organization | Ya | Scope organisasi | BR-HQ-12 |
| Outlet | Reference | Harus mengacu outlet | Ya | Lokasi register | BR-HQ-03 |
| Status | Enum | Active / Inactive | Ya | Lifecycle register | TBD |

## Device

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Device ID | Identifier | Unik | Ya | Identitas internal device | BR-OPS-04 |
| Device Name | Text | Nama perangkat | Ya | Identifikasi perangkat | Derived |
| Device Type | Enum | POS / Printer / Scanner / KDS / Payment Terminal / lainnya sesuai scope | Ya | Tipe perangkat | BR-OPS-15 |
| Serial Number | Text | Jika tersedia | Kondisional | Identitas hardware | Derived |
| Organization | Reference | Mengikuti organization scope | Ya | Scope organisasi | BRU-12 |
| Outlet | Reference | Mengacu outlet | Ya | Lokasi device | BR-HQ-03 |
| Register | Reference | Mengacu register jika relevan | Kondisional | Register context | BR-HQ-03, BRU-01 |
| Status | Enum | Active / Inactive | Ya | Status device | BR-OPS-04 |
| Compatibility Status | Enum | Sesuai matriks compatibility | Kondisional | Detail TBD | BR-OPS-15 |
| Last Activity | DateTime | Jika tersedia | Tidak | Operational context | TBD |

### Catatan Field

BRD tidak menentukan:

- format Device ID;
- format Register ID;
- serial number wajib atau tidak;
- MAC address;
- IP address;
- device fingerprint;
- operating system;
- browser;
- hardware specification;
- device certificate;
- device token;
- pairing mechanism.

Karena itu field-field teknis tersebut tidak dikunci dalam PRD.

Detail implementasi harus ditentukan pada SRS, architecture, dan technical design.

---

# Device State

| Komponen / State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Unregistered | Device belum terdaftar | Tidak boleh digunakan untuk transaksi | Register | BR-OPS-04 |
| Active | Device terdaftar dan aktif | Dapat digunakan sesuai kewenangan | Use / Manage | BR-OPS-04 |
| Inactive | Device dinonaktifkan | Tidak dapat digunakan untuk transaksi | Activate | BR-OPS-04 |
| Compatibility Warning | Device memiliki masalah compatibility | Penggunaan mengikuti policy | Review | BR-OPS-15 |
| Maintenance | Device sedang diperbaiki | Tidak digunakan sementara | Restore | TBD |

Catatan: Maintenance belum ditentukan BRD sehingga status ini bersifat TBD.

---

# Forecasted Impact Metrics

BRD tidak memberikan KPI numerik khusus untuk device management.

Karena itu PRD-19 tidak membuat target numerik baru.

Metric yang dapat digunakan setelah implementasi ditentukan pada tahap KPI/operational monitoring, misalnya:

- Persentase perangkat transaksi yang telah terdaftar.
- Jumlah perangkat inactive.
- Jumlah device dengan compatibility issue.
- Jumlah device yang mengalami operational issue.

Target angka: TBD.

---

# User Flow

## Alur Register Device

```text
Device Management
       ↓
Select Outlet
       ↓
Select / Create Register
       ↓
Register Device
       ↓
Input Device Information
       ↓
Validate
       ↓
Save
       ↓
Device Active
```

---

## Alur Device Deactivation

```text
Device Active
      ↓
Administrator Select Device
      ↓
Deactivate
      ↓
Confirmation
      ↓
Device Inactive
      ↓
Device Tidak Dapat Digunakan untuk Transaksi
```

Flow ini merupakan implementasi langsung dari kebutuhan **BR-OPS-04** bahwa perangkat transaksi harus dapat dinonaktifkan oleh bisnis.

---

## Alur Device Activation

```text
Device Inactive
      ↓
Administrator Select Device
      ↓
Activate
      ↓
Validate
      ↓
Device Active
```

---

## Alur Device → Register

```text
Organization
     ↓
Outlet
     ↓
Register
     ↓
Device
```

Konteks tersebut penting karena transaksi final pada **BRU-01** harus memiliki outlet dan register yang dapat ditelusuri.

---

## Alur Compatibility

```text
Device
  ↓
Identify Device Type
  ↓
Check Compatibility Matrix
  ↓
Compatible
  ├── Yes → Available
  │
  └── No → Compatibility Warning
```

Matriks final perangkat belum dijabarkan dalam BRD.

**Referensi BRD: BR-OPS-15.**

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

- Device List.
- Register List.
- Device Detail.
- Register Detail.
- Register Device.
- Assign Device to Register.
- Assign Device to Outlet.
- Activate Device.
- Deactivate Device.
- Confirmation Deactivation.
- Compatibility Information.
- Compatibility Warning.
- Active State.
- Inactive State.
- Unregistered State.
- Loading State.
- Empty State.
- Error State.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai Administrator saya ingin mendaftarkan perangkat agar perangkat dapat digunakan untuk transaksi. | - Device memiliki identitas.<br>- Device memiliki outlet.<br>- Device dapat dikaitkan dengan register jika diperlukan.<br>- Device berhasil terdaftar. | TBD | High — BR-OPS-04 |
| Sebagai Administrator saya ingin mengelola register pada outlet. | - Register memiliki identitas.<br>- Register terkait dengan outlet.<br>- Register dapat digunakan sebagai konteks transaksi. | TBD | High — BR-HQ-03 |
| Sebagai Administrator saya ingin menghubungkan device dengan register. | - Device dapat dikaitkan dengan register.<br>- Hubungan device-register dapat ditampilkan. | TBD | High — BR-HQ-03, BRU-01 |
| Sebagai Outlet Manager saya ingin melihat perangkat yang terdaftar di outlet. | - Device dapat difilter berdasarkan outlet.<br>- Status device dapat diketahui. | TBD | Medium — BR-HQ-03 |
| Sebagai Administrator saya ingin menonaktifkan device agar device yang tidak digunakan tidak dapat bertransaksi. | - Device dapat dinonaktifkan.<br>- Status berubah menjadi inactive.<br>- Device inactive tidak dapat digunakan untuk transaksi. | TBD | High — BR-OPS-04 |
| Sebagai Administrator saya ingin mengaktifkan kembali device yang valid. | - Device inactive dapat diaktifkan kembali sesuai kewenangan.<br>- Status menjadi active. | TBD | Medium — Derived |
| Sebagai IT / Support saya ingin mengetahui informasi device untuk membantu troubleshooting. | - Device memiliki informasi identifikasi.<br>- Outlet/register dapat diketahui.<br>- Status device dapat diketahui. | TBD | Medium |
| Sebagai bisnis saya ingin mengetahui kompatibilitas perangkat yang digunakan. | - Device type dapat diketahui.<br>- Compatibility information dapat ditampilkan jika tersedia. | TBD | Medium — BR-OPS-15 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Device Registered | "Perangkat berhasil didaftarkan." | Toast |
| Register Created | "Register berhasil dibuat." | Toast |
| Device Assigned | "Perangkat berhasil dikaitkan dengan register." | Toast |
| Device Activated | "Perangkat berhasil diaktifkan." | Toast |
| Device Deactivated | "Perangkat berhasil dinonaktifkan." | Toast |
| Deactivation Confirmation | "Apakah Anda yakin ingin menonaktifkan perangkat ini?" | Confirmation |
| Device Inactive | "Perangkat ini sedang tidak aktif dan tidak dapat digunakan untuk transaksi." | Warning |
| Unregistered Device | "Perangkat belum terdaftar pada sistem." | Error |
| Compatibility Warning | "Perangkat ini memiliki masalah kompatibilitas." | Warning |
| Device Not Found | "Perangkat tidak ditemukan." | Error |
| Register Not Found | "Register tidak ditemukan." | Error |
| Empty Device | "Belum ada perangkat yang terdaftar." | Empty |
| Empty Register | "Belum ada register pada outlet ini." | Empty |
| Forbidden | "Anda tidak memiliki hak akses untuk mengelola perangkat." | 403 |

---

# Dependency

## Dependency dari PRD-19

### PRD-01 Authentication & Access

PRD-19 membutuhkan authentication untuk memastikan hanya user yang login dapat mengakses device management.

PRD-01 juga mencantumkan PRD-19 sebagai dependency untuk kontrol akses terhadap perangkat yang digunakan untuk transaksi.

### PRD-02 Organization & Outlet Management

PRD-02 menyediakan:

- Organization.
- Brand.
- Region.
- Outlet.

PRD-19 menggunakan outlet sebagai konteks device.

PRD-02 secara eksplisit menyatakan detail register dan device berada pada PRD-19.

### PRD-03 User, Role & Permission

PRD-03 menyediakan role, permission, dan organization scope untuk menentukan siapa yang dapat mengelola device/register.

PRD-03 secara eksplisit menyatakan PRD-19 membutuhkan role dan scope untuk pengelolaan device/register.

### PRD-06 POS & Order Management

PRD-06 menggunakan device dan register sebagai konteks transaksi.

PRD-06 menetapkan bahwa setiap order memiliki field Register, dan device registration/control berada pada PRD-19.

### PRD-07 Payment Management

Payment terminal merupakan salah satu jenis perangkat yang tercakup dalam compatibility requirement BR-OPS-15.

PRD-07 tetap bertanggung jawab atas payment lifecycle.

### PRD-08 Shift & Cash Management

Shift kasir menggunakan register/device context.

PRD-08 secara eksplisit menyatakan PRD-19 menyediakan register/device context yang digunakan oleh shift.

### PRD-17 Offline & Synchronization

Offline transaction membutuhkan device/register context agar transaksi offline tetap dapat ditelusuri.

PRD-17 tetap bertanggung jawab atas offline dan synchronization.

### PRD-18 Integration Management

Integration dengan payment terminal/provider berada pada PRD-18.

PRD-19 hanya mengelola device context.

### PRD-20 Monitoring & Support

PRD-20 menggunakan informasi device untuk operational monitoring dan support.

---

# Modul yang Bergantung pada PRD-19

### PRD-06 POS & Order Management

Membutuhkan:

- register;
- device;
- device status.

Setiap order memiliki konteks register.

### PRD-07 Payment Management

Membutuhkan payment terminal/device context jika digunakan.

### PRD-08 Shift & Cash Management

Membutuhkan register/device context untuk operasional shift.

### PRD-17 Offline & Synchronization

Membutuhkan device/register context untuk transaksi offline.

### PRD-18 Integration Management

Dapat membutuhkan device context untuk integration tertentu.

### PRD-20 Monitoring & Support

Membutuhkan informasi device untuk troubleshooting dan monitoring.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-HQ-03 | Bisnis harus dapat mengelola register dan perangkat yang terdaftar pada setiap outlet | Register Management, Device Registration |
| BR-OPS-04 | Perangkat yang digunakan bertransaksi harus terdaftar dan dapat dinonaktifkan oleh bisnis | Device Registration, Activation/Deactivation |
| BR-OPS-15 | Bisnis memperoleh matriks kompatibilitas perangkat kasir, printer, scanner, KDS, dan terminal pembayaran | Device Compatibility |
| BRU-01 | Transaksi final harus memiliki identitas unik, outlet, register, business date, kasir, channel, dan nilai | Device/Register Context |
| BRU-08 | Aktivitas sensitif mencatat pelaku, alasan, waktu, nilai, dan approval | Device Deactivation / Audit Dependency |
| BRU-12 | Akses data mengikuti role dan organization scope | Device Access |
| BR-OPS-01 | Akses sistem berdasarkan role dan cakupan organisasi | Access Control |
| BR-OPS-05 | Aktivitas sensitif harus memiliki audit trail | Audit Dependency |
| BR-OPS-16 | Operasional dipantau melalui monitoring dan incident handling | Monitoring Dependency |

Requirement inti BR-HQ-03 dan BR-OPS-04 berasal langsung dari BRD.

---

# Boundary Antar Modul

Agar tidak terjadi overlap:

### PRD-02 — Organization & Outlet Management

Bertanggung jawab atas:

- Organization.
- Brand.
- Region.
- Outlet.
- Warehouse.

PRD-19 hanya menggunakan outlet sebagai konteks device.

### PRD-03 — User, Role & Permission

Bertanggung jawab atas:

- User.
- Role.
- Permission.
- Organization scope.

PRD-19 menggunakan authorization tersebut.

### PRD-19 — Device Management

Bertanggung jawab atas:

- Register.
- Device registration.
- Device information.
- Device → outlet association.
- Device → register association.
- Device status.
- Device activation/deactivation.
- Device compatibility context.

### PRD-06 — POS & Order Management

Bertanggung jawab atas:

- Order.
- Transaction.
- POS lifecycle.

PRD-06 menggunakan register/device context dari PRD-19.

### PRD-07 — Payment Management

Bertanggung jawab atas:

- Payment.
- Payment status.
- Payment lifecycle.

PRD-19 hanya menyediakan device/terminal context.

### PRD-18 — Integration Management

Bertanggung jawab atas:

- Provider integration.
- External communication.
- Integration configuration.

PRD-19 tidak mengelola provider integration.

### PRD-20 — Monitoring & Support

Bertanggung jawab atas:

- Monitoring.
- Incident.
- Support.
- Escalation.

PRD-19 menyediakan informasi device yang diperlukan untuk monitoring.

---

## Contoh Boundary POS

```text
PRD-02
Outlet
  ↓
PRD-19
Register
  ↓
PRD-19
Device
  ↓
PRD-06
POS Transaction
  ↓
Transaction Context
  ├── Outlet
  ├── Register
  └── Device
```

BRU-01 mengharuskan transaksi final memiliki identitas dan konteks outlet/register yang dapat ditelusuri.

---

## Contoh Boundary Shift

```text
PRD-19
Register / Device
       ↓
PRD-08
Open Shift
       ↓
Cashier Transaction
       ↓
Close Shift
```

PRD-08 secara eksplisit menggunakan register/device context yang disediakan PRD-19.

---

## Contoh Device Deactivation

```text
Device Active
      ↓
Administrator
      ↓
Deactivate
      ↓
Device Inactive
      ↓
POS Access Denied
      ↓
No New Transaction
```

Requirement utamanya adalah BR-OPS-04: perangkat transaksi harus terdaftar dan dapat dinonaktifkan oleh bisnis.

---

# Prioritas Requirement

| Requirement | Prioritas BRD | Prioritas PRD |
| :---- | :---- | :---- |
| Register Management | Must — BR-HQ-03 | P0 |
| Device Registration | Must — BR-OPS-04 | P0 |
| Device Activation / Deactivation | Must — BR-OPS-04 | P0 |
| Device → Outlet Association | Must — BR-HQ-03 | P0 |
| Device → Register Association | Must — BR-HQ-03 / BRU-01 | P0 |
| Device Status | Turunan BR-OPS-04 | P0 |
| Device Compatibility Matrix | Should — BR-OPS-15 | P1 |
| Device Maintenance State | Tidak ditentukan BRD | TBD |
| Hardware Monitoring | Tidak ditentukan BRD | TBD |
| Remote Device Control | Tidak ditentukan BRD | TBD |
| Device Auto-registration | Tidak ditentukan BRD | TBD |
| Device Fingerprinting | Tidak ditentukan BRD | TBD |

---

# Catatan Penting untuk Implementasi

PRD-19 tidak mengunci teknologi atau mekanisme device identification.

BRD hanya menetapkan kebutuhan bisnis bahwa perangkat yang digunakan untuk transaksi harus:

- terdaftar;
- dapat dikaitkan dengan konteks operasional;
- dapat dinonaktifkan oleh bisnis.

Jadi PRD ini tidak menentukan apakah implementasinya menggunakan:

- device token;
- UUID;
- MAC address;
- browser fingerprint;
- hardware fingerprint;
- certificate;
- JWT;
- API key;
- local agent;
- native application.

Hal tersebut harus ditentukan pada dokumen teknis.

Begitu juga BRD tidak menentukan bagaimana device "pairing" dengan register dilakukan.

## Catatan Kompatibilitas

BRD hanya menetapkan kebutuhan bahwa bisnis memperoleh matriks kompatibilitas perangkat kasir, printer, scanner, KDS, dan terminal pembayaran.

Jadi PRD-19 belum menetapkan:

```text
Device A
→ Windows 11
→ Browser X
→ Printer Y
→ Scanner Z
```

karena data tersebut belum diberikan oleh BRD.

Matriks kompatibilitas aktual harus dibuat setelah daftar perangkat dan environment implementasi ditentukan.

---

# Catatan Penutup

PRD-019 merupakan turunan dari BRD Sistem POS Multicabang Terpadu v3.0 Corporate, terutama:

- **BR-HQ-03** — Pengelolaan register dan perangkat pada setiap outlet.
- **BR-OPS-04** — Perangkat transaksi wajib terdaftar dan dapat dinonaktifkan.
- **BR-OPS-15** — Matriks kompatibilitas perangkat.
- **BRU-01** — Transaction traceability melalui outlet dan register.
- **BRU-08** — Traceability aktivitas sensitif.
- **BRU-12** — Role dan organization scope.
- **BR-OPS-05** — Audit trail aktivitas sensitif.
- **BR-OPS-16** — Monitoring dan incident handling.

BRD dan PRD lain yang sudah dibuat juga konsisten menempatkan device registration dan device control di PRD-19. PRD-02 menyerahkan pengelolaan register/device ke PRD-19, PRD-06 menyerahkan device registration/control ke PRD-19, dan PRD-08 menggunakan register/device context dari PRD-19.

Inti PRD-19:

```text
Organization
     ↓
Outlet
     ↓
Register
     ↓
Device
     ↓
Active / Inactive
     ↓
POS Operational Usage
```

Jadi PRD-19 bukan modul transaksi POS dan bukan modul hardware inventory. Fokusnya adalah memastikan register dan perangkat yang digunakan dalam operasional POS terdaftar, memiliki konteks outlet/register yang jelas, dapat dikendalikan statusnya, dan memiliki informasi kompatibilitas yang diperlukan.