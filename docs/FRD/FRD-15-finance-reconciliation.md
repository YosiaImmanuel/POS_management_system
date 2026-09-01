# FRD - Unified Multibranch POS Platform - Modul Finance & Reconciliation

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Finance & Reconciliation | PRD-15 (`docs/PRD/PRD-15-finance-reconciliation.md`) | P0 / Must Have — Phase 3 Finance, Omnichannel & CRM (finance, reconciliation & accounting); marketplace reconciliation & journal period lock = P1 | Draft |

**Sumber BRD:** BR-FIN-01 s.d. BR-FIN-13, BRU-15, BRU-16, KPI-02, KPI-06.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk domain keuangan pasca-transaksi — finance transaction traceability (order → payment → settlement → inventory → journal), digital payment reconciliation, marketplace reconciliation (P1), reconciliation exception, reconciliation status, finance journal status, definisi metrik keuangan tunggal, serta penyajian data untuk reporting (PRD-10).

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-FIN-01 | Finance Dashboard | Finance Summary, Settlement Summary, Reconciliation Summary, Exception Summary, Journal Status Summary | Head of Finance, HQ Finance, Management | Web |
| SC-FIN-02 | Settlement List | Settlement List, Settlement Status | Finance Staff, HQ Finance | Web |
| SC-FIN-03 | Settlement Detail | Settlement Detail, Provider Fee, Settlement Reference | Finance Staff, HQ Finance | Web |
| SC-FIN-04 | Reconciliation List | Reconciliation List | Finance Staff, HQ Finance | Web |
| SC-FIN-05 | Reconciliation Detail | Reconciliation Detail, Match, Mismatch, Reconciliation History | Finance Staff, HQ Finance | Web |
| SC-FIN-06 | Exception List | Exception List, Exception Status | Finance Staff, HQ Finance | Web |
| SC-FIN-07 | Exception Detail | Exception Detail, Investigation, Resolution | Finance Staff, HQ Finance | Web |
| SC-FIN-08 | Finance Transaction Detail | Transaction Detail, Order/Payment/Settlement/Inventory Reference, Journal Reference | Head of Finance, Finance Staff, Internal Audit | Web |
| SC-FIN-09 | Journal Status | Journal Status, Journal Reference, Posting Status, Posting Error | Head of Finance, Finance Staff | Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-FIN-01 | Sistem harus membatasi akses data keuangan hanya untuk user dengan role/permission finance yang sesuai organization & outlet scope. | Must | PRD-01, PRD-03, BRU-12 | BRU-12 | Data keuangan sensitif; 403 untuk user tanpa hak. |
| FR-FIN-02 | Sistem harus menyediakan traceability transaksi Finance dari order → payment → settlement → inventory → journal dalam satu rangkaian referensi. | Must | PRD-15 Finance Traceability | BR-FIN-13 | Order, payment, settlement, inventory, journal dapat ditelusuri. |
| FR-FIN-03 | Sistem harus mendukung rekonsiliasi payment digital terhadap settlement dan provider fee. | Must | PRD-15 Digital Payment Reconciliation | BR-FIN-07 | Payment–settlement–provider fee dapat dibandingkan; hasil match/mismatch. |
| FR-FIN-04 | Sistem harus mendukung rekonsiliasi penerimaan marketplace terhadap settlement, komisi, dan potongan lainnya. | Should | PRD-15 Marketplace Reconciliation | BR-FIN-08 | Expected net amount dibandingkan dengan actual. |
| FR-FIN-05 | Sistem harus mencatat setiap selisih hasil rekonsiliasi sebagai exception dengan status penyelesaian. | Must | PRD-15 Reconciliation Exception | BR-FIN-09 | Mismatch menghasilkan exception; diinvestigasi lalu ditutup. |
| FR-FIN-06 | Sistem harus melacak status penyelesaian exception (Open / Investigating / Resolved; Reopened bila diperlukan). | Must | PRD-15 Exception Status | BR-FIN-09 | Status diperbarui sampai Resolved; enum final di SRS. |
| FR-FIN-07 | Sistem harus menyediakan informasi status jurnal (Pending / Posted / Failed) beserta referensi, waktu, aktor, dan error posting. | Must | PRD-15 Journal Status | BR-FIN-13 | Status posting dapat ditelusuri per transaksi. |
| FR-FIN-08 | Sistem harus memiliki definisi tunggal & terdokumentasi untuk setiap metrik penjualan dan keuangan yang digunakan lintas reporting. | Must | PRD-15 Metric Definition | BR-FIN-06, BRU-16 | Satu metrik hanya satu definisi resmi. |
| FR-FIN-09 | Sistem harus menyediakan pemetaan komponen transaksi ke akun pendapatan, diskon, pajak, dan service charge. | Must | PRD-15 Account Mapping | BR-FIN-10, BRU-15 | Pemetaan disetujui Finance sebelum go-live. |
| FR-FIN-10 | Sistem harus menyediakan pemetaan komponen transaksi ke akun kas, clearing, biaya, persediaan, dan HPP. | Must | PRD-15 Account Mapping | BR-FIN-11, BRU-15 | Pemetaan disetujui Finance sebelum go-live. |
| FR-FIN-11 | Sistem harus mendukung posting jurnal periodik beserta penguncian periode akuntansi. | Should | PRD-15 Journal Posting | BR-FIN-12, BRU-15 | Kebijakan posting & period lock disetujui Finance. |
| FR-FIN-12 | Sistem harus menyediakan data agar rekonsiliasi harian selesai maksimal 4 jam kerja setelah business day ditutup. | Must | PRD-15 KPI-02 | KPI-02 | Durasi rekonsiliasi harian terukur (KPI-02). |
| FR-FIN-13 | Sistem harus mengotomasi pencatatan keuangan sehingga minimal 95% transaksi standar diposting tanpa jurnal manual. | Must | PRD-15 KPI-06 | KPI-06 | Persentase auto-posting terukur (KPI-06). |
| FR-FIN-14 | Sistem harus menyediakan data finance (settlement, reconciliation, exception, journal status) sebagai source untuk PRD-10 Reporting; PRD-10 tidak membuat ulang logic reconciliation. | Must | PRD-15 Reporting Boundary | BR-FIN-01 s.d. BR-FIN-05 | Reporting hanya membaca hasil PRD-15. |

---

## 3. Detail Layar

### SC-FIN-01 — Finance Dashboard

| Elemen | Aturan & Validasi |
| :---- | :---- |
| Finance Summary | Metrik keuangan sesuai definisi tunggal (BR-FIN-06, BRU-16) |
| Settlement Summary | Status settlement dalam scope |
| Reconciliation Summary | Match / Mismatch / Pending dalam scope |
| Exception Summary | Open / Investigating / Resolved |
| Journal Status Summary | Pending / Posted / Failed |
| Permission | Data hanya dalam organization & outlet scope (BRU-12) |

### SC-FIN-03 — Settlement Detail

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Settlement ID | Identifier | Unik | Ya |
| Payment Reference | Reference | Payment valid (PRD-07) | Ya |
| Provider | Reference | Provider valid (payment digital) | Kondisional |
| Settlement Amount | Numeric | Nilai settlement | Ya |
| Provider Fee | Numeric | Jika ada fee | Kondisional |
| Settlement Date | Datetime | Timestamp | Ya |
| Settlement Status | Enum | Lifecycle settlement; enum final TBD | Ya |

### SC-FIN-05 — Reconciliation Detail

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Source Type | Enum | Payment / Marketplace / Other | Ya |
| Source Reference | Reference | Dapat ditelusuri | Ya |
| Expected Amount | Numeric | Nilai diharapkan | Ya |
| Actual Amount | Numeric | Nilai aktual (settlement dependent) | Ya |
| Difference | Numeric | Hasil comparison; formula di SRS | Ya |
| Status | Enum | Match / Mismatch (enum final TBD) | Ya |
| Reconciliation History | Timeline | Riwayat proses & aktor | Kondisional |

### SC-FIN-07 — Exception Detail

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Exception ID | Identifier | Unik | Ya |
| Reconciliation Reference | Reference | Mengacu reconciliation | Ya |
| Difference | Numeric | Selisih tercatat | Ya |
| Status | Enum | Open / Investigating / Resolved | Ya |
| Assigned To | Reference | Finance user | Kondisional |
| Resolution | Text | Hasil penyelesaian | Kondisional (saat resolved) |
| Created / Resolved At | Datetime | Timestamp audit | Ya / Kondisional |

### SC-FIN-08 — Finance Transaction Detail

- Traceability panel: Order Reference (PRD-06) → Payment Reference (PRD-07) → Settlement Reference → Inventory Reference (PRD-09) → Journal Reference.
- Business Date mengikuti PRD-08.

### SC-FIN-09 — Journal Status

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Journal Reference | Reference | Jika tersedia | Kondisional |
| Journal Status | Enum | Pending / Posted / Failed | Ya |
| Posted At / By | Datetime / Reference | Saat posting | Kondisional |
| Posting Error | Text | Jika gagal | Kondisional |

---

## 4. Aturan Bisnis & Perhitungan

- **Traceability (BR-FIN-13):** Finance dapat menelusuri order → payment → settlement → stok → jurnal dalam satu rangkaian referensi.
- **Rekonsiliasi payment digital (BR-FIN-07):** payment dibandingkan dengan settlement; provider fee diperhitungkan; hasil Match/Mismatch.
- **Rekonsiliasi marketplace (BR-FIN-08):** settlement marketplace dibandingkan terhadap komisi & potongan lain; status Should/P1.
- **Exception (BR-FIN-09):** setiap selisih tercatat sebagai exception dengan status penyelesaian; state Open → Investigating → Resolved (Reopened sebagai state turunan, dikonfirmasi SRS).
- **Definisi metrik (BR-FIN-06, BRU-16):** satu metrik hanya boleh memiliki satu definisi resmi untuk seluruh laporan & dashboard.
- **KPI-02:** rekonsiliasi harian ≤ 4 jam kerja setelah business day ditutup.
- **KPI-06:** ≥ 95% transaksi standar diposting tanpa jurnal manual.
- **Accounting (BR-FIN-10/11, BR-FIN-12, BRU-15):** komponen transaksi dapat dipetakan ke akun pendapatan, diskon, pajak, service charge, kas, clearing, biaya, persediaan, HPP; disetujui Finance sebelum go-live. Chart of Accounts, struktur jurnal debit/kredit, tax account mapping, settlement/COGS journal mapping, dan formula posting → SRS/FRD + Finance Accounting Rules.
- **Boundary:** PRD-15 mengelola finance/reconciliation/accounting; payment processing (PRD-07), order (PRD-06), shift/cash (PRD-08), inventory (PRD-09), purchasing (PRD-14), approver/audit platform (PRD-16), integrasi accounting eksternal (PRD-18).

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Reconciliation Success | Success | "Rekonsiliasi berhasil." |
| Settlement Matched | Success | "Settlement sesuai dengan data pembayaran." |
| Settlement Mismatch | Exception | "Terdapat selisih antara pembayaran dan settlement." |
| Exception Created | Toast | "Exception rekonsiliasi berhasil dibuat." |
| Exception Resolved | Success | "Exception berhasil diselesaikan." |
| Settlement Pending | Info | "Settlement belum tersedia." |
| Provider Fee | Finance | "Biaya provider tercatat." |
| Journal Posted | Success | "Jurnal berhasil diposting." |
| Journal Failed | Error | "Jurnal gagal diposting." |
| Journal Pending | Info | "Jurnal menunggu proses posting." |
| Empty Settlement | Empty | "Belum ada data settlement." |
| Empty Reconciliation | Empty | "Belum ada data rekonsiliasi." |
| Empty Exception | Empty | "Tidak ada exception rekonsiliasi." |
| Empty Journal | Empty | "Belum ada data jurnal." |
| Forbidden | Error | "Anda tidak memiliki hak akses untuk mengakses data keuangan." |
| Invalid Reference | Error | "Referensi transaksi tidak ditemukan." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-FIN-01 | Hanya user berhak finance yang dapat mengakses data keuangan (403 bila tidak berhak). |
| FR-FIN-02 | Order → payment → settlement → inventory → journal dapat ditelusuri dalam satu referensi. |
| FR-FIN-03 | Payment digital dapat direkonsiliasi terhadap settlement & provider fee dengan hasil match/mismatch. |
| FR-FIN-04 | Penerimaan marketplace dapat direkonsiliasi terhadap settlement, komisi, & potongan. |
| FR-FIN-05 | Setiap selisih rekonsiliasi tercatat sebagai exception. |
| FR-FIN-06 | Exception memiliki status penyelesaian yang dapat dilacak sampai Resolved. |
| FR-FIN-07 | Status jurnal (pending/posted/failed), referensi, & error dapat ditelusuri. |
| FR-FIN-08 | Setiap metrik keuangan memiliki satu definisi resmi yang terdokumentasi. |
| FR-FIN-09/10 | Komponen transaksi dapat dipetakan ke akun (pendapatan, diskon, pajak, service charge / kas, clearing, biaya, persediaan, HPP) sesuai persetujuan Finance. |
| FR-FIN-11 | Posting jurnal periodik & penguncian periode akuntansi dapat dilakukan. |
| FR-FIN-12 | Rekonsiliasi harian selesai ≤ 4 jam kerja setelah business day ditutup. |
| FR-FIN-13 | ≥ 95% transaksi standar diposting tanpa jurnal manual. |
| FR-FIN-14 | PRD-10 menyajikan data finance dari PRD-15 tanpa membuat ulang logic reconciliation. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-FIN-01 | PRD-15 Dependency (PRD-01/03) | BRU-12 |
| FR-FIN-02 | PRD-15 Finance Traceability | BR-FIN-13 |
| FR-FIN-03 | PRD-15 Digital Payment Reconciliation | BR-FIN-07 |
| FR-FIN-04 | PRD-15 Marketplace Reconciliation | BR-FIN-08 |
| FR-FIN-05, 06 | PRD-15 Reconciliation Exception & Status | BR-FIN-09 |
| FR-FIN-07 | PRD-15 Finance Journal Status | BR-FIN-13 |
| FR-FIN-08 | PRD-15 Financial Metrics Definition | BR-FIN-06, BRU-16 |
| FR-FIN-09 | PRD-15 Account Mapping | BR-FIN-10, BRU-15 |
| FR-FIN-10 | PRD-15 Account Mapping | BR-FIN-11, BRU-15 |
| FR-FIN-11 | PRD-15 Journal Posting & Period Lock | BR-FIN-12, BRU-15 |
| FR-FIN-12 | PRD-15 KPI-02 | KPI-02 |
| FR-FIN-13 | PRD-15 KPI-06 | KPI-06 |
| FR-FIN-14 | PRD-15 Reporting Boundary | BR-FIN-01 s.d. BR-FIN-05 |

---

## 8. Batas & Out of Scope

- Order creation, cart, hold/resume, split bill, merge order — PRD-06.
- Payment processing (cash, QRIS, card, e-wallet) — PRD-07.
- Shift open/close, cash in/out, cash movement — PRD-08; stock movement/position/opname — PRD-09; purchasing & supplier — PRD-14.
- Dashboard UI & presentation reporting — PRD-10 (PRD-15 hanya source domain finance).
- Approval workflow, approval matrix engine, audit trail platform — PRD-16.
- Integrasi langsung software accounting / API vendor accounting — PRD-18.
- Detail teknis: chart of accounts, account code, debit/credit mapping, journal entry structure, tax account mapping, provider fee & marketplace commission account mapping, settlement import schema, formula posting → SRS/FRD + Finance Accounting Rules (joint decision Head of Finance).

*Dokumen ini adalah turunan fungsional dari PRD-15; detail teknis ditentukan pada SRS/Technical Design.*