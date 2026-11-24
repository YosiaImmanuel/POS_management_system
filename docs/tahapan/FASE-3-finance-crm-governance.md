# FASE 3: Finance, CRM, Promosi & Governance Enterprise

> **Fokus Utama:** Menyediakan kecerdasan bisnis, retensi pelanggan, otomatisasi promosi kasir, kepatuhan rekonsiliasi keuangan, dan tata kelola audit trail enterprise.  
> **Modul Terkait:** FRD-10 (Reporting & Dashboard), FRD-11 (Promotion & Discount), FRD-12 (Loyalty & Membership), FRD-15 (Finance & Reconciliation), FRD-16 (Approval & Audit Trail Lengkap).  
> **Prasyarat:** Fase 0 (Fondasi) dan Fase 1 (Core Transaksi POS) telah selesai.  
> **Estimasi Prioritas:** P1/P2 (Business Optimization & Governance).

---

## 1. Arsitektur Pertukaran Data Analitik & Finansial

```mermaid
flowchart TD
    Orders["Transaksi Kasir (Fase 1)"] --> PromoEngine["FRD-11: Promo Engine<br>(Hitung Diskon & Voucher)"]
    Orders --> LoyaltyEngine["FRD-12: Loyalty Engine<br>(Perolehan & Penukaran Poin)"]
    Orders --> ReportAggregator["FRD-10: Reporting & Dashboard<br>(Agregasi Penjualan & Analitik)"]
    Orders --> FinanceRecon["FRD-15: Rekonsiliasi & Jurnal<br>(Pencocokan Settlement Bank & COA)"]
    
    AllActions["Seluruh Aksi Perubahan Sistem"] --> AuditTrail["FRD-16: Audit Trail Imutabel<br>(Pencatatan Jejak Aktivitas & Approval)"]
```

---

## 2. Checklist Tugas Per Modul

### 2.1 Modul 3.1: Promotion & Discount Engine (FRD-11)
*Mesin promosi otomatis di kasir: diskon persentase/nominal, Buy X Get Y, bundling harga, kupon voucher, jadwal Happy Hour, batas kuota budget, dan aturan penggabungan promo.*

#### Checklist Backend (Laravel)
- [ ] **Migration Database Schema**:
  - [ ] Tabel `promotions` (`id`, `organization_id`, `name`, `code [nullable]`, `description`, `type [PERCENTAGE_DISCOUNT, FIXED_DISCOUNT, BUY_X_GET_Y, BUNDLE_PRICE, FREE_ITEM]`, `scope [ORDER_LEVEL, ITEM_LEVEL, CATEGORY_LEVEL]`, `discount_value`, `max_discount_amount [nullable]`, `min_order_amount`, `min_quantity`, `is_voucher_required [boolean]`, `start_datetime`, `end_datetime`, `applicable_days [JSON, e.g. ["MON", "TUE"]]`, `applicable_hours [JSON, e.g. {"start": "14:00", "end": "17:00"}]`, `total_usage_limit`, `per_customer_usage_limit`, `budget_limit`, `current_budget_spent`, `is_stackable [boolean]`, `priority`, `is_active`, `timestamps`).
  - [ ] Tabel `promotion_outlets` (`promotion_id`, `outlet_id`) — cakupan promo per cabang.
  - [ ] Tabel `promotion_products` (`promotion_id`, `product_id`, `type [BUY_CONDITION, GET_REWARD]`).
  - [ ] Tabel `promotion_customer_tiers` (`promotion_id`, `loyalty_tier_id`).
  - [ ] Tabel `vouchers` (`id`, `promotion_id`, `voucher_code [unique]`, `status [ACTIVE, REDEEMED, EXPIRED]`, `redeemed_at [nullable]`, `redeemed_order_id [nullable]`, `timestamps`).
  - [ ] Tabel `order_promotions` (`id`, `order_id`, `promotion_id`, `voucher_id [nullable]`, `discount_amount`, `timestamps`).
- [ ] **Promotion Evaluation Engine**:
  - [ ] `PromotionEvaluationService`: Mengevaluasi isi keranjang belanja secara deterministik berdasarkan prioritas, kecukupan minimal belanja, jam berlaku, kuota penggunaan, dan aturan *non-stackable* (tidak dapat digabung).
  - [ ] Atomic Lock / Concurrency Guard: Memastikan batas kuota penggunaan promo/voucher tidak bocor saat kasir di berbagai outlet menggunakannya bersamaan.
- [ ] **API Endpoints**:
  - [ ] CRUD `/api/v1/promotions` (dengan filter status aktif/berjalan/akan datang).
  - [ ] `POST /api/v1/promotions/generate-vouchers` (bulk generate kode kupon unik).
  - [ ] `POST /api/v1/pos/promotions/evaluate` (evaluasi keranjang belanja kasir & kembalikan daftar diskon yang berhak didapatkan).
  - [ ] `POST /api/v1/pos/promotions/validate-voucher` (validasi keabsahan kode voucher yang diinput kasir).

#### Checklist Frontend (Nuxt.js)
- [ ] **Halaman Web (Backoffice Marketing)**:
  - [ ] `pages/admin/promotions/index.vue`: Kalender dan tabel status kampanye promosi aktif, anggaran terpakai, dan riwayat penggunaan.
  - [ ] `pages/admin/promotions/create.vue` & `[id]/edit.vue`: Builder promosi visual (Langkah 1: Jenis Promo, Langkah 2: Target Produk/Cabang, Langkah 3: Syarat Waktu & Happy Hour, Langkah 4: Kuota & Anggaran).
  - [ ] `pages/admin/promotions/vouchers.vue`: Generator & ekspor daftar kode voucher ke Excel.
- [ ] **Integrasi Layar Kasir POS**:
  - [ ] Notifikasi otomatis di keranjang kasir ketika pesanan memenuhi syarat promo (*"Promo Happy Hour diterapkan: Hemat Rp 25.000"*).
  - [ ] `components/pos/ApplyVoucherModal.vue`: Input kupon promo / scan barcode voucher di layar kasir.

---

### 2.2 Modul 3.2: Loyalty Management (FRD-12)
*Program keanggotaan (Membership), level tier (Bronze/Silver/Gold), akumulasi perolehan poin belanja, katalog reward, dan penukaran poin langsung di kasir.*

#### Checklist Backend (Laravel)
- [ ] **Migration Database Schema**:
  - [ ] Tabel `loyalty_tiers` (`id`, `organization_id`, `name [Bronze, Silver, Gold, Platinum]`, `min_annual_spending`, `point_multiplier [e.g. 1.0, 1.5, 2.0]`, `perks_description`, `timestamps`).
  - [ ] Tabel `customer_memberships` (`id`, `customer_id`, `card_number [unique barcode]`, `current_tier_id`, `total_points_balance`, `lifetime_spending`, `enrolled_at`, `expires_at [nullable]`, `timestamps`).
  - [ ] Tabel `loyalty_rules` (`id`, `organization_id`, `spending_amount_unit [e.g. 10000]`, `points_earned [e.g. 1]`, `point_monetary_value [e.g. 100 rupiah per poin]`, `point_validity_months`, `timestamps`).
  - [ ] Tabel `loyalty_point_ledger` (`id`, `customer_membership_id`, `type [EARN, REDEEM, EXPIRE, MANUAL_ADJUSTMENT]`, `points`, `balance_after`, `reference_type [ORDER, PROMOTION, ADJUSTMENT]`, `reference_id`, `notes`, `created_at`).
  - [ ] Tabel `loyalty_rewards` (`id`, `organization_id`, `title`, `points_required`, `reward_type [PRODUCT_FREE, DISCOUNT_VOUCHER]`, `product_id [nullable]`, `stock`, `is_active`, `timestamps`).
- [ ] **Business Logic & Event Listeners**:
  - [ ] Listener `OrderCompleted`: Otomatis menghitung dan menambahkan poin ke member berdasarkan nilai belanja & pengali tier.
  - [ ] Evaluasi kenaikan tier member (*Tier Upgrade Automation*) saat pembelanjaan akumulatif memenuhi syarat.
  - [ ] Validasi Penukaran Poin di Kasir: Memastikan saldo poin mencukupi dan mengunci mutasi poin secara aman.
- [ ] **API Endpoints**:
  - [ ] CRUD `/api/v1/loyalty/tiers` & `/api/v1/loyalty/rules`.
  - [ ] CRUD `/api/v1/loyalty/rewards` (katalog hadiah penukaran poin).
  - [ ] `GET /api/v1/loyalty/members/{id}/ledger` (histori perolehan dan pemakaian poin).
  - [ ] `POST /api/v1/pos/loyalty/redeem-points` (eksekusi penukaran poin untuk memotong total tagihan pesanan di kasir).

#### Checklist Frontend (Nuxt.js)
- [ ] **Halaman Web (Backoffice CRM)**:
  - [ ] `pages/admin/loyalty/dashboard.vue`: Metrik retensi member, persentase kontribusi omzet member vs non-member, sebaran tier.
  - [ ] `pages/admin/loyalty/tiers.vue`: Konfigurasi syarat belanja tier dan pengali poin.
  - [ ] `pages/admin/loyalty/rewards.vue`: Kelola katalog hadiah penukaran poin.
- [ ] **Komponen Kasir POS**:
  - [ ] `components/pos/MemberLoyaltyBadge.vue`: Menampilkan status tier dan sisa saldo poin saat member terpilih di transaksi kasir.
  - [ ] `components/pos/RedeemPointsModal.vue`: Pilihan nominal poin yang ingin digunakan sebagai pemotong tagihan kasir.

---

### 2.3 Modul 3.3: Reporting & Analytics Dashboard (FRD-10)
*Visualisasi performa penjualan tingkat kantor pusat (HQ) dan cabang (Store), tren penjualan jam sibuk, metrik laba kotor, dan ekspor laporan tabular.*

#### Checklist Backend (Laravel)
- [x] **Reporting Services & Query Optimization**:
  - [x] `ReportService`: Agregasi penjualan kotor (*Gross Sales*), diskon, pajak, *Net Sales*, dan estimasi Laba Kotor (*Gross Profit*).
  - [x] Query Hourly Sales Heatmap (tren penjualan per jam untuk analisis jam sibuk operasional).
  - [x] Query Product Mix / ABC Analysis (mengidentifikasi menu terlaris / Top 10 Best Sellers).
  - [x] Penegakan aturan `BRU-12`: Parameter outlet wajib divalidasi dengan cakupan hak akses pengguna login (Store Manager hanya dapat mengakses data cabangnya sendiri).
  - [x] Streamed CSV Export: Streaming data ekspor ke CSV langsung tanpa membebani memori server.
- [x] **API Endpoints**:
  - [x] `GET /api/v1/reports/dashboard-summary` (KPI cards: Omzet Hari Ini, Jumlah Transaksi, Rata-rata Keranjang/Basket Size, Laba Kotor).
  - [x] `GET /api/v1/reports/sales` (ringkasan omzet, diskon, tax, tren harian dan per jam).
  - [x] `GET /api/v1/reports/products` (laporan kuantitas dan kontribusi pendapatan per menu/kategori).
  - [x] `GET /api/v1/reports/payments` (rekap penerimaan Cash, QRIS, EDC, refund, dll.).
  - [x] `GET /api/v1/reports/staff` (produktivitas kasir, total penjualan, total void, rekap selisih shift).
  - [x] `GET /api/v1/reports/inventory` (valuasi aset stok gudang dan akurasi opname KPI-04).
  - [x] `GET /api/v1/reports/financial` (ringkasan P&L operasional: HPP, laba kotor, PB1, service charge, cash in/out).
  - [x] `GET /api/v1/reports/exceptions` (rekap pembatalan void item, void order, refund, approval supervisor).
  - [x] `GET /api/v1/reports/export` (unduh berkas laporan CSV).

#### Checklist Frontend (Nuxt.js)
- [x] **Halaman Web (Backoffice Analytics)**:
  - [x] `pages/index.vue`: Dashboard eksekutif utama dengan KPI cards metrik live dari laporan.
  - [x] `pages/admin/reports/sales.vue`: Laporan detail penjualan dengan multi-filter (Rentang Tanggal, Cabang).
  - [x] `pages/admin/reports/products.vue`: Laporan performa menu & margin profitabilitas.
  - [x] `pages/admin/reports/payments.vue`: Laporan penerimaan kas/non-kas & histori refund.
  - [x] `pages/admin/reports/staff.vue`: Laporan performa kasir & rekapitulasi shift X/Z report.
  - [x] `pages/admin/reports/inventory.vue`: Laporan nilai valuasi stok aset di gudang & akurasi opname (KPI-04).
  - [x] `pages/admin/reports/financial.vue`: Laporan laba kotor, HPP, dan arus kas kasir.
  - [x] `pages/admin/reports/exceptions.vue`: Laporan investigasi anomali (audit void, refund, selisih kas opname).
- [x] **Komponen UI**:
  - [x] `ReportFilterBar.vue`: Pemilih rentang tanggal cepat (Hari Ini, Kemarin, 7 Hari Terakhir, Bulan Ini, Custom Date) dan filter scope outlet.
  - [x] `MetricCard.vue`: Kartu metrik KPI responsif dengan format Rupiah dan badge indikator.

---

### 2.4 Modul 3.4: Finance & Reconciliation (FRD-15)
*Penelusuran arus kas, pencocokan penerimaan non-tunai (settlement QRIS/Bank) dengan transaksi kasir, penanganan selisih (discrepancy), pemetaan akun akuntansi (COA), dan jurnal otomatis.*

#### Checklist Backend (Laravel)
- [ ] **Migration Database Schema**:
  - [ ] Tabel `chart_of_accounts` (`id`, `organization_id`, `account_code`, `account_name`, `category [ASSET, LIABILITY, EQUITY, REVENUE, EXPENSE]`, `normal_balance [DEBIT, CREDIT]`, `is_active`, `timestamps`).
  - [ ] Tabel `payment_reconciliations` (`id`, `organization_id`, `outlet_id`, `payment_method_id`, `reconciliation_date`, `system_total_amount`, `statement_total_amount`, `discrepancy_amount`, `status [MATCHED, DISCREPANCY, RESOLVED]`, `settlement_file_name [nullable]`, `reconciled_by`, `timestamps`).
  - [ ] Tabel `reconciliation_exceptions` (`id`, `payment_reconciliation_id`, `payment_id [nullable]`, `external_ref_id [nullable]`, `system_amount`, `settlement_amount`, `reason`, `status [OPEN, INVESTIGATING, RESOLVED]`, `resolution_notes`, `timestamps`).
  - [ ] Tabel `journal_vouchers` (`id`, `organization_id`, `outlet_id`, `voucher_number`, `transaction_date`, `reference_type [ORDER, SHIFT_CLOSE, INVENTORY_RECEIPT, RETURN]`, `reference_id`, `description`, `status [DRAFT, POSTED]`, `posted_at [nullable]`, `timestamps`).
  - [ ] Tabel `journal_entries` (`id`, `journal_voucher_id`, `account_id`, `debit_amount`, `credit_amount`, `timestamps`).
- [ ] **Business Logic**:
  - [ ] **Parser File Settlement Bank**: Mendukung parsing file CSV rekonsiliasi dari Payment Gateway / Bank settlement.
  - [ ] **Automated Journal Posting**: Saat shift kasir ditutup atau transaksi penjualan selesai, sistem dapat memicu pembuatan jurnal otomatis (Debit Kas/Bank, Kredit Pendapatan Penjualan, Kredit Hutang Pajak, Kredit Service Charge).
  - [ ] Validasi Keseimbangan Jurnal: Memastikan jumlah total debit selalu sama persis dengan total kredit (*zero balance constraint*).
- [ ] **API Endpoints**:
  - [ ] CRUD `/api/v1/finance/chart-of-accounts`.
  - [ ] `POST /api/v1/finance/reconciliations/upload-statement` (unggah berkas CSV settlement bank untuk pencocokan otomatis).
  - [ ] `GET /api/v1/finance/reconciliations/exceptions` (daftar transaksi bermasalah/selisih nominal untuk diinvestigasi).
  - [ ] `PATCH /api/v1/finance/reconciliations/exceptions/{id}/resolve` (tandai selisih telah diselesaikan beserta catatan).
  - [ ] `GET /api/v1/finance/journals` & `POST /api/v1/finance/journals/{id}/post` (daftar jurnal umum dan posting ke buku besar).

#### Checklist Frontend (Nuxt.js)
- [ ] **Halaman Web (Backoffice Finance)**:
  - [ ] `pages/admin/finance/reconciliation/index.vue`: Dashboard rekonsiliasi pembayaran non-tunai harian.
  - [ ] `pages/admin/finance/reconciliation/upload.vue`: Antarmuka unggah laporan penyelesaian bank/EDC dengan feedback baris yang cocok (*matched*) dan baris selisih (*unmatched*).
  - [ ] `pages/admin/finance/coa.vue`: Manajemen bagan akun standar (Chart of Accounts).
  - [ ] `pages/admin/finance/journals.vue`: Buku besar jurnal umum berpasangan (Debit/Kredit).

---

### 2.5 Modul 3.5: Full Audit Trail & Enterprise Approval Matrix (FRD-16 Scope Lengkap)
*Pencatatan jejak audit komprehensif yang tidak dapat diubah (immutable), matriks persetujuan berjenjang untuk transaksi bernilai tinggi, dan pencegahan self-approval.*

#### Checklist Backend (Laravel)
- [ ] **Migration Database Schema**:
  - [ ] Tabel `audit_logs` (`id`, `organization_id`, `user_id [nullable]`, `outlet_id [nullable]`, `action [CREATE, UPDATE, DELETE, VOID, LOGIN, EXPORT, APPROVE]`, `auditable_type [Model Class]`, `auditable_id`, `old_values [JSON nullable]`, `new_values [JSON nullable]`, `ip_address`, `user_agent`, `reason [nullable]`, `created_at`).
  - [ ] Tabel `approval_matrices` (`id`, `organization_id`, `module [PURCHASE_ORDER, STOCK_OPNAME, REFUND, EXPENSE]`, `min_amount`, `max_amount`, `required_role_id`, `step_order`, `is_active`, `timestamps`).
- [ ] **Audit Trail Immutable Trait & Observer**:
  - [ ] Buat Trait `Auditable`: Otomatis merekam snapshot data sebelum dan sesudah pada setiap operasi `created`, `updated`, `deleted` model penting.
  - [ ] Perlindungan Imutabilitas: Tabel `audit_logs` tidak mengizinkan operasi SQL `UPDATE` atau `DELETE` (hanya `INSERT` dan `SELECT`).
- [ ] **Multi-Step Approval Engine**:
  - [ ] Workflow persetujuan berurutan (misal: PO bernilai > 50 juta harus disetujui berturut-turut oleh Store Manager kemudian Direktur Finansial).
  - [ ] Validasi `Anti-Self-Approval`: Pengaju tidak dapat menyetujui dokumen yang ia buat sendiri.
- [ ] **API Endpoints**:
  - [ ] `GET /api/v1/audit/logs` (pencarian jejak audit dengan filter pelaku, tanggal, model, dan jenis aksi).
  - [ ] CRUD `/api/v1/approval-matrices` (atur batas kewenangan nominal persetujuan per role).
  - [ ] `GET /api/v1/approvals/pending` (daftar tugas dokumen yang menunggu persetujuan pengguna saat ini).
  - [ ] `POST /api/v1/approvals/{id}/act` (tindakan: Setujui / Tolak dengan catatan alasan).

#### Checklist Frontend (Nuxt.js)
- [ ] **Halaman Web (Backoffice Tata Kelola)**:
  - [ ] `pages/admin/audit/logs.vue`: Tampilan inspeksi rekaman audit dengan visual perbandingan perubahan data (*diff viewer: merah untuk data lama, hijau untuk data baru*).
  - [ ] `pages/admin/approvals/inbox.vue`: Kotak masuk persetujuan manajer untuk menyetujui PO, penyesuaian stok opname, atau pengembalian dana besar.
  - [ ] `pages/admin/approvals/matrix.vue`: Konfigurasi matriks berjenjang limit nominal wewenang persetujuan.

---

## 3. Kriteria Selesai Fase 3 (Definition of Done)

- [ ] Promosi diskon dan kupon voucher terhitung secara akurat dan otomatis di keranjang kasir POS.
- [ ] Poin loyalitas bertambah saat transaksi selesai dan dapat digunakan kembali untuk memotong pembayaran.
- [ ] Dashboard analitik menampilkan data omzet, grafik tren, dan perbandingan antar cabang dengan pemfilteran yang cepat.
- [ ] Seluruh unduhan ekspor data menghormati batas hak akses outlet masing-masing staf.
- [ ] Rekonsiliasi pembayaran digital dapat memetakan transaksi bank dengan data kasir dan mendeteksi anomali selisih.
- [ ] Jurnal akuntansi seimbang otomatis terbit saat transaksi kasir atau penerimaan barang terjadi.
- [ ] Setiap perubahan data sensitif tercatat permanen di audit trail dan tidak dapat dihapus.
