# Design System UI Platform

**Sumber referensi:** `ui-mockup-hq.html` (Headquarter) & `ui-mockup-pos.html` (Point of Sale) — keduanya memakai design token yang identik.

**Tujuan:** satu acuan desain/layout untuk semua mockup & implementasi berikutnya agar konsisten, tanpa menambah warna/hex baru di luar token ini.

---

## 1. Gaya & Prinsip

- **Modern minimalis** — permukaan terang, banyak ruang, garis halus (border 1px), shadow lembut.
- **Canvas di tengah** — konten tampil dalam app canvas `min(1280px)` di tengah page background `#F4F5F6`.
- **Sidebar terang** — bukan sidebar gelap; nav aktif memakai `--ink` (dark charcoal) sebagai kebalikan agar kontras.
- **Aksen indigo** — dipakai hemat: chart, tab aktif, dan teks aksen. Aksi primer memakai `--ink`, bukan indigo.
- **Satu design system untuk semua aplikasi** (`/headquarter` dan `/pos`); beda hanya isi/varian, bukan gaya.

---

## 2. Warna (Design Tokens)

| Token | Hex | Penggunaan |
| :---- | :---- | :---- |
| `--bg` | `#F4F5F6` | Page background |
| `--surface` | `#FFFFFF` | Surface / canvas / kartu |
| `--ink` | `#111111` | Primary action, active nav, angka KPI dark card, logo |
| `--text` | `#1a1a1a` | Teks utama |
| `--muted` | `#6b7280` | Teks sekunder / deskripsi |
| `--faint` | `#9ca3af` | Teks tipis, placeholder, judul kecil |
| `--line` | `#ECECEC` | Border tipis (topbar, header panel) |
| `--line2` | `#EEEEEE` | Border kartu/panel |
| `--accent` | `#6366F1` | Aksen indigo — chart, bar aktif |
| `--accent-soft` | `#DDDFFB` | Tab aktif, bar chart dasar |
| `--accent-deep` | `#4F46E5` | Teks aksen (tab aktif, badge violet) |
| `--ok` | `#16A34A` | Status sukses / healthy |
| `--ok-bg` | `#E9F9F0` | Background badge sukses |
| `--warn` | `#D97706` | Peringatan / needs attention |
| `--warn-bg` | `#FDF3E3` | Background badge peringatan |
| `--err` | `#DC2626` | Error / danger / escalated |
| `--err-bg` | `#FDECEC` | Background badge error |
| `--accent-blue` | `#3B82F6` | Warna sekunder chart (Metode Pembayaran) |
| `--gray-chart` | `#9CA3AF` | Segmen chart netral |

**Aturan:**
- Teks/konten **beroperasi** harus kontras cukup — kombinasi utama: `--text`/`--muted`/`--faint` pada surface `#FFFFFF`/`--bg`.
- **Primary action = `--ink`** (tombol, chip aktif, nav aktif), bukan indigo.
- Indigo `--accent` tidak dipakai sebagai warna tombol primer.

---

## 3. Radius & Shadow

| Token | Nilai | Penggunaan |
| :---- | :---- | :---- |
| `--r-pill` | `12px` | Sidebar nav item |
| `--r-md` | `16px` | Kartu produk, side-card |
| `--r-lg` | `24px` | Panel / kartu utama, donut container |
| `--r-shell` | `28px` | App canvas utama |
| `--shadow` | `0 1px 2px rgba(17,17,17,.04), 0 10px 34px rgba(17,17,17,.05)` | Panel utama |
| `--shadow-sm` | `0 1px 2px rgba(17,17,17,.03)` | Kartu kecil, mtile, prod, orderbar |
| `--side-w` | `240px` | Lebar sidebar |

**Aturan:** radius bertingkat 12 → 16 → 24 → 28. Panel besar pakai margin besar; kartu kecil pakai radius kecil.

---

## 4. Tipografi

**Font stack:**
```
Inter, "Segoe UI", system-ui, -apple-system, Roboto, Arial, sans-serif
```

**Skala (dari mockup):**

| Konteks | ukuran | weight | Contoh pemakaian |
| :---- | :---- | :---- | :---- |
| Angka KPI besar | `30px` | 600, tabular-nums | `.sum .card .v` |
| Judul halaman | `21px` | 600 | `.welcome h1` |
| Nilai tile | `17–20px` | 600 | `.mtile .v` |
| Panel title | `14px` | 600 | `.panel .phd .t` |
| Body / kontrol | `13px` | 400–600 | teks, tombol, grid |
| Label kecil | `12–12.5px` | 500–600 | chip, tombol sm, tab |
| Label sangat kecil | `10.5–11.5px` | 600 | group label, badge, `.mono-tag`, sub judul |

**Monospace untuk kode SC & konteks teknis:**
```
"SF Mono", Consolas, "Courier New", monospace   → kelas .mono / .mono-tag
```
`.mono-tag` dipakai menandai kode layar (mis. `SC-POS-01/02`) — `10.5px`, bg `#F6F6F7`, border `--line`.

**Aturan:** angka pakai `font-variant-numeric: tabular-nums`. Huruf kapital untuk label singkat (uppercase, letter-spacing .04–.09em).

---

## 5. Komponen

### Chip
- `.chip` — filter/pilihan: bg surface, border `--line`, teks `--muted`, radius 999px, padding 6px 14px.
- `.chip.on` — aktif: bg `--ink`, border `--ink`, teks putih.

### Badge  
- `.badge` — status kecil: radius 999px, padding 3px 9px, font 11px/600.
- Varian: `.ok` (hijau), `.warn` (amber), `.err` (merah), `.violet` (indigo soft), `.gray` (netral), `.blue` (biru info `#E8F2FD`/`#0B6BCB`).
- Sering dipakai dengan dot: `.b-dot` (7px, sesuai warna status).

### Button
- Tipe: `.btn` (default/outline), `.btn.primary` (bg `--ink`, putih), `.btn.danger` (border/teks `--err`).
- Ukuran: standar (padding 8px 14px) & `.btn.sm` (6px 12px). `.btn.full` (grid-column semua) untuk aksi utama lebar di POS.

### Panel / Card
- `.panel` — bg surface, border `--line2`, radius `--r-lg`, shadow-sm.
- Header `.phd` (padding 20px 24px, border-bottom `--line`) berisi `.t` (judul) + `.s` (sub, `--faint`) + `.right` (aksi).
- Body `.pbd` (padding 24px).

### Summary Card
- `.sum .card` — min-height 148px, padding 24px, radius `--r-lg`.
- `.card.dark` — bg `--ink`, teks putih (angka besar), label `rgba(255,255,255,.55)`.
- `.card.light` — bg surface, border `--line2`.
- `.spark` — mini sparkline 7 batang (34px tinggi); dark memakai batang `rgba(255,255,255,.22)` + `#818CF8`, light memakai `--accent-soft` + `--accent`.

### Metric strip (`.mstrip` / `.mtile`)
- Grid 4 kolom, tile bg surface, border `--line2`, radius 14px. Label uppercase kecil, nilai 17px, catatan 11px.

### Banner
- `.banner` — alert row: radius 16px, padding 14px 18px, icon 28px.
- `.banner.ok` (hijau) / `.banner.warn` (amber) — dengan `.right` untuk tombol aksi.

### Tabel (`.tbl`)
- `th` uppercase 11px `--faint`, `td` 13px, border `--line2`, baris hover `#FBFAFA`.
- Kolom angka pakai `.num` (right-aligned, tabular).

### Toast
- `.toast` — notifikasi sukses: bg `--ok`, putih, radius 12px, icon lingkaran 18px dengan overlay `rgba(255,255,255,.22)`.

### Lainnya
- `.al` — alert list row (icon-chip + judul `.tt` + keterangan `.mm`), dipisah dashed `--line2`.
- `.rdy` / `.prog` — progress bar kesiapan (tinggi 8px, `#F1F1F2`; warna sesuai status).
- `.kv` — key-value (flex justify-between); `.kv.total` (800, border-top dashed).
- `.foot-note` — catatan kaki kecil: 11.5px, `--faint`.

---

## 6. Layout Shell (App)

```
body (bg --bg, flex center, padding 24)
└─ .app   width min(1280px,100%) · height calc(100vh - 48px) · min-height 680px
   └─ flex row
      ├─ .sidebar (width 240px, bg surface, border-right --line)
      │    ├─ .brand      (logo 36px ink + nama + subtitle 11px)
      │    ├─ nav.menu    (group label ⇒ item icon 16 + label + cnt/dot)
      │    └─ .side-vers  (footer versi 10.5px --faint)
      └─ .main (flex 1, column)
           ├─ header.topbar (68px, padding 0 28px, border-bottom --line)
           │    ├─ .search (bg #F4F5F6, radius 14, max-width 430)
           │    └─ .t-right (bell + .vdiv + .user(avatar+nama+role) + chevron)
           └─ .content (flex 1, overflow-y auto, padding 26px 28px 30px)
                └─ placeholder: section.page
```

### Sidebar — dua varian
- **Varian HQ (`ui-mockup-hq.html`):** `nav.menu` berisi grup modul (Ringkasan, Operasional, Master Data, Marketing, Keuangan, Governance, Sistem). Item `.on` = bg `--ink` putih; count `.cnt` (pill kecil) untuk pending; `.dot` (7px warn) untuk peringatan. Side-card gelap opsional untuk ringkasan status.
- **Varian POS (`ui-mockup-pos.html`):** `nav.menu` berisi **kategori produk** (Semua/Makanan/Minuman/Snack/Paket) dengan count produk; klik menyaring grid katalog (`data-cat`). Tanpa side-card.

### Topbar
- `.search` full-width max 430px di kiri; kanan: notifikasi (`.bell` + titik merah), vertical divider 1×26px, user (avatar 34px bulat + nama + role 11px), chevron.
- Konteks transaksi (POS) ditempatkan di **content**, bukan topbar — lihat `.ctx` di bawah.

---

## 7. Struktur Halaman & Pola

### Pola umum halaman (`.stack`, gap 26px)
1. **Welcome header** — `.welcome`: judul 21px + deskripsi (`--muted`, 13px) + `.mono-tag` (kode SC) di kiri; kanan: chips filter + badge status.
2. **Konten** — berurutan: summary cards → metric strip → analytics (grid 60/40) → tabel → panel list/reads.
3. **Foot-note** — keterangan "Data dummy untuk mockup · kode SC · sumber FRD/rule".

### Page switching (HQ)
- Struktur multi-halaman: `section.page` + `section.page.on` (aktif, `display:block`).
- JS: klik `nav.menu a[data-page]` → toggle `.on` pada `.page` & item menu, reset scroll `.content`.

### Konteks read-only POS (`.ctx`)
- Header baris konteks transaksi (FR-POS-01): logo outlet + **Outlet · Register · Business date (badge BRU-11) · Kasir** — read-only, di bagian atas content, bukan topbar.
- Baris order type (`.orderbar`): tab order (Dine-in/Takeaway/Pickup/Delivery), chip meja, search bidang, tombol "Scan Barcode".

### Grid produk (POS)
- `.prod-grid` — `repeat(auto-fill, minmax(128px,1fr))`.
- `.prod` — kartu produk: placeholder gambar `.ph` (54px, gradien `#F2F3F7→#E8EAF0`, emoji), nama 12.5px, harga 11.5px `--faint` tabular.
- Cart `.cart` (fixed 340px): header `Pesanan · <ID>` + badge status → daftar `.line-item` (nama, `.qty` stepper −/+ , sub-badge sensitive) → `.sum` (Subtotal/SC/PPN/total) → `.actions` (grid 2 kolom + `.btn.full` Bayar).

---

## 8. Aturan Konsistensi

1. Semua mockup/implementasi baru **wajib memakai token pada dokumen ini** — tidak menambah hex baru di luar tabel §2.
2. Primary action memakai `--ink`; indigo `--accent` hanya untuk chart/aksen/dekorasi.
3. Radius mengikuti skala 12/16/24/28; padding konsisten (24 px body panel, 18–28 px pada shell).
4. Kode layar SC selalu ditampilkan lewat `.mono-tag` di judul/welcome untuk traceability ke FRD.
5. Setiap halaman menutup dengan `.foot-note` memuat sumber FRD & "Data dummy untuk mockup".
6. Konten di luar scope & halaman "belum dibangun" ditampilkan sebagai placeholder di sidebar (HQ), bukan halaman kosong.