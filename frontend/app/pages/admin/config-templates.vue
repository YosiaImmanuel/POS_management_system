<script setup lang="ts">
const { token, apiBase, can } = useAuth()

interface Template {
  id: number
  name: string
  code: string
  description: string | null
  config: {
    business_type?: 'FNB' | 'RETAIL' | 'HYBRID'
    tax_rate?: number
    service_charge_rate?: number
    timezone?: string
    currency?: string
    operating_hours?: any
  } | null
  is_active: boolean
}

const templates = ref<Template[]>([])
const loading = ref(true)
const errorMessage = ref('')

const showModal = ref(false)
const editingId = ref<number | null>(null)
const submitting = ref(false)
type BusinessType = 'FNB' | 'RETAIL' | 'HYBRID'

const businessTypeOptions: Array<{ value: BusinessType; label: string; hint: string }> = [
  { value: 'FNB', label: 'F&B (Restoran)', hint: 'Menu meja, KDS, resep' },
  { value: 'RETAIL', label: 'Retail (Toko)', hint: 'Retur, batch, expiry' },
  { value: 'HYBRID', label: 'Hybrid (Keduanya)', hint: 'Semua modul tampil' },
]

const businessTypeLabel = (type?: BusinessType) =>
  businessTypeOptions.find((o) => o.value === type)?.label ?? 'Hybrid (Keduanya)'

const businessTypeClass = (type?: BusinessType) =>
  ({
    FNB: 'bg-blue-50 text-blue-700',
    RETAIL: 'bg-emerald-50 text-emerald-700',
    HYBRID: 'bg-amber-50 text-amber-700',
  }[type ?? 'HYBRID'])

const form = ref<{
  name: string
  code: string
  description: string
  business_type: BusinessType
  tax_rate: number
  service_charge_rate: number
  timezone: string
  currency: string
}>({
  name: '',
  code: '',
  description: '',
  business_type: 'HYBRID',
  tax_rate: 10,
  service_charge_rate: 5,
  timezone: 'Asia/Jakarta',
  currency: 'IDR',
})

const canManage = computed(() => can('template:manage'))

const fetchTemplates = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await $fetch<{ success: boolean; data: Template[] }>(`${apiBase}/config-templates`, {
      headers: { Authorization: `Bearer ${token.value}` },
    })
    templates.value = res.data
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal memuat template konfigurasi.'
  } finally {
    loading.value = false
  }
}

const openAdd = () => {
  editingId.value = null
  form.value = { name: '', code: '', description: '', business_type: 'HYBRID', tax_rate: 10, service_charge_rate: 5, timezone: 'Asia/Jakarta', currency: 'IDR' }
  errorMessage.value = ''
  showModal.value = true
}

const openEdit = (tpl: Template) => {
  editingId.value = tpl.id
  form.value = {
    name: tpl.name,
    code: tpl.code,
    description: tpl.description || '',
    business_type: tpl.config?.business_type ?? 'HYBRID',
    tax_rate: tpl.config?.tax_rate ?? 10,
    service_charge_rate: tpl.config?.service_charge_rate ?? 5,
    timezone: tpl.config?.timezone || 'Asia/Jakarta',
    currency: tpl.config?.currency || 'IDR',
  }
  errorMessage.value = ''
  showModal.value = true
}

const submit = async () => {
  submitting.value = true
  errorMessage.value = ''
  try {
    const body = {
      name: form.value.name,
      code: form.value.code,
      description: form.value.description || null,
      config: {
        business_type: form.value.business_type,
        tax_rate: form.value.tax_rate,
        service_charge_rate: form.value.service_charge_rate,
        timezone: form.value.timezone,
        currency: form.value.currency,
      },
    }
    if (editingId.value) {
      await $fetch(`${apiBase}/config-templates/${editingId.value}`, {
        method: 'PUT',
        headers: { Authorization: `Bearer ${token.value}` },
        body,
      })
    } else {
      await $fetch(`${apiBase}/config-templates`, {
        method: 'POST',
        headers: { Authorization: `Bearer ${token.value}` },
        body,
      })
    }
    showModal.value = false
    await fetchTemplates()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal menyimpan template.'
  } finally {
    submitting.value = false
  }
}

const deleteTemplate = async (tpl: Template) => {
  if (!confirm(`Hapus template "${tpl.name}"?`)) return
  errorMessage.value = ''
  try {
    const res = await $fetch<{ message?: string }>(`${apiBase}/config-templates/${tpl.id}`, {
      method: 'DELETE',
      headers: { Authorization: `Bearer ${token.value}` },
    })
    if (res.message) errorMessage.value = res.message
    await fetchTemplates()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal menghapus template.'
  }
}

onMounted(() => {
  fetchTemplates()
})
</script>

<template>
  <div class="min-h-screen bg-slate-100">
    <header class="bg-slate-900 text-white">
      <div class="max-w-4xl mx-auto px-6 py-4 flex items-center justify-between">
        <NuxtLink to="/admin/organizations" class="text-sm text-slate-300 hover:text-white transition">&larr; Struktur Organisasi</NuxtLink>
        <div class="text-sm font-bold">Template Konfigurasi</div>
      </div>
    </header>

    <main class="max-w-4xl mx-auto px-6 py-8">
      <div class="flex items-center justify-between mb-2">
        <div>
          <h1 class="text-xl font-bold text-slate-900">Template Konfigurasi Outlet (PRD-02)</h1>
          <p class="text-sm text-slate-500 mt-1">
            Template default (tipe operasional, pajak, service charge, timezone, currency) yang di-apply saat membuat outlet baru (BR-HQ-04).
          </p>
        </div>
        <button
          v-if="canManage"
          class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm"
          @click="openAdd"
        >
          + Tambah Template
        </button>
      </div>

      <div v-if="errorMessage" class="mt-4 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
        {{ errorMessage }}
      </div>

      <div class="mt-6 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-400">Memuat data template...</div>
        <div v-else-if="templates.length === 0" class="px-6 py-12 text-center text-sm text-slate-400">
          Belum ada template. Klik "Tambah Template" untuk membuat.
        </div>
        <table v-else class="w-full text-sm text-left">
          <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
            <tr>
              <th class="px-6 py-3.5 font-semibold">Kode</th>
              <th class="px-6 py-3.5 font-semibold">Nama Template</th>
              <th class="px-6 py-3.5 font-semibold">Tipe Operasional</th>
              <th class="px-6 py-3.5 font-semibold">Konfigurasi</th>
              <th class="px-6 py-3.5 font-semibold text-center">Status</th>
              <th class="px-6 py-3.5 font-semibold text-right" v-if="canManage">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="tpl in templates" :key="tpl.id" class="hover:bg-slate-50/70">
              <td class="px-6 py-4 font-mono font-bold text-slate-900">{{ tpl.code }}</td>
              <td class="px-6 py-4">
                <div class="font-semibold text-slate-900">{{ tpl.name }}</div>
                <div v-if="tpl.description" class="text-xs text-slate-500">{{ tpl.description }}</div>
              </td>
              <td class="px-6 py-4">
                <span
                  class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold"
                  :class="businessTypeClass(tpl.config?.business_type)"
                >
                  {{ businessTypeLabel(tpl.config?.business_type) }}
                </span>
              </td>
              <td class="px-6 py-4 text-xs text-slate-600">
                Pajak {{ tpl.config?.tax_rate ?? '-' }}% • Service {{ tpl.config?.service_charge_rate ?? '-' }}%<br />
                {{ tpl.config?.timezone || '-' }} • {{ tpl.config?.currency || '-' }}
              </td>
              <td class="px-6 py-4 text-center">
                <span
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold"
                  :class="tpl.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="tpl.is_active ? 'bg-emerald-500' : 'bg-slate-400'" />
                  {{ tpl.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td v-if="canManage" class="px-6 py-4 text-right whitespace-nowrap">
                <button
                  class="text-xs font-semibold px-3 py-1.5 rounded-md mr-1.5 bg-slate-100 text-slate-600 hover:bg-slate-200 transition"
                  @click="openEdit(tpl)"
                >
                  Edit
                </button>
                <button
                  class="text-xs font-semibold px-3 py-1.5 rounded-md bg-red-50 text-red-600 hover:bg-red-100 transition"
                  @click="deleteTemplate(tpl)"
                >
                  Hapus
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </main>

    <!-- Modal Tambah / Edit Template -->
    <div
      v-if="showModal"
      class="fixed inset-0 bg-slate-900/60 flex items-center justify-center p-4 z-50 overflow-y-auto"
      @click.self="showModal = false"
    >
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-7 my-8">
        <h2 class="text-lg font-bold text-slate-900">{{ editingId ? 'Edit Template' : 'Tambah Template' }}</h2>
        <p class="text-sm text-slate-500 mt-1 mb-6">
          Nilai di sini menjadi default outlet baru yang memakai template ini.
        </p>

        <div v-if="errorMessage" class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2.5">
          {{ errorMessage }}
        </div>

        <form class="space-y-4" @submit.prevent="submit">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nama Template *</label>
              <input v-model="form.name" type="text" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Kode *</label>
              <input v-model="form.code" type="text" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg font-mono uppercase focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Deskripsi</label>
            <textarea v-model="form.description" rows="2" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Tipe Operasional *</label>
            <select v-model="form.business_type" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
              <option v-for="opt in businessTypeOptions" :key="opt.value" :value="opt.value">
                {{ opt.label }} — {{ opt.hint }}
              </option>
            </select>
            <p class="mt-1.5 text-[11px] text-slate-500">
              Menentukan modul yang tampil untuk outlet pemakai template ini. Outlet tanpa template dianggap Hybrid.
            </p>
          </div>

          <div class="text-xs font-bold text-slate-400 uppercase tracking-wide pt-2 border-t border-slate-100">Konfigurasi Default</div>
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
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Timezone</label>
              <input v-model="form.timezone" type="text" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Mata Uang</label>
              <input v-model="form.currency" type="text" maxlength="3" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg font-mono uppercase focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
          </div>

          <div class="flex justify-end gap-3 pt-2">
            <button type="button" class="px-4 py-2.5 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition" @click="showModal = false">
              Batal
            </button>
            <button type="submit" :disabled="submitting || !form.name || !form.code" class="px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50 rounded-lg transition">
              {{ submitting ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
