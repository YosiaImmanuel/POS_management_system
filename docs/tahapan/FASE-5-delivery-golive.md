# FASE 5: Implementasi, Migrasi Data, Pengujian & Go-Live

> **Fokus Utama:** Menyiapkan peluncuran sistem ke lingkungan produksi secara aman dan terukur. Mencakup pemindahan data master dari sistem lama (*Data Migration*), pengujian beban dan penerimaan pengguna (*UAT & Stress Test*), mode latihan kasir (*Training Mode*), prosedur pemotongan sistem (*Cut-over & Go-Live*), dan masa stabilisasi operasional (*Hypercare*).  
> **Modul Terkait:** FRD-22 (Implementation & Delivery).  
> **Prasyarat:** Seluruh modul fitur pada Fase 0 s.d. Fase 4 telah selesai dikembangkan dan lolos pengujian internal.  
> **Estimasi Prioritas:** P1 (Delivery & Quality Assurance).

---

## 1. Peta Alur Persiapan Peluncuran (Go-Live Pipeline)

```mermaid
flowchart TD
    subgraph DataPreparation [1. Persiapan Data]
        Cleanse["Pembersihan Data Lama<br>(Deduplikasi Pelanggan & SKU)"]
        MigrateScripts["Eksekusi Skrip Migrasi<br>(Katalog, Stok Awal, Customer)"]
        VerifyData["Rekonsiliasi Saldo Data Awal"]
        Cleanse --> MigrateScripts --> VerifyData
    end

    subgraph TestingAndReadiness [2. Pengujian & Pelatihan]
        UAT["User Acceptance Testing (UAT)<br>bersama Store Manager & Kasir"]
        LoadTest["Pengujian Beban (Stress Test)<br>Simulasi Jam Sibuk Transaksi"]
        TrainingMode["Simulasi Kasir (Mode Latihan)<br>Training Staf tanpa Efek Finansial"]
        UAT --> LoadTest --> TrainingMode
    end

    subgraph CutOverAndGoLive [3. Peluncuran & Operasional]
        FreezeOld["Pembekuan Sistem Lama (Cut-off)"]
        StockTakeFinal["Stock Opname & Saldo Kas Final"]
        PilotStore["Peluncuran Percontohan (Pilot Outlet)"]
        FullRollout["Peluncuran Menyeluruh (Full Rollout)"]
        Hypercare["Masa Pendampingan Stabilisasi (14 Hari)"]
        FreezeOld --> StockTakeFinal --> PilotStore --> FullRollout --> Hypercare
    end

    VerifyData --> UAT
    TrainingMode --> FreezeOld
```

---

## 2. Checklist Tugas Per Tahapan Implementasi

### 2.1 Tahap 5.1: Migrasi Data Master & Saldo Awal (Data Migration)
*Memindahkan data dari spreadsheet / database sistem lama ke skema database baru secara tervalidasi dan tanpa inkonsistensi.*

#### Checklist Backend (Laravel)
- [ ] **Skrip & Perintah Artisan Migrasi Data**:
  - [ ] `php artisan migrate:import-categories` (impor struktur kategori hierarkis).
  - [ ] `php artisan migrate:import-products` (impor master produk, SKU, barcode, satuan, harga per cabang).
  - [ ] `php artisan migrate:import-customers` (impor riwayat pelanggan, no telepon unik, dan persetujuan privasi).
  - [ ] `php artisan migrate:import-initial-stocks` (impor saldo awal stok fisik per gudang dan catat sebagai saldo awal kartu stok `INITIAL_STOCK`).
  - [ ] `php artisan migrate:import-suppliers` (impor data vendor dan syarat pembayaran).
  - [ ] `php artisan migrate:import-coa` (impor bagan akun akuntansi).
- [ ] **Data Cleansing & Validation Engine**:
  - [ ] Skrip pendeteksi duplikasi barcode dan SKU sebelum diunggah ke database.
  - [ ] Standarisasi format nomor telepon Indonesia (konversi awalan `08`, `+628`, `628` menjadi format seragam).
  - [ ] Mekanisme *Dry-Run* (simulasi impor untuk mendeteksi baris data rusak/gagal tanpa mengubah database).
  - [ ] Skrip pembatalan darurat (*Rollback Migration Tool*) jika proses migrasi mengalami anomali.

#### Checklist Frontend (Nuxt.js)
- [ ] **Halaman Web (Backoffice Data Management)**:
  - [ ] `pages/admin/settings/data-import.vue`: Antarmuka unggah berkas template Excel/CSV dengan panduan kolom wajib dan tombol unduh format template.
  - [ ] Komponen indikator progres impor dengan visual status: Total Baris, Berhasil Diimpor, Gagal/Lewati, dan Unduh Log Kesalahan.

---

### 2.2 Tahap 5.2: UAT, Stress Testing & Pengujian Keamanan (Quality Assurance)
*Memastikan performa aplikasi tangguh menangani lonjakan transaksi serentak dan aman dari celah keamanan.*

#### Checklist Pengujian Teknis & Performa
- [ ] **Stress & Concurrency Testing**:
  - [ ] Simulasi 500 permintaan transaksi order serentak per detik menggunakan alat uji beban (*k6* atau *Apache JMeter*).
  - [ ] Validasi integritas stok: Pastikan tidak terjadi *race condition* (stok barang tidak minus saat dibeli oleh 5 kasir bersamaan).
  - [ ] Uji performa pemuatan katalog di kasir POS: Waktu respons API katalog wajib di bawah 500ms untuk 5.000 item produk.
- [ ] **UAT Kasir & Operasional Toko**:
  - [ ] Uji coba skenario pesanan makan di tempat (Dine In) + meja + cetak KDS dapur.
  - [ ] Uji coba skenario pemadaman internet: Kasir membuat 20 transaksi offline, memverifikasi cetak struk tunai lokal, lalu menyalakan kembali internet untuk memastikan data tersinkronisasi tanpa duplikasi.
  - [ ] Uji coba aksi pembatalan pesanan (Void) dan pengembalian uang (Refund) dengan verifikasi supervisor PIN.
- [ ] **Audit Keamanan (Security Hardening)**:
  - [ ] Pemeriksaan kebocoran data antar cabang (*Data Leakage Prevention*): Pastikan token Store Manager Cabang A tidak dapat memanggil API laporan Cabang B (HTTP 403).
  - [ ] Sanitasi seluruh input teks untuk mencegah serangan SQL Injection dan Cross-Site Scripting (XSS).
  - [ ] Rate limiting pada endpoint login dan verifikasi PIN kasir untuk menangkal serangan brute-force.

---

### 2.3 Tahap 5.3: Mode Latihan Kasir & Pelatihan Staf (User Enablement & Training)
*Menyediakan lingkungan aman bagi kasir baru untuk berlatih menggunakan antarmuka POS tanpa merusak data penjualan asli.*

#### Checklist Fitur Training Mode
- [ ] **Backend (Laravel)**:
  - [ ] Penambahan atribut `is_training_mode [boolean]` pada tabel `orders`, `payments`, `shifts`, dan `stock_movements`.
  - [ ] Filter Otomatis Laporan: Seluruh transaksi berstatus `is_training_mode = true` otomatis diabaikan dari dashboard eksekutif, laporan laba rugi, dan pengurangan saldo stok riil.
- [ ] **Frontend (Nuxt.js POS)**:
  - [ ] Tombol toggle "Masuk Mode Latihan / Training Mode" di menu kasir.
  - [ ] Tampilan Banner Visual Mencolok: Bingkai layar berwarna oranye terang dengan tulisan **"MODE LATIHAN - DATA TIDAK MEMENGARUHI OMZET / STOK"** agar kasir tidak keliru menggunakan mode ini untuk transaksi riil.
  - [ ] Watermark Struk: Jika mencetak struk saat mode latihan aktif, struk wajib memiliki teks besar **"*** TRAINING RECEIPT - BUKAN BUKTI BAYAR SAH ***"**.
- [ ] **Dokumentasi & Panduan Pengguna (SOP)**:
  - [ ] Pembuatan Dokumen Panduan Kasir POS (Langkah demi langkah: Buka Shift, Tambah Pesanan, Diskon, Bayar, Tutup Shift).
  - [ ] Panduan Pengguna Manajer Toko (Pindah Meja, Otorisasi Void, Stock Opname, Terima Barang).
  - [ ] Panduan Admin Pusat (Input Produk Baru, Setup Diskon Promo, Analisis Dashboard).

---

### 2.4 Tahap 5.4: Prosedur Cut-over & Checklist Go-Live
*Daftar periksa transisi hari-H peluncuran sistem baru ke outlet fisik.*

#### Checklist Peluncuran (Go-Live Checklist)
- [ ] **Pra-Peluncuran (H-3 s.d. H-1)**:
  - [ ] Seluruh perangkat keras kasir (Tablet/PC, Printer Thermal, Barcode Scanner, Cash Drawer) telah dipasang dan diuji koneksi fisiknya.
  - [ ] Perangkat telah diaktivasi dan dipasangkan (*paired*) dengan ID Register dan Outlet yang sesuai.
  - [ ] Konfigurasi jaringan toko (WiFi / LAN / SIM Backup) telah diverifikasi stabil.
  - [ ] Saldo awal modal kasir (*starting cash*) telah disepakati oleh tim Finance.
  - [ ] Stock opname fisik akhir dilakukan di sistem lama dan dicatat sebagai saldo pembuka di sistem baru.
- [ ] **Hari Peluncuran (H-0: Cut-Over)**:
  - [ ] Sistem lama dibekukan (*Read-Only mode*) untuk mencegah transaksi baru masuk.
  - [ ] Buka shift kasir pertama kali di sistem baru dengan modal kas awal yang telah diverifikasi.
  - [ ] Melakukan 1 transaksi uji coba (pembelian tunai nominal kecil + cetak struk) lalu langsung lakukan void terotorisasi untuk memastikan komunikasi printer & API berjalan lancar.
  - [ ] Toko dibuka untuk melayani transaksi pelanggan nyata.
- [ ] **Rencana Cadangan & Pemulihan (Rollback Plan)**:
  - [ ] Prosedur darurat jika server pusat mengalami gangguan: Toko beralih penuh ke transaksi manual atau mode offline kasir.
  - [ ] Jadwal backup basis data otomatis: Snapshot berkala setiap 6 jam dan pengarsipan harian ke penyimpanan cloud terisolasi (Amazon S3 / Google Cloud Storage).

---

### 2.5 Tahap 5.5: Masa Stabilisasi Pasca Peluncuran (Hypercare & Handover)
*Pendampingan intensif selama 14 hari pasca peluncuran untuk memastikan kelancaran adopsi dan penyelesaian kendala cepat.*

#### Checklist Paska Go-Live
- [ ] Tim teknis standby memantau antrean insiden tiket gangguan pada FRD-20 secara intensif.
- [ ] Rekonsiliasi harian selama 7 hari berturut-turut: Mencocokkan uang kas fisik yang disetor kasir vs laporan penjualan sistem, serta pencocokan settlement QRIS/EDC dari bank.
- [ ] Pengecekan status sinkronisasi transaksi offline: Memastikan tidak ada antrean pesanan yang tersangkut di mesin kasir toko.
- [ ] Pengumpulan feedback pengalaman pengguna dari staf kasir dan manajer toko untuk penyempurnaan di rilis versi berikutnya.
- [ ] Berita Acara Serah Terima (BAST) dan penyerahan dokumentasi teknis sistem secara resmi.

---

## 3. Kriteria Selesai Fase 5 (Definition of Done)

- [ ] Seluruh data master produk, stok awal, dan pelanggan lama berhasil dimigrasi tanpa duplikasi.
- [ ] Pengujian beban membuktikan sistem stabil melayani transaksi serentak pada skala target.
- [ ] Kasir telah terlatih menggunakan antarmuka POS dan menyelesaikan alur training tanpa kendala.
- [ ] Outlet fisik berhasil melakukan cut-over, membuka shift kasir, dan melayani transaksi riil secara langsung.
- [ ] Rekonsiliasi keuangan hari pertama menunjukkan nominal kas, penerimaan non-tunai, dan mutasi stok cocok 100%.
