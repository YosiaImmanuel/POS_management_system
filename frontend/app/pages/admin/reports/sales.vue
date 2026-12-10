<script setup lang="ts">
import ReportFilterBar from '~/components/reports/ReportFilterBar.vue'
import MetricCard from '~/components/reports/MetricCard.vue'

const { apiBase, token } = useAuth()

const isLoading = ref(true)
const reportData = ref<any>(null)
const errorMsg = ref<string | null>(null)

// "Performa Antar Cabang" hanya relevan bila scope user mencakup >1 outlet.
const showOutletBreakdown = computed(() => (reportData.value?.outlet_breakdown?.length ?? 0) > 1)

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
    <!-- Judul + filter laporan -->
    <ReportFilterBar
      title="Laporan Penjualan"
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
          variant="plain"
          subtitle="Omzet setelah diskon, sebelum pajak & service"
        />
        <MetricCard
          title="Omzet Bruto"
          :value="reportData.summary.gross_sales"
          variant="plain"
          subtitle="Total nilai sebelum diskon & tax"
        />
        <MetricCard
          title="Total Transaksi"
          :value="reportData.summary.total_orders"
          :is-currency="false"
          variant="plain"
          subtitle="Pesanan berhasil diselesaikan"
        />
        <MetricCard
          title="Rata-rata Transaksi (AOV)"
          :value="reportData.summary.average_order_value"
          variant="plain"
          subtitle="Basket size per pesanan"
        />
      </div>

      <!-- Secondary Metrics: Discount, Tax, Service Charge & Total Revenue -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80">
          <div class="flex items-center justify-between gap-2">
            <span class="text-sm font-medium text-slate-500">Total Diskon</span>
            <span class="text-[11px] font-semibold px-2 py-0.5 bg-rose-50 text-rose-600 rounded-md">Diskon</span>
          </div>
          <div class="text-xl sm:text-2xl font-semibold text-rose-600 mt-1">{{ formatCurrency(reportData.summary.total_discount) }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80">
          <div class="flex items-center justify-between gap-2">
            <span class="text-sm font-medium text-slate-500">Pajak Restoran (PB1)</span>
            <span class="text-[11px] font-semibold px-2 py-0.5 bg-slate-100 text-slate-600 rounded-md">Tax</span>
          </div>
          <div class="text-xl sm:text-2xl font-semibold text-slate-900 mt-1">{{ formatCurrency(reportData.summary.total_tax) }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80">
          <div class="flex items-center justify-between gap-2">
            <span class="text-sm font-medium text-slate-500">Service Charge</span>
            <span class="text-[11px] font-semibold px-2 py-0.5 bg-slate-100 text-slate-600 rounded-md">Service</span>
          </div>
          <div class="text-xl sm:text-2xl font-semibold text-slate-900 mt-1">{{ formatCurrency(reportData.summary.total_service_charge) }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80">
          <div class="flex items-center justify-between gap-2">
            <span class="text-sm font-medium text-slate-500">Total Penerimaan</span>
            <span class="text-[11px] font-semibold px-2 py-0.5 bg-emerald-50 text-emerald-600 rounded-md">Ditagihkan</span>
          </div>
          <div class="text-xl sm:text-2xl font-semibold text-emerald-600 mt-1">{{ formatCurrency(reportData.summary.total_revenue) }}</div>
        </div>
      </div>

      <!-- Two Column: Order Types & Outlet Breakdown -->
      <div class="grid grid-cols-1 gap-6" :class="showOutletBreakdown ? 'lg:grid-cols-2' : ''">
        <!-- Tipe Pesanan (Dine In / Takeaway / Delivery) -->
        <div class="bg-white rounded-3xl border border-slate-200 px-4 sm:px-6 pt-5 pb-5">
          <h2 class="text-xl font-semibold text-slate-900 mb-4">Komposisi Tipe Pesanan</h2>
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
                <span class="w-3 h-3 rounded-full" :class="item.order_type === 'DINE_IN' ? 'bg-teal-600' : item.order_type === 'TAKE_AWAY' ? 'bg-amber-500' : 'bg-emerald-500'"></span>
                <span class="font-medium text-sm text-slate-700">{{ item.order_type.replace('_', ' ') }}</span>
              </div>
              <div class="text-right">
                <div class="font-semibold text-sm text-slate-900">{{ formatCurrency(item.net_sales) }}</div>
                <div class="text-xs text-slate-500">{{ item.count }} transaksi</div>
              </div>
            </div>
          </div>
        </div>

        <!-- Performa Cabang / Outlet -->
        <div v-if="showOutletBreakdown" class="bg-white rounded-3xl border border-slate-200 px-4 sm:px-6 pt-5 pb-5">
          <h2 class="text-xl font-semibold text-slate-900 mb-4">Performa Antar Cabang</h2>
          <div class="space-y-3">
            <div
              v-for="outlet in reportData.outlet_breakdown"
              :key="outlet.outlet_id"
              class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-100"
            >
              <div>
                <div class="font-medium text-sm text-slate-900">{{ outlet.outlet_name }}</div>
                <div class="text-xs text-slate-500">{{ outlet.total_orders }} pesanan selesai</div>
              </div>
              <div class="text-right">
                <div class="font-semibold text-sm text-teal-600">{{ formatCurrency(outlet.net_sales) }}</div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Tabel Tren Penjualan Harian -->
      <div class="bg-white rounded-3xl border border-slate-200 px-4 sm:px-6 pt-5 pb-2">
        <h2 class="text-xl font-semibold text-slate-900 mb-3">Tren Penjualan Harian</h2>
        <div class="overflow-x-auto">
          <table class="w-full min-w-[640px] text-sm text-left">
            <thead class="text-xs text-slate-500">
              <tr>
                <th class="py-2 pr-4 font-medium">Tanggal</th>
                <th class="py-2 pr-4 text-center font-medium">Jumlah Pesanan</th>
                <th class="py-2 pr-4 text-right font-medium">Omzet Bruto</th>
                <th class="py-2 pr-4 text-right font-medium">Diskon</th>
                <th class="py-2 text-right font-medium">Omzet Bersih</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="reportData.daily_trend.length === 0">
                <td colspan="5" class="py-6 text-center text-slate-500">Tidak ada riwayat penjualan pada rentang tanggal ini.</td>
              </tr>
              <tr
                v-for="day in reportData.daily_trend"
                :key="day.order_date"
                class="border-t border-slate-100 first:border-t-0 hover:bg-slate-50/70"
              >
                <td class="py-3.5 pr-4 font-medium text-slate-900">{{ day.order_date }}</td>
                <td class="py-3.5 pr-4 text-center text-slate-600">{{ day.total_orders }}</td>
                <td class="py-3.5 pr-4 text-right text-slate-600">{{ formatCurrency(day.gross_sales) }}</td>
                <td class="py-3.5 pr-4 text-right text-rose-600">{{ formatCurrency(day.discount_amount) }}</td>
                <td class="py-3.5 text-right font-semibold text-teal-600">{{ formatCurrency(day.net_sales) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>
