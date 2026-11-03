<script setup lang="ts">
const { $api } = useNuxtApp()
const { user } = useAuth()

const stations = ref<any[]>([])
const categories = ref<any[]>([])
const outlets = ref<any[]>([])
// Stasiun dapur selalu milik satu outlet. Dulu outlet tidak bisa dipilih,
// sehingga stasiun yang dibuat admin selalu masuk ke outlet aktif (mis. Bandung)
// dan outlet lain (mis. Depok) tidak pernah menerima tiket KDS.
const selectedOutletId = ref<number | ''>('')
const loading = ref(true)
const saving = ref(false)
const error = ref('')

const form = ref({
  id: null as number | null,
  name: '',
  printer_ip: '',
  is_kds_enabled: true,
  category_ids: [] as number[],
})

async function load() {
  loading.value = true
  error.value = ''
  try {
    const [outletRes, categoryRes] = await Promise.all([
      $api('/outlets'),
      $api('/categories'),
    ])
    outlets.value = outletRes.data?.data || outletRes.data || []
    categories.value = categoryRes.data?.data || categoryRes.data || []

    if (selectedOutletId.value === '') {
      const preferred = user.value?.active_outlet?.id
      selectedOutletId.value = outlets.value.some((o: any) => o.id === preferred)
        ? preferred
        : (outlets.value[0]?.id ?? '')
    }

    await loadStations()
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal memuat data stasiun.'
  } finally {
    loading.value = false
  }
}

async function loadStations() {
  if (selectedOutletId.value === '') {
    stations.value = []
    return
  }
  const stationRes = await $api('/kds/stations', { query: { outlet_id: selectedOutletId.value } })
  stations.value = stationRes.data || []
}

watch(selectedOutletId, async () => {
  reset()
  try {
    await loadStations()
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal memuat data stasiun.'
  }
})

function reset() {
  form.value = { id: null, name: '', printer_ip: '', is_kds_enabled: true, category_ids: [] }
}

function edit(station: any) {
  form.value = {
    id: station.id,
    name: station.name,
    printer_ip: station.printer_ip ?? '',
    is_kds_enabled: Boolean(station.is_kds_enabled),
    category_ids: (station.categories ?? []).map((c: any) => c.id),
  }
}

async function save() {
  if (!form.value.name.trim()) return
  saving.value = true
  error.value = ''
  try {
    const body = {
      outlet_id: selectedOutletId.value,
      name: form.value.name.trim(),
      printer_ip: form.value.printer_ip.trim() || null,
      is_kds_enabled: form.value.is_kds_enabled,
      category_ids: form.value.category_ids,
    }
    await $api(form.value.id ? `/kds/stations/${form.value.id}` : '/kds/stations', {
      method: form.value.id ? 'PUT' : 'POST',
      body,
    })
    await load()
    reset()
  } catch (e: any) {
    error.value = e?.data?.message || 'Stasiun gagal disimpan.'
  } finally {
    saving.value = false
  }
}

async function toggleEnabled(station: any) {
  try {
    await $api(`/kds/stations/${station.id}`, {
      method: 'PUT',
      body: { is_kds_enabled: !station.is_kds_enabled },
    })
    await load()
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal mengubah status stasiun.'
  }
}

async function remove(station: any) {
  if (!confirm(`Hapus stasiun "${station.name}"? Tiket yang sudah terlanjur dibuat tidak ikut terhapus.`)) return
  try {
    await $api(`/kds/stations/${station.id}`, { method: 'DELETE' })
    await load()
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal menghapus stasiun.'
  }
}

onMounted(load)
</script>

<template>
  <div class="min-h-screen bg-slate-50 p-4 md:p-6">
    <div class="mx-auto max-w-7xl">
      <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
          <p class="text-xs font-bold uppercase tracking-[0.2em] text-blue-600">F&B Operations</p>
          <h1 class="text-2xl font-black text-slate-900">Stasiun Dapur (KDS)</h1>
          <p class="mt-1 text-sm text-slate-500">
            Routing otomatis: tiket dapur dibuat per stasiun berdasarkan kategori menu. Tanpa stasiun, KDS tidak akan menerima tiket.
          </p>
        </div>
        <button
          class="rounded-xl bg-white px-4 py-2 text-sm font-bold text-slate-700 shadow-sm ring-1 ring-slate-200 hover:bg-slate-100"
          @click="load"
        >
          Muat ulang
        </button>
      </header>

      <div v-if="error" class="mb-4 rounded-xl bg-rose-50 p-4 text-sm font-semibold text-rose-700">{{ error }}</div>

      <div class="grid gap-6 lg:grid-cols-[1fr_1.4fr]">
        <!-- Form -->
        <section class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
          <div class="flex items-center justify-between">
            <h2 class="font-black text-slate-900">{{ form.id ? 'Edit stasiun' : 'Stasiun baru' }}</h2>
            <button v-if="form.id" class="text-xs font-bold text-slate-500 hover:text-slate-700" @click="reset">Batal</button>
          </div>

          <div class="mt-4 space-y-3">
            <div>
              <label class="mb-1 block text-xs font-bold text-slate-600">Outlet</label>
              <select
                v-model="selectedOutletId"
                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-blue-400 focus:outline-none"
              >
                <option value="">— Pilih outlet —</option>
                <option v-for="outlet in outlets" :key="outlet.id" :value="outlet.id">{{ outlet.name }}</option>
              </select>
              <p class="mt-1 text-[11px] text-slate-400">
                Stasiun hanya menerima tiket dari outlet ini. Ganti outlet untuk mengatur stasiun cabang lain.
              </p>
            </div>

            <div>
              <label class="mb-1 block text-xs font-bold text-slate-600">Nama stasiun</label>
              <input
                v-model="form.name"
                type="text"
                placeholder="Contoh: Dapur Utama, Bar Minuman, Grill"
                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-400 focus:outline-none"
              />
            </div>

            <div>
              <label class="mb-1 block text-xs font-bold text-slate-600">IP Printer (opsional)</label>
              <input
                v-model="form.printer_ip"
                type="text"
                placeholder="Contoh: 192.168.1.100"
                class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-blue-400 focus:outline-none"
              />
            </div>

            <label class="flex items-center gap-2 text-sm font-semibold text-slate-700">
              <input v-model="form.is_kds_enabled" type="checkbox" class="h-4 w-4 rounded text-blue-600" />
              Aktifkan layar KDS untuk stasiun ini
            </label>

            <div>
              <label class="mb-1 block text-xs font-bold text-slate-600">
                Kategori menu yang di-route ke stasiun ini
              </label>
              <div class="max-h-44 space-y-1.5 overflow-y-auto rounded-xl border border-slate-200 p-3">
                <label
                  v-for="category in categories"
                  :key="category.id"
                  class="flex items-center gap-2 text-sm text-slate-700"
                >
                  <input v-model="form.category_ids" :value="category.id" type="checkbox" class="h-4 w-4 rounded text-blue-600" />
                  {{ category.name }}
                </label>
                <p v-if="!categories.length" class="text-xs text-slate-400">Belum ada kategori.</p>
              </div>
              <p class="mt-1 text-[11px] text-slate-400">
                Kosongkan = hanya jadi fallback untuk item tanpa mapping (jika stasiun ini satu-satunya yang aktif).
              </p>
            </div>

            <button
              type="button"
              class="w-full rounded-xl bg-blue-600 px-4 py-3 text-sm font-bold text-white transition hover:bg-blue-700 disabled:opacity-40"
              :disabled="saving || !form.name.trim() || selectedOutletId === ''"
              @click="save"
            >
              {{ saving ? 'Menyimpan...' : form.id ? 'Simpan perubahan' : 'Buat stasiun' }}
            </button>
          </div>
        </section>

        <!-- List -->
        <section class="space-y-3">
          <div v-if="loading" class="rounded-2xl bg-white p-8 text-center text-sm text-slate-500 shadow-sm ring-1 ring-slate-200">
            Memuat stasiun...
          </div>

          <div v-else-if="!stations.length" class="rounded-2xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-200">
            <div class="text-4xl mb-2">🍳</div>
            <p class="text-sm font-bold text-slate-700">Belum ada stasiun dapur</p>
            <p class="mt-1 text-xs text-slate-500">
              Buat minimal satu stasiun ber-KDS agar tiket dapur bisa terbit saat kasir submit pesanan.
            </p>
          </div>

          <div
            v-for="station in stations"
            :key="station.id"
            class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-200"
          >
            <div class="flex items-start justify-between gap-4">
              <div class="min-w-0">
                <div class="flex items-center gap-2">
                  <h2 class="font-black text-slate-900">{{ station.name }}</h2>
                  <span
                    class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                    :class="station.is_kds_enabled ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500'"
                  >
                    {{ station.is_kds_enabled ? 'KDS AKTIF' : 'KDS NONAKTIF' }}
                  </span>
                </div>
                <p class="mt-1 text-xs font-semibold text-slate-600">
                  {{ station.outlet?.name || 'Outlet' }}
                </p>
                <p class="mt-1 text-xs text-slate-500">
                  {{ station.printer_ip ? `Printer: ${station.printer_ip} · ` : '' }}Routing: {{ (station.categories ?? []).map((c: any) => c.name).join(', ') || 'tanpa mapping (fallback saja)' }}
                </p>
              </div>
              <strong class="shrink-0 font-mono text-sm text-slate-400">#{{ station.id }}</strong>
            </div>

            <div class="mt-4 flex flex-wrap gap-3">
              <button class="text-xs font-bold text-blue-600 hover:underline" @click="edit(station)">Edit</button>
              <button class="text-xs font-bold text-amber-600 hover:underline" @click="toggleEnabled(station)">
                {{ station.is_kds_enabled ? 'Nonaktifkan KDS' : 'Aktifkan KDS' }}
              </button>
              <button class="text-xs font-bold text-rose-600 hover:underline" @click="remove(station)">Hapus</button>
            </div>
          </div>
        </section>
      </div>
    </div>
  </div>
</template>
