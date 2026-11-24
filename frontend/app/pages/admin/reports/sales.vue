<script setup lang="ts">
import ReportFilterBar from '~/components/reports/ReportFilterBar.vue'
import MetricCard from '~/components/reports/MetricCard.vue'

const { apiBase, token } = useAuth()

const isLoading = ref(true)
const reportData = ref<any>(null)
const errorMsg = ref<string | null>(null)

const activeFilters = ref<{ start_date: string; end_date: string; outlet_id?: number | null }>({
  start_date: '',
  end_date: '',
})

const fetchReport = async () => {
  isLoading.value = true
  errorMsg.value = null

  try {
    let url = `${apiBase}/reports/sales?start_date=${activeFilters.value.start_date}&end_date=${activeFilters.value.end_date}`
    if (activeFilters.value.outlet_id) {
      url += `&outlet_id=${activeFilters.value.outlet_id}`
    }

    const res = await $fetch<{ success: boolean; data: any }>(url, {
      headers: {
        Authorization: `Bearer ${token.value}`,
      },
    })
    reportData.value = res.data
  } catch (err: any) {
    errorMsg.value = err?.data?.message || 'Gagal memuat laporan penjualan.'
  } finally {
    isLoading.value = false
  }
}

const handleFilterChange = (filters: { start_date: string; end_date: string; outlet_id?: number | null }) => {
  activeFilters.value = filters
  fetchReport()
}

const formatCurrency = (amount: number) => {
  return 'Rp ' + new Intl.NumberFormat('id-ID').format(amount || 0)
}
</script>

<template>
  <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2 mb-1">
          <NuxtLink to="/" class="text-xs font-semibold text-blue-600 hover:underline">Dashboard</NuxtLink>
          <span class="text-xs text-slate-400">/</span>
          <span class="text-xs font-semibold text-slate-600">Laporan & Analitik</span>
        </div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Laporan Penjualan (Sales)</h1>
        <p class="text-sm text-slate-500 mt-0.5">Analisis omzet, tren transaksi harian, dan performa cabang</p>
      </div>
    </div>

    <!-- Filter Bar Component -->
    <ReportFilterBar
      report-type="sales"
      @filter-change="handleFilterChange"
    />

    <!-- Loading State -->
    <div v-if="isLoading" class="bg-white rounded-2xl border border-slate-200/90 p-12 text-center shadow-xs">
      <div class="inline-block animate-spin rounded-full h-8 w-8 border-4 border-blue-600 border-t-transparent mb-3"></div>
      <p class="text-sm font-semibold text-slate-600">Memuat data laporan penjualan...</p>
    </div>

    <!-- Error State -->
    <div v-else-if="errorMsg" class="bg-rose-50 border border-rose-200 rounded-2xl p-6 text-center text-rose-700">
      <p class="font-bold text-sm">{{ errorMsg }}</p>
      <button @click="fetchReport" class="mt-3 px-4 py-2 bg-rose-600 text-white font-bold text-xs rounded-xl shadow-xs cursor-pointer">
        Coba Lagi
      </button>
    </div>

    <!-- Main Content -->
    <div v-else-if="reportData" class="space-y-6">
      <!-- KPI Metric Cards Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <MetricCard
          title="Omzet Bersih (Net Sales)"
          :value="reportData.summary.net_sales"
          icon="sales"
          color="blue"
          subtitle="Omzet setelah diskon, sebelum pajak & service"
        />
        <MetricCard
          title="Omzet Bruto"
          :value="reportData.summary.gross_sales"
          icon="sales"
          color="indigo"
          subtitle="Total nilai sebelum diskon & tax"
        />
        <MetricCard
          title="Total Transaksi"
          :value="reportData.summary.total_orders"
          :is-currency="false"
          icon="orders"
          color="emerald"
          subtitle="Pesanan berhasil diselesaikan"
        />
        <MetricCard
          title="Rata-rata Transaksi (AOV)"
          :value="reportData.summary.average_order_value"
          icon="sales"
          color="amber"
          subtitle="Basket size per pesanan"
        />
      </div>

      <!-- Secondary Metrics: Discount, Tax, Service Charge & Total Revenue -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 flex items-center justify-between">
          <div>
            <span class="text-xs font-semibold text-slate-500 uppercase block">Total Diskon</span>
            <span class="text-lg font-black text-rose-600">{{ formatCurrency(reportData.summary.total_discount) }}</span>
          </div>
          <span class="text-xs font-bold px-2 py-1 bg-rose-100 text-rose-700 rounded-lg">Diskon</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 flex items-center justify-between">
          <div>
            <span class="text-xs font-semibold text-slate-500 uppercase block">Pajak Restoran (PB1)</span>
            <span class="text-lg font-black text-slate-800">{{ formatCurrency(reportData.summary.total_tax) }}</span>
          </div>
          <span class="text-xs font-bold px-2 py-1 bg-slate-100 text-slate-700 rounded-lg">Tax</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 flex items-center justify-between">
          <div>
            <span class="text-xs font-semibold text-slate-500 uppercase block">Service Charge</span>
            <span class="text-lg font-black text-slate-800">{{ formatCurrency(reportData.summary.total_service_charge) }}</span>
          </div>
          <span class="text-xs font-bold px-2 py-1 bg-slate-100 text-slate-700 rounded-lg">Service</span>
        </div>
        <div class="bg-white rounded-2xl p-4 border border-slate-200/90 flex items-center justify-between">
          <div>
            <span class="text-xs font-semibold text-slate-500 uppercase block">Total Penerimaan</span>
            <span class="text-lg font-black text-emerald-600">{{ formatCurrency(reportData.summary.total_revenue) }}</span>
          </div>
          <span class="text-xs font-bold px-2 py-1 bg-emerald-100 text-emerald-700 rounded-lg">Ditagihkan</span>
        </div>
      </div>

      <!-- Two Column: Order Types & Outlet Breakdown -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Tipe Pesanan (Dine In / Takeaway / Delivery) -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs">
          <h2 class="text-base font-bold text-slate-900 mb-4 flex items-center gap-2">
            <span>Komposisi Tipe Pesanan</span>
          </h2>
          <div v-if="reportData.order_type_breakdown.length === 0" class="text-center py-8 text-xs text-slate-400">
            Tidak ada transaksi pada periode ini.
          </div>
          <div v-else class="space-y-3">
            <div
              v-for="item in reportData.order_type_breakdown"
              :key="item.order_type"
              class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100"
            >
              <div class="flex items-center gap-2.5">
                <span class="w-3 h-3 rounded-full" :class="item.order_type === 'DINE_IN' ? 'bg-blue-600' : item.order_type === 'TAKE_AWAY' ? 'bg-amber-500' : 'bg-emerald-500'"></span>
                <span class="font-bold text-xs text-slate-800">{{ item.order_type.replace('_', ' ') }}</span>
              </div>
              <div class="text-right">
                <div class="font-black text-xs text-slate-900">{{ formatCurrency(item.net_sales) }}</div>
                <div class="text-[11px] text-slate-500">{{ item.count }} transaksi</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Performa Cabang / Outlet -->
        <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs">
          <h2 class="text-base font-bold text-slate-900 mb-4">Performa Antar Cabang</h2>
          <div v-if="reportData.outlet_breakdown.length === 0" class="text-center py-8 text-xs text-slate-400">
            Tidak ada data cabang.
          </div>
          <div v-else class="space-y-3">
            <div
              v-for="outlet in reportData.outlet_breakdown"
              :key="outlet.outlet_id"
              class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100"
            >
              <div>
                <div class="font-bold text-xs text-slate-800">{{ outlet.outlet_name }}</div>
                <div class="text-[11px] text-slate-500">{{ outlet.total_orders }} pesanan selesai</div>
              </div>
              <div class="text-right">
                <div class="font-black text-xs text-blue-600">{{ formatCurrency(outlet.net_sales) }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Tabel Tren Penjualan Harian -->
      <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs overflow-hidden">
        <h2 class="text-base font-bold text-slate-900 mb-4">Tren Penjualan Harian</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/70 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                <th class="py-3 px-4">Tanggal</th>
                <th class="py-3 px-4 text-center">Jumlah Pesanan</th>
                <th class="py-3 px-4 text-right">Omzet Bruto</th>
                <th class="py-3 px-4 text-right">Diskon</th>
                <th class="py-3 px-4 text-right">Omzet Bersih</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-if="reportData.daily_trend.length === 0">
                <td colspan="5" class="py-8 text-center text-slate-400">Tidak ada riwayat penjualan pada rentang tanggal ini.</td>
              </tr>
              <tr
                v-for="day in reportData.daily_trend"
                :key="day.order_date"
                class="hover:bg-slate-50/80 transition"
              >
                <td class="py-3 px-4 font-semibold text-slate-800">{{ day.order_date }}</td>
                <td class="py-3 px-4 text-center font-bold text-slate-700">{{ day.total_orders }}</td>
                <td class="py-3 px-4 text-right text-slate-600">{{ formatCurrency(day.gross_sales) }}</td>
                <td class="py-3 px-4 text-right text-rose-600">{{ formatCurrency(day.discount_amount) }}</td>
                <td class="py-3 px-4 text-right font-black text-blue-600">{{ formatCurrency(day.net_sales) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>
