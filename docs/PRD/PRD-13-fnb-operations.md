# PRD - Unified Multibranch POS Platform - Modul F&B Operations

# [PRD-013] - F&B Operations

| MODUL | PERSONA | PLATFORM | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- | :---- |
| F&B Operations | Outlet Manager, Waiter / Service Staff, Kitchen Staff, Bar / Preparation Staff, Cashier, F&B Operations Manager | Web / POS / KDS | P0 / Must Have | Draft |

---

# DACI Framework

| Role | PIC |
| :---- | :---- |
| Driver | Product Owner / Head of Operations |
| Approver | Project Manager / Head of Operations |
| Contributor | Business Analyst, UI/UX Designer, Frontend Developer, Backend Developer, QA Engineer, F&B Operations |
| Informed | HQ / Management, Outlet Manager, Finance, Inventory, Stakeholder |

---

# Background Context

F&B Operations merupakan modul yang mengelola operasional front-of-house dan dapur pada outlet F&B.

BRD menyatakan bahwa nilai bisnis domain Operasional F&B adalah pengelolaan front-of-house dan dapur yang terstruktur sehingga pesanan tidak terlewat, waktu penyajian terkendali, dan konsumsi bahan baku dapat dihubungkan dengan harga pokok penjualan.

**Referensi BRD: bagian 9.3 — Operasional F&B.** fileciteturn42file4L321-L324

BRD menetapkan kebutuhan F&B yang mencakup:

- Area dan denah lantai outlet.
- Meja, kapasitas, dan jumlah kursi.
- Pemindahan tamu dan pesanan antar meja.
- Penggabungan meja.
- Antrean / daftar tunggu.
- Routing pesanan ke dapur, bar, atau preparation.
- Pemantauan status tiket hingga siap atau selesai.
- Modifier dan add-on.
- Bundel dan paket kombinasi.
- Penjadwalan dan ketersediaan menu per kanal.
- Penandaan menu habis.
- Recipe dan komposisi bahan baku.
- Konsumsi bahan baku dan HPP.
- Pesanan QR yang terhubung dengan meja, pembayaran, dan status preparation.
- Pesanan delivery yang terhubung dengan status dapur dan pengantaran.

Requirement tersebut tercatat sebagai **BR-FNB-01 s.d. BR-FNB-15** dengan prioritas Must / Should sesuai BRD. fileciteturn42file2L135-L178

PRD-04 Product & Catalog Management sudah menangani modifier, add-on, menu availability, scheduling, dan bundling pada level catalog. Karena itu PRD-13 berfokus pada **operational execution F&B**, termasuk table/front-of-house, kitchen routing, KDS, preparation, recipe, dan production-related flow. PRD-04 secara eksplisit menempatkan recipe, bahan baku, KDS, dan routing preparation sebagai tanggung jawab PRD-13. fileciteturn42file7L546-L563

---

# Problem Definition

## Apa problem / job yang dituju?

Operasional F&B membutuhkan koordinasi antara area layanan, meja, pesanan, dapur, bar, preparation station, dan proses penyajian.

Tanpa alur operasional yang terstruktur, pesanan dapat terlewat, status preparation tidak terlihat dengan jelas, dan konsumsi bahan baku tidak mudah dihubungkan dengan penjualan.

BRD secara langsung menyebut tujuan domain ini adalah agar pesanan tidak terlewat, waktu penyajian terkendali, dan konsumsi bahan baku dapat dihubungkan dengan HPP. fileciteturn42file4L321-L324

## Siapa yang menghadapi problem ini & seberapa penting?

- Outlet Manager.
- Waiter / Service Staff.
- Kitchen Staff.
- Bar / Preparation Staff.
- Cashier.
- F&B Operations Manager.
- Inventory / Finance sebagai consumer data operasional.

Modul ini merupakan **P0 / Must Have** karena BR-FNB-01, BR-FNB-02, BR-FNB-03, BR-FNB-06, BR-FNB-07, BR-FNB-08, dan BR-FNB-11 merupakan requirement **Must**. fileciteturn42file2L135-L167

---

# Jobs To Be Done

- Sebagai outlet, saya ingin mengelola area dan denah lantai agar kondisi operasional meja dapat direpresentasikan di sistem.
  - **Referensi BRD: BR-FNB-01.**

- Sebagai outlet, saya ingin mengelola meja beserta kapasitas dan jumlah kursi.
  - **Referensi BRD: BR-FNB-02.**

- Sebagai staff outlet, saya ingin memindahkan tamu dan pesanan antar meja.
  - **Referensi BRD: BR-FNB-03.**

- Sebagai staff outlet, saya ingin menggabungkan beberapa meja menjadi satu pesanan.
  - **Referensi BRD: BR-FNB-04.**

- Sebagai outlet, saya ingin mengelola antrean / daftar tunggu tamu.
  - **Referensi BRD: BR-FNB-05.**

- Sebagai kitchen / preparation staff, saya ingin menerima pesanan pada stasiun yang sesuai.
  - **Referensi BRD: BR-FNB-06.**

- Sebagai kitchen / preparation staff, saya ingin memantau status tiket sampai siap atau selesai.
  - **Referensi BRD: BR-FNB-07.**

- Sebagai F&B user, saya ingin menu memiliki modifier dan add-on yang dapat digunakan dalam operasional.
  - **Referensi BRD: BR-FNB-08.**

- Sebagai outlet, saya ingin menandai menu sebagai habis agar menu tersebut tidak dapat dipesan pada seluruh kanal.
  - **Referensi BRD: BR-FNB-11.**

- Sebagai F&B operations, saya ingin mengaitkan menu dengan recipe dan komposisi bahan baku.
  - **Referensi BRD: BR-FNB-12.**

- Sebagai bisnis, saya ingin penjualan menu dapat menghasilkan perhitungan konsumsi bahan baku dan HPP.
  - **Referensi BRD: BR-FNB-13.**

- Sebagai customer, saya ingin pesanan QR terhubung dengan meja, pembayaran, dan status preparation.
  - **Referensi BRD: BR-FNB-14.**

- Sebagai bisnis, saya ingin pesanan delivery terhubung dengan status dapur dan pengantaran.
  - **Referensi BRD: BR-FNB-15.**

---

# Scope of Work

## 1. Floor Area & Layout Management

Sistem harus mendukung pengelolaan area dan denah lantai outlet F&B.

Minimum scope:

- Floor / area.
- Table placement context.
- Table identification.
- Table operational status context.

**Referensi BRD: BR-FNB-01.**

BRD tidak menentukan jenis layout editor, koordinat, ukuran canvas, atau teknologi visualisasi.

---

## 2. Table Management

Sistem harus mendukung pengelolaan meja beserta:

- Nomor / identifier meja.
- Kapasitas.
- Jumlah kursi.
- Area.
- Status operasional.

**Referensi BRD: BR-FNB-02.**

---

## 3. Table & Order Transfer

Outlet harus dapat memindahkan tamu dan pesanan antar meja.

Minimum scope:

- Source table.
- Destination table.
- Order context.
- Actor.
- Transfer result.

**Referensi BRD: BR-FNB-03.**

Flow:

```text
Source Table
     ↓
Select Guest / Order
     ↓
Select Destination Table
     ↓
Validate Destination
     ↓
Transfer
     ↓
Update Table / Order Context
```

---

## 4. Table Merge

Outlet dapat menggabungkan beberapa meja menjadi satu pesanan.

**Prioritas: Should.**

**Referensi BRD: BR-FNB-04.**

PRD ini tidak menentukan apakah merge membuat table group permanen atau hanya grouping sementara untuk sesi order.

---

## 5. Queue / Waiting List

Outlet dapat mengelola antrean atau daftar tunggu tamu.

**Prioritas: Should.**

**Referensi BRD: BR-FNB-05.**

Minimum business context:

- Guest / queue reference.
- Party size.
- Queue status.
- Arrival / waiting context.
- Table assignment ketika tersedia.

Detail estimasi waktu tunggu, notification, dan reservation tidak ditentukan BRD.

---

## 6. Kitchen / Bar / Preparation Station

Sistem harus menyediakan konsep stasiun operasional untuk routing pesanan.

Station dapat berupa:

- Kitchen.
- Bar.
- Preparation.

**Referensi BRD: BR-FNB-06.**

Routing harus dapat menentukan stasiun yang sesuai berdasarkan order/menu configuration.

BRD tidak menentukan algoritma routing secara teknis.

---

## 7. Kitchen Display System (KDS)

KDS digunakan untuk mengelola tiket dan status penyiapan pesanan.

BRD mendefinisikan KDS sebagai **Kitchen Display System untuk mengelola tiket dan status penyiapan pesanan**. fileciteturn42file0L47-L55

Minimum scope:

- Kitchen ticket.
- Station context.
- Order item context.
- Preparation status.
- Ticket status.
- Ready / completed status.

**Referensi BRD: BR-FNB-06 dan BR-FNB-07.**

---

## 8. Preparation Workflow

Setiap tiket pesanan harus dapat dipantau sampai berstatus siap atau selesai.

**Referensi BRD: BR-FNB-07.**

Minimum lifecycle:

```text
New
 ↓
Queued
 ↓
Preparing
 ↓
Ready
 ↓
Completed
```

State di atas merupakan business-level model. BRD hanya menetapkan kemampuan pemantauan sampai **siap atau selesai**, sehingga state final harus dikunci pada SRS/FRD.

---

## 9. Menu Modifier & Add-on Operational Context

PRD-04 memiliki master/configuration modifier dan add-on.

PRD-13 menggunakan pilihan tersebut dalam operational order/preparation context.

Modifier dapat berupa pilihan atau tambahan pada product seperti ukuran, topping, dan tingkat gula. fileciteturn42file0L53-L55

**Referensi BRD: BR-FNB-08.**

Catatan boundary:

- Master/configuration modifier → **PRD-04**.
- Penggunaan modifier pada order/preparation → **PRD-06 + PRD-13**.

---

## 10. Bundling & Combination Package Operational Context

Menu harus mendukung bundel dan paket kombinasi.

**Prioritas: Should.**

**Referensi BRD: BR-FNB-09.**

Master bundle/package tetap berada pada Product & Catalog Management. PRD-13 hanya menangani operational interpretation ketika bundle digunakan pada proses F&B.

---

## 11. Menu Scheduling & Channel Availability

Menu dapat dijadwalkan dan dibatasi ketersediaannya per kanal penjualan.

**Prioritas: Should menurut BR-FNB-10.**

**Referensi BRD: BR-FNB-10.**

Master configuration berada pada PRD-04. PRD-13 menggunakan availability context tersebut untuk operational execution.

PRD-04 juga menetapkan availability berdasarkan outlet, sales channel, dan periode sebagai bagian dari product/catalog context. fileciteturn42file7L501-L524

---

## 12. Sold Out / Out of Stock Menu

Outlet harus dapat menandai menu sebagai habis sehingga menu tidak dapat dipesan pada seluruh kanal.

**Referensi BRD: BR-FNB-11 — Must.** fileciteturn42file2L165-L167

Flow:

```text
Menu Available
      ↓
Mark Sold Out
      ↓
Menu Unavailable
      ↓
POS / QR / Other Channel
      ↓
Cannot Order Menu
```

Boundary:

- Menu availability configuration → PRD-04.
- Operational sold-out state → PRD-13.
- Inventory stock position → PRD-09.

---

## 13. Recipe & Ingredient Composition

Setiap menu harus dapat dikaitkan dengan recipe dan komposisi bahan bakunya.

**Prioritas: Should.**

**Referensi BRD: BR-FNB-12.** fileciteturn42file3L212-L218

Minimum scope:

- Recipe.
- Menu/product reference.
- Ingredient reference.
- Quantity / composition.
- Unit context.

BRD tidak menentukan formula recipe, yield, wastage, atau unit conversion.

---

## 14. Ingredient Consumption & COGS Context

Penjualan menu harus menghasilkan perhitungan konsumsi bahan baku dan HPP.

**Prioritas: Should.**

**Referensi BRD: BR-FNB-13.** fileciteturn42file3L216-L218

PRD-13 menghasilkan operational consumption context dari recipe/menu sale.

Inventory quantity posting dan finance/accounting reconciliation tetap menjadi tanggung jawab:

- **PRD-09 Inventory Management**
- **PRD-15 Finance & Reconciliation**

PRD-09 secara eksplisit menyatakan PRD-13 mengelola recipe, bahan baku, production, KDS, dan preparation workflow, sedangkan inventory menjadi source of truth untuk posisi dan pergerakan stok. fileciteturn40file7L606-L613

---

## 15. QR Order Operational Context

Pesanan QR harus terhubung dengan:

- Meja.
- Pembayaran.
- Status preparation.

**Prioritas: Should.**

**Referensi BRD: BR-FNB-14.** fileciteturn42file3L219-L221

Boundary:

- Order → PRD-06.
- Payment → PRD-07.
- Table → PRD-13.
- Preparation status → PRD-13.

PRD-13 menyediakan operational linkage, bukan mengambil alih payment processing.

---

## 16. Delivery Order Operational Context

Pesanan delivery harus terhubung dengan:

- Status dapur.
- Status pengantaran.

**Prioritas: Should.**

**Referensi BRD: BR-FNB-15.** fileciteturn42file3L222-L223

Detail external delivery provider/integration berada di **PRD-18 Integration Management**.

---

# Out of Scope

- Product master.
  - **PRD-04 Product & Catalog Management.**

- Master modifier/add-on configuration.
  - **PRD-04.**

- Master menu catalog dan pricing.
  - **PRD-04.**

- Bundling master configuration.
  - **PRD-04.**

- Order creation dan checkout secara penuh.
  - **PRD-06 POS & Order Management.**

- Payment processing.
  - **PRD-07 Payment Management.**

- Inventory stock position dan stock movement.
  - **PRD-09 Inventory Management.**

- Purchasing dan supplier.
  - **PRD-14 Purchasing & Supplier.**

- Finance/accounting reconciliation.
  - **PRD-15 Finance & Reconciliation.**

- Approval workflow dan audit trail platform.
  - **PRD-16 Approval & Audit.**

- External delivery / marketplace integration.
  - **PRD-18 Integration Management.**

- Device registration.
  - **PRD-19 Device Management.**

- Full reporting/dashboard.
  - **PRD-10 Reporting & Dashboard.**

- Customer profile.
  - **PRD-05 Customer Management.**

- Loyalty.
  - **PRD-12 Loyalty Management.**

---

# Spesifikasi Field

## Floor Area

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Area ID | Identifier | Unik | Ya | Identifier internal | BR-FNB-01 |
| Outlet ID | Reference | Mengacu outlet | Ya | Konteks outlet | BR-FNB-01 |
| Area Name | Text | Nama area | Ya | Detail format TBD | BR-FNB-01 |
| Layout Reference | Data / Reference | Representasi denah | Kondisional | Format TBD | BR-FNB-01 |
| Status | Enum | Active / Inactive | Ya | Enum final TBD | BR-FNB-01 |

## Table

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Table ID | Identifier | Unik | Ya | Identifier internal | BR-FNB-02 |
| Area ID | Reference | Mengacu area valid | Ya | Lokasi meja | BR-FNB-01/02 |
| Table Number | Text | Identitas meja | Ya | Harus dapat dibedakan | BR-FNB-02 |
| Capacity | Numeric | Kapasitas tamu | Ya | Nilai positif | BR-FNB-02 |
| Seat Count | Numeric | Jumlah kursi | Ya | Nilai positif | BR-FNB-02 |
| Status | Enum | Operational state | Ya | Enum final TBD | BR-FNB-02 |

## Station

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Station ID | Identifier | Unik | Ya | Identifier internal | BR-FNB-06 |
| Outlet ID | Reference | Mengacu outlet | Ya | Station outlet | BR-FNB-06 |
| Station Type | Enum | Kitchen / Bar / Preparation | Ya | Mengikuti konsep BRD | BR-FNB-06 |
| Station Name | Text | Nama station | Ya | Detail format TBD | BR-FNB-06 |
| Status | Enum | Active / Inactive | Ya | Enum final TBD | BR-FNB-06 |

## Kitchen Ticket

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Ticket ID | Identifier | Unik | Ya | Identitas tiket | BR-FNB-07 |
| Order ID | Reference | Mengacu order | Ya | Order berasal dari PRD-06 | BR-FNB-06/07 |
| Station ID | Reference | Mengacu station | Ya | Hasil routing | BR-FNB-06 |
| Status | Enum | Preparation lifecycle | Ya | Enum final TBD | BR-FNB-07 |
| Created At | Date/Time | Waktu ticket dibuat | Ya | Untuk traceability | BR-FNB-07 |
| Ready At | Date/Time | Waktu siap | Kondisional | Diisi saat ready | BR-FNB-07 |
| Completed At | Date/Time | Waktu selesai | Kondisional | Diisi saat completed | BR-FNB-07 |

## Recipe

| Field | Tipe / Input | Aturan & Batasan | Wajib | Catatan | Referensi BRD |
| :---- | :---- | :---- | :---- | :---- | :---- |
| Recipe ID | Identifier | Unik | Ya | Identifier internal | BR-FNB-12 |
| Menu/Product ID | Reference | Mengacu menu/product | Ya | Product berasal PRD-04 | BR-FNB-12 |
| Ingredient ID | Reference | Mengacu bahan baku | Ya | Inventory item reference | BR-FNB-12 |
| Quantity | Numeric | Komposisi bahan | Ya | Formula/unit TBD | BR-FNB-12 |
| Unit | Reference | Satuan bahan | Ya | Mengikuti master inventory | BR-FNB-12 |
| Status | Enum | Active / Inactive | Ya | Enum final TBD | BR-FNB-12 |

### Catatan

BRD tidak memberikan schema database atau seluruh field teknis F&B. Field di atas merupakan business-level specification minimum untuk merealisasikan requirement BR-FNB dan harus dikunci pada SRS/FRD.

---

# State F&B Operations

## Table State

| State | Kondisi | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Available | Meja tersedia | Dapat digunakan untuk sesi/order baru | Assign | BR-FNB-02 |
| Occupied | Meja digunakan | Memiliki tamu/order aktif | View / Transfer | BR-FNB-02/03 |
| Reserved | Meja disiapkan untuk kebutuhan tertentu bila konfigurasi mendukung | Tidak bebas digunakan | View | Business-level, TBD |
| Inactive | Meja tidak aktif | Tidak digunakan | Activate | BR-FNB-02 |

BRD tidak secara eksplisit menetapkan seluruh enum table state. Enum final harus dikunci pada SRS/FRD.

---

## Kitchen Ticket State

| State | Kondisi | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| New | Ticket baru dibuat | Menunggu diproses | Accept / Start | BR-FNB-06/07 |
| Preparing | Sedang disiapkan | Staff mengerjakan order | Update | BR-FNB-07 |
| Ready | Pesanan siap | Dapat diteruskan ke proses berikutnya | Complete / Handover | BR-FNB-07 |
| Completed | Penyiapan selesai | Ticket selesai | View | BR-FNB-07 |

State `New`, `Preparing`, dan `Completed` merupakan turunan operational flow. BRD secara eksplisit mewajibkan status dapat dipantau hingga siap atau selesai; detail lifecycle harus dikunci pada SRS/FRD.

---

## Menu Availability State

| State | Kondisi | Perilaku | Aksi | Referensi |
| :---- | :---- | :---- | :---- | :---- |
| Available | Menu dapat dipesan | Dapat masuk order | Mark Sold Out | BR-FNB-11 |
| Sold Out | Menu habis | Tidak dapat dipesan pada seluruh kanal | Mark Available | BR-FNB-11 |

---

# Forecasted Impact Metrics

BRD tidak memberikan target numerik khusus untuk PRD-13.

Karena itu PRD ini tidak membuat target angka baru.

Metric yang dapat digunakan sebagai output operasional:

- Ticket dapat dirutekan ke station yang sesuai.
- Ticket dapat dipantau sampai ready/completed.
- Menu sold out tidak dapat dipesan.
- Table/order transfer dapat ditelusuri.
- Recipe dapat dikaitkan dengan menu.
- Consumption/HPP context dapat dihasilkan untuk kebutuhan terkait.

**Referensi utama: BR-FNB-01 s.d. BR-FNB-15.** fileciteturn42file2L135-L178

---

# User Flow

## Alur Table Management

```text
F&B Operations
      ↓
Floor / Area
      ↓
Select Table
      ↓
Create / Update Table
      ↓
Set Capacity & Seat Count
      ↓
Save
      ↓
Table Ready for Operation
```

**Referensi BRD: BR-FNB-01 dan BR-FNB-02.**

---

## Alur Transfer Tamu / Pesanan

```text
Occupied Table
      ↓
Select Guest / Order
      ↓
Select Destination Table
      ↓
Validate Destination
      ↓
Transfer
      ↓
Update Table & Order Context
```

**Referensi BRD: BR-FNB-03.**

---

## Alur Merge Table

```text
Select Table A
      +
Select Table B / C
      ↓
Validate Tables
      ↓
Merge
      ↓
Combined Order Context
```

**Referensi BRD: BR-FNB-04.**

---

## Alur Queue / Waiting List

```text
Guest Arrives
      ↓
Add to Waiting List
      ↓
Queue
      ↓
Table Available
      ↓
Assign Table
      ↓
Remove / Complete Queue Entry
```

**Referensi BRD: BR-FNB-05.**

---

## Alur Order Routing

```text
Order / Order Item
        ↓
Read Menu / Routing Context
        ↓
Determine Station
        ↓
Kitchen / Bar / Preparation
        ↓
Create Ticket
        ↓
Display on KDS
```

**Referensi BRD: BR-FNB-06.**

---

## Alur Preparation

```text
New Ticket
    ↓
Station Receives Ticket
    ↓
Preparing
    ↓
Ready
    ↓
Completed
```

**Referensi BRD: BR-FNB-07.**

---

## Alur Sold Out

```text
Menu Available
      ↓
Outlet Marks Sold Out
      ↓
System Updates Availability
      ↓
All Sales Channels
      ↓
Menu Cannot Be Ordered
```

**Referensi BRD: BR-FNB-11.**

---

## Alur Recipe

```text
Menu
  ↓
Recipe
  ↓
Ingredient Composition
  ↓
Quantity / Unit
  ↓
Save Recipe
  ↓
Recipe Ready for Operational Use
```

**Referensi BRD: BR-FNB-12.**

---

## Alur Consumption / HPP Context

```text
Menu Sold
    ↓
Identify Recipe
    ↓
Identify Ingredient Composition
    ↓
Calculate Consumption Context
    ↓
Generate HPP / Cost Context
    ↓
Inventory / Finance
```

**Referensi BRD: BR-FNB-13.**

Catatan: posting inventory dan accounting reconciliation berada pada modul masing-masing.

---

## Alur QR Order

```text
QR Order
   ↓
Identify Table
   ↓
Create / Link Order
   ↓
Payment
   ↓
Preparation Ticket
   ↓
Kitchen Status
   ↓
Ready / Completed
```

**Referensi BRD: BR-FNB-14.**

Order dan payment masing-masing tetap menjadi domain PRD-06 dan PRD-07.

---

## Alur Delivery

```text
Delivery Order
      ↓
Order Created
      ↓
Kitchen Preparation
      ↓
Kitchen Ready
      ↓
Handover
      ↓
Delivery Status
```

**Referensi BRD: BR-FNB-15.**

External delivery provider/integration tidak menjadi tanggung jawab PRD-13.

---

# Design

Figma:

Waiting UI/UX Sign-off.

Mencakup:

## Front of House

- Floor / Area Management.
- Floor Layout.
- Table Management.
- Table Detail.
- Table Status.
- Table Transfer.
- Table Merge.
- Queue / Waiting List.

## Kitchen / Preparation

- Station Management.
- KDS.
- Kitchen Ticket List.
- Ticket Detail.
- Preparation Status.
- Ready State.
- Completed State.

## Recipe

- Recipe List.
- Recipe Detail.
- Recipe Composition.
- Ingredient Selection.
- Recipe Status.

## Menu Operational State

- Menu Availability.
- Sold Out.
- Available.

## QR / Delivery Context

- QR Order Context.
- Table Context.
- Preparation Status.
- Delivery Kitchen Status.

## UI State

- Loading.
- Empty.
- Validation Error.
- Success.
- Error.
- Sold Out.
- Ticket New.
- Ticket Preparing.
- Ticket Ready.
- Ticket Completed.

---

# User Stories & Acceptance Criteria

| User Story | Acceptance Criteria | Est Points | Notes / Referensi BRD |
| :---- | :---- | :---- | :---- |
| Sebagai outlet saya ingin mengelola area dan denah lantai. | - Area dapat dibuat/diperbarui.<br>- Table dapat ditempatkan pada area.<br>- Layout dapat direpresentasikan. | TBD | High — BR-FNB-01 |
| Sebagai outlet saya ingin mengelola meja beserta kapasitas dan kursi. | - Table memiliki capacity.<br>- Table memiliki seat count.<br>- Table terkait outlet/area. | TBD | High — BR-FNB-02 |
| Sebagai staff saya ingin memindahkan tamu dan pesanan antar meja. | - Source table dipilih.<br>- Destination table divalidasi.<br>- Order context berpindah dengan benar. | TBD | High — BR-FNB-03 |
| Sebagai outlet saya ingin menggabungkan beberapa meja. | - Multiple table dapat dipilih.<br>- Combined order context terbentuk. | TBD | Medium — BR-FNB-04 |
| Sebagai outlet saya ingin mengelola antrean tamu. | - Guest dapat masuk waiting list.<br>- Queue memiliki status.<br>- Guest dapat di-assign ke table ketika tersedia. | TBD | Medium — BR-FNB-05 |
| Sebagai kitchen staff saya ingin pesanan otomatis dirutekan ke station. | - Order item memiliki routing context.<br>- Ticket dikirim ke station yang sesuai. | TBD | High — BR-FNB-06 |
| Sebagai kitchen staff saya ingin memantau status ticket. | - Ticket dapat dilihat.<br>- Status dapat berubah sesuai workflow.<br>- Ticket dapat mencapai ready/completed. | TBD | High — BR-FNB-07 |
| Sebagai F&B user saya ingin menggunakan modifier/add-on pada menu. | - Modifier/add-on dari catalog dapat digunakan.<br>- Price impact tetap mengikuti konfigurasi. | TBD | High — BR-FNB-08 |
| Sebagai outlet saya ingin menandai menu sebagai habis. | - Menu dapat ditandai sold out.<br>- Menu tidak dapat dipesan pada seluruh channel. | TBD | High — BR-FNB-11 |
| Sebagai F&B operations saya ingin mengaitkan menu dengan recipe. | - Menu memiliki recipe.<br>- Recipe memiliki ingredient composition. | TBD | Medium — BR-FNB-12 |
| Sebagai bisnis saya ingin menghitung konsumsi bahan baku dan HPP dari penjualan menu. | - Sale dapat dikaitkan dengan recipe.<br>- Consumption context dapat dihitung.<br>- HPP context tersedia untuk modul terkait. | TBD | Medium — BR-FNB-13 |
| Sebagai customer saya ingin QR order terhubung dengan meja, pembayaran, dan preparation status. | - QR order memiliki table context.<br>- Payment dapat dikaitkan.<br>- Preparation status dapat dipantau. | TBD | Medium — BR-FNB-14 |
| Sebagai bisnis saya ingin delivery order terhubung dengan kitchen dan delivery status. | - Delivery order memiliki kitchen status.<br>- Delivery status dapat ditelusuri. | TBD | Medium — BR-FNB-15 |

---

# Wording (Microcopy)

| Kondisi / Field | Wording (Bahasa Indonesia) | Catatan |
| :---- | :---- | :---- |
| Area Created | "Area berhasil dibuat." | Toast |
| Table Created | "Meja berhasil dibuat." | Toast |
| Table Updated | "Meja berhasil diperbarui." | Toast |
| Table Transfer Success | "Tamu dan pesanan berhasil dipindahkan." | Success |
| Table Merge Success | "Meja berhasil digabungkan." | Success |
| Queue Added | "Tamu berhasil ditambahkan ke daftar tunggu." | Toast |
| Queue Assigned | "Tamu berhasil mendapatkan meja." | Success |
| Ticket Created | "Pesanan berhasil dikirim ke stasiun preparation." | Success |
| Ticket Preparing | "Pesanan sedang disiapkan." | Status |
| Ticket Ready | "Pesanan siap." | Status |
| Ticket Completed | "Pesanan selesai disiapkan." | Status |
| Routing Error | "Pesanan tidak dapat diarahkan ke stasiun preparation." | Error |
| Menu Sold Out | "Menu ditandai habis dan tidak dapat dipesan." | Info |
| Menu Available | "Menu tersedia kembali." | Success |
| Recipe Saved | "Resep berhasil disimpan." | Toast |
| Recipe Updated | "Resep berhasil diperbarui." | Toast |
| Invalid Transfer | "Meja tujuan tidak dapat digunakan untuk pemindahan." | Validation |
| Invalid Merge | "Meja yang dipilih tidak dapat digabungkan." | Validation |
| Empty Queue | "Belum ada tamu dalam daftar tunggu." | Empty |
| Empty Ticket | "Belum ada tiket pesanan." | Empty |
| Empty Recipe | "Belum ada resep." | Empty |

---

# Dependency

## Dependency dari PRD-13

### PRD-01 Authentication & Access

- Authentication.
- Session.
- Access control.

### PRD-02 Organization & Outlet Management

- Organization.
- Brand.
- Region.
- Outlet.

PRD-13 membutuhkan outlet sebagai konteks operasional F&B. **Referensi BRD: BR-FNB-01 s.d. BR-FNB-15.** fileciteturn41file3L262-L264

### PRD-03 User, Role & Permission

- Permission F&B.
- Kitchen role.
- Outlet role.
- Access scope.

### PRD-04 Product & Catalog Management

Menyediakan:

- Product/menu.
- Modifier.
- Add-on.
- Bundle/package.
- Availability.
- Channel context.

PRD-04 secara eksplisit menjadi dependency PRD-13 untuk menu, modifier, add-on, dan product. fileciteturn41file2L178-L200

### PRD-06 POS & Order Management

Menyediakan:

- Order.
- Order item.
- Order type.
- Order lifecycle.
- Transaction context.

PRD-06 menyatakan detail modifier/add-on/variant mengikuti PRD-04 dan PRD-13 bila relevan. fileciteturn40file9L753-L765

### PRD-07 Payment Management

Menyediakan payment context untuk QR order.

### PRD-09 Inventory Management

Menyediakan:

- Ingredient/item inventory.
- Stock position.
- Stock movement.

PRD-09 menjadi source of truth inventory, sedangkan PRD-13 mengelola recipe, production, KDS, dan preparation workflow. fileciteturn40file7L606-L613

### PRD-18 Integration Management

Diperlukan jika delivery/marketplace menggunakan external provider.

---

# Modul yang bergantung pada PRD-13

### PRD-06 POS & Order Management

Menggunakan:

- F&B menu context.
- Modifier/add-on operational context.
- Preparation routing.
- Kitchen status.

PRD-06 secara eksplisit menempatkan kitchen display, preparation, recipe, dan production workflow pada PRD-13. fileciteturn40file3L218-L225

### PRD-09 Inventory Management

Menggunakan recipe/consumption context untuk kebutuhan inventory F&B.

### PRD-10 Reporting & Dashboard

Menggunakan:

- F&B operational data.
- Kitchen exception.
- Table/order operational data bila digunakan dalam report. fileciteturn40file8L666-L670

### PRD-15 Finance & Reconciliation

Menggunakan consumption/HPP context untuk costing dan finance.

### PRD-18 Integration Management

Menggunakan operational context untuk delivery/marketplace integration bila diperlukan.

---

# BRD Reference / Traceability

| BRD ID | Requirement / Ketentuan | Digunakan Pada PRD |
| :---- | :---- | :---- |
| BR-FNB-01 | Mengelola area dan denah lantai outlet | Floor Area & Layout |
| BR-FNB-02 | Mengelola meja, kapasitas, dan kursi | Table Management |
| BR-FNB-03 | Memindahkan tamu dan pesanan antar meja | Table / Order Transfer |
| BR-FNB-04 | Menggabungkan beberapa meja menjadi satu pesanan | Table Merge |
| BR-FNB-05 | Mengelola antrean / waiting list | Queue Management |
| BR-FNB-06 | Routing pesanan ke dapur, bar, atau preparation | Station & Routing |
| BR-FNB-07 | Memantau status tiket hingga siap/selesai | KDS & Preparation |
| BR-FNB-08 | Modifier dan add-on dengan dampak harga | Operational Modifier Context |
| BR-FNB-09 | Bundel dan paket kombinasi | Bundle Operational Context |
| BR-FNB-10 | Scheduling dan availability per channel | Menu Availability Context |
| BR-FNB-11 | Menandai menu habis di seluruh channel | Sold Out |
| BR-FNB-12 | Menu terkait recipe dan komposisi bahan | Recipe |
| BR-FNB-13 | Konsumsi bahan baku dan HPP dari penjualan menu | Consumption / COGS Context |
| BR-FNB-14 | QR order terhubung meja, pembayaran, preparation | QR Order Context |
| BR-FNB-15 | Delivery order terhubung kitchen dan delivery status | Delivery Operational Context |

Requirement tersebut berasal langsung dari tabel **9.3 Operasional F&B** pada BRD. fileciteturn42file2L135-L178

---

# Prioritas Requirement

| Requirement | Prioritas BRD | Prioritas PRD |
| :---- | :---- | :---- |
| Floor / area management | Must | P0 |
| Table management | Must | P0 |
| Table / order transfer | Must | P0 |
| Table merge | Should | P1 |
| Queue / waiting list | Should | P1 |
| Kitchen / bar / preparation routing | Must | P0 |
| KDS / preparation status | Must | P0 |
| Modifier & add-on | Must | Dependency / P0 |
| Bundling / combination package | Should | Dependency / P1 |
| Menu scheduling / channel availability | Should | Dependency / P1 |
| Sold out menu | Must | P0 |
| Recipe & ingredient composition | Should | P1 |
| Ingredient consumption & HPP | Should | P1 |
| QR order linkage | Should | P1 |
| Delivery kitchen / delivery status | Should | P1 |

---

# Boundary Antar Modul

### PRD-04 Product & Catalog Management

Memiliki master/configuration:

- Product.
- Menu.
- Modifier.
- Add-on.
- Bundle.
- Availability.
- Pricing.

PRD-13 menggunakan configuration tersebut dalam operasional.

### PRD-13 F&B Operations

Memiliki:

- Floor / area.
- Table.
- Table operational flow.
- Queue.
- Station.
- Routing.
- KDS.
- Preparation workflow.
- Sold out operational state.
- Recipe.
- Ingredient composition.
- Consumption/HPP context.
- F&B QR/delivery operational linkage.

### PRD-06 POS & Order Management

Memiliki:

- Order.
- Order item.
- Checkout.
- Order lifecycle.

PRD-13 tidak mengambil alih transaksi POS.

### PRD-09 Inventory Management

Memiliki:

- Stock position.
- Stock movement.
- Inventory source of truth.

PRD-13 menggunakan ingredient/inventory context untuk recipe dan consumption.

### PRD-07 Payment Management

Memiliki payment processing.

PRD-13 hanya menghubungkan payment context dengan QR order bila diperlukan.

### PRD-15 Finance & Reconciliation

Memiliki costing, reconciliation, accounting, dan finance reporting.

PRD-13 menyediakan operational consumption/HPP context, bukan accounting posting.

### PRD-18 Integration Management

Memiliki external delivery/marketplace integration.

PRD-13 menyediakan kitchen/delivery operational context.

---

# Catatan Penutup

PRD-013 merupakan turunan dari **BRD Sistem POS Multicabang Terpadu v3.0 Corporate**, terutama domain **9.3 Operasional F&B**.

Requirement utama:

- **BR-FNB-01 — Must:** area dan denah lantai.
- **BR-FNB-02 — Must:** meja, kapasitas, kursi.
- **BR-FNB-03 — Must:** transfer tamu/pesanan antar meja.
- **BR-FNB-04 — Should:** merge meja.
- **BR-FNB-05 — Should:** queue/waiting list.
- **BR-FNB-06 — Must:** routing ke kitchen/bar/preparation.
- **BR-FNB-07 — Must:** status ticket hingga ready/completed.
- **BR-FNB-08 — Must:** modifier dan add-on.
- **BR-FNB-09 — Should:** bundling/package.
- **BR-FNB-10 — Should:** scheduling dan channel availability.
- **BR-FNB-11 — Must:** sold out menu.
- **BR-FNB-12 — Should:** recipe dan komposisi bahan.
- **BR-FNB-13 — Should:** konsumsi bahan dan HPP.
- **BR-FNB-14 — Should:** QR order dengan meja, payment, preparation.
- **BR-FNB-15 — Should:** delivery dengan kitchen dan delivery status. fileciteturn42file2L135-L178

PRD ini sengaja **tidak mengarang detail teknis** seperti:

- PostgreSQL schema.
- Laravel model/controller/service.
- Next.js component structure.
- API endpoint.
- KDS protocol.
- Routing algorithm.
- Recipe costing formula.
- Inventory deduction formula.
- HPP calculation formula.
- Table layout engine.
- Delivery provider implementation.

Detail tersebut harus ditentukan pada SRS/FRD, API contract, data model, solution architecture, dan technical design.

**Sumber utama:** BRD Sistem POS Multicabang Terpadu v3.0 Corporate, bagian **9.3 Operasional F&B** dan requirement **BR-FNB-01 s.d. BR-FNB-15**. fileciteturn42file4L321-L353
