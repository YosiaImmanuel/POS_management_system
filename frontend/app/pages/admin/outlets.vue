<script setup lang="ts">
const { token, apiBase, can } = useAuth()

const outlets = ref<any[]>([])
const brands = ref<any[]>([])
const regions = ref<any[]>([])
const templates = ref<any[]>([])
const loading = ref(true)
const showCreateModal = ref(false)
const showEditModal = ref(false)
const submitting = ref(false)
const errorMessage = ref('')
const editingId = ref<number | null>(null)

const blankForm = () => ({
  brand_id: '',
  region_id: '',
  configuration_template_id: '',
  code: '',
  name: '',
  address: '',
  phone: '',
  tax_rate: 10,
  service_charge_rate: 5,
  prevent_negative_stock: true,
})

const form = ref(blankForm())

const STATUS_BADGES: Record<string, { bg: string; text: string; dot: string }> = {
  DRAFT: { bg: 'bg-amber-50', text: 'text-amber-700', dot: 'bg-amber-500' },
  ACTIVE: { bg: 'bg-emerald-50', text: 'text-emerald-700', dot: 'bg-emerald-500' },
  INACTIVE: { bg: 'bg-slate-100', text: 'text-slate-500', dot: 'bg-slate-400' },
  SUSPENDED: { bg: 'bg-red-50', text: 'text-red-700', dot: 'bg-red-500' },
}

const fetchOutlets = async () => {
  loading.value = true
  try {
    const res = await $fetch<{ success: boolean; data: any[] }>(`${apiBase}/outlets`, {
      headers: { Authorization: `Bearer ${token.value}` },
    })
    outlets.value = res.data
  } catch (err) {
    console.error(err)
  } finally {
    loading.value = false
  }
}

const fetchRefs = async () => {
  try {
    const [bRes, rRes, tRes] = await Promise.all([
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/brands`, { headers: { Authorization: `Bearer ${token.value}` } }).catch(() => ({ success: false, data: [] as any[] })),
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/regions`, { headers: { Authorization: `Bearer ${token.value}` } }).catch(() => ({ success: false, data: [] as any[] })),
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/config-templates`, { headers: { Authorization: `Bearer ${token.value}` } }).catch(() => ({ success: false, data: [] as any[] })),
    ])
    brands.value = bRes.data
    regions.value = rRes.data
    templates.value = tRes.data
  } catch (err) {
    console.error(err)
  }
}

// PRD-02 BR-HQ-04: Apply Template — isi form dari config template terpilih.
const applyTemplate = () => {
  const tpl = templates.value.find((t) => t.id === Number(form.value.configuration_template_id))
  if (!tpl?.config) return
  if (tpl.config.tax_rate != null) form.value.tax_rate = Number(tpl.config.tax_rate)
  if (tpl.config.service_charge_rate != null) form.value.service_charge_rate = Number(tpl.config.service_charge_rate)
}

// PRD-02 BR-HQ-04: profil operasional outlet diwarisi dari template.
const businessTypeLabel = (type?: string) =>
  ({ FNB: 'F&B', RETAIL: 'Retail', HYBRID: 'Hybrid' } as Record<string, string>)[type ?? ''] ?? 'Hybrid'

const openCreate = () => {
  form.value = blankForm()
  errorMessage.value = ''
  showCreateModal.value = true
}

const openEdit = (outlet: any) => {
  editingId.value = outlet.id
  form.value = {
    brand_id: outlet.brand_id,
    region_id: outlet.region_id || '',
    configuration_template_id: outlet.configuration_template_id || '',
    code: outlet.code,
    name: outlet.name,
    address: outlet.address || '',
    phone: outlet.phone || '',
    tax_rate: Number(outlet.tax_rate) || 0,
    service_charge_rate: Number(outlet.service_charge_rate) || 0,
    prevent_negative_stock: true,
  }
  errorMessage.value = ''
  showEditModal.value = true

  // Ambil setting stok dari detail outlet (default: cegah stok minus aktif).
  $fetch<{ success: boolean; data: any }>(`${apiBase}/outlets/${outlet.id}`, {
    headers: { Authorization: `Bearer ${token.value}` },
  })
    .then((res) => {
      const setting = (res.data?.settings || []).find(
        (item: any) => item.setting_key === 'prevent_negative_stock',
      )
      form.value.prevent_negative_stock = setting
        ? Boolean(setting.setting_value?.value ?? true)
        : true
    })
    .catch(() => {})
}

const submitCreate = async () => {
  submitting.value = true
  errorMessage.value = ''
  try {
    await $fetch(`${apiBase}/outlets`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${token.value}` },
      body: {
        ...form.value,
        brand_id: Number(form.value.brand_id),
        region_id: Number(form.value.region_id),
        configuration_template_id: form.value.configuration_template_id ? Number(form.value.configuration_template_id) : null,
      },
    })
    showCreateModal.value = false
    await fetchOutlets()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal membuat outlet.'
  } finally {
    submitting.value = false
  }
}

const submitEdit = async () => {
  if (!editingId.value) return
  submitting.value = true
  errorMessage.value = ''
  try {
    await $fetch(`${apiBase}/outlets/${editingId.value}`, {
      method: 'PUT',
      headers: { Authorization: `Bearer ${token.value}` },
      body: {
        brand_id: Number(form.value.brand_id),
        region_id: Number(form.value.region_id),
        configuration_template_id: form.value.configuration_template_id
          ? Number(form.value.configuration_template_id)
          : null,
        name: form.value.name,
        address: form.value.address,
        phone: form.value.phone,
        tax_rate: form.value.tax_rate,
        service_charge_rate: form.value.service_charge_rate,
      },
    })

    await $fetch(`${apiBase}/outlets/${editingId.value}/settings`, {
      method: 'PUT',
      headers: { Authorization: `Bearer ${token.value}` },
      body: {
        settings: [
          {
            key: 'prevent_negative_stock',
            value: { value: form.value.prevent_negative_stock },
          },
        ],
      },
    })

    showEditModal.value = false
    editingId.value = null
    await fetchOutlets()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal memperbarui outlet.'
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  fetchOutlets()
  // Referensi brand/region/template hanya dipakai form tambah/ubah outlet.
  if (can('outlet:manage')) fetchRefs()
})
</script>

<template>
  <div class="min-h-screen bg-slate-100">
    <header class="bg-slate-900 text-white">
      <div class="max-w-5xl mx-auto px-6 py-4 flex items-center justify-between">
        <NuxtLink :to="can('org:view') ? '/admin/organizations' : '/'" class="text-sm text-slate-300 hover:text-white transition">
          &larr; {{ can('org:view') ? 'Struktur Organisasi' : 'Dashboard' }}
        </NuxtLink>
        <div class="text-sm font-bold">Outlet & Cabang</div>
      </div>
    </header>

    <main class="max-w-5xl mx-auto px-6 py-8">
      <div class="flex items-center justify-between mb-2">
        <div>
          <h1 class="text-xl font-bold text-slate-900">
            {{ can('outlet:manage') ? 'Manajemen Cabang / Outlet (PRD-02)' : 'Daftar Outlet' }}
          </h1>
          <p class="text-sm text-slate-500 mt-1">
            <template v-if="can('outlet:manage')">
              Outlet baru berstatus <strong>DRAFT</strong> sampai diaktifkan. Setiap outlet wajib terkait brand & region.
            </template>
            <template v-else>
              Hanya menampilkan outlet dalam cakupan akses Anda (read-only).
            </template>
          </p>
        </div>
        <button
          v-if="can('outlet:manage')"
          class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm"
          @click="openCreate"
        >
          + Tambah Outlet Baru
        </button>
      </div>

      <div v-if="errorMessage" class="mt-4 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
        {{ errorMessage }}
      </div>

      <div class="mt-6 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-400">Memuat data outlet...</div>
        <div v-else-if="outlets.length === 0" class="px-6 py-12 text-center text-sm text-slate-400">
          {{ can('outlet:manage')
            ? 'Belum ada outlet terdaftar. Klik "Tambah Outlet Baru" untuk membuat.'
            : 'Tidak ada outlet dalam cakupan Anda.' }}
        </div>
        <table v-else class="w-full text-sm text-left">
          <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
            <tr>
              <th class="px-5 py-3.5 font-semibold">Kode</th>
              <th class="px-5 py-3.5 font-semibold">Nama Outlet</th>
              <th class="px-5 py-3.5 font-semibold">Brand</th>
              <th class="px-5 py-3.5 font-semibold">Region</th>
              <th class="px-5 py-3.5 font-semibold">Pajak & Service</th>
              <th class="px-5 py-3.5 font-semibold text-center">Status</th>
              <th v-if="can('outlet:manage')" class="px-5 py-3.5 font-semibold text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="outlet in outlets" :key="outlet.id" class="hover:bg-slate-50/70">
              <td class="px-5 py-4 font-mono font-bold text-slate-900">{{ outlet.code }}</td>
              <td class="px-5 py-4">
                <div class="font-semibold text-slate-900">{{ outlet.name }}</div>
                <div class="text-xs text-slate-500">{{ outlet.address || 'Tanpa alamat' }}</div>
              </td>
              <td class="px-5 py-4 text-slate-700">{{ outlet.brand?.name || '-' }}</td>
              <td class="px-5 py-4 text-slate-700">{{ outlet.region?.name || '-' }}</td>
              <td class="px-5 py-4 text-slate-600 text-xs">
                Pajak {{ outlet.tax_rate }}% • Service {{ outlet.service_charge_rate }}%
              </td>
              <td class="px-5 py-4 text-center">
                <span
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold"
                  :class="[STATUS_BADGES[outlet.status]?.bg || 'bg-slate-100', STATUS_BADGES[outlet.status]?.text || 'text-slate-500']"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="STATUS_BADGES[outlet.status]?.dot || 'bg-slate-400'" />
                  {{ outlet.status }}
                </span>
              </td>
              <td v-if="can('outlet:manage')" class="px-5 py-4 text-right whitespace-nowrap">
                <button
                  class="text-xs font-semibold px-3 py-1.5 rounded-md bg-slate-100 text-slate-600 hover:bg-slate-200 transition"
                  @click="openEdit(outlet)"
                >
                  Edit
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </main>

    <!-- Modal Tambah Outlet -->
    <div
      v-if="showCreateModal"
      class="fixed inset-0 bg-slate-900/60 flex items-center justify-center p-4 z-50 overflow-y-auto"
      @click.self="showCreateModal = false"
    >
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-7 my-8">
        <h2 class="text-lg font-bold text-slate-900">Tambah Outlet Baru</h2>
        <p class="text-sm text-slate-500 mt-1 mb-6">
          Outlet baru berstatus DRAFT. Pilih brand & region yang sudah terdaftar.
        </p>

        <div v-if="errorMessage" class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2.5">
          {{ errorMessage }}
        </div>

        <form class="space-y-4" @submit.prevent="submitCreate">
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Template Konfigurasi (opsional)</label>
            <select
              v-model="form.configuration_template_id"
              class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
              @change="applyTemplate"
            >
              <option value="">— Tanpa template (isi manual) —</option>
              <option v-for="tpl in templates.filter((t) => t.is_active)" :key="tpl.id" :value="tpl.id">
                {{ tpl.name }} ({{ tpl.code }})
              </option>
            </select>
            <p class="text-xs text-slate-400 mt-1">Pilih template untuk mengisi otomatis pajak, service charge, timezone, dan currency.</p>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Brand *</label>
              <select v-model="form.brand_id" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="" disabled>Pilih brand...</option>
                <option v-for="brand in brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Region *</label>
              <select v-model="form.region_id" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="" disabled>Pilih region...</option>
                <option v-for="region in regions" :key="region.id" :value="region.id">{{ region.name }}</option>
              </select>
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Kode Outlet (Unik) *</label>
            <input v-model="form.code" type="text" required placeholder="Misal: NB-BDG-01" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg font-mono focus:outline-none focus:ring-2 focus:ring-blue-500" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nama Outlet *</label>
            <input v-model="form.name" type="text" required placeholder="Misal: Cabang Sudirman" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Alamat</label>
            <textarea v-model="form.address" rows="2" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Tarif Pajak (%)</label>
              <input v-model.number="form.tax_rate" type="number" step="0.5" min="0" max="100" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Service Charge (%)</label>
              <input v-model.number="form.service_charge_rate" type="number" step="0.5" min="0" max="100" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
          </div>

          <div class="flex justify-end gap-3 pt-2">
            <button type="button" class="px-4 py-2.5 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition" @click="showCreateModal = false">
              Batal
            </button>
            <button type="submit" :disabled="submitting" class="px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50 rounded-lg transition">
              {{ submitting ? 'Menyimpan...' : 'Simpan (DRAFT)' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal Edit Outlet -->
    <div
      v-if="showEditModal"
      class="fixed inset-0 bg-slate-900/60 flex items-center justify-center p-4 z-50 overflow-y-auto"
      @click.self="showEditModal = false"
    >
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-7 my-8">
        <h2 class="text-lg font-bold text-slate-900">Edit Outlet</h2>
        <p class="text-sm text-slate-500 mt-1 mb-6">Perbarui data outlet yang sudah ada.</p>

        <div v-if="errorMessage" class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2.5">
          {{ errorMessage }}
        </div>

        <form class="space-y-4" @submit.prevent="submitEdit">
          <label class="flex items-start gap-2.5 p-3 rounded-lg border border-slate-200 bg-slate-50 cursor-pointer">
            <input v-model="form.prevent_negative_stock" type="checkbox" class="mt-0.5 w-4 h-4" />
            <span>
              <span class="block text-sm font-semibold text-slate-700">Cegah stok minus</span>
              <span class="block text-xs text-slate-500">
                Transaksi ditolak bila stok tidak mencukupi. Matikan hanya bila outlet memang mengizinkan stok minus.
              </span>
            </span>
          </label>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Template Konfigurasi</label>
            <select
              v-model="form.configuration_template_id"
              class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">— Tanpa template (Hybrid) —</option>
              <option v-for="tpl in templates.filter((t) => t.is_active)" :key="tpl.id" :value="tpl.id">
                {{ tpl.name }} ({{ tpl.code }}) — {{ businessTypeLabel(tpl.config?.business_type) }}
              </option>
            </select>
            <p class="text-xs text-slate-400 mt-1">
              Menentukan profil operasional outlet (modul F&amp;B / Retail). Pajak &amp; service charge tidak diubah otomatis.
            </p>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Brand *</label>
              <select v-model="form.brand_id" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="" disabled>Pilih brand...</option>
                <option v-for="brand in brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Region *</label>
              <select v-model="form.region_id" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option value="" disabled>Pilih region...</option>
                <option v-for="region in regions" :key="region.id" :value="region.id">{{ region.name }}</option>
              </select>
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nama Outlet *</label>
            <input v-model="form.name" type="text" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Alamat</label>
            <textarea v-model="form.address" rows="2" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Tarif Pajak (%)</label>
              <input v-model.number="form.tax_rate" type="number" step="0.5" min="0" max="100" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Service Charge (%)</label>
              <input v-model.number="form.service_charge_rate" type="number" step="0.5" min="0" max="100" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
          </div>

          <div class="flex justify-end gap-3 pt-2">
            <button type="button" class="px-4 py-2.5 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition" @click="showEditModal = false">
              Batal
            </button>
            <button type="submit" :disabled="submitting" class="px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50 rounded-lg transition">
              {{ submitting ? 'Menyimpan...' : 'Simpan Perubahan' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
