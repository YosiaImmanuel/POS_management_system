# FRD - Unified Multibranch POS Platform - Modul Purchasing & Supplier

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Purchasing & Supplier | PRD-14 (`docs/PRD/PRD-14-purchasing-supplier.md`) | P1 / Should — Phase 2 Industry Operations & Inventory | Draft |

**Sumber BRD:** BR-INV-13, BR-INV-14, BR-INV-15, BR-INV-16.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk proses pengadaan — supplier management, purchasing terms, purchase order, receiving, outstanding purchase quantity, supplier return, dan purchase price history.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-PUR-01 | Supplier List | Supplier Management | Procurement | Web |
| SC-PUR-02 | Supplier Detail / Create / Edit | Supplier Management | Procurement | Web |
| SC-PUR-03 | Purchasing Terms | Purchasing Terms | Procurement | Web |
| SC-PUR-04 | Purchase Order List | Purchase Order | Procurement / Purchasing | Web |
| SC-PUR-05 | Create Purchase Order | Purchase Order | Procurement | Web |
| SC-PUR-06 | Purchase Order Detail / Status | Purchase Order | Procurement / Purchasing | Web |
| SC-PUR-07 | Outstanding Purchase | Outstanding Quantity | Procurement | Web |
| SC-PUR-08 | Receiving List / Detail | Receiving | Warehouse / Receiving Staff | Web |
| SC-PUR-09 | PO Receiving (Full/Partial) | Receiving | Warehouse / Receiving Staff | Web |
| SC-PUR-10 | Supplier Return List / Create | Supplier Return | Warehouse / Receiving Staff | Web |
| SC-PUR-11 | Purchase Price History | Price History | Procurement / Finance | Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-PUR-01 | Sistem harus mengelola supplier sebagai master purchasing (list, create, edit, status). | Should | BR-INV-13 | — | Nama supplier wajib; status valid. |
| FR-PUR-02 | Sistem harus menyimpan purchasing terms sebagai referensi purchasing. | Should | BR-INV-13 | — | Struktur terms ditetapkan SRS/FRD. |
| FR-PUR-03 | Sistem harus membuat dan menerbitkan Purchase Order (supplier, lokasi, item, qty, harga). | Should | BR-INV-14 | — | Supplier/lokasi/item valid (PRD-04). |
| FR-PUR-04 | Sistem harus mencatat penerimaan barang berdasarkan PO (received qty, actor, timestamp). | Should | BR-INV-14 | — | Received qty valid; item berasal dari PO. |
| FR-PUR-05 | Sistem harus menampilkan outstanding quantity (ordered − received). | Should | BR-INV-15 | — | Perhitungan per item PO. |
| FR-PUR-06 | Sistem harus mencatat retur kepada supplier dengan referensi purchase/receiving. | Should | BR-INV-15 | — | Source reference & return qty valid. |
| FR-PUR-07 | Sistem harus menyimpan histori harga beli per supplier (fitur aktif bila diaktifkan). | Could | BR-INV-16 | — | Supplier + product + price + tanggal. |
| FR-PUR-08 | Sistem harus meneruskan dampak receiving/supplier return ke inventory sebagai source document (tanpa mengambil alih stock ledger). | Should | BR-INV-14, BR-INV-15 | — | Movement ke PRD-09. |
| FR-PUR-09 | Sistem harus mewajibkan approval untuk aktivitas purchasing/supplier return bila dipersyaratkan policy. | Should | BR-INV-15 | — | Approval via PRD-16. |
| FR-PUR-10 | Sistem harus menjaga akses purchasing mengikuti role & organization/outlet scope. | Should | BRU-12 | — | Scope per pengguna. |

---

## 3. Detail Layar

### SC-PUR-01/02/03 — Supplier & Purchasing Terms

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Supplier Name | Text | Identitas supplier | Ya |
| Status | Enum | Active / Inactive | Ya |
| Purchasing Terms | Structured | Payment term / lead time / min order / credit term (struktur SRS/FRD) | Kondisional |
| Notes | Text | Informasi tambahan | Tidak |

### SC-PUR-04/05/06 — Purchase Order

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Supplier | Reference | Supplier active | Ya |
| Location | Reference | Outlet/warehouse valid | Ya |
| Product / Item | Reference | Produk valid (PRD-04) | Ya |
| Ordered Quantity | Numeric | Nilai valid | Ya |
| Purchase Price | Numeric | Nilai valid; costing detail TBD | Ya |
| Status | Enum | Draft → Issued → Partially Received → Fully Received / Cancelled | Ya |

Perilaku: buat PO → issue → menunggu receiving.

### SC-PUR-08/09 — Receiving

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| PO Reference | Reference | PO valid | Ya |
| Received Quantity | Numeric | Nilai valid | Ya |
| Receiving Status | Enum | Pending / Partial / Complete | Ya |
| Received By / At | Audit | Actor & timestamp | Ya |

Perilaku: pilih PO → input received qty → catat → update outstanding → lanjut ke inventory context (PRD-09). Contoh: PO 100, received 70 → outstanding 30.

### SC-PUR-10 — Supplier Return

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Supplier | Reference | Supplier valid | Ya |
| Source Reference | Reference | Purchase/receiving valid | Ya |
| Product / Item | Reference | Item retur | Ya |
| Return Quantity | Numeric | Nilai valid | Ya |
| Reason | Text | Alasan retur | Kondisional |
| Status | Enum | Draft → Submitted → Processed / Cancelled | Ya |

### SC-PUR-11 — Purchase Price History

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Supplier | Reference | Supplier valid | Ya |
| Product / Item | Reference | Item valid | Ya |
| Purchase Price | Numeric | Harga transaksi | Ya |
| Transaction Date | Date | Tanggal transaksi | Ya |
| Purchase Reference | Reference | Referensi PO/receiving | Ya |

---

## 4. Aturan Bisnis & Perhitungan

- **Outstanding quantity (BR-INV-15):** Outstanding = Ordered Quantity − Received Quantity. Formula final & edge case dikunci SRS/FRD.
- **Receiving (BR-INV-14):** receiving tercatat berbasis PO; dampak stok diteruskan ke PRD-09 (inventory tetap source of truth stock).
- **Supplier return (BR-INV-15):** retur merujuk supplier & source purchase/receiving; approval bila dipersyaratkan (PRD-16).
- **Purchase price history (BR-INV-16):** P2/Could — histori harga beli per supplier.
- Tidak ada formula costing, accounting journal, atau approval policy yang dikarang di sini; ditentukan pada SRS.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Supplier Created / Updated | Toast | "Supplier berhasil dibuat/diperbarui." |
| Supplier Inactive | Toast | "Supplier berhasil dinonaktifkan." |
| Purchasing Terms Saved | Toast | "Ketentuan pembelian supplier berhasil disimpan." |
| PO Created | Toast | "Purchase order berhasil dibuat." |
| PO Issued | Success | "Purchase order berhasil diterbitkan." |
| Receiving Saved | Success | "Penerimaan barang berhasil dicatat." |
| Partial Receiving | Info | "Penerimaan barang sebagian berhasil dicatat." |
| Fully Received | Success | "Seluruh barang pada purchase order telah diterima." |
| Outstanding Quantity | Info | "Masih terdapat kuantitas yang belum diterima." |
| Supplier Return Created | Toast | "Retur ke supplier berhasil dicatat." |
| Invalid Quantity | Validation | "Jumlah yang dimasukkan tidak valid." |
| Supplier / PO Not Found | Error | "Supplier/purchase order tidak ditemukan." |
| Empty Supplier / PO / Receiving / Return / Price History | Empty | "Belum ada …" |
| Forbidden | Error | "Anda tidak memiliki hak akses untuk melihat atau mengubah data ini." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-PUR-01 | Supplier dapat dibuat/dilihat/diperbarui; status dapat dikelola. |
| FR-PUR-02 | Purchasing terms dapat disimpan & digunakan sebagai referensi. |
| FR-PUR-03 | PO dapat dibuat & diterbitkan dengan supplier/lokasi/item/qty/harga. |
| FR-PUR-04 | Receiving tercatat mengacu PO dengan actor & timestamp. |
| FR-PUR-05 | Outstanding quantity dapat diketahui. |
| FR-PUR-06 | Supplier return tercatat dengan source reference, item, qty, status. |
| FR-PUR-07 | Purchase price history dapat ditampilkan bila diaktifkan. |
| FR-PUR-08 | Dampak receiving/return diteruskan ke inventory sebagai source document. |
| FR-PUR-09 | Approval diterapkan bila dipersyaratkan. |
| FR-PUR-10 | Akses purchasing mengikuti role & scope. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-PUR-01, 02 | PRD-14 Supplier & Terms | BR-INV-13 |
| FR-PUR-03 | PRD-14 Purchase Order | BR-INV-14 |
| FR-PUR-04 | PRD-14 Receiving | BR-INV-14 |
| FR-PUR-05 | PRD-14 Outstanding Quantity | BR-INV-15 |
| FR-PUR-06 | PRD-14 Supplier Return | BR-INV-15 |
| FR-PUR-07 | PRD-14 Price History | BR-INV-16 |
| FR-PUR-08 | PRD-14 Inventory Boundary | BR-INV-14, BR-INV-15 |
| FR-PUR-09 | PRD-14 Approval Dependency | BR-INV-15 |
| FR-PUR-10 | PRD-14 Access | BRU-12 |

---

## 8. Batas & Out of Scope

- Product/category/SKU/barcode/catalog/pricing master (PRD-04).
- Stock position, stock movement, transfer, opname, adjustment (PRD-09).
- Recipe/production/KDS/preparation (PRD-13), payment (PRD-07), accounting/reconciliation/finance reporting (PRD-15), approval engine (PRD-16), integrasi supplier eksternal (PRD-18), device management (PRD-19).
- Detail teknis: schema, enum final, formula outstanding/costing, journal, approval policy → SRS/Technical Design.

*Dokumen ini adalah turunan fungsional dari PRD-14; detail teknis ditentukan pada SRS/Technical Design.*