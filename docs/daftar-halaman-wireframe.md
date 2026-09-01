# Daftar Halaman Platform — Panduan Wireframe Figma

**Tujuan:** daftar lengkap seluruh halaman/layar platform, dikelompokkan per aplikasi (`/pos` dan `/headquarter`) dan per modul, agar memudahkan pembuatan wireframe di Figma.

**Sumber:** Screen Inventory FRD-01 s.d. FRD-22, `docs/routing-halaman.md`, `docs/design-system.md`, serta status render pada `ui-mockup-pos.html` dan `ui-mockup-hq.html`.

**Catatan pemakaian wireframe:** semua halaman memakai satu design system (`docs/design-system.md`). Bedakan wireframe POS (screen lebih lebar/touch, sidebar = kategori produk) dan HQ (sidebar = modul). Setiap halaman memakai pola: welcome header (dengan `mono-tag` kode SC) → konten → foot-note.

---

## Legenda Status

| Simbol | Arti |
| :-- | :-- |
| ✅ **Dibangun** | Sudah dirender penuh sebagai halaman / komponen utama pada mockup HTML saat ini |
| ⬜ **Placeholder** | Baru berupa label menu di sidebar / preview / komponen kecil di mockup (belum halaman utuh) |
| ❌ **Belum** | Belum ada mockup sama sekali |

**Platform** (dari FRD): `Web` (HQ/browser), `POS Web` (layar kasir outlet), `KDS` (layar kitchen), `System` (proses otomatis, bukan halaman), `QR` (konteks QR order).

---

## A. Akses Umum — Berlaku untuk Kedua Aplikasi (`/pos` & `/headquarter`)

Sumber: FRD-01 (Authentication & Access). Halaman ini muncul sebelum masuk ke aplikasi mana pun.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-AUTH-01 | Login Screen | Web / POS | ✅ |
| SC-AUTH-02 | Layered Authentication Screen (autentikasi berlapis role berisiko tinggi) | Web / POS | ✅ |
| SC-AUTH-03 | Session Expired Screen | Web / POS | ❌ |
| SC-AUTH-04 | Unauthorized Screen (401) | Web / POS | ❌ |
| SC-AUTH-05 | Forbidden Screen (403) | Web / POS | ❌ |
| SC-AUTH-06 | Logout Confirmation | Web / POS | ❌ |

---

## B. Aplikasi `/pos` — Sisi Operasional Outlet

Akses: Kasir, Waiter, Kitchen Staff, Outlet Manager. Referensi role → halaman: `docs/routing-halaman.md` §2.

### B.1 POS & Order — 16 layar

Sumber: FRD-06. Halaman inti kasir; landasan mockup `ui-mockup-pos.html`.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-POS-01 | POS Main Screen | POS Web | ✅ |
| SC-POS-02 | Product Search & Barcode | POS Web | ✅ |
| SC-POS-03 | Order Cart / Order Detail | POS Web | ✅ |
| SC-POS-04 | Order Type Selection | POS Web | ✅ |
| SC-POS-05 | Hold Order | POS Web | ✅ *(tombol)* |
| SC-POS-06 | Held Orders List | POS Web | ✅ |
| SC-POS-07 | Resume Order | POS Web | ✅ *(modal resume)* |
| SC-POS-08 | Split Bill | POS Web | ✅ *(tombol)* |
| SC-POS-09 | Merge Order | POS Web | ✅ *(tombol)* |
| SC-POS-10 | Split Payment Entry | POS Web | ✅ *(di modal)* |
| SC-POS-11 | Checkout / Payment Status | POS Web | ✅ *(finalisasi di modal)* |
| SC-POS-12 | Transaction Success | POS Web | ✅ *(modal sukses)* |
| SC-POS-13 | Receipt Preview / Print / Digital | POS Web | ✅ *(modal struk)* |
| SC-POS-14 | Refund | POS Web | ✅ *(modal)* |
| SC-POS-15 | Void | POS Web | ✅ *(modal)* |
| SC-POS-16 | Sensitive Action / Approval | POS Web | ✅ *(modal)* |

### B.2 Payment — 12 layar

Sumber: FRD-07. Modal pembayaran di `ui-mockup-pos.html` mencakup SC-PAY-01..07.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-PAY-01 | Payment Method Selection | POS Web | ✅ |
| SC-PAY-02 | Cash Payment | POS Web | ✅ |
| SC-PAY-03 | QRIS Payment | POS Web | ✅ |
| SC-PAY-04 | Card Payment | POS Web | ✅ |
| SC-PAY-05 | E-wallet / Bank Transfer | POS Web | ✅ |
| SC-PAY-06 | Voucher / Gift Card | POS Web | ✅ |
| SC-PAY-07 | Split Payment | POS Web | ✅ |
| SC-PAY-08 | Payment Status / Result | POS Web | ✅ *(modal status)* |
| SC-PAY-09 | Refund Payment | POS Web | ❌ |
| SC-PAY-10 | Payment Detail | Web | ❌ |
| SC-PAY-11 | Settlement Status | Web | ⬜ *(disebut sbg referensi)* |
| SC-PAY-12 | Reconciliation Status / Exception | Web | ❌ |

### B.3 Shift & Kas — 10 layar

Sumber: FRD-08. Alur buka shift (SC-SHF-01/02) adalah syarat masuk kasir ke POS Main. Sebagian layar (SC-SHF-04/06/10) juga diakses dari sisi HQ (audit/history).

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-SHF-01 | Shift Status | POS Web | ✅ *(step view-shift di ui-mockup-pos.html)* |
| SC-SHF-02 | Open Shift | POS Web | ✅ *(step view-shift di ui-mockup-pos.html)* |
| SC-SHF-03 | Active Shift | POS Web | ✅ |
| SC-SHF-04 | Shift Detail | Web | ⬜ *(menu placeholder HQ)* |
| SC-SHF-05 | Cash Movement (Cash In / Out) | POS Web | ✅ |
| SC-SHF-06 | Cash Movement History | Web | ✅ *(tabel riwayat di page-shift)* |
| SC-SHF-07 | Cash Payout (Sensitive) | POS Web | ✅ *(form cash out + alasan → pending)* |
| SC-SHF-08 | Approval Required / Pending | POS Web | ⬜ *(status pending di history & inbox manager)* |
| SC-SHF-09 | Close Shift | POS Web | ✅ |
| SC-SHF-10 | Shift Exception | Web | ❌ |

### B.4 F&B Operations — 13 layar

Sumber: FRD-13. Mencakup setup denah/meja (diakses Outlet Manager), layar waiter, dan KDS kitchen.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-FNB-01 | Floor / Area Management | Web | ✅ *(page-floor manager)* |
| SC-FNB-02 | Floor Layout | Web | ✅ |
| SC-FNB-03 | Table List / Detail | Web | ✅ *(page-floor & page-tables)* |
| SC-FNB-04 | Table Transfer | POS | ✅ *(page-transfer)* |
| SC-FNB-05 | Table Merge | POS | ✅ *(pane-merge)* |
| SC-FNB-06 | Queue / Waiting List | Web / POS | ✅ *(page-queue)* |
| SC-FNB-07 | Station Management | Web | ❌ |
| SC-FNB-08 | KDS Ticket List | KDS | ✅ *(page-kds)* |
| SC-FNB-09 | Ticket Detail | KDS | ✅ *(modal ticket)* |
| SC-FNB-10 | Menu Sold Out / Availability | POS / Web | ✅ *(page-soldout)* |
| SC-FNB-11 | Recipe List / Detail | Web | ❌ |
| SC-FNB-12 | QR Order Context | POS / QR | ❌ |
| SC-FNB-13 | Delivery Kitchen Context | Web | ❌ |

### B.5 Retail Operations — 9 layar

Sumber: FRD-21. Operasional retail/omnichannel (retur, penukaran, fulfillment). Dirender di `ui-mockup-retail.html` (3 role: Retail Kasir, Back Office/Inventory, Outlet Manager).

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-RTL-01 | Return Order List / Create | POS Web | ✅ *(page-return + modal)* |
| SC-RTL-02 | Return Order Detail | Web | ✅ *(page-return)* |
| SC-RTL-03 | Exchange Order Create / Detail | POS Web | ✅ *(page-exchange + modal)* |
| SC-RTL-04 | Cross-Outlet Return | Web | ✅ *(page-crossoutlet)* |
| SC-RTL-05 | Multi-Location Stock View | POS Web | ✅ *(page-multistock)* |
| SC-RTL-06 | Fulfillment (Pickup / Ship) | Web | ✅ *(page-fulfillment)* |
| SC-RTL-07 | Batch & Expiry Config / Entry | Web | ✅ *(page-batch)* |
| SC-RTL-08 | Serial Number Tracking | Web | ✅ *(page-serial)* |
| SC-RTL-09 | Scale Barcode Checkout | POS Web | ✅ *(page-scale)* |

### B.6 Offline & Sinkronisasi — 6 layar

Sumber: FRD-17. Status koneksi & sinkronisasi transaksi offline outlet (SC-SYN-03..06 juga muncul di HQ).

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-SYN-01 | Connection Status Indicator | POS | ❌ |
| SC-SYN-02 | Offline Transaction | POS | ❌ |
| SC-SYN-03 | Pending Synchronization | POS / Web | ❌ |
| SC-SYN-04 | Synchronization Progress | POS / Web | ❌ |
| SC-SYN-05 | Synchronization Result | POS / Web | ❌ |
| SC-SYN-06 | Reconciliation Status | Web | ❌ |

### B.7 Konteks POS dari Modul Lain (Cross-Module)

| Kode | Nama Layar | Sumber | Platform | Status |
| :-- | :-- | :-- | :-- | :-- |
| SC-PRO-13 | POS Promotion Evaluation (applied promotion, voucher input) | FRD-11 | POS | ❌ |
| SC-LOY-08 | Point Redemption | FRD-12 | POS / Web | ❌ |
| SC-AUD-01..03 | Approval Inbox / Detail / Confirmation (dari POS) | FRD-16 | Web / POS | ✅ *(page-approval + modal di ui-mockup-pos.html & ui-mockup-retail.html)* |

---

## C. Aplikasi `/headquarter` — Sisi Pengelolaan Pusat

Akses: HQ Admin, Product Admin, Administrator, Finance HQ, Inventory/Ops, Internal Audit, IT/Support, CRM. Semua role masuk ke aplikasi yang sama; yang membedakan menu (permission) & data (scope) — lihat `docs/routing-halaman.md` §3.

### C.1 Dashboard & Laporan — 14 layar

Sumber: FRD-10. Dashboard HQ (SC-RPT-01) & halaman Laporan (SC-RPT-08/09/11) sudah dirender penuh di `ui-mockup-hq.html` (page-dashboard & page-laporan).

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-RPT-01 | HQ Dashboard | Web | ✅ *(page-dashboard)* |
| SC-RPT-02 | Outlet Dashboard | Web | ✅ *(page-dashboard manager di ui-mockup-pos.html & ui-mockup-retail.html)* |
| SC-RPT-03 | Sales Report | Web | ⬜ *(chart indikatif di dashboard)* |
| SC-RPT-04 | Product Report | Web | ❌ |
| SC-RPT-05 | Staff / Operational Report | Web | ❌ |
| SC-RPT-06 | Inventory Report | Web | ❌ |
| SC-RPT-07 | Customer Report | Web | ❌ |
| SC-RPT-08 | Payment Report | Web | ✅ *(page-laporan — komposisi pembayaran + settlement)* |
| SC-RPT-09 | Finance Report | Web | ✅ *(page-laporan)* |
| SC-RPT-10 | Audit & Exception Report | Web | ❌ |
| SC-RPT-11 | Report Filter Panel | Web | ✅ *(panel filter page-laporan)* |
| SC-RPT-12 | Data Freshness Monitor | Web | ❌ |
| SC-RPT-13 | Scheduled Report Config | Web | ❌ |
| SC-RPT-14 | Report Export | Web | ⬜ *(tombol Export CSV/PDF)* |

### C.2 Organisasi & Outlet — 12 layar

Sumber: FRD-02. Halaman `page-org` di `ui-mockup-hq.html` menampilkan ringkasan struktur + daftar outlet.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-ORG-01 | Organization List | Web | ✅ *(page-org — ringkasan org/region/outlet)* |
| SC-ORG-02 | Organization Detail / Create | Web | ❌ |
| SC-ORG-03 | Brand Management | Web | ❌ |
| SC-ORG-04 | Region Management | Web | ✅ *(filter region page-org)* |
| SC-ORG-05 | Outlet List | Web | ✅ *(page-org)* |
| SC-ORG-06 | Create Outlet + Template Selection | Web | ❌ |
| SC-ORG-07 | Outlet Detail | Web | ❌ |
| SC-ORG-08 | Warehouse List / Detail | Web | ❌ |
| SC-ORG-09 | Central Configuration Distribution | Web | ❌ |
| SC-ORG-10 | Override Governance Settings | Web | ❌ |
| SC-ORG-11 | Active Override List | Web | ❌ |
| SC-ORG-12 | Revert Confirmation | Web | ❌ |

### C.3 Produk & Katalog — 10 layar

Sumber: FRD-04. Halaman `page-produk` di `ui-mockup-hq.html` menampilkan ringkasan + daftar produk.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-PRD-01 | Product List | Web | ✅ *(page-produk)* |
| SC-PRD-02 | Create / Edit Product | Web | ❌ |
| SC-PRD-03 | Category Management | Web | ⬜ *(kategori di ringkasan & kolom tabel)* |
| SC-PRD-04 | Product Variant | Web | ❌ |
| SC-PRD-05 | Price Management | Web | ❌ |
| SC-PRD-06 | Tax & Service Charge Config | Web | ❌ |
| SC-PRD-07 | Catalog Management | Web | ❌ |
| SC-PRD-08 | Catalog Distribution | Web | ❌ |
| SC-PRD-09 | Product Availability | Web | ❌ |
| SC-PRD-10 | F&B Modifier / Add-on | Web | ❌ |

### C.4 Customer / CRM — 7 layar

Sumber: FRD-05. Halaman `page-customers` di `ui-mockup-hq.html` menampilkan ringkasan member + daftar member + pencarian.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-CUS-01 | Customer List | Web | ✅ *(page-customers)* |
| SC-CUS-02 | Customer Search | Web | ✅ *(field cari page-customers)* |
| SC-CUS-03 | Customer Detail / Create / Edit | Web | ❌ |
| SC-CUS-04 | Communication Consent | Web | ❌ |
| SC-CUS-05 | Customer Transaction History | Web | ❌ |
| SC-CUS-06 | Consent Withdrawal | Web | ❌ |
| SC-CUS-07 | Data Subject Request | Web | ❌ |

### C.5 Promosi & Diskon — 12 layar (HQ) + 1 layar POS

Sumber: FRD-11. SC-PRO-13 berjalan di POS (lihat B.7). Halaman `page-promo` di `ui-mockup-hq.html` menampilkan list promo aktif/terjadwal + deteksi konflik.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-PRO-01 | Promotion List | Web | ✅ *(page-promo)* |
| SC-PRO-02 | Create / Edit Promotion | Web | ❌ |
| SC-PRO-03 | Promotion Detail | Web | ✅ *(page-promo — status & periode per promo)* |
| SC-PRO-04 | Discount / Promotion Type | Web | ✅ *(kolom jenis page-promo)* |
| SC-PRO-05 | Eligibility Configuration | Web | ❌ |
| SC-PRO-06 | Period Configuration | Web | ✅ *(kolom periode page-promo)* |
| SC-PRO-07 | Outlet Scope | Web | ✅ *(kolom outlet page-promo)* |
| SC-PRO-08 | Channel Scope | Web | ❌ |
| SC-PRO-09 | Usage Limit & Budget | Web | ❌ |
| SC-PRO-10 | Combination Rule | Web | ❌ |
| SC-PRO-11 | Voucher Configuration | Web | ❌ |
| SC-PRO-12 | Publish / Status Promotion | Web | ✅ *(status Aktif/Terjadwal page-promo)* |

### C.6 Loyalty — 9 layar (HQ/System) + 1 layar POS

Sumber: FRD-12. SC-LOY-08 berjalan di POS (lihat B.7); SC-LOY-07/09/10 adalah proses sistem. Halaman `page-loyalty` di `ui-mockup-hq.html` menampilkan program + tier membership.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-LOY-01 | Tier List | Web | ✅ *(page-loyalty)* |
| SC-LOY-02 | Tier Configuration / Detail | Web | ❌ |
| SC-LOY-03 | Membership List | Web | ✅ *(page-loyalty — member per tier)* |
| SC-LOY-04 | Membership Detail / Customer Membership | Web | ❌ |
| SC-LOY-05 | Customer Loyalty View | Web | ❌ |
| SC-LOY-06 | Point Ledger | Web | ❌ |
| SC-LOY-07 | Point Earning | Web / System | ❌ |
| SC-LOY-09 | Point Expiry | System | ❌ |
| SC-LOY-10 | Point Cancellation / Reversal | System | ❌ |

### C.7 Inventory — 13 layar

Sumber: FRD-09. Halaman `page-inventory` di `ui-mockup-hq.html` menampilkan dashboard inventory + stok menipis + transfer antar outlet.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-INV-01 | Inventory Dashboard | Web | ✅ *(page-inventory)* |
| SC-INV-02 | Stock Position | Web | ✅ *(page-stock manager)* |
| SC-INV-03 | Stock Detail / Movement History | Web | ❌ |
| SC-INV-04 | Stock Adjustment | Web | ❌ |
| SC-INV-05 | Transfer List | Web | ✅ *(page-inventory)* |
| SC-INV-06 | Create Transfer Request | Web | ❌ |
| SC-INV-07 | Transfer Detail / Approval Status | Web | ❌ |
| SC-INV-08 | Shipment | Web | ❌ |
| SC-INV-09 | Receiving (Full / Partial / Reject) | Web | ❌ |
| SC-INV-10 | Stock Opname List | Web | ✅ |
| SC-INV-11 | Create Opname / Counting | Web | ✅ |
| SC-INV-12 | Variance Review / Approval | Web | ✅ |
| SC-INV-13 | Low Stock / Out-of-Stock Alert | Web | ✅ *(panel stok menipis page-inventory + banner page-stock)* |

### C.8 Purchasing & Supplier — 11 layar

Sumber: FRD-14. Halaman `page-purchasing` di `ui-mockup-hq.html` menampilkan ringkasan PO + daftar PO.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-PUR-01 | Supplier List | Web | ⬜ *(ringkasan supplier aktif saja)* |
| SC-PUR-02 | Supplier Detail / Create / Edit | Web | ❌ |
| SC-PUR-03 | Purchasing Terms | Web | ❌ |
| SC-PUR-04 | Purchase Order List | Web | ✅ *(page-purchasing)* |
| SC-PUR-05 | Create Purchase Order | Web | ❌ |
| SC-PUR-06 | Purchase Order Detail / Status | Web | ✅ *(status per PO page-purchasing)* |
| SC-PUR-07 | Outstanding Purchase | Web | ❌ |
| SC-PUR-08 | Receiving List / Detail | Web | ❌ |
| SC-PUR-09 | PO Receiving (Full / Partial) | Web | ❌ |
| SC-PUR-10 | Supplier Return List / Create | Web | ❌ |
| SC-PUR-11 | Purchase Price History | Web | ❌ |

### C.9 Finance & Rekonsiliasi — 9 layar

Sumber: FRD-15. Halaman `page-finance` di `ui-mockup-hq.html` menampilkan dashboard finance (SC-FIN-01), settlement list (SC-FIN-02) + preview exception (SC-FIN-06) & journal status (SC-FIN-09).

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-FIN-01 | Finance Dashboard | Web | ✅ *(page-finance)* |
| SC-FIN-02 | Settlement List | Web | ✅ *(page-finance)* |
| SC-FIN-03 | Settlement Detail | Web | ⬜ *(disebut sbg referensi)* |
| SC-FIN-04 | Reconciliation List | Web | ❌ |
| SC-FIN-05 | Reconciliation Detail | Web | ❌ |
| SC-FIN-06 | Exception List | Web | ✅ *(panel page-finance & page-laporan)* |
| SC-FIN-07 | Exception Detail | Web | ⬜ *(disebut sbg referensi)* |
| SC-FIN-08 | Finance Transaction Detail | Web | ⬜ *(traceability di foot-note)* |
| SC-FIN-09 | Journal Status | Web | ✅ *(panel page-finance)* |

### C.10 Approval & Audit — 8 layar

Sumber: FRD-16. Panel "Pending Approval" ada di dashboard HQ; SC-AUD-01..03 juga konteks POS.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-AUD-01 | Approval Inbox | Web / POS | ✅ *(page-approval manager)* |
| SC-AUD-02 | Approval Detail & Context | Web / POS | ✅ *(modal detail)* |
| SC-AUD-03 | Approve / Reject Confirmation | Web / POS | ✅ |
| SC-AUD-04 | Approval History | Web | ❌ |
| SC-AUD-05 | Audit Trail List | Web | ✅ *(page-audit)* |
| SC-AUD-06 | Audit Detail | Web | ❌ |
| SC-AUD-07 | Sensitive Activity Reason Input | Web / POS | ✅ *(modal sensitive + alasan cash out)* |
| SC-AUD-08 | Self-Approval Blocked | Web / POS | ❌ |

### C.11 Pengguna & Role — 10 layar

Sumber: FRD-03. Halaman `page-users` di `ui-mockup-hq.html` menampilkan ringkasan user + daftar user + pencarian.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-URP-01 | User List | Web | ✅ *(page-users)* |
| SC-URP-02 | User Detail / Edit User | Web | ❌ |
| SC-URP-03 | Create User | Web | ❌ |
| SC-URP-04 | User Access Summary | Web | ⬜ *(ringkasan role & scope page-users)* |
| SC-URP-05 | Role List | Web | ❌ |
| SC-URP-06 | Create / Edit Role | Web | ❌ |
| SC-URP-07 | Permission Matrix | Web | ❌ |
| SC-URP-08 | Role Permission Assignment | Web | ❌ |
| SC-URP-09 | Organization Scope Assignment | Web | ❌ |
| SC-URP-10 | Deactivate User Confirmation | Web | ❌ |

### C.12 Device — 10 layar

Sumber: FRD-19. Halaman `page-device` di `ui-mockup-hq.html` menampilkan ringkasan device + daftar device.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-DEV-01 | Register List | Web | ⬜ *(kolom register di page-device)* |
| SC-DEV-02 | Register Detail / Create | Web | ❌ |
| SC-DEV-03 | Device List | Web | ✅ *(page-device)* |
| SC-DEV-04 | Register Device | Web | ❌ |
| SC-DEV-05 | Device Detail | Web | ❌ |
| SC-DEV-06 | Assign Device to Register | Web | ❌ |
| SC-DEV-07 | Assign Device to Outlet | Web | ❌ |
| SC-DEV-08 | Device Activation | Web | ❌ |
| SC-DEV-09 | Device Deactivation | Web | ❌ |
| SC-DEV-10 | Compatibility Information | Web | ❌ |

### C.13 Monitoring & Support — 6 layar

Sumber: FRD-20. Halaman `page-monitoring` di `ui-mockup-hq.html` menampilkan dashboard monitoring + readiness + incident list.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-MON-01 | Monitoring Dashboard | Web | ✅ *(page-monitoring)* |
| SC-MON-02 | Outlet Readiness List | Web | ✅ *(panel readiness page-monitoring)* |
| SC-MON-03 | Outlet Readiness Detail | Web | ❌ |
| SC-MON-04 | Incident List | Web | ✅ *(page-monitoring)* |
| SC-MON-05 | Incident Detail | Web | ❌ |
| SC-MON-06 | Create / Assign / Escalate Incident | Web | ❌ |

### C.14 Integration — 4 layar

Sumber: FRD-18. Halaman `page-integration` di `ui-mockup-hq.html` menampilkan status koneksi + healthcheck.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-INT-01 | Integration List | Web | ✅ *(page-integration)* |
| SC-INT-02 | Create / Edit Integration | Web | ❌ |
| SC-INT-03 | Integration Detail | Web | ✅ *(status & latency per integrasi)* |
| SC-INT-04 | Credential Configuration | Web | ❌ |

### C.15 Implementation & Delivery — 6 layar

Sumber: FRD-22. Halaman `page-implementation` di `ui-mockup-hq.html` menampilkan rollout & checklist implementasi per outlet.

| Kode | Nama Layar | Platform | Status |
| :-- | :-- | :-- | :-- |
| SC-IMP-01 | Implementation Center | Web | ✅ *(page-implementation)* |
| SC-IMP-02 | Data Migration | Web | ❌ |
| SC-IMP-03 | Training per Role | Web / Offline | ❌ |
| SC-IMP-04 | Pilot Checklist | Web | ❌ |
| SC-IMP-05 | Go-Live Checklist | Web | ✅ *(checklist implementasi page-implementation)* |
| SC-IMP-06 | Operational Handover | Web | ❌ |

---

## D. Status Mockup Existing

| File | Isi | Halaman yang dirender |
| :-- | :-- | :-- |
| `ui-mockup.html` | Dokumentasi/gaya Core Phase 1 (bukan halaman aplikasi) | — |
| `mockup-login/ui-mockup-login.html` | Akses umum — layar login + modal verifikasi PIN (autentikasi berlapis role berisiko tinggi) | SC-AUTH-01 · SC-AUTH-02 *(modal)* |
| `mockup-login/ui-mockup-flow-pos.html` | Alur kasir Login → (PIN high-risk) → Open Shift → POS Main (replika ringkas; 2 skenario demo) | SC-AUTH-01 · SC-AUTH-02 *(modal)* · SC-SHF-01/02 · SC-POS-01/02 |
| `ui-mockup-pos.html` | Sisi outlet — **1 file role-based**: login + PIN (manager) → shell app; kasir (POS/held/refund/shift), waiter (tables/transfer/queue), kitchen (kds/soldout), manager (dashboard/approval/floor/stock) | SC-AUTH-01/02 · SC-SHF-01..03,05..09 · SC-POS-01..16 · SC-PAY-01..08 · SC-FNB-01..06,08..10 · SC-RPT-02 · SC-AUD-01..03,07 · SC-INV-02,10..13 |
| `ui-mockup-hq.html` | Sisi HQ — **1 file role-based**: login + PIN (Finance HQ) → shell app; 8 role HQ (HQ Admin, Product Admin, Administrator, Finance HQ, Ops/Inventory, Internal Audit, IT/Support, CRM) dengan landing & menu per role — **semua item menu bisa dibuka** (17 halaman) | SC-AUTH-01/02 · SC-RPT-01/08/09/11 · SC-ORG-01/04/05 · SC-PRD-01/03 · SC-CUS-01/02 · SC-PRO-01/03/04/06/07/12 · SC-LOY-01/03 · SC-INV-01/05/13 · SC-PUR-04/06 · SC-FIN-01/02/06/09 · SC-AUD-05 · SC-URP-01/04 · SC-DEV-01/03 · SC-MON-01/02/04 · SC-INT-01/03 · SC-IMP-01/05 · SC-SHF-04/06/10 *(ringkasan)* |
| `ui-mockup-retail.html` | Sisi outlet retail — **1 file role-based**: login + PIN (manager) → shell app; Retail Kasir (POS/scale/return/exchange/shift/multistock), Back Office (return/exchange/crossoutlet/fulfillment/batch/serial/multistock), Outlet Manager (dashboard/approval/multistock) | SC-AUTH-01/02 · SC-SHF-01..09 · SC-POS-01/02 · SC-PAY-01..08 · SC-RTL-01..09 · SC-RPT-02 *(retail)* · SC-AUD-01..03 · SC-SYN-01 |

---

## E. Rekomendasi Prioritas Wireframe

Berdasarkan role utama di `docs/routing-halaman.md`, urutan yang paling berdampak untuk wireframe:

1. **Akses umum** (SC-AUTH-01..06) — dasar semua flow masuk.
2. **/pos**: alur inti kasir — POS Main → Cart → Payment (SC-POS-01..13, SC-PAY-01..09) + Shift & Kas (SC-SHF-01..10).
3. **/pos**: alur Waiter & Kitchen — SC-FNB-01..10 (denah, table transfer/merge, KDS).
4. **/headquarter**: Dashboard & Laporan lengkap (SC-RPT-01..14), Organisasi & Outlet (SC-ORG-01..12), Produk & Katalog (SC-PRD-01..10).
5. **/headquarter**: Inventori (SC-INV-01..13), Finance (SC-FIN-01..09), Approval & Audit (SC-AUD-01..08), Monitoring (SC-MON-01..06).

---

## F. Ringkasan Jumlah Halaman

| Aplikasi / Kelompok | Jumlah Layar |
| :-- | :--: |
| Akses Umum (AUTH) | 6 |
| `/pos` — POS & Order | 16 |
| `/pos` — Payment | 12 |
| `/pos` — Shift & Kas | 10 |
| `/pos` — F&B Operations | 13 |
| `/pos` — Retail Operations | 9 |
| `/pos` — Offline & Sinkronisasi | 6 |
| `/pos` — Konteks POS modul lain | 3 |
| `/headquarter` — Dashboard & Laporan | 14 |
| `/headquarter` — Organisasi & Outlet | 12 |
| `/headquarter` — Produk & Katalog | 10 |
| `/headquarter` — Customer / CRM | 7 |
| `/headquarter` — Promosi & Diskon | 12 |
| `/headquarter` — Loyalty | 9 |
| `/headquarter` — Inventory | 13 |
| `/headquarter` — Purchasing & Supplier | 11 |
| `/headquarter` — Finance & Rekonsiliasi | 9 |
| `/headquarter` — Approval & Audit | 8 |
| `/headquarter` — Pengguna & Role | 10 |
| `/headquarter` — Device | 10 |
| `/headquarter` — Monitoring & Support | 6 |
| `/headquarter` — Integration | 4 |
| `/headquarter` — Implementation & Delivery | 6 |
| **Total** | **215** |

*Jumlah 215 layar sesuai Screen Inventory FRD-01 s.d. FRD-22. Layar berlabel System (proses otomatis) tetap dicantumkan agar traceability lengkap, namun tidak perlu wireframe.*

---

*Dokumen ini untuk panduan pembuatan wireframe Figma. Detail konten per layar lihat file FRD terkait (screen inventory + detail layar) di `docs/FRD/`.*