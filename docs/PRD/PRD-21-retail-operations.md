# PRD - Unified Multibranch POS Platform - Modul Retail Operations

# [PRD-021] - Retail Operations

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Retail Operations | Cashier, Outlet Manager, Back Office / Inventory Staff, Warehouse User, Finance, Customer Service | Web / POS | P0 / Must Have — Phase 2 Industry Operations & Inventory | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner |
| Approver | Head of Operations / Project Manager |
| Contributor | Business Analyst, UI/UX Designer, Frontend Developer, Backend Developer, QA Engineer, Finance, Inventory Team |
| Informed | HQ, Outlet Manager, Finance, Internal Audit, Stakeholder |

---

# Background Context

Retail Operations merupakan modul yang menangani proses operasional retail di luar transaksi POS dan katalog produk: pengembalian barang, penukaran barang, visibilitas stok lintas lokasi, pemenuhan pesanan pickup/ship from store, serta pencatatan identitas barang (batch, serial, dan barcode timbangan).

BRD menempatkan kebutuhan ini pada domain **9.4 Operasional Retail dan Omnichannel**. Kebutuhan identitas produk (SKU, barcode, kategori, varian) ditangani pada **PRD-04 Product & Catalog Management**, sedangkan posisi dan pergerakan stok tetap menjadi tanggung jawab **PRD-09 Inventory Management**.

**Referensi BRD: BR-RTL-05 s.d. BR-RTL-12.**

---

# Problem Definition

## Apa problem / job yang dituju?

Bisnis retail membutuhkan pengendalian atas pengembalian dan penukaran barang yang dapat diaudit, pemanfaatan persediaan lintas lokasi untuk mengurangi kehilangan penjualan, serta identifikasi barang tingkat serial/batch untuk kategori yang relevan.

**Referensi BRD: PB-04, PB-05, BR-RTL-05 s.d. BR-RTL-12.**

## Siapa yang menghadapi problem ini & seberapa penting?

- Cashier.
- Outlet Manager.
- Back Office / Inventory Staff.
- Warehouse User.
- Finance dan Internal Audit sebagai pengguna data retur dan penyesuaian nilai.

Modul ini merupakan **P0 / Must Have** untuk BR-RTL-05 dan BR-RTL-06 (retur dan penukaran barang), sedangkan sisanya **Should/Could** sesuai prioritas BRD.

## Bagaimana mereka menyelesaikannya hari ini?

BRD tidak mendefinisikan sistem existing tertentu. BRD menyatakan bahwa retur, penukaran, dan transfer antaroutlet sebelumnya tidak transparan serta rentan terhadap risiko kontrol.

Kondisi target adalah pengembalian dan penukaran yang terotorisasi dengan perhitungan selisih nilai yang tercatat, stok lintas lokasi yang terlihat, dan identitas barang yang dapat ditelusuri.

**Referensi BRD: PB-04, PB-05.**

---

# Jobs To Be Done

- Sebagai bisnis, saya ingin pengembalian barang dicatat sesuai kebijakan retur yang ditetapkan agar retur dapat diaudit.
  - **Referensi BRD: BR-RTL-05.**

- Sebagai bisnis, saya ingin penukaran barang didukung beserta perhitungan selisih nilainya agar transaksi tukar tercatat benar.
  - **Referensi BRD: BR-RTL-06.**

- Sebagai bisnis, saya ingin pengembalian barang lintas outlet didukung bila kepemilikan dan kebijakan akuntansi mengizinkan.
  - **Referensi BRD: BR-RTL-07.**

- Sebagai Cashier dan Back Office, saya ingin melihat ketersediaan stok pada lokasi lain agar dapat menjawab kebutuhan pelanggan.
  - **Referensi BRD: BR-RTL-08.**

- Sebagai Outlet, saya ingin memenuhi pesanan melalui pickup di toko atau pengiriman dari toko.
  - **Referensi BRD: BR-RTL-09.**

- Sebagai bisnis, saya ingin mencatat batch dan tanggal kedaluwarsa untuk kategori produk yang relevan.
  - **Referensi BRD: BR-RTL-10.**

- Sebagai bisnis, saya ingin mencatat nomor seri untuk kategori produk yang relevan.
  - **Referensi BRD: BR-RTL-11.**

- Sebagai Cashier retail, saya ingin memproses barcode timbangan atau produk dengan berat variabel.
  - **Referensi BRD: BR-RTL-12.**

- Sebagai Internal Audit, saya ingin seluruh retur dan penukaran mencatat pelaku, alasan, nilai, dan persetujuan bila dipersyaratkan.
  - **Referensi BRD: BRU-08, BRU-12.**

---

# Scope of Work

## 1. Retail Return Management

Sistem harus mendukung pencatatan pengembalian barang sesuai kebijakan retur.

Mencakup:

- Return request / Return order.
- Validasi terhadap transaksi asal.
- Return penuh dan parsial.
- Return tanpa struk apabila diizinkan oleh kebijakan retail.
- Return ke stok atau kategori kondisi barang (layak jual / tidak layak jual / repair).
- Dampak terhadap stok dan nilai transaksi.
- Keterkaitan dengan refund/payment pada PRD-07.

**Referensi BRD: BR-RTL-05, BRU-03.**

## 2. Retail Exchange Management

Sistem harus mendukung penukaran barang dengan perhitungan selisih nilai.

Mencakup:

- Exchange request berbasis transaksi asal.
- Perhitungan selisih nilai antara barang yang dikembalikan dan barang pengganti.
- Penagihan / pengembalian atas selisih nilai.
- Dampak terhadap stok masuk dan stok keluar.

**Referensi BRD: BR-RTL-06.**

## 3. Cross-Outlet Return

Sistem harus mendukung pengembalian barang di outlet yang berbeda dari outlet transaksi asal bila kepemilikan dan kebijakan akuntansi mengizinkan.

Mencakup:

- Kebijakan cross-outlet return yang dapat dikonfigurasi.
- Alur pengembalian yang merujuk outlet asal transaksi.
- Penanganan kepemilikan stok dan implikasi akuntansi.

**Referensi BRD: BR-RTL-07.**

## 4. Multi-Location Stock Visibility

Kasir dan back office harus dapat melihat ketersediaan stok pada lokasi lain.

Mencakup:

- Informasi stok per lokasi lain dalam konteks penjualan.
- Tidak mengambil alih posisi stok (tetap milik PRD-09).
- Basis untuk kebutuhan transfer atau pemenuhan lintas lokasi.

**Referensi BRD: BR-RTL-08.**

## 5. Order Fulfillment (Pickup / Ship from Store)

Outlet harus dapat memenuhi pesanan melalui pickup di toko atau pengiriman dari toko.

Mencakup:

- Skenario fulfillment BOPIS (buy online / pickup in store) dan SFS (ship from store).
- Alur siap-pickup dan pengiriman dari outlet.
- Integrasi status dengan order pada PRD-06 dan kanal pada PRD-18.

**Referensi BRD: BR-RTL-09.**

## 6. Batch & Expiry Tracking

Sistem harus dapat mengaktifkan pencatatan batch dan tanggal kedaluwarsa untuk kategori produk yang relevan.

Mencakup:

- Konfigurasi kategori produk yang menggunakan batch/expiry.
- Pencatatan batch dan tanggal kedaluwarsa pada penerimaan dan penjualan.
- Dasar peringatan kedaluwarsa (berkoordinasi dengan BR-INV-18).

**Referensi BRD: BR-RTL-10.**

## 7. Serial Number Tracking

Sistem harus dapat mengaktifkan pencatatan nomor seri untuk kategori produk yang relevan.

Mencakup:

- Konfigurasi kategori produk berseri.
- Pencatatan nomor seri pada penerimaan, penjualan, dan retur.
- Penelusuran nomor seri suatu unit barang.

**Referensi BRD: BR-RTL-11.**

## 8. Scale Barcode / Variable Weight Product

Sistem harus mendukung barcode timbangan atau produk dengan berat variabel.

Mencakup:

- Barcode berformat harga per satuan berat (PLU + weight).
- Perhitungan harga berdasarkan berat timbangan.
- Integrasi dengan pemindaian pada PRD-06.

**Referensi BRD: BR-RTL-12.**

---

# Out of Scope

- ERP manufaktur lengkap dengan MRP dan capacity planning.
- Pencatatan batch/serial sebagai kewajiban untuk seluruh produk tanpa konfigurasi (hanya kategori relevan).
- Warehouse Management System (WMS) tingkat gudang lengkap dengan bin/slotting.
- Integrasi dengan marketplace aggregator (milik PRD-18).
- Formula perhitungan nilai persediaan dan HPP (milik PRD-09/PRD-15).
- Perangkat timbangan tertentu atau protokol hardware timbangan (teknis, dikunci pada SRS).

---

# User Flow

```text
Customer membawa barang / kebutuhan penukaran
        ↓
Kasir membuat Return / Exchange berbasis transaksi asal
        ↓
Validasi kebijakan retur (outlet, tanpa struk, periode)
        ↓
Perhitungan nilai pengembalian / selisih penukaran
        ↓
Persetujuan bila dipersyaratkan (PRD-16)
        ↓
Dampak stok (masuk/keluar) dan payment/refund (PRD-07)
        ↓
Jejak audit dan exception report
```

```text
Permintaan ketersediaan stok lokasi lain
        ↓
Kasir / Back Office melihat stok lokasi lain (PRD-09 source)
        ↓
Pemenuhan via pickup / ship from store (PRD-06 order context)
        ↓
Status pemenuhan dan pengiriman
```

---

# Spesifikasi Field

- **Return Order**: Nomor retur, outlet, transaksi asal, item, kuantitas, alasan, kebijakan yang berlaku, kondisi barang, total nilai, status, pelaku, approver, timestamp.
- **Exchange Order**: Nomor exchange, transaksi asal, item keluar, item masuk, selisih nilai, arah pembayaran (charge/refund), status.
- **Cross-Outlet Return**: Transaksi asal lintas outlet, outlet penerima, kebijakan yang digunakan, status penerimaan.
- **Batch/Expiry**: Batch number, tanggal produksi, tanggal kedaluwarsa, kuantitas per batch.
- **Serial Number**: Nomor seri, status (in stock / sold / returned / damaged).
- **Scale Barcode**: PLU, harga per satuan berat, berat, harga terhitung.

Detail validasi field dan struktur data final dikunci pada SRS/FRD.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Prioritas | BRD |
| :---- | :---- | :---- | :---- |
| Sebagai Kasir, saya ingin mencatat return barang berdasarkan transaksi asal. | - Return dapat dibuat dengan merujuk transaksi asal.<br>- Return tanpa struk hanya berjalan bila kebijakan mengizinkan.<br>- Dampak stok tercatat. | High | BR-RTL-05 |
| Sebagai Kasir, saya ingin memproses penukaran barang dengan selisih nilai. | - Selisih nilai dihitung dan dicatat.<br>- Arah pembayaran selisih jelas.<br>- Stok masuk dan keluar tercatat. | High | BR-RTL-06 |
| Sebagai bisnis, saya ingin return lintas outlet didukung bila kebijakan mengizinkan. | - Kebijakan cross-outlet dapat dikonfigurasi.<br>- Transaksi asal dapat ditelusuri. | Medium | BR-RTL-07 |
| Sebagai Kasir, saya ingin melihat stok lokasi lain. | - Ketersediaan per lokasi lain tampil pada saat dibutuhkan. | Medium | BR-RTL-08 |
| Sebagai Outlet, saya ingin memenuhi pesanan via pickup atau ship. | - Alur siap-pickup dan pengiriman tersedia.<br>- Status terhubung dengan order. | Medium | BR-RTL-09 |
| Sebagai bisnis, saya ingin mencatat batch dan expiry pada kategori relevan. | - Batch/expiry hanya aktif pada kategori terkonfigurasi.<br>- Batch tercatat pada penerimaan dan penjualan. | Low | BR-RTL-10 |
| Sebagai bisnis, saya ingin mencatat nomor seri pada kategori relevan. | - Serial hanya aktif pada kategori terkonfigurasi.<br>- Serial dapat ditelusuri. | Low | BR-RTL-11 |
| Sebagai Kasir, saya ingin memproses produk barcode timbangan. | - Harga terhitung dari berat dan harga per satuan berat. | Low | BR-RTL-12 |

---

# Forecasted Impact Metrics

| KPI | Target BRD | Keterkaitan |
| :---- | :---- | :---- |
| KPI-04 | Selisih stok sistem dan aktual maksimal 1,5% per opname | Retur dan penukaran harus tercatat sehingga stok akurat |
| KPI-05 | 100% refund, void, discount override, cash payout, adjustment memiliki actor, alasan, approval | Retur/penukaran sebagai aktivitas sensitif |

---

# Dependency

- **PRD-04 Product & Catalog Management** — master produk, SKU, barcode, kategori, varian.
- **PRD-09 Inventory Management** — posisi dan pergerakan stok sebagai source of truth.
- **PRD-06 POS & Order Management** — transaksi asal dan konteks order.
- **PRD-07 Payment Management** — refund/charge selisih nilai.
- **PRD-16 Approval & Audit** — persetujuan dan jejak audit aktivitas sensitif.
- **PRD-18 Integration Management** — kanal eksternal untuk fulfillment.
- **PRD-10 Reporting & Dashboard** — pelaporan retur dan penukaran.

---

# Wording (Microcopy)

| Konteks | Pesan |
| :---- | :---- |
| Berhasil | "Return berhasil dicatat." |
| Gagal | "Return gagal. Periksa kembali kebijakan retur." |
| Tidak memenuhi syarat | "Transaksi tidak memenuhi kebijakan retur." |
| Selisih penukaran | "Selisih penukaran Rp X akan ditagih/dikembalikan." |
| Batch wajib | "Produk ini memerlukan batch dan tanggal kedaluwarsa." |
| Serial wajib | "Produk ini memerlukan nomor seri." |

---

# Design

PRD ini tidak menetapkan design UI final. Kebutuhan UI/UX untuk return, exchange, multi-location stock view, fulfillment, batch/serial, dan scale barcode ditetapkan pada tahap UI/UX dan SRS/FRD.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-RTL-05 | Sistem harus mendukung pengembalian barang sesuai kebijakan retur yang ditetapkan | Return Management |
| BR-RTL-06 | Sistem harus mendukung penukaran barang beserta perhitungan selisih nilainya | Exchange Management |
| BR-RTL-07 | Sistem harus mendukung pengembalian barang lintas outlet bila kepemilikan dan kebijakan akuntansi mengizinkan | Cross-Outlet Return |
| BR-RTL-08 | Kasir dan back office harus dapat melihat ketersediaan stok pada lokasi lain | Multi-Location Stock Visibility |
| BR-RTL-09 | Outlet harus dapat memenuhi pesanan melalui pickup di toko atau pengiriman dari toko | Order Fulfillment |
| BR-RTL-10 | Sistem harus dapat mengaktifkan pencatatan batch dan tanggal kedaluwarsa untuk kategori yang relevan | Batch & Expiry Tracking |
| BR-RTL-11 | Sistem harus dapat mengaktifkan pencatatan nomor seri untuk kategori yang relevan | Serial Number Tracking |
| BR-RTL-12 | Sistem harus mendukung barcode timbangan atau produk dengan berat variabel | Scale Barcode |
| BRU-03 | Refund harus merujuk transaksi asal, kecuali pengembalian tanpa struk diizinkan oleh kebijakan retail | Return Management |
| BRU-08 | Aktivitas sensitif mencatat pelaku, alasan, waktu, nilai, dan approval | Return / Exchange Governance |
| BRU-12 | Akses data dan ekspor mengikuti role serta cakupan organisasi yang sama | Access Control |
| PB-04 | Stok dan transfer tidak transparan sehingga menyebabkan stockout, overstock, dan shrinkage | Problem Definition |
| PB-05 | Refund, void, diskon, cash movement, dan adjustment kurang terkontrol | Problem Definition |
| KPI-04 | Akurasi persediaan maksimal 1,5% selisih per opname | Impact Metrics |
| KPI-05 | 100% transaksi sensitif memiliki actor, alasan, dan approval | Impact Metrics |

---

# Prioritas Requirement

| Requirement | Prioritas BRD | Prioritas PRD |
| :---- | :---- | :---- |
| Retail Return Management | Must — BR-RTL-05 | P0 |
| Retail Exchange Management | Must — BR-RTL-06 | P0 |
| Cross-Outlet Return | Should — BR-RTL-07 | P1 |
| Multi-Location Stock Visibility | Should — BR-RTL-08 | P1 |
| Order Fulfillment (Pickup / Ship from Store) | Should — BR-RTL-09 | P1 |
| Batch & Expiry Tracking | Could — BR-RTL-10 | P2 |
| Serial Number Tracking | Could — BR-RTL-11 | P2 |
| Scale Barcode / Variable Weight | Could — BR-RTL-12 | P2 |
| Advanced Multi-warehouse Management | Tidak dirinci BRD | Out of Scope / TBD |

---

# Boundary Antar Modul

### PRD-04 Product & Catalog Management

Mengelola master produk, SKU, barcode, kategori, varian, dan availability.

PRD-21 menggunakan identitas produk tersebut dalam operasional retur, penukaran, batch/serial, dan timbangan.

### PRD-09 Inventory Management

Mengelola posisi dan pergerakan stok sebagai source of truth.

PRD-21 menghasilkan dampak stok dari retur/penukaran dan menggunakan informasi stok lintas lokasi dari PRD-09. PRD-21 tidak mengambil alih stock ledger.

### PRD-06 POS & Order Management

Mengelola order dan transaksi POS.

PRD-21 menggunakan transaksi asal sebagai dasar return/exchange dan menyediakan konteks fulfillment untuk order.

### PRD-07 Payment Management

Mengelola payment dan refund.

PRD-21 menghubungkan selisih nilai penukaran atau nilai pengembalian dengan alur payment/refund PRD-07.

### PRD-16 Approval & Audit

Mengelola approval dan audit trail.

Return/penukaran yang dipersyaratkan approval akan melalui PRD-16.

### PRD-18 Integration Management

Mengelola integrasi kanal eksternal.

Fulfillment pickup/ship yang terhubung kanal eksternal menggunakan konteks integrasi PRD-18.

### PRD-10 Reporting & Dashboard

Menyajikan pelaporan dan monitoring.

PRD-10 menyajikan laporan retur, penukaran, dan pemenuhan dari data PRD-21.

---

# Catatan Penting untuk Implementasi

PRD ini tidak mengunci formula atau detail yang belum ditetapkan BRD:

- Formula penilaian barang kembali (return condition).
- Kebijakan periode retur per outlet.
- Formula perhitungan HPP dampak retur.
- Struktur barcode timbangan dan protokol perangkat timbangan.
- Mekanisme lock stock saat proses return/exchange.
- Alur fulfillment lintas kanal secara teknis.

Detail tersebut harus ditentukan pada SRS/FRD, API contract, data model, dan technical design.

---

# Catatan Penutup

PRD-021 merupakan turunan dari **BRD Sistem POS Multicabang Terpadu v3.0 Corporate**, khususnya domain **9.4 Operasional Retail dan Omnichannel**.

Requirement utama yang menjadi dasar:

- **BR-RTL-05 — Must:** pengembalian barang sesuai kebijakan retur.
- **BR-RTL-06 — Must:** penukaran barang dengan perhitungan selisih nilai.
- **BR-RTL-07 — Should:** pengembalian barang lintas outlet.
- **BR-RTL-08 — Should:** visibilitas stok lokasi lain.
- **BR-RTL-09 — Should:** pemenuhan pickup / ship from store.
- **BR-RTL-10 — Could:** batch dan tanggal kedaluwarsa.
- **BR-RTL-11 — Could:** nomor seri.
- **BR-RTL-12 — Could:** barcode timbangan / berat variabel.
- **BRU-03 — Business Rule:** ref refund berbasis transaksi asal.
- **BRU-08 — Business Rule:** traceability aktivitas sensitif.
- **BRU-12 — Business Rule:** akses sesuai role dan cakupan organisasi.

Modul ini melengkapi cakupan retail yang sebelumnya belum dimiliki modul lain: identitas produk berada di PRD-04, stok di PRD-09, sementara proses retur, penukaran, fulfillment, dan identitas barang (batch/serial/timbangan) menjadi tanggung jawab PRD-21.
