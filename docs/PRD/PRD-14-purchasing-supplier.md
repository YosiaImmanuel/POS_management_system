# PRD - Unified Multibranch POS Platform - Modul Purchasing & Supplier

# [PRD-014] - Purchasing & Supplier

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Purchasing & Supplier | HQ / Procurement, Purchasing Staff, Outlet Manager, Warehouse / Receiving Staff, Finance, Approver | Web | P1 / Should | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner / Procurement |
| Approver | Head of Operations / Project Manager |
| Contributor | Business Analyst, UI/UX Designer, Frontend Developer, Backend Developer, QA Engineer, Finance, Warehouse |
| Informed | HQ, Outlet Manager, Inventory Team, Finance, Stakeholder |

---

# Background Context

Purchasing & Supplier merupakan modul yang mengelola proses pengadaan barang dari pemasok sampai penerimaan pembelian dan retur pemasok.

Dalam pembagian modul project, PRD-14 bertanggung jawab atas supplier, purchase order, purchasing, penerimaan pembelian, dan supplier return.

Modul ini menggunakan master product dari **PRD-04 Product & Catalog Management** dan konteks lokasi dari **PRD-02 Organization & Outlet Management**.

Inventory tetap menjadi sumber kebenaran untuk posisi dan pergerakan stok. PRD-14 tidak mengambil alih inventory ledger.

---

# Problem Definition

## Apa problem / job yang dituju?

Bisnis membutuhkan proses purchasing yang terstruktur agar:

- Supplier dapat dikelola dengan baik.
- Ketentuan pembelian supplier dapat dicatat.
- Purchase order dapat dibuat dan diterbitkan.
- Penerimaan barang dapat dicatat.
- Quantity yang belum diterima dapat dipantau.
- Retur kepada supplier dapat dicatat.
- Riwayat harga beli dapat disimpan apabila fitur tersebut digunakan.

## Siapa yang menghadapi problem ini & seberapa penting?

- HQ / Procurement.
- Purchasing Staff.
- Outlet Manager.
- Warehouse / Receiving Staff.
- Finance.
- Approver.

Modul ini termasuk kebutuhan **P1 / Should** untuk proses purchasing utama.

## Bagaimana mereka menyelesaikannya hari ini?

BRD tidak menjelaskan secara spesifik bagaimana proses purchasing dilakukan sebelum sistem digunakan.

Karena itu PRD ini tidak mengasumsikan penggunaan spreadsheet, aplikasi tertentu, ataupun proses manual tertentu.

---

# Jobs To Be Done

- Sebagai Procurement, saya ingin mengelola supplier agar supplier yang digunakan dalam purchasing memiliki data yang terstruktur.
  - **Referensi BRD: BR-INV-13.**

- Sebagai Procurement, saya ingin menyimpan ketentuan pembelian supplier agar purchasing memiliki referensi yang jelas.
  - **Referensi BRD: BR-INV-13.**

- Sebagai Procurement, saya ingin membuat dan menerbitkan purchase order agar kebutuhan pembelian terdokumentasi.
  - **Referensi BRD: BR-INV-14.**

- Sebagai Receiving Staff, saya ingin mencatat penerimaan barang berdasarkan purchase order agar barang yang sudah diterima dapat ditelusuri.
  - **Referensi BRD: BR-INV-14.**

- Sebagai Procurement, saya ingin mengetahui quantity yang belum diterima agar outstanding purchase dapat dipantau.
  - **Referensi BRD: BR-INV-15.**

- Sebagai Warehouse / Receiving Staff, saya ingin mencatat retur ke supplier agar barang yang dikembalikan dapat ditelusuri.
  - **Referensi BRD: BR-INV-15.**

- Sebagai bisnis, saya ingin menyimpan histori harga beli per supplier jika fitur tersebut diaktifkan.
  - **Referensi BRD: BR-INV-16.**

---

# Scope of Work

## 1. Supplier Management

Sistem harus menyediakan pengelolaan supplier sebagai master purchasing.

Mencakup:

- Supplier List.
- Supplier Detail.
- Create Supplier.
- Edit Supplier.
- Supplier Status.
- Purchasing Terms.

**Referensi BRD: BR-INV-13.**

Detail field supplier yang tidak ditentukan dalam BRD akan ditentukan lebih lanjut pada SRS/FRD.

---

## 2. Purchasing Terms

Sistem harus dapat menyimpan ketentuan pembelian supplier.

Ketentuan tersebut digunakan sebagai informasi/referensi dalam proses purchasing.

**Referensi BRD: BR-INV-13.**

BRD tidak menjelaskan secara detail struktur purchasing terms.

Karena itu PRD ini tidak menetapkan secara paksa apakah purchasing terms harus berupa:

- Payment Term.
- Lead Time.
- Minimum Order.
- Credit Term.
- atau field lainnya.

Detail tersebut perlu ditentukan pada SRS/FRD berdasarkan kebutuhan bisnis yang disepakati.

---

## 3. Purchase Order

Sistem harus mendukung proses pembuatan dan penerbitan Purchase Order (PO).

Mencakup:

- Supplier.
- Outlet / Location.
- Product / Item.
- Ordered Quantity.
- Purchase Price.
- PO Status.
- PO Detail.
- Outstanding Quantity Context.

**Referensi BRD: BR-INV-14.**

Product/item yang digunakan berasal dari master product pada **PRD-04 Product & Catalog Management**.

---

## 4. Purchase Order Receiving

Sistem harus dapat mencatat penerimaan barang berdasarkan Purchase Order.

Mencakup:

- PO Reference.
- Product / Item.
- Received Quantity.
- Receiving Date/Time.
- Receiving Actor.
- Receiving Status.
- Outstanding Quantity.

**Referensi BRD: BR-INV-14.**

Receiving yang berdampak terhadap stok diteruskan ke **PRD-09 Inventory Management**.

PRD-14 mencatat proses purchasing/receiving, sedangkan inventory tetap menangani stock position dan stock movement.

---

## 5. Outstanding Purchase Quantity

Sistem harus dapat menunjukkan quantity yang sudah dipesan tetapi belum diterima.

**Referensi BRD: BR-INV-15.**

Business context:

```text
Ordered Quantity
        ↓
Received Quantity
        ↓
Outstanding Quantity
```

Contohnya:

```text
PO Quantity       : 100
Received Quantity : 70
Outstanding       : 30
```

Namun formula teknis final dan aturan edge case belum dikunci oleh BRD, sehingga detail tersebut harus ditentukan pada SRS/FRD.

---

## 6. Supplier Return

Sistem harus dapat mencatat retur barang kepada supplier.

Mencakup:

- Supplier Reference.
- Purchase / Receiving Reference.
- Product / Item.
- Return Quantity.
- Return Status.
- Return Actor.
- Return Timestamp.
- Reason / Notes.

**Referensi BRD: BR-INV-15.**

Jika proses retur membutuhkan approval, workflow approval menjadi tanggung jawab **PRD-16 Approval & Audit**.

---

## 7. Purchase Price History

Sistem dapat menyediakan histori harga beli berdasarkan supplier.

**Prioritas: Could / P2.**

**Referensi BRD: BR-INV-16.**

Fitur ini bukan requirement utama yang harus tersedia pada core purchasing.

Mencakup:

- Supplier.
- Product / Item.
- Purchase Price.
- Transaction Date.
- Purchase Reference.

---

# Out of Scope

- Product master, category, SKU, barcode, catalog, product pricing.
  - **PRD-04 Product & Catalog Management.**

- Stock position, stock movement, stock transfer, stock opname, stock adjustment.
  - **PRD-09 Inventory Management.**

- Recipe, production, KDS, preparation.
  - **PRD-13 F&B Operations.**

- Payment processing, payment method, payment transaction.
  - **PRD-07 Payment Management.**

- Accounting, financial reconciliation, journal, finance reporting.
  - **PRD-15 Finance & Reconciliation.**

- Approval engine, approval workflow, approval delegation.
  - **PRD-16 Approval & Audit.**

- Supplier external integration, external procurement system.
  - **PRD-18 Integration Management.**

- POS device, printer, device registration.
  - **PRD-19 Device Management.**

---

# Spesifikasi Field

## Supplier

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan |
| :---- | :---- | :---- | :---- | :---- |
| Supplier ID | Identifier | Unik | Ya | Identifier internal |
| Supplier Name | Text | Identitas supplier | Ya | Detail format TBD |
| Status | Enum | Active / Inactive | Ya | Enum final TBD |
| Purchasing Terms | Structured Data / Reference | Ketentuan pembelian | Kondisional | Struktur final TBD |
| Notes | Text | Informasi tambahan | Tidak | Optional |

## Purchase Order

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan |
| :---- | :---- | :---- | :---- | :---- |
| PO ID | Identifier | Unik | Ya | Nomor PO |
| Supplier ID | Reference | Supplier valid | Ya | PRD-14 |
| Location | Reference | Location valid | Ya | Outlet / warehouse |
| Product / Item | Reference | Product valid | Ya | PRD-04 |
| Ordered Quantity | Numeric | Nilai valid | Ya | Quantity yang dipesan |
| Purchase Price | Numeric | Nilai valid | Ya | Detail costing TBD |
| Status | Enum | Lifecycle PO | Ya | Enum final TBD |
| Created By | Reference | User valid | Ya | Traceability |
| Created At | Date/Time | Timestamp | Ya | Traceability |

## Receiving

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan |
| :---- | :---- | :---- | :---- | :---- |
| Receiving ID | Identifier | Unik | Ya | Identitas receiving |
| PO ID | Reference | PO valid | Ya | Source document |
| Product / Item | Reference | Item valid | Ya | Harus berasal dari PO |
| Received Quantity | Numeric | Nilai valid | Ya | Quantity diterima |
| Receiving Status | Enum | Lifecycle receiving | Ya | Enum final TBD |
| Received By | Reference | User valid | Ya | Traceability |
| Received At | Date/Time | Timestamp | Ya | Traceability |
| Notes | Text | Catatan | Tidak | Optional |

## Supplier Return

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan |
| :---- | :---- | :---- | :---- | :---- |
| Return ID | Identifier | Unik | Ya | Identitas retur |
| Supplier ID | Reference | Supplier valid | Ya | Supplier |
| Source Reference | Reference | Purchase / receiving valid | Ya | Traceability |
| Product / Item | Reference | Item valid | Ya | Item retur |
| Return Quantity | Numeric | Nilai valid | Ya | Quantity retur |
| Status | Enum | Lifecycle retur | Ya | Enum final TBD |
| Reason | Text | Alasan retur | Kondisional | Policy TBD |
| Returned By | Reference | User valid | Ya | Traceability |
| Returned At | Date/Time | Timestamp | Ya | Traceability |

### Catatan

Field di atas merupakan business-level specification.

BRD tidak menetapkan:

- Database schema.
- API payload.
- Enum database final.
- Formula detail.
- Laravel model.
- Endpoint.
- PostgreSQL constraint.

Detail tersebut akan ditentukan pada SRS/FRD dan technical design.

---

# State Purchasing

## Supplier State

| State | Kondisi | Perilaku | Aksi |
| :---- | :---- | :---- | :---- |
| Active | Supplier aktif | Dapat digunakan untuk purchasing | Edit / Deactivate |
| Inactive | Supplier tidak aktif | Tidak digunakan untuk transaksi baru | Activate |

## Purchase Order State

| State | Kondisi | Perilaku | Aksi |
| :---- | :---- | :---- | :---- |
| Draft | PO sedang dibuat | Belum diterbitkan | Edit |
| Issued | PO diterbitkan | Menunggu receiving | Receive |
| Partially Received | Sebagian quantity diterima | Masih ada outstanding | Receive Remaining |
| Fully Received | Semua quantity diterima | Tidak ada outstanding | View |
| Cancelled | PO dibatalkan | Tidak dilanjutkan | View |

Catatan: lifecycle state di atas merupakan decomposition pada level PRD. Jika BRD tidak menetapkan state secara eksplisit, enum final harus dikonfirmasi pada SRS/FRD.

## Receiving State

| State | Kondisi | Perilaku | Aksi |
| :---- | :---- | :---- | :---- |
| Pending | Belum ada penerimaan | Menunggu receiving | Receive |
| Partial | Sebagian quantity diterima | Masih ada outstanding | Receive Remaining |
| Complete | Quantity selesai diterima | Receiving selesai | View |

## Supplier Return State

| State | Kondisi | Perilaku | Aksi |
| :---- | :---- | :---- | :---- |
| Draft | Retur sedang dibuat | Belum diproses | Edit |
| Submitted | Retur diajukan | Menunggu proses | Review / Process |
| Processed | Retur diproses | Retur tercatat | View |
| Cancelled | Retur dibatalkan | Tidak dilanjutkan | View |

---

# Forecasted Impact Metrics

BRD tidak menetapkan KPI numerik khusus untuk PRD-14.

Karena itu PRD ini tidak membuat target angka baru yang seolah-olah berasal dari BRD.

Metric operasional yang dapat digunakan:

- Supplier dapat dikelola.
- Purchase order dapat dibuat dan diterbitkan.
- Receiving dapat ditelusuri ke PO.
- Outstanding quantity dapat diketahui.
- Supplier return dapat ditelusuri.
- Purchase price history dapat tersedia jika fitur P2 diaktifkan.

**Referensi utama: BR-INV-13 s.d. BR-INV-16.**

---

# User Flow

## Alur Supplier

```text
Supplier Management
        ↓
Create Supplier
        ↓
Input Supplier Data
        ↓
Input Purchasing Terms
        ↓
Validation
        ↓
Save Supplier
        ↓
Supplier Available
```

**Referensi BRD: BR-INV-13.**

---

## Alur Purchase Order

```text
Purchasing
    ↓
Select Supplier
    ↓
Select Product / Item
    ↓
Input Quantity
    ↓
Input Purchase Data
    ↓
Validation
    ↓
Create PO
    ↓
Issue PO
```

**Referensi BRD: BR-INV-14.**

---

## Alur Receiving

```text
Purchase Order
      ↓
Receiving
      ↓
Select PO
      ↓
Input Received Quantity
      ↓
Validation
      ↓
Record Receiving
      ↓
Update Outstanding Context
      ↓
Inventory Context
```

**Referensi BRD: BR-INV-14 dan BR-INV-15.**

---

## Alur Supplier Return

```text
Received Goods
      ↓
Select Supplier
      ↓
Select Source Reference
      ↓
Select Item
      ↓
Input Return Quantity
      ↓
Validation
      ↓
Create Return
      ↓
Process Return
      ↓
Inventory Context
```

**Referensi BRD: BR-INV-15.**

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

## Supplier

- Supplier List.
- Supplier Detail.
- Create Supplier.
- Edit Supplier.
- Purchasing Terms.

## Purchasing

- Purchase Order List.
- Purchase Order Detail.
- Create Purchase Order.
- Purchase Order Status.
- Outstanding Purchase.

## Receiving

- Receiving List.
- Receiving Detail.
- Purchase Order Receiving.
- Partial Receiving.

## Supplier Return

- Supplier Return List.
- Supplier Return Detail.
- Create Supplier Return.
- Return Status.

## Purchase Price History

- Supplier Purchase Price History.
- Product Purchase Price History.

## UI State

- Loading.
- Empty.
- Validation Error.
- Success.
- Error.
- Forbidden.
- Supplier Inactive.
- PO Draft.
- PO Issued.
- Partial Receiving.
- Fully Received.
- Outstanding Purchase.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai Procurement saya ingin mengelola supplier. | - Supplier dapat dibuat.<br>- Supplier dapat dilihat.<br>- Supplier dapat diperbarui.<br>- Status supplier dapat dikelola. | TBD | High — BR-INV-13 |
| Sebagai Procurement saya ingin menyimpan purchasing terms. | - Purchasing terms dapat disimpan.<br>- Terms dapat digunakan sebagai referensi purchasing. | TBD | High — BR-INV-13 |
| Sebagai Procurement saya ingin menerbitkan purchase order. | - Supplier dapat dipilih.<br>- Item dapat dipilih.<br>- Quantity dapat diinput.<br>- PO dapat dibuat dan diterbitkan. | TBD | High — BR-INV-14 |
| Sebagai Receiving Staff saya ingin mencatat penerimaan barang. | - Receiving mengacu kepada PO.<br>- Received quantity tercatat.<br>- Actor dan timestamp tercatat. | TBD | High — BR-INV-14 |
| Sebagai Procurement saya ingin mengetahui outstanding quantity. | - Ordered quantity tersedia.<br>- Received quantity tersedia.<br>- Outstanding quantity dapat diketahui. | TBD | High — BR-INV-15 |
| Sebagai Warehouse Staff saya ingin mencatat retur supplier. | - Supplier tercatat.<br>- Source reference tercatat.<br>- Item dan return quantity tercatat.<br>- Status retur dapat ditelusuri. | TBD | High — BR-INV-15 |
| Sebagai bisnis saya ingin melihat purchase price history per supplier. | - Supplier dan product dapat ditelusuri.<br>- Histori harga dapat ditampilkan. | TBD | Medium / Could — BR-INV-16 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Supplier Created | "Supplier berhasil dibuat." | Toast |
| Supplier Updated | "Data supplier berhasil diperbarui." | Toast |
| Supplier Inactive | "Supplier berhasil dinonaktifkan." | Toast |
| Purchasing Terms Saved | "Ketentuan pembelian supplier berhasil disimpan." | Toast |
| PO Created | "Purchase order berhasil dibuat." | Toast |
| PO Issued | "Purchase order berhasil diterbitkan." | Success |
| Receiving Saved | "Penerimaan barang berhasil dicatat." | Success |
| Partial Receiving | "Penerimaan barang sebagian berhasil dicatat." | Info |
| Fully Received | "Seluruh barang pada purchase order telah diterima." | Success |
| Outstanding Quantity | "Masih terdapat kuantitas yang belum diterima." | Info |
| Supplier Return Created | "Retur ke supplier berhasil dicatat." | Toast |
| Invalid Quantity | "Jumlah yang dimasukkan tidak valid." | Validation |
| Supplier Not Found | "Supplier tidak ditemukan." | Error |
| PO Not Found | "Purchase order tidak ditemukan." | Error |
| Empty Supplier | "Belum ada supplier." | Empty |
| Empty PO | "Belum ada purchase order." | Empty |
| Empty Receiving | "Belum ada penerimaan barang." | Empty |
| Empty Return | "Belum ada retur supplier." | Empty |
| Empty Price History | "Belum ada riwayat harga beli." | Empty |
| Forbidden | "Anda tidak memiliki hak akses untuk melihat atau mengubah data ini." | 403 |

---

# Dependency

## Dependency dari PRD-14

### PRD-01 Authentication & Access

- Authentication.
- Session.
- Access Control.

PRD-14 membutuhkan identitas user untuk mengetahui siapa yang membuat PO, menerima barang, atau melakukan retur.

### PRD-02 Organization & Outlet Management

- Organization.
- Brand.
- Region.
- Outlet.
- Location / Warehouse Context.

Purchasing membutuhkan konteks organisasi dan lokasi.

### PRD-03 User, Role & Permission

- Procurement Permission.
- Purchasing Permission.
- Receiving Permission.
- Organization Scope.
- Outlet Scope.

### PRD-04 Product & Catalog Management

Menyediakan:

- Product.
- Category.
- SKU.
- Product Reference.

PRD-14 hanya menggunakan product sebagai item yang dibeli.

### PRD-09 Inventory Management

Menyediakan:

- Inventory Location.
- Stock Position.
- Stock Movement.

Receiving dan supplier return dapat menjadi source document untuk inventory movement sesuai business rules.

### PRD-16 Approval & Audit

Digunakan apabila aktivitas purchasing atau supplier return membutuhkan approval berdasarkan policy.

---

# Modul yang Bergantung pada PRD-14

### PRD-09 Inventory Management

Menggunakan informasi:

- Purchase Order.
- Receiving.
- Supplier Return.

sebagai konteks/source document untuk proses inventory.

### PRD-10 Reporting & Dashboard

Dapat menggunakan:

- Supplier.
- Purchase Order.
- Receiving.
- Outstanding Quantity.
- Purchase Transaction.

untuk reporting.

### PRD-15 Finance & Reconciliation

Dapat menggunakan:

- Purchase Transaction.
- Receiving.
- Supplier Return.
- Purchase Price.

sebagai konteks finance dan reconciliation sesuai tanggung jawab PRD-15.

### PRD-16 Approval & Audit

Menggunakan aktivitas purchasing yang membutuhkan approval atau audit trail.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Prioritas | Digunakan Pada PRD |
| :---- | :---- | :---- | :---- |
| BR-INV-13 | Supplier dan ketentuan pembelian | Should | Supplier Management, Purchasing Terms |
| BR-INV-14 | Purchase order dan penerimaan barang | Should | Purchase Order, Receiving |
| BR-INV-15 | Supplier return dan monitoring quantity yang belum diterima | Should | Supplier Return, Outstanding Quantity |
| BR-INV-16 | Riwayat harga beli per supplier | Could | Purchase Price History |

Mapping sederhana:

```text
BR-INV-13
   ↓
Supplier Management
Purchasing Terms

BR-INV-14
   ↓
Purchase Order
Receiving

BR-INV-15
   ↓
Supplier Return
Outstanding Quantity

BR-INV-16
   ↓
Purchase Price History
```

---

# Prioritas Requirement

| Requirement | Prioritas BRD | Prioritas PRD |
| :---- | :---- | :---- |
| Supplier management & purchasing terms | Should | P1 |
| Purchase order | Should | P1 |
| Purchase order receiving | Should | P1 |
| Outstanding purchase quantity | Should | P1 |
| Supplier return | Should | P1 |
| Purchase price history | Could | P2 |

---

# Boundary Antar Modul

| Modul | Tanggung Jawab |
| :---- | :---- |
| PRD-04 | Product & Catalog |
| PRD-09 | Inventory & Stock |
| PRD-14 | Supplier & Purchasing |
| PRD-15 | Finance & Reconciliation |
| PRD-16 | Approval & Audit |
| PRD-18 | Integration |

PRD-14 tidak mengelola stock balance.

Contohnya:

```text
PRD-14
Purchase Order
      ↓
Receiving
      ↓
PRD-09
Inventory Movement
      ↓
Stock Position
```

Jadi jangan sampai nanti ketika implementasi Laravel dibuat, logic stock balance ditaruh seluruhnya di Purchasing.

---

# Catatan Penting untuk Implementasi

Karena tujuan PRD ini nantinya menjadi acuan pengembangan, ada beberapa hal yang sengaja belum diputuskan karena tidak didukung secara eksplisit oleh BRD:

- Apakah PO wajib approval.
- Siapa yang boleh approve PO.
- Batas nominal approval.
- Apakah PO bisa diedit setelah diterbitkan.
- Apakah receiving boleh melebihi ordered quantity.
- Apakah supplier return wajib approval.
- Detail purchasing terms.
- Formula final outstanding quantity.
- Formula costing.
- Accounting journal.
- Struktur tabel PostgreSQL.
- Endpoint Laravel.
- Struktur component Next.js.

Hal-hal tersebut lebih tepat ditentukan ketika dibuat SRS/FRD dan technical design, bukan mengarangnya di PRD.

---

# Catatan Penutup

PRD-014 merupakan turunan dari **BRD Sistem POS Multicabang Terpadu v3.0 Corporate**, terutama domain Purchasing & Supplier.

Requirement utama:

- **BR-INV-13 — Should:** supplier dan ketentuan pembelian.
- **BR-INV-14 — Should:** purchase order dan penerimaan barang.
- **BR-INV-15 — Should:** supplier return dan monitoring outstanding quantity.
- **BR-INV-16 — Could:** riwayat harga beli per supplier.

PRD ini sengaja **tidak mengarang detail teknis** seperti:

- PostgreSQL schema.
- Laravel model/controller/service.
- Next.js component structure.
- API endpoint.
- Formula outstanding quantity.
- Formula costing.
- Accounting journal.
- Approval policy detail.

Detail tersebut harus ditentukan pada SRS/FRD, API contract, data model, solution architecture, dan technical design.

**Ringkasan PRD-14:**

```text
PRD-14 Purchasing & Supplier
│
├── Supplier Management
│   └── Supplier + Purchasing Terms
│
├── Purchase Order
│   ├── Create PO
│   ├── Issue PO
│   └── PO Status
│
├── Receiving
│   ├── Receive PO
│   ├── Partial Receiving
│   └── Outstanding Quantity
│
├── Supplier Return
│   └── Return to Supplier
│
└── Purchase Price History
    └── P2 / Could
```

Inti PRD-14: mengelola siapa supplier-nya, apa yang dibeli, purchase order-nya, apa yang sudah diterima, apa yang masih outstanding, dan apa yang dikembalikan ke supplier. Inventory, finance, approval, dan product master tetap berada di modul masing-masing.