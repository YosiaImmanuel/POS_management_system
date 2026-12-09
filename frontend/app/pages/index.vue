<script setup lang="ts">
import MetricCard from '~/components/reports/MetricCard.vue'

const { user, fetchMe, can, apiBase, token } = useAuth()

interface DashboardOutlet {
  id: number
  name: string
  is_active: boolean
  last_transaction_at: string | null
  has_transaction_today: boolean
}

interface DashboardSummary {
  can_view_financial: boolean
  period: { start_date: string; end_date: string }
  metrics: {
    total_orders: number
    net_sales: number
    gross_profit: number | null
    gross_margin_percent: number | null
    total_customers: number
    active_outlets: number
  }
  outlets: DashboardOutlet[]
  freshness: {
    last_transaction_at: string | null
    last_updated_at: string
    has_transaction_today: boolean
    is_delayed: boolean
    status_label: string
  }
}

const summary = ref<DashboardSummary | null>(null)
const loading = ref(true)
const errorMessage = ref('')

const canView = computed(() => can('report:view_sales'))

const toLocalDate = (date: Date) =>
  `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`

const monthToDate = () => {
  const now = new Date()
  return {
    start_date: toLocalDate(new Date(now.getFullYear(), now.getMonth(), 1)),
    end_date: toLocalDate(now),
  }
}

const filters = ref(monthToDate())

const presets = [
  { label: 'Hari Ini', days: 1 },
  { label: '7 Hari', days: 7 },
  { label: '30 Hari', days: 30 },
]

const applyPreset = (days: number) => {
  const end = new Date()
  const start = new Date()
  start.setDate(end.getDate() - (days - 1))
  filters.value = { start_date: toLocalDate(start), end_date: toLocalDate(end) }
  fetchSummary()
}

const resetFilter = () => {
  filters.value = monthToDate()
  fetchSummary()
}

const fetchSummary = async () => {
  if (!canView.value) return
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await $fetch<{ success: boolean; data: DashboardSummary }>(
      `${apiBase}/reports/dashboard-summary`,
      {
        headers: { Authorization: `Bearer ${token.value}` },
        query: filters.value,
      },
    )
    summary.value = res.data
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Dashboard tidak dapat dimuat. Silakan coba lagi.'
  } finally {
    loading.value = false
  }
}

const formatDateTime = (iso: string | null) => {
  if (!iso) return 'Belum ada transaksi'
  return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(iso))
}

// Pencarian, filter, dan urutan tabel outlet
const outletSearch = ref('')
const outletFilter = ref('all')
const outletSort = ref('default')

const outletRows = computed(() => {
  const keyword = outletSearch.value.trim().toLowerCase()
  const result = (summary.value?.outlets ?? []).filter((o) => {
    if (!o.name.toLowerCase().includes(keyword)) return false
    if (outletFilter.value === 'active') return o.is_active
    if (outletFilter.value === 'inactive') return !o.is_active
    if (outletFilter.value === 'no_trx') return !o.has_transaction_today
    return true
  })

  const time = (iso: string | null) => (iso ? new Date(iso).getTime() : 0)
  if (outletSort.value === 'name') result.sort((a, b) => a.name.localeCompare(b.name, 'id'))
  if (outletSort.value === 'newest') result.sort((a, b) => time(b.last_transaction_at) - time(a.last_transaction_at))
  if (outletSort.value === 'oldest') result.sort((a, b) => time(a.last_transaction_at) - time(b.last_transaction_at))
  return result
})

const controlClass =
  'border border-slate-200 rounded-full bg-white text-sm text-slate-600 py-2 focus:outline-none focus:ring-2 focus:ring-blue-400'

onMounted(async () => {
  await fetchMe()
  if (!user.value) {
    navigateTo('/login')
    return
  }
  if (!canView.value) {
    loading.value = false
    return
  }
  await fetchSummary()
})
</script>

<template>
  <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">
    <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight mb-6">Dashboard</h1>

    <!-- Dashboard hanya untuk pemegang akses laporan. -->
    <div
      v-if="!loading && !canView"
      class="bg-slate-50 border border-slate-200 rounded-2xl p-6 text-sm text-slate-600"
    >
      Dashboard hanya tersedia untuk role dengan akses laporan (report:view_sales).
    </div>

    <template v-else-if="canView">
      <!-- Filter periode (FR-RPT-12) -->
      <div class="flex flex-wrap items-end gap-3 mb-6">
        <div>
          <label for="start_date" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Dari</label>
          <input
            id="start_date"
            v-model="filters.start_date"
            type="date"
            class="border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-400"
          />
        </div>
        <div>
          <label for="end_date" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Sampai</label>
          <input
            id="end_date"
            v-model="filters.end_date"
            type="date"
            class="border border-slate-200 rounded-xl px-3 py-2 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-400"
          />
        </div>
        <button
          type="button"
          class="px-4 py-2 bg-teal-600 text-white text-sm font-semibold rounded-xl hover:bg-teal-700 transition"
          @click="fetchSummary"
        >
          Terapkan
        </button>
        <button
          type="button"
          class="px-4 py-2 text-sm font-semibold text-slate-600 bg-slate-100 rounded-xl hover:bg-slate-200 transition"
          @click="resetFilter"
        >
          Reset
        </button>

        <div class="flex items-center gap-1 sm:ml-auto">
          <button
            v-for="preset in presets"
            :key="preset.label"
            type="button"
            class="px-3 py-1.5 text-xs font-semibold text-slate-600 rounded-lg hover:bg-slate-100 transition"
            @click="applyPreset(preset.days)"
          >
            {{ preset.label }}
          </button>
        </div>
      </div>

      <!-- Error state -->
      <div
        v-if="errorMessage"
        class="mb-6 text-sm text-rose-700 bg-rose-50 border border-rose-200 rounded-xl px-4 py-3 flex items-center justify-between gap-3"
      >
        <span>{{ errorMessage }}</span>
        <button type="button" class="font-semibold underline" @click="fetchSummary">Coba lagi</button>
      </div>

      <!-- Loading state -->
      <div v-if="loading" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div v-for="i in 4" :key="i" class="h-32 rounded-2xl bg-slate-100 animate-pulse" />
      </div>

      <template v-else-if="summary">
        <!-- Summary metric (FR-RPT-02, FRD SC-RPT-01) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <MetricCard
            title="Penjualan Bersih"
            :value="summary.metrics.net_sales"
            icon="sales"
            color="blue"
            subtitle="Setelah diskon, sebelum pajak"
          />
          <MetricCard
            title="Total Transaksi"
            :value="summary.metrics.total_orders"
            :is-currency="false"
            icon="orders"
            color="indigo"
            subtitle="Pesanan selesai pada periode"
          />
          <MetricCard
            title="Total Pelanggan"
            :value="summary.metrics.total_customers"
            :is-currency="false"
            icon="customers"
            color="emerald"
            subtitle="Pelanggan unik periode ini"
          />
          <MetricCard
            v-if="summary.can_view_financial"
            title="Laba Kotor"
            :value="summary.metrics.gross_profit ?? 0"
            icon="profit"
            color="emerald"
            :badge="`${summary.metrics.gross_margin_percent ?? 0}%`"
            badge-type="positive"
            subtitle="Setelah potongan HPP"
          />
          <MetricCard
            v-else
            title="Total Outlet"
            :value="summary.metrics.active_outlets"
            :is-currency="false"
            icon="orders"
            color="amber"
            subtitle="Outlet dalam cakupan akses"
          />
        </div>

        <!-- Empty state -->
        <div
          v-if="summary.metrics.total_orders === 0"
          class="mt-6 text-sm text-slate-500 bg-slate-50 border border-slate-200 rounded-xl px-4 py-3"
        >
          Tidak ada data untuk filter yang dipilih.
        </div>

        <!-- Status operasional outlet (FR-RPT-02) -->
        <section
          v-if="summary.outlets.length > 1"
          class="mt-8 bg-white rounded-3xl border border-slate-200 px-4 sm:px-6 pt-5 pb-2"
        >
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 mb-4">
            <div>
              <h2 class="text-xl font-semibold text-slate-900">Status Operasional Outlet</h2>
              <p class="text-xs text-slate-500 mt-0.5">
                {{ summary.outlets.length }} outlet. Angka penjualan per outlet ada di Laporan Sales.
              </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <input
                v-model="outletSearch"
                type="search"
                placeholder="Cari outlet"
                aria-label="Cari outlet"
                class="w-full sm:w-48 px-4"
                :class="controlClass"
              />
              <select v-model="outletFilter" aria-label="Filter outlet" class="px-3" :class="controlClass">
                <option value="all">Semua outlet</option>
                <option value="active">Aktif</option>
                <option value="inactive">Nonaktif</option>
                <option value="no_trx">Belum ada transaksi hari ini</option>
              </select>
              <select v-model="outletSort" aria-label="Urutkan outlet" class="px-3" :class="controlClass">
                <option value="default">Urutkan</option>
                <option value="name">Nama A–Z</option>
                <option value="newest">Transaksi terbaru</option>
                <option value="oldest">Transaksi terlama</option>
              </select>
            </div>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full min-w-[560px] text-sm text-left">
              <thead class="text-xs text-slate-500">
                <tr>
                  <th class="py-2 pr-4 font-medium">Outlet</th>
                  <th class="py-2 pr-4 font-medium">Status</th>
                  <th class="py-2 pr-4 font-medium">Transaksi Terakhir</th>
                  <th class="py-2 font-medium">Hari Ini</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="outlet in outletRows"
                  :key="outlet.id"
                  class="border-t border-slate-100 first:border-t-0 hover:bg-slate-50/70"
                >
                  <td class="py-3.5 pr-4 font-medium text-slate-900">{{ outlet.name }}</td>
                  <td class="py-3.5 pr-4">
                    <span
                      class="inline-block px-3 py-1 rounded-full text-xs font-semibold"
                      :class="outlet.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                    >
                      {{ outlet.is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                  </td>
                  <td class="py-3.5 pr-4 text-slate-600">{{ formatDateTime(outlet.last_transaction_at) }}</td>
                  <td class="py-3.5">
                    <span
                      class="inline-block px-3 py-1 rounded-full text-xs font-semibold"
                      :class="outlet.has_transaction_today ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                    >
                      {{ outlet.has_transaction_today ? 'Ada' : 'Belum ada' }}
                    </span>
                  </td>
                </tr>
                <tr v-if="outletRows.length === 0">
                  <td colspan="4" class="py-6 text-center text-slate-500">
                    Tidak ada outlet yang cocok. Ubah pencarian atau filter.
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <div
          v-else-if="summary.outlets.length === 0"
          class="mt-6 text-sm text-slate-500 bg-slate-50 border border-slate-200 rounded-xl px-4 py-3"
        >
          Tidak ada outlet dalam cakupan akses Anda.
        </div>
      </template>
    </template>
  </div>
</template>