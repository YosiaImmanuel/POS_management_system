# FRD - Unified Multibranch POS Platform - Modul Offline & Synchronization

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Offline & Synchronization | PRD-17 (`docs/PRD/PRD-17-offline-synchronization.md`) | P0 / Must Have — Phase 1 Core POS & HQ (transaksi tunai offline & sinkronisasi) | Draft |

**Sumber BRD:** BR-POS-28, BR-POS-29, BRU-01, BRU-08, BRU-10, BRU-11, BRU-12, NBR-02, KPI-01, PB-03.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk kelangsungan operasional POS saat koneksi tidak tersedia — offline detection, offline cash transaction, local transaction storage, synchronization ke sistem pusat, synchronization status, reconciliation setelah sinkronisasi, duplicate prevention, dan sync failure handling.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-SYN-01 | Connection Status Indicator | Online Status Indicator, Offline Status Indicator | Cashier | POS |
| SC-SYN-02 | Offline Transaction | Offline Transaction (cash), Saved Offline | Cashier | POS |
| SC-SYN-03 | Pending Synchronization | Pending Synchronization, Last Synchronization Status | Outlet Manager, System | POS / Web |
| SC-SYN-04 | Synchronization Progress | Synchronization Progress, Syncing | System | POS / Web |
| SC-SYN-05 | Synchronization Result | Synchronization Success, Synchronization Failed, Sync Error | Outlet Manager, System | POS / Web |
| SC-SYN-06 | Reconciliation Status | Reconciliation Status, Reconciled | Outlet Manager, HQ Operations | Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-SYN-01 | Sistem harus mendeteksi kondisi ketika koneksi ke sistem pusat tidak tersedia dan menampilkan indikasi bahwa POS sedang offline. | Must | PRD-17 Offline Detection | BR-POS-28 | Status koneksi online/offline tampil pada POS. |
| FR-SYN-02 | Sistem harus tetap mengizinkan transaksi tunai (cash transaction) diproses ketika POS offline. | Must | PRD-17 Offline Transaction | BR-POS-28 | Hanya cash; payment method lain tidak diasumsikan berjalan offline. |
| FR-SYN-03 | Sistem harus menyimpan transaksi offline secara lokal dengan identitas & konteks lengkap (outlet, register, business date, cashier, nilai transaksi) agar dapat disinkronkan setelah koneksi pulih. | Must | PRD-17 Local Transaction Storage | BR-POS-28, BRU-01 | Konteks & nilai transaksi dipertahankan; tidak hilang. |
| FR-SYN-04 | Sistem harus memperlakukan transaksi offline sebagai sah berdasarkan konfigurasi terakhir di perangkat dan tidak menghapusnya karena konflik sinkronisasi. | Must | PRD-17 Offline Validity | BRU-10 | Transaksi offline valid & tidak dihapus akibat konflik. |
| FR-SYN-05 | Sistem harus mendukung transaksi tunai outlet berjalan minimal 24 jam dalam mode offline pada perangkat yang memenuhi syarat. | Must | PRD-17 Offline Continuity | NBR-02 | Kapabilitas offline berkelanjutan ≥ 24 jam. |
| FR-SYN-06 | Sistem harus menyinkronkan transaksi offline ke sistem pusat ketika koneksi kembali tersedia. | Must | PRD-17 Synchronization | BR-POS-29 | Pending transaction dikirim & diterima sistem pusat. |
| FR-SYN-07 | Sistem harus menyediakan status synchronization transaksi (pending / syncing / synced / sync failed). | Must | PRD-17 Sync Status | BR-POS-29 | Status transaksi dapat diketahui; enum final di SRS. |
| FR-SYN-08 | Sistem harus mendukung rekonsiliasi transaksi offline setelah tersinkron. | Must | PRD-17 Reconciliation | BR-POS-29 | Transaksi tersinkron dapat ditelusuri & direkonsiliasi. |
| FR-SYN-09 | Sistem harus mencegah transaksi offline tercatat ganda saat sinkronisasi (duplicate prevention). | Must | PRD-17 Duplicate Prevention | BR-POS-29, BRU-01 | Identitas transaksi membedakan transaksi yang sama; tidak ada duplikasi. |
| FR-SYN-10 | Sistem harus mempertahankan informasi bahwa transaksi gagal disinkronkan agar dapat ditangani kembali. | Must | PRD-17 Sync Failure Handling | BR-POS-29 | Status Sync Failed & detail error dipertahankan; mekanisme retry TBD. |
| FR-SYN-11 | Sistem harus mempertahankan business date sesuai aturan (dapat berbeda dari tanggal kalender). | Must | PRD-17 Business Date | BRU-11 | Business date dipertahankan pada transaksi offline. |
| FR-SYN-12 | Sistem harus menjaga traceability aktivitas transaksi offline (actor, waktu, nilai, konteks). | Must | PRD-17 Traceability | BRU-08, BRU-01 | Konteks transaksi lengkap dapat ditelusuri. |
| FR-SYN-13 | Sistem harus menjadi dependency kelangsungan data freshness: setelah transaksi offline tersinkron, data penjualan outlet tersedia di HQ sesuai KPI-01. | Must | PRD-17 Freshness | KPI-01 | KPI-01 tidak berlaku selama perangkat masih offline. |
| FR-SYN-14 | Sistem harus membatasi akses status synchronization sesuai role & organization scope. | Must | PRD-17 Access Scope | BRU-12 | Data status sync hanya dalam scope. |

---

## 3. Detail Layar

### SC-SYN-01 — Connection Status Indicator

| State | Kondisi | Perilaku |
| :---- | :---- | :---- |
| Online | Koneksi tersedia | POS berjalan normal |
| Offline | Koneksi tidak tersedia | Cash transaction tetap dapat diproses (BR-POS-28) |

### SC-SYN-02 — Offline Transaction

- Cash transaction dibuat saat offline → create transaction → store locally → status Pending Sync.
- Pesan: "Transaksi diproses secara offline." / "Transaksi berhasil disimpan dan akan disinkronkan saat koneksi tersedia."

### SC-SYN-03 — Pending Synchronization

- Daftar transaksi offline yang belum tersinkron beserta last synchronization status.
- State: Pending Sync, Syncing, Synced, Sync Failed, Reconciled.

### SC-SYN-04 — Synchronization Progress

- Menampilkan progres pengiriman transaksi ketika koneksi pulih (Loading state "Sedang menyinkronkan transaksi...").

### SC-SYN-05 — Synchronization Result

- Success: "Transaksi berhasil disinkronkan."
- Failed: "Transaksi belum berhasil disinkronkan." + detail Sync Error; transaksi tetap dipertahankan.

### SC-SYN-06 — Reconciliation Status

- Menampilkan status rekonsiliasi transaksi offline setelah sinkronisasi ("Transaksi sedang direkonsiliasi." / "Transaksi berhasil direkonsiliasi.").
- Akses sesuai scope (BRU-12).

---

## 4. Aturan Bisnis & Perhitungan

- **Offline transaction (BR-POS-28):** transaksi tunai tetap berjalan saat offline; scope transaksi offline pada BRD secara eksplisit cash transaction.
- **Synchronization & reconciliation (BR-POS-29):** transaksi offline tersinkron dan direkonsiliasi setelah koneksi pulih.
- **Offline validity (BRU-10):** transaksi offline sah berdasarkan konfigurasi terakhir di perangkat dan tidak boleh dihapus karena konflik sinkronisasi.
- **Offline continuity (NBR-02):** transaksi tunai berjalan minimal 24 jam offline pada perangkat yang memenuhi syarat.
- **Duplicate prevention (BR-POS-29, BRU-01):** identitas transaksi membedakan transaksi yang sama; sinkronisasi tidak menghasilkan duplikasi.
- **Business date (BRU-11):** dapat berbeda dari tanggal kalender.
- **Freshness (KPI-01):** offline sync menjadi dependency freshness setelah koneksi pulih; tidak berarti harus sinkron dalam 5 menit selama perangkat offline.
- **Boundary:** PRD-17 hanya menangani offline detection/storage/sync; order & transaction lifecycle (PRD-06), payment processing (PRD-07), shift/cash (PRD-08), approval/audit (PRD-16), device/register (PRD-19), integrasi eksternal (PRD-18), finance reconciliation (PRD-15) tetap pada modul masing-masing.
- Detail teknis: format ID, database lokal, payload sync, API endpoint, retry interval, conflict resolution, encryption, queue, scheduler → SRS/Technical Design.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Online | Status | "Koneksi tersedia." |
| Offline | Warning | "Koneksi terputus. Transaksi tunai tetap dapat diproses." |
| Offline Transaction | Info | "Transaksi diproses secara offline." |
| Saved Offline | Success | "Transaksi berhasil disimpan dan akan disinkronkan saat koneksi tersedia." |
| Pending Sync | Status | "Menunggu sinkronisasi." |
| Syncing | Loading | "Sedang menyinkronkan transaksi..." |
| Sync Success | Success | "Transaksi berhasil disinkronkan." |
| Sync Failed | Error | "Transaksi belum berhasil disinkronkan." |
| Reconciliation | Status | "Transaksi sedang direkonsiliasi." |
| Reconciled | Success | "Transaksi berhasil direkonsiliasi." |
| No Pending Sync | Empty | "Tidak ada transaksi yang menunggu sinkronisasi." |
| Sync Error | Error | "Sinkronisasi gagal. Silakan coba lagi." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-SYN-01 | POS mendeteksi & menampilkan kondisi offline/online. |
| FR-SYN-02 | Cash transaction tetap dapat diproses saat offline. |
| FR-SYN-03 | Transaksi offline tersimpan dengan identitas & konteks lengkap; tidak hilang. |
| FR-SYN-04 | Transaksi offline sah & tidak dihapus karena konflik sinkronisasi. |
| FR-SYN-05 | Kapabilitas offline mendukung ≥ 24 jam pada perangkat memenuhi syarat. |
| FR-SYN-06 | Transaksi offline tersinkron ke sistem pusat saat koneksi pulih. |
| FR-SYN-07 | Status synchronization (pending/syncing/synced/failed) dapat diketahui. |
| FR-SYN-08 | Transaksi offline dapat direkonsiliasi setelah tersinkron. |
| FR-SYN-09 | Sinkronisasi tidak menghasilkan transaksi ganda. |
| FR-SYN-10 | Transaksi yang gagal sinkron dipertahankan dengan status & error untuk ditangani ulang. |
| FR-SYN-11 | Business date transaksi offline dipertahankan. |
| FR-SYN-12 | Konteks & traceability transaksi offline lengkap (actor, waktu, nilai). |
| FR-SYN-13 | Setelah sinkron, data freshness mengikuti KPI-01 (tidak berlaku saat offline). |
| FR-SYN-14 | Akses status sync dibatasi sesuai role & scope. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-SYN-01 | PRD-17 Offline Detection | BR-POS-28 |
| FR-SYN-02 | PRD-17 Offline Transaction | BR-POS-28 |
| FR-SYN-03 | PRD-17 Local Transaction Storage | BR-POS-28, BRU-01 |
| FR-SYN-04 | PRD-17 Offline Validity | BRU-10 |
| FR-SYN-05 | PRD-17 Offline Continuity | NBR-02 |
| FR-SYN-06 | PRD-17 Synchronization | BR-POS-29 |
| FR-SYN-07 | PRD-17 Synchronization Status | BR-POS-29 |
| FR-SYN-08 | PRD-17 Reconciliation | BR-POS-29 |
| FR-SYN-09 | PRD-17 Duplicate Prevention | BR-POS-29, BRU-01 |
| FR-SYN-10 | PRD-17 Sync Failure Handling | BR-POS-29 |
| FR-SYN-11 | PRD-17 Business Date | BRU-11 |
| FR-SYN-12 | PRD-17 Traceability | BRU-08, BRU-01 |
| FR-SYN-13 | PRD-17 Freshness | KPI-01 |
| FR-SYN-14 | PRD-17 Access Scope | BRU-12 |

---

## 8. Batas & Out of Scope

- Payment method selain cash untuk offline transaction (tidak ditetapkan BRD).
- Payment processing engine — PRD-07; order lifecycle utama — PRD-06; shift & cash movement — PRD-08.
- Approval workflow & audit trail platform — PRD-16; device registration & lifecycle — PRD-19; integrasi eksternal — PRD-18; finance reconciliation secara keseluruhan — PRD-15.
- Retry mechanism, conflict resolution algorithm, background sync, sync scheduling → TBD (bukan requirement BRD).
- Detail teknis: format ID, database/teknologi local storage, format synchronization payload, API endpoint, retry interval, encryption mechanism, queue/worker, polling/WebSocket → SRS, API Contract, Data Model, Architecture, Technical Design.

*Dokumen ini adalah turunan fungsional dari PRD-17; detail teknis ditentukan pada SRS/Technical Design.*