# PRD - Unified Multibranch POS Platform - Modul POS & Order Management

# [PRD-006] - POS & Order Management

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| POS & Order Management | Cashier, Outlet Manager, Business Owner / Franchise Owner | Web / POS | P0 / Must Have | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner |
| Approver | Project Manager |
| Contributor | UI/UX Designer, Frontend Developer, Backend Developer, QA Engineer |
| Informed | Stakeholder, Head of Operations, Finance, Internal Audit |

---

# Background Context

POS & Order Management merupakan modul inti untuk menjalankan proses penjualan di outlet. Modul ini menjadi titik utama pencatatan order sebelum transaksi difinalisasi dan terhubung dengan payment, inventory, customer, promotion, F&B operations, finance, serta reporting.

BRD mengidentifikasi bahwa pesanan dine-in, takeaway, delivery, QR, dan marketplace sebelumnya dapat berada pada alur yang terpisah sehingga menimbulkan risiko order terlewat, input ganda, dan kesalahan pemenuhan.

**Referensi BRD: PB-03.**

BRD juga menetapkan kebutuhan satu platform yang mengendalikan operasional multicabang secara terpusat, menjaga kecepatan eksekusi di outlet, serta menghubungkan transaksi dengan stok dan keuangan.

**Referensi BRD: PB-03, OBJ-03, OBJ-04.**

Requirement POS utama ditetapkan pada **BR-POS-01 s.d. BR-POS-29**, dengan sebagian requirement berada pada modul Payment, Shift & Cash, Offline & Synchronization, dan modul pendukung lainnya.

Dokumen ini fokus pada lifecycle order dan transaksi POS sampai order siap/final untuk diproses oleh modul terkait.

---

# Problem Definition

## Apa problem / job yang dituju?

Bisnis membutuhkan satu alur POS untuk menerima, membuat, mengubah, menahan, melanjutkan, dan menyelesaikan order dari berbagai kanal tanpa input ulang yang tidak diperlukan.

**Referensi BRD: PB-03, BR-POS-01 s.d. BR-POS-12.**

## Siapa yang menghadapi problem ini & seberapa penting?

- Cashier.
- Outlet Manager.
- Business Owner / Franchise Owner.
- Tim operasional outlet.
- Tim Finance dan Audit sebagai pengguna data transaksi.

Modul ini merupakan **P0 / Must Have** karena BR-POS-01, BR-POS-02, BR-POS-03, BR-POS-06, BR-POS-07, BR-POS-08, BR-POS-09, BR-POS-10, BR-POS-11, BR-POS-15, BR-POS-16, BR-POS-17, BR-POS-18, BR-POS-21, BR-POS-22, dan BR-POS-24 berstatus **Must**.

## Bagaimana mereka menyelesaikannya hari ini?

BRD tidak memberikan detail sistem existing secara teknis. BRD hanya menyatakan bahwa pesanan dari beberapa kanal tidak berada dalam satu alur dan menyebabkan order terlewat, input ganda, serta kesalahan pemenuhan.

Target sistem adalah menyediakan satu alur order yang terintegrasi.

**Referensi BRD: PB-03.**

---

# Jobs To Be Done

- Sebagai Cashier, saya ingin memproses pesanan dine-in agar order dapat dicatat melalui POS.
  - **Referensi BRD: BR-POS-01.**

- Sebagai Cashier, saya ingin memproses takeaway dan pickup agar kedua jenis order dapat berjalan melalui POS.
  - **Referensi BRD: BR-POS-02.**

- Sebagai Cashier, saya ingin memproses delivery agar order delivery masuk ke alur POS.
  - **Referensi BRD: BR-POS-03.**

- Sebagai Outlet, saya ingin menerima order dari QR ordering ke alur order yang sama.
  - **Referensi BRD: BR-POS-04.**

- Sebagai Outlet, saya ingin menerima order marketplace tanpa input ulang.
  - **Referensi BRD: BR-POS-05.**

- Sebagai Cashier retail, saya ingin melakukan checkout menggunakan barcode.
  - **Referensi BRD: BR-POS-06.**

- Sebagai Cashier, saya ingin mencari produk berdasarkan nama, kode, atau barcode agar input order cepat.
  - **Referensi BRD: BR-POS-07.**

- Sebagai Cashier, saya ingin menahan order dan melanjutkannya kembali tanpa kehilangan data.
  - **Referensi BRD: BR-POS-08.**

- Sebagai Cashier, saya ingin menambah, mengubah, dan menghapus item sebelum transaksi difinalisasi.
  - **Referensi BRD: BR-POS-09.**

- Sebagai Cashier, saya ingin melakukan split bill dan split payment sesuai kebutuhan.
  - **Referensi BRD: BR-POS-10, BR-POS-11.**

- Sebagai Cashier, saya ingin menggabungkan beberapa order menjadi satu tagihan.
  - **Referensi BRD: BR-POS-12.**

- Sebagai bisnis, saya ingin nilai harga, diskon, pajak, service charge, tip, dan pembulatan konsisten di seluruh output transaksi.
  - **Referensi BRD: BR-POS-21.**

- Sebagai outlet, saya ingin mencetak dan menelusuri struk berdasarkan transaksi asal.
  - **Referensi BRD: BR-POS-22, BR-POS-24.**

---

# Scope of Work

## 1. POS Order Creation

Sistem harus menyediakan pembuatan order untuk:

- Dine-in.
- Takeaway.
- Pickup.
- Delivery.

**Referensi BRD: BR-POS-01, BR-POS-02, BR-POS-03.**

### Order Source / Channel

Order dapat berasal dari:

- POS / Cashier.
- QR Ordering.
- Marketplace.
- Channel lain yang terintegrasi sesuai scope sistem.

QR ordering dan marketplace memiliki prioritas **Should**, sedangkan dine-in, takeaway/pickup, dan delivery merupakan requirement **Must**.

**Referensi BRD: BR-POS-01 s.d. BR-POS-05.**

---

## 2. Product Lookup & Barcode Checkout

Cashier harus dapat:

- Mencari produk berdasarkan nama.
- Mencari produk berdasarkan kode.
- Mencari produk berdasarkan barcode.
- Memproses checkout retail berbasis pemindaian barcode.

**Referensi BRD: BR-POS-06, BR-POS-07.**

Detail product master berasal dari **PRD-04 Product & Catalog Management**.

---

## 3. Order Item Management

Sebelum transaksi difinalisasi, cashier dapat:

- Menambah item.
- Mengubah item.
- Menghapus item.
- Melihat item dalam order.
- Mengubah quantity sesuai aturan produk.

**Referensi BRD: BR-POS-09.**

Detail modifier, add-on, variant, dan konfigurasi product mengikuti PRD-04 serta PRD-13 F&B Operations bila relevan.

---

## 4. Hold & Resume Order

Cashier dapat:

- Menahan order.
- Melihat daftar order yang ditahan.
- Melanjutkan order.
- Melanjutkan order tanpa kehilangan data.

**Referensi BRD: BR-POS-08.**

---

## 5. Split Bill

Sistem harus mendukung pemisahan satu order menjadi beberapa bill.

**Referensi BRD: BR-POS-10.**

Detail pembagian pembayaran dan metode pembayaran berada pada **PRD-07 Payment Management**.

---

## 6. Split Payment

Sistem harus mendukung pembayaran menggunakan lebih dari satu metode pembayaran.

**Referensi BRD: BR-POS-11.**

Contoh metode pembayaran yang ditetapkan BRD meliputi:

- Tunai.
- QRIS.
- Kartu kredit/debit.
- E-wallet.
- Transfer bank.
- Voucher / gift card sebagai requirement Should.

**Referensi BRD: BR-POS-16 s.d. BR-POS-20.**

Implementasi payment detail menjadi tanggung jawab **PRD-07 Payment Management**.

---

## 7. Merge Order

Sistem harus mendukung penggabungan beberapa order menjadi satu tagihan.

**Referensi BRD: BR-POS-12.**

---

## 8. Order / Item Transfer

Pemindahan order atau item antar meja maupun antar kasir didukung sebagai requirement **Should**.

**Referensi BRD: BR-POS-13.**

---

## 9. Refund & Void Reference

POS harus menyediakan entry point dan konteks transaksi untuk proses:

- Refund penuh.
- Refund parsial.
- Void transaksi.

Refund dan void merupakan proses yang berbeda dan harus dilaporkan secara terpisah.

**Referensi BRD: BR-POS-14, BR-POS-15, BRU-04.**

Detail approval, alasan, dan audit aktivitas sensitif mengikuti **PRD-16 Approval & Audit**.

---

## 10. Price & Transaction Calculation

Perhitungan pada transaksi harus konsisten untuk:

- Harga.
- Diskon.
- Pajak.
- Service charge.
- Tip.
- Pembulatan.

Nilai yang dihasilkan harus identik pada:

- POS.
- Struk.
- Laporan.
- Pencatatan akuntansi.

**Referensi BRD: BR-POS-21.**

Promotion dan discount rule berasal dari **PRD-11 Promotion & Discount**.

Payment dan accounting posting tidak menjadi implementasi utama PRD-06.

---

## 11. Receipt

Outlet harus dapat:

- Mencetak struk transaksi.
- Mengirim struk digital melalui kanal yang disetujui sebagai requirement Should.
- Menelusuri setiap struk kembali ke transaksi asal.

**Referensi BRD: BR-POS-22, BR-POS-23, BR-POS-24.**

---

## 12. Sensitive Transaction Context

Aktivitas sensitif seperti:

- Refund.
- Void.
- Discount override.
- Cash payout.

harus memiliki alasan dan approval sesuai kewenangan role.

Seluruh aktivitas sensitif harus dapat muncul pada exception report.

**Referensi BRD: BR-POS-25, BR-POS-26, BRU-08.**

Detail approval dan audit trail dibahas pada **PRD-16 Approval & Audit**.

---

## 13. Transaction Identity & Traceability

Setiap transaksi final harus memiliki:

- Identitas unik.
- Outlet.
- Register.
- Business date.
- Cashier.
- Channel sumber.
- Nilai yang dapat ditelusuri.

**Referensi BRD: BRU-01.**

Perubahan master data tidak boleh mengubah nilai transaksi yang telah terjadi.

**Referensi BRD: BRU-02.**

---

# Out of Scope

- Product/category/SKU/barcode master.
  - **PRD-04 Product & Catalog Management.**

- Customer profile dan consent.
  - **PRD-05 Customer Management.**

- Payment processing engine secara penuh.
  - **PRD-07 Payment Management.**

- Shift open/close dan cash movement.
  - **PRD-08 Shift & Cash Management.**
  - BR-POS-27.

- Inventory movement dan stock calculation.
  - **PRD-09 Inventory Management.**

- Promotion/discount rule engine.
  - **PRD-11 Promotion & Discount.**

- Loyalty points dan membership.
  - **PRD-12 Loyalty Management.**

- Kitchen display, preparation, recipe, dan production workflow.
  - **PRD-13 F&B Operations.**

- Accounting posting dan reconciliation.
  - **PRD-15 Finance & Reconciliation.**

- Approval workflow dan audit trail platform.
  - **PRD-16 Approval & Audit.**

- Offline transaction synchronization.
  - **PRD-17 Offline & Synchronization.**
  - BR-POS-28, BR-POS-29.

- External marketplace/payment integration implementation.
  - **PRD-18 Integration Management.**

- Device registration and device control.
  - **PRD-19 Device Management.**

---

# Spesifikasi Field

## Order Header

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Order ID | Identifier | Unik | Ya | Identitas order | BRU-01 |
| Outlet | Reference | Harus mengacu outlet | Ya | Outlet transaksi | BRU-01 |
| Register | Reference | Harus mengacu register | Ya | Register transaksi | BRU-01 |
| Business Date | Date | Mengikuti business date outlet | Ya | Dapat berbeda dari tanggal kalender | BRU-01, BRU-11 |
| Cashier | Reference | User yang menjalankan transaksi | Ya | Pelaku transaksi | BRU-01 |
| Source Channel | Enum | Menunjukkan sumber order | Ya | POS/QR/Marketplace/dll. | BRU-01, BR-POS-04, BR-POS-05 |
| Order Type | Enum | Dine-in/Takeaway/Pickup/Delivery | Ya | Jenis order | BR-POS-01 s.d. BR-POS-03 |
| Status | Enum | Mengikuti lifecycle order | Ya | Enum final TBD | BR-POS-08, BR-POS-15 |
| Customer | Reference | Opsional sesuai order | Tidak | Mengacu PRD-05 | BR-CRM-01 |
| Total | Numeric | Hasil kalkulasi transaksi | Ya | Harus konsisten | BR-POS-21 |

---

## Order Item

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Product | Reference | Mengacu product catalog | Ya | PRD-04 | BR-POS-07 |
| Quantity | Numeric | Harus valid untuk product | Ya | Detail batasan TBD | BR-POS-09 |
| Unit Price | Numeric | Snapshot nilai transaksi | Ya | Tidak berubah karena master update | BRU-02 |
| Discount | Numeric / Reference | Mengikuti promo yang berlaku | Kondisional | PRD-11 | BR-POS-21 |
| Tax | Numeric / Reference | Mengikuti konfigurasi | Kondisional | Nilai final transaksi | BR-POS-21 |
| Service Charge | Numeric / Reference | Jika berlaku | Kondisional | Nilai final transaksi | BR-POS-21 |
| Item Total | Numeric | Hasil kalkulasi | Ya | Harus dapat ditelusuri | BR-POS-21 |

---

# State Order

| Komponen / State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Draft | Order sedang dibuat | Item dapat ditambah/ubah/hapus | Edit / Hold / Checkout | BR-POS-09 |
| Held | Order ditahan | Data disimpan untuk dilanjutkan | Resume | BR-POS-08 |
| Resumed | Held order dibuka kembali | Order dapat dilanjutkan | Edit / Checkout | BR-POS-08 |
| Pending Payment | Order siap dibayar | Menunggu payment | Pay | BR-POS-11 |
| Paid / Final | Transaksi selesai | Nilai transaksi menjadi referensi final | Print / Digital Receipt | BRU-01, BR-POS-22 |
| Voided | Transaksi dibatalkan | Dicatat sebagai void | View / Audit | BR-POS-15, BRU-04 |
| Refunded | Transaksi dikembalikan | Refund merujuk transaksi asal | View / Audit | BR-POS-14, BRU-03 |
| Error | Proses gagal | Menampilkan alasan kegagalan | Retry / Resolve | TBD |

---

# Forecasted Impact Metrics

BRD menyediakan KPI pada level bisnis, bukan target khusus UI/endpoint PRD-06.

Indikator yang paling relevan:

- **KPI-10 — Order Error Rate**
  - BRD menghubungkan PB-03 dengan BR-POS-01 s.d. BR-POS-24.
  - PRD-06 diharapkan membantu mengurangi order error yang berasal dari alur order terpisah dan input ulang.

- Konsistensi nilai transaksi pada POS, receipt, report, dan accounting.
  - **Referensi BRD: BR-POS-21.**

- Setiap transaksi final dapat ditelusuri kembali.
  - **Referensi BRD: BRU-01, BR-POS-24.**

PRD ini tidak menetapkan target numerik baru yang tidak terdapat di BRD.

---

# User Flow

## Alur Create Order

1. Cashier membuka POS.
2. Sistem mengidentifikasi outlet, register, business date, dan cashier.
3. Cashier memilih order type.
4. Cashier mencari atau scan product.
5. Product ditambahkan ke order.
6. Cashier mengubah quantity/item jika diperlukan.
7. Sistem menghitung subtotal dan komponen transaksi.
8. Cashier dapat hold order atau melanjutkan checkout.
9. Order masuk ke proses payment.
10. Setelah payment berhasil, transaksi difinalisasi.

Flow:

```text
POS
 ↓
Identify Outlet / Register / Cashier
 ↓
Select Order Type
 ↓
Product Search / Barcode
 ↓
Add Items
 ↓
Edit Items
 ↓
Calculate Transaction
 ↓
Checkout
 ↓
Payment
 ↓
Finalize Transaction
 ↓
Receipt
```

**Referensi BRD: BR-POS-01 s.d. BR-POS-09, BR-POS-21, BR-POS-22.**

---

## Alur Hold & Resume

```text
Draft Order
    ↓
Hold
    ↓
Held Order
    ↓
Select Held Order
    ↓
Resume
    ↓
Draft / Continue Order
```

**Referensi BRD: BR-POS-08.**

---

## Alur Split Bill

```text
Order
 ↓
Split Bill
 ↓
Create Multiple Bills
 ↓
Assign Items / Amount
 ↓
Each Bill
 ↓
Payment
```

**Referensi BRD: BR-POS-10.**

---

## Alur Split Payment

```text
Bill
 ↓
Split Payment
 ↓
Select Payment Methods
 ↓
Allocate Amount
 ↓
Process Payments
 ↓
Fully Paid
 ↓
Finalize Transaction
```

**Referensi BRD: BR-POS-11.**

Detail payment processing berada pada PRD-07.

---

## Alur Refund

```text
Final Transaction
      ↓
Request Refund
      ↓
Reference Original Transaction
      ↓
Validate Policy / Approval
      ↓
Full / Partial Refund
      ↓
Record Refund
      ↓
Audit / Exception Report
```

**Referensi BRD: BR-POS-14, BR-POS-25, BRU-03, BRU-04, BRU-08.**

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

- POS Main Screen.
- Product Search.
- Barcode Scan.
- Order Type Selection.
- Order Cart.
- Order Detail.
- Hold Order.
- Held Orders.
- Resume Order.
- Split Bill.
- Merge Order.
- Split Payment entry point.
- Checkout.
- Payment status.
- Transaction Success.
- Receipt Preview.
- Print Receipt.
- Digital Receipt.
- Refund.
- Void.
- Error State.
- Empty State.
- Loading State.
- Sensitive Action / Approval State.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai Cashier saya ingin memproses dine-in. | - Order dine-in dapat dibuat.<br>- Item dapat ditambahkan.<br>- Order dapat dilanjutkan sampai checkout. | TBD | High — BR-POS-01 |
| Sebagai Cashier saya ingin memproses takeaway dan pickup. | - Order type dapat dipilih.<br>- Order dapat diproses melalui POS. | TBD | High — BR-POS-02 |
| Sebagai Cashier saya ingin memproses delivery. | - Delivery order dapat dibuat.<br>- Order masuk ke lifecycle POS. | TBD | High — BR-POS-03 |
| Sebagai Outlet saya ingin menerima QR ordering dalam alur yang sama. | - Order dari QR dapat diterima.<br>- Tidak dibuat sebagai alur order terpisah. | TBD | Medium — BR-POS-04 |
| Sebagai Outlet saya ingin menerima marketplace order tanpa input ulang. | - Marketplace order dapat masuk ke alur order.<br>- Data tidak perlu diinput ulang secara manual. | TBD | Medium — BR-POS-05 |
| Sebagai Cashier retail saya ingin scan barcode untuk checkout. | - Barcode dapat digunakan untuk menemukan product.<br>- Product masuk ke order. | TBD | High — BR-POS-06 |
| Sebagai Cashier saya ingin mencari product dengan cepat. | - Search berdasarkan nama, kode, atau barcode tersedia. | TBD | High — BR-POS-07 |
| Sebagai Cashier saya ingin hold dan resume order. | - Order dapat di-hold.<br>- Order dapat ditemukan kembali.<br>- Data tidak hilang ketika di-resume. | TBD | High — BR-POS-08 |
| Sebagai Cashier saya ingin mengubah item sebelum finalisasi. | - Add, edit, delete item tersedia sebelum finalisasi. | TBD | High — BR-POS-09 |
| Sebagai Cashier saya ingin split bill. | - Satu order dapat menjadi beberapa bill.<br>- Setiap bill dapat diproses. | TBD | High — BR-POS-10 |
| Sebagai Cashier saya ingin split payment. | - Satu bill dapat menggunakan lebih dari satu metode pembayaran. | TBD | High — BR-POS-11 |
| Sebagai Cashier saya ingin merge order. | - Beberapa order dapat digabung menjadi satu tagihan. | TBD | Medium — BR-POS-12 |
| Sebagai Cashier saya ingin melakukan refund sesuai kebijakan. | - Refund full/partial dapat direferensikan ke transaksi asal.<br>- Refund tercatat terpisah dari void. | TBD | High — BR-POS-14, BRU-03, BRU-04 |
| Sebagai Cashier saya ingin melakukan void sesuai kewenangan. | - Void mengikuti policy/approval.<br>- Void tercatat terpisah dari refund. | TBD | High — BR-POS-15 |
| Sebagai bisnis saya ingin kalkulasi transaksi konsisten. | - Harga, diskon, pajak, service charge, tip, dan pembulatan menghasilkan nilai konsisten pada output terkait. | TBD | High — BR-POS-21 |
| Sebagai Outlet saya ingin mencetak struk. | - Receipt dapat dicetak.<br>- Receipt dapat ditelusuri ke transaksi asal. | TBD | High — BR-POS-22, BR-POS-24 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Order Created | "Pesanan berhasil dibuat." | Toast |
| Item Added | "Produk berhasil ditambahkan." | Toast |
| Order Held | "Pesanan berhasil ditahan." | Toast |
| Order Resumed | "Pesanan berhasil dilanjutkan." | Toast |
| Empty Cart | "Belum ada produk dalam pesanan." | Empty State |
| Product Not Found | "Produk tidak ditemukan." | Search |
| Invalid Quantity | "Jumlah produk tidak valid." | Validation |
| Split Bill Success | "Pesanan berhasil dibagi menjadi beberapa tagihan." | Success |
| Merge Order Success | "Pesanan berhasil digabungkan." | Success |
| Payment Pending | "Menunggu pembayaran." | Payment State |
| Transaction Success | "Transaksi berhasil diselesaikan." | Success |
| Receipt Printed | "Struk berhasil dicetak." | Success |
| Refund Success | "Refund berhasil diproses." | Success |
| Void Success | "Transaksi berhasil dibatalkan." | Success |
| Refund Requires Approval | "Refund memerlukan persetujuan sesuai kewenangan." | Approval |
| Void Requires Approval | "Pembatalan memerlukan persetujuan sesuai kewenangan." | Approval |
| Transaction Not Found | "Transaksi tidak ditemukan." | Error |
| Original Transaction Required | "Transaksi asal diperlukan untuk proses ini." | Refund |
| Sensitive Action | "Tindakan ini memerlukan alasan dan/atau persetujuan." | Approval |

---

# Dependency

## Dependency dari PRD-06

### PRD-01 Authentication & Access

- Authentication user.
- Session.
- Access control.

**Referensi BRD: BR-OPS-01, BRU-12.**

### PRD-02 Organization & Outlet Management

- Organization.
- Brand.
- Region.
- Outlet.
- Register context.

**Referensi BRD: BRU-01, BRU-12.**

### PRD-03 User, Role & Permission

- Cashier role.
- Outlet scope.
- Permission untuk tindakan sensitif.

**Referensi BRD: BR-OPS-01, BR-OPS-02, BRU-08.**

### PRD-04 Product & Catalog Management

- Product.
- Category.
- SKU.
- Barcode.
- Price.
- Tax/service configuration.

**Referensi BR-INV-01, BR-INV-02, BR-POS-07, BR-POS-21.**

### PRD-05 Customer Management

- Customer profile.
- Customer reference pada transaksi.

**Referensi BR-CRM-01, BR-CRM-03.**

### PRD-11 Promotion & Discount

- Discount.
- Promotion.
- Voucher.
- Pricing rules.

**Referensi BR-CRM-05 s.d. BR-CRM-12, BR-POS-21.**

---

## Modul yang bergantung pada PRD-06

- **PRD-07 Payment Management**
  - Memproses pembayaran atas bill/order.

- **PRD-08 Shift & Cash Management**
  - Menggunakan transaksi POS untuk cash movement dan shift reconciliation.
  - BR-POS-27.

- **PRD-09 Inventory Management**
  - Menggunakan transaksi final untuk kebutuhan stock movement sesuai business rules.

- **PRD-10 Reporting & Dashboard**
  - Menggunakan data transaksi sebagai sumber reporting.

- **PRD-12 Loyalty Management**
  - Menggunakan transaksi yang memenuhi aturan loyalty.

- **PRD-13 F&B Operations**
  - Menggunakan order/item untuk proses preparation dan fulfillment.

- **PRD-15 Finance & Reconciliation**
  - Menggunakan transaksi final dan nilai transaksi untuk reconciliation/accounting.

- **PRD-16 Approval & Audit**
  - Menangani approval dan audit aktivitas sensitif.

- **PRD-17 Offline & Synchronization**
  - Menangani transaksi POS ketika koneksi tidak tersedia.
  - BR-POS-28, BR-POS-29.

- **PRD-18 Integration Management**
  - Menangani integrasi marketplace, QR, payment, dan channel eksternal.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-POS-01 | Outlet harus dapat memproses pesanan dine-in | Scope, JTBD, Flow, Acceptance Criteria |
| BR-POS-02 | Outlet harus dapat memproses takeaway dan pickup | Scope, JTBD, Acceptance Criteria |
| BR-POS-03 | Outlet harus dapat memproses delivery | Scope, JTBD, Acceptance Criteria |
| BR-POS-04 | QR ordering masuk ke alur order yang sama | Scope, JTBD, Acceptance Criteria |
| BR-POS-05 | Marketplace masuk ke alur order tanpa input ulang | Scope, JTBD, Acceptance Criteria |
| BR-POS-06 | Retail checkout berbasis barcode | Scope, JTBD, Acceptance Criteria |
| BR-POS-07 | Product search berdasarkan nama/kode/barcode | Scope, Fields, Acceptance Criteria |
| BR-POS-08 | Hold dan resume order tanpa kehilangan data | Scope, State, Flow, Acceptance Criteria |
| BR-POS-09 | Add/edit/delete item sebelum finalisasi | Scope, Fields, Acceptance Criteria |
| BR-POS-10 | Split bill | Scope, Flow, Acceptance Criteria |
| BR-POS-11 | Split payment | Scope, Flow, Acceptance Criteria |
| BR-POS-12 | Merge beberapa order menjadi satu tagihan | Scope, Flow, Acceptance Criteria |
| BR-POS-13 | Transfer order/item antar meja/kasir | Scope; Should |
| BR-POS-14 | Full/partial refund | Scope, Flow, Acceptance Criteria |
| BR-POS-15 | Void transaksi | Scope, State, Acceptance Criteria |
| BR-POS-16 | Pembayaran tunai dan kembalian | Dependency / PRD-07 |
| BR-POS-17 | QRIS | Dependency / PRD-07 |
| BR-POS-18 | Kartu kredit/debit | Dependency / PRD-07 |
| BR-POS-19 | E-wallet dan transfer bank | Dependency / PRD-07 |
| BR-POS-20 | Voucher dan gift card | Dependency / PRD-07 |
| BR-POS-21 | Konsistensi harga, diskon, pajak, service charge, tip, pembulatan | Calculation |
| BR-POS-22 | Cetak struk | Receipt |
| BR-POS-23 | Digital receipt | Receipt; Should |
| BR-POS-24 | Struk dapat ditelusuri ke transaksi asal | Receipt, Traceability |
| BR-POS-25 | Aktivitas sensitif memerlukan alasan/approval | Sensitive Transaction Context |
| BR-POS-26 | Aktivitas sensitif masuk exception report | Sensitive Transaction Context / PRD-16 |
| BR-POS-27 | Open/close shift dan cash movement | Out of Scope / PRD-08 |
| BR-POS-28 | Cash transaction tetap berjalan saat offline | Out of Scope / PRD-17 |
| BR-POS-29 | Offline transaction tersinkron dan tereonsiliasi setelah koneksi pulih | Out of Scope / PRD-17 |
| BRU-01 | Setiap transaksi final memiliki identitas dan konteks lengkap | Transaction Identity |
| BRU-02 | Master data tidak mengubah nilai transaksi yang sudah terjadi | Order Item / Transaction Value |
| BRU-03 | Refund merujuk transaksi asal | Refund |
| BRU-04 | Void dan refund merupakan proses berbeda | Refund / Void |
| BRU-05 | Diskon/promo/voucher/loyalty/gift card memiliki jejak perhitungan | Calculation / Dependency |
| BRU-08 | Aktivitas sensitif mencatat pelaku, alasan, waktu, nilai, approval | Sensitive Transaction Context |
| BRU-11 | Business date dapat berbeda dari tanggal kalender | Order Header |
| BRU-12 | Akses data mengikuti role dan organization scope | Dependency / Access |
| PB-03 | Pesanan berbagai kanal tidak berada dalam satu alur | Background / Problem Definition |
| KPI-10 | Order Error Rate | Forecasted Impact Metrics |
| NBR-03 | Alur checkout dan pencarian produk mendukung pelayanan outlet pada jam sibuk; target waktu respons dikunci pada SRS | Performance |

---

# Catatan Penutup

PRD-006 merupakan turunan dari **BRD Sistem POS Multicabang Terpadu**, khususnya domain **POS & Order Management**.

Requirement inti yang menjadi dasar modul ini adalah:

- **BR-POS-01 s.d. BR-POS-24**
- **BR-POS-25 s.d. BR-POS-27** sebagai dependency/related operational requirements
- **BR-POS-28 s.d. BR-POS-29** sebagai dependency ke offline synchronization
- **BRU-01 s.d. BRU-05**
- **BRU-08**
- **BRU-11**
- **BRU-12**
- **PB-03**
- **KPI-10**
- **NBR-03** — performa checkout dan pencarian produk pada jam sibuk.

PRD-06 tidak mengambil alih seluruh proses payment, shift/cash, inventory, promotion, approval/audit, atau offline synchronization. Modul tersebut dipisahkan ke PRD masing-masing agar boundary antar-module tetap jelas.

PRD ini tidak menetapkan detail teknis seperti:

- Laravel controller/service structure.
- Next.js component structure.
- PostgreSQL schema final.
- API endpoint.
- Payment gateway implementation.
- Barcode scanner hardware protocol.
- Marketplace API implementation.
- Offline synchronization algorithm.

Detail tersebut ditentukan pada SRS/FRD, API contract, data model, architecture, dan technical design.

**Sumber utama:** BRD Sistem POS Multicabang Terpadu v3.0 Corporate, terutama PB-03, BR-POS-01 s.d. BR-POS-29, BRU-01 s.d. BRU-05, BRU-08, BRU-11, BRU-12, dan KPI-10.
