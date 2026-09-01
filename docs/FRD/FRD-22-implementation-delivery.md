# FRD - Unified Multibranch POS Platform - Modul Implementation & Delivery

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Implementation & Delivery | PRD-22 (`docs/PRD/PRD-22-implementation-delivery.md`) | P0 / Must Have — Phase 0 Discovery & Phase 1 Core POS & HQ (skalabilitas, migrasi, pelatihan, pilot, go-live); handover = P1 | Draft |

**Sumber BRD:** BR-OPS-08, BR-OPS-09, BR-OPS-10, BR-OPS-11, BR-OPS-12, BR-OPS-14, NBR-05, NBR-09, KPI-08, KPI-09, AG-04, AG-07, AG-10, AG-12, AS-05, AS-07, AS-08, R-07, R-08.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk kesiapan adopsi platform — scalability & multi-outlet readiness, data migration template & validation, training per role, pilot terbatas, go-live checklist yang disetujui pemilik proses, operational handover per fase, serta pemenuhan KPI/acceptance gate implementasi.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-IMP-01 | Implementation Center | Overview kesiapan implementasi (migrasi, pelatihan, pilot, go-live, handover) | Product Owner, Implementation / Support Team | Web |
| SC-IMP-02 | Data Migration | Migration Template, Upload & Validasi, Migration Result, Rekonsiliasi | Implementation / Data Team | Web |
| SC-IMP-03 | Training per Role | Training Session, Materi, Peserta, Status Selesai, Umpan Balik | Implementation / Support Team, Training Participants | Web / Offline |
| SC-IMP-04 | Pilot Checklist | Outlet Pilot, Skenario End-to-End, Status, Hasil, Keputusan | Product Owner, Head of Operations | Web |
| SC-IMP-05 | Go-Live Checklist | Item Kesiapan, Pemilik, Status, Tanggal, Persetujuan | Implementation / Support Team, Process Owner | Web |
| SC-IMP-06 | Operational Handover | Handover Document, Cakupan, Dokumen Terkait, Penerima, Tanggal Serah Terima | Product Owner, Head of Operations, Outlet Manager | Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-IMP-01 | Sistem harus mendukung operasional dari satu hingga ratusan outlet (minimal 100) tanpa mengubah proses bisnis inti. | Must | PRD-22 Scalability | BR-OPS-08, NBR-05 | Skenario minimal 100 outlet dapat dijalankan; verifikasi kelayakan dilakukan. |
| FR-IMP-02 | Sistem harus menyediakan template migrasi data untuk entitas master (produk, outlet, karyawan, pelanggan, pemasok, saldo awal persediaan). | Must | PRD-22 Migration Template | BR-OPS-09, AS-05 | Template tersedia dengan format kolom, validasi wajib, & pemetaan sumber. |
| FR-IMP-03 | Sistem harus menyediakan mekanisme validasi hasil migrasi dengan status (jumlah record, jumlah error, hasil validasi, rekonsiliasi). | Must | PRD-22 Migration Validation | BR-OPS-09, AG-07 | Hasil validasi dapat diunduh; error harus diperbaiki sebelum lanjut. |
| FR-IMP-04 | Sistem harus mendukung proses dry run & rekonsiliasi data migrasi sebelum go-live, dengan master data & saldo awal divalidasi, direkonsiliasi, dan ditandatangani. | Must | PRD-22 Dry Run | AG-07 | Data migrasi tervalidasi & direkonsiliasi sebelum go-live. |
| FR-IMP-05 | Sistem harus menyediakan materi & sesi pelatihan yang dibedakan per role pengguna (kasir, waiter, kitchen, inventory, outlet manager, HQ, finance). | Must | PRD-22 Training per Role | BR-OPS-10, NBR-09 | Materi per role tersedia; sesi standar memungkinkan beroperasi tanpa pendampingan berkelanjutan. |
| FR-IMP-06 | Sistem harus memverifikasi kesiapan pengguna terhadap alur kerja inti setelah pelatihan. | Must | PRD-22 Training Readiness | BR-OPS-10 | Kesiapan pengguna tervalidasi (status selesai & umpan balik tercatat). |
| FR-IMP-07 | Sistem harus mendukung pilot terbatas sebelum rollout luas (kriteria outlet pilot, skenario transaksi end-to-end, keputusan rollout berdasarkan hasil). | Must | PRD-22 Pilot | BR-OPS-11, AG-04 | Minimal satu pilot F&B & satu retail menyelesaikan transaksi end-to-end. |
| FR-IMP-08 | Sistem harus menyediakan daftar periksa go-live (operasional, data, perangkat, pelatihan, dukungan, pemantauan, cadangan data, proses insiden) yang disetujui pemilik proses sebelum go-live. | Must | PRD-22 Go-Live Checklist | BR-OPS-12, AG-10 | Go-live tidak dimulai sebelum seluruh item disetujui. |
| FR-IMP-09 | Sistem harus menyediakan dokumen serah terima operasional pada akhir setiap fase (cakupan, dokumen terkait, penerima, tanggal serah terima). | Should | PRD-22 Handover | BR-OPS-14 | Serah terima operasional tercatat; pengetahuan & tanggung jawab beralih ke tim operasional. |
| FR-IMP-10 | Sistem harus mendukung pemenuhan KPI-08: setup outlet baru maksimal 1 hari kerja setelah master data & perangkat siap. | Must | PRD-22 KPI-08 | KPI-08 | Waktu setup outlet terukur (template, pelatihan, checklist go-live). |
| FR-IMP-11 | Sistem harus mendukung pemenuhan KPI-09: minimal 90% pengguna target aktif pada bulan pertama go-live. | Must | PRD-22 KPI-09 | KPI-09 | Adopsi pengguna dipantau sebagai ukuran keberhasilan implementasi. |
| FR-IMP-12 | Sistem harus menyediakan instrumen pengukuran KPI dan baseline terkunci sebelum rollout luas. | Must | PRD-22 KPI Readiness | AG-12, KPI-09, AS-07 | Instrumen KPI tersedia & baseline dikunci sebelum rollout luas. |
| FR-IMP-13 | Sistem harus memastikan kesiapan dependency sebelum pelatihan & go-live: akses pengguna (PRD-03), struktur outlet (PRD-02), master produk (PRD-04), kesiapan perangkat (PRD-19), dan kesiapan dukungan (PRD-20). | Must | PRD-22 Dependency Readiness | BR-OPS-12, AG-10 | Dependency kesiapan tercakup pada checklist go-live. |

---

## 3. Detail Layar

### SC-IMP-01 — Implementation Center

| Section | Isi | Aturan |
| :---- | :---- | :---- |
| Migration | Status template & validasi migrasi | Dari SC-IMP-02 |
| Training | Status sesi per role & kesiapan pengguna | Dari SC-IMP-03 |
| Pilot | Status & hasil pilot, keputusan rollout | Dari SC-IMP-04 |
| Go-Live | Status persetujuan checklist | Dari SC-IMP-05 |
| Handover | Status serah terima per fase | Dari SC-IMP-06 |

### SC-IMP-02 — Data Migration

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Entitas Data | Enum | Produk, Outlet, Karyawan, Pelanggan, Pemasok, Saldo Awal | Ya |
| Template & Format Kolom | File | Format final di dokumen implementasi | Ya |
| Validasi | Status | Status validasi per entitas (valid/error) | Ya |
| Migration Result | Numeric | Jumlah record, jumlah error | Ya |
| Rekonsiliasi | Status | Dry run & rekonsiliasi sebelum go-live (AG-07) | Ya |

### SC-IMP-05 — Go-Live Checklist

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Item Kesiapan | Text | Operasional, data, perangkat, pelatihan, dukungan, pemantauan, cadangan, insiden | Ya |
| Owner | Reference | Pemilik item | Ya |
| Status | Enum | Belum / Selesai | Ya |
| Tanggal | Date | Tanggal penyelesaian | Kondisional |
| Persetujuan | Aksi | Disetujui pemilik proses sebelum go-live | Ya |

### SC-IMP-06 — Operational Handover

- Dokumentasi serah terima per fase: cakupan, dokumen terkait, penerima, tanggal serah terima (BR-OPS-14).

---

## 4. Aturan Bisnis & Perhitungan

- **Scalability (BR-OPS-08, NBR-05):** solusi mendukung minimal 100 outlet dan dapat diperluas tanpa merancang ulang proses bisnis inti.
- **Migration (BR-OPS-09, AG-07):** template migrasi + validasi; master data & saldo awal divalidasi, direkonsiliasi, ditandatangani sebelum go-live.
- **Training (BR-OPS-10, NBR-09):** materi dibedakan per role; alur kerja dapat dipelajari melalui pelatihan standar tanpa pendampingan berkelanjutan.
- **Pilot (BR-OPS-11, AG-04):** pilot terbatas sebelum rollout luas; minimal satu pilot F&B & satu retail menyelesaikan transaksi end-to-end.
- **Go-Live (BR-OPS-12, AG-10):** daftar periksa disetujui pemilik proses sebelum go-live; mencakup pelatihan, SOP, dukungan, pemantauan, cadangan data, proses insiden.
- **Handover (BR-OPS-14):** dokumen serah terima operasional tersedia pada akhir setiap fase (Should/P1).
- **KPI-08:** setup outlet baru ≤ 1 hari kerja setelah master data & perangkat siap.
- **KPI-09:** ≥ 90% pengguna target aktif pada bulan pertama go-live.
- **Boundary:** dukungan berkelanjutan & incident handling → PRD-20; perangkat keras → PRD-19; struktur outlet → PRD-02; akses pengguna → PRD-03.
- Detail teknis: struktur template migrasi final, format validasi & tool migrasi, durasi/kurikulum sesi pelatihan, kriteria numerik pemilihan outlet pilot, format checklist go-live, struktur dokumen serah terima → rencana implementasi, dokumen migrasi, materi delivery.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Migration Success | Success | "Migrasi selesai. Hasil validasi dapat diunduh." |
| Validation Failed | Error | "Terdapat error pada data migrasi. Perbaiki sebelum melanjutkan." |
| Checklist Incomplete | Validation | "Go-live tidak dapat dimulai sebelum seluruh item disetujui." |
| Handover Recorded | Info | "Serah terima operasional fase ini telah dicatat." |
| Migration Empty | Empty | "Belum ada data migrasi." |
| Training Empty | Empty | "Belum ada sesi pelatihan." |
| Pilot Not Started | Info | "Pilot belum dimulai." |
| Go-Live Approved | Success | "Daftar periksa go-live telah disetujui." |
| Access Restricted | Error | "Anda tidak memiliki hak akses untuk mengakses data implementasi ini." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-IMP-01 | Skenario minimal 100 outlet dapat dijalankan tanpa perubahan proses inti. |
| FR-IMP-02 | Template migrasi tersedia untuk entitas master yang ditentukan. |
| FR-IMP-03 | Validasi migrasi dapat dijalankan & menghasilkan status (record, error, rekonsiliasi). |
| FR-IMP-04 | Master data & saldo awal divalidasi, direkonsiliasi, & ditandatangani sebelum go-live. |
| FR-IMP-05 | Materi pelatihan dibedakan per role; pengguna dapat beroperasi setelah pelatihan standar. |
| FR-IMP-06 | Kesiapan pengguna terhadap alur kerja inti tervalidasi. |
| FR-IMP-07 | Pilot F&B & retail menyelesaikan transaksi end-to-end; hasil menjadi dasar rollout. |
| FR-IMP-08 | Go-live checklist tersedia & disetujui pemilik proses sebelum go-live. |
| FR-IMP-09 | Dokumen serah terima operasional tersedia pada akhir setiap fase. |
| FR-IMP-10 | Setup outlet baru selesai ≤ 1 hari kerja setelah master data & perangkat siap. |
| FR-IMP-11 | ≥ 90% pengguna target aktif pada bulan pertama go-live. |
| FR-IMP-12 | Instrumen KPI tersedia & baseline terkunci sebelum rollout luas. |
| FR-IMP-13 | Dependency (akses, outlet, produk, perangkat, dukungan) siap sebelum pelatihan & go-live. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-IMP-01 | PRD-22 Scalability & Multi-Outlet Readiness | BR-OPS-08, NBR-05 |
| FR-IMP-02 | PRD-22 Migration Template | BR-OPS-09, AS-05 |
| FR-IMP-03 | PRD-22 Migration Validation | BR-OPS-09, AG-07 |
| FR-IMP-04 | PRD-22 Dry Run & Rekonsiliasi | AG-07 |
| FR-IMP-05 | PRD-22 Training per Role | BR-OPS-10, NBR-09 |
| FR-IMP-06 | PRD-22 Training Readiness | BR-OPS-10 |
| FR-IMP-07 | PRD-22 Pilot Terbatas | BR-OPS-11, AG-04 |
| FR-IMP-08 | PRD-22 Go-Live Checklist | BR-OPS-12, AG-10 |
| FR-IMP-09 | PRD-22 Operational Handover | BR-OPS-14 |
| FR-IMP-10 | PRD-22 KPI-08 | KPI-08 |
| FR-IMP-11 | PRD-22 KPI-09 | KPI-09 |
| FR-IMP-12 | PRD-22 KPI Readiness | AG-12, KPI-09, AS-07 |
| FR-IMP-13 | PRD-22 Dependency Readiness | BR-OPS-12, AG-10 |

---

## 8. Batas & Out of Scope

- Payroll, recruitment, dan HRIS lengkap — dikecualikan BRD.
- Pengembangan sistem akuntansi penuh — dikecualikan BRD.
- Konten kurikulum pelatihan internal perusahaan (hanya materi penggunaan platform).
- Pengelolaan perangkat keras — PRD-19.
- Dukungan berkelanjutan & incident handling — PRD-20.
- Pembuatan hardware proprietary — dikecualikan BRD.
- Detail teknis: struktur template migrasi final, format validasi & tool migrasi, durasi/kurikulum sesi pelatihan, kriteria numerik pemilihan outlet pilot, format checklist go-live, struktur dokumen serah terima → rencana implementasi, dokumen migrasi, dan materi delivery bersama pemilik proses.

*Dokumen ini adalah turunan fungsional dari PRD-22; detail teknis ditentukan pada SRS/Technical Design.*