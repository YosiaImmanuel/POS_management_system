# FRD - Unified Multibranch POS Platform - Modul Organization & Outlet Management

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Organization & Outlet Management | PRD-02 (`docs/PRD/PRD-02-organization-outlet-management.md`) | P0 / Must Have — Phase 1 Core POS & HQ | Draft |

**Sumber BRD:** BR-HQ-01 s.d. BR-HQ-09, BR-HQ-12, BR-HQ-13, BRU-09, KPI-03, KPI-08, AG-08.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk organization, brand, region, outlet, warehouse, outlet setup dari template, distribusi konfigurasi pusat, dan governance override outlet.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-ORG-01 | Organization List | Organization Management | HQ Admin | Web |
| SC-ORG-02 | Organization Detail / Create | Organization Management | HQ Admin | Web |
| SC-ORG-03 | Brand Management | Brand Management | HQ Admin | Web |
| SC-ORG-04 | Region Management | Region Management | HQ Admin | Web |
| SC-ORG-05 | Outlet List | Outlet Management | HQ Admin | Web |
| SC-ORG-06 | Create Outlet + Template Selection | Outlet Setup | HQ Admin | Web |
| SC-ORG-07 | Outlet Detail | Outlet Management | HQ Admin | Web |
| SC-ORG-08 | Warehouse List / Detail | Warehouse Management | HQ Admin | Web |
| SC-ORG-09 | Central Configuration Distribution | Distribution | HQ Admin | Web |
| SC-ORG-10 | Override Governance Settings | Override area HQ | HQ Admin | Web |
| SC-ORG-11 | Active Override List | Override monitoring | HQ Admin | Web |
| SC-ORG-12 | Revert Confirmation | Override revert | HQ Admin | Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-ORG-01 | Sistem harus mengelola organization dan brand secara terpusat. | Must | BR-HQ-01 | — | Nama wajib; kode unik (TBD format). |
| FR-ORG-02 | Sistem harus mengelola region, outlet, dan warehouse beserta atributnya dan keterkaitannya. | Must | BR-HQ-02 | — | Outlet wajib terkait organization, brand, region. |
| FR-ORG-03 | Sistem harus membuat outlet baru berdasarkan template konfigurasi yang ditetapkan. | Must | BR-HQ-04 | — | Template harus aktif; validasi struktur dilakukan. |
| FR-ORG-04 | Sistem harus mendistribusikan katalog produk dan struktur harga ke kelompok outlet yang dipilih. | Must | BR-HQ-05 | — | Target kelompok outlet valid. |
| FR-ORG-05 | Sistem harus mendistribusikan pajak, service charge, promo, dan role ke kelompok outlet. | Must | BR-HQ-06 | — | Target valid; isi mengikuti modul masing-masing. |
| FR-ORG-06 | Sistem harus menetapkan area konfigurasi yang boleh di-override outlet beserta batas kewenangan. | Must | BR-HQ-07, BRU-09 | BRU-09 | Area di luar kewenangan ditolak. |
| FR-ORG-07 | Sistem harus menampilkan daftar override aktif beserta outlet dan pelakunya. | Must | BR-HQ-08 | — | Daftar dapat direview. |
| FR-ORG-08 | Sistem harus mengembalikan konfigurasi outlet yang di-override ke standar pusat. | Should | BR-HQ-09 | — | Setelah revert, override tidak lagi aktif. |
| FR-ORG-09 | Sistem harus menyimpan status penerapan distribusi konfigurasi untuk pemantauan (KPI-03). | Must | BR-HQ-05, BR-HQ-06, KPI-03 | — | Status per outlet tersedia. |
| FR-ORG-10 | Sistem harus menjaga pemisahan data antar-brand sesuai hak akses. | Must | BR-HQ-13 | BRU-12 | Data brand hanya untuk scope berwenang. |

---

## 3. Detail Layar

### SC-ORG-06 — Create Outlet + Template Selection

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Outlet Name | Text | Nama outlet | Ya |
| Outlet Code | Text | Unik/identifiable | Ya |
| Organization | Select | Organization pemilik | Ya |
| Brand | Select | Brand outlet; pendukung multi-brand | Ya |
| Region | Select | Region outlet | Ya |
| Configuration Template | Select | Template konfigurasi aktif | Ya |
| Outlet Status | Select | Default Draft → Active setelah setup | Ya |

Perilaku: memilih template → menerapkan konfigurasi awal → outlet siap untuk proses setup berikutnya (KPI-08 ≤ 1 hari kerja setelah master data & perangkat siap).

### SC-ORG-09 — Central Configuration Distribution

| Elemen | Aturan & Validasi |
| :---- | :---- |
| Jenis konfigurasi | Katalog/harga, pajak/SC, promo, role |
| Kelompok outlet target | Multi-select outlet/group |
| Konfirmasi publish | Menampilkan ringkasan target sebelum publish |
| Status penerapan | Pending / Applied / Failed per outlet |

### SC-ORG-10 / 11 / 12 — Override Governance

- HQ menentukan area override (SC-ORG-10).
- Outlet melakukan override hanya pada area yang diizinkan; sistem memvalidasi (FR-ORG-06).
- Sistem mencatat outlet & pelaku; daftar override aktif tampil (SC-ORG-11).
- Revert → konfigurasi kembali ke standar pusat, override tidak aktif (SC-ORG-12).

---

## 4. Aturan Bisnis & Perhitungan

- **BRU-09:** HQ menentukan area override beserta batas kewenangan persetujuannya.
- **KPI-03:** ≥ 95% outlet online menerima perubahan konfigurasi dalam 15 menit.
- **KPI-08:** setup outlet baru ≤ 1 hari kerja setelah master data & perangkat siap.
- Tidak ada perhitungan numerik lain; distribusi & override adalah mekanisme governance.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Organization/Brand/Region/Outlet/Warehouse Created | Toast | "…berhasil dibuat." |
| Template Applied | Success | "Template konfigurasi berhasil diterapkan." |
| Configuration Published | Success | "Konfigurasi berhasil didistribusikan ke outlet yang dipilih." |
| Override Success | Success | "Perubahan konfigurasi berhasil disimpan." |
| Override Restricted | Error | "Konfigurasi ini tidak dapat diubah oleh outlet." |
| Revert Success | Success | "Konfigurasi outlet berhasil dikembalikan ke standar pusat." |
| Validation Error | Validation | "Periksa kembali data yang Anda masukkan." |
| Empty Organization/Outlet | Empty | "Belum ada organization/outlet." |
| Forbidden | Error | "Anda tidak memiliki hak akses untuk melakukan tindakan ini." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-ORG-01 | Organization & brand dapat dibuat/dikelola terpusat. |
| FR-ORG-02 | Region, outlet, warehouse dapat dikelola beserta keterkaitannya. |
| FR-ORG-03 | Outlet dapat dibuat dari template; konfigurasi awal template diterapkan. |
| FR-ORG-04 | Katalog & harga dapat didistribusikan ke kelompok outlet dengan status terpantau. |
| FR-ORG-05 | Pajak/SC, promo, role dapat didistribusikan ke kelompok outlet. |
| FR-ORG-06 | Area override di luar kewenangan ditolak. |
| FR-ORG-07 | Daftar override aktif menampilkan outlet & pelaku. |
| FR-ORG-08 | Revert mengembalikan konfigurasi ke standar pusat; override tidak aktif. |
| FR-ORG-09 | Status penerapan konfigurasi per outlet tersedia untuk pemantauan. |
| FR-ORG-10 | Data brand di luar scope pengguna tidak dapat diakses. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-ORG-01 | PRD-02 Organization/Brand | BR-HQ-01, BR-HQ-13 |
| FR-ORG-02 | PRD-02 Region/Outlet/Warehouse | BR-HQ-02 |
| FR-ORG-03 | PRD-02 Setup Template | BR-HQ-04, KPI-08 |
| FR-ORG-04, 09 | PRD-02 Distribution | BR-HQ-05, KPI-03 |
| FR-ORG-05 | PRD-02 Distribution | BR-HQ-06 |
| FR-ORG-06, 07, 08 | PRD-02 Override Governance | BR-HQ-07, BR-HQ-08, BR-HQ-09, BRU-09 |
| FR-ORG-10 | PRD-02 Multi-brand | BR-HQ-13, BRU-12 |

---

## 8. Batas & Out of Scope

- User/role/permission (PRD-03), register/device (PRD-19), katalog detail (PRD-04), promo (PRD-11), transaksi POS (PRD-06), inventory warehouse operasional (PRD-09), dashboard performa (PRD-10).
- Detail field, format kode, enum status, alamat, timezone, jam operasional → SRS/Data Model.

*Dokumen ini adalah turunan fungsional dari PRD-02; detail teknis ditentukan pada SRS/Technical Design.*