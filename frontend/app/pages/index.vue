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

const formatDate = (iso: string) => {
  const [y, m, d] = iso.split('-').map(Number)
  return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(
    new Date(y, m - 1, d),
  )
}

const periodLabel = computed(() => `${formatDate(filters.value.start_date)} – ${formatDate(filters.value.end_date)}`)

const applyFilter = () => {
  closePanels()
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

// Pencarian (nama outlet) dan filter status tabel outlet
const outletSearch = ref('')
const outletFilter = ref('')

const statusOptions = [
  { value: '', label: 'Semua Status' },
  { value: 'true', label: 'Aktif' },
  { value: 'false', label: 'Nonaktif' },
]

const outletRows = computed(() => {
  const keyword = outletSearch.value.trim().toLowerCase()
  return (summary.value?.outlets ?? []).filter((o) => {
    if (!o.name.toLowerCase().includes(keyword)) return false
    if (outletFilter.value === 'true') return o.is_active
    if (outletFilter.value === 'false') return !o.is_active
    return true
  })
})

// Panel dropdown filter: satu panel terbuka dalam satu waktu.
const openPanel = ref<'period' | 'status' | null>(null)
const togglePanel = (panel: 'period' | 'status') => {
  openPanel.value = openPanel.value === panel ? null : panel
}
const closePanels = () => {
  openPanel.value = null
}
const statusLabel = computed(
  () => statusOptions.find((opt) => opt.value === outletFilter.value)?.label ?? 'Semua Status',
)
const selectStatus = (value: string) => {
  outletFilter.value = value
  closePanels()
}

onMounted(async () => {
  document.addEventListener('click', closePanels)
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

onBeforeUnmount(() => {
  document.removeEventListener('click', closePanels)
})
</script>

<template>
  <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
      <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Dashboard</h1>

      <!-- Filter periode (FR-RPT-12) -->
      <div v-if="canView" class="flex flex-wrap items-center gap-2">
        <div class="relative" @click.stop>
          <button
            type="button"
            class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-medium text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition"
            @click="togglePanel('period')"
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
            v-if="openPanel === 'period'"
            class="absolute right-0 mt-2 w-64 bg-white border border-slate-200 rounded-xl shadow-lg p-3 space-y-3 z-30"
          >
            <div>
              <label for="start_date" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Dari</label>
              <input
                id="start_date"
                v-model="filters.start_date"
                type="date"
                class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-400"
              />
            </div>
            <div>
              <label for="end_date" class="block text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Sampai</label>
              <input
                id="end_date"
                v-model="filters.end_date"
                type="date"
                class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-400"
              />
            </div>
          </div>
        </div>

        <button
          type="button"
          class="px-4 py-2 bg-teal-600 text-white text-sm font-semibold rounded-lg hover:bg-teal-700 transition"
          @click="applyFilter"
        >
          Terapkan
        </button>
        <button
          type="button"
          class="px-4 py-2 text-sm font-semibold text-slate-600 bg-slate-100 rounded-lg hover:bg-slate-200 transition"
          @click="resetFilter"
        >
          Reset
        </button>
      </div>
    </div>

    <!-- Dashboard hanya untuk pemegang akses laporan. -->
    <div
      v-if="!loading && !canView"
      class="bg-slate-50 border border-slate-200 rounded-2xl p-6 text-sm text-slate-600"
    >
      Dashboard hanya tersedia untuk role dengan akses laporan (report:view_sales).
    </div>

    <template v-else-if="canView">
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
            variant="plain"
            subtitle="Setelah diskon, sebelum pajak"
          />
          <MetricCard
            title="Total Transaksi"
            :value="summary.metrics.total_orders"
            :is-currency="false"
            variant="plain"
            subtitle="Pesanan selesai pada periode"
          />
          <MetricCard
            title="Total Pelanggan"
            :value="summary.metrics.total_customers"
            :is-currency="false"
            variant="plain"
            subtitle="Pelanggan unik periode ini"
          />
          <MetricCard
            v-if="summary.can_view_financial"
            title="Laba Kotor"
            :value="summary.metrics.gross_profit ?? 0"
            variant="plain"
            :badge="`${summary.metrics.gross_margin_percent ?? 0}%`"
            badge-type="positive"
            subtitle="Setelah potongan HPP"
          />
          <MetricCard
            v-else
            title="Total Outlet"
            :value="summary.metrics.active_outlets"
            :is-currency="false"
            variant="plain"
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
        <section v-if="summary.outlets.length > 1" class="mt-8 bg-white rounded-2xl shadow-sm border border-slate-100">
          <!-- Header card: judul di kiri, pencarian + filter di kanan -->
          <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 px-6 py-4">
          <div>
            <h2 class="text-xl font-semibold text-slate-900 tracking-tight">Status Operasional Outlet</h2>
            <p class="text-xs text-slate-500 mt-0.5">
              {{ summary.outlets.length }} outlet. Angka penjualan per outlet ada di Laporan Sales.
            </p>
          </div>

            <div class="flex flex-wrap items-center gap-2">
            <div class="relative w-full sm:w-64">
              <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
              </svg>
              <input
                v-model="outletSearch"
                type="search"
                placeholder="Cari nama outlet..."
                aria-label="Cari outlet"
                class="w-full pl-9 pr-3 py-2 text-sm text-slate-700 bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-400"
              />
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <div class="relative" @click.stop>
                <button
                  type="button"
                  class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition"
                  @click="togglePanel('status')"
                >
                  <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M12 21a9 9 0 100-18 9 9 0 000 18z" />
                  </svg>
                  {{ statusLabel }}
                  <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                  </svg>
                </button>

                <div
                  v-if="openPanel === 'status'"
                  class="absolute right-0 mt-2 w-44 bg-white border border-slate-200 rounded-xl shadow-lg py-1 z-30"
                >
                  <button
                    v-for="opt in statusOptions"
                    :key="opt.value"
                    type="button"
                    class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
                    :class="outletFilter === opt.value ? 'text-teal-700 font-semibold' : 'text-slate-600'"
                    @click="selectStatus(opt.value)"
                  >
                    {{ opt.label }}
                    <svg v-if="outletFilter === opt.value" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                  </button>
                </div>
              </div>
            </div>
            </div>
          </div>

          <!-- Table -->
          <div class="overflow-x-auto border-t border-slate-100 rounded-b-2xl">
            <table class="w-full min-w-[640px]">
              <thead class="bg-slate-50 border-b border-slate-100">
                <tr>
                  <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Outlet</th>
                  <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Transaksi Terakhir</th>
                  <th class="text-center px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Hari Ini</th>
                  <th class="text-center px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-50">
                <tr v-for="outlet in outletRows" :key="outlet.id" class="hover:bg-slate-50 transition-colors">
                  <td class="px-6 py-4">
                    <div class="flex items-center gap-3">
                      <div class="w-10 h-10 bg-slate-100 rounded-lg flex items-center justify-center flex-shrink-0 text-sm font-semibold text-slate-500" aria-hidden="true">
                        {{ outlet.name.charAt(0).toUpperCase() }}
                      </div>
                      <div class="font-medium text-slate-900">{{ outlet.name }}</div>
                    </div>
                  </td>
                  <td class="px-6 py-4 text-sm text-slate-600">{{ formatDateTime(outlet.last_transaction_at) }}</td>
                  <td class="px-6 py-4 text-center">
                    <span
                      class="text-xs px-2 py-1 rounded-full font-medium whitespace-nowrap"
                      :class="outlet.has_transaction_today ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700'"
                    >
                      {{ outlet.has_transaction_today ? 'Ada' : 'Belum ada' }}
                    </span>
                  </td>
                  <td class="px-6 py-4 text-center">
                    <span
                      class="text-xs px-2 py-1 rounded-full font-medium"
                      :class="outlet.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
                    >
                      {{ outlet.is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                  </td>
                </tr>
                <tr v-if="outletRows.length === 0">
                  <td colspan="4" class="px-6 py-12 text-center text-slate-400">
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