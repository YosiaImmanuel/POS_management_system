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

interface BatchMeta {
  within_days: number
  total_batches: number
  total_value: number
  expired_batches: number
  expired_value: number
  expiring_7_days: number
}

const batches = ref<Batch[]>([])
// Ringkasan dihitung backend: batch kedaluwarsa tidak ikut list (rentangnya
// ke depan), jadi UI tidak bisa menurunkannya sendiri.
const meta = ref<BatchMeta>({
  within_days: 30,
  total_batches: 0,
  total_value: 0,
  expired_batches: 0,
  expired_value: 0,
  expiring_7_days: 0,
})
const loading = ref(true)
const error = ref('')
const withinDays = ref<number>(30)

async function load() {
  loading.value = true
  try {
    const res = await $api(`/retail/batches?within_days=${withinDays.value}`)
    batches.value = res.data || []
    if (res.meta) meta.value = res.meta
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
  if (d < 0) return 'bg-rose-600 text-white'
  if (d <= 7) return 'bg-rose-100 text-rose-700'
  if (d <= 30) return 'bg-amber-100 text-amber-700'
  return 'bg-emerald-100 text-emerald-700'
}

function daysText(expiry: string | null): string {
  const d = daysLeft(expiry)
  if (d === null) return ''
  return d < 0 ? `kedaluwarsa ${Math.abs(d)}h lalu` : `${d}h lagi`
}

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v || 0)

onMounted(load)
</script>

<template>
  <div class="min-h-screen bg-white">
    <header class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 sm:pt-6 lg:pt-8 pb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Expiry Tracker</h1>
      <div class="flex items-center gap-2">
        <select v-model.number="withinDays" class="border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold bg-white" @change="load">
          <!-- 0 = tanpa batas waktu; backend melewati filter tanggal. -->
          <option :value="0">Semua batch</option>
          <option :value="7">≤ 7 hari</option>
          <option :value="30">≤ 30 hari</option>
          <option :value="60">≤ 60 hari</option>
          <option :value="90">≤ 90 hari</option>
        </select>
        <button class="px-4 py-2 bg-slate-800 text-white text-xs font-bold rounded-xl hover:bg-slate-700 cursor-pointer" @click="load">Muat ulang</button>
      </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-4 sm:pb-6 lg:pb-8 space-y-4">
      <div v-if="error" class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-sm">{{ error }}</div>

      <div class="grid grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 shadow-sm">
          <span class="text-xs text-slate-500 block">Batch Dalam Rentang</span>
          <span class="text-2xl font-black text-slate-900">{{ meta.total_batches }}</span>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm">
          <span class="text-xs text-slate-500 block">Nilai Stok Dalam Rentang</span>
          <span class="text-2xl font-black text-amber-600">{{ formatCurrency(meta.total_value) }}</span>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm">
          <span class="text-xs text-slate-500 block">Sudah Kedaluwarsa</span>
          <span class="text-2xl font-black" :class="meta.expired_batches > 0 ? 'text-rose-600' : 'text-slate-400'">
            {{ meta.expired_batches }}
          </span>
          <span v-if="meta.expired_value > 0" class="block text-[11px] text-rose-500 font-semibold">
            {{ formatCurrency(meta.expired_value) }}
          </span>
        </div>
        <div class="bg-white rounded-2xl p-5 shadow-sm">
          <span class="text-xs text-slate-500 block">Segera Kedaluwarsa (≤ 7 hari)</span>
          <span class="text-2xl font-black text-amber-600">{{ meta.expiring_7_days }}</span>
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
              <td colspan="6" class="px-4 py-10 text-center text-slate-400">
                {{ withinDays > 0 ? 'Tidak ada batch dalam rentang waktu ini.' : 'Belum ada batch berstok.' }}
              </td>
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
                  <template v-if="daysLeft(b.expiry_date) !== null">({{ daysText(b.expiry_date) }})</template>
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
