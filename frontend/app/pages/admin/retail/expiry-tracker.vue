<script setup lang="ts">
definePageMeta({ layout: 'default' })

const { $api } = useNuxtApp()
useHead({ title: 'Expiry Tracker - Retail' })

interface Batch {
  id: number; batch_number: string; expiry_date: string | null; quantity: number
  cost_per_unit: number
  product: { name: string; sku: string } | null
  warehouse: { name: string } | null
}

const batches = ref<Batch[]>([])
const loading = ref(true)
const error = ref('')
const withinDays = ref<number>(30)

async function load() {
  loading.value = true
  try {
    const res = await $api(`/retail/batches?within_days=${withinDays.value}`)
    batches.value = res.data || []
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal memuat data batch.'
  } finally {
    loading.value = false
  }
}

function daysLeft(expiry: string | null): number | null {
  if (!expiry) return null
  return Math.ceil((new Date(expiry).getTime() - Date.now()) / 86400000)
}

function expiryClass(expiry: string | null): string {
  const d = daysLeft(expiry)
  if (d === null) return 'bg-slate-100 text-slate-500'
  if (d <= 7) return 'bg-rose-100 text-rose-700'
  if (d <= 30) return 'bg-amber-100 text-amber-700'
  return 'bg-emerald-100 text-emerald-700'
}

const totalAtRiskValue = computed(() =>
  batches.value.reduce((sum, b) => sum + Number(b.quantity) * Number(b.cost_per_unit), 0)
)

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v || 0)

onMounted(load)
</script>

<template>
  <div class="min-h-screen bg-slate-100">
    <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between gap-4">
      <div>
        <h1 class="text-lg font-black text-slate-900">Expiry Tracker</h1>
        <p class="text-xs text-slate-500">Monitoring batch produk mendekati masa kadaluarsa</p>
      </div>
      <div class="flex items-center gap-2">
        <select v-model.number="withinDays" class="border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold bg-white" @change="load">
          <option :value="7">≤ 7 hari</option>
          <option :value="30">≤ 30 hari</option>
          <option :value="60">≤ 60 hari</option>
          <option :value="90">≤ 90 hari</option>
        </select>
        <button class="px-4 py-2 bg-slate-800 text-white text-xs font-bold rounded-xl hover:bg-slate-700 cursor-pointer" @click="load">Muat ulang</button>
      </div>
    </header>

    <main class="p-6 space-y-4">
      <div v-if="error" class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-sm">{{ error }}</div>

      <div class="grid grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl p-5 shadow-sm">
          <span class="text-xs text-slate-500 block">Batch Berisiko</span>
          <span class="text-2xl font-black text-slate-900">{{ batches.length }}</span>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm">
          <span class="text-xs text-slate-500 block">Nilai Stok Berisiko</span>
          <span class="text-2xl font-black text-amber-600">{{ formatCurrency(totalAtRiskValue) }}</span>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm">
          <span class="text-xs text-slate-500 block">Segera Kadaluarsa (≤ 7 hari)</span>
          <span class="text-2xl font-black text-rose-600">{{ batches.filter((b) => (daysLeft(b.expiry_date) ?? 999) <= 7).length }}</span>
        </div>
      </div>

      <div v-if="loading" class="py-10 text-center text-sm text-slate-400">Memuat batch...</div>

      <div v-else class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <table class="w-full text-sm">
          <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
            <tr>
              <th class="px-4 py-3 text-left">Produk</th>
              <th class="px-4 py-3 text-left">Batch</th>
              <th class="px-4 py-3 text-left">Gudang</th>
              <th class="px-4 py-3 text-center">Qty</th>
              <th class="px-4 py-3 text-center">Expiry</th>
              <th class="px-4 py-3 text-right">Nilai</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-if="!batches.length">
              <td colspan="6" class="px-4 py-10 text-center text-slate-400">Tidak ada batch dalam rentang waktu ini. 🎉</td>
            </tr>
            <tr v-for="b in batches" :key="b.id" class="hover:bg-slate-50">
              <td class="px-4 py-3 font-bold text-slate-900">
                {{ b.product?.name }}
                <div class="text-[11px] text-slate-400 font-normal">{{ b.product?.sku }}</div>
              </td>
              <td class="px-4 py-3 font-mono text-slate-600">{{ b.batch_number }}</td>
              <td class="px-4 py-3 text-slate-600">{{ b.warehouse?.name }}</td>
              <td class="px-4 py-3 text-center text-slate-700">{{ b.quantity }}</td>
              <td class="px-4 py-3 text-center">
                <span class="text-[11px] font-bold px-2 py-1 rounded-full" :class="expiryClass(b.expiry_date)">
                  {{ b.expiry_date ?? '—' }}
                  <template v-if="daysLeft(b.expiry_date) !== null">({{ daysLeft(b.expiry_date) }}h)</template>
                </span>
              </td>
              <td class="px-4 py-3 text-right font-bold text-slate-700">{{ formatCurrency(Number(b.quantity) * Number(b.cost_per_unit)) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </main>
  </div>
</template>
