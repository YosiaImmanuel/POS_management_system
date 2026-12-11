# Panduan Style Modal Form Admin

Dokumen ini adalah acuan tunggal untuk semua modal form di halaman admin.
Tujuannya agar setiap modal baru otomatis punya tampilan, perilaku, dan
aksesibilitas yang sama.

**Referensi implementasi:** `pages/admin/catalog/categories/index.vue`,
`pages/admin/catalog/modifiers/index.vue`,
`pages/admin/catalog/products/index.vue`.

---

## 1. Anatomi

```
┌─────────────────────────────────────────────┐
│ Backdrop: bg-slate-900/50 + backdrop-blur-sm│
│  ┌───────────────────────────────────────┐  │
│  │ Header  (judul + tombol tutup)        │  │  border-b
│  ├───────────────────────────────────────┤  │
│  │ Body    (field form, scroll sendiri)  │  │  flex-1 overflow-y-auto
│  ├───────────────────────────────────────┤  │
│  │ Footer  (Batal + Simpan)              │  │  border-t
│  └───────────────────────────────────────┘  │
└─────────────────────────────────────────────┘
```

Aturan utama:

- Panel `rounded-2xl`, `shadow-2xl`, `ring-1 ring-slate-900/5`.
- Header dan footer `shrink-0`; hanya body yang scroll.
- Tombol aksi **selalu di footer**, jangan di dalam area scroll.
- Aksen warna memakai **teal** (bukan biru).

---

## 2. Snippet kanonik

Salin blok ini sebagai kerangka modal. Ganti `max-w-md` sesuai tabel lebar,
dan isi bagian body.

```vue
<div
  v-if="showModal"
  class="fixed inset-0 z-[60] flex items-center justify-center overflow-hidden bg-slate-900/50 p-4 backdrop-blur-sm sm:p-6"
  role="dialog"
  aria-modal="true"
  aria-labelledby="modal-title"
>
  <form
    class="flex max-h-full w-full max-w-md flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/5"
    @submit.prevent="save"
  >
    <!-- Header -->
    <div class="flex shrink-0 items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
      <h2 id="modal-title" class="text-lg font-semibold text-slate-900">
        {{ editTarget ? 'Edit Data' : 'Tambah Data' }}
      </h2>
      <button
        type="button"
        class="-mr-1 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
        aria-label="Tutup"
        @click="showModal = false"
      >
        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
        </svg>
      </button>
    </div>

    <!-- Body -->
    <div class="flex-1 space-y-4 overflow-y-auto px-5 py-5 sm:px-6">
      <!-- field form di sini -->

      <div v-if="formError" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
        {{ formError }}
      </div>
    </div>

    <!-- Footer -->
    <div class="flex shrink-0 gap-3 border-t border-slate-100 px-5 py-4 sm:px-6">
      <button
        type="button"
        class="flex-1 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50"
        @click="showModal = false"
      >
        Batal
      </button>
      <button
        type="submit"
        :disabled="saving"
        class="flex-1 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-teal-700 disabled:opacity-50"
      >
        {{ saving ? 'Menyimpan...' : 'Simpan' }}
      </button>
    </div>
  </form>
</div>
```

Catatan:

- `<form>` dipakai karena header/body/footer dibungkus satu form. Submit
  (`@submit.prevent`) dan tombol `type="submit"` tetap berfungsi normal.
- Modal non-form (detail/konfirmasi) boleh memakai `<div>` menggantikan
  `<form>` dan menghapus `@submit.prevent` serta tombol submit.

---

## 3. Ukuran lebar

| Kelas      | Lebar  | Dipakai untuk                                   |
| ---------- | ------ | ----------------------------------------------- |
| `max-w-md` | 28rem  | Form pendek, 1 kolom, ≤ 6 field                 |
| `max-w-lg` | 32rem  | Form sedang, 1–2 kolom                          |
| `max-w-2xl`| 42rem  | Form panjang / multi-kolom (produk, PO)         |
| `max-w-3xl`| 48rem  | Form sangat panjang (retur pembelian)           |

Jangan memakai lebar lain tanpa alasan jelas.

---

## 4. Kontrol form

### Label dan input

Kedua kelas ini didefinisikan **global** di `assets/css/tailwind.css`, jadi bisa
langsung dipakai tanpa menambah `<style scoped>`:

```css
.form-label {
  @apply mb-1.5 block text-sm font-medium text-slate-700;
}
.input-field {
  @apply w-full rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20;
}
```

```vue
<div>
  <label class="form-label">Nama *</label>
  <input v-model="form.name" type="text" required class="input-field" />
</div>
```

### Select

Gunakan komponen `FormSelect` (sudah mengikuti style ini):

```vue
<FormSelect v-model="form.brand_id" :options="brandSelectOptions" placeholder="Pilih Brand" />
```

- `options`: array `{ value, label }`; `value` boleh `string`, `number`, atau `null`.
- `placeholder`: teks abu-abu saat belum ada nilai.
- `required`: mempertahankan validasi form (submit diblokir bila kosong).
- Untuk select `multiple`, tetap gunakan `<select multiple class="input-field">`
  karena `FormSelect` hanya single-select.

### Checkbox

```vue
<input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500" />
```

### Kotak error

```vue
<div v-if="formError" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
  {{ formError }}
</div>
```

### Tombol

- Footer: dua tombol `flex-1`, Batal abu-abu outline, Simpan teal solid.
- Tombol sekunder di dalam body (mis. "+ Tambah Opsi"): teks `text-teal-600 font-semibold`.
- Tombol hapus baris: `text-slate-400 hover:bg-rose-50 hover:text-rose-600`.

---

## 5. Perilaku dan aksesibilitas

- `role="dialog"` + `aria-modal="true"` + `aria-labelledby` yang menunjuk ke `<h2>`.
- Tombol tutup wajib punya `aria-label="Tutup"`.
- Body diberi `overflow-y-auto`; panel `max-h-full` agar tidak melebihi viewport.
- Backdrop memakai `backdrop-blur-sm`; jangan `bg-black/50` polos.
- Saat menyimpan: tombol submit `disabled` dan teks berubah `Menyimpan...`.
- Jangan menutup modal lewat klik backdrop pada form panjang — hindari
  kehilangan input yang belum disimpan.

---

## 6. Komponen `AppModal`

Komponen tersedia di `frontend/app/components/AppModal.vue` dan otomatis
di-import Nuxt. Pakai komponen ini untuk semua modal form baru.

```vue
<AppModal
  v-model="showModal"
  :title="editTarget ? 'Edit Data' : 'Tambah Data'"
  max-width="md"
  :saving="saving"
  submit-label="Simpan"
  @submit="save"
>
  <div>
    <label class="form-label">Nama *</label>
    <input v-model="form.name" type="text" required class="input-field" />
  </div>

  <div v-if="formError" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
    {{ formError }}
  </div>

  <!-- Footer default (Batal + Simpan) dipakai otomatis.
       Override hanya bila butuh tombol khusus: -->
  <!-- <template #footer> ... </template> -->
</AppModal>
```

API:

| Prop / Event   | Tipe                              | Keterangan                                   |
| -------------- | --------------------------------- | -------------------------------------------- |
| `v-model`      | `boolean`                         | Buka/tutup modal                             |
| `title`        | `string`                          | Judul di header (wajib)                      |
| `subtitle`     | `string`                          | Teks deskripsi opsional di bawah judul       |
| `max-width`    | `'md' \| 'lg' \| '2xl' \| '3xl'`  | Lebar panel, default `md`                    |
| `saving`       | `boolean`                         | Disable tombol submit + label "Menyimpan..." |
| `submit-label` | `string`                          | Default "Simpan"                             |
| `@submit`      | `() => void`                      | Dipanggil saat form disubmit                 |
| `@close`       | `() => void`                      | Dipanggil saat tombol tutup/Batal            |
| slot default   | —                                 | Isi body                                     |
| slot `footer`  | —                                 | Override footer bila perlu tombol khusus     |

Catatan migrasi: `AppModal` sudah membungkus isi dengan `<form>`. Hapus `<form>`
lama di dalam modal agar tidak terjadi form bersarang, dan pindahkan
`@submit.prevent` ke event `@submit` pada `AppModal`.

---

## 7. Status penerapan

Semua modal form admin sudah memakai `AppModal`, kecuali modal produk yang
memakai `ProductForm` (footer-nya berada di dalam komponen form).

| Halaman                                        | Status        |
| ---------------------------------------------- | ------------- |
| `admin/catalog/categories/index.vue`           | Selesai       |
| `admin/catalog/modifiers/index.vue`            | Selesai       |
| `admin/catalog/products/index.vue`             | Shell manual  |
| `admin/brands.vue`                             | Selesai       |
| `admin/config-templates.vue`                   | Selesai       |
| `admin/customers/index.vue`                    | Selesai       |
| `admin/distribution.vue`                       | Selesai       |
| `admin/inventory/index.vue`                    | Selesai (3 modal) |
| `admin/organizations.vue`                      | Selesai       |
| `admin/outlet-groups.vue`                      | Selesai       |
| `admin/outlets.vue`                            | Selesai (2 modal) |
| `admin/payment-methods.vue`                    | Selesai       |
| `admin/purchasing/orders/index.vue`            | Selesai       |
| `admin/purchasing/returns/index.vue`           | Selesai       |
| `admin/purchasing/suppliers/index.vue`         | Selesai       |
| `admin/regions.vue`                            | Selesai       |
| `admin/users.vue`                              | Selesai       |
| `admin/warehouses.vue`                         | Selesai       |

Modal POS (`components/pos/*`) sudah memakai gaya serupa dan **tidak** termasuk
cakupan dokumen ini.

---

## 8. Checklist sebelum commit

- [ ] Backdrop `bg-slate-900/50 backdrop-blur-sm`, panel `rounded-2xl shadow-2xl`.
- [ ] Header `border-b`, footer `border-t`, tombol aksi di footer.
- [ ] Body `flex-1 overflow-y-auto`, panel `max-h-full`.
- [ ] Semua input `rounded-lg` dengan ring fokus teal.
- [ ] Checkbox `text-teal-600 focus:ring-teal-500`.
- [ ] Tidak ada `focus:ring-blue-400` / `text-blue-600` tersisa di modal.
- [ ] `role="dialog"`, `aria-modal`, `aria-labelledby`, `aria-label` tombol tutup.
- [ ] Build lolos: `npm run build` di folder `frontend`.
