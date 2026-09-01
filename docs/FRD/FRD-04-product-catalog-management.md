# FRD - Unified Multibranch POS Platform - Modul Product & Catalog Management

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Product & Catalog Management | PRD-04 (`docs/PRD/PRD-04-product-catalog-management.md`) | P0 / Must Have — Phase 1 Core POS & HQ (master produk, harga, katalog, availability); bundling & paket kombinasi = P1 | Draft |

**Sumber BRD:** BR-HQ-05, BR-INV-01, BR-INV-02, BR-INV-03, BR-INV-04, BR-RTL-01, BR-RTL-02, BR-RTL-03, BR-RTL-04, BR-FNB-08, BR-FNB-09, BR-FNB-10, BRU-02, PB-02, OBJ-02, OBJ-03, OBJ-04, BR-OPS-01, BR-HQ-12.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk master produk & katalog terpusat — product master, category management, retail product identification (SKU/barcode), product variant, pricing & effective period, pajak & service charge, catalog management, catalog distribution ke kelompok outlet, product availability per outlet & sales channel, serta F&B modifier/add-on dan menu scheduling.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-PRD-01 | Product List | Product List, Product Status | HQ / Product Admin, Outlet Manager | Web |
| SC-PRD-02 | Create / Edit Product | Create Product, Edit Product, Product Detail, SKU/Barcode, Category/Brand/Unit | HQ / Product Admin | Web |
| SC-PRD-03 | Category Management | Category Management | HQ / Product Admin | Web |
| SC-PRD-04 | Product Variant | Product Variant, Variant Price | HQ / Product Admin | Web |
| SC-PRD-05 | Price Management | Price Management, Price Effective Period | HQ / Product Admin | Web |
| SC-PRD-06 | Tax & Service Charge Config | Tax & Service Charge Assignment | HQ / Product Admin | Web |
| SC-PRD-07 | Catalog Management | Catalog Management | HQ / Product Admin | Web |
| SC-PRD-08 | Catalog Distribution | Catalog Distribution, Target Outlet Group, Distribution Status | HQ / Central Administrator | Web |
| SC-PRD-09 | Product Availability | Product Availability, Sales Channel Availability, F&B Menu Scheduling | HQ / Regional / Outlet Manager | Web |
| SC-PRD-10 | F&B Modifier / Add-on | Modifier, Add-on, Price Impact | HQ / Product Admin | Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-PRD-01 | Sistem harus membatasi pengelolaan product, category, catalog, price, dan distribution hanya untuk user dengan permission sesuai organization & outlet scope. | Must | PRD-03, BR-OPS-01, BR-HQ-12 | BRU-12 | User tanpa permission tidak dapat mengelola master. |
| FR-PRD-02 | Sistem harus mengelola master produk secara terpusat (create, view, update, status, informasi dasar, relasi kategori/brand/satuan). | Must | PRD-04 Product Master | BR-INV-01 | Product terhubung dengan kategori; status aktif/tidak aktif. |
| FR-PRD-03 | Sistem harus mengelola kategori secara terpusat (create, view, update, status) dan menghubungkannya dengan product. | Must | PRD-04 Category Management | BR-INV-01, BR-RTL-02 | Category valid; enum status final TBD. |
| FR-PRD-04 | Sistem harus memastikan SKU dan barcode produk retail unik dan dapat digunakan untuk identifikasi. | Must | PRD-04 Retail Identification | BR-RTL-01 | SKU & barcode unik; duplikasi ditolak. |
| FR-PRD-05 | Sistem harus mengklasifikasikan produk berdasarkan kategori, brand, dan satuan. | Must | PRD-04 Classification | BR-RTL-02 | Product memiliki kategori; brand & satuan sesuai kebutuhan. |
| FR-PRD-06 | Sistem harus mendukung product variant dengan harga tersendiri sebagai item terkecil yang dijual (konteks retail). | Must | PRD-04 Variant | BR-RTL-03 | Variant dapat dibuat, diberi harga, & diidentifikasi. |
| FR-PRD-07 | Sistem harus menetapkan harga (product/variant) beserta periode berlaku (effective from/to); harga aktif mengikuti periode & scope. | Must | PRD-04 Pricing | BR-INV-02, BRU-02 | Harga historis tidak mengubah nilai transaksi lama. |
| FR-PRD-08 | Sistem harus menetapkan pajak dan service charge pada tingkat product atau category yang digunakan dalam perhitungan transaksi. | Must | PRD-04 Tax & Service Charge | BR-INV-03 | Konfigurasi pajak per wilayah/outlet sesuai kebijakan. |
| FR-PRD-09 | Sistem harus membentuk katalog dari product yang aktif dan menentukan product yang tersedia pada outlet & kanal penjualan. | Must | PRD-04 Catalog Management | BR-INV-04, BR-HQ-05 | Katalog berbasis product aktif. |
| FR-PRD-10 | Sistem harus mendistribusikan katalog produk dan struktur harga kepada kelompok outlet yang dipilih beserta status distribusi. | Must | PRD-04 Catalog Distribution | BR-HQ-05 | Target outlet/outlet group dipilih; status distribusi terlihat. |
| FR-PRD-11 | Sistem harus mengatur product availability per outlet dan per sales channel, termasuk availability berdasarkan periode/jadwal. | Must | PRD-04 Product Availability | BR-INV-04, BR-FNB-10 | Availability dapat berbeda per outlet/channel; dapat dijadwalkan. |
| FR-PRD-12 | Sistem harus memastikan POS hanya menampilkan product yang tersedia untuk konteks outlet dan channel. | Must | PRD-04 Availability Enforcement | BR-INV-04 | Product unavailable tidak ditawarkan pada konteks tersebut. |
| FR-PRD-13 | Sistem harus mendukung F&B menu dengan modifier dan add-on beserta dampak harga (price impact). | Must | PRD-04 F&B Modifier | BR-FNB-08 | Modifier/add-on aktif dapat dipilih pada menu sesuai availability. |
| FR-PRD-14 | Sistem harus mendukung bundel dan paket kombinasi. | Should | PRD-04 Bundling | BR-FNB-09 | Implementasi setelah kebutuhan Must terpenuhi. |
| FR-PRD-15 | Sistem harus mempertahankan nilai transaksi yang sudah terjadi ketika master product/price diubah. | Must | PRD-04 Historical Integrity | BRU-02 | Perubahan master tidak melakukan rewrite terhadap transaksi final. |

---

## 3. Detail Layar

### SC-PRD-02 — Create / Edit Product

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Product Name | Text | Nama produk | Ya |
| Category | Reference | Mengacu category tersedia | Ya |
| Brand | Reference | Mengacu brand (relevan retail) | Kondisional |
| Unit | Reference | Mengacu satuan | Ya |
| SKU | Text | Unik untuk retail | Kondisional |
| Barcode | Text | Unik untuk retail | Kondisional |
| Tax | Reference | Bila ditetapkan per product | Kondisional |
| Service Charge | Reference | Bila ditetapkan per product | Kondisional |
| Status | Enum | Active / Inactive; enum final TBD | Ya |

### SC-PRD-05 — Price Management

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Product / Variant | Reference | Target yang diberi harga valid | Ya |
| Price | Currency | Nilai valid; mata uang mengikuti konfigurasi | Ya |
| Effective From | Datetime | Awal berlaku | Ya |
| Effective To | Datetime | Akhir berlaku (opsional mengikuti policy) | Tidak |
| Outlet Scope | Reference | Target bila harga didistribusikan terbatas | Kondisional |

### SC-PRD-08 — Catalog Distribution

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Catalog | Reference | Katalog yang didistribusikan | Ya |
| Target Outlet / Outlet Group | Reference | Dari PRD-02 (BR-HQ-05) | Ya |
| Struktur Harga | Reference | Struktur harga yang ikut didistribusikan | Ya |
| Distribution Status | Status | Draft / Distributed; status terlihat | Ya |

### SC-PRD-09 — Product Availability

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Product | Reference | Product yang diatur | Ya |
| Outlet | Reference | Target outlet | Ya |
| Sales Channel | Reference | Kanal penjualan | Ya |
| Available From / To | Datetime | Mendukung scheduling | Kondisional |
| Status | Enum | Available / Unavailable | Ya |

### SC-PRD-10 — F&B Modifier / Add-on

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Menu / Product | Reference | Product pemilik modifier/add-on | Ya |
| Name | Text | Nama pilihan/tambahan | Ya |
| Price Impact | Currency | Dampak harga direpresentasikan | Ya |
| Status | Enum | Active / Inactive | Ya |

---

## 4. Aturan Bisnis & Perhitungan

- **Master terpusat (BR-INV-01, OBJ-02):** master produk & kategori dikelola HQ secara terpusat; mendukung centralized governance, local execution.
- **Identifikasi retail (BR-RTL-01, BR-RTL-02, BR-RTL-03):** SKU/barcode unik; klasifikasi kategori/brand/satuan; varian dengan harga tersendiri; stok dicatat pada item terkecil yang dijual (BR-RTL-04 → PRD-09).
- **Pricing (BR-INV-02, BRU-02):** harga memiliki periode berlaku; perubahan master tidak mengubah nilai transaksi historis.
- **Tax & service charge (BR-INV-03):** ditetapkan per product/category; konfigurasi pajak wilayah/outlet mengikuti kebijakan; perhitungan akuntansi & rekonsiliasi pajak bukan tanggung jawab modul ini.
- **Katalog & distribusi (BR-HQ-05):** HQ mendistribusikan katalog produk & struktur harga ke kelompok outlet terpilih (target dari PRD-02).
- **Availability (BR-INV-04, BR-FNB-10):** product available/unavailable per outlet & channel; dapat dijadwalkan; POS hanya menampilkan product tersedia.
- **F&B (BR-FNB-08, BR-FNB-09):** modifier/add-on dengan dampak harga; bundling/paket kombinasi = Should.
- Detail teknis: daftar field produk lengkap, enum status final, skema PostgreSQL, endpoint Laravel, component Next.js, algoritma generate barcode, caching, indexing → SRS/FRD, API Contract, Data Model, Solution Architecture.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Product Created | Toast | "Produk berhasil dibuat." |
| Product Updated | Toast | "Produk berhasil diperbarui." |
| Category Created | Toast | "Kategori berhasil dibuat." |
| Price Created | Toast | "Harga berhasil disimpan." |
| Price Scheduled | Toast | "Harga berhasil dijadwalkan." |
| Catalog Distributed | Success | "Katalog berhasil didistribusikan ke outlet yang dipilih." |
| Availability Updated | Success | "Ketersediaan produk berhasil diperbarui." |
| Modifier Created | Toast | "Modifier berhasil ditambahkan." |
| Add-on Created | Toast | "Add-on berhasil ditambahkan." |
| Duplicate SKU | Validation | "SKU sudah digunakan. Gunakan SKU lain." |
| Duplicate Barcode | Validation | "Barcode sudah digunakan. Gunakan barcode lain." |
| Invalid Price Period | Validation | "Periode harga tidak valid." |
| Product Unavailable | Info | "Produk tidak tersedia pada outlet atau kanal penjualan ini." |
| Distribution Restricted | Error | "Katalog tidak dapat didistribusikan ke target yang dipilih." |
| Validation Error | Validation | "Periksa kembali data produk yang Anda masukkan." |
| Empty Product | Empty | "Belum ada produk." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-PRD-01 | User tanpa permission tidak dapat mengelola master produk/katalog. |
| FR-PRD-02 | Product dapat dibuat/diperbarui & dikelola statusnya secara terpusat. |
| FR-PRD-03 | Category dapat dikelola & dihubungkan ke product. |
| FR-PRD-04 | SKU & barcode unik dan dapat digunakan untuk identifikasi. |
| FR-PRD-05 | Product memiliki klasifikasi kategori/brand/satuan. |
| FR-PRD-06 | Variant dibuat & memiliki harga tersendiri; dapat diidentifikasi sebagai item jual. |
| FR-PRD-07 | Harga dibuat dengan effective period; harga aktif mengikuti periode & scope. |
| FR-PRD-08 | Pajak & service charge dapat dikaitkan pada product/category. |
| FR-PRD-09 | Katalog terbentuk dari product aktif. |
| FR-PRD-10 | Katalog & struktur harga dapat didistribusikan ke outlet group terpilih dengan status. |
| FR-PRD-11 | Availability dapat ditentukan per outlet & channel serta dijadwalkan. |
| FR-PRD-12 | Product unavailable tidak ditampilkan pada konteks outlet/channel terkait. |
| FR-PRD-13 | Modifier/add-on dibuat dengan price impact & tersedia pada menu. |
| FR-PRD-14 | Bundel/paket kombinasi dapat dikonfigurasi (Should). |
| FR-PRD-15 | Perubahan master product/price tidak mengubah nilai transaksi historis. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-PRD-01 | PRD-04 Dependency (PRD-03) | BR-OPS-01, BR-HQ-12, BRU-12 |
| FR-PRD-02 | PRD-04 Product Master Management | BR-INV-01 |
| FR-PRD-03 | PRD-04 Category Management | BR-INV-01, BR-RTL-02 |
| FR-PRD-04 | PRD-04 Retail Product Identification | BR-RTL-01 |
| FR-PRD-05 | PRD-04 Classification | BR-RTL-02 |
| FR-PRD-06 | PRD-04 Product Variant Management | BR-RTL-03 |
| FR-PRD-07 | PRD-04 Pricing Management | BR-INV-02, BRU-02 |
| FR-PRD-08 | PRD-04 Tax & Service Charge | BR-INV-03 |
| FR-PRD-09 | PRD-04 Catalog Management | BR-INV-04, BR-HQ-05 |
| FR-PRD-10 | PRD-04 Catalog Distribution | BR-HQ-05 |
| FR-PRD-11 | PRD-04 Product Availability | BR-INV-04, BR-FNB-10 |
| FR-PRD-12 | PRD-04 Availability Enforcement | BR-INV-04 |
| FR-PRD-13 | PRD-04 F&B Menu Management | BR-FNB-08 |
| FR-PRD-14 | PRD-04 Bundling | BR-FNB-09 |
| FR-PRD-15 | PRD-04 Historical Integrity | BRU-02 |

---

## 8. Batas & Out of Scope

- Transaksi penjualan/checkout — PRD-06; perhitungan stok (on-hand, reserved, committed, in-transit, damaged) & stock adjustment/opname/waste/transfer/replenishment — PRD-09.
- Recipe & bahan baku, KDS & routing preparation — PRD-13.
- Promotion, voucher, discount — PRD-11; customer profile & loyalty — PRD-05/PRD-12; supplier & purchasing — PRD-14; settlement & accounting reconciliation — PRD-15.
- Organization/brand/region/outlet/warehouse master — PRD-02; user/role/permission — PRD-03; approval workflow — PRD-16.
- Detail teknis: daftar field produk lengkap, enum status final, schema PostgreSQL, endpoint Laravel, component Next.js, barcode generation algorithm, caching strategy, database indexing, deployment architecture → SRS/FRD, API Contract, Data Model, Solution Architecture.

*Dokumen ini adalah turunan fungsional dari PRD-04; detail teknis ditentukan pada SRS/Technical Design.*