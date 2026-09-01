# FRD - Unified Multibranch POS Platform - Modul Shift & Cash Management

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Shift & Cash Management | PRD-08 (`docs/PRD/PRD-08-shift-cash-management.md`) | P0 / Must Have — Phase 3 Finance, Omnichannel & CRM partner | Draft |

**Sumber BRD:** BR-POS-25, BR-POS-26, BR-POS-27, BRU-01, BRU-08, BRU-11, BRU-12, BR-FIN-13, PB-05, OBJ-05, KPI-02, KPI-05.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk siklus shift kasir — buka shift, shift aktif, cash in/cash out, histori cash movement, sensitive cash payout, tutup shift, business date, konteks outlet/register, dan traceability kas.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-SHF-01 | Shift Status | Shift Overview | Cashier / Manager | POS Web |
| SC-SHF-02 | Open Shift | Shift Opening | Cashier | POS Web |
| SC-SHF-03 | Active Shift | Active Shift | Cashier | POS Web |
| SC-SHF-04 | Shift Detail | Shift Lifecycle | Cashier / Manager / Audit | Web |
| SC-SHF-05 | Cash Movement (Cash In/Out) | Cash In / Cash Out | Cashier | POS Web |
| SC-SHF-06 | Cash Movement History | Cash History | Cashier / Manager / Audit | Web |
| SC-SHF-07 | Cash Payout (Sensitive) | Sensitive Cash Payout | Cashier / Manager | POS Web |
| SC-SHF-08 | Approval Required / Pending | Approval state | Cashier / Approver | POS Web |
| SC-SHF-09 | Close Shift | Shift Closing | Cashier | POS Web |
| SC-SHF-10 | Shift Exception | Exception | Manager / Audit | Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-SHF-01 | Sistem harus membuka shift dengan konteks outlet, register, cashier, dan business date. | Must | BR-POS-27, BRU-01, BRU-11 | — | Validasi tidak ada shift aktif konflik. |
| FR-SHF-02 | Sistem harus menandai shift sebagai aktif setelah berhasil dibuka sebagai konteks operasional. | Must | BR-POS-27 | — | State Open; konteks lengkap. |
| FR-SHF-03 | Sistem harus mencatat kas masuk (cash in) pada shift valid dengan actor, waktu, nilai. | Must | BR-POS-27, BRU-08 | — | Amount > 0; shift valid. |
| FR-SHF-04 | Sistem harus mencatat kas keluar (cash out) pada shift valid, dibedakan dari payment customer. | Must | BR-POS-27, BRU-08 | — | Amount > 0; shift valid. |
| FR-SHF-05 | Sistem harus mewajibkan alasan & approval untuk cash payout sebagai aktivitas sensitif. | Must | BR-POS-25, BR-POS-26, BRU-08 | BRU-08 | Reason wajib; approval sesuai role. |
| FR-SHF-06 | Sistem harus menyediakan histori cash movement dalam konteks shift (movement ID, shift, outlet, register, actor, type, amount, timestamp, approval ref). | Must | BR-POS-27, BRU-08 | — | Semua konteks tersedia. |
| FR-SHF-07 | Sistem harus menutup shift aktif sehingga tidak dapat digunakan lagi untuk transaksi baru. | Must | BR-POS-27 | — | Validasi closing; state Closed. |
| FR-SHF-08 | Sistem harus memastikan cash movement mengacu shift & konteks yang valid (tidak orphan). | Must | BRU-01 | — | Referensi shift wajib. |
| FR-SHF-09 | Sistem harus menyimpan business date pada shift (dapat berbeda dari kalender). | Must | BRU-11 | — | Business date sesuai konfigurasi. |
| FR-SHF-10 | Sistem harus menampilkan aktivitas cash payout pada exception report. | Must | BR-POS-26 | — | Data masuk exception report. |
| FR-SHF-11 | Sistem harus menjaga akses shift/cash mengikuti role & organization scope. | Must | BRU-12 | — | Scope per pengguna. |

---

## 3. Detail Layar

### SC-SHF-02/03 — Open Shift / Active Shift

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Outlet | Reference | Outlet valid | Ya |
| Register | Reference | Register valid (konteks PRD-19) | Ya |
| Cashier | Reference | User aktor | Ya |
| Business Date | Date | Mengikuti outlet; bisa beda kalender | Ya |
| Opened At | DateTime | Timestamp buka | Ya |
| Status | Enum | Not Open / Open / Closing / Closed / Exception | Ya |
| Opening Cash | Numeric | Detail final TBD (formula SRS) | Kondisional |

Perilaku: login → pilih outlet/register → Open Shift → validasi → buat shift → Open → operasional POS.

### SC-SHF-05 — Cash Movement (Cash In / Out)

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Shift | Reference | Shift aktif valid | Ya |
| Movement Type | Enum | Cash In / Cash Out | Ya |
| Amount | Numeric | > 0 | Ya |
| Reason | Text | Wajib untuk cash payout | Kondisional |
| Approval Reference | Reference | Wajib bila perlu approval | Kondisional |
| Occurred At | DateTime | Timestamp | Ya |

### SC-SHF-07/08 — Sensitive Cash Payout & Approval

- Cash out/payout → input amount → reason diminta → cek permission/approval sesuai kewenangan → post (bila disetujui) / pending / reject.
- Cash payout masuk exception report (state → EC-S triple).

### SC-SHF-09 — Close Shift

- Request close → validasi shift aktif → catat closing → state Closed → tidak dapat transaksi baru.
- Actual/expected cash & variance: BRD belum menetapkan formula; dikunci SRS (conceptual: Opening + Cash In + Cash Payment − Cash Out − Refund/Adjustment = Expected Cash).

### SC-SHF-10 — Shift Exception

- Shift dapat ditandai untuk review bila ada kondisi penanganan.

---

## 4. Aturan Bisnis & Perhitungan

- **Konteks (BRU-01):** Organization → Outlet → Register → Business Date → Shift → Cashier → Cash Movement.
- **Sensitive (BR-POS-25, KPI-05):** cash payout 100% memiliki actor, alasan, approval; masuk exception report.
- **Business date (BRU-11):** dapat berbeda dari calendar date.
- **Cash calculation (conceptual, dikunci SRS):** Expected Cash = Opening Cash + Cash In + Cash Payment − Cash Out − Cash Refund/Cash Adjustment.
- **KPI-02:** dukung rekonsiliasi ≤ 4 jam kerja setelah business day ditutup (rekonsiliasi penuh di PRD-15).
- Formula expected/actual cash & variance final belum ditetapkan BRD → SRS/FRD.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Open Shift Success | Success | "Shift berhasil dibuka." |
| Active Shift | Status | "Shift sedang aktif." |
| Shift Already Open | Validation | "Masih terdapat shift aktif pada register ini." |
| Cash In Success | Success | "Kas masuk berhasil dicatat." |
| Cash Out Success | Success | "Kas keluar berhasil dicatat." |
| Cash Payout Reason | Validation | "Masukkan alasan kas keluar." |
| Approval Required | Approval | "Transaksi kas ini memerlukan persetujuan." |
| Approval Pending | Pending | "Menunggu persetujuan." |
| Approval Rejected | Error | "Permintaan kas ditolak." |
| Close Shift Success | Success | "Shift berhasil ditutup." |
| No Active Shift | Empty | "Tidak ada shift aktif." |
| Invalid Shift | Error | "Shift tidak valid atau sudah ditutup." |
| Invalid Amount | Validation | "Nominal harus lebih dari 0." |
| Missing Reason | Validation | "Alasan wajib diisi untuk aktivitas ini." |
| Forbidden | Error | "Anda tidak memiliki hak akses untuk melakukan tindakan ini." |
| Cash Movement Saved | Success | "Pergerakan kas berhasil dicatat." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-SHF-01 | Shift dapat dibuka dengan outlet/register/cashier/business date. |
| FR-SHF-02 | Shift menjadi aktif setelah berhasil dibuat. |
| FR-SHF-03/04 | Cash in/out tercatat pada shift valid dengan actor & waktu. |
| FR-SHF-05 | Cash payout memerlukan alasan & approval sesuai kewenangan. |
| FR-SHF-06 | Histori cash movement dapat ditelusuri per shift/outlet/register. |
| FR-SHF-07 | Shift dapat ditutup; closed shift tidak dapat transaksi baru. |
| FR-SHF-08 | Cash movement selalu mengacu shift valid. |
| FR-SHF-09 | Business date tersimpan; dapat berbeda dari kalender. |
| FR-SHF-10 | Cash payout tampil pada exception report. |
| FR-SHF-11 | Akses shift/cash mengikuti role/scope. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-SHF-01, 02 | PRD-08 Shift Opening | BR-POS-27, BRU-01, BRU-11 |
| FR-SHF-03, 04 | PRD-08 Cash In/Out | BR-POS-27, BRU-08 |
| FR-SHF-05 | PRD-08 Sensitive Cash Payout | BR-POS-25, BR-POS-26, BRU-08 |
| FR-SHF-06 | PRD-08 Cash History | BR-POS-27, BRU-08 |
| FR-SHF-07 | PRD-08 Shift Closing | BR-POS-27 |
| FR-SHF-08 | PRD-08 Movement Validation | BRU-01 |
| FR-SHF-09 | PRD-08 Business Date | BRU-11 |
| FR-SHF-10 | PRD-08 Exception Report | BR-POS-26 |
| FR-SHF-11 | PRD-08 Access | BRU-12 |

---

## 8. Batas & Out of Scope

- Order lifecycle (PRD-06), payment processing (PRD-07), product/catalog (PRD-04), customer (PRD-05), inventory (PRD-09), reporting penuh (PRD-10), promo (PRD-11), loyalty (PRD-12), F&B (PRD-13), purchasing (PRD-14), accounting/reconciliation penuh (PRD-15), approval workflow platform (PRD-16), offline sync (PRD-17), external payment integration (PRD-18), register/device management (PRD-19), monitoring (PRD-20).
- Formula expected/actual cash, cash variance, opening/closing balance → dikunci SRS setelah business rule Finance/Operations disepakati.

*Dokumen ini adalah turunan fungsional dari PRD-08; detail teknis ditentukan pada SRS/Technical Design.*