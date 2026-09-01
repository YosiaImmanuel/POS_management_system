# FRD - Unified Multibranch POS Platform - Modul POS & Order Management

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| POS & Order Management | PRD-06 (`docs/PRD/PRD-06-pos-order-management.md`) | P0 / Must Have — Phase 1 Core POS & HQ | Draft |

**Sumber BRD:** BR-POS-01 s.d. BR-POS-24, BR-POS-25 s.d. BR-POS-27 (related operational), BRU-01 s.d. BRU-05, BRU-08, BRU-11, BRU-12, PB-03, KPI-10, NBR-03.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk lifecycle order dan transaksi POS — pembuatan order dari berbagai kanal, product lookup/barcode, manajemen item, hold/resume, split bill, split payment entry, merge, transfer, refund/void context, kalkulasi transaksi yang konsisten, receipt, dan konteks aktivitas sensitif.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-POS-01 | POS Main Screen | Order Creation | Cashier | POS Web |
| SC-POS-02 | Product Search & Barcode | Product Lookup | Cashier | POS Web |
| SC-POS-03 | Order Cart / Order Detail | Item Management | Cashier | POS Web |
| SC-POS-04 | Order Type Selection | Order Creation | Cashier | POS Web |
| SC-POS-05 | Hold Order | Hold & Resume | Cashier | POS Web |
| SC-POS-06 | Held Orders List | Hold & Resume | Cashier | POS Web |
| SC-POS-07 | Resume Order | Hold & Resume | Cashier | POS Web |
| SC-POS-08 | Split Bill | Split Bill | Cashier | POS Web |
| SC-POS-09 | Merge Order | Merge Order | Cashier | POS Web |
| SC-POS-10 | Split Payment entry | Split Payment | Cashier | POS Web |
| SC-POS-11 | Checkout / Payment status | Checkout | Cashier | POS Web |
| SC-POS-12 | Transaction Success | Finalisasi | Cashier | POS Web |
| SC-POS-13 | Receipt Preview / Print / Digital | Receipt | Cashier | POS Web |
| SC-POS-14 | Refund | Refund & Void Context | Cashier / Manager | POS Web |
| SC-POS-15 | Void | Refund & Void Context | Cashier / Manager | POS Web |
| SC-POS-16 | Sensitive Action / Approval | Sensitive Context | Cashier / Manager | POS Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-POS-01 | Sistem harus mengidentifikasi outlet, register, business date, dan cashier sebagai konteks transaksi. | Must | BRU-01, BRU-11 | — | Konteks wajib tersedia saat POS dibuka. |
| FR-POS-02 | Sistem harus membuat order dine-in, takeaway, pickup, dan delivery dalam satu alur. | Must | BR-POS-01, BR-POS-02, BR-POS-03 | — | Order type wajib dipilih. |
| FR-POS-03 | Sistem harus menerima order QR ordering dan marketplace ke dalam alur order yang sama tanpa input ulang. | Should | BR-POS-04, BR-POS-05 | — | Source channel tercatat. |
| FR-POS-04 | Sistem harus mencari produk berdasarkan nama, kode, dan barcode. | Must | BR-POS-07 | — | Hasil pencarian akurat & cepat. |
| FR-POS-05 | Sistem harus memproses checkout retail berbasis pemindaian barcode. | Must | BR-POS-06 | — | Barcode valid & produk aktif. |
| FR-POS-06 | Sistem harus menambah, mengubah, dan menghapus item serta quantity sebelum finalisasi. | Must | BR-POS-09 | — | Quantity valid sesuai aturan produk. |
| FR-POS-07 | Sistem harus menahan (hold) dan melanjutkan (resume) order tanpa kehilangan data. | Must | BR-POS-08 | — | State transisi Draft↔Held. |
| FR-POS-08 | Sistem harus memisahkan satu order menjadi beberapa bill (split bill). | Must | BR-POS-10 | — | Total seluruh bill = total order. |
| FR-POS-09 | Sistem harus menyediakan entry point split payment dengan lebih dari satu metode. | Must | BR-POS-11 | — | Alokasi per metode valid. |
| FR-POS-10 | Sistem harus menggabungkan beberapa order menjadi satu tagihan (merge). | Should | BR-POS-12 | — | Order terpilih valid. |
| FR-POS-11 | Sistem harus mendukung transfer order/item antar meja maupun antar kasir. | Should | BR-POS-13 | — | Konteks baru valid. |
| FR-POS-12 | Sistem harus menyediakan entry point refund penuh/parsial dengan referensi transaksi asal, terpisah dari void. | Must | BR-POS-14, BRU-03, BRU-04 | BRU-04 | Referensi transaksi asal wajib. |
| FR-POS-13 | Sistem harus menyediakan void transaksi sesuai policy/approval, terpisah dari refund. | Must | BR-POS-15 | BRU-04 | Approval sesuai kewenangan. |
| FR-POS-14 | Sistem harus menghitung harga, diskon, pajak, service charge, tip, dan pembulatan secara konsisten di semua output. | Must | BR-POS-21, BRU-05 | BRU-05 | Nilai identik di POS/struk/laporan/akuntansi. |
| FR-POS-15 | Sistem harus mencetak struk dan menelusurinya kembali ke transaksi asal. | Must | BR-POS-22, BR-POS-24 | — | Traceability transaksi. |
| FR-POS-16 | Sistem harus mengirim struk digital melalui kanal yang disetujui. | Should | BR-POS-23 | — | Kanal valid. |
| FR-POS-17 | Sistem harus mewajibkan alasan dan/atau approval untuk aktivitas sensitif (refund, void, discount override, cash payout). | Must | BR-POS-25, BRU-08 | BRU-08 | Alasan & approval tercatat. |
| FR-POS-18 | Sistem harus menampilkan aktivitas sensitif pada exception report. | Must | BR-POS-26 | — | Data masuk ke report. |
| FR-POS-19 | Sistem harus menyimpan snapshot nilai (unit price, diskon, pajak, SC) pada transaksi final agar tidak berubah oleh master. | Must | BRU-02 | BRU-02 | Nilai transaksi tetap. |

---

## 3. Detail Layar

### SC-POS-01/02 — POS Main + Product Search

| Elemen | Aturan & Validasi |
| :---- | :---- |
| Konteks aktif | Outlet, register, business date, cashier (read-only header) |
| Order Type | Dine-in / Takeaway / Pickup / Delivery — wajib pilih |
| Search | Nama / kode / barcode |
| Barcode scan | Scanner input → cari produk → tambah ke order |
| Hasil pencarian | Produk aktif sesuai availability outlet/kanal |

### SC-POS-03 — Order Cart / Detail

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Product | Reference | Mengacu katalog PRD-04 | Ya |
| Quantity | Numeric | Valid sesuai aturan produk | Ya |
| Unit Price | Snapshot | Tidak berubah karena master update (BRU-02) | Ya |
| Discount / Tax / SC | Kondisional | Mengikuti rule yang berlaku | — |
| Item Total | Numeric | Hasil kalkulasi tertelusur | Ya |

### SC-POS-05/06/07 — Hold & Resume

- Hold: simpan order → state Held.
- Daftar held order: dapat ditemukan kembali.
- Resume: buka order → state Draft, data utuh.

### SC-POS-08 — Split Bill

- Alokasikan item/amount ke beberapa bill.
- Validasi: total seluruh bill = total order.
- Setiap bill diproses payment secara terpisah (PRD-07).

### SC-POS-09 — Merge Order

- Pilih beberapa order → gabung menjadi satu tagihan.
- Validasi: order terpilih valid untuk digabung.

### SC-POS-10/11 — Split Payment & Checkout

- Alokasikan amount ke ≥ 2 metode pembayaran.
- Total alokasi = nilai bill.
- Payment process engine → PRD-07.

### SC-POS-12/13 — Success & Receipt

- State Paid/Final setelah payment sukses.
- Preview struk, print, kirim digital (Should).
- Setiap struk dapat ditelusuri ke transaksi asal.

### SC-POS-14/15/16 — Refund / Void / Sensitive Action

- Refund full/partial → referensi transaksi asal → policy/approval.
- Void → policy/approval sesuai kewenangan.
- Aktivitas sensitif wajib alasan & approval → exception report.

---

## 4. Aturan Bisnis & Perhitungan

- **Kalkulasi konsisten (BR-POS-21, BRU-05):** harga, diskon, pajak, service charge, tip, pembulatan harus identik di POS, struk, laporan, dan pencatatan akuntansi.
- **Snapshot (BRU-02):** nilai item tersimpan sebagai snapshot; perubahan master tidak mengubah transaksi final.
- **Refund vs Void (BRU-04):** dua proses berbeda; dilaporkan terpisah.
- **Sensitive (BRU-08):** refund, void, discount override, cash payout mencatat pelaku, alasan, waktu, nilai, approval.
- **Business date (BRU-11):** dapat berbeda dari tanggal kalender; mengikuti outlet.
- Formula teknis detail (rumus pajak/SC/pembulatan) ditentukan pada SRS.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Order Created | Toast | "Pesanan berhasil dibuat." |
| Item Added | Toast | "Produk berhasil ditambahkan." |
| Order Held | Toast | "Pesanan berhasil ditahan." |
| Order Resumed | Toast | "Pesanan berhasil dilanjutkan." |
| Empty Cart | Empty | "Belum ada produk dalam pesanan." |
| Product Not Found | Search | "Produk tidak ditemukan." |
| Invalid Quantity | Validation | "Jumlah produk tidak valid." |
| Split Bill Success | Success | "Pesanan berhasil dibagi menjadi beberapa tagihan." |
| Merge Order Success | Success | "Pesanan berhasil digabungkan." |
| Payment Pending | Payment | "Menunggu pembayaran." |
| Transaction Success | Success | "Transaksi berhasil diselesaikan." |
| Receipt Printed | Success | "Struk berhasil dicetak." |
| Refund Success | Success | "Refund berhasil diproses." |
| Void Success | Success | "Transaksi berhasil dibatalkan." |
| Refund/Void Requires Approval | Approval | "…memerlukan persetujuan sesuai kewenangan." |
| Transaction Not Found | Error | "Transaksi tidak ditemukan." |
| Original Transaction Required | Refund | "Transaksi asal diperlukan untuk proses ini." |
| Sensitive Action | Approval | "Tindakan ini memerlukan alasan dan/atau persetujuan." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-POS-01 | Konteks outlet/register/business date/cashier teridentifikasi saat POS dibuka. |
| FR-POS-02 | Order dine-in/takeaway/pickup/delivery dapat dibuat dalam satu alur. |
| FR-POS-03 | Order QR & marketplace diterima tanpa input ulang; source tercatat. |
| FR-POS-04/05 | Pencarian nama/kode/barcode & barcode checkout bekerja. |
| FR-POS-06 | Add/edit/delete item & quantity tersedia sebelum finalisasi. |
| FR-POS-07 | Hold/resume tanpa kehilangan data. |
| FR-POS-08/09/10 | Split bill, split payment entry, merge dapat dijalankan. |
| FR-POS-11 | Transfer order/item antar meja/kasir tersedia. |
| FR-POS-12/13 | Refund full/partial & void direferensikan & tercatat terpisah. |
| FR-POS-14 | Nilai kalkulasi identik di semua output transaksi. |
| FR-POS-15/16 | Receipt dapat dicetak/dikirim & ditelusuri ke transaksi asal. |
| FR-POS-17/18 | Aktivitas sensitif memerlukan alasan/approval & tampil di exception report. |
| FR-POS-19 | Nilai transaksi final tidak berubah oleh perubahan master. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-POS-01 | PRD-06 Transaction Identity | BRU-01, BRU-11 |
| FR-POS-02 | PRD-06 Order Creation | BR-POS-01, BR-POS-02, BR-POS-03 |
| FR-POS-03 | PRD-06 Order Source | BR-POS-04, BR-POS-05 |
| FR-POS-04, 05 | PRD-06 Product Lookup | BR-POS-06, BR-POS-07 |
| FR-POS-06 | PRD-06 Item Management | BR-POS-09 |
| FR-POS-07 | PRD-06 Hold & Resume | BR-POS-08 |
| FR-POS-08, 09, 10 | PRD-06 Split/Merge | BR-POS-10, BR-POS-11, BR-POS-12 |
| FR-POS-11 | PRD-06 Transfer | BR-POS-13 |
| FR-POS-12, 13 | PRD-06 Refund & Void | BR-POS-14, BR-POS-15, BRU-03, BRU-04 |
| FR-POS-14 | PRD-06 Calculation | BR-POS-21, BRU-05 |
| FR-POS-15, 16 | PRD-06 Receipt | BR-POS-22, BR-POS-23, BR-POS-24 |
| FR-POS-17, 18 | PRD-06 Sensitive Context | BR-POS-25, BR-POS-26, BRU-08 |
| FR-POS-19 | PRD-06 Traceability | BRU-02 |

---

## 8. Batas & Out of Scope

- Product/category/SKU/barcode master (PRD-04), customer profile (PRD-05), payment engine (PRD-07), shift/cash (PRD-08), inventory movement (PRD-09), promo rule engine (PRD-11), loyalty (PRD-12), kitchen display/preparation (PRD-13), accounting posting (PRD-15), approval workflow platform (PRD-16), offline sync (PRD-17), integrasi eksternal (PRD-18), device registration (PRD-19).
- Detail payment processing, approval workflow, offline sync, dan integrasi API → modul masing-masing / SRS.
- Target waktu respons jam sibuk (NBR-03) dikunci pada SRS.

*Dokumen ini adalah turunan fungsional dari PRD-06; detail teknis ditentukan pada SRS/Technical Design.*