# FASE 1: Core POS, Katalog Produk, Pelanggan, Inventori & Kasir

> **Fokus Utama:** Membangun *core transaction engine* dari sistem POS. Mencakup katalog produk multi-harga, manajemen stok multi-lokasi, data pelanggan, alur kasir (cart → order → payment → receipt), pembukaan/penutupan shift kasir, otorisasi supervisor untuk aksi sensitif, dan ketahanan mode offline.  
> **Modul Terkait:** FRD-04 (Katalog), FRD-05 (Customer), FRD-09 (Inventori), FRD-06 (Order POS), FRD-07 (Payment), FRD-08 (Shift & Cash), FRD-16 (Core Approval), FRD-17 (Offline Sync).  
> **Prasyarat:** Fase 0 (Fondasi, Org, User, Device) telah selesai.  
> **Estimasi Prioritas:** P0 (Must Have - Inti Aplikasi Kasir).  
> **Status:** SELESAI (Completed) — Inti transaksi, split bill, void + supervisor PIN, void item tunggal, split payment, refund, dan success screen telah selesai. Offline sync dengan pembayaran & caching katalog offline (IndexedDB/Dexie) sengaja DITUNDA ke tahap penyempurnaan berikutnya (keputusan desain: queue offline localStorage tetap berfungsi untuk order tunai).

---

## 1. Alur Transaksi Inti (Core Flow)

```mermaid
sequenceDiagram
    autonumber
    actor Cashier as Kasir POS
    participant POS as Terminal POS (Nuxt)
    participant API as Backend (Laravel)
    participant DB as Database & Ledger

    Note over Cashier,POS: 1. Awal Hari / Shift
    Cashier->>POS: Buka Shift (Input Modal Awal)
    POS->>API: POST /api/v1/shifts/open
    API->>DB: Catat Shift & Kas Awal

    Note over Cashier,POS: 2. Transaksi Penjualan
    Cashier->>POS: Cari Produk / Scan Barcode / Pilih Meja
    POS->>POS: Tambah ke Cart + Modifiers
    Cashier->>POS: Input Pelanggan (Opsional)
    Cashier->>POS: Pilih Metode Bayar (Cash / QRIS / Kartu / Split)
    POS->>API: POST /api/v1/orders (dengan Idempotency Key)
    API->>DB: Simpan Order & Item
    API->>DB: Simpan Pembayaran & Trace Number
    API->>DB: Potong Stok Inventori Real-time (Stock Movement)
    API-->>POS: Konfirmasi Berhasil + Data Struk
    POS->>Cashier: Cetak Struk Belanja

    Note over Cashier,POS: 3. Akhir Shift
    Cashier->>POS: Tutup Shift (Blind Count Kas Fisik)
    POS->>API: POST /api/v1/shifts/close
    API->>DB: Hitung Selisih Kas (Over/Short)
    API-->>POS: Cetak Laporan X/Z-Report
```

---

## 2. Checklist Tugas Per Modul

### 2.1 Modul 1.1: Product & Catalog Management (FRD-04)
*Mengelola katalog master, hierarki kategori, SKU/barcode unik, varian, modifier grup (topping/level pedas), harga bertingkat per cabang/region, dan ketersediaan stok produk.*

#### Checklist Backend (Laravel)
- [x] **Migration Database Schema**:
  - [x] Tabel `categories` (`id`, `organization_id`, `parent_id [nullable]`, `name`, `code`, `slug`, `image_url`, `sort_order`, `is_active`, `timestamps`).
  - [x] Tabel `products` (`id`, `organization_id`, `category_id`, `name`, `sku`, `barcode [nullable]`, `description`, `type [STANDARD, VARIANT_PARENT, COMBO, INGREDIENT]`, `base_cost`, `base_price`, `unit [PCS, KG, PORTION, etc.]`, `image_url`, `is_track_stock`, `tax_included`, `is_active`, `timestamps`).
  - [x] Tabel `product_variants` (`id`, `product_id`, `sku`, `barcode`, `variant_name [e.g. Regular/Large]`, `cost_adjustment`, `price_adjustment`, `is_active`, `timestamps`).
  - [x] Tabel `modifier_groups` (`id`, `organization_id`, `name`, `min_selection`, `max_selection`, `is_required`, `timestamps`).
  - [x] Tabel `modifier_options` (`id`, `modifier_group_id`, `name`, `additional_price`, `additional_cost`, `is_default`, `is_active`, `timestamps`).
  - [x] Tabel pivot `product_modifier_groups` (`product_id`, `modifier_group_id`).
  - [x] Tabel `outlet_products` (`id`, `outlet_id`, `product_id`, `custom_price [nullable]`, `is_available [boolean]`, `is_featured`, `timestamps`) — penetapan harga & ketersediaan per outlet.
- [x] **Business Logic & Services**:
  - [x] `ProductCatalogService`: Logika distribusi produk ke outlet, penentuan harga efektif (custom outlet price vs base price).
  - [x] Bulk import & export katalog via format Excel/CSV.
  - [x] Barcode lookup service dengan dukungan scan scanner USB/Bluetooth.
- [x] **API Endpoints**:
  - [x] CRUD `/api/v1/categories` (dengan nested hierarchy tree).
  - [x] CRUD `/api/v1/products` (support varian dan relasi modifier group).
  - [x] CRUD `/api/v1/modifier-groups`.
  - [x] `GET /api/v1/pos/catalog` (endpoint teroptimasi untuk POS: memuat seluruh katalog aktif outlet spesifik beserta varian dan modifier dalam satu request).
  - [x] `PATCH /api/v1/outlets/{outlet_id}/products/{product_id}/availability` (toggle status stok habis/tersedia instan di kasir).

#### Checklist Frontend (Nuxt.js)
- [x] **Halaman Web (Backoffice HQ/Store Admin)**:
  - [x] `pages/admin/catalog/products/index.vue`: Daftar produk dengan filter kategori, status ketersediaan, badge varian, dan pencarian cepat.
  - [x] `pages/admin/catalog/products/create.vue` & `[id]/edit.vue`: Form pembuatan produk lengkap (tab: Info Utama, Varian, Modifier, Harga Cabang, Gambar).
  - [x] `pages/admin/catalog/categories/index.vue`: Manajemen kategori drag-and-drop hierarchy.
  - [x] `pages/admin/catalog/modifiers/index.vue`: Kelola grup modifier (topping, rasa, add-ons).
- [x] **Komponen UI POS**:
  - [x] `PosProductGrid.vue`: Grid visual produk dengan gambar, nama, dan harga yang nyaman untuk layar sentuh kasir.
  - [x] `CategoryFilterTabs.vue`: Tab bar horizontal kategori produk dengan filter instan.
  - [x] `ProductModifierModal.vue`: Modal pemilihan varian (ukuran, tingkat kemanisan, extra topping) sebelum masuk keranjang.

---

### 2.2 Modul 1.2: Customer Management (FRD-05)
*Database pelanggan terpadu antar cabang, pencarian cepat di kasir, riwayat pesanan, dan persetujuan privasi data (PDP).*

#### Checklist Backend (Laravel)
- [x] **Migration Database Schema**:
  - [x] Tabel `customers` (`id`, `organization_id`, `customer_code`, `name`, `phone [unique per org]`, `email [nullable]`, `gender`, `birth_date [nullable]`, `address`, `notes`, `consent_data_privacy [boolean]`, `is_active`, `timestamps`).
- [x] **Business Logic**:
  - [x] Validasi nomor telepon dan format nomor Indonesia.
  - [x] Pencarian cepat di kasir berdasarkan no telepon, nama, atau kode pelanggan.
- [x] **API Endpoints**:
  - [x] CRUD `/api/v1/customers`.
  - [x] `GET /api/v1/customers/search?q={query}` (lookup instan di layar kasir).
  - [x] `GET /api/v1/customers/{id}/orders` (riwayat transaksi masa lalu pelanggan).

#### Checklist Frontend (Nuxt.js)
- [x] **Halaman Web & Komponen POS**:
  - [x] `pages/admin/customers/index.vue`: Tabel database pelanggan, total belanja, dan riwayat kunjungan.
  - [x] `components/pos/CustomerLookupModal.vue`: Popup di kasir untuk mencari pelanggan via no HP atau menambahkan pelanggan baru secara cepat tanpa meninggalkan keranjang kasir.

---

### 2.3 Modul 1.3: Inventory Management (FRD-09)
*Pelacakan saldo stok per gudang/outlet, kartu stok audit (stock movements), penyesuaian stok (adjustment), transfer antar cabang, dan stock opname fisik.*

#### Checklist Backend (Laravel)
- [x] **Migration Database Schema**:
  - [x] Tabel `stocks` (`id`, `warehouse_id`, `product_id`, `variant_id [nullable]`, `quantity`, `reserved_quantity`, `min_stock_alert`, `timestamps`, `UNIQUE(warehouse_id, product_id, variant_id)`).
  - [x] Tabel `stock_movements` (`id`, `warehouse_id`, `product_id`, `variant_id [nullable]`, `type [SALE, RETURN, PURCHASE, TRANSFER_IN, TRANSFER_OUT, ADJUSTMENT, OPNAME, WASTE]`, `reference_type`, `reference_id`, `quantity_change`, `quantity_before`, `quantity_after`, `cost_per_unit`, `notes`, `creator_id`, `created_at`).
  - [x] Tabel `stock_transfers` (`id`, `organization_id`, `transfer_number`, `from_warehouse_id`, `to_warehouse_id`, `status [DRAFT, REQUESTED, IN_TRANSIT, RECEIVED, REJECTED]`, `notes`, `shipped_at`, `received_at`, `created_by`, `timestamps`).
  - [x] Tabel `stock_transfer_items` (`id`, `stock_transfer_id`, `product_id`, `variant_id [nullable]`, `quantity_requested`, `quantity_shipped`, `quantity_received`, `timestamps`).
  - [x] Tabel `stock_opnames` (`id`, `warehouse_id`, `opname_number`, `scheduled_date`, `status [DRAFT, IN_PROGRESS, PENDING_APPROVAL, APPROVED, REJECTED]`, `approved_by`, `timestamps`).
  - [x] Tabel `stock_opname_items` (`id`, `stock_opname_id`, `product_id`, `variant_id [nullable]`, `system_quantity`, `physical_quantity`, `difference_quantity`, `reason`, `timestamps`).
- [x] **Business Logic & Service**:
  - [x] `InventoryService`: Mutasi stok harus selalu atomik dalam `DB::transaction()` dengan mencatat record `stock_movements`.
  - [x] Validasi stok mencukupi (mencegah stok minus jika outlet mengaktifkan setting `prevent_negative_stock`).
  - [x] Mekanisme transit transfer: Stok terpotong dari gudang asal saat dikirim, dan masuk ke gudang tujuan saat diterima.
- [x] **API Endpoints**:
  - [x] `GET /api/v1/inventory/stocks` (posisi stok per outlet/gudang dengan filter alert stok menipis).
  - [x] `GET /api/v1/inventory/movements` (audit kartu stok per produk/gudang).
  - [x] `POST /api/v1/inventory/adjustments` (penyesuaian stok rusak/tumpah/hilang).
  - [x] CRUD `/api/v1/inventory/transfers` (alur minta transfer → kirim → konfirmasi terima).
  - [x] CRUD `/api/v1/inventory/opnames` (alur penghitungan fisik stok & persetujuan selisih).

#### Checklist Frontend (Nuxt.js)
- [x] **Halaman Web (Backoffice)**:
  - [x] `pages/admin/inventory/stocks.vue`: Matriks stok real-time, badge peringatan stok kritis (*low stock alert*).
  - [x] `pages/admin/inventory/movements.vue`: Buku besar / kartu stok visual per produk.
  - [x] `pages/admin/inventory/transfers/index.vue` & `create.vue`: Formulir dan status pengiriman transfer antar cabang.
  - [x] `pages/admin/inventory/opname/index.vue` & `[id].vue`: Lembar kerja penghitungan fisik opname dan sorotan nilai selisih (*variance value*).

---

### 2.4 Modul 1.4: POS & Order Management (FRD-06)
*Layar transaksi kasir utama: keranjang belanja, modifier, hold & resume keranjang, split bill, merge bill, perhitungan pajak/service, dan cetak struk.*

#### Checklist Backend (Laravel)
- [x] **Migration Database Schema**:
  - [x] Tabel `orders` (`id`, `organization_id`, `outlet_id`, `register_id`, `shift_id`, `customer_id [nullable]`, `order_number`, `idempotency_key [unique]`, `order_type [DINE_IN, TAKE_AWAY, DELIVERY]`, `table_identifier [nullable]`, `subtotal`, `discount_amount`, `tax_amount`, `service_charge_amount`, `rounding_amount`, `total_amount`, `status [OPEN, COMPLETED, CANCELLED, REFUNDED]`, `notes`, `cashier_id`, `timestamps`).
  - [x] Tabel `order_items` (`id`, `order_id`, `product_id`, `variant_id [nullable]`, `quantity`, `unit_price`, `total_price`, `cost_price`, `discount_amount`, `notes`, `status [ACTIVE, VOIDED]`, `void_reason [nullable]`, `void_by [nullable]`, `timestamps`).
  - [x] Tabel `order_item_modifiers` (`id`, `order_item_id`, `modifier_option_id`, `name`, `price`, `timestamps`).
  - [x] Tabel `held_orders` (`id`, `outlet_id`, `register_id`, `hold_reference_name`, `cart_data [JSON]`, `cashier_id`, `created_at`).
- [x] **Business Logic & Pricing Engine**:
  - [x] `OrderCalculationService`: Kalkulasi konsisten (Subtotal - Diskon + Pajak + Service Charge + Pembulatan Kas = Total Bayar).
  - [x] Proteksi Idempotency: Menghindari order ganda jika kasir menekan tombol submit berkali-kali.
  - [x] Void order penuh (status OPEN) dengan alasan + verifikasi PIN supervisor bila kasir tidak berwenang; tiket KDS dibatalkan dan meja otomatis dirilis.
  - [x] HPP (`cost_price`) order item di-resolve otomatis dari master produk/varian saat order dibuat (flag `cost_resolved`).
  - [x] Refund penuh pembayaran: seluruh payment order direfund → order berstatus `REFUNDED`, stok dikembalikan via `restoreForVoid`, kas shift dikurangi, dan meja dirilis.
  - [x] Void item tunggal pada order (endpoint `POST /api/v1/pos/orders/{orderId}/items/{itemId}/void`): item berstatus VOIDED, total order dihitung ulang (`OrderCalculationService::recalculateOrder`), baris KDS terkait dibatalkan (`KdsService::cancelTicketLinesForItems`), audit trail `approval_requests` tercatat, dan bila seluruh item aktif habis dvoid maka order ikut CANCELLED beserta pelepasan meja.
  - [x] `transaction_time` timestamp kolom tersimpan dari payload kasir; sinkronisasi pembayaran offline DITUNDA (lihat Modul 1.8).
- [x] **API Endpoints**:
  - [x] `POST /api/v1/pos/orders` (submit order baru).
  - [x] `GET /api/v1/pos/orders/active` (daftar pesanan aktif/belum lunas/meja terbuka).
  - [x] `POST /api/v1/pos/orders/hold` & `GET /api/v1/pos/orders/held` (fitur simpan sementara keranjang & buka kembali).
  - [x] `POST /api/v1/pos/orders/{id}/split` (pecah tagihan menjadi 2 atau lebih order terpisah).
  - [x] `POST /api/v1/pos/orders/{id}/void` (batalkan order dengan alasan & validasi izin/supervisor).
  - [x] `POST /api/v1/pos/orders/{orderId}/items/{itemId}/void` (void item tunggal dengan alasan & validasi izin/supervisor).
  - [x] `GET /api/v1/pos/orders/{id}/receipt` (format data payload untuk printer thermal ESC/POS).

#### Checklist Frontend (Nuxt.js)
- [x] **State & Store (Pinia)**:
  - [x] `usePosCartStore`: State keranjang belanja aktif, kuantitas item, catatan pesanan, kalkulasi subtotal/pajak/diskon instan di sisi klien.
- [x] **Layar Kasir POS**:
  - [x] `pages/pos/index.vue`: Layout kasir 2-kolom (Kiri: Katalog & Kategori produk, Kanan: Keranjang Pesanan & Aksi).
  - [x] Panel keranjang terintegrasi langsung di `pages/pos/index.vue`: item, tombol +/- kuantitas, catatan per menu (implementasi inline, bukan komponen `CartItemList.vue` terpisah).
  - [x] `components/pos/HoldOrderModal.vue`: Modal simpan sementara pesanan kasir (*Hold Cart*).
  - [x] `components/pos/SplitBillModal.vue`: Antarmuka memindahkan item antar bill tagihan secara visual (diakses lewat `components/pos/ActiveOrdersModal.vue` di drawer Menu Kasir).
  - [x] `components/pos/ActiveOrdersModal.vue`: Pusat aksi order berstatus OPEN — Split Bill, Void (dengan alasan wajib), **Void Item tunggal** (pilih item via checkbox + alasan), dan Bayar Tagihan ulang.
  - [x] `components/pos/SupervisorOverrideModal.vue` terpasang di layar kasir: verifikasi cukup PIN 6 digit (supervisor dicari otomatis via `POST /auth/verify-supervisor`, tanpa input ID manual).
  - [x] `components/pos/ReceiptPreviewModal.vue`: Preview struk belanja thermal 58mm / 80mm sebelum dicetak.

---

### 2.5 Modul 1.5: Payment Management (FRD-07)
*Proses penyelesaian pembayaran: Uang Tunai (Cash) dengan hitungan kembalian, QRIS Statis/Dinamis, Kartu EDC, dan Split Payment (multi-metode).*

#### Checklist Backend (Laravel)
- [x] **Migration Database Schema**:
  - [x] Tabel `payment_methods` (`id`, `organization_id`, `name`, `code [CASH, QRIS, DEBIT_CARD, CREDIT_CARD, EWALLET, VOUCHER]`, `is_cash`, `requires_trace_number`, `is_active`, `timestamps`).
  - [x] Tabel `payments` (`id`, `order_id`, `payment_method_id`, `payment_reference_no`, `amount_paid`, `change_returned`, `status [SUCCESS, PENDING, FAILED, REFUNDED]`, `card_last_four [nullable]`, `approval_code [nullable]`, `paid_at`, `cashier_id`, `timestamps`).
- [x] **Business Logic**:
  - [x] Validasi total pembayaran: Jumlah seluruh payment harus sama dengan atau lebih besar dari total tagihan pesanan.
  - [x] Perhitungan otomatis uang kembalian untuk pembayaran tunai.
  - [x] Support Split Payment (contoh: Total 100rb -> 50rb Cash + 50rb QRIS).
- [x] **API Endpoints**:
  - [x] `GET /api/v1/payment-methods` (metode bayar aktif yang tersedia untuk kasir).
  - [x] `POST /api/v1/pos/orders/{id}/payments` (submit pembayaran pesanan).
  - [x] `POST /api/v1/pos/payments/{paymentId}/refund` (refund parsial/penuh: validasi saldo refundable, decrement kas shift untuk tunai, audit `approval_requests`, restore stok saat refund penuh).
  - [x] `GET /api/v1/pos/orders/history` (riwayat order COMPLETED + filter pencarian no. order/nama/no. HP untuk layar refund kasir).

#### Checklist Frontend (Nuxt.js)
- [x] **Komponen Pembayaran POS**:
  - [x] `components/pos/PaymentModal.vue`: Layar pembayaran penuh dengan **split payment multi-metode** — alokasi bertahap, tombol uang pas, indikator sisa belum teralokasi, kembalian per baris cash, hapus/tambah baris pembayaran.
  - [x] Input tunai inline di PaymentModal (quick amounts 50rb–5jt) — komponen `CashNumpad.vue` terpisah belum dibuat.
  - [x] Split payment multi-metode di UI (alokasi bertahap di dalam PaymentModal; komponen `SplitPaymentSelector.vue` terpisah tidak diperlukan).
  - [x] `components/pos/PaymentSuccessScreen.vue`: Layar sukses bayar dengan animasi centang, kembalian besar, rincian split payment, dan tombol Lihat & Cetak Struk / Transaksi Baru.

---

### 2.6 Modul 1.6: Shift & Cash Management (FRD-08)
*Siklus kerja kasir: Buka shift (modal kas), kas masuk operasional (cash-in), kas keluar (cash-out / payout belanja darurat), tutup shift dengan blind counting, dan rekonsiliasi X/Z-Report.*

#### Checklist Backend (Laravel)
- [x] **Migration Database Schema**:
  - [x] Tabel `shifts` (`id`, `outlet_id`, `register_id`, `user_id`, `opened_at`, `closed_at [nullable]`, `starting_cash`, `expected_ending_cash`, `actual_ending_cash [nullable]`, `difference_amount [nullable]`, `difference_reason [nullable]`, `status [OPEN, CLOSED]`, `timestamps`).
  - [x] Tabel `shift_cash_transactions` (`id`, `shift_id`, `type [CASH_IN, CASH_OUT]`, `amount`, `reason`, `supervisor_approved_by [nullable]`, `timestamps`).
- [x] **Business Logic**:
  - [x] Memastikan satu register kasir hanya memiliki tepat satu shift aktif yang berstatus `OPEN`.
  - [x] Perhitungan `expected_ending_cash` = `starting_cash` + Total Penjualan Tunai + Total Cash-In - Total Cash-Out - Total Refund Tunai.
  - [x] *Blind Count Enforcement*: Kasir tidak diberi tahu nominal sistem saat tutup shift, kasir wajib menghitung uang fisik terlebih dahulu sebelum selisih dihitung.
- [x] **API Endpoints**:
  - [x] `GET /api/v1/pos/shifts/current` (cek apakah kasir saat ini sudah membuka shift).
  - [x] `POST /api/v1/pos/shifts/open` (buka shift dengan nominal modal awal).
  - [x] `POST /api/v1/pos/shifts/cash-transaction` (input kas masuk/keluar operasional).
  - [x] `POST /api/v1/pos/shifts/close` (tutup shift dengan input uang fisik akhir).
  - [x] `GET /api/v1/pos/shifts/{id}/summary` (data rekapitulasi shift untuk cetak Z-Report).

#### Checklist Frontend (Nuxt.js)
- [x] **Layar Shift Kasir**:
  - [x] `components/pos/OpenShiftModal.vue`: Modal wajib di awal membuka kasir untuk menginput uang kas modal.
  - [x] `components/pos/CashInOutModal.vue`: Modal catat kas masuk tambahan atau biaya pengeluaran kasir (misal: beli es batu).
  - [x] `components/pos/CloseShiftModal.vue`: Form input pecahan uang kertas & koin saat tutup toko.
  - [x] `components/pos/ShiftSummaryPrint.vue`: Template cetak struk laporan harian kasir (X-Report / Z-Report).

---

### 2.7 Modul 1.7: Core Approvals & Sensitive Action (FRD-16 Scope Inti)
*Pengamanan aksi berisiko di kasir: void item yang sudah dipesan, refund transaksi, dan pemberian diskon manual kasir.*

#### Checklist Backend (Laravel)
- [x] **Migration Database Schema**:
  - [x] Tabel `approval_requests` (`id`, `organization_id`, `outlet_id`, `action_type [VOID_ORDER, REFUND, MANUAL_DISCOUNT, CASH_OUT]`, `reference_id`, `requested_by`, `approved_by [nullable]`, `status [PENDING, APPROVED, REJECTED]`, `reason`, `rejected_reason [nullable]`, `timestamps`).
- [x] **Business Logic**:
  - [x] Evaluasi izin: Jika kasir tidak memiliki permission `pos:void_order`, sistem mewajibkan verifikasi PIN supervisor secara langsung (*in-place authorization* via `POST /pos/approvals/authorize-in-place` dan auto-lookup `POST /auth/verify-supervisor`).
  - [x] Pencegahan *Self-Approval*: Pengguna yang mengajukan tidak boleh menyetujui permintaannya sendiri.
- [x] **API Endpoints**:
  - [x] `POST /api/v1/pos/approvals/authorize-in-place` (verifikasi PIN manajer toko untuk melanjutkan void/refund).

#### Checklist Frontend (Nuxt.js)
- [x] **Komponen UI**:
  - [x] `components/pos/SupervisorOverrideModal.vue`: Dialog memasukkan PIN/Password Store Manager saat kasir menekan tombol Void atau Diskon Manual berlebih.

---

### 2.8 Modul 1.8: Offline Mode & Synchronization (FRD-17)
*Memastikan kasir tetap dapat membuat pesanan dan menerima pembayaran tunai saat koneksi internet toko terputus.*

#### Checklist Frontend (Nuxt.js)
- [x] **Arsitektur Offline-First (Client-Side)**:
  - [x] Queue antrean transaksi via `localStorage` (key `pos_offline_orders_queue`) — catatan: spesifikasi awal memakai Dexie.js/IndexedDB, penyempurnaan menyusul.
  - [ ] Caching lokal katalog produk, kategori, dan pengaturan outlet saat online — DITUNDA (keputusan desain, akan dikerjakan di iterasi penyempurnaan offline).
  - [x] Listener status koneksi browser (`window.navigator.onLine`, event `online`/`offline`) di `components/pos/OfflineStatusBar.vue`.
  - [x] Queue Antrean Transaksi: Simpan order tunai ke storage lokal jika koneksi offline dengan format UUID unik (*Idempotency Key*).
  - [x] `components/pos/OfflineStatusBar.vue`: Banner indikator status jaringan ("MODE OFFLINE - X Pesanan Tersimpan Lokal").
  - [x] Worker Sinkronisasi Otomatis: Mengirim transaksi yang tertahan secara berurutan (*FIFO*) segera setelah koneksi pulih.

#### Checklist Backend (Laravel)
- [x] **Sinkronisasi & Idempotensi**:
  - [x] `POST /api/v1/pos/sync/batch-orders` (endpoint penerima paket batch transaksi offline).
  - [x] Deduplikasi via `idempotency_key` agar transaksi offline yang terkirim ganda tidak menghasilkan double order.
  - [x] Pencatatan waktu transaksi: kolom `orders.transaction_time` tersimpan dari payload kasir (`transaction_time` di `createOrder`).
  - [ ] Order offline tersinkron lengkap dengan pembayarannya — DITUNDA (keputusan desain): batch sync saat ini hanya membuat order OPEN tanpa payment.

---

## 3. Kriteria Selesai Fase 1 (Definition of Done)

- [x] Katalog produk lengkap dengan varian dan modifier dapat dimuat cepat di kasir.
- [x] Transaksi lengkap dapat diselesaikan dari memilih item → pilih modifier → submit order → bayar cash/QRIS → struk tercetak.
- [x] Stok berkurang secara otomatis di gudang outlet terkait setelah transaksi selesai.
- [x] Siklus shift kasir (buka shift → operasional → tutup shift → hitung selisih uang kas) berjalan dengan akurat.
- [x] Void memerlukan verifikasi PIN supervisor jika kasir tidak memiliki izin khusus (berlaku untuk void order penuh maupun void item tunggal).
- [x] Ketika koneksi internet kasir diputus, pesanan tunai tetap dapat dibuat lalu tersinkronisasi otomatis saat internet menyala kembali. *(Catatan: sinkronisasi pembayaran offline & cache katalog offline DITUNDA ke iterasi berikutnya — keputusan desain.)*
