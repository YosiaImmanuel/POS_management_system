<script setup lang="ts">
import MetricCard from '~/components/reports/MetricCard.vue'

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
const openFilter = ref(false)

const periodOptions = [
  { value: 0, label: 'Semua batch' },
  { value: 7, label: '≤ 7 hari' },
  { value: 30, label: '≤ 30 hari' },
  { value: 60, label: '≤ 60 hari' },
  { value: 90, label: '≤ 90 hari' },
]

const periodLabel = computed(
  () => periodOptions.find((opt) => opt.value === withinDays.value)?.label ?? '≤ 30 hari',
)

function selectPeriod(value: number) {
  withinDays.value = value
  openFilter.value = false
  load()
}

function closePanels() {
  openFilter.value = false
}

async function load() {
  loading.value = true
  error.value = ''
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

function formatDate(iso: string | null): string {
  if (!iso) return '—'
  const date = new Date(iso)
  if (isNaN(date.getTime())) return iso
  return new Intl.DateTimeFormat('id-ID', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
  }).format(date)
}

onMounted(() => {
  document.addEventListener('click', closePanels)
  load()
})

onBeforeUnmount(() => {
  document.removeEventListener('click', closePanels)
})
</script>

<template>
  <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">
    <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight mb-4">Expiry Tracker</h1>

    <!-- Toolbar: filter di kiri, aksi di kanan (di luar border tabel) -->
    <div class="flex flex-col lg:flex-row lg:items-center gap-3 mb-5">
      <div class="flex flex-wrap items-center gap-2">
        <div class="relative" @click.stop>
          <button
            type="button"
            class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition"
            @click="openFilter = !openFilter"
          >
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <span>{{ periodLabel }}</span>
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
            </svg>
          </button>

          <div
            v-if="openFilter"
            class="absolute left-0 mt-2 w-48 bg-white border border-slate-200 rounded-xl shadow-lg py-1 z-30"
          >
            <button
              v-for="opt in periodOptions"
              :key="opt.value"
              type="button"
              class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
              :class="withinDays === opt.value ? 'text-teal-700 font-semibold' : 'text-slate-600'"
              @click="selectPeriod(opt.value)"
            >
              {{ opt.label }}
              <svg v-if="withinDays === opt.value" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
            </button>
          </div>
        </div>
      </div>

      <div class="flex items-center gap-2 w-full lg:w-auto lg:ml-auto">
        <button
          type="button"
          class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold rounded-lg shadow-sm transition"
          @click="load"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-14.357-2m14.357 2H15" />
          </svg>
          Muat ulang
        </button>
      </div>
    </div>

    <div
      v-if="error"
      class="mb-5 text-sm text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-4 py-3 flex items-center justify-between gap-3"
    >
      <span>{{ error }}</span>
      <button type="button" class="font-semibold underline" @click="load">Coba lagi</button>
    </div>

    <!-- Summary metric -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
      <MetricCard
        title="Batch Dalam Rentang"
        :value="meta.total_batches"
        :is-currency="false"
        variant="plain"
        subtitle="Batch berstok pada rentang filter"
      />
      <MetricCard
        title="Nilai Stok Dalam Rentang"
        :value="meta.total_value"
        variant="plain"
        subtitle="Nilai persediaan batch"
      />
      <MetricCard
        title="Sudah Kedaluwarsa"
        :value="meta.expired_batches"
        :is-currency="false"
        variant="plain"
        subtitle="Batch melewati tanggal expiry"
        :badge="meta.expired_value > 0 ? formatCurrency(meta.expired_value) : undefined"
        badge-type="negative"
      />
      <MetricCard
        title="Segera Kedaluwarsa (≤ 7 hari)"
        :value="meta.expiring_7_days"
        :is-currency="false"
        variant="plain"
        subtitle="Batch perlu tindak lanjut"
      />
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100">
      <div v-if="loading" class="flex items-center justify-center h-48">
        <div class="animate-spin w-8 h-8 border-4 border-teal-500 border-t-transparent rounded-full"></div>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full min-w-[720px]">
          <thead class="bg-slate-50 border-b border-slate-100">
            <tr>
              <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide rounded-tl-2xl">Produk</th>
              <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Batch</th>
              <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Gudang</th>
              <th class="text-center px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Qty</th>
              <th class="text-center px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Expiry</th>
              <th class="text-right px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide rounded-tr-2xl">Nilai</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-50">
            <tr v-for="b in batches" :key="b.id" class="hover:bg-slate-50 transition-colors">
              <td class="px-6 py-4">
                <div class="flex items-center gap-3">
                  <div class="w-10 h-10 bg-slate-100 rounded-lg flex items-center justify-center flex-shrink-0 text-sm font-semibold text-slate-500" aria-hidden="true">
                    {{ b.product?.name?.charAt(0)?.toUpperCase() ?? '?' }}
                  </div>
                  <div>
                    <div class="font-medium text-slate-900">{{ b.product?.name }}</div>
                    <div v-if="b.product?.sku" class="text-xs text-slate-400">{{ b.product.sku }}</div>
                  </div>
                </div>
              </td>
              <td class="px-6 py-4 text-sm text-slate-600 font-mono">{{ b.batch_number }}</td>
              <td class="px-6 py-4 text-sm text-slate-600">{{ b.warehouse?.name ?? '—' }}</td>
              <td class="px-6 py-4 text-center text-sm font-medium text-slate-700">{{ b.quantity }}</td>
              <td class="px-6 py-4 text-center">
                <span class="text-xs font-medium px-2 py-1 rounded-full whitespace-nowrap" :class="expiryClass(b.expiry_date)">
                  {{ formatDate(b.expiry_date) }}
                  <template v-if="daysLeft(b.expiry_date) !== null">({{ daysText(b.expiry_date) }})</template>
                </span>
              </td>
              <td class="px-6 py-4 text-right text-sm font-semibold text-slate-800">{{ formatCurrency(Number(b.quantity) * Number(b.cost_per_unit)) }}</td>
            </tr>
            <tr v-if="batches.length === 0">
              <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                <div class="text-4xl mb-2"><AppIcon name="box" class="w-5 h-5" /></div>
                <div>{{ withinDays > 0 ? 'Tidak ada batch dalam rentang waktu ini.' : 'Belum ada batch berstok.' }}</div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
