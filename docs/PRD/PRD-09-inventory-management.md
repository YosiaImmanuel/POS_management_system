# PRD - Unified Multibranch POS Platform - Modul Inventory Management

# [PRD-009] - Inventory Management

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| Inventory Management | HQ / Inventory Administrator, Outlet Manager, Warehouse User, Operations, Finance, Internal Audit | Web / POS | P0 / Must Have | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner |
| Approver | Head of Operations / Project Manager |
| Contributor | Business Analyst, UI/UX Designer, Frontend Developer, Backend Developer, QA Engineer |
| Informed | Head of Finance, Internal Audit, Outlet Manager, Stakeholder |

---

# Background Context

Inventory Management merupakan modul yang mengelola posisi persediaan dan pergerakan stok pada seluruh lokasi dalam Unified Multibranch POS Platform.

BRD menetapkan bahwa nilai bisnis domain Produk, Inventaris, dan Purchasing adalah menyediakan persediaan yang transparan dan dapat diaudit di seluruh lokasi, sehingga selisih stok menurun, harga pokok penjualan lebih akurat, dan pengadaan terhubung dengan kebutuhan riil outlet.

**Referensi BRD: bagian 9.5 Produk, Inventaris, dan Purchasing.**

BRD menetapkan bahwa bisnis harus dapat melihat posisi stok **on-hand, available, reserved, in-transit, damaged, dan committed** pada setiap lokasi.

**Referensi BRD: BR-INV-05.**

Setiap dokumen yang mengubah kuantitas persediaan harus menghasilkan catatan pergerakan stok yang dapat ditelusuri.

**Referensi BRD: BR-INV-06.**

Inventory juga harus mendukung transfer stok antarlokasi dengan permintaan dan persetujuan, pengiriman, penerimaan termasuk penerimaan parsial, penolakan, serta pencatatan selisih penerimaan.

**Referensi BRD: BR-INV-07, BR-INV-08, BR-INV-09.**

Untuk stock opname, BRD mewajibkan opname menyeluruh dan bergilir serta hasil opname harus menghasilkan laporan selisih yang memerlukan persetujuan sebelum diposting.

**Referensi BRD: BR-INV-10, BR-INV-12.**

Modul ini menjadi sumber kebenaran inventory untuk POS, Purchasing, F&B Operations, Reporting, dan Finance, tetapi tidak mengambil alih master product/catalog, purchasing workflow, recipe/production, atau accounting reconciliation yang memiliki modul tersendiri.

---

# Problem Definition

## Apa problem / job yang dituju?

Bisnis membutuhkan posisi stok yang transparan dan dapat diaudit di berbagai lokasi, serta pencatatan setiap perubahan kuantitas persediaan agar selisih stok dapat ditelusuri.

BRD menghubungkan domain inventory dengan masalah **PB-04**, yaitu kebutuhan untuk mengurangi selisih data dan meningkatkan keterhubungan inventory dengan proses bisnis.

**Referensi BRD: PB-04 dan BR-INV-05 s.d. BR-INV-19.**

## Siapa yang menghadapi problem ini & seberapa penting?

- HQ / Inventory Administrator.
- Outlet Manager.
- Warehouse User.
- Operations.
- Finance.
- Internal Audit.
- POS/operasional outlet yang membutuhkan informasi availability.

Modul ini merupakan **P0 / Must Have** untuk requirement utama inventory karena BR-INV-05 sampai BR-INV-10 serta BR-INV-12 berstatus **Must**.

## Bagaimana mereka menyelesaikannya hari ini?

BRD tidak menetapkan secara rinci mekanisme operasional manual yang digunakan setiap outlet. Karena itu PRD ini tidak mengasumsikan aplikasi atau spreadsheet tertentu sebagai kondisi existing.

Target sistem adalah menyediakan satu sumber data inventory yang dapat menunjukkan posisi stok per lokasi, histori movement, transfer, dan hasil opname secara terstruktur dan dapat ditelusuri.

---

# Jobs To Be Done

- Sebagai Operations, saya ingin melihat posisi stok setiap lokasi agar saya mengetahui kondisi persediaan aktual dalam sistem.
  - **Referensi BRD: BR-INV-05.**

- Sebagai Inventory User, saya ingin setiap perubahan kuantitas menghasilkan stock movement agar perubahan stok dapat ditelusuri.
  - **Referensi BRD: BR-INV-06.**

- Sebagai Operations, saya ingin melakukan transfer stok antarlokasi melalui proses request dan approval.
  - **Referensi BRD: BR-INV-07.**

- Sebagai Warehouse/Outlet User, saya ingin mencatat pengiriman dan penerimaan transfer termasuk penerimaan parsial.
  - **Referensi BRD: BR-INV-08.**

- Sebagai Operations, saya ingin dapat menolak penerimaan dan mencatat selisih penerimaan.
  - **Referensi BRD: BR-INV-09.**

- Sebagai Inventory User, saya ingin melakukan stock opname menyeluruh maupun bergilir.
  - **Referensi BRD: BR-INV-10.**

- Sebagai Inventory User, saya ingin hasil opname menghasilkan laporan selisih yang harus disetujui sebelum diposting.
  - **Referensi BRD: BR-INV-12.**

- Sebagai Operations, saya ingin mendapat peringatan stok menipis dan stok habis.
  - **Referensi BRD: BR-INV-17.**

---

# Scope of Work

## 1. Inventory Location

Inventory harus dapat dikelola berdasarkan lokasi.

Lokasi inventory menggunakan struktur organisasi/outlet/warehouse yang disediakan oleh **PRD-02 Organization & Outlet Management**.

Konsep:

```text
Organization
   ↓
Region / Outlet / Warehouse
   ↓
Inventory Location
   ↓
Stock Item
```

**Referensi BRD: BR-HQ-02 dan BR-INV-05.**

---

## 2. Stock Position

Sistem harus menampilkan posisi stok pada setiap lokasi.

Minimum stock position yang wajib tersedia:

- On-hand.
- Available.
- Reserved.
- In-transit.
- Damaged.
- Committed.

**Referensi BRD: BR-INV-05.**

### Konseptual

```text
Stock Position
 ├── On-hand
 ├── Available
 ├── Reserved
 ├── In-transit
 ├── Damaged
 └── Committed
```

PRD ini tidak menetapkan formula final untuk masing-masing balance karena BRD hanya menetapkan jenis posisi stok, bukan formula teknis per state.

Formula final harus dikunci pada SRS/FRD.

---

## 3. Stock Movement

Setiap dokumen yang mengubah kuantitas persediaan harus menghasilkan catatan stock movement yang dapat ditelusuri.

**Referensi BRD: BR-INV-06.**

Movement harus memiliki konteks minimal:

- Item.
- Location.
- Quantity.
- Movement type.
- Source document.
- Actor.
- Timestamp.
- Business date bila relevan.

Contoh konseptual:

```text
Source Document
      ↓
Stock Movement
      ↓
Inventory Balance
```

Jenis movement final harus mengikuti dokumen bisnis yang menjadi sumber perubahan stok.

---

## 4. Inventory Adjustment

Sistem harus dapat menangani perubahan stok yang berasal dari proses adjustment sesuai governance.

Adjustment merupakan aktivitas yang memengaruhi kuantitas stok dan karena itu harus menghasilkan stock movement.

**Referensi BRD: BR-INV-06 dan KPI-05 untuk kontrol aktivitas sensitif.**

Jika adjustment memerlukan approval berdasarkan kebijakan, approval ditangani oleh **PRD-16 Approval & Audit**.

---

## 5. Stock Transfer

Inventory harus mendukung transfer stok antarlokasi.

BRD menetapkan bahwa transfer harus:

1. Dibuat sebagai request.
2. Melalui approval sesuai kewenangan.
3. Memiliki proses pengiriman.
4. Memiliki proses penerimaan.
5. Mendukung penerimaan parsial.
6. Mendukung penolakan.
7. Mencatat selisih penerimaan.

**Referensi BRD: BR-INV-07, BR-INV-08, BR-INV-09.**

### Flow

```text
Transfer Request
      ↓
Approval
      ↓
Approved
      ↓
Shipment
      ↓
Receiving
      ↓
Full / Partial / Rejected
      ↓
Stock Movement
```

---

## 6. Transfer Request

Transfer request minimum memiliki:

- Source location.
- Destination location.
- Item.
- Requested quantity.
- Requester.
- Request time.
- Status.

Status final perlu divalidasi pada SRS/FRD.

---

## 7. Transfer Approval

Transfer stok harus melalui persetujuan sesuai kewenangan.

**Referensi BRD: BR-INV-07.**

Approval workflow penuh berada pada **PRD-16 Approval & Audit**, sedangkan PRD-09 menyimpan referensi approval yang menjadi syarat sebelum transfer dapat diproses.

---

## 8. Transfer Shipment

Setelah transfer disetujui, source location dapat mencatat pengiriman.

Informasi shipment minimal:

- Transfer reference.
- Source location.
- Destination location.
- Item.
- Quantity shipped.
- Shipped at.
- Actor.

**Referensi BRD: BR-INV-08.**

---

## 9. Transfer Receiving

Destination location dapat mencatat penerimaan.

Sistem harus mendukung:

- Full receiving.
- Partial receiving.
- Rejection.
- Receiving discrepancy.

**Referensi BRD: BR-INV-08, BR-INV-09.**

### Partial Receiving

Contoh:

```text
Requested : 100
Shipped   : 100
Received  : 80
Difference: 20
```

Selisih harus dapat dicatat dan ditelusuri.

---

## 10. Stock Opname

Sistem harus mendukung:

- Stock opname menyeluruh.
- Stock opname bergilir.

**Referensi BRD: BR-INV-10.**

Stock opname harus memiliki konteks:

- Location.
- Item scope.
- Periode / waktu.
- Counter / actor.
- Status opname.

---

## 11. Blind Count

Blind count merupakan requirement **Should**.

Sistem dapat menyediakan proses penghitungan tanpa menampilkan balance sistem kepada counter, sesuai kebijakan.

**Referensi BRD: BR-INV-11.**

Karena statusnya Should, fitur ini dapat diprioritaskan setelah kebutuhan Must pada stock opname terpenuhi.

---

## 12. Recount

Sistem harus dapat mendukung penghitungan ulang ketika hasil opname memerlukan verifikasi.

**Referensi BRD: BR-INV-11.**

Detail jumlah recount dan threshold tidak ditentukan oleh BRD dan harus dikunci pada SRS/FRD.

---

## 13. Stock Opname Variance

Hasil stock opname harus menghasilkan laporan selisih.

Selisih tidak boleh langsung diposting apabila membutuhkan approval.

**Referensi BRD: BR-INV-12.**

Flow:

```text
Stock Count
    ↓
Compare with System
    ↓
Variance
    ↓
Variance Report
    ↓
Approval
    ↓
Approved
    ↓
Post Adjustment
```

---

## 14. Low Stock & Out-of-Stock Alert

Sistem harus memberikan peringatan:

- Stok menipis.
- Stok habis.

**Referensi BRD: BR-INV-17 — Should.**

Threshold stok minimum merupakan parameter bisnis dan tidak ditetapkan secara eksplisit dalam BRD.

---

## 15. Expiry & Overstock Alert

Sistem **Could** mendukung peringatan:

- Produk mendekati kedaluwarsa.
- Kelebihan persediaan.

**Referensi BRD: BR-INV-18.**

Karena statusnya Could, fitur ini bukan requirement MVP wajib.

---

## 16. Replenishment Suggestion

Sistem **Could** memberikan usulan pemenuhan kembali stok berdasarkan parameter.

**Referensi BRD: BR-INV-19.**

Karena statusnya Could, fitur ini tidak menjadi acceptance criteria MVP wajib.

---

# Out of Scope

- Product/category/SKU/barcode master.
  - **PRD-04 Product & Catalog Management.**

- Price, tax, service charge.
  - **PRD-04 Product & Catalog Management.**

- Order creation dan checkout.
  - **PRD-06 POS & Order Management.**

- Payment processing.
  - **PRD-07 Payment Management.**

- Shift open/close dan cash movement.
  - **PRD-08 Shift & Cash Management.**

- Promotion dan discount.
  - **PRD-11 Promotion & Discount.**

- Loyalty.
  - **PRD-12 Loyalty Management.**

- Recipe, bahan baku, production, kitchen display, dan preparation workflow.
  - **PRD-13 F&B Operations.**

- Supplier master dan purchasing workflow.
  - **PRD-14 Purchasing & Supplier.**

- Accounting posting dan financial reconciliation.
  - **PRD-15 Finance & Reconciliation.**

- Approval workflow dan audit trail platform.
  - **PRD-16 Approval & Audit.**

- Offline synchronization.
  - **PRD-17 Offline & Synchronization.**

- External integration.
  - **PRD-18 Integration Management.**

- Device management.
  - **PRD-19 Device Management.**

- Monitoring/support.
  - **PRD-20 Monitoring & Support.**

---

# Spesifikasi Field

## Stock Balance

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Stock Balance ID | Identifier | Unik | Ya | Identitas balance | BR-INV-05 |
| Location | Reference | Harus mengacu lokasi valid | Ya | Outlet/warehouse | BR-INV-05 |
| Product | Reference | Mengacu product master | Ya | PRD-04 | BR-INV-01 |
| On-hand | Numeric | Nilai stok tercatat | Ya | Posisi stok | BR-INV-05 |
| Available | Numeric | Nilai availability | Ya | Formula final TBD | BR-INV-05 |
| Reserved | Numeric | Stok reserved | Ya | Formula final TBD | BR-INV-05 |
| In-transit | Numeric | Stok dalam transfer | Ya | Formula final TBD | BR-INV-05 |
| Damaged | Numeric | Stok rusak | Ya | Posisi stok | BR-INV-05 |
| Committed | Numeric | Stok committed | Ya | Formula final TBD | BR-INV-05 |
| Updated At | DateTime | Waktu perubahan terakhir | Ya | Traceability | BR-INV-06 |

---

## Stock Movement

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Movement ID | Identifier | Unik | Ya | Identitas movement | BR-INV-06 |
| Location | Reference | Lokasi movement | Ya | Outlet/warehouse | BR-INV-05 |
| Product | Reference | Product valid | Ya | PRD-04 | BR-INV-01 |
| Movement Type | Enum | Mengikuti source document | Ya | Enum final TBD | BR-INV-06 |
| Quantity | Numeric | Nilai perubahan stok | Ya | Positif/negatif sesuai type | BR-INV-06 |
| Source Document | Reference | Harus dapat ditelusuri | Ya | Transfer/opname/dokumen lain | BR-INV-06 |
| Actor | Reference | User/actor tercatat | Ya | Traceability | BRU-08 |
| Occurred At | DateTime | Timestamp movement | Ya | Audit | BR-INV-06 |
| Notes | Text | Keterangan tambahan | Tidak | Optional | TBD |

---

## Transfer Request

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Transfer ID | Identifier | Unik | Ya | Identitas transfer | BR-INV-07 |
| Source Location | Reference | Lokasi asal | Ya | Harus valid | BR-INV-07 |
| Destination Location | Reference | Lokasi tujuan | Ya | Tidak boleh sama jika policy melarang | BR-INV-07 |
| Product | Reference | Product valid | Ya | PRD-04 | BR-INV-07 |
| Requested Quantity | Numeric | > 0 | Ya | Jumlah diminta | BR-INV-07 |
| Requested By | Reference | Actor | Ya | Requester | BRU-08 |
| Requested At | DateTime | Timestamp | Ya | Traceability | BRU-08 |
| Status | Enum | Lifecycle transfer | Ya | Enum final TBD | BR-INV-07 |
| Approval Reference | Reference | Wajib setelah approval flow | Kondisional | PRD-16 | BR-INV-07 |

---

## Transfer Receiving

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Receiving ID | Identifier | Unik | Ya | Identitas penerimaan | BR-INV-08 |
| Transfer | Reference | Mengacu transfer asal | Ya | Traceability | BR-INV-08 |
| Shipped Quantity | Numeric | Mengacu shipment | Ya | Quantity dikirim | BR-INV-08 |
| Received Quantity | Numeric | 0 sampai shipped quantity sesuai policy | Ya | Quantity diterima | BR-INV-08 |
| Difference | Numeric | Selisih shipped vs received | Ya | Untuk discrepancy | BR-INV-09 |
| Receiving Status | Enum | Full / Partial / Rejected | Ya | Lifecycle | BR-INV-08, BR-INV-09 |
| Received By | Reference | Actor | Ya | Traceability | BRU-08 |
| Received At | DateTime | Timestamp | Ya | Traceability | BRU-08 |
| Notes | Text | Alasan discrepancy/rejection | Kondisional | Wajib bila diperlukan | BR-INV-09 |

---

## Stock Opname

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Opname ID | Identifier | Unik | Ya | Identitas opname | BR-INV-10 |
| Location | Reference | Lokasi opname | Ya | Outlet/warehouse | BR-INV-10 |
| Opname Type | Enum | Full / Cycle | Ya | BRD mewajibkan keduanya | BR-INV-10 |
| Product Scope | Reference / Collection | Item yang dihitung | Ya | Scope opname | BR-INV-10 |
| Counter | Reference | Actor | Ya | Penghitung | BRU-08 |
| Counted Quantity | Numeric | Hasil hitung | Ya | Hasil opname | BR-INV-10 |
| System Quantity | Numeric | Balance sistem | Ya | Digunakan untuk variance | BR-INV-12 |
| Variance | Numeric | Selisih | Ya | Hasil perbandingan | BR-INV-12 |
| Approval Reference | Reference | Wajib sebelum posting jika diperlukan | Kondisional | PRD-16 | BR-INV-12 |
| Status | Enum | Draft / Counting / Review / Pending Approval / Approved / Posted | Ya | Lifecycle final TBD | BR-INV-10, BR-INV-12 |

---

# Stock State

| State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Available | Stok tersedia untuk penggunaan sesuai rule | Dapat digunakan | Reserve / Commit | BR-INV-05 |
| Reserved | Stok dialokasikan/reserved | Tidak tersedia untuk allocation lain sesuai rule | Release / Commit | BR-INV-05 |
| Committed | Stok telah committed | Mengikuti business rule fulfillment | Fulfill / Release | BR-INV-05 |
| In-transit | Stok sedang dipindahkan | Belum tersedia di destination | Receive | BR-INV-05, BR-INV-08 |
| Damaged | Stok rusak | Tidak dihitung sebagai available sesuai rule | Adjustment | BR-INV-05 |
| Low Stock | Di bawah threshold | Peringatan | Review / Replenish | BR-INV-17 |
| Out of Stock | Stok habis | Peringatan / unavailable sesuai policy | Replenish | BR-INV-17 |

Catatan: hubungan matematis antar state tidak ditetapkan dalam BRD dan harus dikunci pada SRS/FRD.

---

# Transfer State

| State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Draft | Transfer sedang dibuat | Belum diproses | Edit / Submit | BR-INV-07 |
| Pending Approval | Menunggu approval | Tidak dapat dikirim | Approve / Reject | BR-INV-07 |
| Approved | Disetujui | Dapat diproses untuk shipment | Ship | BR-INV-07 |
| Shipped | Barang dikirim | Menunggu receiving | Receive | BR-INV-08 |
| Partially Received | Sebagian diterima | Menyimpan discrepancy | Receive / Resolve | BR-INV-08, BR-INV-09 |
| Received | Seluruhnya diterima | Transfer selesai | View | BR-INV-08 |
| Rejected | Penerimaan ditolak | Menyimpan alasan/selisih | Resolve | BR-INV-09 |

---

# Stock Opname State

| State | Kondisi / Data | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Draft | Opname dibuat | Belum menghitung | Start | BR-INV-10 |
| Counting | Penghitungan berlangsung | Input count | Count / Complete | BR-INV-10 |
| Review | Hasil dihitung | Variance dapat diperiksa | Recount / Submit | BR-INV-11, BR-INV-12 |
| Pending Approval | Ada variance yang memerlukan approval | Belum boleh posting | Approve / Reject | BR-INV-12 |
| Approved | Disetujui | Dapat diposting | Post | BR-INV-12 |
| Posted | Adjustment telah diposting | Stock balance berubah | View | BR-INV-12 |

---

# Forecasted Impact Metrics

## KPI-04 — Akurasi Persediaan

Target BRD:

- Selisih stok sistem dan aktual maksimal **1,5% per periode opname**.

Metode:

- Stock count versus system balance.
- Diukur setiap periode opname.

**Referensi BRD: KPI-04.**

PRD-09 menjadi modul utama yang menyediakan data untuk pengukuran KPI ini.

## KPI-03 — Penerapan Konfigurasi Pusat

PRD-09 berkontribusi pada konteks inventory yang menerima konfigurasi pusat.

Target BRD:

- Minimal **95% outlet online menerima perubahan dalam 15 menit**.

Namun mekanisme distribusi konfigurasi berada pada modul terkait organization/configuration dan integration.

**Referensi BRD: KPI-03.**

## KPI-08 — Waktu Setup Outlet Baru

Inventory menjadi salah satu domain yang perlu tersedia ketika outlet baru diaktifkan.

Target BRD:

- Maksimal **1 hari kerja setelah master data dan perangkat siap**.

**Referensi BRD: KPI-08.**

PRD-09 tidak membuat KPI baru di luar BRD.

---

# User Flow

## Alur Melihat Stock Position

1. User membuka Inventory.
2. Sistem memvalidasi organization/outlet scope.
3. User memilih lokasi.
4. User memilih product/category bila diperlukan.
5. Sistem menampilkan stock position.
6. User dapat melihat on-hand, available, reserved, in-transit, damaged, dan committed.

Flow:

```text
Inventory
 ↓
Select Location
 ↓
Select Product / Category
 ↓
Validate Scope
 ↓
Stock Position
```

**Referensi BRD: BR-INV-05, BRU-12.**

---

## Alur Stock Movement

```text
Business Document
      ↓
Validate
      ↓
Change Quantity
      ↓
Create Stock Movement
      ↓
Update Stock Position
      ↓
History / Audit
```

Setiap dokumen yang mengubah kuantitas harus menghasilkan movement yang dapat ditelusuri.

**Referensi BRD: BR-INV-06.**

---

## Alur Stock Transfer

```text
Create Transfer Request
        ↓
Submit
        ↓
Approval
   ↙          ↘
Reject       Approve
               ↓
            Shipment
               ↓
            Receiving
          ↙    ↓     ↘
      Reject Partial Full
          ↓      ↓      ↓
      Discrepancy  Stock Updated
```

**Referensi BRD: BR-INV-07, BR-INV-08, BR-INV-09.**

---

## Alur Stock Opname

```text
Create Opname
      ↓
Count
      ↓
Compare
      ↓
Variance?
 ↙          ↘
No           Yes
 ↓             ↓
Complete    Recount / Review
                ↓
          Variance Report
                ↓
             Approval
                ↓
             Approved
                ↓
               Post
```

**Referensi BRD: BR-INV-10, BR-INV-11, BR-INV-12.**

---

## Alur Low Stock Alert

```text
Stock Position
      ↓
Compare Threshold
      ↓
Below Minimum?
   ↙       ↘
 Yes       No
  ↓         ↓
Alert     Normal
```

Threshold final tidak ditentukan dalam BRD.

**Referensi BRD: BR-INV-17.**

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

- Inventory Dashboard.
- Stock Position.
- Stock Detail.
- Stock Movement History.
- Stock Movement Detail.
- Stock Adjustment.
- Transfer List.
- Create Transfer.
- Transfer Detail.
- Transfer Approval Status.
- Shipment.
- Receiving.
- Partial Receiving.
- Rejection / Discrepancy.
- Stock Opname List.
- Create Opname.
- Counting Screen.
- Blind Count.
- Recount.
- Variance Review.
- Approval Pending.
- Stock Opname Posted.
- Low Stock Alert.
- Out-of-Stock Alert.
- Empty State.
- Loading State.
- Validation Error.
- Permission / Forbidden State.

Catatan:

- Blind Count adalah **Should**.
- Low stock/out-of-stock alert adalah **Should**.
- Expiry/overstock alert dan replenishment suggestion adalah **Could**.

**Referensi BRD: BR-INV-11, BR-INV-17, BR-INV-18, BR-INV-19.**

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai Operations saya ingin melihat posisi stok setiap lokasi. | - Lokasi dapat dipilih.<br>- On-hand, available, reserved, in-transit, damaged, dan committed dapat dilihat. | TBD | High — BR-INV-05 |
| Sebagai Inventory User saya ingin setiap perubahan stok tercatat. | - Setiap dokumen yang mengubah quantity menghasilkan stock movement.<br>- Movement dapat ditelusuri ke source document. | TBD | High — BR-INV-06 |
| Sebagai Operations saya ingin membuat transfer stok antarlokasi. | - Transfer memiliki source dan destination.<br>- Transfer mengikuti approval. | TBD | High — BR-INV-07 |
| Sebagai Warehouse User saya ingin mencatat pengiriman transfer. | - Shipment dapat dibuat untuk transfer yang approved.<br>- Quantity shipped tercatat. | TBD | High — BR-INV-08 |
| Sebagai Outlet User saya ingin menerima transfer secara penuh atau parsial. | - Full receiving tersedia.<br>- Partial receiving tersedia.<br>- Selisih dapat dicatat. | TBD | High — BR-INV-08, BR-INV-09 |
| Sebagai Outlet User saya ingin menolak penerimaan jika terdapat masalah. | - Rejection dapat dicatat.<br>- Alasan/selisih dapat ditelusuri. | TBD | High — BR-INV-09 |
| Sebagai Inventory User saya ingin melakukan stock opname menyeluruh. | - Full stock opname dapat dibuat.<br>- Count dapat dicatat.<br>- Variance dapat dihitung. | TBD | High — BR-INV-10 |
| Sebagai Inventory User saya ingin melakukan cycle count. | - Cycle opname dapat dibuat berdasarkan scope item/lokasi. | TBD | High — BR-INV-10 |
| Sebagai Inventory User saya ingin melakukan blind count. | - Sistem dapat menyembunyikan system quantity dari counter sesuai konfigurasi. | TBD | Medium — BR-INV-11, Should |
| Sebagai Inventory User saya ingin melakukan recount. | - Hasil dapat dihitung ulang.<br>- Hasil recount dapat dibandingkan dengan count sebelumnya. | TBD | Medium — BR-INV-11, Should |
| Sebagai Operations saya ingin variance opname memerlukan approval sebelum posting. | - Variance report dibuat.<br>- Posting tidak dapat dilakukan sebelum approval sesuai policy. | TBD | High — BR-INV-12 |
| Sebagai Operations saya ingin mendapat peringatan stok menipis/habis. | - Threshold dapat digunakan.<br>- Sistem menampilkan alert saat stok mencapai kondisi tersebut. | TBD | Medium — BR-INV-17, Should |
| Sebagai bisnis saya ingin melihat histori stock movement. | - Movement memiliki actor, waktu, lokasi, item, quantity, dan source document. | TBD | High — BR-INV-06 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Stock Loaded | "Data stok berhasil dimuat." | Success |
| Stock Position | "Posisi stok" | Page title |
| Stock Movement | "Pergerakan stok" | Page title |
| Movement Saved | "Pergerakan stok berhasil dicatat." | Success |
| Transfer Created | "Permintaan transfer stok berhasil dibuat." | Success |
| Transfer Pending Approval | "Transfer stok menunggu persetujuan." | Pending |
| Transfer Approved | "Transfer stok disetujui." | Success |
| Transfer Rejected | "Transfer stok ditolak." | Error |
| Shipment Saved | "Pengiriman transfer berhasil dicatat." | Success |
| Receiving Saved | "Penerimaan stok berhasil dicatat." | Success |
| Partial Receiving | "Penerimaan stok sebagian berhasil dicatat." | Info |
| Receiving Discrepancy | "Terdapat selisih antara jumlah dikirim dan diterima." | Warning |
| Receiving Rejected | "Penerimaan stok ditolak." | Error |
| Opname Created | "Stock opname berhasil dibuat." | Success |
| Counting | "Silakan masukkan hasil penghitungan stok." | Instruction |
| Variance Found | "Terdapat selisih antara stok sistem dan hasil penghitungan." | Warning |
| Recount Required | "Penghitungan ulang diperlukan." | Warning |
| Approval Required | "Selisih stok memerlukan persetujuan sebelum diposting." | Approval |
| Opname Approved | "Hasil stock opname disetujui." | Success |
| Opname Posted | "Hasil stock opname berhasil diposting." | Success |
| Low Stock | "Stok produk mendekati batas minimum." | Alert |
| Out of Stock | "Produk sedang habis." | Alert |
| Product Not Found | "Produk tidak ditemukan." | Error |
| Location Not Found | "Lokasi inventory tidak ditemukan." | Error |
| Forbidden | "Anda tidak memiliki hak akses untuk melihat atau mengubah data ini." | 403 |

---

# Dependency

## Dependency dari PRD-09

### PRD-01 Authentication & Access

- Authentication.
- Session.
- Access control.

Inventory harus mengikuti role dan organization scope.

**Referensi BRD: BRU-12.**

### PRD-02 Organization & Outlet Management

- Organization.
- Region.
- Outlet.
- Warehouse.
- Location context.

PRD-02 menyediakan warehouse dan lokasi yang menjadi konteks inventory.

**Referensi BRD: BR-HQ-02.**

### PRD-03 User, Role & Permission

- Inventory permissions.
- Outlet scope.
- Approval permissions.

**Referensi BRD: BR-HQ-12, BRU-12.**

### PRD-04 Product & Catalog Management

- Product.
- Category.
- SKU.
- Barcode.
- Unit.
- Product master.

PRD-09 menggunakan product master sebagai referensi item inventory.

**Referensi BRD: BR-INV-01 s.d. BR-INV-04.**

### PRD-06 POS & Order Management

Transaksi final dapat menjadi salah satu sumber perubahan inventory sesuai business rules.

PRD-06 secara eksplisit menempatkan inventory movement dan stock calculation pada PRD-09.

**Referensi BRD: BRU-01 dan PRD-06 boundary.**

### PRD-08 Shift & Cash Management

Tidak menjadi dependency langsung untuk seluruh inventory flow, tetapi konteks POS/cashier dapat dibutuhkan untuk movement tertentu yang berasal dari transaksi outlet.

---

## Modul yang bergantung pada PRD-09

- **PRD-06 POS & Order Management**
  - Menggunakan availability/stock context.
  - Transaction final dapat memicu stock movement sesuai business rules.

- **PRD-10 Reporting & Dashboard**
  - Menggunakan stock position, movement, variance, dan inventory KPI.

- **PRD-13 F&B Operations**
  - Menggunakan inventory item/bahan sebagai bagian dari operational workflow.
  - Recipe/production tetap berada pada PRD-13.

- **PRD-14 Purchasing & Supplier**
  - Purchasing dan receiving dapat menghasilkan perubahan inventory.
  - Supplier/purchase workflow tetap berada pada PRD-14.

- **PRD-15 Finance & Reconciliation**
  - Menggunakan inventory movement dan data stok untuk kebutuhan finance/costing/reconciliation.

- **PRD-16 Approval & Audit**
  - Approval transfer dan stock variance.
  - Audit aktivitas sensitif.

- **PRD-17 Offline & Synchronization**
  - Sinkronisasi perubahan inventory yang terjadi melalui transaksi offline.

- **PRD-18 Integration Management**
  - Integrasi inventory dengan sistem eksternal bila diperlukan.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-INV-01 | HQ mengelola master product/category secara terpusat | Dependency PRD-04 |
| BR-INV-02 | HQ menetapkan harga dan periode berlaku | Out of Scope / Dependency PRD-04 |
| BR-INV-03 | HQ menetapkan tax/service charge | Out of Scope / Dependency PRD-04 |
| BR-INV-04 | Ketersediaan product per outlet dan channel | Stock Availability / Dependency |
| BR-INV-05 | Melihat on-hand, available, reserved, in-transit, damaged, committed per lokasi | Stock Position |
| BR-INV-06 | Setiap dokumen yang mengubah quantity menghasilkan stock movement yang dapat ditelusuri | Stock Movement |
| BR-INV-07 | Transfer antarlokasi melalui request dan approval | Stock Transfer |
| BR-INV-08 | Transfer mencatat shipment dan receiving termasuk partial receiving | Shipment / Receiving |
| BR-INV-09 | Transfer mendukung rejection dan receiving discrepancy | Receiving / Discrepancy |
| BR-INV-10 | Stock opname menyeluruh dan bergilir | Stock Opname |
| BR-INV-11 | Blind count dan recount | Blind Count / Recount — Should |
| BR-INV-12 | Variance report memerlukan approval sebelum posting | Variance / Approval |
| BR-INV-13 | Supplier dan purchasing terms | Out of Scope — PRD-14 |
| BR-INV-14 | Purchase order dan receiving | Out of Scope — PRD-14 |
| BR-INV-15 | Supplier return dan outstanding quantity | Out of Scope — PRD-14 |
| BR-INV-16 | Riwayat harga beli per supplier | Out of Scope — PRD-14 |
| BR-INV-17 | Alert stok menipis dan habis | Low Stock / Out-of-Stock — Should |
| BR-INV-18 | Alert expiry dan overstock | Could — bukan MVP wajib |
| BR-INV-19 | Replenishment suggestion | Could — bukan MVP wajib |
| BRU-01 | Final transaction memiliki identitas dan konteks lengkap | Traceability / Source Document |
| BRU-02 | Master data tidak mengubah nilai transaksi historis | Inventory / Transaction Boundary |
| BRU-06 | Pergerakan stok tidak boleh dihapus; koreksi hanya melalui pembalikan atau penyesuaian | Stock Movement Integrity |
| BRU-07 | Transfer stok selesai setelah lokasi tujuan mengonfirmasi penerimaan atau mencatat selisih | Stock Transfer Completion |
| BRU-08 | Aktivitas sensitif memiliki actor, alasan, waktu, nilai, approval | Adjustment / Variance / Transfer |
| BRU-12 | Akses data mengikuti role dan organization scope | Access / Security |
| PB-04 | Inventory terkait kebutuhan mengurangi selisih data dan meningkatkan keterhubungan proses | Problem Definition |
| KPI-04 | Akurasi persediaan maksimal 1,5% selisih per periode opname | Impact Metrics |
| KPI-03 | Minimal 95% outlet online menerima konfigurasi pusat dalam 15 menit | Related Dependency |
| KPI-08 | Setup outlet baru maksimal 1 hari kerja setelah master data dan device siap | Related Dependency |

---

# Prioritas Requirement

| Requirement | Prioritas BRD | Prioritas PRD |
| :---- | :---- | :---- |
| Stock Position | Must | P0 |
| Stock Movement Traceability | Must | P0 |
| Stock Transfer Request & Approval | Must | P0 |
| Shipment & Receiving | Must | P0 |
| Partial Receiving | Must | P0 |
| Rejection & Discrepancy | Must | P0 |
| Full Stock Opname | Must | P0 |
| Cycle Stock Opname | Must | P0 |
| Variance Approval Before Posting | Must | P0 |
| Blind Count | Should | P1 |
| Recount | Should | P1 |
| Low Stock / Out-of-Stock Alert | Should | P1 |
| Expiry / Overstock Alert | Could | P2 |
| Replenishment Suggestion | Could | P2 |

---

# Catatan Boundary Antar Modul

### PRD-04 Product & Catalog Management
Mengelola **apa produk itu**, kategori, SKU, barcode, price, catalog, availability, modifier, dan add-on.

### PRD-09 Inventory Management
Mengelola **berapa stok yang tersedia dan bagaimana stok berubah**, termasuk stock position, stock movement, transfer, receiving, dan stock opname.

### PRD-06 POS & Order Management
Mengelola **penjualan/order** dan menjadi salah satu sumber business transaction yang dapat memengaruhi inventory.

### PRD-13 F&B Operations
Mengelola **recipe, bahan baku, production, KDS, dan preparation workflow**.

### PRD-14 Purchasing & Supplier
Mengelola **supplier, purchase order, purchasing, penerimaan pembelian, dan supplier return**.

### PRD-15 Finance & Reconciliation
Mengelola **costing, reconciliation, settlement, accounting, dan finance reporting**.

### PRD-16 Approval & Audit
Mengelola **approval workflow dan audit trail** untuk aktivitas yang memerlukannya.

---

# Catatan Penutup

PRD-009 merupakan turunan dari **BRD Sistem POS Multicabang Terpadu v3.0 Corporate**, terutama domain **9.5 Produk, Inventaris, dan Purchasing**.

Requirement utama yang menjadi dasar:

- **BR-INV-05 — Must:** stock position per lokasi.
- **BR-INV-06 — Must:** stock movement traceability.
- **BR-INV-07 — Must:** transfer request dan approval.
- **BR-INV-08 — Must:** shipment dan receiving termasuk partial receiving.
- **BR-INV-09 — Must:** rejection dan receiving discrepancy.
- **BR-INV-10 — Must:** full dan cycle stock opname.
- **BR-INV-11 — Should:** blind count dan recount.
- **BR-INV-12 — Must:** variance report dan approval sebelum posting.
- **BR-INV-17 — Should:** low stock dan out-of-stock alert.
- **BR-INV-18 — Could:** expiry dan overstock alert.
- **BR-INV-19 — Could:** replenishment suggestion.
- **BRU-06 — Business Rule:** pergerakan stok tidak boleh dihapus; koreksi hanya melalui pembalikan atau penyesuaian.
- **BRU-07 — Business Rule:** transfer stok dinyatakan selesai setelah lokasi tujuan mengonfirmasi penerimaan atau mencatat selisih.

Requirement tersebut secara eksplisit tercantum pada BRD halaman 21–22. fileciteturn33file0L29-L65 fileciteturn33file0L68-L95

PRD ini tidak mengarang formula final untuk:

- Available.
- Reserved.
- Committed.
- In-transit.
- Damaged.
- Expected stock.
- Stock variance threshold.
- Replenishment threshold.

BRD menetapkan jenis posisi stok dan kebutuhan bisnisnya, tetapi tidak menetapkan formula teknis final. Formula dan business rules tersebut harus dikunci pada SRS/FRD.

PRD ini juga tidak memasukkan supplier/purchasing sebagai bagian utama karena BRD memisahkannya melalui BR-INV-13 s.d. BR-INV-16 dan struktur modul kita sudah menyediakan **PRD-14 Purchasing & Supplier**. fileciteturn33file0L75-L95

**Sumber utama:** BRD Sistem POS Multicabang Terpadu v3.0 Corporate, bagian 9.5 serta BR-INV-01 s.d. BR-INV-19.
