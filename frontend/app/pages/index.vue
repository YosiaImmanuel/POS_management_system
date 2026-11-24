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

const formatTime = (iso: string | null) => {
  if (!iso) return '—'
  return new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' }).format(new Date(iso))
}

const freshnessStyle = computed(() => {
  const freshness = summary.value?.freshness
  if (!freshness) return 'bg-slate-100 text-slate-600'
  if (freshness.is_delayed) return 'bg-amber-50 text-amber-700'
  if (!freshness.has_transaction_today) return 'bg-slate-100 text-slate-600'
  return 'bg-emerald-50 text-emerald-700'
})

const freshnessDot = computed(() => {
  const freshness = summary.value?.freshness
  if (!freshness) return 'bg-slate-400'
  if (freshness.is_delayed) return 'bg-amber-500'
  if (!freshness.has_transaction_today) return 'bg-slate-400'
  return 'bg-emerald-500'
})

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
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
      <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight">Dashboard</h1>

      <div v-if="summary" class="flex flex-wrap items-center gap-2 text-xs">
        <span
          class="inline-flex items-center gap-1.5 font-semibold px-2.5 py-1 rounded-full"
          :class="freshnessStyle"
        >
          <span class="w-1.5 h-1.5 rounded-full" :class="freshnessDot" />
          {{ summary.freshness.status_label }}
        </span>
        <span class="text-slate-400">
          Terakhir diperbarui {{ formatTime(summary.freshness.last_updated_at) }}
        </span>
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
          class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-xl hover:bg-blue-700 transition"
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
        <section v-if="summary.outlets.length > 1" class="mt-8">
          <div class="flex items-center justify-between mb-3">
            <div>
              <h2 class="text-lg font-bold text-slate-900">Status Operasional Outlet</h2>
              <p class="text-xs text-slate-500">
                Pantau outlet yang belum mengirim transaksi hari ini. Angka penjualan per outlet ada di Laporan Sales.
              </p>
            </div>
            <span class="text-xs font-semibold text-slate-500 shrink-0">{{ summary.outlets.length }} outlet</span>
          </div>

          <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden">
            <table class="w-full text-sm text-left">
              <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
                <tr>
                  <th class="px-5 py-3 font-semibold">Outlet</th>
                  <th class="px-5 py-3 font-semibold">Status</th>
                  <th class="px-5 py-3 font-semibold">Transaksi Terakhir</th>
                  <th class="px-5 py-3 font-semibold text-right">Hari Ini</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100">
                <tr v-for="outlet in summary.outlets" :key="outlet.id" class="hover:bg-slate-50/70">
                  <td class="px-5 py-3.5 font-semibold text-slate-900">{{ outlet.name }}</td>
                  <td class="px-5 py-3.5">
                    <span
                      class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold"
                      :class="outlet.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                    >
                      <span class="w-1.5 h-1.5 rounded-full" :class="outlet.is_active ? 'bg-emerald-500' : 'bg-slate-400'" />
                      {{ outlet.is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                  </td>
                  <td class="px-5 py-3.5 text-slate-600">{{ formatDateTime(outlet.last_transaction_at) }}</td>
                  <td class="px-5 py-3.5 text-right">
                    <span
                      class="text-[11px] font-bold px-2.5 py-1 rounded-full"
                      :class="outlet.has_transaction_today ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'"
                    >
                      {{ outlet.has_transaction_today ? 'Ada' : 'Belum ada' }}
                    </span>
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
