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
  <div class="min-h-screen bg-slate-100">
    <header class="bg-slate-900 text-white">
      <div class="max-w-5xl mx-auto px-6 py-4 flex items-center justify-between">
        <NuxtLink to="/admin/organizations" class="text-sm text-slate-300 hover:text-white transition">&larr; Struktur Organisasi</NuxtLink>
        <div class="text-sm font-bold">Distribusi Konfigurasi</div>
      </div>
    </header>

    <main class="max-w-5xl mx-auto px-6 py-8">
      <div class="flex items-center justify-between mb-2">
        <div>
          <h1 class="text-xl font-bold text-slate-900">Distribusi Konfigurasi Pusat (PRD-02)</h1>
          <p class="text-sm text-slate-500 mt-1">
            Publish konfigurasi pajak/service atau katalog ke kelompok outlet (BR-HQ-06). Status penerapan terlihat per outlet.
          </p>
        </div>
        <button
          v-if="canManage"
          class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm"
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
            <thead class="bg-slate-50 border-b border-slate-100 text-xs uppercase tracking-wide text-slate-500">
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
    <div
      v-if="showModal"
      class="fixed inset-0 bg-slate-900/60 flex items-center justify-center p-4 z-50 overflow-y-auto"
      @click.self="showModal = false"
    >
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-7 my-8">
        <h2 class="text-lg font-bold text-slate-900">Publish Konfigurasi</h2>
        <p class="text-sm text-slate-500 mt-1 mb-6">
          Pilih jenis konfigurasi, kelompok outlet target, lalu publish.
        </p>

        <div v-if="errorMessage" class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2.5">
          {{ errorMessage }}
        </div>

        <form class="space-y-4" @submit.prevent="submitPublish">
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Jenis Konfigurasi *</label>
            <select v-model="form.config_type" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
              <option value="TAX_SERVICE">Pajak & Service Charge</option>
              <option value="CATALOG">Katalog Produk & Harga</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Kelompok Outlet Target *</label>
            <select v-model="form.outlet_group_id" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
              <option value="" disabled>Pilih kelompok...</option>
              <option v-for="g in groups" :key="g.id" :value="g.id">
                {{ g.name }} ({{ g.outlets_count }} outlet)
              </option>
            </select>
          </div>

          <!-- Payload TAX_SERVICE -->
          <template v-if="form.config_type === 'TAX_SERVICE'">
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
          </template>

          <!-- Payload CATALOG -->
          <template v-else>
            <label class="flex items-center gap-3 p-3 bg-slate-50 rounded-lg border border-slate-200 cursor-pointer">
              <input v-model="form.reset_custom_price" type="checkbox" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500" />
              <div>
                <div class="text-sm font-semibold text-slate-800">Reset harga kustom ke harga master</div>
                <div class="text-xs text-slate-500">Semua custom_price di outlet target dikosongkan.</div>
              </div>
            </label>
          </template>

          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Catatan (opsional)</label>
            <textarea v-model="form.notes" rows="2" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
          </div>

          <div class="flex justify-end gap-3 pt-2">
            <button type="button" class="px-4 py-2.5 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition" @click="showModal = false">
              Batal
            </button>
            <button type="submit" :disabled="submitting || !form.outlet_group_id" class="px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50 rounded-lg transition">
              {{ submitting ? 'Mendistribusikan...' : 'Publish' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
