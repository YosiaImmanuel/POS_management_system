# FRD - Unified Multibranch POS Platform - Modul Customer Management

| MODUL | SUMBER PRD | PRIORITAS | STATUS |
| :---- | :---- | :---- | :---- |
| Customer Management | PRD-05 (`docs/PRD/PRD-05-customer-management.md`) | P0 / Must Have — Phase 1 Core POS & HQ | Draft |

**Sumber BRD:** BR-CRM-01, BR-CRM-02, BR-CRM-03, BRU-12, BRU-13, BRU-18, NBR-07, REG-01, PB-02, PB-08, BR-FIN-05.

**Ruang lingkup dokumen:** spesifikasi fungsional dan layar untuk customer profile terpusat, customer search & lookup, communication consent management, riwayat transaksi pelanggan lintas outlet, referensi membership, dan privasi data pelanggan.

---

## 1. Screen Inventory

| Kode | Nama Layar | Fitur Terkait | Aktor | Platform |
| :---- | :---- | :---- | :---- | :---- |
| SC-CUS-01 | Customer List | Customer Profile | HQ / CRM User | Web |
| SC-CUS-02 | Customer Search | Customer Search & Lookup | HQ / CRM User / Outlet | Web |
| SC-CUS-03 | Customer Detail / Create / Edit | Customer Profile | HQ / CRM User | Web |
| SC-CUS-04 | Communication Consent | Consent Management | HQ / CRM User | Web |
| SC-CUS-05 | Customer Transaction History | Transaction History | HQ / CRM User / Outlet | Web |
| SC-CUS-06 | Consent Withdrawal | Consent Management | HQ / CRM User | Web |
| SC-CUS-07 | Data Subject Request | Data Privacy | Legal / DPO / CRM | Web |

---

## 2. Functional Requirements

| FR ID | Pernyataan Fungsional | Prioritas | Sumber | Business Rule | Validasi |
| :---- | :---- | :---- | :---- | :---- | :---- |
| FR-CUS-01 | Sistem harus menyimpan profil pelanggan beserta atribut yang disetujui kebijakan. | Must | BR-CRM-01 | — | Hanya atribut yang diizinkan yang disimpan. |
| FR-CUS-02 | Sistem harus mencari & menampilkan customer berdasarkan identifier yang tersedia. | Must | BR-CRM-01 | — | Hasil sesuai access scope. |
| FR-CUS-03 | Sistem harus mencatat consent komunikasi per tujuan dan memperbaruinya. | Must | BR-CRM-02, BRU-13 | BRU-13 | Consent terkait customer & purpose. |
| FR-CUS-04 | Sistem harus menyediakan mekanisme penarikan consent (withdrawal). | Must | REG-01 | REG-01 | Consent dapat ditarik & tercatat. |
| FR-CUS-05 | Sistem harus menampilkan riwayat transaksi customer lintas outlet (sumber PRD-06). | Must | BR-CRM-03 | — | Konteks outlet tampil; sesuai scope akses. |
| FR-CUS-06 | Sistem harus menyediakan referensi customer terhadap membership/tier. | Should | BR-CRM-04 | — | Detail loyalty di PRD-12. |
| FR-CUS-07 | Sistem harus memproses data pribadi customer hanya untuk tujuan yang diberitahukan & disetujui. | Must | BRU-18, NBR-07 | REG-01 | Consent valid saat pemrosesan. |
| FR-CUS-08 | Sistem harus menerapkan akses data customer sesuai role & organization scope. | Must | BRU-12 | BRU-12 | Scope per pengguna. |
| FR-CUS-09 | Sistem harus melayani hak subjek data (akses, koreksi, penghapusan) sesuai kebijakan/regulasi. | Must | REG-01 | REG-01 | Request ditangani per policy. |

---

## 3. Detail Layar

### SC-CUS-01/02/03 — Customer List / Search / Detail

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Customer Identifier | Identifier | Membedakan customer | Ya |
| Customer Attributes | Data sesuai kebijakan | Hanya atribut disetujui (daftar di SRS) | Kondisional |
| Organization Scope | Reference | Konteks akses (BRU-12) | Ya |
| Status | Enum | Active / Inactive (sesuai policy) | Ya |

Perilaku: buat customer → input atribut yang diizinkan → validasi → simpan → dapat digunakan modul lain. Edit hanya pada atribut yang diizinkan.

### SC-CUS-04/06 — Communication Consent

| Field | Tipe | Aturan & Validasi | Wajib |
| :---- | :---- | :---- | :---- |
| Customer | Reference | Customer valid | Ya |
| Consent Status | Boolean/State | Granted / Not Granted | Ya |
| Consent Purpose | Reference/Enum | Tujuan komunikasi dibedakan | Ya |
| Consent Updated At | DateTime | Traceability | Ya |
| Withdrawal Status | State | Ditarik berapa pun | Kondisional |

Perilaku: lihat status → perbarui sesuai keputusan customer → simpan → status terbaru menjadi acuan komunikasi.

### SC-CUS-05 — Customer Transaction History

- Ambil transaksi customer dari PRD-06 → tampilkan lintas outlet dengan konteks outlet.
- Terapkan access scope user; grup/tampilkan per outlet.

### SC-CUS-07 — Data Subject Request

- Layani akses, koreksi, penghapusan data customer sesuai policy/regulasi (REG-01).

---

## 4. Aturan Bisnis & Perhitungan

- **BRU-13:** komunikasi hanya dilakukan berdasarkan consent yang tercatat; tanpa consent = tidak eligible.
- **BRU-18/REG-01:** data pribadi hanya diproses untuk tujuan yang disetujui; consent tercatat, dapat ditarik; hak akses/koreksi/hapus dilayani.
- **BRU-12:** akses data & ekspor customer mengikuti role dan cakupan organisasi.
- Tidak ada perhitungan numerik utama. Member/loyalty & promosi ditangani PRD-12/PRD-11.

---

## 5. Katalog Pesan & Error

| Kondisi | Tipe | Pesan |
| :---- | :---- | :---- |
| Customer Created | Toast | "Data pelanggan berhasil disimpan." |
| Customer Updated | Toast | "Data pelanggan berhasil diperbarui." |
| Consent Granted / Updated | Success | "Persetujuan komunikasi berhasil disimpan/diperbarui." |
| Consent Withdrawn | Warning | "Persetujuan komunikasi telah ditarik." |
| Customer Not Found | Empty/Error | "Pelanggan tidak ditemukan." |
| No Transaction History | Empty | "Belum ada riwayat transaksi untuk pelanggan ini." |
| Restricted Customer Data | Error | "Anda tidak memiliki akses untuk melihat data pelanggan ini." |
| Invalid Customer Data | Validation | "Periksa kembali data pelanggan yang Anda masukkan." |
| Consent Required | Privacy | "Persetujuan pelanggan diperlukan untuk proses ini." |
| Customer Search Empty | Empty | "Tidak ada pelanggan yang sesuai dengan pencarian." |

---

## 6. Acceptance Criteria per FR

| FR ID | Acceptance Criteria |
| :---- | :---- |
| FR-CUS-01 | Customer profile dibuat; hanya atribut diizinkan tersimpan. |
| FR-CUS-02 | Customer dapat dicari & dibuka sesuai scope. |
| FR-CUS-03 | Consent dapat dicatat & diperbarui; terkait purpose. |
| FR-CUS-04 | Consent dapat ditarik & status tercatat. |
| FR-CUS-05 | Riwayat transaksi lintas outlet tampil sesuai scope. |
| FR-CUS-06 | Customer dapat dirujuk ke membership. |
| FR-CUS-07 | Data hanya diproses untuk tujuan disetujui. |
| FR-CUS-08 | Akses customer mengikuti role/scope. |
| FR-CUS-09 | Hak subjek data dapat dilayani. |

---

## 7. Traceability

| FR ID | PRD Source | BRD ID |
| :---- | :---- | :---- |
| FR-CUS-01, 02 | PRD-05 Customer Profile | BR-CRM-01 |
| FR-CUS-03 | PRD-05 Consent Management | BR-CRM-02, BRU-13 |
| FR-CUS-04 | PRD-05 Consent Withdrawal | REG-01 |
| FR-CUS-05 | PRD-05 Transaction History | BR-CRM-03 |
| FR-CUS-06 | PRD-05 Membership Reference | BR-CRM-04 |
| FR-CUS-07 | PRD-05 Data Privacy | BRU-18, NBR-07 |
| FR-CUS-08 | PRD-05 Access Scope | BRU-12 |
| FR-CUS-09 | PRD-05 Data Subject Rights | REG-01 |

---

## 8. Batas & Out of Scope

- Product/catalog (PRD-04), POS checkout/order (PRD-06), payment (PRD-07), loyalty penuh (PRD-12), promotion engine (PRD-11), segmentation engine (BR-CRM-15, Could), finance customer posting (PRD-15), audit trail platform (PRD-16), user/role/permission definition (PRD-03).
- Daftar field customer final, struktur consent database, enkripsi, data retention, dan algoritma segmentasi → SRS/Technical Design/privacy policy.

*Dokumen ini adalah turunan fungsional dari PRD-05; detail teknis ditentukan pada SRS/Technical Design.*