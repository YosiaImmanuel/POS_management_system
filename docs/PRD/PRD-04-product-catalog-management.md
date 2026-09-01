# PRD - Unified Multibranch POS Platform - Modul Product & Catalog Management

# [PRD-004] - Product & Catalog Management

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Product & Catalog Management | HQ / Central Administrator, Product / Catalog Administrator, Regional Manager, Outlet Manager, Business Owner / Franchise Owner | Web | P0 / Must Have — Phase 1 Core POS & HQ | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner |
| Approver | Project Manager |
| Contributor | Business Analyst, UI/UX Designer, Frontend Developer, Backend Developer, QA Engineer |
| Informed | Stakeholder, Head of Operations, Finance, Regional / Outlet Manager |

---

# Background Context

Product & Catalog Management merupakan modul untuk mengelola master produk dan kategori secara terpusat serta menyediakan katalog dan struktur harga yang dapat digunakan oleh outlet.

BRD menetapkan bahwa HQ harus dapat mengelola **master produk dan kategori secara terpusat**, menetapkan harga beserta periode berlakunya, menetapkan pajak dan service charge pada tingkat produk atau kategori, serta mengatur ketersediaan produk berdasarkan outlet dan kanal penjualan.

**Referensi BRD: BR-INV-01, BR-INV-02, BR-INV-03, BR-INV-04.**

BRD juga menetapkan bahwa HQ dapat mendistribusikan **katalog produk dan struktur harga** kepada kelompok outlet yang dipilih. Hal ini mendukung prinsip centralized governance, local execution yang menjadi dasar pengelolaan multicabang.

**Referensi BRD: BR-HQ-05, OBJ-02.**

Untuk konteks retail, BRD menetapkan bahwa produk harus memiliki SKU dan barcode yang unik, dapat diklasifikasikan berdasarkan kategori, brand, dan satuan, serta mendukung varian dengan harga tersendiri.

**Referensi BRD: BR-RTL-01, BR-RTL-02, BR-RTL-03.**

Untuk konteks F&B, BRD menetapkan bahwa menu harus mendukung modifier dan add-on beserta dampaknya terhadap harga. Bundel dan paket kombinasi merupakan kebutuhan Should, sedangkan penjadwalan serta pembatasan ketersediaan menu per kanal merupakan kebutuhan Must.

**Referensi BRD: BR-FNB-08, BR-FNB-09, BR-FNB-10.**

Modul ini menjadi fondasi bagi POS, inventory, promotion, purchasing, reporting, dan operasional F&B/retail yang menggunakan data produk.

---

# Problem Definition

## Apa problem / job yang dituju?

Pengelolaan produk, kategori, harga, dan ketersediaan secara manual per outlet dapat menyebabkan standar katalog dan harga berbeda antarunit.

BRD mengidentifikasi kondisi di mana **harga, menu, promo, pajak, dan konfigurasi diubah manual per outlet**, sehingga standar brand tidak konsisten dan risiko human error meningkat.

**Referensi BRD: PB-02.**

Target sistem adalah menyediakan master produk dan katalog yang dikelola secara terpusat serta dapat didistribusikan ke outlet sesuai governance yang ditetapkan.

**Referensi BRD: BR-INV-01, BR-INV-02, BR-HQ-05, OBJ-02.**

## Siapa yang menghadapi problem ini & seberapa penting?

- HQ / Central Administrator.
- Product / Catalog Administrator.
- Regional Manager.
- Outlet Manager.
- Business Owner / Franchise Owner.
- Tim operasional outlet yang menggunakan katalog pada transaksi.

Modul ini merupakan **P0 / Must Have** karena BRD memasukkan katalog sebagai bagian dari cakupan Phase 1 Core POS & HQ dan menyebut katalog sebagai kebutuhan untuk go-live transaksi.

**Referensi BRD: Prioritas P0 dan Phase 1 Core POS & HQ.**

## Bagaimana mereka menyelesaikannya hari ini?

BRD menggambarkan kondisi bisnis di mana harga dan menu dapat diubah manual per outlet. Kondisi tersebut menyebabkan standar brand tidak konsisten dan meningkatkan human error.

**Referensi BRD: PB-02.**

Target sistem adalah governance terpusat sehingga master produk, kategori, katalog, dan harga dapat dikelola secara terkontrol.

---

# Jobs To Be Done

- Sebagai HQ, saya ingin mengelola master produk dan kategori secara terpusat agar katalog seluruh outlet memiliki standar yang konsisten.
  - **Referensi BRD: BR-INV-01.**

- Sebagai HQ, saya ingin menetapkan harga beserta periode berlakunya agar perubahan harga dapat dikendalikan.
  - **Referensi BRD: BR-INV-02.**

- Sebagai HQ, saya ingin menetapkan pajak dan service charge pada produk atau kategori agar perhitungan transaksi mengikuti konfigurasi bisnis.
  - **Referensi BRD: BR-INV-03.**

- Sebagai HQ, saya ingin mengatur ketersediaan produk per outlet dan kanal penjualan agar produk hanya dapat dijual pada lokasi dan kanal yang diizinkan.
  - **Referensi BRD: BR-INV-04.**

- Sebagai HQ, saya ingin mendistribusikan katalog produk dan struktur harga kepada kelompok outlet yang dipilih agar standar pusat dapat diterapkan.
  - **Referensi BRD: BR-HQ-05.**

- Sebagai pengguna retail, saya ingin produk memiliki SKU dan barcode unik agar produk dapat diidentifikasi secara akurat.
  - **Referensi BRD: BR-RTL-01.**

- Sebagai pengguna retail, saya ingin mengelompokkan produk berdasarkan kategori, brand, dan satuan agar katalog mudah dikelola.
  - **Referensi BRD: BR-RTL-02.**

- Sebagai pengguna retail, saya ingin produk memiliki varian dengan harga tersendiri agar setiap item yang dijual dapat direpresentasikan dengan benar.
  - **Referensi BRD: BR-RTL-03.**

- Sebagai pengguna F&B, saya ingin menu mendukung modifier dan add-on beserta dampak harganya agar pelanggan dapat memilih variasi produk.
  - **Referensi BRD: BR-FNB-08.**

- Sebagai bisnis, saya ingin menu dapat dijadwalkan dan dibatasi ketersediaannya per kanal penjualan agar katalog mengikuti kondisi operasional.
  - **Referensi BRD: BR-FNB-10.**

---

# Scope of Work

## 1. Product Master Management

- Create product.
- View product.
- Update product.
- Mengelola status product.
- Mengelola informasi dasar product.
- Menghubungkan product dengan kategori.
- Menghubungkan product dengan brand.
- Menghubungkan product dengan satuan.
- Mendukung identifier retail seperti SKU dan barcode.

**Referensi BRD: BR-INV-01, BR-RTL-01, BR-RTL-02.**

### Catatan

BRD tidak menetapkan daftar field produk secara lengkap. Karena itu, field teknis tambahan tidak dianggap sebagai requirement BRD dan akan dikonfirmasi pada SRS/FRD.

---

## 2. Category Management

- Create category.
- View category.
- Update category.
- Mengelola status category.
- Menghubungkan product dengan category.

**Referensi BRD: BR-INV-01, BR-RTL-02.**

---

## 3. Retail Product Identification

Untuk produk retail:

- SKU harus unik.
- Barcode harus unik.
- Product dapat diklasifikasikan berdasarkan category.
- Product dapat diklasifikasikan berdasarkan brand.
- Product memiliki satuan.
- Product dapat memiliki variant.
- Setiap variant dapat memiliki harga tersendiri.

**Referensi BRD: BR-RTL-01, BR-RTL-02, BR-RTL-03.**

---

## 4. Product Variant Management

- Create variant.
- View variant.
- Update variant.
- Mengelola identifier variant sesuai kebutuhan produk.
- Menetapkan harga variant.
- Menggunakan variant sebagai item terkecil yang dijual untuk konteks retail.

**Referensi BRD: BR-RTL-03, BR-RTL-04.**

Catatan: BRD menetapkan kebutuhan variant dan harga tersendiri, tetapi tidak menetapkan model variant seperti ukuran/warna/atribut secara teknis.

---

## 5. Pricing Management

- Create price.
- View price.
- Update price.
- Menetapkan harga produk.
- Menetapkan harga variant bila berlaku.
- Menetapkan periode berlaku harga.
- Menyediakan riwayat/periode harga agar perubahan tidak mengubah nilai transaksi yang telah terjadi.

**Referensi BRD: BR-INV-02, BRU-02.**

### Prinsip

Perubahan master data tidak boleh mengubah nilai transaksi yang sudah terjadi.

**Referensi BRD: BRU-02.**

---

## 6. Product / Category Tax & Service Charge

- Menetapkan pajak pada tingkat product atau category.
- Menetapkan service charge pada tingkat product atau category.
- Menyediakan konfigurasi yang dapat digunakan dalam proses transaksi.
- Mendukung kebutuhan konfigurasi pajak berdasarkan wilayah/outlet sesuai kebijakan bisnis.

**Referensi BRD: BR-INV-03.**

Catatan: Perhitungan akuntansi dan rekonsiliasi pajak bukan tanggung jawab utama modul ini.

---

## 7. Catalog Management

- Membentuk katalog berdasarkan product yang aktif.
- Mengatur product yang tersedia pada outlet.
- Mengatur product yang tersedia pada kanal penjualan.
- Menentukan target outlet untuk distribusi katalog.
- Menentukan target kelompok outlet untuk distribusi katalog.
- Menentukan struktur harga yang didistribusikan.

**Referensi BRD: BR-INV-04, BR-HQ-05.**

---

## 8. Catalog Distribution

HQ dapat:

- Memilih katalog yang akan didistribusikan.
- Memilih kelompok outlet penerima.
- Mendistribusikan katalog produk.
- Mendistribusikan struktur harga.
- Melihat status distribusi.

**Referensi BRD: BR-HQ-05.**

### Hubungan dengan PRD-02

PRD-02 menyediakan struktur outlet dan kelompok outlet yang menjadi target distribusi katalog.

**Referensi BRD: BR-HQ-05.**

---

## 9. Product Availability

- Mengatur product available / unavailable.
- Mengatur availability per outlet.
- Mengatur availability per sales channel.
- Mengatur availability berdasarkan periode jika diperlukan oleh konfigurasi katalog.
- Memastikan POS hanya menampilkan product yang tersedia untuk konteks outlet dan channel.

**Referensi BRD: BR-INV-04, BR-FNB-10.**

---

## 10. F&B Menu Management

Untuk konteks F&B:

- Mengelola menu sebagai representasi product yang dijual.
- Menambahkan modifier.
- Menambahkan add-on.
- Menetapkan dampak harga modifier/add-on.
- Mengatur availability menu per channel.
- Mengatur jadwal ketersediaan menu.

**Referensi BRD: BR-FNB-08, BR-FNB-10.**

### Modifier

Modifier merupakan pilihan atau tambahan pada product, misalnya ukuran, topping, atau tingkat gula.

**Referensi istilah BRD: Modifier.**

---

## 11. Bundling & Combination Package

- Mendukung konsep bundel / paket kombinasi.

**Prioritas: Should.**

**Referensi BRD: BR-FNB-09.**

Karena requirement ini berstatus Should, implementasinya dapat diprioritaskan setelah kebutuhan Must pada katalog, product, pricing, availability, dan modifier/add-on terpenuhi.

---

# Out of Scope

- Transaksi penjualan / checkout.
  - Dibahas pada **PRD-06 POS & Order Management**.

- Perhitungan stok on-hand, reserved, committed, in-transit, damaged.
  - Dibahas pada **PRD-09 Inventory Management**.
  - BRD-INV-05 merupakan requirement inventory.

- Stock adjustment, opname, waste, transfer, dan replenishment.
  - Dibahas pada **PRD-09 Inventory Management**.

- Recipe dan bahan baku.
  - Dibahas pada **PRD-13 F&B Operations**.

- KDS dan routing preparation.
  - Dibahas pada **PRD-13 F&B Operations**.
  - BRD-FNB-06 menetapkan routing pesanan ke stasiun yang sesuai.

- Promotion, voucher, dan discount.
  - Dibahas pada **PRD-11 Promotion & Discount**.

- Customer profile dan loyalty.
  - Dibahas pada **PRD-05 Customer Management** dan **PRD-12 Loyalty Management**.

- Supplier dan purchasing.
  - Dibahas pada **PRD-14 Purchasing & Supplier**.

- Settlement dan accounting reconciliation.
  - Dibahas pada **PRD-15 Finance & Reconciliation**.

- Organization, brand, region, outlet, dan warehouse master.
  - Dibahas pada **PRD-02 Organization & Outlet Management**.

- User, role, permission, dan access scope.
  - Dibahas pada **PRD-03 User, Role & Permission**.

- Approval workflow.
  - Dibahas pada **PRD-16 Approval & Audit**.

---

# Spesifikasi Field

## Product

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Product Name | Text | Nama product | Ya | Detail panjang belum ditentukan BRD | BR-INV-01 |
| Category | Reference | Mengacu category yang tersedia | Ya | Product harus dapat diklasifikasikan | BR-INV-01, BR-RTL-02 |
| Brand | Reference | Mengacu brand yang tersedia | Kondisional | Relevan untuk konteks retail | BR-RTL-02 |
| Unit | Reference | Mengacu satuan yang tersedia | Ya | Relevan untuk klasifikasi product | BR-RTL-02 |
| SKU | Text | Harus unik untuk product retail | Kondisional | Wajib untuk konteks retail | BR-RTL-01 |
| Barcode | Text | Harus unik untuk product retail | Kondisional | Wajib untuk konteks retail | BR-RTL-01 |
| Status | State | Product aktif/tidak aktif | Ya | Enum final TBD | BR-INV-01 |
| Tax | Reference | Dapat ditetapkan pada product | Kondisional | Mengikuti konfigurasi bisnis | BR-INV-03 |
| Service Charge | Reference | Dapat ditetapkan pada product | Kondisional | Mengikuti konfigurasi bisnis | BR-INV-03 |

---

## Category

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Category Name | Text | Nama category | Ya | Detail format TBD | BR-INV-01 |
| Brand | Reference | Brand terkait bila digunakan | Kondisional | Relevan untuk klasifikasi retail | BR-RTL-02 |
| Unit | Reference | Satuan yang terkait bila digunakan | Kondisional | Relevan untuk klasifikasi retail | BR-RTL-02 |
| Status | State | Active / Inactive | Ya | Enum final TBD | BR-INV-01 |

---

## Product Variant

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Product | Reference | Harus mengacu product induk | Ya | Variant merupakan bagian dari product | BR-RTL-03 |
| Variant Name | Text | Nama variant | Ya | Format final TBD | BR-RTL-03 |
| SKU | Text | Unik bila variant menjadi item jual | Kondisional | Detail identifier TBD | BR-RTL-01, BR-RTL-03 |
| Barcode | Text | Unik bila digunakan | Kondisional | Detail identifier TBD | BR-RTL-01 |
| Price | Currency | Memiliki harga tersendiri bila dijual sebagai variant | Ya | Harga mengikuti periode berlaku | BR-RTL-03, BR-INV-02 |
| Status | State | Active / Inactive | Ya | Enum final TBD | BR-RTL-03 |

---

## Price

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Product / Variant | Reference | Mengacu item yang diberi harga | Ya | Salah satu target harus valid | BR-INV-02 |
| Price | Currency | Nilai harga harus valid | Ya | Mata uang mengikuti konfigurasi sistem | BR-INV-02 |
| Effective From | Date / DateTime | Menentukan awal berlaku | Ya | Bagian dari periode harga | BR-INV-02 |
| Effective To | Date / DateTime | Menentukan akhir berlaku | Tidak | Jika tidak ada akhir, mengikuti policy | BR-INV-02 |
| Outlet Scope | Reference | Target outlet bila harga didistribusikan terbatas | Kondisional | Mengikuti governance pusat | BR-HQ-05 |
| Status | State | Active / Inactive | Ya | Enum final TBD | BR-INV-02 |

---

## Product Availability

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Product | Reference | Product yang diatur availability | Ya | Harus valid | BR-INV-04 |
| Outlet | Reference | Outlet target | Ya | Availability dapat berbeda per outlet | BR-INV-04 |
| Sales Channel | Reference | Kanal penjualan | Ya | Availability dapat berbeda per channel | BR-INV-04 |
| Available From | Date / Time | Awal availability | Kondisional | Mendukung scheduling | BR-FNB-10 |
| Available To | Date / Time | Akhir availability | Kondisional | Mendukung scheduling | BR-FNB-10 |
| Status | State | Available / Unavailable | Ya | Enum final TBD | BR-INV-04 |

---

## Modifier / Add-on

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Menu / Product | Reference | Product yang memiliki modifier/add-on | Ya | Harus mengacu product/menu valid | BR-FNB-08 |
| Name | Text | Nama pilihan/tambahan | Ya | Detail format TBD | BR-FNB-08 |
| Price Impact | Currency | Dampak harga harus dapat direpresentasikan | Ya | Dapat berupa tambahan harga | BR-FNB-08 |
| Status | State | Active / Inactive | Ya | Enum final TBD | BR-FNB-08 |

### Catatan

BRD tidak menentukan struktur field modifier secara rinci. Field di atas merupakan turunan minimum agar requirement BR-FNB-08 dapat direalisasikan dan perlu dikonfirmasi pada SRS/FRD.

---

# State Product & Catalog

| Komponen / State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Product Active | Product aktif | Dapat digunakan dalam katalog jika tersedia pada outlet/channel | Manage | BR-INV-01 |
| Product Inactive | Product tidak aktif | Tidak digunakan untuk penjualan baru | Activate | BR-INV-01 |
| Price Scheduled | Harga memiliki periode berlaku mendatang | Harga belum menjadi harga aktif sampai periode dimulai | View / Update | BR-INV-02 |
| Price Active | Harga sedang berlaku | Harga digunakan sesuai scope | View | BR-INV-02 |
| Price Expired | Periode harga berakhir | Harga tidak lagi digunakan sebagai harga aktif | Create New Price | BR-INV-02 |
| Available | Product tersedia pada outlet/channel | Product dapat muncul untuk transaksi | Disable | BR-INV-04 |
| Unavailable | Product tidak tersedia | Product tidak dapat dijual pada konteks tersebut | Enable | BR-INV-04 |
| Catalog Draft | Katalog sedang dikonfigurasi | Belum didistribusikan | Edit / Publish | BR-HQ-05 |
| Catalog Distributed | Katalog telah didistribusikan | Outlet target menerima katalog | View / Update | BR-HQ-05 |
| Modifier Active | Modifier/add-on tersedia | Dapat dipilih pada menu | Disable | BR-FNB-08 |
| Modifier Inactive | Modifier/add-on tidak tersedia | Tidak ditawarkan | Enable | BR-FNB-08 |

---

# Forecasted Impact Metrics

- Master product dan category dapat dikelola secara terpusat.
  - **Referensi BRD: BR-INV-01.**

- Harga memiliki periode berlaku yang jelas.
  - **Referensi BRD: BR-INV-02.**

- Product availability dapat dikontrol berdasarkan outlet dan sales channel.
  - **Referensi BRD: BR-INV-04.**

- Katalog dan struktur harga dapat didistribusikan kepada kelompok outlet.
  - **Referensi BRD: BR-HQ-05.**

- Product retail memiliki identifikasi SKU dan barcode yang unik.
  - **Referensi BRD: BR-RTL-01.**

- Menu F&B mendukung modifier dan add-on beserta dampak harga.
  - **Referensi BRD: BR-FNB-08.**

- Perubahan master product/price tidak mengubah nilai transaksi yang sudah terjadi.
  - **Referensi BRD: BRU-02.**

Catatan: BRD tidak memberikan seluruh target numerik khusus untuk modul Product & Catalog Management. Karena itu PRD ini tidak membuat target performa baru yang tidak didukung BRD.

---

# User Flow

### Alur Create Product

1. Administrator membuka Product Management.
2. Administrator memilih Create Product.
3. Administrator memasukkan informasi product.
4. Administrator menentukan category.
5. Untuk retail, administrator mengisi SKU/barcode dan informasi klasifikasi yang diperlukan.
6. Sistem melakukan validasi identifier.
7. Administrator menyimpan product.
8. Product tersedia untuk dikonfigurasi pada catalog.

**Referensi BRD: BR-INV-01, BR-RTL-01, BR-RTL-02.**

Flow:

```text
Product Management
      ↓
Create Product
      ↓
Input Product
      ↓
Assign Category / Brand / Unit
      ↓
Validate
      ↓
Save Product
      ↓
Product Ready for Catalog
```

---

### Alur Set Price

1. Administrator memilih product/variant.
2. Administrator membuka Price Management.
3. Administrator memasukkan harga.
4. Administrator menentukan periode berlaku.
5. Administrator menentukan scope bila diperlukan.
6. Sistem melakukan validasi periode.
7. Sistem menyimpan price.
8. Harga digunakan sesuai periode dan scope.

**Referensi BRD: BR-INV-02, BRU-02.**

Flow:

```text
Product / Variant
      ↓
Price Management
      ↓
Input Price
      ↓
Set Effective Period
      ↓
Validate
      ↓
Save
      ↓
Active Price According to Period
```

---

### Alur Distribusi Catalog

1. HQ memilih catalog.
2. HQ memilih product/struktur harga yang akan didistribusikan.
3. HQ memilih kelompok outlet.
4. Sistem menampilkan target distribusi.
5. HQ melakukan publish/distribute.
6. Sistem menerapkan katalog kepada outlet yang dipilih.
7. Status distribusi dapat dilihat.

**Referensi BRD: BR-HQ-05.**

Flow:

```text
HQ Catalog
    ↓
Select Catalog / Price
    ↓
Select Outlet Group
    ↓
Review Target
    ↓
Distribute
    ↓
Outlet Receives Catalog
```

---

### Alur Set Product Availability

1. Administrator memilih product.
2. Administrator memilih outlet.
3. Administrator memilih sales channel.
4. Administrator menentukan available/unavailable.
5. Jika diperlukan, administrator menentukan periode availability.
6. Sistem menyimpan konfigurasi.
7. POS/channel hanya menampilkan product sesuai availability.

**Referensi BRD: BR-INV-04, BR-FNB-10.**

Flow:

```text
Product
  ↓
Select Outlet
  ↓
Select Sales Channel
  ↓
Set Availability / Schedule
  ↓
Save
  ↓
Catalog Updated
```

---

### Alur F&B Modifier / Add-on

1. Administrator memilih menu/product.
2. Administrator memilih Add Modifier / Add-on.
3. Administrator memasukkan nama pilihan.
4. Administrator menentukan dampak harga.
5. Sistem menyimpan modifier.
6. Modifier tersedia pada menu sesuai availability.

**Referensi BRD: BR-FNB-08.**

Flow:

```text
Menu / Product
      ↓
Add Modifier / Add-on
      ↓
Set Price Impact
      ↓
Save
      ↓
Modifier Available
```

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

- Product List.
- Product Detail.
- Create Product.
- Edit Product.
- Category Management.
- Product Variant.
- SKU / Barcode Management.
- Price Management.
- Price Effective Period.
- Catalog Management.
- Catalog Distribution.
- Product Availability.
- Sales Channel Availability.
- F&B Modifier / Add-on.
- F&B Menu Scheduling.
- Empty State.
- Validation State.
- Success State.
- Error State.
- Distribution Status.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai HQ saya ingin mengelola master product dan category secara terpusat. | - Product dapat dibuat/diperbarui.<br>- Category dapat dikelola.<br>- Product dapat diklasifikasikan. | TBD | High — BR-INV-01 |
| Sebagai HQ saya ingin menetapkan harga beserta periode berlaku. | - Harga dapat dibuat.<br>- Effective period dapat ditentukan.<br>- Harga aktif mengikuti periode yang berlaku. | TBD | High — BR-INV-02 |
| Sebagai HQ saya ingin menetapkan pajak dan service charge pada product/category. | - Pajak dapat dikaitkan dengan product/category.<br>- Service charge dapat dikaitkan dengan product/category. | TBD | High — BR-INV-03 |
| Sebagai HQ saya ingin mengatur availability product per outlet dan channel. | - Availability dapat ditentukan per outlet.<br>- Availability dapat ditentukan per sales channel.<br>- Product yang unavailable tidak ditawarkan pada konteks tersebut. | TBD | High — BR-INV-04 |
| Sebagai HQ saya ingin mendistribusikan katalog dan struktur harga ke outlet terpilih. | - Target outlet dapat dipilih.<br>- Katalog dapat didistribusikan.<br>- Struktur harga ikut didistribusikan sesuai konfigurasi. | TBD | High — BR-HQ-05 |
| Sebagai retail user saya ingin SKU dan barcode unik. | - SKU unik.<br>- Barcode unik.<br>- Identifier dapat digunakan untuk identifikasi product. | TBD | High — BR-RTL-01 |
| Sebagai retail user saya ingin product diklasifikasikan berdasarkan category, brand, dan unit. | - Product memiliki category.<br>- Product dapat memiliki brand.<br>- Product memiliki unit sesuai kebutuhan. | TBD | High — BR-RTL-02 |
| Sebagai retail user saya ingin product memiliki variant dengan harga tersendiri. | - Variant dapat dibuat.<br>- Variant memiliki harga tersendiri.<br>- Variant dapat diidentifikasi sebagai item yang dijual. | TBD | High — BR-RTL-03 |
| Sebagai F&B user saya ingin menu mendukung modifier dan add-on beserta dampak harga. | - Modifier/add-on dapat dibuat.<br>- Price impact dapat ditentukan.<br>- Modifier tersedia pada menu sesuai konfigurasi. | TBD | High — BR-FNB-08 |
| Sebagai bisnis saya ingin menu dapat dijadwalkan dan dibatasi per channel. | - Availability dapat dijadwalkan.<br>- Availability dapat dibatasi berdasarkan channel. | TBD | High — BR-FNB-10 |
| Sebagai bisnis saya ingin perubahan master data tidak mengubah transaksi lama. | - Transaksi historis tetap mempertahankan nilai saat transaksi terjadi.<br>- Perubahan product/price tidak melakukan rewrite terhadap transaksi final. | TBD | High — BRU-02 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Product Created | "Produk berhasil dibuat." | Toast |
| Product Updated | "Produk berhasil diperbarui." | Toast |
| Category Created | "Kategori berhasil dibuat." | Toast |
| Price Created | "Harga berhasil disimpan." | Toast |
| Price Scheduled | "Harga berhasil dijadwalkan." | Toast |
| Catalog Distributed | "Katalog berhasil didistribusikan ke outlet yang dipilih." | Success |
| Availability Updated | "Ketersediaan produk berhasil diperbarui." | Success |
| Modifier Created | "Modifier berhasil ditambahkan." | Toast |
| Add-on Created | "Add-on berhasil ditambahkan." | Toast |
| Duplicate SKU | "SKU sudah digunakan. Gunakan SKU lain." | Validation |
| Duplicate Barcode | "Barcode sudah digunakan. Gunakan barcode lain." | Validation |
| Invalid Price Period | "Periode harga tidak valid." | Validation |
| Product Unavailable | "Produk tidak tersedia pada outlet atau kanal penjualan ini." | Info |
| Distribution Restricted | "Katalog tidak dapat didistribusikan ke target yang dipilih." | Error |
| Validation Error | "Periksa kembali data produk yang Anda masukkan." | Validation |
| Empty Product | "Belum ada produk." | Empty state |

---

# Dependency

## Dependency dari PRD-04

- **PRD-02 Organization & Outlet Management**
  - Menyediakan organization, brand, region, outlet, dan kelompok outlet yang menjadi konteks distribusi catalog.
  - **Referensi BRD: BR-HQ-01, BR-HQ-02, BR-HQ-05.**

- **PRD-03 User, Role & Permission**
  - Menentukan siapa yang memiliki permission untuk mengelola product, category, catalog, price, dan distribution.
  - **Referensi BRD: BR-OPS-01, BR-HQ-12.**

## Modul yang bergantung pada PRD-04

- **PRD-06 POS & Order Management**
  - Menggunakan product, price, availability, menu, modifier, dan catalog untuk proses transaksi.

- **PRD-09 Inventory Management**
  - Menggunakan master product/category dan item yang menjadi dasar pengelolaan stok.
  - **Referensi BRD: BR-INV-01 s.d. BR-INV-04.**

- **PRD-11 Promotion & Discount**
  - Menggunakan product/category sebagai target promotion.

- **PRD-13 F&B Operations**
  - Menggunakan menu, modifier, add-on, dan product untuk operasional F&B.

- **PRD-14 Purchasing & Supplier**
  - Menggunakan master product sebagai referensi item yang dibeli.

- **PRD-10 Reporting & Dashboard**
  - Menggunakan product/category untuk dimensi reporting.

- **PRD-15 Finance & Reconciliation**
  - Menggunakan product/price/tax configuration sebagai bagian dari konteks transaksi dan rekonsiliasi.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-HQ-05 | HQ dapat mendistribusikan katalog produk dan struktur harga ke kelompok outlet yang dipilih | Catalog Distribution, User Flow, Acceptance Criteria |
| BR-INV-01 | HQ dapat mengelola master produk dan kategori secara terpusat | Product Master, Category, User Stories |
| BR-INV-02 | HQ dapat menetapkan harga beserta periode berlakunya | Pricing Management, State, User Flow |
| BR-INV-03 | HQ dapat menetapkan pajak dan service charge pada tingkat produk atau kategori | Tax & Service Charge |
| BR-INV-04 | HQ dapat mengatur ketersediaan produk per outlet dan kanal penjualan | Product Availability |
| BR-RTL-01 | Produk retail harus memiliki SKU dan barcode yang unik | Retail Product Identification, Field, Acceptance |
| BR-RTL-02 | Produk retail diklasifikasikan berdasarkan kategori, brand, dan satuan | Product Master, Category, Field |
| BR-RTL-03 | Produk retail mendukung variant dengan harga tersendiri | Product Variant, Pricing |
| BR-RTL-04 | Stok dicatat pada tingkat item terkecil yang dijual | Dependency / PRD-09; tidak diimplementasikan sebagai inventory pada PRD-04 |
| BR-FNB-08 | Menu mendukung modifier dan add-on beserta dampak harga | F&B Menu Management |
| BR-FNB-09 | Menu mendukung bundel dan paket kombinasi | Bundling — Should |
| BR-FNB-10 | Menu dapat dijadwalkan dan dibatasi ketersediaannya per kanal penjualan | Product Availability / F&B Menu Scheduling |
| BRU-02 | Perubahan master data tidak boleh mengubah nilai transaksi yang telah terjadi | Pricing Principle, Acceptance Criteria |
| PB-02 | Harga, menu, promo, pajak, dan konfigurasi yang diubah manual per outlet menyebabkan standar brand tidak konsisten | Background, Problem Definition |
| OBJ-02 | Menjaga standardisasi pusat dan fleksibilitas lokal yang terkontrol | Background, Priority, Catalog Distribution |
| OBJ-04 | Meningkatkan kecepatan checkout dan akurasi pemenuhan pesanan | Product/catalog support untuk POS |
| OBJ-03 | Menghubungkan transaksi dengan inventory, payment, customer, dan accounting | Dependency / Product master context |

---

# Catatan Penutup

PRD-004 merupakan turunan dari **BRD — Unified Multibranch POS Platform**, terutama requirement pada domain:

- Headquarter / Multibranch.
- Product & Inventory.
- Retail.
- F&B.
- Business Rules yang berkaitan dengan master data.

PRD ini menetapkan kebutuhan produk untuk:

- Product Master.
- Category Management.
- SKU & Barcode.
- Product Variant.
- Pricing & Effective Period.
- Tax & Service Charge assignment.
- Catalog Management.
- Catalog Distribution.
- Product Availability per Outlet & Sales Channel.
- F&B Modifier & Add-on.
- F&B Menu Scheduling.
- Bundling / Combination Package sebagai **Should**.

PRD ini tidak menetapkan detail teknis seperti:

- PostgreSQL schema.
- Laravel model/controller/service.
- Next.js component structure.
- API endpoint.
- Permission code.
- Barcode generation algorithm.
- Caching strategy.
- Database indexing.
- Deployment architecture.

Detail implementasi tersebut ditentukan pada SRS/FRD, API contract, data model, solution architecture, dan dokumen teknis.

**Sumber utama:** BRD Sistem POS Multicabang Terpadu v3.0 Corporate, terutama BR-HQ-05, BR-INV-01 s.d. BR-INV-04, BR-RTL-01 s.d. BR-RTL-04, BR-FNB-08 s.d. BR-FNB-10, BRU-02, PB-02, OBJ-02, OBJ-03, dan OBJ-04.
