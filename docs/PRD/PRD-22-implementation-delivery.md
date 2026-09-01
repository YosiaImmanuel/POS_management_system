# PRD - Unified Multibranch POS Platform - Modul Implementation & Delivery

# [PRD-022] - Implementation & Delivery

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Implementation & Delivery | Product Owner, Implementation / Support Team, Head of Operations, Outlet Manager, Training Participants | Web / Offline (workshop, migrasi, UAT) | P0 / Must Have — Phase 0 Discovery & Phase 1 Core POS & HQ | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner |
| Approver | Business Sponsor / Head of Operations |
| Contributor | Business Analyst, Implementation & Support, Training Team, Data / Migration Team, QA Engineer, Outlet Manager |
| Informed | Steering Committee, Finance, Technology, Regional / Outlet Manager, Internal Audit |

---

# Background Context

Implementation & Delivery merupakan modul yang mengatur kesiapan adopsi platform: skalabilitas penggunaan hingga ratusan outlet, migrasi data beserta validasinya, pelatihan per role, pilot terbatas, daftar periksa go-live, dan serah terima operasional pada akhir setiap fase.

BRD menempatkan kebutuhan ini pada domain **9.8 Keamanan, Implementasi, dan Dukungan**. Detail dukungan pasca go-live ditangani **PRD-20 Monitoring & Support**, sedangkan PRD-22 fokus pada kesiapan dan pelaksanaan implementasi.

**Referensi BRD: BR-OPS-08 s.d. BR-OPS-12, BR-OPS-14, NBR-05, NBR-09.**

---

# Problem Definition

## Apa problem / job yang dituju?

Implementasi platform multicabang berisiko gagal apabila migrasi data buruk, pengguna tidak terlatih, rollout tidak melalui pilot, dan tidak ada daftar periksa go-live. Bisnis membutuhkan mekanisme implementasi terencana yang menjamin adopsi dan kesiapan operasional.

**Referensi BRD: R-07, R-08, AS-05, AS-07, AS-08.**

## Siapa yang menghadapi problem ini & seberapa penting?

- Product Owner.
- Implementation & Support Team.
- Head of Operations.
- Regional / Outlet Manager.
- Finance dan Internal Audit sebagai pengguna hasil migrasi dan penerimaan go-live.

Modul ini merupakan **P0 / Must Have** karena BR-OPS-08 s.d. BR-OPS-12 berstatus Must dan mendukung acceptance gate AG-07, AG-10, dan AG-12.

## Bagaimana mereka menyelesaikannya hari ini?

BRD tidak mendefinisikan proses implementasi existing tertentu.

Kondisi target ditetapkan BRD: migrasi dengan template dan validasi, pelatihan per role, pilot terbatas sebelum rollout luas, daftar periksa go-live yang disetujui pemilik proses, serta serah terima operasional setiap akhir fase.

**Referensi BRD: BR-OPS-09 s.d. BR-OPS-12, BR-OPS-14.**

---

# Jobs To Be Done

- Sebagai bisnis, saya ingin platform dapat digunakan dari satu hingga ratusan outlet tanpa mengubah proses bisnis inti.
  - **Referensi BRD: BR-OPS-08, NBR-05.**

- Sebagai tim implementasi, saya ingin template migrasi data beserta mekanisme validasinya agar data dipindahkan dengan benar.
  - **Referensi BRD: BR-OPS-09.**

- Sebagai bisnis, saya ingin materi dan sesi pelatihan yang dibedakan per role pengguna agar pengguna dapat mengoperasikan sistem.
  - **Referensi BRD: BR-OPS-10, NBR-09.**

- Sebagai bisnis, saya ingin implementasi melalui pilot terbatas sebelum rollout yang lebih luas.
  - **Referensi BRD: BR-OPS-11.**

- Sebagai pemilik proses, saya ingin daftar periksa go-live yang saya setujui sebelum outlet beroperasi di platform.
  - **Referensi BRD: BR-OPS-12.**

- Sebagai bisnis, saya ingin dokumen serah terima operasional pada akhir setiap fase.
  - **Referensi BRD: BR-OPS-14.**

- Sebagai Operasional, saya ingin outlet baru dapat beroperasi maksimal 1 hari kerja setelah master data dan perangkat siap.
  - **Referensi BRD: KPI-08.**

- Sebagai Product Owner, saya ingin instrumen pengukuran KPI tersedia dan baseline terkunci sebelum rollout luas.
  - **Referensi BRD: AG-12, KPI-09.**

---

# Scope of Work

## 1. Scalability & Multi-Outlet Readiness

Sistem harus mendukung operasional dari satu hingga ratusan outlet tanpa mengubah proses bisnis inti.

Mencakup:

- Kapabilitas tenant/outlet yang dapat ditambah secara bertahap.
- Konfigurasi yang tidak memerlukan perubahan proses inti saat jumlah outlet bertambah.
- Verifikasi kelayakan terhadap target minimal 100 outlet.

**Referensi BRD: BR-OPS-08, NBR-05.**

## 2. Data Migration Template & Validation

Implementasi harus menyediakan template migrasi data beserta mekanisme validasinya.

Mencakup:

- Template migrasi untuk master produk, outlet, karyawan, pelanggan, pemasok, dan saldo awal persediaan.
- Mekanisme validasi data hasil migrasi.
- Proses dry run dan rekonsiliasi sebelum go-live.
- Dasar acceptance gate AG-07 (Data Migration).

**Referensi BRD: BR-OPS-09, AS-05, AG-07.**

## 3. Training per Role

Implementasi harus menyediakan materi dan sesi pelatihan yang dibedakan per role pengguna.

Mencakup:

- Materi pelatihan per role (kasir, waiter, kitchen, inventory, outlet manager, HQ, finance).
- Sesi pelatihan standar yang memungkinkan pengguna beroperasi tanpa pendampingan berkelanjutan.
- Verifikasi kesiapan pengguna terhadap alur kerja inti.

**Referensi BRD: BR-OPS-10, NBR-09.**

## 4. Pilot Terbatas

Implementasi harus melalui pilot terbatas sebelum rollout yang lebih luas.

Mencakup:

- Kriteria pemilihan outlet pilot.
- Skenario transaksi end-to-end sesuai cakupan fase.
- Pemenuhan acceptance gate AG-04 (Pilot Acceptance).
- Keputusan rollout berdasarkan hasil pilot.

**Referensi BRD: BR-OPS-11, AG-04.**

## 5. Go-Live Checklist

Implementasi harus memiliki daftar periksa go-live yang disetujui pemilik proses.

Mencakup:

- Daftar periksa kesiapan operasional, data, perangkat, pelatihan, dukungan, dan pemantauan.
- Persetujuan daftar periksa oleh pemilik proses sebelum go-live.
- Dasar acceptance gate AG-10 (Operational Readiness).

**Referensi BRD: BR-OPS-12, AG-10.**

## 6. Operational Handover

Bisnis harus memperoleh dokumen serah terima operasional pada akhir setiap fase.

Mencakup:

- Dokumentasi serah terima operasional per fase.
- Kepastian pengetahuan dan tanggung jawab beralih ke tim operasional.
- Dasar kesiapan fase berikutnya.

**Referensi BRD: BR-OPS-14.**

---

# Out of Scope

- Payroll, recruitment, dan HRIS lengkap (BRD Bab 6.2).
- Pengembangan sistem akuntansi penuh (BRD Bab 6.2).
- Konten kurikulum pelatihan internal perusahaan (hanya materi penggunaan platform).
- Pengelolaan perangkat keras (milik PRD-19).
- Dukungan berkelanjutan dan incident handling (milik PRD-20).
- Pembuatan hardware proprietary (BRD Bab 6.2).

---

# User Flow

```text
Fase 0 Discovery
    ↓
Baseline KPI & keputusan bisnis dikunci
    ↓
Template migrasi & validasi (BR-OPS-09)
    ↓
Pelatihan per role (BR-OPS-10)
    ↓
Pilot terbatas (BR-OPS-11)
    ↓
Go-live checklist disetujui pemilik proses (BR-OPS-12)
    ↓
Rollout & serah terima operasional (BR-OPS-14)
    ↓
Monitoring & Support (PRD-20)
```

---

# Spesifikasi Field

- **Migration Template**: entitas data, format kolom, validasi wajib, pemetaan sumber, status.
- **Migration Result**: jumlah record, jumlah error, status validasi, rekonsiliasi.
- **Training Session**: role target, materi, peserta, status selesai, umpan balik.
- **Pilot Checklist**: outlet pilot, skenario, status, hasil, keputusan.
- **Go-Live Checklist**: item kesiapan, pemilik, status, tanggal, persetujuan.
- **Handover Document**: cakupan, dokumen terkait, penerima, tanggal serah terima.

Detail format final dikunci pada SRS/FRD dan dokumen implementasi.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Prioritas | BRD |
| :---- | :---- | :---- | :---- |
| Sebagai bisnis, saya ingin platform mendukung hingga ratusan outlet. | - Skenario minimal 100 outlet dapat dijalankan tanpa perubahan proses inti. | High | BR-OPS-08, NBR-05 |
| Sebagai tim implementasi, saya ingin template migrasi data. | - Template tersedia untuk entitas data yang ditentukan.<br>- Validasi dapat dijalankan dan menghasilkan status. | High | BR-OPS-09 |
| Sebagai bisnis, saya ingin pelatihan per role. | - Materi dibedakan per role.<br>- Pengguna dapat beroperasi setelah pelatihan standar. | High | BR-OPS-10, NBR-09 |
| Sebagai bisnis, saya ingin pilot terbatas sebelum rollout luas. | - Pilot F&B dan retail menjalankan transaksi end-to-end.<br>- Hasil pilot menjadi dasar rollout. | High | BR-OPS-11 |
| Sebagai pemilik proses, saya ingin go-live checklist yang saya setujui. | - Checklist tersedia dan disetujui sebelum go-live. | High | BR-OPS-12 |
| Sebagai bisnis, saya ingin dokumen serah terima per fase. | - Dokumen serah terima tersedia pada akhir setiap fase. | Medium | BR-OPS-14 |

---

# Forecasted Impact Metrics

| KPI | Target BRD | Keterkaitan |
| :---- | :---- | :---- |
| KPI-08 | Setup outlet baru maksimal 1 hari kerja setelah master data dan perangkat siap | Template, pelatihan, dan checklist go-live |
| KPI-09 | Minimal 90% pengguna target aktif pada bulan pertama go-live | Pelatihan dan pilot |

---

# Dependency

- **PRD-02 Organization & Outlet Management** — struktur outlet untuk setup dan rollout.
- **PRD-04 Product & Catalog Management** — master produk untuk migrasi.
- **PRD-19 Device Management** — kesiapan perangkat outlet.
- **PRD-20 Monitoring & Support** — kesiapan dukungan pasca go-live.
- **PRD-03 User, Role & Permission** — akses pengguna untuk pelatihan dan go-live.
- **PRD-16 Approval & Audit** — persetujuan aktivitas implementasi bila dipersyaratkan.

---

# Wording (Microcopy)

| Konteks | Pesan |
| :---- | :---- |
| Migrasi selesai | "Migrasi selesai. Hasil validasi dapat diunduh." |
| Validasi gagal | "Terdapat error pada data migrasi. Perbaiki sebelum melanjutkan." |
| Checklist belum lengkap | "Go-live tidak dapat dimulai sebelum seluruh item disetujui." |
| Serah terima | "Serah terima operasional fase ini telah dicatat." |

---

# Design

PRD ini tidak menetapkan design UI final. Kebutuhan UI untuk pusat implementasi (migrasi, pelatihan, checklist go-live, handover) ditetapkan pada tahap UI/UX dan SRS/FRD.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-OPS-08 | Platform dapat digunakan dari satu hingga ratusan outlet tanpa mengubah proses bisnis inti | Scalability & Multi-Outlet Readiness |
| BR-OPS-09 | Implementasi menyediakan template migrasi data beserta mekanisme validasinya | Data Migration Template & Validation |
| BR-OPS-10 | Implementasi menyediakan materi dan sesi pelatihan yang dibedakan per role pengguna | Training per Role |
| BR-OPS-11 | Implementasi harus melalui pilot terbatas sebelum rollout yang lebih luas | Pilot Terbatas |
| BR-OPS-12 | Implementasi memiliki daftar periksa go-live yang disetujui pemilik proses | Go-Live Checklist |
| BR-OPS-14 | Bisnis memperoleh dokumen serah terima operasional pada akhir setiap fase | Operational Handover |
| NBR-05 | Solusi mendukung minimal 100 outlet dan dapat diperluas tanpa merancang ulang proses bisnis inti | Scalability |
| NBR-09 | Alur kerja dapat dipelajari melalui pelatihan standar tanpa pendampingan berkelanjutan | Training |
| KPI-08 | Waktu setup outlet baru maksimal 1 hari kerja setelah master data dan perangkat siap | Impact Metrics |
| KPI-09 | Minimal 90% pengguna target aktif pada bulan pertama go-live | Impact Metrics |
| AG-04 | Pilot Acceptance: minimal satu pilot F&B dan satu pilot retail menyelesaikan transaksi end-to-end | Pilot |
| AG-07 | Data Migration: master data dan saldo awal divalidasi, direkonsiliasi, dan ditandatangani | Migration |
| AG-10 | Operational Readiness: pelatihan, SOP, dukungan, pemantauan, cadangan data, dan proses insiden tersedia | Go-Live |
| AG-12 | KPI Readiness: instrumen pengukuran KPI tersedia dan baseline terkunci sebelum rollout luas | KPI Readiness |
| AS-05 | Master produk, outlet, karyawan, pelanggan, pemasok, dan saldo awal tersedia atau dapat dimigrasikan | Migration Dependency |
| AS-07 | Baseline KPI tersedia atau akan diukur selama discovery dan pilot | KPI Readiness |
| AS-08 | Pemilik proses menyediakan waktu untuk workshop, UAT, pelatihan, dan persetujuan | Training / Go-Live Dependency |
| R-07 | Migrasi master data dan saldo awal buruk dapat menyebabkan go-live gagal | Risk Context |
| R-08 | Sistem terlalu kompleks bagi pengguna outlet dapat menurunkan adopsi | Risk Context |

---

# Prioritas Requirement

| Requirement | Prioritas BRD | Prioritas PRD |
| :---- | :---- | :---- |
| Scalability hingga ratusan outlet | Must — BR-OPS-08 | P0 |
| Data Migration Template & Validation | Must — BR-OPS-09 | P0 |
| Training per Role | Must — BR-OPS-10 | P0 |
| Pilot Terbatas | Must — BR-OPS-11 | P0 |
| Go-Live Checklist | Must — BR-OPS-12 | P0 |
| Operational Handover | Should — BR-OPS-14 | P1 |
| Scalability NFR (min. 100 outlet) | Must — NBR-05 | P0 |
| Usability via Standard Training | Must — NBR-09 | P0 |

---

# Boundary Antar Modul

### PRD-20 Monitoring & Support

Mengelola monitoring, dukungan, eskalasi, dan insiden pasca go-live.

PRD-22 memastikan kesiapan dukungan masuk daftar periksa go-live, sedangkan operasional berkelanjutan menjadi tanggung jawab PRD-20.

### PRD-19 Device Management

Mengelola perangkat dan register.

PRD-22 menggunakan kesiapan perangkat sebagai salah satu item go-live checklist.

### PRD-02 Organization & Outlet Management

Mengelola struktur outlet.

PRD-22 menggunakan struktur outlet untuk perencanaan setup dan rollout.

### PRD-03 User, Role & Permission

Mengelola akses pengguna.

PRD-22 memastikan akses pengguna tersedia sebelum pelatihan dan go-live.

### PRD-10 Reporting & Dashboard

Menyajikan pelaporan dan monitoring.

PRD-22 menggunakan data adopsi (KPI-09) sebagai ukuran keberhasilan implementasi.

---

# Catatan Penting untuk Implementasi

PRD ini tidak mengunci detail yang belum ditetapkan BRD:

- Struktur template migrasi final.
- Format validasi dan tool migrasi.
- Durasi dan kurikulum sesi pelatihan.
- Kriteria numerik pemilihan outlet pilot.
- Format daftar periksa go-live.
- Struktur dokumen serah terima.

Detail tersebut harus ditentukan pada rencana implementasi, dokumen migrasi, dan materi delivery bersama pemilik proses terkait.

---

# Catatan Penutup

PRD-022 merupakan turunan dari **BRD Sistem POS Multicabang Terpadu v3.0 Corporate**, khususnya domain **9.8 Keamanan, Implementasi, dan Dukungan** serta acceptance gate terkait implementasi.

Requirement utama yang menjadi dasar:

- **BR-OPS-08 — Must:** penggunaan satu hingga ratusan outlet tanpa perubahan proses inti.
- **BR-OPS-09 — Must:** template migrasi data dan validasi.
- **BR-OPS-10 — Must:** pelatihan dibedakan per role.
- **BR-OPS-11 — Must:** pilot terbatas sebelum rollout luas.
- **BR-OPS-12 — Must:** daftar periksa go-live yang disetujui pemilik proses.
- **BR-OPS-14 — Should:** dokumen serah terima operasional per fase.
- **NBR-05 — Must:** skala minimal 100 outlet.
- **NBR-09 — Must:** alur kerja dapat dipelajari melalui pelatihan standar.

Modul ini melengkapi cakupan implementasi dan delivery yang sebelumnya belum dimiliki modul lain: PRD-20 menangani operasional berkelanjutan (monitoring/support), sedangkan PRD-22 menangani kesiapan dan pelaksanaan implementasi (skalabilitas, migrasi, pelatihan, pilot, go-live, dan handover).
