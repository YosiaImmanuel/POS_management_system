<script setup lang="ts">
const { token, apiBase, can } = useAuth()

interface Distribution {
  id: number
  config_type: string
  payload: any
  status: string
  notes: string | null
  distributed_at: string | null
  outlet_group?: { id: number; name: string; code: string }
  distributor?: { id: number; name: string }
  outlet_statuses?: Array<{
    id: number
    status: string
    applied_at: string | null
    error_message: string | null
    outlet?: { id: number; name: string; code: string }
  }>
}

const distributions = ref<Distribution[]>([])
const groups = ref<any[]>([])
const loading = ref(true)
const errorMessage = ref('')
const successMessage = ref('')

const showModal = ref(false)
const submitting = ref(false)
const form = ref({
  outlet_group_id: '',
  config_type: 'TAX_SERVICE',
  tax_rate: 11,
  service_charge_rate: 5,
  reset_custom_price: false,
  notes: '',
})

const configTypeOptions = [
  { value: 'TAX_SERVICE', label: 'Pajak & Service Charge' },
  { value: 'CATALOG', label: 'Katalog Produk & Harga' },
]

const outletGroupSelectOptions = computed(() =>
  groups.value.map((g: any) => ({ value: g.id, label: `${g.name} (${g.outlets_count} outlet)` })),
)

const canManage = computed(() => can('distribution:manage'))

const TYPE_LABELS: Record<string, string> = {
  TAX_SERVICE: 'Pajak & Service Charge',
  CATALOG: 'Katalog Produk & Harga',
}

const STATUS_BADGES: Record<string, { bg: string; text: string; dot: string }> = {
  PENDING: { bg: 'bg-amber-50', text: 'text-amber-700', dot: 'bg-amber-500' },
  IN_PROGRESS: { bg: 'bg-blue-50', text: 'text-blue-700', dot: 'bg-blue-500' },
  COMPLETED: { bg: 'bg-emerald-50', text: 'text-emerald-700', dot: 'bg-emerald-500' },
  FAILED: { bg: 'bg-red-50', text: 'text-red-700', dot: 'bg-red-500' },
  APPLIED: { bg: 'bg-emerald-50', text: 'text-emerald-700', dot: 'bg-emerald-500' },
}

const fetchAll = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const [dRes, gRes] = await Promise.all([
      $fetch<{ success: boolean; data: Distribution[] }>(`${apiBase}/distributions`, { headers: { Authorization: `Bearer ${token.value}` } }),
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/outlet-groups`, { headers: { Authorization: `Bearer ${token.value}` } }).catch(() => ({ success: false, data: [] })),
    ])
    distributions.value = dRes.data
    groups.value = gRes.data
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal memuat data distribusi.'
  } finally {
    loading.value = false
  }
}

const openPublish = () => {
  form.value = { outlet_group_id: '', config_type: 'TAX_SERVICE', tax_rate: 11, service_charge_rate: 5, reset_custom_price: false, notes: '' }
  errorMessage.value = ''
  successMessage.value = ''
  showModal.value = true
}

const submitPublish = async () => {
  submitting.value = true
  errorMessage.value = ''
  try {
    const payload: Record<string, any> = form.value.config_type === 'TAX_SERVICE'
      ? { tax_rate: form.value.tax_rate, service_charge_rate: form.value.service_charge_rate }
      : { reset_custom_price: form.value.reset_custom_price }

    await $fetch(`${apiBase}/distributions`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${token.value}` },
      body: {
        outlet_group_id: Number(form.value.outlet_group_id),
        config_type: form.value.config_type,
        payload,
        notes: form.value.notes || null,
      },
    })
    showModal.value = false
    successMessage.value = 'Konfigurasi berhasil didistribusikan.'
    await fetchAll()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal mendistribusikan konfigurasi.'
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  fetchAll()
})
</script>

<template>
  <div class="min-h-screen bg-white">
    <main class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Distribusi Konfigurasi Pusat</h1>
        <button
          v-if="canManage"
          class="bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm"
          @click="openPublish"
        >
          + Publish Konfigurasi
        </button>
      </div>

      <div v-if="errorMessage" class="mt-4 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
        {{ errorMessage }}
      </div>
      <div v-if="successMessage" class="mt-4 text-sm text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-4 py-3">
        {{ successMessage }}
      </div>

      <div class="mt-6 space-y-4">
        <div v-if="loading" class="bg-white rounded-xl border border-slate-200 shadow-sm px-6 py-12 text-center text-sm text-slate-400">
          Memuat data distribusi...
        </div>
        <div v-else-if="distributions.length === 0" class="bg-white rounded-xl border border-slate-200 shadow-sm px-6 py-12 text-center text-sm text-slate-400">
          Belum ada distribusi. Klik "Publish Konfigurasi" untuk memulai.
        </div>

        <div v-else v-for="dist in distributions" :key="dist.id" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
          <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
              <div class="flex items-center gap-3">
                <span class="font-bold text-slate-900">{{ TYPE_LABELS[dist.config_type] || dist.config_type }}</span>
                <span
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold"
                  :class="[STATUS_BADGES[dist.status]?.bg || 'bg-slate-100', STATUS_BADGES[dist.status]?.text || 'text-slate-500']"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="STATUS_BADGES[dist.status]?.dot || 'bg-slate-400'" />
                  {{ dist.status }}
                </span>
              </div>
              <div class="text-xs text-slate-500 mt-1">
                Kelompok: <span class="font-semibold">{{ dist.outlet_group?.name || '-' }}</span>
                <span v-if="dist.distributed_at"> • {{ new Date(dist.distributed_at).toLocaleString('id-ID') }}</span>
                <span v-if="dist.distributor"> • oleh {{ dist.distributor.name }}</span>
              </div>
            </div>
            <div class="text-xs text-slate-500 text-right">
              <div v-if="dist.config_type === 'TAX_SERVICE'">
                Pajak {{ dist.payload?.tax_rate ?? '-' }}% • Service {{ dist.payload?.service_charge_rate ?? '-' }}%
              </div>
              <div v-else-if="dist.config_type === 'CATALOG'">
                {{ dist.payload?.reset_custom_price ? 'Reset harga kustom' : 'Sinkron katalog' }}
              </div>
            </div>
          </div>

          <!-- Status per outlet -->
          <table v-if="dist.outlet_statuses?.length" class="w-full text-sm text-left">
            <thead class="bg-slate-50 border-b border-slate-100 text-xs tracking-wide text-slate-500">
              <tr>
                <th class="px-6 py-2.5 font-semibold">Outlet</th>
                <th class="px-6 py-2.5 font-semibold text-center">Status</th>
                <th class="px-6 py-2.5 font-semibold">Diterapkan</th>
                <th class="px-6 py-2.5 font-semibold">Keterangan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
              <tr v-for="row in dist.outlet_statuses" :key="row.id">
                <td class="px-6 py-3">
                  <div class="font-semibold text-slate-800">{{ row.outlet?.name || '-' }}</div>
                  <div class="text-xs text-slate-400 font-mono">{{ row.outlet?.code }}</div>
                </td>
                <td class="px-6 py-3 text-center">
                  <span
                    class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                    :class="[STATUS_BADGES[row.status]?.bg || 'bg-slate-100', STATUS_BADGES[row.status]?.text || 'text-slate-500']"
                  >
                    <span class="w-1.5 h-1.5 rounded-full" :class="STATUS_BADGES[row.status]?.dot || 'bg-slate-400'" />
                    {{ row.status }}
                  </span>
                </td>
                <td class="px-6 py-3 text-xs text-slate-500">{{ row.applied_at ? new Date(row.applied_at).toLocaleString('id-ID') : '-' }}</td>
                <td class="px-6 py-3 text-xs" :class="row.error_message ? 'text-red-600' : 'text-slate-400'">
                  {{ row.error_message || 'OK' }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </main>

    <!-- Modal Publish -->
    <AppModal
      v-model="showModal"
      title="Publish Konfigurasi"
      subtitle="Pilih jenis konfigurasi, kelompok outlet target, lalu publish."
      max-width="md"
      :saving="submitting"
      submit-label="Publish"
      @submit="submitPublish"
    >
      <div v-if="errorMessage" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        {{ errorMessage }}
      </div>

      <div>
        <label class="form-label">Jenis Konfigurasi *</label>
        <FormSelect v-model="form.config_type" :options="configTypeOptions" />
      </div>

      <div>
        <label class="form-label">Kelompok Outlet Target *</label>
        <FormSelect
          v-model="form.outlet_group_id"
          :options="outletGroupSelectOptions"
          placeholder="Pilih kelompok..."
          required
        />
      </div>

      <!-- Payload TAX_SERVICE -->
      <template v-if="form.config_type === 'TAX_SERVICE'">
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="form-label">Tarif Pajak (%)</label>
            <input v-model.number="form.tax_rate" type="number" step="0.5" min="0" max="100" class="input-field" />
          </div>
          <div>
            <label class="form-label">Service Charge (%)</label>
            <input v-model.number="form.service_charge_rate" type="number" step="0.5" min="0" max="100" class="input-field" />
          </div>
        </div>
      </template>

      <!-- Payload CATALOG -->
      <template v-else>
        <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3">
          <input v-model="form.reset_custom_price" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500" />
          <div>
            <div class="text-sm font-semibold text-slate-800">Reset harga kustom ke harga master</div>
            <div class="text-xs text-slate-500">Semua custom_price di outlet target dikosongkan.</div>
          </div>
        </label>
      </template>

      <div>
        <label class="form-label">Catatan (opsional)</label>
        <textarea v-model="form.notes" rows="2" class="input-field resize-none"></textarea>
      </div>
    </AppModal>
  </div>
</template>
