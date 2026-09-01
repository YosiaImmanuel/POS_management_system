# FRD - Unified Multibranch POS Platform - Modul Integration Management

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Integration Management | PRD-18 (`docs/PRD/PRD-18-integration-management.md`) | P0 / Must Have — Phase 3 Finance, Omnichannel & CRM (payment/QRIS/accounting integration); marketplace order & settlement = P1 | Draft |

**Sumber BRD:** BR-POS-05, BR-FIN-07, BR-FIN-08, BR-FIN-13, BR-OPS-07, BR-OPS-16, BRU-01, BRU-12, NBR-06, NBR-11, NBR-12, AS-02, AS-03, R-04, R-12, KPI-02, KPI-06.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk lapisan penghubung sistem dengan pihak ketiga — integration configuration, payment/QRIS provider integration, marketplace integration (order & settlement), accounting integration, credential management & rotation, integration status, integration error context, provider reference & traceability.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-INT-01 | Integration List | Integration List, Integration Status | Administrator, Head of Technology | Web |
| SC-INT-02 | Create / Edit Integration | Create Integration, Edit Integration, Provider Selection, Configuration | Administrator, Head of Technology | Web |
| SC-INT-03 | Integration Detail | Integration Detail, Integration History / Reference | Administrator, Head of Technology, Head of Finance | Web |
| SC-INT-04 | Credential Configuration | Credential Configuration, Credential Status, Test Connection / Validation | Administrator, Head of Technology | Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-INT-01 | Sistem harus membatasi pengelolaan integration hanya untuk user dengan role/permission yang sesuai (buat, ubah, lihat, kelola credential) dan organization scope. | Must | PRD-01, PRD-03, BRU-12 | BRU-12, NBR-06 | Hanya user berwenang; akses least privilege. |
| FR-INT-02 | Sistem harus menyediakan konfigurasi integration pihak ketiga (payment provider, QRIS provider, bank, e-wallet, marketplace, accounting) beserta pemilihan provider. | Must | PRD-18 Integration Configuration | AS-02, AS-03 | Konfigurasi tervalidasi sebelum aktif. |
| FR-INT-03 | Sistem harus menghubungkan payment request ke payment provider dan meneruskan provider reference/result kembali ke payment flow (PRD-07). | Must | PRD-18 Payment Integration | AS-02, BR-FIN-07 | Provider response diteruskan; provider reference tersedia. |
| FR-INT-04 | Sistem harus mendukung integrasi QRIS provider untuk pembayaran digital. | Must | PRD-18 QRIS Integration | AS-02 | QRIS payment dapat diproses via provider. |
| FR-INT-05 | Sistem harus menerima marketplace order dan memasukkannya ke unified order flow (PRD-06) tanpa input ulang manual. | Should | PRD-18 Marketplace Integration | BR-POS-05 | External order divalidasi/dipetakan ke unified order. |
| FR-INT-06 | Sistem harus menyediakan data marketplace settlement (beserta komisi & potongan bila tersedia) untuk rekonsiliasi (PRD-15). | Should | PRD-18 Marketplace Settlement | BR-FIN-08 | Settlement marketplace dapat ditelusuri & direkonsiliasi. |
| FR-INT-07 | Sistem harus menyediakan konektivitas pertukaran data dengan sistem accounting; sistem accounting penuh tidak dibangun. | Must | PRD-18 Accounting Integration | Scope BRD | Integration layer hanya; accounting engine di luar scope. |
| FR-INT-08 | Sistem harus mengelola kredensial integrasi pihak ketiga secara aman sesuai kebijakan keamanan (tidak ditampilkan bebas). | Must | PRD-18 Credential Management | BR-OPS-07, NBR-06 | Credential tidak diekspos; dikelola sesuai policy. |
| FR-INT-09 | Sistem harus mendukung rotasi kredensial integrasi pihak ketiga sesuai kebijakan keamanan. | Must | PRD-18 Credential Rotation | BR-OPS-07 | Kredensial dapat dirotasi & validasi ulang. |
| FR-INT-10 | Sistem harus menyediakan status integration (Configuration Required / Active / Inactive / Error / Credential Expired / Provider Unavailable). | Must | PRD-18 Integration Status | Derived, BR-OPS-07 | Status merepresentasikan kesiapan integration; enum final TBD. |
| FR-INT-11 | Sistem harus menyediakan error context integration yang dapat diteruskan ke monitoring/support (PRD-20). | Must | PRD-18 Integration Error | BR-OPS-16 | Error tercatat; dapat diinvestigasi. |
| FR-INT-12 | Sistem harus menjaga provider reference & traceability transaksi: data integration dapat ditelusuri kembali ke transaksi internal (outlet, register, business date, cashier, source channel, nilai). | Must | PRD-18 Provider Reference | BRU-01, BR-FIN-13 | Konteks transaksi final lengkap & dapat ditelusuri. |
| FR-INT-13 | Sistem harus menggunakan antarmuka pertukaran data dengan payment, marketplace, dan accounting yang terdokumentasi dan berversi. | Must | PRD-18 Interface Versioning | NBR-12 | API/interface terdokumentasi & berversi. |
| FR-INT-14 | Sistem harus mendukung pemenuhan KPI-02 (data settlement tersedia untuk rekonsiliasi ≤ 4 jam kerja setelah business day ditutup) sebagai dependency integrasi. | Must | PRD-18 KPI-02 | KPI-02 | Dependency penyediaan data settlement. |
| FR-INT-15 | Sistem harus menyediakan status & error integration untuk operational monitoring (dependency PRD-20, BR-OPS-16). | Must | PRD-18 Monitoring Context | BR-OPS-16 | Status/error integration tersedia bagi monitoring. |

---

## 3. Detail Layar

### SC-INT-01 — Integration List

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Integration Name | Text | Label integration | Ya |
| Integration Type | Enum | Payment / Marketplace / Accounting / lainnya | Ya |
| Provider | Reference / Text | Mengacu provider pihak ketiga | Ya |
| Organization / Outlet Scope | Reference | Mengikuti scope (BRU-12) | Ya |
| Status | Enum | Configuration Required / Active / Inactive / Error | Ya |
| Credential Status | Enum | Status credential | Ya |
| Last Communication | Datetime | Monitoring context | Kondisional |

### SC-INT-02 — Create / Edit Integration

- Select Integration Type → Select Provider → Configure Integration → Configure Credential → Validate → Save → Integration Active.
- Test Connection / Validation State diturunkan dari kebutuhan validasi integration (mekanisme final TBD).

### SC-INT-04 — Credential Configuration

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Credential | Secret | Tidak ditampilkan bebas (NBR-06) | Ya |
| Credential Status | Enum | Valid / Expired / Invalid | Ya |
| Last Credential Rotation | Datetime | Security tracking | Kondisional |
| Rotation | Aksi | Update credential → validate → Active (BR-OPS-07) | Kondisional |

---

## 4. Aturan Bisnis & Perhitungan

- **Credential & rotation (BR-OPS-07):** kredensial integrasi pihak ketiga dikelola dan dirotasi sesuai kebijakan keamanan; tidak ditampilkan bebas (least privilege, NBR-06).
- **Payment integration (AS-02, BR-FIN-07):** payment digital bergantung pada provider, jaringan, SLA, kebijakan risiko; data provider dipakai untuk settlement & rekonsiliasi.
- **Marketplace integration (AS-03, BR-POS-05):** order marketplace masuk ke unified order flow tanpa input ulang; settlement (BR-FIN-08) direkonsiliasi terhadap komisi & potongan.
- **Interface versioning (NBR-12):** pertukaran data dengan payment, marketplace, dan accounting menggunakan antarmuka terdokumentasi & berversi; risiko perubahan interface (R-04) dan ketergantungan vendor (R-12) dikelola.
- **Traceability (BRU-01, BR-FIN-13):** provider reference dan settlement reference menjadi bagian traceability transaksi.
- **Boundary:** PRD-18 hanya lapisan integration; payment lifecycle (PRD-07), order lifecycle (PRD-06), settlement/reconciliation (PRD-15), offline sync (PRD-17), device/register (PRD-19), monitoring/support (PRD-20) tetap pada modul masing-masing.
- Provider spesifik (QRIS/marketplace/accounting), API endpoint, webhook, queue, retry algorithm, timeout, rate limit, encryption, secret manager → SRS, API Contract, Solution Architecture, Technical Design.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Integration Created | Toast | "Integrasi berhasil ditambahkan." |
| Integration Updated | Toast | "Konfigurasi integrasi berhasil diperbarui." |
| Integration Active | Success | "Integrasi berhasil diaktifkan." |
| Integration Inactive | Success | "Integrasi berhasil dinonaktifkan." |
| Credential Updated | Success | "Kredensial integrasi berhasil diperbarui." |
| Credential Rotation | Success | "Kredensial integrasi berhasil diperbarui sesuai kebijakan keamanan." |
| Configuration Required | Warning | "Konfigurasi integrasi belum lengkap." |
| Provider Error | Error | "Provider sedang mengalami kendala." |
| Credential Error | Error | "Kredensial integrasi tidak valid." |
| Integration Error | Error | "Integrasi mengalami kendala dan perlu diperiksa." |
| Marketplace Order Received | Success | "Pesanan marketplace berhasil diterima." |
| Payment Provider Connected | Success | "Integrasi payment berhasil terhubung." |
| Connection Failed | Error | "Koneksi ke provider gagal." |
| Integration Disabled | Info | "Integrasi sedang tidak aktif." |
| Empty Integration | Empty | "Belum ada integrasi yang dikonfigurasi." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-INT-01 | Hanya user berwenang yang dapat mengelola integration (least privilege). |
| FR-INT-02 | Integration pihak ketiga dapat dikonfigurasi & disimpan dengan validasi. |
| FR-INT-03 | Payment request diteruskan ke provider; provider reference diterima & diteruskan ke payment flow. |
| FR-INT-04 | QRIS payment dapat diproses via provider yang dikonfigurasi. |
| FR-INT-05 | Marketplace order diterima & masuk unified order flow tanpa input ulang. |
| FR-INT-06 | Data marketplace settlement (komisi & potongan) tersedia untuk rekonsiliasi. |
| FR-INT-07 | Konektivitas accounting tersedia; sistem accounting penuh di luar scope. |
| FR-INT-08 | Credential dikelola aman; tidak ditampilkan bebas. |
| FR-INT-09 | Credential dapat dirotasi sesuai kebijakan & divalidasi ulang. |
| FR-INT-10 | Status integration merepresentasikan kesiapan; error/inactive/active/config required terlihat. |
| FR-INT-11 | Error context integration tercatat & dapat diteruskan ke monitoring/support. |
| FR-INT-12 | Data integration dapat ditelusuri ke transaksi internal (provider/settlement reference). |
| FR-INT-13 | Interface pertukaran data terdokumentasi & berversi. |
| FR-INT-14 | Data settlement tersedia mendukung KPI-02 (rekonsiliasi ≤ 4 jam kerja). |
| FR-INT-15 | Status & error integration tersedia bagi operational monitoring. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-INT-01 | PRD-18 Dependency (PRD-01/03) | BRU-12, NBR-06 |
| FR-INT-02 | PRD-18 Integration Configuration | AS-02, AS-03 |
| FR-INT-03 | PRD-18 Payment Integration | AS-02, BR-FIN-07 |
| FR-INT-04 | PRD-18 QRIS Integration | AS-02 |
| FR-INT-05 | PRD-18 Marketplace Integration | BR-POS-05 |
| FR-INT-06 | PRD-18 Marketplace Settlement | BR-FIN-08 |
| FR-INT-07 | PRD-18 Accounting Integration | Scope BRD |
| FR-INT-08 | PRD-18 Credential Management | BR-OPS-07, NBR-06 |
| FR-INT-09 | PRD-18 Credential Rotation | BR-OPS-07 |
| FR-INT-10 | PRD-18 Integration Status | Derived, BR-OPS-07 |
| FR-INT-11 | PRD-18 Integration Error | BR-OPS-16 |
| FR-INT-12 | PRD-18 Provider Reference | BRU-01, BR-FIN-13 |
| FR-INT-13 | PRD-18 Interface Versioning | NBR-12 |
| FR-INT-14 | PRD-18 KPI-02 | KPI-02 |
| FR-INT-15 | PRD-18 Monitoring Context | BR-OPS-16 |

---

## 8. Batas & Out of Scope

- Payment lifecycle (payment creation, status, refund) — PRD-07.
- Order lifecycle & unified order flow — PRD-06.
- Accounting system penuh — dikecualikan BRD; integrasi & pencatatan transaksi operasional hanya scope.
- Finance reconciliation secara penuh — PRD-15; offline synchronization — PRD-17; device/register management — PRD-19; monitoring & support platform penuh — PRD-20.
- Marketplace aggregator pengganti seller center, payment acquiring, core banking, dan penyimpanan raw card data — di luar scope.
- Multi-provider abstraction, automatic failover provider, retry algorithm, webhook architecture, API versioning strategy → TBD (bukan requirement BRD).
- Detail teknis: provider spesifik, format integration ID, API endpoint/version, webhook URL, authentication protocol, credential storage, encryption, retry, timeout, rate limit, payload schema, secret manager, provider SDK → SRS, API Contract, Solution Architecture, Technical Design.

*Dokumen ini adalah turunan fungsional dari PRD-18; detail teknis ditentukan pada SRS/Technical Design.*