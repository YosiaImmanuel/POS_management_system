# FRD - Unified Multibranch POS Platform - Modul Device Management

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Device Management | PRD-19 (`docs/PRD/PRD-19-device-management.md`) | P0 / Must Have — Phase 1 Core POS & HQ | Draft |

**Sumber BRD:** BR-HQ-03, BR-OPS-04, BR-OPS-15, BRU-01, BRU-08, BRU-12, BR-OPS-01, BR-OPS-05, BR-OPS-16, BR-HQ-12.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk pengelolaan register dan perangkat operasional POS — registration, asosiasi device→outlet dan device→register, status device, aktivasi/deaktivasi, informasi device, dan konteks kompatibilitas.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-DEV-01 | Register List | Register Management | Admin / IT Support | Web |
| SC-DEV-02 | Register Detail / Create | Register Management | Admin | Web |
| SC-DEV-03 | Device List | Device Registration | Admin / Outlet Manager | Web |
| SC-DEV-04 | Register Device | Device Registration | Admin | Web |
| SC-DEV-05 | Device Detail | Device Information | Admin / IT Support | Web |
| SC-DEV-06 | Assign Device to Register | Device–Register Association | Admin | Web |
| SC-DEV-07 | Assign Device to Outlet | Device–Outlet Association | Admin | Web |
| SC-DEV-08 | Device Activation | Activation | Admin | Web |
| SC-DEV-09 | Device Deactivation | Deactivation | Admin | Web |
| SC-DEV-10 | Compatibility Information | Device Compatibility | Admin / IT Support | Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-DEV-01 | Sistem harus mendaftarkan perangkat yang digunakan dalam operasional dengan identitas yang dapat membedakannya. | Must | BR-OPS-04 | — | Identitas device wajib. |
| FR-DEV-02 | Sistem harus mengelola register yang digunakan pada outlet beserta identitas, outlet, dan statusnya. | Must | BR-HQ-03 | — | Register wajib terkait outlet. |
| FR-DEV-03 | Sistem harus menghubungkan perangkat dengan register agar transaksi memiliki konteks register/device. | Must | BR-HQ-03, BRU-01 | — | Device→register valid. |
| FR-DEV-04 | Sistem harus mengaitkan setiap perangkat dengan outlet sesuai struktur organisasi. | Must | BR-HQ-03 | — | Outlet valid (PRD-02). |
| FR-DEV-05 | Sistem harus mengelola status device (Active/Inactive). | Must | BR-OPS-04 | — | Enum status minimal. |
| FR-DEV-06 | Sistem harus mengaktifkan dan menonaktifkan perangkat; device inactive tidak dapat digunakan untuk transaksi. | Must | BR-OPS-04 | — | Konfirmasi deaktivasi. |
| FR-DEV-07 | Sistem harus menyimpan informasi dasar perangkat (identitas, outlet, register, status, compatibility) untuk support & troubleshooting. | Must | BR-OPS-04, BR-OPS-16 | — | Informasi wajib tersimpan. |
| FR-DEV-08 | Sistem harus menyediakan informasi kompatibilitas perangkat kasir, printer, scanner, KDS, dan terminal pembayaran. | Should | BR-OPS-15 | — | Device type & matriks valid. |
| FR-DEV-09 | Sistem harus menolak device yang tidak terdaftar atau inactive untuk digunakan dalam transaksi. | Must | BR-OPS-04 | — | Validasi status sebelum digunakan. |
| FR-DEV-10 | Sistem harus menjaga akses pengelolaan device/register mengikuti role & organization scope. | Must | BRU-12, BR-OPS-01 | — | Scope per pengguna. |
| FR-DEV-11 | Sistem harus mencatat aktivitas sensitif (mis. deaktivasi device) dengan pelaku, alasan, waktu, nilai, approval. | Must | BRU-08, BR-OPS-05 | — | Audit trail. |

---

## 3. Detail Layar

### SC-DEV-01/02 — Register List / Detail

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Register Name / Number | Text | Harus dapat dibedakan dalam outlet | Ya |
| Organization | Reference | Scope organisasi | Ya |
| Outlet | Reference | Outlet lokasi register | Ya |
| Status | Enum | Active / Inactive | Ya |

### SC-DEV-03/04/05 — Device List / Register Device / Detail

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Device Name | Text | Nama perangkat | Ya |
| Device Type | Enum | POS / Printer / Scanner / KDS / Payment Terminal | Ya |
| Serial Number | Text | Jika tersedia | Kondisional |
| Organization | Reference | Scope organisasi | Ya |
| Outlet | Reference | Lokasi device | Ya |
| Register | Reference | Konteks register jika relevan | Kondisional |
| Status | Enum | Active / Inactive | Ya |
| Compatibility Status | Enum | Sesuai matriks | Kondisional |

Perilaku: register device → pilih outlet & register → input info → validasi → simpan → status Active (SC-DEV-04).

### SC-DEV-08/09 — Activation / Deactivation

- Activate: pilih device inactive → activate → validasi → Active.
- Deactivate: pilih device active → konfirmasi → Inactive → device tidak dapat digunakan untuk transaksi (BR-OPS-04).

### SC-DEV-10 — Compatibility Information

- Tampilkan device type & status kompatibilitas sesuai matriks (BR-OPS-15).
- Compatible → Available; tidak → Compatibility Warning.
- Matriks aktual final ditentukan di SRS (BRD belum menjabarkan).

---

## 4. Aturan Bisnis & Perhitungan

- **Hierarki konteks (BRU-01):** Organization → Outlet → Register → Device → POS Transaction.
- **BR-OPS-04:** device transaksi wajib terdaftar & dapat dinonaktifkan; inactive device tidak dapat bertransaksi.
- **BRU-08/BR-OPS-05:** deaktivasi device adalah aktivitas sensitif dengan audit trail.
- **BRU-12:** akses mengikuti role & organization scope.
- Tidak ada perhitungan numerik; modul bersifat registrasi & kontrol status. Matriks kompatibilitas final ditentukan setelah daftar perangkat & environment implementasi diketahui.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Device Registered | Toast | "Perangkat berhasil didaftarkan." |
| Register Created | Toast | "Register berhasil dibuat." |
| Device Assigned | Toast | "Perangkat berhasil dikaitkan dengan register." |
| Device Activated | Toast | "Perangkat berhasil diaktifkan." |
| Device Deactivated | Toast | "Perangkat berhasil dinonaktifkan." |
| Deactivation Confirmation | Confirmation | "Apakah Anda yakin ingin menonaktifkan perangkat ini?" |
| Device Inactive | Warning | "Perangkat ini sedang tidak aktif dan tidak dapat digunakan untuk transaksi." |
| Unregistered Device | Error | "Perangkat belum terdaftar pada sistem." |
| Compatibility Warning | Warning | "Perangkat ini memiliki masalah kompatibilitas." |
| Device Not Found | Error | "Perangkat tidak ditemukan." |
| Register Not Found | Error | "Register tidak ditemukan." |
| Empty Device | Empty | "Belum ada perangkat yang terdaftar." |
| Empty Register | Empty | "Belum ada register pada outlet ini." |
| Forbidden | Error | "Anda tidak memiliki hak akses untuk mengelola perangkat." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-DEV-01 | Device dapat didaftarkan dengan identitas unik. |
| FR-DEV-02 | Register dapat dibuat/dikelola per outlet. |
| FR-DEV-03/04 | Device dapat dikaitkan dengan register & outlet; relasi ditampilkan. |
| FR-DEV-05 | Status device active/inactive tercatat. |
| FR-DEV-06 | Device dapat diaktifkan/dinonaktifkan; inactive tidak dapat bertransaksi. |
| FR-DEV-07 | Informasi device tersedia untuk support/troubleshooting. |
| FR-DEV-08 | Device type & kompatibilitas dapat ditampilkan (Should). |
| FR-DEV-09 | Device unregistered/inactive ditolak untuk transaksi. |
| FR-DEV-10 | Akses pengelolaan device mengikuti role & scope. |
| FR-DEV-11 | Deaktivasi device tercatat pada audit trail. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-DEV-01 | PRD-19 Device Registration | BR-OPS-04 |
| FR-DEV-02 | PRD-19 Register Management | BR-HQ-03 |
| FR-DEV-03 | PRD-19 Device–Register | BR-HQ-03, BRU-01 |
| FR-DEV-04 | PRD-19 Device–Outlet | BR-HQ-03 |
| FR-DEV-05, 06 | PRD-19 Status & Activation | BR-OPS-04 |
| FR-DEV-07 | PRD-19 Device Information | BR-OPS-04, BR-OPS-16 |
| FR-DEV-08 | PRD-19 Compatibility | BR-OPS-15 |
| FR-DEV-09 | PRD-19 Operational Context | BR-OPS-04 |
| FR-DEV-10 | PRD-19 Access | BRU-12, BR-OPS-01 |
| FR-DEV-11 | PRD-19 Audit | BRU-08, BR-OPS-05 |

---

## 8. Batas & Out of Scope

- POS transaction lifecycle (PRD-06), payment lifecycle (PRD-07), shift lifecycle (PRD-08).
- Offline sync (PRD-17), provider integration (PRD-18), user/role/permission penuh (PRD-03), organization/outlet master penuh (PRD-02), monitoring platform penuh (PRD-20).
- Device repair/maintenance fisik, asset accounting, procurement perangkat, spare part inventory — out of scope.
- Mekanisme teknis device identification (token, UUID, MAC, fingerprint, certificate), pairing, dan matriks compatibility aktual ditentukan pada SRS/Technical Design.

*Dokumen ini adalah turunan fungsional dari PRD-19; detail teknis device identification, pairing, dan matriks kompatibilitas ditentukan pada SRS/Technical Design.*