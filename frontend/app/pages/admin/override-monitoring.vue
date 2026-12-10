<script setup lang="ts">
const { token, apiBase, can } = useAuth()

interface Override {
  id: number
  config_key: string
  central_value: string | null
  override_value: string | null
  status: string
  created_at: string
  outlet?: { id: number; name: string; code: string } | null
  overridden_by_user?: { id: number; name: string; email: string } | null
}

const overrides = ref<Override[]>([])
const loading = ref(true)
const errorMessage = ref('')
const successMessage = ref('')
const revertingId = ref<number | null>(null)

const KEY_LABELS: Record<string, string> = {
  tax_rate: 'Tarif Pajak',
  service_charge_rate: 'Service Charge',
  operating_hours: 'Jam Operasional',
  custom_price: 'Harga Kustom Produk',
}

const canManage = computed(() => can('override:manage'))

const fetchOverrides = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await $fetch<{ success: boolean; data: Override[] }>(`${apiBase}/overrides/active`, {
      headers: { Authorization: `Bearer ${token.value}` },
    })
    overrides.value = res.data
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal memuat daftar override aktif.'
  } finally {
    loading.value = false
  }
}

const revertOverride = async (ovr: Override) => {
  if (!confirm(`Kembalikan override "${KEY_LABELS[ovr.config_key] || ovr.config_key}" di outlet ${ovr.outlet?.name || '-'} ke standar pusat?`)) return
  revertingId.value = ovr.id
  errorMessage.value = ''
  successMessage.value = ''
  try {
    const res = await $fetch<{ message?: string }>(`${apiBase}/overrides/${ovr.id}/revert`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${token.value}` },
    })
    successMessage.value = res.message || 'Override berhasil dikembalikan.'
    setTimeout(() => { successMessage.value = '' }, 3000)
    await fetchOverrides()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal me-revert override.'
  } finally {
    revertingId.value = null
  }
}

onMounted(() => {
  fetchOverrides()
})
</script>

<template>
  <div class="min-h-screen bg-white">
    <main class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8">
      <div class="mb-6">
        <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Monitoring Override Aktif</h1>
      </div>

      <div v-if="errorMessage" class="mt-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-4 py-3">
        {{ errorMessage }}
      </div>
      <div v-if="successMessage" class="mt-4 text-sm text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg px-4 py-3">
        {{ successMessage }}
      </div>

      <div class="mt-6 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-400">Memuat override aktif...</div>
        <div v-else-if="overrides.length === 0" class="px-6 py-12 text-center text-sm text-slate-400">
          Tidak ada override aktif. Semua konfigurasi mengikuti standar pusat.
        </div>
        <table v-else class="w-full text-sm text-left">
          <thead class="bg-slate-50 border-b border-slate-200 text-xs tracking-wide text-slate-500">
            <tr>
              <th class="px-6 py-3.5 font-semibold">Outlet</th>
              <th class="px-6 py-3.5 font-semibold">Konfigurasi</th>
              <th class="px-6 py-3.5 font-semibold">Nilai Pusat</th>
              <th class="px-6 py-3.5 font-semibold">Nilai Override</th>
              <th class="px-6 py-3.5 font-semibold">Pelaku</th>
              <th class="px-6 py-3.5 font-semibold">Waktu</th>
              <th class="px-6 py-3.5 font-semibold text-right" v-if="canManage">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="ovr in overrides" :key="ovr.id" class="hover:bg-slate-50/70">
              <td class="px-6 py-4">
                <div class="font-semibold text-slate-900">{{ ovr.outlet?.name || '-' }}</div>
                <div class="text-xs text-slate-500 font-mono">{{ ovr.outlet?.code }}</div>
              </td>
              <td class="px-6 py-4 font-semibold text-slate-900">
                {{ KEY_LABELS[ovr.config_key] || ovr.config_key }}
              </td>
              <td class="px-6 py-4 text-slate-600">{{ ovr.central_value ?? '-' }}</td>
              <td class="px-6 py-4">
                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 font-mono text-xs font-bold">
                  {{ ovr.override_value ?? '-' }}
                </span>
              </td>
              <td class="px-6 py-4 text-xs text-slate-600">
                {{ ovr.overridden_by_user?.name || '-' }}
              </td>
              <td class="px-6 py-4 text-xs text-slate-500">
                {{ new Date(ovr.created_at).toLocaleString('id-ID') }}
              </td>
              <td v-if="canManage" class="px-6 py-4 text-right">
                <TableActions>
                  <button
                    type="button"
                    :disabled="revertingId === ovr.id"
                    class="w-full px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 transition disabled:opacity-50"
                    @click="revertOverride(ovr)"
                  >
                    {{ revertingId === ovr.id ? 'Memproses...' : 'Revert' }}
                  </button>
                </TableActions>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </main>
  </div>
</template>
