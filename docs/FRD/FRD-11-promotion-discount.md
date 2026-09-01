# FRD - Unified Multibranch POS Platform - Modul Promotion & Discount

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Promotion & Discount | PRD-11 (`docs/PRD/PRD-11-promotion-discount.md`) | P0 / Must Have — Phase 3 Finance, Omnichannel & CRM (promosi & voucher); bundling, time-based, member price = P1; bonus point = P2 | Draft |

**Sumber BRD:** BR-HQ-06, BR-CRM-05, BR-CRM-06, BR-CRM-07, BR-CRM-08, BR-CRM-09, BR-CRM-10, BR-CRM-11, BR-CRM-12, BR-CRM-15, BR-POS-21, BRU-02, BRU-12, OBJ-02, OBJ-05, OBJ-07.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk mesin promosi terpusat — konfigurasi promotion/discount, diskon level item & order, voucher, eligibility, periode, cakupan outlet & channel, usage limit, budget, aturan kombinasi, bundling & happy hour (P1), harga khusus anggota (P1), konteks bonus point (P2), serta integrasi evaluasi otomatis pada POS.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-PRO-01 | Promotion List | Promotion Management | Business / HQ Marketing | Web |
| SC-PRO-02 | Create / Edit Promotion | Create Promotion, Edit Promotion, Basic Information | Business / HQ Marketing | Web |
| SC-PRO-03 | Promotion Detail | Promotion Detail, Promotion Status | Business / HQ Marketing | Web |
| SC-PRO-04 | Discount / Promotion Type | Set Discount / Promotion Type (item / order / voucher / bundling / happy hour / member price) | Business / HQ Marketing | Web |
| SC-PRO-05 | Eligibility Configuration | Set Eligibility | Business / HQ Marketing | Web |
| SC-PRO-06 | Period Configuration | Set Period (start & end) | Business / HQ Marketing | Web |
| SC-PRO-07 | Outlet Scope | Set Outlet & Outlet Group Scope | Business / HQ Marketing | Web |
| SC-PRO-08 | Channel Scope | Set Channel Scope | Business / HQ Marketing | Web |
| SC-PRO-09 | Usage Limit & Budget | Set Usage Limit & Budget | Business / HQ Marketing | Web |
| SC-PRO-10 | Combination Rule | Set Combination Rule | Business / HQ Marketing | Web |
| SC-PRO-11 | Voucher Configuration | Voucher Code, Voucher Validity, Voucher Status, Voucher Usage State | Business / HQ Marketing | Web |
| SC-PRO-12 | Publish / Status Promotion | Save / Publish, Validate Configuration | Business / HQ Marketing | Web |
| SC-PRO-13 | POS Promotion Evaluation | Applied Promotion, Applied Discount, Voucher Input, Voucher Validation, Promotion Rejection Reason | Cashier | POS |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-PRO-01 | Sistem harus membatasi pengelolaan promotion hanya untuk user yang memiliki permission sesuai organization & outlet scope. | Must | PRD-01, PRD-03, BRU-12 | BRU-12 | User tanpa permission tidak dapat membuka/mengubah promo. |
| FR-PRO-02 | Sistem harus menyediakan pembuatan & pengubahan promotion (basic information, tipe, eligibility, periode, scope, limit, budget, kombinasi). | Must | PRD-11 Promotion Management, BR-CRM-05/11/12 | BR-CRM-11, BR-CRM-12 | Konfigurasi tervalidasi sebelum simpan. |
| FR-PRO-03 | Sistem harus mendukung diskon pada level item yang dapat dievaluasi oleh POS. | Must | PRD-11 Item-Level Discount | BR-CRM-05, BR-POS-21 | Rule ter-evaluasi; hasil masuk perhitungan transaksi. |
| FR-PRO-04 | Sistem harus mendukung diskon pada keseluruhan order yang hasilnya masuk ke transaction calculation. | Must | PRD-11 Order-Level Discount | BR-CRM-05, BR-POS-21 | Hasil diskon tercermin pada total order. |
| FR-PRO-05 | Sistem harus mendukung voucher dengan kode unik dan masa berlaku; voucher hanya dapat digunakan ketika valid. | Must | PRD-11 Voucher | BR-CRM-08 | Kode divalidasi; di luar periode masa berlaku ditolak. |
| FR-PRO-06 | Sistem harus mendukung eligibility criteria; promo hanya diterapkan jika kriteria transaksi terpenuhi. | Must | PRD-11 Eligibility | BR-CRM-11 | Criteria dievaluasi; tidak terpenuhi = Not Eligible. |
| FR-PRO-07 | Sistem harus mendukung periode promo (start & end); promo tidak berlaku di luar periode. | Must | PRD-11 Promotion Period | BR-CRM-11 | Di luar periode = Expired / belum berlaku. |
| FR-PRO-08 | Sistem harus mendukung cakupan outlet (termasuk outlet group); outlet di luar cakupan tidak dapat menggunakan promo. | Must | PRD-11 Outlet Scope | BR-CRM-11, BR-HQ-06, OBJ-07 | Outlet di luar scope ditolak (Restricted). |
| FR-PRO-09 | Sistem harus mendukung cakupan channel; channel di luar cakupan tidak dapat menggunakan promo. | Must | PRD-11 Channel Scope | BR-CRM-11, OBJ-07 | Channel di luar scope ditolak (Restricted). |
| FR-PRO-10 | Sistem harus mendukung usage limit; promo tidak dapat digunakan setelah limit tercapai. | Must | PRD-11 Usage Limit | BR-CRM-12 | Setelah limit tercapai = Usage Limit Reached. |
| FR-PRO-11 | Sistem harus mendukung budget promo; sistem dapat mengetahui ketika budget mencapai batas. | Must | PRD-11 Promotion Budget | BR-CRM-12 | Budget habis = Budget Exhausted (ditolak). |
| FR-PRO-12 | Sistem harus menyimpan aturan kombinasi promo dan mengevaluasi promo mengikuti aturan tersebut. | Must | PRD-11 Combination Rule | BR-CRM-12 | Promo yang tidak boleh digabung ditolak (Combination Restricted). |
| FR-PRO-13 | Sistem harus mengevaluasi promo otomatis pada POS: load active promotion, cek periode, outlet, channel, eligibility, usage limit, budget, kombinasi; jika eligible terapkan diskon, jika tidak beri rejection reason; hasil masuk ke transaction calculation. | Must | PRD-11 Evaluasi Promo pada POS | BR-POS-21, BR-CRM-05 s.d. BR-CRM-12 | Alur evaluasi sesuai urutan designated; hasil & penolakan dikembalikan ke POS. |
| FR-PRO-14 | Sistem harus mempertahankan nilai diskon/promo pada transaksi final ketika promo diubah/dinonaktifkan kemudian. | Must | PRD-11 Historical Integrity | BRU-02 | Transaksi final tidak berubah oleh perubahan master promo. |
| FR-PRO-15 | Sistem harus mendukung bundling / beli-X-dapat-Y sesuai kemampuan yang ditetapkan. | Should | PRD-11 Bundling | BR-CRM-06 | Rule bundling terkonfigurasi & dievaluasi. |
| FR-PRO-16 | Sistem harus mendukung promo berbasis waktu (time-based) seperti happy hour. | Should | PRD-11 Happy Hour | BR-CRM-07 | Promo aktif hanya pada periode waktu yang ditentukan. |
| FR-PRO-17 | Sistem harus mendukung harga khusus anggota menggunakan member context (data loyalty dari PRD-12). | Should | PRD-11 Member Price | BR-CRM-09 | Member context tersedia & digunakan untuk eligibility/price. |
| FR-PRO-18 | Sistem harus menyediakan konteks promo untuk bonus point; ledger loyalitas ditangani PRD-12. | Could | PRD-11 Bonus Point | BR-CRM-10 | Promo memberikan context; pencatatan poin di PRD-12. |

---

## 3. Detail Layar

### SC-PRO-01 — Promotion List

| Elemen | Aturan & Validasi |
| :---- | :---- |
| List promotion | Tampilkan semua promo dalam scope (BRU-12) |
| Kolom | Nama, Tipe, Periode, Outlet/Channel Scope, Status, Usage, Budget |
| Aksi | Create, View, Edit, Publish, Disable |
| State | Loading, Empty ("Belum ada promo."), Error |

### SC-PRO-02/04 — Create / Edit Promotion & Discount Type

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Nama Promo | Text | Unik dalam scope | Ya |
| Tipe Diskon | Select | Item-level / Order-level / Voucher / Bundling / Happy Hour / Member Price | Ya |
| Diskon | Numeric (% / nominal) | Formula & jenis discount final ditentukan SRS | Kondisional |
| Target | Reference | Product / Category (dari PRD-04) untuk item-level | Kondisional |
| Status konfigurasi | Auto | Validasi kelengkapan konfigurasi (eligibility, periode, scope, limit, budget, kombinasi) | Ya |

### SC-PRO-05 — Eligibility Configuration

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Eligibility | Rule | Kriteria kelayakan transaksi (customer context dari PRD-05, member context dari PRD-12) | Ya |
| Detail rule | TBD | Bentuk rule builder final menunggu UI/UX sign-off | — |

### SC-PRO-06 — Period Configuration

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Start Period | Datetime | Awal berlakunya promo | Ya |
| End Period | Datetime | Akhir berlakunya promo; end ≥ start | Ya |

### SC-PRO-07 — Outlet Scope

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Scope | Reference | Outlet / Outlet Group / Brand / Region dalam scope (BR-HQ-06, OBJ-07) | Ya |
| Validasi | Auto | Outlet di luar scope ditolak saat evalusi | Ya |

### SC-PRO-08 — Channel Scope

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Channel | Select | Kanal yang tercakup (POS, QR ordering, marketplace — sesuai PRD-18) | Ya |

### SC-PRO-09 — Usage Limit & Budget

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Usage Limit | Numeric | Batas penggunaan; jenis limit final ditentukan SRS | Ya |
| Budget | Currency | Batas anggaran; formula consumption final ditentukan SRS | Ya |
| Indikator | Status | Limit tercapai / budget habis → promo otomatis tidak dapat digunakan | Ya |

### SC-PRO-10 — Combination Rule

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Combination Rule | Rule | Menentukan promo yang boleh/tidak boleh digabung | Ya |
| Validasi | Auto | Evaluasi mengikuti rule; kombinasi dilarang ditolak | Ya |

### SC-PRO-11 — Voucher Configuration

| Field | Tipe | Aturan | Wajib |
| :---- | :---- | :---- | :---- |
| Voucher Code | Text | Kode unik; format final ditentukan SRS | Ya |
| Validity | Datetime Range | Masa berlaku voucher | Ya |
| Status | State | Draft / Active / Disabled / Expired | Ya |
| Usage State | Counter (View) | Sisa pemakaian voucher | Kondisional |

### SC-PRO-12 — Publish / Status Promotion

- Simpan sebagai Draft, lalu Publish bila konfigurasi lengkap & valid (BR-CRM-11/12).
- Status: Draft, Active, Disabled, Expired.

### SC-PRO-13 — POS Promotion Evaluation

| Elemen | Aturan & Validasi |
| :---- | :---- |
| Evaluasi otomatis | Urutan: periode → outlet → channel → eligibility → usage limit → budget → kombinasi (BR-POS-21) |
| Applied Promotion / Discount | Tampilkan promo & nilai diskon yang diterapkan pada transaksi |
| Voucher Input | Input kode & validasi (Periode, Outlet, Channel, Eligibility, Usage/Budget) |
| Voucher Validation | Valid → diterapkan; invalid/expired/limit → error sesuai katalog |
| Rejection Reason | Tampilkan alasan penolakan promo (Not Eligible, Expired, Restricted, Limit Reached, Budget Exhausted, Combination Restricted) |

---

## 4. Aturan Bisnis & Perhitungan

- **Cakupan (BR-HQ-06, BRU-12):** HQ dapat mendistribusikan konfigurasi promo ke kelompok outlet; data/promo antar-brand & franchise dipisahkan sesuai scope.
- **Evaluasi otomatis POS (BR-POS-21, BR-CRM-05 s.d. 12):** aplikasi promo mengikuti urutan cek periode → outlet → channel → eligibility → usage limit → budget → combination rule; hasil diskon masuk ke perhitungan transaksi.
- **Voucher (BR-CRM-08):** voucher memiliki kode & masa berlaku; hanya dapat digunakan ketika masih valid.
- **Integritas historis (BRU-02):** perubahan/dinonaktifkannya promo tidak mengubah nilai transaksi final yang sudah terjadi.
- **Member price (BR-CRM-09):** membutuhkan member context dari PRD-12; jika requirement diaktifkan.
- **Bonus point (BR-CRM-10):** promo hanya menyediakan context; ledger poin dikelola PRD-12.
- **Forecast/metrik:** usage, voucher usage, discount value, budget consumption, pemakaian per outlet/channel/periode menjadi output reporting setelah analytics dikunci (PRD-10).
- Formula discount (%/nominal), prioritas antar promo, struktur rule engine, jenis usage limit, formula budget consumption, format kode voucher, dan algoritma evaluation → SRS/Technical Design.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Promotion Created | Toast | "Promo berhasil dibuat." |
| Promotion Updated | Toast | "Promo berhasil diperbarui." |
| Promotion Published | Success | "Promo berhasil dipublikasikan." |
| Promotion Disabled | Success | "Promo berhasil dinonaktifkan." |
| Promotion Active | Status | "Promo sedang aktif." |
| Promotion Expired | Status | "Promo sudah berakhir." |
| Promotion Not Eligible | Validation | "Promo tidak memenuhi kriteria transaksi." |
| Outlet Restricted | Validation | "Promo tidak berlaku di outlet ini." |
| Channel Restricted | Validation | "Promo tidak berlaku pada channel ini." |
| Voucher Invalid | Error | "Kode voucher tidak valid." |
| Voucher Expired | Error | "Voucher sudah tidak berlaku." |
| Voucher Limit Reached | Error | "Batas penggunaan voucher sudah tercapai." |
| Budget Exhausted | Error | "Anggaran promo sudah tercapai." |
| Combination Restricted | Error | "Promo tidak dapat digabungkan dengan promo lainnya." |
| Promotion Applied | Success | "Promo berhasil diterapkan." |
| Promotion Not Applied | Error | "Promo tidak dapat diterapkan." |
| Validation Error | Validation | "Periksa kembali konfigurasi promo." |
| Empty Promotion | Empty | "Belum ada promo." |
| Scope Restricted | Access / Scope | "Promo ini berada di luar cakupan outlet atau channel Anda." |
| Discount Calculation | POS | "Diskon berhasil dihitung." |
| Member Price | POS | "Harga khusus anggota diterapkan." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-PRO-01 | User tanpa permission tidak dapat mengelola promo (akses sesuai BRU-12). |
| FR-PRO-02 | Promo dapat dibuat/diubah dengan konfigurasi lengkap dan tervalidasi. |
| FR-PRO-03 | Diskon item-level terkonfigurasi & hasilnya terekam pada perhitungan transaksi. |
| FR-PRO-04 | Diskon order-level terkonfigurasi & hasilnya masuk transaction calculation. |
| FR-PRO-05 | Voucher dengan kode unik & masa berlaku hanya dapat digunakan saat valid. |
| FR-PRO-06 | Promo hanya diterapkan ketika eligibility criteria terpenuhi. |
| FR-PRO-07 | Promo berlaku hanya di dalam periode (start–end) yang dikonfigurasi. |
| FR-PRO-08 | Outlet di luar cakupan (termasuk outlet group) tidak dapat menggunakan promo. |
| FR-PRO-09 | Channel di luar cakupan tidak dapat menggunakan promo. |
| FR-PRO-10 | Promo berhenti digunakan setelah usage limit tercapai. |
| FR-PRO-11 | Sistem mengetahui & menolak saat budget promo habis. |
| FR-PRO-12 | Evaluasi promo mengikuti combination rule yang tersimpan. |
| FR-PRO-13 | POS mengevaluasi promo otomatis sesuai urutan designated; eligible → diskon diterapkan, tidak → rejection reason dikembalikan. |
| FR-PRO-14 | Nilai diskon pada transaksi final tidak berubah ketika master promo diubah. |
| FR-PRO-15 | Rule bundling / beli-X-dapat-Y dapat dikonfigurasi & dievaluasi. |
| FR-PRO-16 | Happy hour / time-based promo hanya aktif pada periode waktu tertentu. |
| FR-PRO-17 | Harga khusus anggota diterapkan saat member context tersedia (PRD-12). |
| FR-PRO-18 | Promo menyediakan context bonus point; ledger ditangani PRD-12. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-PRO-01 | PRD-11 Dependency (PRD-01/03) | BRU-12 |
| FR-PRO-02 | PRD-11 Promotion Management | BR-CRM-05, BR-CRM-11, BR-CRM-12 |
| FR-PRO-03 | PRD-11 Item-Level Discount | BR-CRM-05, BR-POS-21 |
| FR-PRO-04 | PRD-11 Order-Level Discount | BR-CRM-05, BR-POS-21 |
| FR-PRO-05 | PRD-11 Voucher | BR-CRM-08 |
| FR-PRO-06 | PRD-11 Eligibility | BR-CRM-11 |
| FR-PRO-07 | PRD-11 Promotion Period | BR-CRM-11 |
| FR-PRO-08 | PRD-11 Outlet Scope | BR-CRM-11, BR-HQ-06, OBJ-07 |
| FR-PRO-09 | PRD-11 Channel Scope | BR-CRM-11, OBJ-07 |
| FR-PRO-10 | PRD-11 Usage Limit | BR-CRM-12 |
| FR-PRO-11 | PRD-11 Promotion Budget | BR-CRM-12 |
| FR-PRO-12 | PRD-11 Combination Rule | BR-CRM-12 |
| FR-PRO-13 | PRD-11 Evaluasi Promo pada POS | BR-POS-21, BR-CRM-05 s.d. BR-CRM-12 |
| FR-PRO-14 | PRD-11 Historical Integrity | BRU-02 |
| FR-PRO-15 | PRD-11 Bundling | BR-CRM-06 |
| FR-PRO-16 | PRD-11 Time-Based / Happy Hour | BR-CRM-07 |
| FR-PRO-17 | PRD-11 Member Price | BR-CRM-09 |
| FR-PRO-18 | PRD-11 Bonus Point | BR-CRM-10 |

---

## 8. Batas & Out of Scope

- Loyalty ledger (membership, tier, earning/redemption, expiry, cancellation poin) — PRD-12; PRD-11 tidak mengambil alih pencatatan poin.
- Membuat/mengelola transaksi & order (PRD-06), customer master & consent (PRD-05), product/category master (PRD-04), pelaporan (PRD-10), approval & audit trail platform (PRD-16), posting/reconciliation finance (PRD-15), kanal/marketplace & QR ordering (PRD-18).
- Segmentasi pelanggan (BR-CRM-15) — Could / Out of Scope / Future.
- Advanced promotion analytics — TBD setelah requirement analytics dikunci.
- Detail teknis: formula discount (%/nominal), prioritas antar promo, struktur rule engine, jenis usage limit, formula budget consumption, format kode voucher, schema PostgreSQL, endpoint Laravel, component Next.js, caching, dan algoritma promotion evaluation → SRS/Technical Design.

*Dokumen ini adalah turunan fungsional dari PRD-11; detail teknis ditentukan pada SRS/Technical Design.*