# FRD - Unified Multibranch POS Platform - Modul F&B Operations

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| F&B Operations | PRD-13 (`docs/PRD/PRD-13-fnb-operations.md`) | P0 / Must Have — Phase 2 Industry Operations & Inventory | Draft |

**Sumber BRD:** BR-FNB-01 s.d. BR-FNB-15, BR-POS-09 (relevansi modifier/order), BRU-08.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk operasional F&B — floor/area & layout, table management, transfer & merge table, queue/waiting list, routing ke station, KDS, preparation workflow, sold out menu, recipe & komposisi bahan, konsumsi bahan/HPP context, serta linkage QR order dan delivery.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-FNB-01 | Floor / Area Management | Floor Area & Layout | Outlet Manager | Web |
| SC-FNB-02 | Floor Layout | Floor Area & Layout | Outlet Manager | Web |
| SC-FNB-03 | Table List / Detail | Table Management | Outlet Manager | Web |
| SC-FNB-04 | Table Transfer | Table & Order Transfer | Waiter / Service Staff | POS |
| SC-FNB-05 | Table Merge | Table Merge | Waiter / Service Staff | POS |
| SC-FNB-06 | Queue / Waiting List | Queue / Waiting List | Outlet Manager / Service Staff | Web / POS |
| SC-FNB-07 | Station Management | Station & Routing | Outlet Manager | Web |
| SC-FNB-08 | KDS (Ticket List) | KDS & Preparation | Kitchen Staff | KDS |
| SC-FNB-09 | Ticket Detail | KDS & Preparation | Kitchen Staff | KDS |
| SC-FNB-10 | Menu Sold Out / Availability | Sold Out Menu | Outlet Manager / Kitchen | POS / Web |
| SC-FNB-11 | Recipe List / Detail | Recipe & Composition | F&B Operations Manager | Web |
| SC-FNB-12 | QR Order Context | QR Order Linkage | Customer / Outlet | POS / QR |
| SC-FNB-13 | Delivery Kitchen Context | Delivery Operational Context | Outlet / Kitchen | Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-FNB-01 | Sistem harus mengelola area dan denah lantai outlet (buat/ubah/lihat, status). | Must | BR-FNB-01 | — | Area wajib terkait outlet; nama wajib. |
| FR-FNB-02 | Sistem harus mengelola meja dengan nomor, kapasitas, kursi, area, dan status operasional. | Must | BR-FNB-02 | — | Capacity & seat count > 0; table terkait area valid. |
| FR-FNB-03 | Sistem harus memindahkan tamu dan pesanan antar meja dengan validasi meja tujuan. | Must | BR-FNB-03 | — | Destination table valid & dapat menerima transfer. |
| FR-FNB-04 | Sistem harus menggabungkan beberapa meja menjadi satu konteks pesanan. | Should | BR-FNB-04 | — | Table terpilih valid untuk digabung. |
| FR-FNB-05 | Sistem harus mengelola antrean/daftar tunggu tamu sampai penugasan meja. | Should | BR-FNB-05 | — | Party size & queue status valid. |
| FR-FNB-06 | Sistem harus merutekan pesanan/item ke station yang sesuai (kitchen, bar, preparation). | Must | BR-FNB-06 | — | Station valid & aktif. |
| FR-FNB-07 | Sistem harus menampilkan tiket di KDS dan memantau status sampai ready/completed. | Must | BR-FNB-07 | — | Lifecycle New→…→Ready/Completed. |
| FR-FNB-08 | Sistem harus memungkinkan penggunaan modifier & add-on pada order sesuai konfigurasi catalog. | Must | BR-FNB-08 | — | Dampak harga mengikuti PRD-04. |
| FR-FNB-09 | Sistem harus mendukung menu bundle/paket kombinasi dalam konteks operasional. | Should | BR-FNB-09 | — | Bundle master dari PRD-04. |
| FR-FNB-10 | Sistem harus menerapkan jadwal & ketersediaan menu per kanal pada eksekusi order. | Should | BR-FNB-10 | — | Availability config dari PRD-04. |
| FR-FNB-11 | Sistem harus menandai menu habis (sold out) sehingga tidak dapat dipesan di seluruh kanal. | Must | BR-FNB-11 | — | State Available ↔ Sold Out. |
| FR-FNB-12 | Sistem harus mengaitkan menu dengan recipe dan komposisi bahan baku. | Should | BR-FNB-12 | — | Ingredient & unit valid (PRD-09). |
| FR-FNB-13 | Sistem harus menghasilkan konsumsi bahan baku & konteks HPP dari penjualan menu. | Should | BR-FNB-13 | — | Consumption context ke PRD-09/PRD-15. |
| FR-FNB-14 | Sistem harus menghubungkan pesanan QR dengan meja, pembayaran, dan status preparation. | Should | BR-FNB-14 | — | Linkage meja & order valid. |
| FR-FNB-15 | Sistem harus menghubungkan pesanan delivery dengan status dapur dan pengantaran. | Should | BR-FNB-15 | — | Kitchen status per delivery order. |

---

## 3. Detail Layar

### SC-FNB-01/02/03 — Floor / Table / Layout

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Area Name | Text | Nama area, unik per outlet | Ya |
| Layout Reference | Data/Reference | Representasi denah | Kondisional |
| Table Number | Text | Harus dapat dibedakan dalam area | Ya |
| Capacity | Numeric | > 0 | Ya |
| Seat Count | Numeric | > 0 | Ya |
| Area | Reference | Area valid | Ya |
| Status | Enum | Available / Occupied / Reserved* / Inactive (*TBD) | Ya |

Perilaku: buat area → tempatkan meja → set kapasitas/kursi → simpan → meja siap operasional.

### SC-FNB-04/05 — Transfer & Merge

- Transfer: source table → pilih guest/order → pilih destination → validasi → transfer → update konteks.
- Merge: pilih tabel A + B/C → validasi → merge → combined order context.

### SC-FNB-06 — Queue / Waiting List

| Elemen | Aturan & Validasi |
| :---- | :---- |
| Guest / Queue Reference | Identitas tamu |
| Party Size | Jumlah tamu |
| Queue Status | Menunggu / Ditugaskan |
| Table Assignment | Ketika meja tersedia |

### SC-FNB-07/08/09 — Station & KDS

- Station: Kitchen / Bar / Preparation, terkait outlet, status aktif.
- Routing: baca order item + routing context → tentukan station → buat tiket → tampil KDS.
- Preparation lifecycle: New → Queued → Preparing → Ready → Completed.

### SC-FNB-10 — Menu Sold Out

| State | Perilaku |
| :---- | :---- |
| Available | Dapat dipesan di seluruh kanal |
| Sold Out | Tidak dapat dipesan di seluruh kanal |

### SC-FNB-11 — Recipe

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Menu / Product | Reference | Produk valid (PRD-04) | Ya |
| Ingredient | Reference | Bahan baku valid (PRD-09) | Ya |
| Quantity | Numeric | Komposisi bahan | Ya |
| Unit | Reference | Satuan bahan | Ya |
| Status | Enum | Active / Inactive | Ya |

### SC-FNB-12/13 — QR & Delivery Context

- QR order: identifikasi meja → buat/link order (PRD-06) → payment (PRD-07) → ticket preparation → status kitchen → ready/completed.
- Delivery order: kitchen status → ready → handover → delivery status (detail provider di PRD-18).

---

## 4. Aturan Bisnis & Perhitungan

- **Routing (BR-FNB-06):** order item dirutekan ke station sesuai konfigurasi menu; tiket dibuat di station tujuan.
- **Lifecycle (BR-FNB-07):** status tiket dapat dipantau sampai Ready/Completed; state final dikunci SRS.
- **Sold out (BR-FNB-11):** menu sold out tidak dapat dipesan pada seluruh kanal (POS, QR, lainnya).
- **Recipe (BR-FNB-12):** recipe = kaitan menu → ingredient → quantity/unit; formula yield/wastage/unit conversion dikunci SRS.
- **Consumption/HPP (BR-FNB-13):** PRD-13 menghasilkan consumption context; posting inventory (PRD-09) & accounting (PRD-15) di modul masing-masing.
- Tidak ada formula teknis KDS, routing algorithm, maupun recipe costing yang dikunci di sini (diserahkan ke SRS).

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Area Created | Toast | "Area berhasil dibuat." |
| Table Created / Updated | Toast | "Meja berhasil dibuat/diperbarui." |
| Table Transfer Success | Success | "Tamu dan pesanan berhasil dipindahkan." |
| Table Merge Success | Success | "Meja berhasil digabungkan." |
| Queue Added | Toast | "Tamu berhasil ditambahkan ke daftar tunggu." |
| Queue Assigned | Success | "Tamu berhasil mendapatkan meja." |
| Ticket Created | Success | "Pesanan berhasil dikirim ke stasiun preparation." |
| Ticket Ready / Completed | Status | "Pesanan siap/selesai disiapkan." |
| Routing Error | Error | "Pesanan tidak dapat diarahkan ke stasiun preparation." |
| Menu Sold Out | Info | "Menu ditandai habis dan tidak dapat dipesan." |
| Menu Available | Success | "Menu tersedia kembali." |
| Recipe Saved / Updated | Toast | "Resep berhasil disimpan/diperbarui." |
| Invalid Transfer / Merge | Validation | "Meja tujuan/tabel yang dipilih tidak dapat digunakan." |
| Empty Queue / Ticket / Recipe | Empty | "Belum ada tamu/tiket/resep." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-FNB-01 | Area dapat dibuat/diperbarui; meja dapat ditempatkan pada area; layout dapat direpresentasikan. |
| FR-FNB-02 | Meja memiliki kapasitas, kursi, area, status; terkait outlet. |
| FR-FNB-03 | Transfer tamu/pesanan antar meja berhasil dengan validasi. |
| FR-FNB-04 | Beberapa meja dapat digabung menjadi satu konteks pesanan. |
| FR-FNB-05 | Guest dapat masuk waiting list, memiliki status, dan di-assign ke meja. |
| FR-FNB-06 | Order item dirutekan ke station yang sesuai; tiket dibuat. |
| FR-FNB-07 | Tiket dapat dipantau sampai ready/completed. |
| FR-FNB-08 | Modifier/add-on dapat digunakan sesuai konfigurasi; dampak harga mengikuti catalog. |
| FR-FNB-09 | Bundle/paket dapat digunakan dalam operasional. |
| FR-FNB-10 | Kewajiban availability per kanal diterapkan pada eksekusi order. |
| FR-FNB-11 | Menu sold out tidak dapat dipesan di seluruh kanal; dapat kembali available. |
| FR-FNB-12 | Menu memiliki recipe dengan komposisi ingredient & unit. |
| FR-FNB-13 | Penjualan menu menghasilkan consumption & HPP context. |
| FR-FNB-14 | QR order terhubung meja, payment, dan preparation status. |
| FR-FNB-15 | Delivery order terhubung kitchen & delivery status. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-FNB-01 | PRD-13 Floor Area | BR-FNB-01 |
| FR-FNB-02 | PRD-13 Table Management | BR-FNB-02 |
| FR-FNB-03, 04 | PRD-13 Transfer & Merge | BR-FNB-03, BR-FNB-04 |
| FR-FNB-05 | PRD-13 Queue | BR-FNB-05 |
| FR-FNB-06, 07 | PRD-13 Station & KDS | BR-FNB-06, BR-FNB-07 |
| FR-FNB-08 | PRD-13 Modifier Context | BR-FNB-08 |
| FR-FNB-09, 10 | PRD-13 Bundle & Availability | BR-FNB-09, BR-FNB-10 |
| FR-FNB-11 | PRD-13 Sold Out | BR-FNB-11 |
| FR-FNB-12, 13 | PRD-13 Recipe & COGS Context | BR-FNB-12, BR-FNB-13 |
| FR-FNB-14 | PRD-13 QR Order Context | BR-FNB-14 |
| FR-FNB-15 | PRD-13 Delivery Context | BR-FNB-15 |

---

## 8. Batas & Out of Scope

- Product/master modifier/add-on/menu catalog/pricing/bundling master → PRD-04.
- Order creation/checkout penuh → PRD-06; payment processing → PRD-07.
- Stock position & movement (PRD-09), purchasing/supplier (PRD-14), finance/accounting reconciliation (PRD-15), approval workflow (PRD-16), external delivery/marketplace integration (PRD-18), device registration (PRD-19), full reporting (PRD-10), customer profile (PRD-05), loyalty (PRD-12).
- Detail teknis: KDS protocol, routing algorithm, recipe costing formula, inventory deduction formula, layout engine, delivery provider implementation → SRS/Technical Design.

*Dokumen ini adalah turunan fungsional dari PRD-13; detail teknis ditentukan pada SRS/Technical Design.*