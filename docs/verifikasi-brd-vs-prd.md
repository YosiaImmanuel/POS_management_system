# Laporan Verifikasi PRD vs BRD — Unified Multibranch POS Platform

| Atribut | Keterangan |
| :---- | :---- |
| Tanggal | 11 Agustus 2026 |
| Basis BRD | `docs/BRD/BRD_Sistem_POS_Multicabang_Terpadu_v3_0_Corporate.docx` (v3.0) |
| Jumlah PRD sebelum | 20 modul |
| Jumlah PRD sesudah | 22 modul |
| Total BRD ID | 164 (134 BR + 18 BRU + 12 NBR) |
| Cakupan BRD ID sebelum | 136 / 164 (83%) |
| Cakupan BRD ID sesudah | 164 / 164 (100%) |

---

## 1. Ringkasan Eksekutif

Verifikasi membandingkan seluruh identitas kebutuhan BRD (134 business requirement, 18 business rule, 12 persyaratan non-fungsional) terhadap referensi yang dicantumkan pada 20 file PRD existing.

**Temuan utama sebelum penyesuaian:**

1. **28 ID BRD tidak disebut oleh PRD mana pun**, terbagi atas:
   - **Operasional Retail** (`BR-RTL-05` s.d. `BR-RTL-12`) — 8 ID — tidak ada modul retail operations.
   - **Keuangan/Akuntansi** (`BR-FIN-10`, `BR-FIN-11`, `BR-FIN-12`) — 3 ID — konten sudah dibahas PRD-15 (Accounting Posting Context) tetapi ID tidak dicantumkan.
   - **Implementasi & Delivery** (`BR-OPS-08` s.d. `BR-OPS-12`, `BR-OPS-14`) — 6 ID — tidak ada modul yang menangani.
   - **Business rule** (`BRU-06`, `BRU-07`, `BRU-10`, `BRU-14`, `BRU-15`, `BRU-16`) — 6 ID.
   - **NFR** (`NBR-02`, `NBR-03`, `NBR-05`, `NBR-09`, `NBR-12`) — 5 ID.
2. **Penempatan prioritas** sebagian besar sudah selaras (MoSCoW ↔ P0/P1/P2). Ditemukan satu koreksi signifikan pada PRD-10: "Scheduled Report" dan "CSV/PDF/Excel Export" dinyatakan "Tidak ditetapkan BRD", padahal BRD menetapkan `BR-FIN-15` (jadwal laporan, Could) dan `BR-FIN-14` (ekspor sesuai hak akses).
3. **Tidak ditemukan** referensi ID yang tidak valid/typo pada seluruh PRD.
4. **Scope creep** tidak ditemukan pada bagian yang dianalisis; sebagian besar item "TBD" memang merupakan detail teknis yang menurut BRD diturunkan ke SRS.

**Tindakan yang dilakukan:**

- **Backfill** 14 ID BRD ke 8 modul existing (PRD-06, 09, 10, 12, 15, 16, 17, 18) — baik pada section `BRD Reference / Traceability`, `Prioritas Requirement`, maupun `Catatan Penutup`.
- **Membuat 2 PRD baru** untuk area yang tidak tercakup:
  - `PRD-21 Retail Operations` — `BR-RTL-05` s.d. `BR-RTL-12`.
  - `PRD-22 Implementation & Delivery` — `BR-OPS-08` s.d. `BR-OPS-12`, `BR-OPS-14`, `NBR-05`, `NBR-09`.

---

## 2. Metodologi

1. Ekstraksi seluruh ID BRD yang disebut pada tiap PRD (section `BRD Reference / Traceability` + referensi inline).
2. Pembangunan baseline 164 ID BRD beserta domain dan prioritas MoSCoW dari BRD v3.0.
3. Perbandingan dua arah (BRD→PRD dan PRD→BRD) untuk mendeteksi ID yang tidak tercakup.
4. Validasi ID untuk memastikan tidak ada referensi palsu/typo.
5. Pengecekan keselarasan prioritas dan penempatan modul.
6. Penyesuaian langsung pada file PRD dan pembuatan 2 PRD baru.

---

## 3. Matriks Cakupan per Domain

| Domain BRD | Jumlah ID | Sebelum | Sesudah | Keterangan |
| :---- | :---- | :---- | :---- | :---- |
| BR-HQ — Headquarter & Multicabang | 13 | 13 | 13 | Lengkap sejak awal |
| BR-POS — POS, Pesanan & Pembayaran | 29 | 29 | 29 | Lengkap sejak awal |
| BR-FNB — Operasional F&B | 15 | 15 | 15 | Lengkap sejak awal |
| BR-RTL — Operasional Retail & Omnichannel | 12 | 4 | 12 | +8 via PRD-21 |
| BR-INV — Produk, Inventaris & Purchasing | 19 | 19 | 19 | Lengkap sejak awal |
| BR-CRM — Pelanggan, Promosi & Loyalitas | 15 | 15 | 15 | Lengkap sejak awal |
| BR-FIN — Pelaporan, Keuangan & Akuntansi | 15 | 12 | 15 | +3 via backfill PRD-15 |
| BR-OPS — Keamanan, Implementasi & Dukungan | 16 | 10 | 16 | +6 via PRD-22 |
| BRU — Business Rules | 18 | 12 | 18 | +6 backfill |
| NBR — Persyaratan Non-Fungsional | 12 | 7 | 12 | +5 backfill & PRD-22 |
| **Total** | **164** | **136** | **164** | |

---

## 4. Log Perubahan pada PRD Existing

### PRD-06 POS & Order Management
- Tambah `NBR-03` (performa checkout & pencarian produk) pada `BRD Reference / Traceability` dan `Catatan Penutup`.

### PRD-09 Inventory Management
- Tambah `BRU-06` (pergerakan stok tidak boleh dihapus) dan `BRU-07` (transfer selesai setelah konfirmasi penerimaan) pada `BRD Reference / Traceability` dan `Catatan Penutup`.

### PRD-10 Reporting & Dashboard
- Tambah `BR-FIN-15` (laporan terjadwal) pada `BRD Reference / Traceability`.
- Koreksi `Prioritas Requirement`: `Scheduled Report` diubah dari "Tidak ditetapkan BRD | TBD" menjadi `Could — BR-FIN-15 | P2`.
- Koreksi `Prioritas Requirement`: `CSV/PDF/Excel Export` diubah dari "Tidak ditetapkan BRD | TBD" menjadi `Turunan BR-FIN-14 | P1`.

### PRD-12 Loyalty Management
- Tambah `BRU-14` (poin hanya untuk transaksi yang memenuhi status/aturan) pada `BRD Reference / Traceability`, `Prioritas Requirement`, dan `Catatan Penutup`.

### PRD-15 Finance & Reconciliation
- Tambah `BR-FIN-10` (mapping akun pendapatan/diskon/pajak/service charge) dan `BR-FIN-11` (mapping akun kas/clearing/biaya/persediaan/HPP) — **Must**.
- Tambah `BR-FIN-12` (posting jurnal periodik & penguncian periode) — **Should**.
- Tambah `BRU-15` (persetujuan Finance sebelum go-live) dan `BRU-16` (satu metrik satu definisi).
- Perbarui `Prioritas Requirement` (Account Mapping P0, Journal Posting & Period Lock P1), `Catatan Penting untuk Implementasi`, dan `Catatan Penutup`.

### PRD-16 Approval & Audit
- Tambah `BR-OPS-02` (matriks persetujuan untuk aktivitas sensitif) pada `BRD Reference / Traceability`, `Prioritas Requirement`, dan `Catatan Penutup`.

### PRD-17 Offline & Synchronization
- Tambah `BRU-10` (transaksi offline sah berdasarkan konfigurasi terakhir; tidak dihapus karena konflik sinkronisasi) dan `NBR-02` (kontinuitas offline 24 jam) pada `BRD Reference / Traceability`, `Prioritas Requirement`, dan `Catatan Penutup`.

### PRD-18 Integration Management
- Tambah `NBR-12` (antarmuka terdokumentasi dan berversi) pada `BRD Reference / Traceability`, `Prioritas Requirement`, dan `Catatan Penutup`.

---

## 5. PRD Baru

### PRD-21 Retail Operations
Mencakup `BR-RTL-05` s.d. `BR-RTL-12`:

| ID | Requirement | Prioritas |
| :---- | :---- | :---- |
| BR-RTL-05 | Pengembalian barang sesuai kebijakan retur | Must / P0 |
| BR-RTL-06 | Penukaran barang dengan perhitungan selisih nilai | Must / P0 |
| BR-RTL-07 | Pengembalian barang lintas outlet | Should / P1 |
| BR-RTL-08 | Visibilitas stok pada lokasi lain | Should / P1 |
| BR-RTL-09 | Pemenuhan pickup / ship from store | Should / P1 |
| BR-RTL-10 | Batch & tanggal kedaluwarsa | Could / P2 |
| BR-RTL-11 | Nomor seri | Could / P2 |
| BR-RTL-12 | Barcode timbangan / berat variabel | Could / P2 |

### PRD-22 Implementation & Delivery
Mencakup `BR-OPS-08` s.d. `BR-OPS-12`, `BR-OPS-14`, `NBR-05`, `NBR-09`:

| ID | Requirement | Prioritas |
| :---- | :---- | :---- |
| BR-OPS-08 | Penggunaan satu hingga ratusan outlet tanpa perubahan proses inti | Must / P0 |
| BR-OPS-09 | Template migrasi data & validasi | Must / P0 |
| BR-OPS-10 | Pelatihan dibedakan per role | Must / P0 |
| BR-OPS-11 | Pilot terbatas sebelum rollout luas | Must / P0 |
| BR-OPS-12 | Daftar periksa go-live disetujui pemilik proses | Must / P0 |
| BR-OPS-14 | Dokumen serah terima operasional per fase | Should / P1 |
| NBR-05 | Skala minimal 100 outlet | Must / P0 |
| NBR-09 | Alur kerja dapat dipelajari via pelatihan standar | Must / P0 |

---

## 6. Status Akhir Cakupan per Modul

| Modul | BR | BRU | NBR | Total ID |
| :---- | :---- | :---- | :---- | :---- |
| PRD-01 Authentication & Access | 8 | 2 | 2 | 12 |
| PRD-02 Organization & Outlet | 21 | 1 | 0 | 22 |
| PRD-03 User, Role & Permission | 9 | 3 | 2 | 14 |
| PRD-04 Product & Catalog | 16 | 1 | 0 | 17 |
| PRD-05 Customer Management | 13 | 3 | 2 | 18 |
| PRD-06 POS & Order Management | 37 | 8 | 1 | 46 |
| PRD-07 Payment Management | 15 | 5 | 1 | 21 |
| PRD-08 Shift & Cash | 7 | 4 | 0 | 11 |
| PRD-09 Inventory Management | 21 | 6 | 0 | 27 |
| PRD-10 Reporting & Dashboard | 11 | 4 | 0 | 15 |
| PRD-11 Promotion & Discount | 13 | 2 | 0 | 15 |
| PRD-12 Loyalty Management | 7 | 3 | 0 | 10 |
| PRD-13 F&B Operations | 15 | 0 | 0 | 15 |
| PRD-14 Purchasing & Supplier | 4 | 0 | 0 | 4 |
| PRD-15 Finance & Reconciliation | 13 | 2 | 0 | 15 |
| PRD-16 Approval & Audit | 5 | 3 | 1 | 9 |
| PRD-17 Offline & Synchronization | 2 | 5 | 1 | 8 |
| PRD-18 Integration Management | 7 | 2 | 3 | 12 |
| PRD-19 Device Management | 7 | 3 | 0 | 10 |
| PRD-20 Monitoring & Support | 5 | 3 | 5 | 13 |
| PRD-21 Retail Operations *(baru)* | 9 | 3 | 0 | 12 |
| PRD-22 Implementation & Delivery *(baru)* | 6 | 0 | 2 | 8 |

Catatan: jumlah ID per modul dapat melebihi jumlah ID unik domain karena satu ID dapat dirujuk oleh beberapa modul (dependency/cross-module).

---

## 7. Catatan dan Rekomendasi Lanjutan

1. **BR-CRM-15 (segmentasi pelanggan)** berprioritas *Could* dan dicantumkan sebagai *Out of Scope* pada PRD-05, PRD-11, dan PRD-12. Keputusan ini selaras dengan BRD (prioritas Could) — tidak diperlukan modul baru pada fase ini.
2. **BR-OPS-02 (matriks persetujuan)** kini dimiliki PRD-16; PRD-06 dan PRD-08 menyebut ID yang sama sebagai konteks, konsisten dengan boundary yang sudah ada.
3. **PRD-21** dan **PRD-22** dibuat mengikuti struktur template yang dipakai 20 PRD existing agar konsisten untuk langkah berikutnya (SRS/FRD).
4. Detail teknis (struktur data, API, formula, algoritma sinkronisasi, dsb.) tetap mengikuti kaidah BRD Bab 6.4 dan tidak dikunci pada PRD.
5. Disarankan verifikasi silang terhadap dokumen turunan berikutnya (SRS, FRD, backlog) menggunakan matriks pada Bab 17 BRD.

---

## 8. File yang Terlibat

**Diedit (8):** `PRD-06`, `PRD-09`, `PRD-10`, `PRD-12`, `PRD-15`, `PRD-16`, `PRD-17`, `PRD-18`.

**Dibuat (2):** `PRD-21-retail-operations.md`, `PRD-22-implementation-delivery.md`.

**Dibuat (laporan ini):** `verifikasi-brd-vs-prd.md`.

---

*Dokumen ini adalah hasil verifikasi traceability dan tidak mengubah status persetujuan BRD v3.0.*
