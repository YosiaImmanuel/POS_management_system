# FRD - Unified Multibranch POS Platform - Modul Inventory Management

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Inventory Management | PRD-09 (`docs/PRD/PRD-09-inventory-management.md`) | P0 / Must Have — Phase 1 Core POS & HQ | Draft |

**Sumber BRD:** BR-INV-04 s.d. BR-INV-12, BR-INV-17 s.d. BR-INV-19, BR-HQ-02, BRU-06, BRU-07, BRU-08, BRU-12, PB-04, KPI-04, KPI-03, KPI-08.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk posisi persediaan per lokasi, stock movement traceable, adjustment, transfer stok antarlokasi (request→approval→shipment→receiving), stock opname (full/cycle, blind count, recount, variance & approval), serta peringatan stok.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-INV-01 | Inventory Dashboard | Stock Overview | Operations / Inventory Admin | Web |
| SC-INV-02 | Stock Position | Stock Position | Operations / Inventory Admin | Web |
| SC-INV-03 | Stock Detail / Movement History | Stock Movement | Operations / Inventory Admin | Web |
| SC-INV-04 | Stock Adjustment | Inventory Adjustment | Inventory Admin / Manager | Web |
| SC-INV-05 | Transfer List | Stock Transfer | Operations / Warehouse | Web |
| SC-INV-06 | Create Transfer Request | Transfer Request | Operations / Warehouse | Web |
| SC-INV-07 | Transfer Detail / Approval Status | Transfer Approval | Operations / Manager | Web |
| SC-INV-08 | Shipment | Transfer Shipment | Warehouse User | Web |
| SC-INV-09 | Receiving (Full/Partial/Reject) | Transfer Receiving | Outlet / Warehouse User | Web |
| SC-INV-10 | Stock Opname List | Stock Opname | Inventory Admin / Counter | Web |
| SC-INV-11 | Create Opname / Counting | Stock Opname | Counter | Web |
| SC-INV-12 | Variance Review / Approval | Variance & Approval | Inventory Admin / Manager | Web |
| SC-INV-13 | Low Stock / Out-of-Stock Alert | Stock Alert | Operations | Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-INV-01 | Sistem harus menampilkan posisi stok per lokasi: on-hand, available, reserved, in-transit, damaged, committed. | Must | BR-INV-05 | — | Lokasi valid; scope akses (BRU-12). |
| FR-INV-02 | Sistem harus membuat stock movement yang dapat ditelusuri setiap dokumen mengubah kuantitas persediaan. | Must | BR-INV-06 | BRU-06 | Movement memiliki source document & actor. |
| FR-INV-03 | Sistem harus menangani adjustment stok sesuai governance dengan menghasilkan stock movement. | Must | BR-INV-06, KPI-05 | BRU-08 | Approval bila dipersyaratkan (PRD-16). |
| FR-INV-04 | Sistem harus membuat transfer request antarlokasi (source, destination, item, qty, requester). | Must | BR-INV-07 | — | Source ≠ destination bila policy melarang. |
| FR-INV-05 | Sistem harus mewajibkan approval sebelum transfer dapat diproses. | Must | BR-INV-07 | — | Approval reference wajib (PRD-16). |
| FR-INV-06 | Sistem harus mencatat shipment transfer (qty shipped, shipped at, actor). | Must | BR-INV-08 | — | Hanya transfer approved yang dapat di-ship. |
| FR-INV-07 | Sistem harus mendukung receiving full, partial, dan rejection beserta pencatatan selisih. | Must | BR-INV-08, BR-INV-09 | BRU-07 | Selisih & alasan tercatat; 0 ≤ received ≤ shipped. |
| FR-INV-08 | Sistem harus mendukung stock opname menyeluruh (full) dan bergilir (cycle). | Must | BR-INV-10 | — | Konteks lokasi, item scope, periode, counter, status. |
| FR-INV-09 | Sistem harus menghasilkan laporan selisih (variance) opname yang wajib disetujui sebelum diposting. | Must | BR-INV-12 | BRU-08 | Posting ditolak tanpa approval. |
| FR-INV-10 | Sistem harus mendukung blind count dan recount sesuai kebijakan. | Should | BR-INV-11 | — | System quantity disembunyikan sesuai config. |
| FR-INV-11 | Sistem harus memberikan peringatan stok menipis dan stok habis. | Should | BR-INV-17 | — | Threshold parameter bisnis. |
| FR-INV-12 | Sistem harus menjaga integritas movement: tidak boleh dihapus; koreksi hanya via pembalikan/penyesuaian. | Must | BRU-06 | BRU-06 | Tidak ada hard delete movement. |
| FR-INV-13 | Sistem harus menyatakan transfer selesai setelah lokasi tujuan konfirmasi penerimaan atau mencatat selisih. | Must | BRU-07 | BRU-07 | Status transfer terminal. |
| FR-INV-14 | Sistem harus menjaga akses data inventory mengikuti role & organization scope. | Must | BRU-12 | BRU-12 | Scope per lokasi/outlet. |

---

## 3. Detail Layar

### SC-INV-02 — Stock Position

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Location | Reference | Lokasi valid (outlet/warehouse) | Ya |
| Product / Category | Reference | Filter produk | Tidak |
| On-hand | Read-only | Stok tercatat | Ya |
| Available | Read-only | Formula final dikunci SRS | Ya |
| Reserved | Read-only | Formula final dikunci SRS | Ya |
| In-transit | Read-only | Stok dalam transfer | Ya |
| Damaged | Read-only | Stok rusak | Ya |
| Committed | Read-only | Formula final dikunci SRS | Ya |

Perilaku: pilih lokasi (scope validasi BRU-12) → tampil stock position & dapat menuju movement history (SC-INV-03).

### SC-INV-05/06/07/08 — Transfer Request → Approval → Shipment

| Elemen | Aturan & Validasi |
| :---- | :---- |
| Source / Destination | Lokasi valid; berbeda bila policy melarang |
| Item + Requested Qty | > 0 |
| Approval | Wajib sebelum shipment (referensi approval tersimpan) |
| Shipment | Qty shipped, shipped at, actor; hanya transfer approved |

### SC-INV-09 — Receiving

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Received Quantity | Numeric | 0 s.d. shipped quantity sesuai policy | Ya |
| Difference | Read-only | shipped − received | Ya |
| Receiving Status | Enum | Full / Partial / Rejected | Ya |
| Notes | Text | Alasan discrepancy/rejection | Kondisional |

Perilaku: konfirmasi penerimaan → status transfer terminal (BRU-07); selisih tercatat.

### SC-INV-10/11/12 — Stock Opname

| Elemen | Aturan & Validasi |
| :---- | :---- |
| Opname Type | Full / Cycle |
| Counting | Input counted qty; blind count menyembunyikan system qty (Should) |
| Variance | counted − system |
| Variance Report | Wajib sebelum approval |
| Approval → Posting | Posting hanya setelah approval (BR-INV-12) |

---

## 4. Aturan Bisnis & Perhitungan

- **BRU-06:** movement stok tidak boleh dihapus; koreksi via pembalikan/penyesuaian.
- **BRU-07:** transfer selesai setelah lokasi tujuan konfirmasi penerimaan atau mencatat selisih.
- **BRU-08:** adjustment, variance, transfer mencatat pelaku, alasan, waktu, nilai, approval.
- **Variance:** Variance = Counted Quantity − System Quantity (BR-INV-12).
- **Partial receiving:** contoh Requested 100 → Shipped 100 → Received 80 → Difference 20 (tercatat & tertelusur).
- **KPI-04:** selisih stok sistem vs aktual ≤ 1,5% per periode opname.
- Formula final untuk available/reserved/committed/in-transit, threshold variance, dan replenishment dikunci pada SRS/FRD (BRD tidak menetapkan formula teknis).

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Stock Loaded | Success | "Data stok berhasil dimuat." |
| Movement Saved | Success | "Pergerakan stok berhasil dicatat." |
| Transfer Created | Success | "Permintaan transfer stok berhasil dibuat." |
| Transfer Pending Approval | Pending | "Transfer stok menunggu persetujuan." |
| Transfer Approved | Success | "Transfer stok disetujui." |
| Transfer Rejected | Error | "Transfer stok ditolak." |
| Shipment Saved | Success | "Pengiriman transfer berhasil dicatat." |
| Receiving Saved | Success | "Penerimaan stok berhasil dicatat." |
| Partial Receiving | Info | "Penerimaan stok sebagian berhasil dicatat." |
| Receiving Discrepancy | Warning | "Terdapat selisih antara jumlah dikirim dan diterima." |
| Receiving Rejected | Error | "Penerimaan stok ditolak." |
| Opname Created | Success | "Stock opname berhasil dibuat." |
| Variance Found | Warning | "Terdapat selisih antara stok sistem dan hasil penghitungan." |
| Recount Required | Warning | "Penghitungan ulang diperlukan." |
| Approval Required | Approval | "Selisih stok memerlukan persetujuan sebelum diposting." |
| Opname Posted | Success | "Hasil stock opname berhasil diposting." |
| Low Stock | Alert | "Stok produk mendekati batas minimum." |
| Out of Stock | Alert | "Produk sedang habis." |
| Product/Location Not Found | Error | "Produk/lokasi tidak ditemukan." |
| Forbidden | Error | "Anda tidak memiliki hak akses untuk melihat atau mengubah data ini." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-INV-01 | Posisi stok 6 jenis per lokasi dapat ditampilkan. |
| FR-INV-02 | Setiap perubahan qty menghasilkan movement tertelusur ke source document. |
| FR-INV-03 | Adjustment menghasilkan movement & mengikuti governance/approval. |
| FR-INV-04/05 | Transfer dibuat dengan source/destination & wajib approval. |
| FR-INV-06 | Shipment tercatat hanya untuk transfer approved. |
| FR-INV-07 | Full/partial/reject receiving dengan selisih tercatat. |
| FR-INV-08 | Full & cycle opname dapat dijalankan. |
| FR-INV-09 | Variance report wajib approval sebelum posting. |
| FR-INV-10 | Blind count & recount tersedia sesuai kebijakan. |
| FR-INV-11 | Alert stok menipis/habis tampil saat threshold tercapai. |
| FR-INV-12 | Movement tidak dapat dihapus; koreksi via pembalikan/penyesuaian. |
| FR-INV-13 | Transfer selesai setelah konfirmasi penerimaan/selisih. |
| FR-INV-14 | Akses inventory mengikuti role & scope. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-INV-01 | PRD-09 Stock Position | BR-INV-05 |
| FR-INV-02 | PRD-09 Stock Movement | BR-INV-06 |
| FR-INV-03 | PRD-09 Adjustment | BR-INV-06, KPI-05 |
| FR-INV-04, 05 | PRD-09 Transfer Request/Approval | BR-INV-07 |
| FR-INV-06 | PRD-09 Shipment | BR-INV-08 |
| FR-INV-07 | PRD-09 Receiving | BR-INV-08, BR-INV-09 |
| FR-INV-08 | PRD-09 Stock Opname | BR-INV-10 |
| FR-INV-09 | PRD-09 Variance | BR-INV-12 |
| FR-INV-10 | PRD-09 Blind Count/Recount | BR-INV-11 |
| FR-INV-11 | PRD-09 Stock Alert | BR-INV-17 |
| FR-INV-12 | PRD-09 Movement Integrity | BRU-06 |
| FR-INV-13 | PRD-09 Transfer Completion | BRU-07 |
| FR-INV-14 | PRD-09 Access | BRU-12 |

---

## 8. Batas & Out of Scope

- Product/category/SKU/barcode/price/tax master (PRD-04).
- Order creation/checkout (PRD-06), payment (PRD-07), shift/cash (PRD-08), promo (PRD-11), loyalty (PRD-12).
- Recipe, bahan baku, production, KDS, preparation (PRD-13).
- Supplier master & purchasing workflow (PRD-14).
- Accounting posting & financial reconciliation (PRD-15).
- Approval workflow & audit trail platform (PRD-16).
- Offline sync (PRD-17), external integration (PRD-18), device management (PRD-19), monitoring/support (PRD-20).
- Expiry/overstock alert & replenishment suggestion (BR-INV-18, BR-INV-19) adalah Could, bukan MVP.

*Dokumen ini adalah turunan fungsional dari PRD-09; formula stock balance final, threshold, dan detail teknis ditentukan pada SRS/Technical Design.*