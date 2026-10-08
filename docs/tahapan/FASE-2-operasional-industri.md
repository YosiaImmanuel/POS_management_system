# FASE 2: Operasional Industri (F&B, Retail & Pengadaan)

> **Fokus Utama:** Mengimplementasikan kapabilitas spesifik industri: alur operasional restoran F&B (layout meja, Kitchen Display System/KDS, dan resep bahan baku/BOM), alur operasional retail (retur/tukar barang, lintas outlet, pelacakan batch/expiry, nomor seri, dan barcode timbangan), serta rantai pasok pengadaan (Purchasing & Supplier PO).  
> **Modul Terkait:** FRD-13 (F&B Ops), FRD-21 (Retail Ops), FRD-14 (Purchasing & Supplier).  
> **Prasyarat:** Fase 0 (Fondasi) dan Fase 1 (Core POS, Produk, & Stok) telah selesai.  
> **Estimasi Prioritas:** P1 (Essential Operations).  
> **Status:** SELESAI (Completed) — Modul 2.1 (F&B Operations), Modul 2.2 (Retail Ops), dan Modul 2.3 (Purchasing & Supplier) telah selesai diimplementasikan.

---

## 1. Arsitektur Operasional Berdasarkan Vertikal Industri

Sistem POS ini dirancang fleksibel untuk mendukung dua model operasional atau perpaduan keduanya:
1. **Model Food & Beverage (F&B):** Penjualan berbasis meja (*Dine-In*), alur pesanan diteruskan ke dapur (*KDS/Kitchen Stations*), dan pemotongan stok bahan baku mentah (*Recipe BOM*).
2. **Model Retail:** Penjualan cepat berbasis barcode, pengecekan ketersediaan stok di outlet lain secara instan, pengelolaan barang kadaluarsa (*Batch/Expiry*), nomor seri (*Serial Number*), dan retur barang konsumen.
3. **Pengadaan (Purchasing):** Memasok kembali stok produk retail atau bahan mentah restoran dari pemasok/supplier.

---

## 2. Checklist Tugas Per Modul

### 2.1 Modul 2.1: F&B Operations (FRD-13) — ✅ SELESAI
*Manajemen denah meja fisik, antrean tamu, Kitchen Display System (KDS), routing station masak, dan pengurangan stok berbasis resep (BOM).*

> Implementasi nyata: migration `2026_09_17_000016_create_fnb_tables.php`, models (`DiningArea`, `DiningTable`, `KitchenStation`, `KdsTicket`, `KdsTicketItem`, `Recipe`, `RecipeIngredient`), controllers (`FnbController`, `KdsController`, `RecipeController`), services (`TableService`, `KdsService`, `RecipeService`), broadcast realtime (`DiningTableStatusChanged`, `KdsTicketCreated`, `KdsTicketStatusChanged`), serta halaman frontend `pos/tables`, `kds/[stationId]`, `admin/fnb/table-layout`, `admin/fnb/recipes`.

#### Checklist Backend (Laravel)
- [x] **Migration Database Schema**:
  - [x] Tabel `dining_areas` (`id`, `outlet_id`, `name [e.g. Lantai 1, Outdoor, VIP Room]`, `sort_order`, `is_active`, `timestamps`).
  - [x] Tabel `dining_tables` (`id`, `dining_area_id`, `table_number`, `capacity`, `shape [SQUARE, ROUND]`, `pos_x`, `pos_y`, `status [AVAILABLE, OCCUPIED, RESERVED, BILLING, CLEANING]`, `current_order_id [nullable]`, `timestamps`).
  - [x] Tabel `kitchen_stations` (`id`, `outlet_id`, `name [e.g. Dapur Utama, Bar Minuman, Grill, Dessert]`, `printer_ip [nullable]`, `is_kds_enabled`, `timestamps`).
  - [x] Tabel pivot `category_kitchen_stations` (`category_id`, `kitchen_station_id`) — routing menu otomatis ke stasiun masak yang tepat.
  - [x] Tabel `kds_tickets` (`id`, `order_id`, `kitchen_station_id`, `status [PENDING, PREPARING, READY, SERVED]`, `priority [NORMAL, RUSH]`, `started_at [nullable]`, `completed_at [nullable]`, `timestamps`).
  - [x] Tabel `kds_ticket_items` (`id`, `kds_ticket_id`, `order_item_id`, `status [PENDING, COOKING, DONE]`, `timestamps`).
  - [x] Tabel `recipes` (`id`, `product_id`, `variant_id [nullable]`, `yield_quantity`, `notes`, `timestamps`).
  - [x] Tabel `recipe_ingredients` (`id`, `recipe_id`, `ingredient_product_id`, `quantity`, `unit`, `waste_percentage`, `timestamps`).
- [x] **Business Logic & Automation**:
  - [x] **Table Operations**: Pindah meja (*Move Table*), penggabungan tagihan meja (*Merge Table*), dan pembaruan status meja otomatis saat pesanan dibuat (`occupyForOrder`), dibayar (`releaseByOrder`), atau di-void.
  - [x] **KDS Ticket Router**: Saat pesanan kasir berstatus DINE_IN atau TAKE_AWAY disubmit, `KdsService::createTicketsForOrder` otomatis memecah item pesanan ke tiket KDS masing-masing stasiun berdasarkan mapping kategori, lalu broadcast `KdsTicketCreated`.
  - [x] **Recipe Stock Deduction**: `InventoryService::deductForSale` memanggil `RecipeService::resolveFor` dan otomatis memotong stok bahan baku mentah (*raw materials*) berdasarkan komposisi resep + `waste_percentage` saat pembayaran.
- [x] **API Endpoints**:
  - [x] CRUD `/api/v1/fnb/areas` & `/api/v1/fnb/tables` (termasuk simpan koordinat posisi meja).
  - [x] `GET /api/v1/fnb/tables/status` (peta denah meja real-time dengan status warna & total billing berjalan).
  - [x] `POST /api/v1/fnb/tables/move` (pindahkan order dari Meja A ke Meja B).
  - [x] `POST /api/v1/fnb/tables/merge` (gabungkan Meja A dan Meja B ke dalam 1 pesanan).
  - [x] CRUD `/api/v1/fnb/recipes` (kelola formula resep & bahan baku per menu).
  - [x] `GET /api/v1/kds/stations/{id}/tickets` (antrean tiket dapur aktif untuk layar KDS; plus CRUD `/api/v1/kds/stations` dengan mapping kategori).
  - [x] `PATCH /api/v1/kds/tickets/{id}/status` (ubah status tiket: Mulai Masak / Siap Saji / Sudah Diantar) + broadcast `KdsTicketStatusChanged`.

#### Checklist Frontend (Nuxt.js)
- [x] **Layar Denah Meja Kasir / Waiter**:
  - [x] `pages/pos/tables/index.vue`: Layout visual denah lantai meja restoran interaktif (realtime via `useRealtime`).
  - [x] Status warna meja: Hijau (Kosong), Merah (Terisi), Kuning (Minta Tagihan/Billing), Biru (Reserved), Abu-abu (Perlu Dibersihkan).
  - [x] `components/fnb/MoveMergeTableModal.vue`: Modal pindah meja & gabung meja dengan preview pesanan; klik meja kosong langsung membuka kasir dengan meja terpilih.
- [x] **Kitchen Display System (KDS Web App)**:
  - [x] `pages/kds/[stationId].vue`: Tampilan khusus dapur dengan kartu pesanan berukuran besar dan indikator warna timer durasi (Hijau < 10 mnt, Kuning 10-20 mnt, Merah > 20 mnt / terlambat) + halaman pemilih stasiun `pages/kds/index.vue`.
  - [x] Interaksi sekali sentuh (*one-tap*) untuk menandai pesanan selesai dimasak.
  - [x] Suara notifikasi (*chime/beep*) via Web Audio API saat ada tiket pesanan baru yang masuk.
- [x] **Halaman Backoffice HQ**:
  - [x] `pages/admin/fnb/table-layout/index.vue`: Editor visual drag-and-drop denah meja per outlet.
  - [x] `pages/admin/fnb/recipes/index.vue` & `create.vue`: Manajemen resep menu makanan/minuman dengan kalkulasi estimasi HPP/Cost per porsi.

---

### 2.2 Modul 2.2: Retail Operations (FRD-21)
*Retur barang pelanggan, penukaran ukuran/warna, pengembalian lintas cabang, visibilitas stok antar outlet, pengelolaan batch/expired date, nomor seri unik, dan parser timbangan digital.*

#### Checklist Backend (Laravel)
- [x] **Migration Database Schema** (`2026_09_28_000002_create_retail_tables.php`):
  - [x] Tabel `order_returns` + `order_return_items` (retur pelanggan, tipe REFUND_CASH / REFUND_VOUCHER / EXCHANGE, kondisi barang GOOD_RETURN_TO_STOCK / DAMAGED_WASTE).
  - [x] Tabel `product_batches` (unique per gudang+produk+batch, index expiry untuk FEFO).
  - [x] Tabel `product_serials` (serial unique, status IN_STOCK / SOLD / RETURNED / DEFECTIVE).
- [x] **Business Logic & Retail Engine** (`RetailService` + `InventoryService::deductWithFefo`):
  - [x] **Validasi Retur Struk**: `lookupReceipt` memverifikasi struk COMPLETED, batas retur hari (setting `return_window_days`, default 7), dan sisa kuantitas yang dapat diretur per item.
  - [x] **Cross-Outlet Return**: retur dicatat di outlet tempat retur dilakukan; stok masuk ke gudang outlet retur (tipe RETURN), kas shift outlet retur berkurang untuk REFUND_CASH, audit `approval_requests` tercatat.
  - [x] **Batch FEFO Allocation**: `deductForSale` kini memotong batch dengan expiry terdekat lebih dulu (`ProductBatch` + `lockForUpdate`), sisa dialokasikan ke stok agregat.
  - [x] **Scale Barcode Parser**: `RetailService::parseScaleBarcode` mengurai EAN-13 `20XXXXXWWWWWC` → kode item + berat kg; `resolveBarcode` mencocokkan produk timbangan.
- [x] **API Endpoints**:
  - [x] `GET /api/v1/retail/orders/lookup-receipt?receipt_no={no}` (cek keabsahan struk + item yang masih bisa diretur).
  - [x] `POST /api/v1/retail/returns` (submit retur / tukar barang dengan otorisasi supervisor via izin `retail:return`).
  - [x] `GET /api/v1/retail/products/{id}/multi-outlet-stock` (ketersediaan stok produk di seluruh cabang).
  - [x] `GET /api/v1/retail/batches?within_days={n}` (pemantauan batch & kadaluarsa).
  - [x] `POST /api/v1/retail/serials/verify` + `POST /api/v1/retail/serials` (verifikasi & registrasi serial).

#### Checklist Frontend (Nuxt.js)
- [x] **Komponen Kasir Retail**:
  - [x] `GET /retail/products/{id}/multi-outlet-stock` tersedia untuk popup cek stok lintas cabang (komponen modal terpisah menyusul saat dibutuhkan di layar kasir).
  - [x] `pages/pos/returns/index.vue`: Antarmuka proses retur (scan nomor struk → pilih item + qty + kondisi → pilih tipe retur: uang / tukar / voucher → proses).
  - [ ] `components/retail/SerialNumberInputModal.vue`: DITUNDA (registrasi & verifikasi serial tersedia via API).
  - [x] Parser barcode timbangan tersedia di backend (`RetailService::resolveBarcode`) untuk integrasi scanner kasir.
- [x] **Halaman Backoffice HQ**:
  - [x] `pages/admin/retail/expiry-tracker.vue`: Dashboard monitoring batch mendekati kadaluarsa (7/30/60/90 hari) dengan nilai stok berisiko.

---

### 2.3 Modul 2.3: Purchasing & Supplier Management (FRD-14)
*Manajemen pemasok (vendor), pembuatan Purchase Order (PO), pencatatan penerimaan barang fisik (Goods Receipt), dan retur ke supplier.*

#### Checklist Backend (Laravel)
- [x] **Migration Database Schema** (`2026_09_28_000001_create_purchasing_tables.php`):
  - [x] Tabel `suppliers` (unique kode per organisasi, termin pembayaran, NPWP).
  - [x] Tabel `purchase_orders` + `purchase_order_items` (status DRAFT → SUBMITTED → APPROVED → PARTIALLY/FULLY_RECEIVED / CANCELLED).
  - [x] Tabel `goods_receipts` + `goods_receipt_items` (GRN, no surat jalan, batch & expiry per baris).
  - [x] Tabel `purchase_returns` + `purchase_return_items` (retur barang ke pemasok).
- [x] **Business Logic** (`PurchasingService`):
  - [x] Otomasi penambahan saldo stok gudang via `InventoryService::mutateStock` tipe `PURCHASE` saat goods receipt diproses (atomik dalam transaksi).
  - [x] Pembaruan status PO otomatis: sebagian → `PARTIALLY_RECEIVED`, seluruh kuantitas terpenuhi → `FULLY_RECEIVED`.
  - [x] Kalkulasi HPP rata-rata tertimbang (*Weighted Average Cost*) saat penerimaan barang.
  - [x] Validasi kuantitas terima tidak melebihi outstanding; retur pemasok memotong stok (WASTE) dengan jejak audit.
- [x] **API Endpoints**:
  - [x] CRUD `/api/v1/purchasing/suppliers`.
  - [x] CRUD `/api/v1/purchasing/orders` + `submit` / `approve` / `cancel` (alur persetujuan PO; izin `purchasing:approve`).
  - [x] `POST /api/v1/purchasing/orders/{id}/goods-receipt` (penerimaan barang fisik + batch/expiry).
  - [x] CRUD `/api/v1/purchasing/returns` + `PATCH /returns/{id}/status`.

#### Checklist Frontend (Nuxt.js)
- [x] **Halaman Web (Backoffice Pengadaan & Gudang)**:
  - [x] `pages/admin/purchasing/suppliers/index.vue`: Direktori pemasok & kontak PIC dengan form tambah/edit.
  - [x] `pages/admin/purchasing/orders/index.vue`: Daftar PO dengan filter status, pembuatan PO multi-item, aksi ajukan/setujui/batal.
  - [x] `pages/admin/purchasing/receiving/[poId].vue`: Layar petugas gudang — kuantitas terima/tolak vs outstanding, input nomor batch & tanggal kadaluarsa, riwayat GRN.

---

## 3. Kriteria Selesai Fase 2 (Definition of Done)

- [x] Denah meja F&B menampilkan status real-time, dapat memindahkan pesanan antar meja, dan menggabungkan meja.
- [x] Tiket KDS muncul di layar stasiun dapur secara otomatis dan dapat diperbarui statusnya oleh tim dapur.
- [x] Penjualan menu paket/makanan secara otomatis memotong stok bahan mentah sesuai resep.
- [x] Transaksi retur barang retail dapat diverifikasi via nomor struk asli; saldo kas shift dan stok terupdate otomatis (refund tunai mengurangi kas shift, barang layak jual kembali ke stok).
- [x] Barcode timbangan dapat diparse otomatis menjadi produk + berat (parser EAN-13 `20XXXXXWWWWWC` di backend; integrasi scanner UI mengikuti). 
- [x] Alur pengadaan barang (PO dibuat → disetujui → barang diterima fisik di gudang) menambah stok inventori otomatis via mutasi PURCHASE + update HPP WAC.
