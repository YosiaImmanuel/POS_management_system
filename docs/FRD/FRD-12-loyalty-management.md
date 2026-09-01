# FRD - Unified Multibranch POS Platform - Modul Loyalty Management

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Loyalty Management | PRD-12 (`docs/PRD/PRD-12-loyalty-management.md`) | P1 / Should Have — Phase 3 Finance, Omnichannel & CRM (membership, tier, poin); point earning rule = P0 | Draft |

**Sumber BRD:** BR-CRM-04, BR-CRM-09, BR-CRM-10, BR-CRM-13, BR-CRM-14, BR-CRM-15, BRU-02, BRU-12, BRU-14, BR-FIN-05.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk program loyalitas terpusat — membership management, customer tier management, point earning, point redemption, point expiry, point cancellation/reversal, point ledger, serta penyediaan loyalty context (membership/tier/point) bagi POS, Promotion & Discount, dan Reporting.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-LOY-01 | Tier List | Tier List | Marketing / CRM, HQ Marketing | Web |
| SC-LOY-02 | Tier Configuration / Detail | Tier Configuration, Tier Detail, Tier Eligibility Context | Marketing / CRM, HQ Marketing | Web |
| SC-LOY-03 | Membership List | Membership List | Marketing / CRM, Outlet Manager | Web |
| SC-LOY-04 | Membership Detail / Customer Membership | Membership Detail, Customer Membership, Membership Status, Tier Information | Marketing / CRM, Outlet Manager | Web |
| SC-LOY-05 | Customer Loyalty View | Customer Loyalty Summary, Membership, Current Tier, Point Balance, Point History | Marketing / CRM, Outlet Manager, Customer | Web |
| SC-LOY-06 | Point Ledger | Point Ledger, Point Balance | Marketing / CRM, Outlet Manager | Web |
| SC-LOY-07 | Point Earning | Point Earning | System (auto) / Marketing | Web / System |
| SC-LOY-08 | Point Redemption | Point Redemption | Customer / Cashier / Marketing | POS / Web |
| SC-LOY-09 | Point Expiry | Point Expiry | System (auto) | System |
| SC-LOY-10 | Point Cancellation / Reversal | Point Cancellation / Reversal | System (auto) | System |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-LOY-01 | Sistem harus membatasi pengelolaan membership/tier hanya untuk user yang memiliki permission sesuai organization & outlet scope. | Must | PRD-01, PRD-03, BRU-12 | BRU-12 | User tanpa permission tidak dapat mengelola loyalty. |
| FR-LOY-02 | Sistem harus mendukung pengelolaan keanggotaan pelanggan: menghubungkan membership dengan customer dan mengelola lifecycle sesuai business rule. | Should | PRD-12 Membership Management | BR-CRM-04 | Membership mengacu ke customer (PRD-05); status sesuai state. |
| FR-LOY-03 | Sistem harus merepresentasikan status membership (Active / Inactive / Suspended / Expired) sesuai model yang disepakati; enum final dikunci SRS. | Should | PRD-12 Loyalty State | BR-CRM-04 | Membership tidak aktif tidak dapat menggunakan benefit loyalty. |
| FR-LOY-04 | Sistem harus mendukung definisi & pengelolaan tingkatan pelanggan (tier) beserta statusnya. | Should | PRD-12 Tier Management | BR-CRM-04 | Tier dapat diberikan ke customer; tier non-aktif tidak diberikan ke customer baru. |
| FR-LOY-05 | Sistem harus mendukung hubungan customer-to-tier dan menyediakan tier context bagi modul lain. | Should | PRD-12 Customer Tier | BR-CRM-04 | Tier ditentukan sesuai rule evaluasi (formula di SRS). |
| FR-LOY-06 | Sistem harus mencatat point earning dari aktivitas/transaksi yang memenuhi aturan loyalty: membuat entry ledger, memperbarui saldo, dan menyimpan reference ke source event. | Should | PRD-12 Point Earning | BR-CRM-13, BRU-14 | Hanya transaksi/event eligible yang memperoleh poin. |
| FR-LOY-07 | Sistem harus hanya memberikan poin untuk transaksi yang memenuhi status & aturan yang disetujui. | Must | PRD-12 Point Earning Rule | BRU-14 | Status & aturan transaksi harus valid sebelum poin diberikan. |
| FR-LOY-08 | Sistem harus mendukung penukaran poin: memvalidasi saldo, mencatat redemption, mengurangi saldo, dengan reference yang dapat ditelusuri. | Should | PRD-12 Point Redemption | BR-CRM-13 | Saldo tidak mencukupi → Insufficient Points (ditolak). |
| FR-LOY-09 | Sistem harus menandai/memproses poin yang melewati masa berlaku sesuai rule loyalty dan memperbarui saldo. | Should | PRD-12 Point Expiry | BR-CRM-14 | Durasi & mekanisme expiry (batch/saldo, jadwal) dikunci SRS. |
| FR-LOY-10 | Sistem harus membatalkan poin yang berasal dari transaksi yang dibatalkan: menemukan point earning terkait, mencatat cancellation/reversal, dan memperbarui saldo. | Should | PRD-12 Point Cancellation | BR-CRM-14 | Point earning terkait transaksi yang dibatalkan dibatalkan/dibalik. |
| FR-LOY-11 | Sistem harus memelihara point ledger yang dapat menampilkan perolehan, penukaran, kedaluwarsa, dan pembatalan/reversal; saldo diturunkan dari aktivitas tercatat. | Should | PRD-12 Point Ledger | BR-CRM-13, BR-CRM-14 | Balance konsisten dengan ledger; struktur detail di SRS. |
| FR-LOY-12 | Sistem harus menyediakan loyalty context (membership, tier, point) kepada POS dan Promotion Engine untuk kebutuhan member price & bonus point. | Should | PRD-12 Loyalty Context | BR-CRM-09, BR-CRM-10 | POS/PRD-11 menggunakan context; ledger tetap milik PRD-12. |
| FR-LOY-13 | Sistem harus mempertahankan integritas transaksi/loyalty: perubahan master tidak mengubah record poin historis. | Must | PRD-12 Historical Integrity | BRU-02 | Poin historis tidak berubah oleh perubahan konfigurasi. |
| FR-LOY-14 | Sistem harus menyediakan data loyalty (active membership, customer by tier, points earned/redeemed/expired/cancelled, outstanding balance, aktivitas per periode/outlet) sebagai source reporting bila metric diaktifkan. | Should | PRD-12 Loyalty Reporting Context | BR-FIN-05, BR-CRM-13/14 | Formula & definisi metric final di SRS/requirement reporting. |
| FR-LOY-15 | Advanced customer segmentation tidak termasuk core loyalty (BR-CRM-15) — Could / Future. | Must (kecuali) | BR-CRM-15 | — | Out of scope modul ini. |

---

## 3. Detail Layar

### SC-LOY-04 — Membership Detail / Customer Membership

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Membership ID | Identifier | Unik (internal) | Ya |
| Customer | Reference | Mengacu customer (PRD-05) | Ya |
| Status | Enum | Active / Inactive / Suspended / Expired (enum final TBD) | Ya |
| Tier | Reference | Mengacu tier configuration | Kondisional |
| Effective Period | Datetime | Periode berlaku bila dibutuhkan | Kondisional |

### SC-LOY-02 — Tier Configuration / Detail

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Tier Name | Text | Nama tier | Ya |
| Status | Enum | Active / Inactive / Retired | Ya |
| Eligibility Rule | Rule | Kriteria tier; formula tidak ditentukan BRD | Kondisional |

### SC-LOY-05 — Customer Loyalty View

| Section | Isi | Aturan |
| :---- | :---- | :---- |
| Loyalty Summary | Membership status, current tier, point balance | Data dalam scope (BRU-12) |
| Point History | Timeline earning / redemption / expiry / cancellation | Dari point ledger |

### SC-LOY-08 — Point Redemption

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Customer | Reference | Pemilik saldo poin | Ya |
| Reward / Redemption Request | Rule | Jenis reward & aturan ditentukan program loyalty | Ya |
| Point Balance | Display | Saldo tervalidasi sebelum redemption | Ya |
| Action | Aksi | Validasi saldo → catat redemption → kurangi saldo | Ya |

### SC-LOY-09 — Point Expiry (System)

- Proses poin yang melewati masa berlaku: buat expiry ledger entry → update balance (BR-CRM-14).
- Durasi, per-batch vs saldo, jadwal, timezone, urutan penggunaan → SRS.

### SC-LOY-10 — Point Cancellation / Reversal (System)

- Flow: transaksi dibatalkan → temukan point earning terkait → buat cancellation/reversal entry → update balance (BR-CRM-14).
- Mekanisme (ledger baru vs ubah record lama) → SRS.

---

## 4. Aturan Bisnis & Perhitungan

- **Earning rule (BRU-14):** poin hanya diberikan untuk transaksi yang memenuhi status & aturan yang disetujui.
- **Balance dari ledger (BR-CRM-13/14):** saldo poin diturunkan dari aktivitas loyalty tercatat (earn, redeem, expire, cancel/reverse); konsistensi balance-proporsional dikunci SRS.
- **Kedaluwarsa & pembatalan (BR-CRM-14):** poin yang lewat masa berlaku diproses expired; poin dari transaksi yang dibatalkan dibatalkan/dibalik.
- **Integritas (BRU-02):** perubahan master loyalty tidak mengubah record poin historis.
- **Access (BRU-12):** data loyalty dipisahkan antar-brand/franchise; akses mengikuti role & organization scope.
- **Boundary:** ledger loyalitas dimiliki PRD-12; PRD-11 (promo) hanya menggunakan membership/tier/point context.
- Formula earning, formula redemption, aturan naik/turun tier, durasi & mekanisme expiry, jenis reward, dan strategi concurrency balance → SRS/Technical Design.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Membership Created | Toast | "Keanggotaan berhasil dibuat." |
| Membership Updated | Toast | "Keanggotaan berhasil diperbarui." |
| Membership Active | Status | "Keanggotaan aktif." |
| Membership Inactive | Status | "Keanggotaan tidak aktif." |
| Tier Updated | Toast | "Tingkatan pelanggan berhasil diperbarui." |
| Point Earned | Success | "Poin berhasil ditambahkan." |
| Point Redeemed | Success | "Poin berhasil ditukarkan." |
| Insufficient Point | Error | "Saldo poin Anda tidak mencukupi." |
| Point Expired | Warning | "Poin yang telah kedaluwarsa tidak dapat digunakan." |
| Point Cancelled | Info | "Poin terkait transaksi telah dibatalkan." |
| Point Reversed | Info | "Poin telah dikoreksi sesuai pembatalan transaksi." |
| Loyalty Error | Error | "Proses loyalty tidak dapat dilakukan. Silakan coba kembali." |
| Empty Point History | Empty | "Belum ada aktivitas poin." |
| Empty Membership | Empty | "Customer belum memiliki keanggotaan." |
| Empty Tier | Empty | "Belum ada tingkatan pelanggan." |
| Loyalty Updated | Toast | "Data loyalty berhasil diperbarui." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-LOY-01 | User tanpa permission tidak dapat mengelola data loyalty. |
| FR-LOY-02 | Membership dapat dikaitkan dengan customer & status dapat dikelola. |
| FR-LOY-03 | Status membership merefleksikan lifecycle; inactive tidak menggunakan benefit. |
| FR-LOY-04 | Tier dapat didefinisikan & statusnya dikelola. |
| FR-LOY-05 | Customer dapat memiliki tier & konteks tier tersedia bagi modul lain. |
| FR-LOY-06 | Point earning tercatat, saldo diperbarui, source event dapat ditelusuri. |
| FR-LOY-07 | Poin hanya diberikan untuk transaksi yang memenuhi status & aturan. |
| FR-LOY-08 | Redemption memvalidasi saldo, tercatat, dan saldo berkurang. |
| FR-LOY-09 | Poin yang lewat masa berlaku diproses expired & saldo diperbarui. |
| FR-LOY-10 | Point earning terkait transaksi yang dibatalkan ditemukan, dicatat, & saldo diperbarui. |
| FR-LOY-11 | Ledger menampilkan earning, redemption, expiry, & cancellation/reversal; saldo konsisten. |
| FR-LOY-12 | POS/PRD-11 menerima loyalty context; ledger loyalitas tetap milik PRD-12. |
| FR-LOY-13 | Record poin historis tidak berubah oleh perubahan master. |
| FR-LOY-14 | Data loyalty tersedia sebagai source reporting sesuai metric yang diaktifkan. |
| FR-LOY-15 | Advanced customer segmentation tidak termasuk scope modul ini. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-LOY-01 | PRD-12 Dependency (PRD-01/03) | BRU-12 |
| FR-LOY-02, 03 | PRD-12 Membership Management | BR-CRM-04 |
| FR-LOY-04, 05 | PRD-12 Tier Management | BR-CRM-04 |
| FR-LOY-06 | PRD-12 Point Earning | BR-CRM-13, BRU-14 |
| FR-LOY-07 | PRD-12 Point Earning Rule | BRU-14 |
| FR-LOY-08 | PRD-12 Point Redemption | BR-CRM-13 |
| FR-LOY-09 | PRD-12 Point Expiry | BR-CRM-14 |
| FR-LOY-10 | PRD-12 Point Cancellation | BR-CRM-14 |
| FR-LOY-11 | PRD-12 Point Ledger | BR-CRM-13, BR-CRM-14 |
| FR-LOY-12 | PRD-12 Loyalty Context | BR-CRM-09, BR-CRM-10 |
| FR-LOY-13 | PRD-12 Historical Integrity | BRU-02 |
| FR-LOY-14 | PRD-12 Loyalty Reporting Context | BR-FIN-05, BR-CRM-13/14 |
| FR-LOY-15 | PRD-12 Out of Scope | BR-CRM-15 |

---

## 8. Batas & Out of Scope

- Customer profile master, communication consent, riwayat transaksi customer — PRD-05.
- Promotion engine, discount/voucher/bundling/happy hour — PRD-11.
- Product/category/catalog master — PRD-04.
- POS checkout/order creation — PRD-06; payment processing — PRD-07; inventory movement — PRD-09.
- Finance/accounting posting — PRD-15; approval workflow & audit trail platform — PRD-16.
- Advanced customer segmentation (BR-CRM-15) — Could / Future.
- Detail teknis: enum final status & jenis point transaction, schema PostgreSQL, endpoint Laravel, component Next.js, scheduler/job expiry, strategi concurrency point balance, formula earning/redemption/tier → SRS/Technical Design.

*Dokumen ini adalah turunan fungsional dari PRD-12; detail teknis ditentukan pada SRS/Technical Design.*