# FRD - Unified Multibranch POS Platform - Modul Payment Management

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Payment Management | PRD-07 (`docs/PRD/PRD-07-payment-management.md`) | P0 / Must Have — Phase 1 Core POS & HQ | Draft |

**Sumber BRD:** BR-POS-11, BR-POS-14, BR-POS-16 s.d. BR-POS-20, BRU-01, BRU-03, BRU-04, BRU-08, BRU-12, BR-FIN-07, BR-FIN-09, BR-FIN-13, NBR-06, PB-04, PB-06, KPI-02, KPI-06.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk penerimaan pembayaran dari transaksi POS — payment creation, cash, QRIS, kartu kredit/debit, e-wallet & bank transfer, voucher/gift card, split payment, status payment, refund, receipt reference, settlement, reconciliation reference, serta keamanan & kepatuhan.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-PAY-01 | Payment Method Selection | Payment Creation | Cashier | POS Web |
| SC-PAY-02 | Cash Payment | Cash Payment | Cashier | POS Web |
| SC-PAY-03 | QRIS Payment | QRIS Payment | Cashier | POS Web |
| SC-PAY-04 | Card Payment | Card Payment | Cashier | POS Web |
| SC-PAY-05 | E-wallet / Bank Transfer | E-wallet & Bank Transfer | Cashier | POS Web |
| SC-PAY-06 | Voucher / Gift Card | Voucher & Gift Card | Cashier | POS Web |
| SC-PAY-07 | Split Payment | Split Payment | Cashier | POS Web |
| SC-PAY-08 | Payment Status / Result | Payment Status | Cashier | POS Web |
| SC-PAY-09 | Refund Payment | Refund Payment | Cashier / Manager | POS Web |
| SC-PAY-10 | Payment Detail | Payment Receipt Reference | Cashier / Finance | Web |
| SC-PAY-11 | Settlement Status | Digital Payment Settlement | Finance | Web |
| SC-PAY-12 | Reconciliation Status / Exception | Reconciliation Reference | Finance | Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-PAY-01 | Sistem harus membuat payment berdasarkan bill/transaksi yang valid dan tidak boleh berdiri sendiri tanpa referensi transaksi asal. | Must | BRU-01, BR-FIN-13 | — | Referensi Order/Bill wajib. |
| FR-PAY-02 | Sistem harus menerima pembayaran tunai, menghitung total, menghitung kembalian, dan memvalidasi nominal. | Must | BR-POS-16 | — | Nominal ≥ total bill. |
| FR-PAY-03 | Sistem harus memproses pembayaran QRIS melalui penyelenggara berizin dan mencatat statusnya. | Must | BR-POS-17, BR-FIN-07 | REG pembayaran | Provider berizin. |
| FR-PAY-04 | Sistem harus memproses pembayaran kartu kredit/debit melalui terminal yang disetujui tanpa menyimpan data kartu mentah. | Must | BR-POS-18, NBR-06 | NBR-06 | Data kartu tidak disimpan. |
| FR-PAY-05 | Sistem harus mendukung e-wallet dan transfer bank sebagai metode pembayaran. | Should | BR-POS-19 | — | Metode aktif sesuai konfigurasi. |
| FR-PAY-06 | Sistem harus mendukung voucher dan gift card sebagai metode pembayaran. | Should | BR-POS-20 | — | Rule voucher/promo di PRD-11. |
| FR-PAY-07 | Sistem harus mendukung split payment (≥ 1 metode per bill) dan tidak memfinalisasi bila total belum memenuhi bill. | Must | BR-POS-11 | — | Total alokasi = total bill. |
| FR-PAY-08 | Sistem harus menyimpan status payment (pending, processing, success, failed, cancelled, refunded, partially refunded). | Must | BRU-01 | — | Lifecycle payment konsisten. |
| FR-PAY-09 | Sistem harus menyimpan payment reference untuk refund full/partial dengan merujuk transaksi asal, terpisah dari void. | Must | BR-POS-14, BRU-03, BRU-04 | BRU-04 | Referensi payment asal wajib. |
| FR-PAY-10 | Sistem harus menghubungkan payment dengan receipt/transaksi asal untuk traceability. | Must | BR-POS-22, BR-POS-24, BRU-01 | — | Payment ↔ transaction. |
| FR-PAY-11 | Sistem harus menyediakan data transaksi, payment, settlement, provider, dan fee untuk pencocokan pembayaran digital. | Must | BR-FIN-07 | — | Provider reference & fee tersimpan. |
| FR-PAY-12 | Sistem harus menandai selisih rekonsiliasi sebagai exception untuk investigasi. | Must | BR-FIN-09 | — | Mismatch → exception. |
| FR-PAY-13 | Sistem harus menyediakan hubungan order→payment→provider/channel→settlement→fee→status jurnal untuk penelusuran Finance. | Must | BR-FIN-13 | — | Traceability penuh. |
| FR-PAY-14 | Sistem harus melindungi data payment saat disimpan dan dikirim; akses least privilege. | Must | NBR-06 | NBR-06 | Enkripsi; akses minimal. |

---

## 3. Detail Layar

### SC-PAY-01 — Payment Method Selection

| Elemen | Aturan & Validasi |
| :---- | :---- |
| Metode tersedia | Cash, QRIS, Card, E-wallet, Bank Transfer, Voucher, Gift Card (sesuai prioritas & konfigurasi) |
| Bill context | Menampilkan total bill |
| Split payment entry | Bila memilih > 1 metode |

### SC-PAY-02 — Cash Payment

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Bill Total | Read-only | Total yang harus dibayar | Ya |
| Cash Received | Numeric | Nominal uang diterima | Ya |
| Change | Read-only | Kembalian = Cash Received − Total | Kondisional |

Perilaku: nominal ≥ total → hitung kembalian → simpan payment → status Success → finalisasi transaksi.

### SC-PAY-03/04/05/06 — QRIS / Card / E-wallet / Voucher

- QRIS: buat payment request → provider berizin → status success/failed → settlement reference (SC-PAY-11).
- Card: proses via terminal disetujui; data kartu mentah tidak disimpan (NBR-06).
- E-wallet/Bank transfer & voucher/gift card: metode aktif sesuai konfigurasi, status tertelusur.

### SC-PAY-07 — Split Payment

- Alokasikan amount per metode: contoh Cash Rp40.000 + QRIS Rp60.000 = Rp100.000.
- Validasi: total alokasi = total bill; Remaining = 0 sebelum payment complete.

### SC-PAY-09 — Refund Payment

- Pilih payment asal → refund full/partial → tercatat terpisah dari void → tertelusur untuk audit & finance.
- Approval refund mengikuti PRD-16.

### SC-PAY-11/12 — Settlement & Reconciliation

- Not Settled → Settled (cocok) → Fee Applied → Mismatch (exception) → Resolved.
- Finance dapat menelusuri transaction→payment→provider→settlement→fee→journal status.

---

## 4. Aturan Bisnis & Perhitungan

- **Kembalian:** Change = Cash Received − Bill Total (FR-PAY-02). Cash Received harus ≥ Bill Total.
- **Split payment:** jumlah alokasi seluruh metode harus = total bill sebelum finalisasi.
- **Refund vs void (BRU-04):** proses berbeda; tercatat terpisah.
- **Settlement (BR-FIN-07):** payment digital dicocokkan terhadap settlement & fee provider; mismatch → exception (BR-FIN-09).
- **Traceability (BR-FIN-13):** order→payment→settlement→jurnal dapat ditelusuri.
- **Security (NBR-06):** data kartu mentah tidak disimpan; akses least privilege.
- **KPI-02:** rekonsiliasi harian ≤ 4 jam kerja setelah business day ditutup (didukung modul ini + PRD-15).
- Formula teknis settlement provider ditentukan pada SRS/API contract.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Select Payment | Instruction | "Pilih metode pembayaran." |
| Cash Received | Input | "Masukkan uang yang diterima." |
| Change | Calculation | "Kembalian: Rp..." |
| Cash Success | Success | "Pembayaran tunai berhasil." |
| QRIS Processing | Processing | "Menunggu konfirmasi pembayaran QRIS." |
| Card Processing | Processing | "Memproses pembayaran melalui terminal." |
| Payment Success | Success | "Pembayaran berhasil." |
| Payment Failed | Error | "Pembayaran gagal. Silakan coba lagi atau pilih metode pembayaran lain." |
| Payment Cancelled | Warning | "Pembayaran dibatalkan." |
| Insufficient Cash | Validation | "Nominal pembayaran belum mencukupi." |
| Split Payment Incomplete | Validation | "Pembayaran belum memenuhi total tagihan." |
| Refund Success | Success | "Refund berhasil diproses." |
| Settlement Matched | Finance | "Settlement sesuai dengan data pembayaran." |
| Settlement Mismatch | Exception | "Terdapat selisih antara pembayaran dan settlement." |
| Provider Fee | Finance | "Biaya provider tercatat." |
| Card Data Restricted | Security | "Data kartu tidak disimpan oleh sistem." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-PAY-01 | Payment selalu terhubung ke order/bill asal; tidak ada orphan payment. |
| FR-PAY-02 | Tunai: nominal diinput, kembalian dihitung benar, success bila mencukupi. |
| FR-PAY-03 | QRIS diproses via channel sesuai; status diketahui. |
| FR-PAY-04 | Kartu via terminal disetujui; data kartu mentah tidak disimpan. |
| FR-PAY-05/06 | E-wallet/bank transfer & voucher/gift card aktif sesuai konfigurasi & tertelusur. |
| FR-PAY-07 | Split payment: total alokasi = bill; tidak final bila belum penuh. |
| FR-PAY-08 | Status lifecycle payment tercatat & konsisten. |
| FR-PAY-09 | Refund full/partial merujuk payment asal, terpisah dari void, tertelusur. |
| FR-PAY-10 | Payment dapat ditelusuri ke receipt/transaksi asal. |
| FR-PAY-11/12 | Payment digital dapat dicocokkan dengan settlement & fee; mismatch jadi exception. |
| FR-PAY-13 | Finance dapat menelusuri order→payment→settlement→jurnal. |
| FR-PAY-14 | Data payment terlindungi; akses least privilege. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-PAY-01 | PRD-07 Payment Creation | BRU-01, BR-FIN-13 |
| FR-PAY-02 | PRD-07 Cash Payment | BR-POS-16 |
| FR-PAY-03 | PRD-07 QRIS | BR-POS-17, BR-FIN-07 |
| FR-PAY-04 | PRD-07 Card Payment | BR-POS-18, NBR-06 |
| FR-PAY-05 | PRD-07 E-wallet/Bank | BR-POS-19 |
| FR-PAY-06 | PRD-07 Voucher/Gift Card | BR-POS-20 |
| FR-PAY-07 | PRD-07 Split Payment | BR-POS-11 |
| FR-PAY-08 | PRD-07 Payment Status | BRU-01 |
| FR-PAY-09 | PRD-07 Refund Payment | BR-POS-14, BRU-03, BRU-04 |
| FR-PAY-10 | PRD-07 Receipt Reference | BR-POS-22, BR-POS-24 |
| FR-PAY-11, 12 | PRD-07 Settlement & Reconciliation | BR-FIN-07, BR-FIN-09 |
| FR-PAY-13 | PRD-07 Reconciliation Reference | BR-FIN-13 |
| FR-PAY-14 | PRD-07 Security | NBR-06 |

---

## 8. Batas & Out of Scope

- Order creation/cart/hold/resume/split bill/merge (PRD-06).
- Product & pricing master (PRD-04), customer profile (PRD-05), promo rule (PRD-11), loyalty (PRD-12), shift/cash (PRD-08), inventory (PRD-09).
- Settlement reconciliation penuh & journal posting (PRD-15), integrasi payment provider (PRD-18), device/terminal management (PRD-19), approval workflow (PRD-16), offline payment sync (PRD-17).
- Sistem bukan payment processor/acquirer; penyimpanan data kartu mentah out of scope (NBR-06).

*Dokumen ini adalah turunan fungsional dari PRD-07; detail teknis (provider, format settlement, API contract, data model) ditentukan pada SRS/Technical Design.*