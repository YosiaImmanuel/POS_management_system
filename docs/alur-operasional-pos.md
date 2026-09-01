# Alur Operasional POS — Halaman Awal, Role, dan Perangkat

**Tujuan:** menjelaskan secara spesifik bagaimana aplikasi POS digunakan di outlet — halaman apa yang pertama dibuka di perangkat POS, apa saja pekerjaan masing-masing role, serta bagaimana jumlah perangkat/register diatur per outlet.

**Sumber:** `docs/routing-halaman.md`, `docs/FRD/FRD-01-authentication-access.md`, `docs/FRD/FRD-06-pos-order-management.md`, `docs/FRD/FRD-07-payment-management.md`, `docs/FRD/FRD-08-shift-cash-management.md`, `docs/FRD/FRD-13-fnb-operations.md`, `docs/PRD/PRD-01-authentication-access.md`, `docs/PRD/PRD-06-pos-order-management.md`, `docs/PRD/PRD-08-shift-cash-management.md`, `docs/PRD/PRD-19-device-management.md`, BRD v3.0.

---

## 1. Halaman Pertama Saat Aplikasi Dibuka (di Tablet POS)

Urutan halaman yang dibuka sejak aplikasi dinyalakan:

1. **Login Screen (SC-AUTH-01)** — selalu halaman pertama. Alur login pada PRD-01 dimulai dari "Pengguna membuka halaman Login" (PRD-01 User Flow). Tidak ada mekanisme auto-login/unlock perangkat yang ditetapkan BRD; detail binding perangkat bersifat teknis (SRS).
2. **Verifikasi PIN (SC-AUTH-02)** — hanya jika role login termasuk **high-risk** (autentikasi berlapis, FRD-01 FR-AUTH-05). Akses tidak diberikan sebelum verifikasi tambahan selesai.
3. **Landing view sesuai role** (`docs/routing-halaman.md` §2):

| Role | Landing view | Aplikasi |
| :-- | :-- | :-- |
| Kasir / Cashier | POS Main (SC-POS-01) | POS Web |
| Waiter / Service Staff | Table view / POS waiter (SC-FNB-04) | POS |
| Kitchen Staff | KDS Ticket List (SC-FNB-08) | KDS |
| Outlet Manager | Outlet Dashboard (SC-RPT-02) | Web |

**Nuansa penting — Open Shift sebelum transaksi (Kasir):**
Sebelum bisa menjalankan aktivitas POS, kasir harus memiliki shift aktif. Alur pada PRD-08:

```text
Login
 ↓
Outlet / Register
 ↓
Open Shift
 ↓
Validate (tidak ada shift aktif konflik)
 ↓
Create Shift
 ↓
Shift Open
 ↓
POS Operation
```

Jadi jika shift belum dibuka, layar kerja pertama setelah login adalah **Shift Status / Open Shift (SC-SHF-01/02)**, baru masuk POS Main. Header POS selalu menampilkan konteks transaksi `Outlet · Register · Business date · Kasir` (FR-POS-01, BRU-01) — read-only, di bagian atas content (bukan topbar).

Jika session kedaluwarsa → kembali ke Login (FRD-01 SC-AUTH-03).

---

## 2. Penjelasan Role di Sisi POS

| Role | Aplikasi | Landing view | Kerja utama | Sumber |
| :-- | :-- | :-- | :-- | :-- |
| **Kasir / Cashier** | POS Web | POS Main (SC-POS-01) | Proses order dine-in/takeaway/pickup/delivery; cari & scan barcode (nama/kode/barcode); kelola item & quantity di cart; hold & resume order; split bill & split payment; merge order; checkout & terima pembayaran (cash, QRIS, kartu, e-wallet/bank transfer, voucher); struk; buka/tutup shift & cash in/out; refund/void (perlu approval Manager) | FRD-06, FRD-07, FRD-08 |
| **Waiter / Service Staff** | POS | Table view (SC-FNB-04) | Pindah tamu & pesanan antar meja (table transfer), gabung meja (table merge), kelola antrean/daftar tunggu (queue / waiting list); **tidak menangani pembayaran** | FRD-13 (SC-FNB-04/05/06) |
| **Kitchen Staff** | KDS | KDS Ticket List (SC-FNB-08) | Terima & proses tiket dapur (lifecycle New → Queued → Preparing → Ready → Completed), detail tiket, tandai menu **sold out** | FRD-13 (SC-FNB-08/09/10) |
| **Outlet Manager** | Web (level outlet) | Outlet Dashboard (SC-RPT-02) | Pantau performa outlet; **approval refund/void/cash payout**; shift exception; setup denah/area/meja; stok & opname | FRD-10, FRD-16, FRD-08, FRD-13, FRD-09 |

**Catatan akses:**

- Kasir **tidak dapat refund/void tanpa approval** Outlet Manager (FRD-06 FR-POS-12/13, FRD-08 SC-SHF-07/08).
- Waiter & Kitchen hanya melihat konteks outlet-nya; tidak perlu mengakses pembayaran/master.
- Refund dan void tercatat terpisah; aktivitas sensitif (refund, void, discount override, cash payout) wajib alasan & approval, masuk exception report (FRD-06 FR-POS-17/18, BRU-08).

---

## 3. Jumlah Perangkat per Outlet (Apakah 1 Outlet 1 Tablet?)

**Tidak ditetapkan "1 tablet per outlet"** — jumlahnya fleksibel mengikuti kebutuhan operasional outlet.

**Hierarki konteks (BRU-01 / PRD-19):**

```text
Organization
 ↓
Outlet
 ↓
Register
 ↓
Device
 ↓
POS Transaction
```

- Satu outlet dapat memiliki **banyak register** dan **banyak device** (SC-DEV-01 Register List). Setiap transaksi final wajib memiliki konteks `outlet + register + business date + cashier (+ device)` yang dapat ditelusuri (BRU-01).
- **Jenis device** (BR-OPS-15): POS, Printer, Scanner, KDS, Payment Terminal. Contoh susunan outlet tipikal:
  - tablet POS kasir (per register/counter),
  - tablet KDS di dapur,
  - printer struk,
  - scanner barcode,
  - terminal pembayaran.
- **Shift per register:** setiap register memiliki shift-nya sendiri; ada validasi "tidak ada shift aktif konflik" — pesan "Masih terdapat shift aktif pada register ini" (FRD-08). Dua counter kasir = dua register = dua tablet POS.
- **Device wajib terdaftar & aktif:** device unregistered/inactive ditolak untuk transaksi (BR-OPS-04, FR-DEV-09). Device dapat bertransaksi **offline** sementara (PRD-17).
- Detail teknis device identification (token, UUID, MAC, fingerprint, certificate) dan pairing device→register **tidak dikunci di PRD** — ditentukan pada SRS/Technical Design.

**Kesimpulan:** jumlah tablet merupakan keputusan bisnis per outlet (jumlah counter kasir + kebutuhan KDS + perangkat pendukung), bukan aturan 1:1.

---

## 4. Referensi

| Topik | Sumber |
| :-- | :-- |
| Landing view per role | `docs/routing-halaman.md` §2 |
| Alur login & autentikasi berlapis | `docs/PRD/PRD-01-authentication-access.md`, `docs/FRD/FRD-01-authentication-access.md` |
| Order & transaksi POS | `docs/PRD/PRD-06-pos-order-management.md`, `docs/FRD/FRD-06-pos-order-management.md` |
| Shift & cash | `docs/PRD/PRD-08-shift-cash-management.md`, `docs/FRD/FRD-08-shift-cash-management.md` |
| Waiter & Kitchen (F&B) | `docs/FRD/FRD-13-fnb-operations.md` |
| Register & device per outlet | `docs/PRD/PRD-19-device-management.md`, `docs/FRD/FRD-19-device-management.md` |

*Dokumen ini adalah ringkasan penjelasan operasional POS yang diturunkan dari dokumen PRD/FRD/BRD terkait. Detail teknis (device binding, shift formula, dsb.) dikunci pada SRS/Technical Design.*