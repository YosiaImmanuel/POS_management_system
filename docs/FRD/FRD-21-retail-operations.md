# FRD - Unified Multibranch POS Platform - Modul Retail Operations

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Retail Operations | PRD-21 (`docs/PRD/PRD-21-retail-operations.md`) | P0 / Must Have — Phase 2 Industry Operations & Inventory | Draft |

**Sumber BRD:** BR-RTL-05 s.d. BR-RTL-12, BRU-03, BRU-08, BRU-12, PB-04, PB-05, KPI-04, KPI-05.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk operasional retail di luar transaksi POS & katalog — return management, exchange management, cross-outlet return, multi-location stock visibility, order fulfillment (pickup/ship from store), batch & expiry tracking, serial number tracking, dan scale barcode / variable weight product.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-RTL-01 | Return Order List / Create | Retail Return | Cashier | POS Web |
| SC-RTL-02 | Return Order Detail | Retail Return | Cashier / Back Office | Web |
| SC-RTL-03 | Exchange Order Create / Detail | Retail Exchange | Cashier | POS Web |
| SC-RTL-04 | Cross-Outlet Return | Cross-Outlet Return | Cashier / Back Office | Web |
| SC-RTL-05 | Multi-Location Stock View | Stock Visibility | Cashier / Back Office | POS Web |
| SC-RTL-06 | Fulfillment (Pickup / Ship) | Order Fulfillment | Outlet / Back Office | Web |
| SC-RTL-07 | Batch & Expiry Config / Entry | Batch & Expiry | Back Office / Inventory | Web |
| SC-RTL-08 | Serial Number Tracking | Serial Number | Back Office / Inventory | Web |
| SC-RTL-09 | Scale Barcode Checkout | Scale Barcode | Cashier | POS Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-RTL-01 | Sistem harus mencatat pengembalian barang sesuai kebijakan retur berbasis transaksi asal. | Must | BR-RTL-05, BRU-03 | BRU-03 | Return full/partial; tanpa struk hanya bila kebijakan mengizinkan. |
| FR-RTL-02 | Sistem harus mengelola kondisi barang kembali (layak jual / tidak layak / repair) dengan dampak stok & nilai. | Must | BR-RTL-05 | — | Kategori kondisi valid. |
| FR-RTL-03 | Sistem harus mendukung penukaran barang dengan perhitungan selisih nilai dan arah pembayaran (charge/refund). | Must | BR-RTL-06 | — | Selisih nilai terhitung & tercatat. |
| FR-RTL-04 | Sistem harus mencatat dampak stok masuk/keluar dari retur & penukaran ke PRD-09. | Must | BR-RTL-05, BR-RTL-06 | — | Movement stok dihasilkan. |
| FR-RTL-05 | Sistem harus mendukung return lintas outlet bila kebijakan & akuntansi mengizinkan. | Should | BR-RTL-07 | — | Kebijakan cross-outlet konfigurabel; transaksi asal tertelusur. |
| FR-RTL-06 | Sistem harus menampilkan ketersediaan stok lokasi lain dalam konteks penjualan. | Should | BR-RTL-08 | — | Data dari PRD-09; tidak mengambil alih stock ledger. |
| FR-RTL-07 | Sistem harus mendukung pemenuhan order via pickup in store / ship from store. | Should | BR-RTL-09 | — | Status terhubung order (PRD-06) & kanal (PRD-18). |
| FR-RTL-08 | Sistem harus mengaktifkan pencatatan batch & expiry hanya pada kategori produk terkonfigurasi. | Could | BR-RTL-10 | — | Batch tercatat pada penerimaan & penjualan. |
| FR-RTL-09 | Sistem harus mengaktifkan pencatatan nomor seri hanya pada kategori produk terkonfigurasi. | Could | BR-RTL-11 | — | Serial tercatat & tertelusur (status in stock/sold/returned/damaged). |
| FR-RTL-10 | Sistem harus mendukung barcode timbangan/berat variabel dengan harga terhitung dari berat. | Could | BR-RTL-12 | — | PLU + weight → harga terhitung. |
| FR-RTL-11 | Sistem harus mencatat pelaku, alasan, nilai, dan approval untuk retur/penukaran sebagai aktivitas sensitif. | Must | BRU-08, KPI-05 | BRU-08 | Audit trail & exception report. |
| FR-RTL-12 | Sistem harus menjaga akses data & ekspor mengikuti role dan cakupan organisasi. | Must | BRU-12 | BRU-12 | Scope per pengguna. |

---

## 3. Detail Layar

### SC-RTL-01/02 — Return Order

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Return Number | Identifier | Unik | Ya |
| Outlet | Reference | Outlet return | Ya |
| Original Transaction | Reference | Transaksi asal (PRD-06) | Ya (kecuali tanpa struk bila diizinkan) |
| Item + Quantity | List | Return full/partial | Ya |
| Reason | Text | Alasan retur | Ya |
| Policy Applied | Reference | Kebijakan yang berlaku | Ya |
| Item Condition | Enum | Layak jual / Tidak layak / Repair | Ya |
| Total Value | Numeric | Nilai pengembalian | Ya |
| Status | Enum | Draft → Approved → Completed | Ya |
| Actor / Approver / Timestamp | Audit | Pelaku & approval (PRD-16) | Ya |

Perilaku: buat return berbasis transaksi asal → validasi kebijakan → approval bila dipersyaratkan → dampak stok & refund (PRD-07) → audit trail.

### SC-RTL-03 — Exchange Order

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Exchange Number | Identifier | Unik | Ya |
| Original Transaction | Reference | Transaksi asal | Ya |
| Item Out | List | Barang dikembalikan | Ya |
| Item In | List | Barang pengganti | Ya |
| Value Difference | Numeric | Selisih nilai | Ya |
| Payment Direction | Enum | Charge / Refund | Ya |

Perilaku: pilih item keluar & masuk → hitung selisih → tagih/refund selisih (PRD-07) → stok masuk & keluar tercatat.

### SC-RTL-05 — Multi-Location Stock View

- Tampilkan ketersediaan stok per lokasi lain dari PRD-09 (source of truth) dalam konteks penjualan.
- Dasar kebutuhan transfer/fulfillment lintas lokasi; tidak mengubah stock position.

### SC-RTL-06 — Fulfillment (Pickup / Ship)

| Elemen | Aturan & Validasi |
| :---- | :---- |
| Skenario | BOPIS / SFS |
| Alur | Ready-for-pickup / ship from store |
| Status | Terhubung order (PRD-06) & kanal eksternal (PRD-18) |

### SC-RTL-07/08 — Batch/Expiry & Serial

- Batch: aktif hanya pada kategori terkonfigurasi; catat batch, tanggal produksi, kedaluwarsa, kuantitas per batch pada penerimaan & penjualan.
- Serial: aktif hanya pada kategori terkonfigurasi; catat nomor seri pada penerimaan, penjualan, retur; status serial dapat ditelusuri.

### SC-RTL-09 — Scale Barcode Checkout

| Elemen | Aturan & Validasi |
| :---- | :---- |
| PLU | Identitas produk |
| Weight | Berat dari barcode timbangan |
| Price per Unit Weight | Harga per satuan berat |
| Calculated Price | Harga terhitung = weight × price per unit |

Perilaku: scan barcode PLU+weight → hitung harga → tambah ke order (PRD-06).

---

## 4. Aturan Bisnis & Perhitungan

- **BRU-03:** refund/return merujuk transaksi asal, kecuali pengembalian tanpa struk diizinkan kebijakan retail.
- **Selisih penukaran (BR-RTL-06):** selisih = nilai barang pengganti − nilai barang dikembalikan; arah charge/refund tercatat.
- **BRU-08/KPI-05:** retur & penukaran mencatat pelaku, alasan, waktu, nilai, approval; muncul di exception report.
- **Scale barcode (BR-RTL-12):** harga terhitung = berat × harga per satuan berat (struktur barcode & protokol hardware dikunci SRS).
- **KPI-04:** retur & penukaran tercatat agar selisih stok sistem vs aktual ≤ 1,5% per opname.
- Formula penilaian barang kembali, HPP dampak retur, dan mekanisme lock stock dikunci pada SRS.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Return Success | Success | "Return berhasil dicatat." |
| Return Failed | Error | "Return gagal. Periksa kembali kebijakan retur." |
| Return Not Eligible | Error | "Transaksi tidak memenuhi kebijakan retur." |
| Exchange Difference | Info | "Selisih penukaran Rp X akan ditagih/dikembalikan." |
| Batch Required | Validation | "Produk ini memerlukan batch dan tanggal kedaluwarsa." |
| Serial Required | Validation | "Produk ini memerlukan nomor seri." |
| Stock Not Visible | Error | "Data stok lokasi tidak tersedia." |
| Approval Required | Approval | "Retur/penukaran memerlukan persetujuan sesuai kewenangan." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-RTL-01 | Return dapat dibuat berbasis transaksi asal; tanpa struk hanya bila kebijakan mengizinkan. |
| FR-RTL-02 | Kondisi barang kembali tercatat dengan dampak stok & nilai. |
| FR-RTL-03 | Selisih penukaran dihitung & arah pembayaran jelas. |
| FR-RTL-04 | Dampak stok masuk/keluar retur & penukaran tercatat. |
| FR-RTL-05 | Cross-outlet return dapat dikonfigurasi & transaksi asal tertelusur. |
| FR-RTL-06 | Ketersediaan stok lokasi lain tampil saat dibutuhkan. |
| FR-RTL-07 | Alur siap-pickup & ship from store tersedia; status terhubung order. |
| FR-RTL-08 | Batch/expiry aktif hanya pada kategori terkonfigurasi; tercatat pada penerimaan & penjualan. |
| FR-RTL-09 | Serial aktif hanya pada kategori terkonfigurasi; dapat ditelusuri. |
| FR-RTL-10 | Harga terhitung dari berat × harga per satuan berat. |
| FR-RTL-11 | Retur/penukaran mencatat actor, alasan, nilai, approval; tampil di exception report. |
| FR-RTL-12 | Akses data & ekspor mengikuti role/scope. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-RTL-01, 02 | PRD-21 Return Management | BR-RTL-05, BRU-03 |
| FR-RTL-03 | PRD-21 Exchange Management | BR-RTL-06 |
| FR-RTL-04 | PRD-21 Stock Impact | BR-RTL-05, BR-RTL-06 |
| FR-RTL-05 | PRD-21 Cross-Outlet Return | BR-RTL-07 |
| FR-RTL-06 | PRD-21 Multi-Location Visibility | BR-RTL-08 |
| FR-RTL-07 | PRD-21 Fulfillment | BR-RTL-09 |
| FR-RTL-08 | PRD-21 Batch & Expiry | BR-RTL-10 |
| FR-RTL-09 | PRD-21 Serial Number | BR-RTL-11 |
| FR-RTL-10 | PRD-21 Scale Barcode | BR-RTL-12 |
| FR-RTL-11 | PRD-21 Sensitive Governance | BRU-08, KPI-05 |
| FR-RTL-12 | PRD-21 Access Control | BRU-12 |

---

## 8. Batas & Out of Scope

- Master produk/SKU/barcode/kategori/varian (PRD-04), posisi & pergerakan stok (PRD-09), transaksi & order (PRD-06), payment/refund (PRD-07), approval & audit trail platform (PRD-16), integrasi kanal eksternal (PRD-18), reporting (PRD-10).
- ERP manufaktur (MRP/capacity), WMS tingkat gudang (bin/slotting), integrasi marketplace aggregator, formula nilai persediaan/HPP, protokol hardware timbangan — out of scope / SRS.

*Dokumen ini adalah turunan fungsional dari PRD-21; formula & detail teknis ditentukan pada SRS/Technical Design.*