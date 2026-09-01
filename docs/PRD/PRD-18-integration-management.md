# PRD - Unified Multibranch POS Platform - Modul Integration Management

# [PRD-018] - Integration Management

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Integration Management | Head of Technology, Administrator, Head of Finance, Operations | Web / Backend | P0 / Must Have | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner / Head of Technology |
| Approver | Head of Technology / Head of Finance |
| Contributor | Business Analyst, Backend Developer, Frontend Developer, QA Engineer, DevOps |
| Informed | Head of Operations, Finance, Internal Audit, Stakeholder |

---

# Background Context

Integration Management merupakan modul yang menangani keterhubungan sistem dengan pihak ketiga yang dibutuhkan oleh operasional POS, terutama payment provider, bank, e-wallet, marketplace, dan channel eksternal.

BRD memasukkan integrasi payment, marketplace, dan accounting sebagai bagian dari kebutuhan sistem. BRD juga menetapkan bahwa kredensial integrasi pihak ketiga harus dikelola dan dirotasi sesuai kebijakan keamanan.

Pada sisi POS, marketplace order harus dapat masuk ke alur order yang sama tanpa input ulang.

Pada sisi pembayaran dan finance, integrasi diperlukan agar payment digital dan marketplace dapat berhubungan dengan provider serta settlement yang kemudian digunakan untuk rekonsiliasi.

---

# Problem Definition

## Apa problem / job yang dituju?

Sistem membutuhkan mekanisme integrasi yang terkontrol agar data dan transaksi dari pihak ketiga dapat masuk atau keluar dari sistem tanpa proses input ulang yang tidak diperlukan.

Integrasi juga harus memiliki pengelolaan kredensial yang aman serta mampu menyediakan data yang dibutuhkan oleh proses payment, marketplace, dan reconciliation.

## Siapa yang menghadapi problem ini & seberapa penting?

- Head of Technology
- Administrator
- Head of Finance
- Operations
- Finance User
- Outlet

Modul ini merupakan **P0 / Must Have** karena integrasi merupakan bagian penting dari target sistem dan **BR-OPS-07** berstatus **Must**.

## Bagaimana mereka menyelesaikannya hari ini?

BRD menyebutkan bahwa rekonsiliasi payment, marketplace, dan jurnal sebelumnya dilakukan secara manual.

BRD juga mencatat bahwa payment provider dan marketplace merupakan dependency eksternal yang bergantung pada provider, API, kredensial, wilayah, paket berlangganan, dan kebijakan pihak ketiga.

---

# Jobs To Be Done

- Sebagai bisnis, saya ingin sistem dapat terhubung dengan payment provider agar pembayaran digital dapat diproses.
  - **Referensi BRD: AS-02.**

- Sebagai bisnis, saya ingin sistem dapat menerima marketplace order tanpa input ulang.
  - **Referensi BRD: BR-POS-05.**

- Sebagai Finance, saya ingin data payment dari provider tersedia untuk settlement dan reconciliation.
  - **Referensi BRD: BR-FIN-07.**

- Sebagai Finance, saya ingin penerimaan marketplace dapat digunakan untuk rekonsiliasi settlement, komisi, dan potongan.
  - **Referensi BRD: BR-FIN-08.**

- Sebagai Administrator, saya ingin kredensial integrasi pihak ketiga dikelola secara aman.
  - **Referensi BRD: BR-OPS-07.**

- Sebagai Technology, saya ingin integration dapat dipantau statusnya sehingga masalah koneksi dengan pihak ketiga dapat diketahui.
  - **Referensi BRD: BR-OPS-16.**

---

# Scope of Work

## 1. Integration Configuration

Sistem menyediakan konfigurasi untuk integration pihak ketiga yang digunakan oleh sistem.

Jenis integration yang relevan dengan BRD meliputi:

- Payment provider.
- QRIS provider.
- Bank.
- E-wallet.
- Marketplace.
- Accounting.

BRD menyebut payment, marketplace, dan accounting sebagai area integrasi.

---

## 2. Payment Integration

Integration Management menangani konektivitas dengan provider yang digunakan untuk payment digital.

PRD-07 tetap bertanggung jawab atas payment lifecycle, sedangkan PRD-18 menangani integrasi dengan provider.

Flow konseptual:

```text
PRD-07
Payment Request
      ↓
PRD-18
Payment Provider
      ↓
Provider Result
      ↓
PRD-07
Payment Status
```

PRD-07 secara eksplisit menempatkan detail integrasi provider pada PRD-18.

**Referensi BRD: AS-02.**

---

## 3. Marketplace Integration

Sistem dapat menerima order dari marketplace dan memasukkannya ke alur order yang sama tanpa input ulang.

Requirement ini berasal dari **BR-POS-05 — Should**.

Flow:

```text
Marketplace
     ↓
PRD-18 Integration
     ↓
External Order Data
     ↓
PRD-06 POS & Order Management
     ↓
Unified Order Flow
```

**Referensi BRD: BR-POS-05.**

---

## 4. Accounting Integration

Integration Management menyediakan konektivitas yang diperlukan untuk mengirim atau menerima data dari sistem accounting.

BRD menetapkan bahwa sistem tidak membangun sistem akuntansi penuh. Scope sistem adalah integrasi dan pencatatan transaksi operasional.

---

## 5. Credential Management

Kredensial integration pihak ketiga harus dikelola sesuai kebijakan keamanan.

BRD secara eksplisit menyatakan:

> Kredensial integrasi pihak ketiga harus dikelola dan dirotasi sesuai kebijakan keamanan.

**Referensi BRD: BR-OPS-07.**

Detail mengenai metode penyimpanan, encryption, secret manager, atau mekanisme rotation belum ditentukan BRD.

---

## 6. Integration Status

Sistem perlu mengetahui status integration sehingga integration yang tidak tersedia dapat diketahui.

Status final belum ditentukan BRD.

State minimal yang dapat digunakan pada level PRD:

- Active.
- Inactive.
- Error.
- Configuration Required.

Enum final TBD.

---

## 7. Integration Monitoring Context

Integration harus menyediakan informasi yang dapat digunakan untuk mengetahui apakah koneksi pihak ketiga berjalan atau mengalami masalah.

BRD menyatakan operasional harus dipantau melalui mekanisme monitoring dan proses penanganan insiden yang disepakati.

Detail monitoring teknis berada pada **PRD-20 Monitoring & Support**.

**Referensi BRD: BR-OPS-16.**

---

## 8. Provider Reference & Transaction Traceability

Data dari integration harus dapat ditelusuri kembali ke transaksi internal.

Konteks transaksi final harus memiliki identitas unik, outlet, register, business date, cashier, source channel, dan nilai yang dapat ditelusuri.

Untuk payment digital, provider reference dan settlement reference digunakan sebagai bagian dari traceability.

**Referensi BRD: BRU-01.**

---

# Out of Scope

- Payment lifecycle.
  - **PRD-07 Payment Management.**

- Order lifecycle.
  - **PRD-06 POS & Order Management.**

- Accounting system penuh.
  - BRD secara eksplisit mengecualikan pengembangan sistem accounting penuh.

- Finance reconciliation secara penuh.
  - **PRD-15 Finance & Reconciliation.**

- Offline synchronization.
  - **PRD-17 Offline & Synchronization.**

- Device/register management.
  - **PRD-19 Device Management.**

- Monitoring dan support platform secara penuh.
  - **PRD-20 Monitoring & Support.**

- Marketplace aggregator yang menggantikan seluruh seller center pihak ketiga.
  - BRD menempatkannya di luar scope.

- Payment acquiring.
  - BRD menempatkannya di luar scope sistem.

- Core banking.
  - Di luar scope.

- Penyimpanan raw card data.
  - Di luar scope dan bertentangan dengan ketentuan keamanan kartu pada BRD.

---

# Spesifikasi Field

## Integration

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Integration ID | Identifier | Unik | Ya | Identitas integration | Derived |
| Integration Name | Text | Nama integration | Ya | Label integration | Derived |
| Integration Type | Enum | Payment / Marketplace / Accounting / lainnya sesuai scope | Ya | Daftar final TBD | BRD Scope |
| Provider | Reference / Text | Mengacu provider pihak ketiga | Ya | Provider final TBD | AS-02, AS-03 |
| Organization Scope | Reference | Mengikuti organization scope | Ya | Sesuai hak akses | BRU-12 |
| Outlet Scope | Reference | Jika integration berlaku per outlet | Kondisional | Scope integration | AS-03 |
| Status | Enum | Lifecycle integration | Ya | Enum final TBD | Derived |
| Credential Status | Enum | Status credential integration | Ya | Detail final TBD | BR-OPS-07 |
| Last Credential Rotation | DateTime | Waktu rotation terakhir jika tersedia | Kondisional | Security tracking | BR-OPS-07 |
| Provider Reference | String | Reference dari pihak ketiga | Kondisional | Untuk traceability | BR-FIN-07 |
| Last Sync / Communication At | DateTime | Waktu komunikasi terakhir | Kondisional | Monitoring context | TBD |
| Error Status | Text / Reference | Informasi error | Kondisional | Detail final TBD | BR-OPS-16 |

### Catatan Field

BRD tidak menentukan:

- format Integration ID;
- provider tertentu;
- API endpoint;
- API version;
- webhook URL;
- authentication protocol;
- credential storage mechanism;
- encryption algorithm;
- retry mechanism;
- timeout;
- rate limit;
- payload schema.

Detail tersebut diturunkan ke SRS, API contract, solution architecture, dan technical design.

BRD secara eksplisit membatasi detail teknis seperti API, retry, error code, dan spesifikasi teknis ke dokumen turunan.

---

# Integration State

| Komponen / State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Configuration Required | Integration belum dikonfigurasi lengkap | Tidak digunakan | Configure | Derived |
| Active | Integration tersedia dan aktif | Request dapat diproses | Use / View | BR-OPS-07 |
| Inactive | Integration dinonaktifkan | Request tidak dikirim | Activate | Derived |
| Error | Integration mengalami masalah | Request dapat gagal / ditahan sesuai flow | Investigate | BR-OPS-16 |
| Credential Expired / Invalid | Credential tidak valid | Integration tidak dapat digunakan | Update Credential | BR-OPS-07 |
| Provider Unavailable | Provider tidak tersedia | Request tidak mendapatkan response | Monitor / Resolve | AS-02 / AS-03 |

Catatan: state di atas merupakan representasi produk dari kebutuhan integration. BRD tidak menetapkan enum lifecycle final.

---

# Forecasted Impact Metrics

PRD-18 tidak membuat KPI teknis baru yang tidak terdapat pada BRD.

Metric bisnis yang berkaitan:

## KPI-02 — Waktu Rekonsiliasi Harian

Target:

- Maksimal 4 jam kerja setelah business day ditutup.

Integration payment dan marketplace menjadi salah satu dependency agar data settlement dapat tersedia untuk proses reconciliation.

## KPI-06 — Otomasi Pencatatan Keuangan

Target:

- Minimal 95% transaksi standar diposting tanpa jurnal manual.

Integration accounting mendukung kebutuhan ini, tetapi PRD-18 tidak menentukan mekanisme posting jurnal.

## BR-FIN-07

Penerimaan pembayaran digital harus dapat direkonsiliasi terhadap:

- settlement;
- provider fee.

## BR-FIN-08

Penerimaan marketplace harus dapat direkonsiliasi terhadap:

- settlement;
- komisi;
- potongan lainnya.

**Prioritas: Should.**

---

# User Flow

## Alur Configure Integration

```text
Integration Management
        ↓
Select Integration Type
        ↓
Select Provider
        ↓
Configure Integration
        ↓
Configure Credential
        ↓
Validate Configuration
        ↓
Save
        ↓
Integration Active
```

---

## Alur Payment Integration

```text
PRD-07
Payment Request
      ↓
PRD-18
Integration Layer
      ↓
Payment Provider
      ↓
Provider Response
      ↓
PRD-18
Provider Reference
      ↓
PRD-07
Payment Status
      ↓
PRD-15
Settlement / Reconciliation
```

BRD mengharuskan payment digital dapat direkonsiliasi terhadap settlement dan provider fee.

**Referensi BRD: BR-FIN-07.**

---

## Alur Marketplace Integration

```text
Marketplace
     ↓
External Order
     ↓
PRD-18
Integration
     ↓
Validate / Map
     ↓
PRD-06
Unified Order
     ↓
POS Processing
```

Tujuannya adalah agar marketplace order masuk ke alur order tanpa input ulang.

**Referensi BRD: BR-POS-05.**

---

## Alur Accounting Integration

```text
Operational Transaction
        ↓
PRD-18
Accounting Integration
        ↓
Accounting System
        ↓
Accounting Result
        ↓
PRD-15
Finance / Reconciliation
```

PRD-18 hanya menangani integration layer.

Sistem accounting penuh tetap berada di luar scope.

---

## Alur Credential Management

```text
Integration
     ↓
Credential
     ↓
Validate
     ↓
Active
     ↓
Credential Rotation Required
     ↓
Update Credential
     ↓
Validate
     ↓
Active
```

BR-OPS-07 menetapkan bahwa kredensial integration pihak ketiga harus dikelola dan dirotasi sesuai kebijakan keamanan.

---

## Alur Integration Error

```text
Integration Active
       ↓
Send / Receive Request
       ↓
Provider Error
       ↓
Integration Error
       ↓
Record Error Context
       ↓
Monitoring / Support
       ↓
Resolve
```

Detail incident handling menjadi tanggung jawab **PRD-20 Monitoring & Support**.

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

- Integration List.
- Integration Detail.
- Create Integration.
- Edit Integration.
- Provider Selection.
- Credential Configuration.
- Credential Status.
- Integration Status.
- Test Connection / Validation State.
- Active State.
- Inactive State.
- Provider Error.
- Credential Error.
- Integration Error.
- Integration History / Reference.
- Loading State.
- Empty State.
- Error State.

Catatan: "Test Connection" merupakan kebutuhan UI yang diturunkan dari kebutuhan validasi integration, bukan requirement BRD yang secara eksplisit menyebut tombol tersebut. Mekanisme final TBD.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai Administrator saya ingin mengelola konfigurasi integration agar sistem dapat terhubung dengan provider pihak ketiga. | - Integration dapat dikonfigurasi.<br>- Provider dapat ditentukan.<br>- Configuration dapat disimpan. | TBD | High — BR-OPS-07 |
| Sebagai Technology saya ingin kredensial integration dikelola secara aman. | - Credential tidak ditampilkan secara bebas.<br>- Credential dapat dikelola sesuai policy.<br>- Credential dapat dirotasi sesuai policy. | TBD | High — BR-OPS-07 |
| Sebagai Outlet saya ingin marketplace order masuk ke POS tanpa input ulang. | - Order dari marketplace dapat diterima.<br>- Order masuk ke unified order flow.<br>- Tidak diperlukan input ulang manual. | TBD | Medium — BR-POS-05 |
| Sebagai bisnis saya ingin payment digital terhubung dengan provider. | - Payment request dapat diteruskan ke provider yang dikonfigurasi.<br>- Provider reference dapat diterima jika tersedia.<br>- Hasil integration dapat diteruskan ke payment flow. | TBD | High — BR-POS-17, BR-FIN-07 |
| Sebagai Finance saya ingin payment provider menyediakan data yang dapat digunakan untuk reconciliation. | - Provider reference tersedia jika diberikan provider.<br>- Settlement reference dapat ditelusuri.<br>- Provider fee dapat diteruskan ke proses reconciliation. | TBD | High — BR-FIN-07 |
| Sebagai Finance saya ingin marketplace settlement dapat digunakan untuk reconciliation. | - Data marketplace dapat dikaitkan dengan settlement.<br>- Komisi dan potongan dapat ditelusuri jika tersedia. | TBD | Medium — BR-FIN-08 |
| Sebagai Technology saya ingin mengetahui integration yang mengalami error. | - Integration memiliki status.<br>- Error dapat diidentifikasi.<br>- Error dapat diteruskan ke monitoring/support. | TBD | High — BR-OPS-16 |
| Sebagai Administrator saya ingin menonaktifkan integration yang tidak digunakan. | - Integration dapat berstatus inactive.<br>- Integration inactive tidak digunakan dalam proses terkait. | TBD | Medium — Derived |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Integration Created | "Integrasi berhasil ditambahkan." | Toast |
| Integration Updated | "Konfigurasi integrasi berhasil diperbarui." | Toast |
| Integration Active | "Integrasi berhasil diaktifkan." | Success |
| Integration Inactive | "Integrasi berhasil dinonaktifkan." | Success |
| Credential Updated | "Kredensial integrasi berhasil diperbarui." | Success |
| Credential Rotation | "Kredensial integrasi berhasil diperbarui sesuai kebijakan keamanan." | Success |
| Configuration Required | "Konfigurasi integrasi belum lengkap." | Warning |
| Provider Error | "Provider sedang mengalami kendala." | Error |
| Credential Error | "Kredensial integrasi tidak valid." | Error |
| Integration Error | "Integrasi mengalami kendala dan perlu diperiksa." | Error |
| Marketplace Order Received | "Pesanan marketplace berhasil diterima." | Success |
| Payment Provider Connected | "Integrasi payment berhasil terhubung." | Success |
| Connection Failed | "Koneksi ke provider gagal." | Error |
| Integration Disabled | "Integrasi sedang tidak aktif." | Info |
| Empty Integration | "Belum ada integrasi yang dikonfigurasi." | Empty State |

---

# Dependency

## Dependency dari PRD-18

### PRD-01 Authentication & Access

PRD-18 membutuhkan authentication dan access control untuk memastikan hanya pengguna yang berwenang dapat mengelola integration.

PRD-03 secara eksplisit menyatakan PRD-18 membutuhkan role dan permission untuk pengelolaan integration.

### PRD-02 Organization & Outlet Management

Integration dapat memiliki organization/outlet scope.

Struktur organization dan outlet tetap dikelola oleh PRD-02.

### PRD-03 User, Role & Permission

Menentukan:

- siapa yang dapat membuat integration;
- siapa yang dapat mengubah integration;
- siapa yang dapat melihat integration;
- siapa yang dapat mengelola credential.

### PRD-06 POS & Order Management

PRD-06 menggunakan integration untuk menerima marketplace order.

PRD-06 tetap bertanggung jawab atas order lifecycle.

### PRD-07 Payment Management

PRD-07 menggunakan PRD-18 untuk:

- QRIS integration;
- payment provider;
- bank;
- e-wallet;
- external payment channel.

PRD-07 tetap bertanggung jawab atas payment lifecycle.

### PRD-15 Finance & Reconciliation

PRD-15 menggunakan hasil integration untuk:

- settlement;
- provider fee;
- marketplace settlement;
- reconciliation.

### PRD-17 Offline & Synchronization

Integration dapat menjadi bagian dari proses synchronization setelah koneksi kembali.

Namun offline synchronization tetap berada pada PRD-17.

### PRD-19 Device Management

Payment terminal dan device context dikelola oleh PRD-19.

PRD-18 hanya menggunakan integration/device context yang diperlukan.

### PRD-20 Monitoring & Support

PRD-20 bertanggung jawab atas:

- monitoring integration;
- incident;
- escalation;
- support.

BR-OPS-16 menetapkan bahwa operasional harus dipantau melalui mekanisme monitoring dan proses penanganan insiden yang disepakati.

---

# Modul yang Bergantung pada PRD-18

### PRD-06 POS & Order Management

Menggunakan marketplace integration untuk menerima order tanpa input ulang.

### PRD-07 Payment Management

Menggunakan integration untuk:

- QRIS;
- payment provider;
- bank;
- e-wallet;
- external payment channel.

### PRD-10 Reporting & Dashboard

Menggunakan data dari transaksi dan payment yang berasal dari channel/integration eksternal.

### PRD-15 Finance & Reconciliation

Menggunakan:

- provider reference;
- settlement;
- provider fee;
- marketplace settlement;
- commission;
- deduction.

### PRD-20 Monitoring & Support

Menggunakan status dan error integration untuk operational monitoring.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-POS-05 | Outlet dapat menerima marketplace order tanpa input ulang | Marketplace Integration |
| BR-FIN-07 | Payment digital dapat direkonsiliasi dengan settlement dan provider fee | Payment Integration / Settlement |
| BR-FIN-08 | Marketplace receipt dapat direkonsiliasi dengan settlement, komisi, dan potongan | Marketplace / Reconciliation |
| BR-FIN-13 | Finance dapat menelusuri transaksi dari order sampai payment, settlement, stok, dan jurnal | Traceability |
| BR-OPS-07 | Kredensial integration pihak ketiga harus dikelola dan dirotasi sesuai kebijakan keamanan | Credential Management |
| BR-OPS-16 | Operasional dipantau dan memiliki proses incident handling | Integration Monitoring |
| BRU-01 | Transaksi final memiliki identitas dan konteks lengkap | Transaction Traceability |
| BRU-12 | Akses data dan export mengikuti role serta organization scope | Access Control |
| NBR-06 | Data dilindungi dan akses mengikuti prinsip least privilege | Security |
| NBR-11 | Data harus dapat ditelusuri sesuai kebutuhan audit/retensi | Traceability |
| NBR-12 | Pertukaran data dengan sistem pembayaran, marketplace, dan akuntansi menggunakan antarmuka yang terdokumentasi dan berversi | Interface Versioning |
| AS-02 | Payment digital bergantung pada provider, jaringan, SLA, dan kebijakan risiko provider | Payment Integration |
| AS-03 | Marketplace integration bergantung pada API, credential, wilayah, paket, dan kebijakan pihak ketiga | Marketplace Integration |
| R-04 | Perubahan interface provider/marketplace dapat menyebabkan order atau settlement gagal | Integration Risk |
| R-12 | Ketergantungan berlebih pada satu vendor menyulitkan perpindahan | Vendor Dependency |

BRD secara eksplisit menyebut AS-02 untuk payment provider dan AS-03 untuk marketplace integration.

---

# Boundary Antar Modul

Agar tidak terjadi overlap:

### PRD-06 — POS & Order Management

Bertanggung jawab atas:

- Order.
- Bill.
- Transaction.
- Order lifecycle.
- Unified order flow.

PRD-18 hanya menyediakan integration channel.

### PRD-07 — Payment Management

Bertanggung jawab atas:

- Payment creation.
- Payment status.
- Payment lifecycle.
- Refund payment.

PRD-18 menyediakan koneksi ke provider.

### PRD-18 — Integration Management

Bertanggung jawab atas:

- Integration configuration.
- Provider connection.
- External channel connection.
- Credential management.
- Provider reference.
- Integration status.
- Integration error context.
- External data exchange.

### PRD-15 — Finance & Reconciliation

Bertanggung jawab atas:

- Settlement.
- Reconciliation.
- Provider fee reconciliation.
- Marketplace commission/deduction reconciliation.
- Accounting reconciliation.

### PRD-17 — Offline & Synchronization

Bertanggung jawab atas:

- Offline transaction.
- Synchronization.
- Offline reconciliation context.

### PRD-19 — Device Management

Bertanggung jawab atas:

- Register.
- Payment terminal.
- POS device.
- Device lifecycle.

### PRD-20 — Monitoring & Support

Bertanggung jawab atas:

- Operational monitoring.
- Incident.
- Support.
- Escalation.

---

## Contoh Boundary Payment

```text
PRD-07
Create Payment
      ↓
PRD-18
Payment Provider Integration
      ↓
External Provider
      ↓
Provider Result
      ↓
PRD-18
Provider Reference
      ↓
PRD-07
Payment Status
      ↓
PRD-15
Settlement / Reconciliation
```

---

## Contoh Boundary Marketplace

```text
External Marketplace
        ↓
PRD-18
Marketplace Integration
        ↓
Receive External Order
        ↓
Mapping / Validation
        ↓
PRD-06
Unified Order
        ↓
POS Order Lifecycle
```

Tujuan utamanya adalah memenuhi BR-POS-05, yaitu marketplace order masuk ke alur order tanpa input ulang.

---

## Contoh Boundary Accounting

```text
PRD-06 / PRD-07 / PRD-09
Operational Data
        ↓
PRD-18
Accounting Integration
        ↓
External Accounting System
        ↓
Accounting Result
        ↓
PRD-15
Finance / Reconciliation
```

PRD-18 tidak membangun accounting engine.

BRD secara eksplisit menyatakan pengembangan sistem akuntansi penuh berada di luar scope.

---

# Prioritas Requirement

| Requirement | Prioritas BRD | Prioritas PRD |
| :---- | :---- | :---- |
| Credential Integration Management | Must | P0 |
| Credential Rotation | Must | P0 |
| Payment Provider Integration | Must / sesuai payment requirement | P0 |
| QRIS Integration | Must | P0 |
| Marketplace Order Integration | Should | P1 |
| Marketplace Settlement Integration | Should | P1 |
| Accounting Integration | Scope / dependency | P0 |
| Integration Status | Derived | P0 |
| Integration Error Context | Derived | P0 |
| Monitoring Integration | Must pada operational monitoring | P0 |
| Interface Versioning / API Ber-versi | Must — NBR-12 | P0 |
| Multi-provider abstraction | Tidak ditentukan BRD | TBD |
| Automatic Failover Provider | Tidak ditentukan BRD | TBD |
| Retry Algorithm | Tidak ditentukan BRD | TBD |
| Webhook Architecture | Tidak ditentukan BRD | TBD |
| API Versioning Strategy | Tidak ditentukan BRD | TBD |

---

# Catatan Penting untuk Implementasi

PRD-18 tidak mengunci provider tertentu.

BRD menyatakan payment digital bergantung pada provider, jaringan, SLA, dan kebijakan risiko provider. Marketplace integration juga bergantung pada API, credential, wilayah, paket berlangganan, dan kebijakan kanal pihak ketiga.

Karena itu jangan menganggap:

- QRIS = Provider X
- Marketplace = Provider Y
- Accounting = Software Z

sebagai requirement final.

Provider harus ditentukan pada tahap berikutnya.

PRD-18 juga tidak menentukan:

- Laravel service structure.
- Next.js component structure.
- PostgreSQL schema final.
- API endpoint.
- Webhook endpoint.
- Queue implementation.
- Retry algorithm.
- Timeout.
- Rate limit.
- Encryption implementation.
- Secret manager.
- Provider SDK.
- API versioning mechanism.

BRD memang secara eksplisit menyatakan detail seperti API, retry, error code, dan detail teknis diturunkan ke SRS dan solution architecture.

---

# Catatan Penutup

PRD-018 merupakan turunan dari BRD Sistem POS Multicabang Terpadu v3.0 Corporate, terutama kebutuhan:

- **BR-POS-05** — Marketplace order masuk ke unified order flow tanpa input ulang.
- **BR-FIN-07** — Payment digital direkonsiliasi dengan settlement dan provider fee.
- **BR-FIN-08** — Marketplace receipt direkonsiliasi dengan settlement, komisi, dan potongan.
- **BR-OPS-07** — Credential integration pihak ketiga harus dikelola dan dirotasi.
- **BR-OPS-16** — Operasional harus memiliki monitoring dan incident handling.
- **BRU-01** — Transaction traceability.
- **BRU-12** — Role dan organization scope.
- **NBR-06** — Security dan least privilege.
- **NBR-12** — Antarmuka pertukaran data dengan payment, marketplace, dan akuntansi terdokumentasi dan berversi.
- **AS-02** — Dependency payment provider.
- **AS-03** — Dependency marketplace API/provider.
- **R-04** — Risiko perubahan interface provider/marketplace.
- **R-12** — Risiko ketergantungan pada satu vendor.

Jadi inti PRD-18 adalah:

```text
                    PRD-18
                       │
       ┌───────────────┼────────────────┐
       ↓               ↓                ↓
   Payment         Marketplace      Accounting
   Provider          Channel          System
       │               │                │
       ↓               ↓                ↓
   PRD-07            PRD-06           PRD-15
   Payment            Order           Finance
```

PRD-18 menjadi lapisan penghubung antara sistem POS dengan sistem/pihak ketiga, bukan tempat untuk membangun ulang payment, order, atau accounting.