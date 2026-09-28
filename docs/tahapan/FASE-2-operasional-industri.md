# FASE 2: Operasional Industri (F&B, Retail & Pengadaan)

> **Fokus Utama:** Mengimplementasikan kapabilitas spesifik industri: alur operasional restoran F&B (layout meja, Kitchen Display System/KDS, dan resep bahan baku/BOM), alur operasional retail (retur/tukar barang, lintas outlet, pelacakan batch/expiry, nomor seri, dan barcode timbangan), serta rantai pasok pengadaan (Purchasing & Supplier PO).  
> **Modul Terkait:** FRD-13 (F&B Ops), FRD-21 (Retail Ops), FRD-14 (Purchasing & Supplier).  
> **Prasyarat:** Fase 0 (Fondasi) dan Fase 1 (Core POS, Produk, & Stok) telah selesai.  
> **Estimasi Prioritas:** P1 (Essential Operations).  
> **Status:** DALAM PENGERJAAN (In Progress) — Modul 2.1 (F&B Operations) **SELESAI**; Modul 2.2 (Retail Ops) & 2.3 (Purchasing) **BELUM DIMULAI**.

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
- [ ] **Migration Database Schema**:
  - [ ] Tabel `order_returns` (`id`, `organization_id`, `original_order_id`, `return_number`, `outlet_id`, `customer_id [nullable]`, `return_type [REFUND_CASH, REFUND_VOUCHER, EXCHANGE]`, `total_refund_amount`, `reason`, `approved_by`, `timestamps`).
  - [ ] Tabel `order_return_items` (`id`, `order_return_id`, `original_order_item_id`, `product_id`, `variant_id [nullable]`, `quantity`, `refund_price`, `condition [GOOD_RETURN_TO_STOCK, DAMAGED_WASTE]`, `timestamps`).
  - [ ] Tabel `product_batches` (`id`, `warehouse_id`, `product_id`, `batch_number`, `expiry_date`, `quantity`, `cost_per_unit`, `timestamps`).
  - [ ] Tabel `product_serials` (`id`, `warehouse_id`, `product_id`, `serial_number [unique]`, `status [IN_STOCK, SOLD, RETURNED, DEFECTIVE]`, `order_item_id [nullable]`, `timestamps`).
- [ ] **Business Logic & Retail Engine**:
  - [ ] **Validasi Retur Struk**: Memverifikasi struk transaksi asli, tanggal pembelian tidak melewati batas retur (misal maks 7 hari), dan item belum pernah diretur sebelumnya.
  - [ ] **Cross-Outlet Return**: Pelanggan membeli di Cabang A, namun melakukan retur di Cabang B. Sistem otomatis mencatat mutasi stok ke Cabang B dan penyesuaian catatan finansial antar entitas cabang.
  - [ ] **Batch FEFO Allocation**: Pengurangan stok otomatis memilih batch barang yang tanggal kadaluarsanya paling dekat (*First Expired, First Out*).
  - [ ] **Scale Barcode Parser**: Mengurai barcode timbangan dengan format standar EAN-13 (Contoh: `20XXXXXWWWWWC` di mana 20 = Prefix Barang Timbang, XXXXX = Kode Item, WWWWW = Berat/Harga gram, C = Check digit).
- [ ] **API Endpoints**:
  - [ ] `GET /api/v1/retail/orders/lookup-receipt?receipt_no={no}` (cek keabsahan struk untuk proses retur).
  - [ ] `POST /api/v1/retail/returns` (submit transaksi retur atau tukar barang).
  - [ ] `GET /api/v1/retail/products/{id}/multi-outlet-stock` (cek ketersediaan stok produk ini di seluruh cabang lain).
  - [ ] CRUD `/api/v1/retail/batches` (pemantauan batch dan tanggal kadaluarsa).
  - [ ] `POST /api/v1/retail/serials/verify` (validasi keaslian serial number saat penjualan barang elektronik).

#### Checklist Frontend (Nuxt.js)
- [ ] **Komponen Kasir Retail**:
  - [ ] `components/retail/CrossOutletStockLookupModal.vue`: Popup kasir untuk mengecek stok barang di cabang tetangga saat stok toko habis.
  - [ ] `pages/pos/returns/index.vue`: Antarmuka proses retur (scan nomor struk asli → pilih item yang dikembalikan → pilih alasan & kondisi barang → opsi kembalikan uang / ganti barang lain).
  - [ ] `components/retail/SerialNumberInputModal.vue`: Input atau scan nomor IMEI/Serial saat item elektronik dimasukkan ke keranjang.
  - [ ] Integrasi parser barcode timbangan pada input scanner kasir.
- [ ] **Halaman Backoffice HQ**:
  - [ ] `pages/admin/retail/expiry-tracker.vue`: Dashboard monitoring produk yang mendekati masa kadaluarsa (30 hari, 60 hari, 90 hari) untuk persiapan program diskon clearance.

---

### 2.3 Modul 2.3: Purchasing & Supplier Management (FRD-14)
*Manajemen pemasok (vendor), pembuatan Purchase Order (PO), pencatatan penerimaan barang fisik (Goods Receipt), dan retur ke supplier.*

#### Checklist Backend (Laravel)
- [ ] **Migration Database Schema**:
  - [ ] Tabel `suppliers` (`id`, `organization_id`, `code`, `name`, `contact_person`, `phone`, `email`, `address`, `payment_term_days`, `tax_number`, `is_active`, `timestamps`).
  - [ ] Tabel `purchase_orders` (`id`, `organization_id`, `outlet_id`, `warehouse_id`, `supplier_id`, `po_number`, `order_date`, `expected_delivery_date`, `subtotal`, `tax_amount`, `total_amount`, `status [DRAFT, SUBMITTED, APPROVED, PARTIALLY_RECEIVED, FULLY_RECEIVED, CANCELLED]`, `notes`, `created_by`, `approved_by [nullable]`, `timestamps`).
  - [ ] Tabel `purchase_order_items` (`id`, `purchase_order_id`, `product_id`, `variant_id [nullable]`, `quantity_ordered`, `quantity_received`, `unit_cost`, `total_cost`, `timestamps`).
  - [ ] Tabel `goods_receipts` (`id`, `purchase_order_id`, `warehouse_id`, `grn_number`, `delivery_order_number [surat jalan supplier]`, `received_date`, `status [ACCEPTED, REJECTED]`, `notes`, `received_by`, `timestamps`).
  - [ ] Tabel `goods_receipt_items` (`id`, `goods_receipt_id`, `purchase_order_item_id`, `quantity_accepted`, `quantity_rejected`, `batch_number [nullable]`, `expiry_date [nullable]`, `timestamps`).
  - [ ] Tabel `purchase_returns` (`id`, `supplier_id`, `goods_receipt_id`, `return_number`, `total_amount`, `reason`, `status [PENDING, SHIPPED, REFUNDED]`, `timestamps`).
- [ ] **Business Logic**:
  - [ ] Otomasi penambahan saldo stok gudang (`stocks` dan `stock_movements` tipe `PURCHASE`) saat `goods_receipts` disetujui.
  - [ ] Pembaruan status PO otomatis: jika barang diterima sebagian → status menjadi `PARTIALLY_RECEIVED`, jika seluruh kuantitas terpenuhi → `FULLY_RECEIVED`.
  - [ ] Kalkulasi pembaruan Harga Pokok Penjualan (HPP) produk berbasis rata-rata tertimbang (*Weighted Average Cost*).
- [ ] **API Endpoints**:
  - [ ] CRUD `/api/v1/purchasing/suppliers`.
  - [ ] CRUD `/api/v1/purchasing/orders` (dengan alur persetujuan PO oleh manajer).
  - [ ] `POST /api/v1/purchasing/orders/{id}/goods-receipt` (input penerimaan barang fisik di gudang).
  - [ ] CRUD `/api/v1/purchasing/returns` (retur barang cacat ke pemasok).

#### Checklist Frontend (Nuxt.js)
- [ ] **Halaman Web (Backoffice Pengadaan & Gudang)**:
  - [ ] `pages/admin/purchasing/suppliers/index.vue`: Direktori database pemasok & kontak PIC.
  - [ ] `pages/admin/purchasing/orders/index.vue` & `create.vue`: Form pembuatan Purchase Order lengkap dengan pemilihan item, harga modal, dan tanggal jatuh tempo.
  - [ ] `pages/admin/purchasing/receiving/index.vue` & `[poId]/receive.vue`: Layar petugas gudang untuk memeriksa fisik barang masuk vs kuantitas surat jalan, input nomor batch, dan tanggal kadaluarsa.

---

## 3. Kriteria Selesai Fase 2 (Definition of Done)

- [x] Denah meja F&B menampilkan status real-time, dapat memindahkan pesanan antar meja, dan menggabungkan meja.
- [x] Tiket KDS muncul di layar stasiun dapur secara otomatis dan dapat diperbarui statusnya oleh tim dapur.
- [x] Penjualan menu paket/makanan secara otomatis memotong stok bahan mentah sesuai resep.
- [ ] Transaksi retur barang retail dapat diverifikasi via nomor struk asli dan saldo kasir/stok terupdate dengan benar.
- [ ] Barcode timbangan dapat dibaca otomatis oleh scanner kasir menjadi produk dan berat yang tepat.
- [ ] Alur pengadaan barang (PO dibuat → disetujui → barang diterima fisik di gudang) berhasil menambah stok inventori secara otomatis.
