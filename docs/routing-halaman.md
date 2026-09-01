# Routing Halaman Platform — Pemetaan Role → Halaman

**Tujuan:** satu sumber acuan yang menjelaskan, untuk setiap role pengguna platform, ke aplikasi/halaman mana dia masuk (landing view), menu apa yang terlihat, dan data/scope apa yang boleh diakses — sehingga konsisten saat membangun mockup dan implementasi.

**Sumber:** FRD-01 s.d. FRD-22 (Screen Inventory & Functional Requirements), PRD-03, PRD-01, BR-HQ-10, BR-HQ-12/13, BRU-12.

---

## 1. Kerangka Akses

- **Effective access = permission(role) + organization scope(user)** — FRD-03 FR-URP-06.
- **1 user = 1 akun = 1 login.** Role menentukan *apa yang bisa dilakukan*; scope menentukan *data siapa yang boleh dilihat*.
- **Dua aplikasi web utama:**
  - `/pos` — operasional outlet (kasir, waiter, kitchen, outlet manager).
  - `/headquarter` — pengelolaan seluruh cabang (HQ, finance, audit, IT, dsb.).
- **Scope 3 level** (FRD-03 FR-URP-05): `Organization` → `Region` → `Outlet`.
- **Catatan:** daftar role di bawah adalah **role referensi** dari Screen Inventory FRD. Role bersifat konfigurasi (bisa dibuat/diubah, FRD-03 FR-URP-03) dan tidak membatasi jumlah pengguna per role.

---

## 2. Aplikasi `/pos` — Sisi Outlet

| Role | Landing view | Menu / fitur terlihat | Scope |
| :---- | :---- | :---- | :---- |
| **Cashier / Kasir** | POS Main (SC-POS-01) | POS & Order (SC-POS-01..16), Shift & Kas (SC-SHF-01..07), Payment (SC-PAY-01..08) | Outlet |
| **Waiter / Service Staff** | Table view / POS waiter (SC-FNB-04) | Table transfer & merge (SC-FNB-04/05), Queue / Waiting List (SC-FNB-06) | Outlet |
| **Kitchen Staff** | KDS Ticket List (SC-FNB-08) | KDS & preparation (SC-FNB-08/09), Menu Sold Out (SC-FNB-10) | Outlet |
| **Outlet Manager** | Outlet Dashboard (SC-RPT-02) | Dashboard outlet, approval refund/void/payout (SC-POS-14/15/16, SC-SHF-07/08), Shift Exception (SC-SHF-10), Floor & Table setup (SC-FNB-01..03), stok & opname (SC-INV-02/10..12) | Outlet |

**Catatan sisi outlet:**
- Cashier **tidak dapat refund/void tanpa approval** Outlet Manager (FRD-06 FR-POS-12/13, FRD-08 SC-SHF-07/08).
- Waiter & Kitchen hanya melihat konteks outlet mereka; tidak perlu mengakses pembayaran/master.

**Mockup:** `ui-mockup-pos.html` sudah mereplikasi tabel di atas sebagai **satu file role-based** — role dipilih saat login (SC-AUTH-01), manager melewati PIN (SC-AUTH-02), lalu masuk ke landing & menu sesuai role di atas. Kasir harus membuka shift dulu (SC-SHF-01/02) sebelum masuk POS Main.

**Mockup retail (omnichannel):** `ui-mockup-retail.html` menambahkan **3 role retail** dengan landing & menu terpisah (FRD-21):

| Role retail | Landing view | Menu / fitur terlihat |
| :---- | :---- | :---- |
| **Retail Kasir** | POS Retail — Checkout (SC-POS-01) | POS Retail (SC-POS-01/02), Barcode Timbangan (SC-RTL-09), Shift & Kas (SC-SHF-01..09), Return (SC-RTL-01/02), Exchange (SC-RTL-03), Multi-Location Stock read-only (SC-RTL-05) |
| **Back Office / Inventory** | Return Orders (SC-RTL-01) | Return (SC-RTL-01/02), Exchange (SC-RTL-03), Cross-Outlet Return (SC-RTL-04), Fulfillment BOPIS/SFS (SC-RTL-06), Batch & Expiry (SC-RTL-07), Serial Number (SC-RTL-08), Multi-Location Stock read-only (SC-RTL-05) |
| **Outlet Manager (retail)** | Dashboard Retail (SC-RPT-02) | Dashboard retail, Approval Inbox retur/penukaran (SC-AUD-01..03), Multi-Location Stock read-only (SC-RTL-05) |

Catatan retail: high-risk (Outlet Manager) melewati PIN 1234 (SC-AUTH-02) saat login; outlet tujuan landing tetap Outlet Senayan; stok lintas lokasi read-only (sumber kebenaran PRD-09).

---

## 3. Aplikasi `/headquarter` — Sisi HQ

| Role | Landing view | Menu / fitur terlihat | Contoh scope |
| :---- | :---- | :---- | :---- |
| **HQ Admin / Management** | HQ Dashboard (SC-RPT-01) | Dashboard, Organisasi & Outlet (SC-ORG-01..12), Laporan agregat (SC-RPT-01/03..09) | Seluruh organisasi |
| **Product Admin** | Produk & Katalog (SC-PRD-01) | Produk, Kategori, Harga, Pajak/SC, Katalog & Distribusi (SC-PRD-01..10), Product Availability (SC-PRD-09) | Seluruh outlet (distribusi ke outlet group) |
| **Administrator** | Pengguna & Role (SC-URP-01) | User Management (SC-URP-01..04), Role & Permission (SC-URP-05..08), Organization Scope (SC-URP-09), Approval & Audit (SC-AUD-01..06) | Seluruh organisasi |
| **Finance HQ** | Finance & Rekonsiliasi (SC-RPT-09) | Laporan Keuangan (SC-RPT-09), Payment Settlement (SC-PAY-11/12), Rekonsiliasi Payment (SC-PAY-12) | Seluruh / per region |
| **Ops / Inventory Admin / Warehouse** | Inventory Dashboard (SC-INV-01) | Inventory (SC-INV-01..13), Transfer antar outlet (SC-INV-05..08), Opname & Variance (SC-INV-10..12), Inventory Report (SC-RPT-06) | Seluruh / per region / per warehouse |
| **Internal Audit** | Audit Trail (SC-AUD-05) | Audit Trail & Detail (SC-AUD-05/06), Exception Report (SC-RPT-10), Shift/Cash history (SC-SHF-04/06) | Seluruh organisasi |
| **IT / Support** | Monitoring & Support (SC-MON-01) | Device & Register (SC-DEV-01..10), Monitoring & Incident (SC-MON-01..06) | Seluruh outlet |
| **CRM User** | Customer List (SC-CUS-01) | Customer Profile (SC-CUS-01..06), Consent (SC-CUS-04/06), Data Subject Request (SC-CUS-07) | Seluruh outlet |

**Catatan sisi HQ:**
- **Semua role HQ masuk ke `/headquarter`** (1 aplikasi terpadu, PRD-10); yang membedakan adalah menu yang muncul (permission) dan data yang tampil (scope).
- Data di luar scope **tidak muncul dan ditolak 403** (FRD-03 FR-URP-06, BRU-12); bukan sekadar menyembunyikan menu.
- **Role high-risk** (mis. Finance HQ untuk aktivitas sensitif/approval) dapat diminta **autentikasi berlapis** saat login/aksi (FRD-01 FR-AUTH-05, FRD-03 FR-URP-09).
- Approval antar user dilarang self-approval (FRD-03 FR-URP-11).

**Mockup HQ:** `ui-mockup-hq.html` mereplikasi tabel di atas sebagai **1 file role-based** — 8 role HQ dipilih saat login (SC-AUTH-01), role high-risk **Finance HQ** melewati PIN 1234 (SC-AUTH-02), lalu masuk ke landing & menu sesuai role; **semua item menu yang terlihat bisa dibuka** (17 halaman: dashboard, monitoring, laporan, finance, org, shift, inventory, produk, customers, promo, loyalty, purchasing, users, audit, device, integration, implementation). Dashboard (SC-RPT-01) **hanya untuk HQ Admin**; role lain masuk langsung ke landing modulnya. Pemetaan menu per role di file mengikuti tabel §3 (mis. monitoring hanya HQ Admin & IT, inventory hanya Ops & HQ Admin, finance hanya Finance HQ & HQ Admin, dst.).

| Role HQ | Landing view di mockup | Menu / fitur terlihat di mockup |
| :---- | :---- | :---- |
| **HQ Admin** (Rizky Pratama) | Dashboard | Dashboard · Monitoring · Organisasi · Shift · Inventory · Produk · Pelanggan · Laporan · Finance · Purchasing · Users · Audit *(12 modul — device/integration/implementation khusus IT sesuai FRD)* |
| **Product Admin** (Maya Sari) | Produk | Produk · Promo · Loyalty |
| **Administrator** (Andi Wijaya) | Users | Organisasi · Users · Audit |
| **Finance HQ** (Dewi Lestari, high-risk → PIN 1234) | Finance | Laporan · Finance · Purchasing |
| **Ops / Inventory** (Budi Santoso) | Inventory | Organisasi · Shift · Inventory · Laporan |
| **Internal Audit** (Rina Marlina) | Audit | Laporan · Shift · Audit |
| **IT / Support** (Tono Saputra) | Monitoring | Monitoring · Device · Integration · Implementation |
| **CRM User** (Sari Permata) | Customers | Customers · Promo · Loyalty |

Catatan HQ: data sensitif (Finance) hanya tampil untuk role finance dalam scope (BRU-12); menu non-finance tetap ada di navigasi sesuai role masing-masing, namun halaman finance tidak dirender untuk non-finance — konten demo dummy.

---

## 4. Contoh Kombinasi (Role Sama, Scope Beda)

Semua contoh login ke `/headquarter`:

| Akun | Role | Scope | Efek saat login |
| :---- | :---- | :---- | :---- |
| Budi | Finance HQ | Regional Jabodetabek | Laporan keuangan regional Jabodetabek saja |
| Andre | Finance HQ | Regional Jawa Timur | Laporan keuangan Jatim saja |
| Rina | Administrator | Seluruh organisasi | Kelola user/role/permission semua outlet |
| Siti | IT/Support | Seluruh outlet | Device & monitoring seluruh outlet |

Poin: **dua user role sama + scope beda → landing sama, data beda**. Dan **dua user scope sama + role beda → menu beda**.

---

## 5. Skenario Ringkas "Outlet A Baru Buka"

**Fase persiapan (dari HQ):** HQ Admin buat outlet (SC-ORG-06) → Product Admin distribusi katalog (SC-PRD-08) → Administrator buat user & scope Outlet A (SC-URP-03) → IT/Support setup device (SC-DEV).

**Fase operasional (hari pertama, di outlet):** Outlet Manager setup denah/meja (SC-FNB-01..03) → Inventory Admin isi stok awal (SC-INV-02) → Cashier buka shift (SC-SHF-02) → Waiter kelola meja (SC-FNB-04/06) → Kitchen terima tiket (SC-FNB-08).

---

## 6. Referensi SC

| Kelompok | Kode layar | Sumber FRD |
| :---- | :---- | :---- |
| POS & Order | SC-POS-01..16 | FRD-06 |
| Payment | SC-PAY-01..12 | FRD-07 |
| Shift & Cash | SC-SHF-01..10 | FRD-08 |
| F&B Operations | SC-FNB-01..13 | FRD-13 |
| Product & Catalog | SC-PRD-01..10 | FRD-04 |
| Inventory | SC-INV-01..13 | FRD-09 |
| Customer / CRM | SC-CUS-01..07 | FRD-05 |
| Organization & Outlet | SC-ORG-01..12 | FRD-02 |
| User, Role & Permission | SC-URP-01..10 | FRD-03 |
| Approval & Audit | SC-AUD-01..06 | FRD-16 |
| Reporting & Dashboard | SC-RPT-01..14 | FRD-10 |
| Device | SC-DEV-01..10 | FRD-19 |
| Monitoring & Support | SC-MON-01..06 | FRD-20 |