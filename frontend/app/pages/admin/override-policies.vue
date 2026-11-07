<script setup lang="ts">
const { token, apiBase, can } = useAuth()

interface Policy {
  config_key: string
  is_allowed: boolean
  updated_at: string | null
}

const policies = ref<Policy[]>([])
const loading = ref(true)
const errorMessage = ref('')
const successMessage = ref('')
const savingKey = ref<string | null>(null)

const KEY_LABELS: Record<string, { label: string; desc: string }> = {
  tax_rate: { label: 'Tarif Pajak (tax_rate)', desc: 'Outlet boleh mengubah persentase pajak sendiri.' },
  service_charge_rate: { label: 'Service Charge (service_charge_rate)', desc: 'Outlet boleh mengubah persentase service charge.' },
  operating_hours: { label: 'Jam Operasional (operating_hours)', desc: 'Outlet boleh menyesuaikan jam buka/tutup.' },
  custom_price: { label: 'Harga Kustom Produk (custom_price)', desc: 'Outlet boleh memberi harga khusus per produk (price override).' },
}

const canManage = computed(() => can('override:manage'))

const fetchPolicies = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await $fetch<{ success: boolean; data: Policy[] }>(`${apiBase}/override-policies`, {
      headers: { Authorization: `Bearer ${token.value}` },
    })
    policies.value = res.data
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal memuat kebijakan override.'
  } finally {
    loading.value = false
  }
}

const togglePolicy = async (policy: Policy) => {
  if (!canManage.value) return
  savingKey.value = policy.config_key
  errorMessage.value = ''
  successMessage.value = ''
  try {
    const res = await $fetch<{ message?: string }>(`${apiBase}/override-policies`, {
      method: 'PUT',
      headers: { Authorization: `Bearer ${token.value}` },
      body: { config_key: policy.config_key, is_allowed: !policy.is_allowed },
    })
    policy.is_allowed = !policy.is_allowed
    successMessage.value = res.message || 'Kebijakan diperbarui.'
    setTimeout(() => { successMessage.value = '' }, 3000)
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal memperbarui kebijakan.'
  } finally {
    savingKey.value = null
  }
}

onMounted(() => {
  fetchPolicies()
})
</script>

<template>
  <div class="min-h-screen bg-slate-100">
    <header class="bg-slate-900 text-white">
      <div class="max-w-4xl mx-auto px-6 py-4 flex items-center justify-between">
        <NuxtLink :to="can('org:view') ? '/admin/organizations' : '/'" class="text-sm text-slate-300 hover:text-white transition">
          &larr; {{ can('org:view') ? 'Struktur Organisasi' : 'Dashboard' }}
        </NuxtLink>
        <div class="text-sm font-bold">Kebijakan Override</div>
      </div>
    </header>

    <main class="max-w-4xl mx-auto px-6 py-8">
      <div class="mb-2">
        <h1 class="text-xl font-bold text-slate-900">Kebijakan Override Outlet (PRD-02 BR-HQ-07)</h1>
        <p class="text-sm text-slate-500 mt-1">
          HQ menentukan area konfigurasi mana yang boleh di-override oleh outlet. Default: semua kunci terkunci (tidak diizinkan).
        </p>
      </div>

      <div v-if="errorMessage" class="mt-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-4 py-3">
        {{ errorMessage }}
      </div>
      <div v-if="successMessage" class="mt-4 text-sm text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg px-4 py-3">
        {{ successMessage }}
      </div>

      <div class="mt-6 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-400">Memuat kebijakan...</div>
        <table v-else class="w-full text-sm text-left">
          <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
            <tr>
              <th class="px-6 py-3.5 font-semibold">Konfigurasi</th>
              <th class="px-6 py-3.5 font-semibold text-center">Diizinkan Override</th>
              <th class="px-6 py-3.5 font-semibold text-center" v-if="canManage">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="policy in policies" :key="policy.config_key" class="hover:bg-slate-50/70">
              <td class="px-6 py-4">
                <div class="font-semibold text-slate-900">{{ KEY_LABELS[policy.config_key]?.label || policy.config_key }}</div>
                <div class="text-xs text-slate-500">{{ KEY_LABELS[policy.config_key]?.desc }}</div>
                <div v-if="policy.updated_at" class="text-[11px] text-slate-400 mt-1">Diperbarui {{ new Date(policy.updated_at).toLocaleString('id-ID') }}</div>
              </td>
              <td class="px-6 py-4 text-center">
                <span
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold"
                  :class="policy.is_allowed ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="policy.is_allowed ? 'bg-emerald-500' : 'bg-slate-400'" />
                  {{ policy.is_allowed ? 'Diizinkan' : 'Terlarang' }}
                </span>
              </td>
              <td v-if="canManage" class="px-6 py-4 text-center">
                <button
                  :disabled="savingKey === policy.config_key"
                  class="text-xs font-semibold px-3 py-1.5 rounded-md transition disabled:opacity-50"
                  :class="policy.is_allowed ? 'bg-red-50 text-red-600 hover:bg-red-100' : 'bg-emerald-50 text-emerald-600 hover:bg-emerald-100'"
                  @click="togglePolicy(policy)"
                >
                  {{ savingKey === policy.config_key ? 'Menyimpan...' : (policy.is_allowed ? 'Blokir' : 'Izinkan') }}
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <p class="mt-4 text-xs text-slate-400">
        Saat override diizinkan, perubahan outlet pada konfigurasi tersebut tercatat sebagai override aktif dan dapat dipantau / di-revert di halaman Monitoring Override.
      </p>
    </main>
  </div>
</template>
