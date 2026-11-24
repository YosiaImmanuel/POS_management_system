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
    let url = `${apiBase}/reports/financial?start_date=${activeFilters.value.start_date}&end_date=${activeFilters.value.end_date}`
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
    errorMsg.value = err?.data?.message || 'Gagal memuat laporan finansial.'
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
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Laporan Finansial & Laba Kotor</h1>
        <p class="text-sm text-slate-500 mt-0.5">Ringkasan pendapatan, HPP produk, estimasi margin laba kotor, dan arus kas shift</p>
      </div>
    </div>

    <!-- Filter Bar Component -->
    <ReportFilterBar
      report-type="financial"
      @filter-change="handleFilterChange"
    />

    <!-- Loading State -->
    <div v-if="isLoading" class="bg-white rounded-2xl border border-slate-200/90 p-12 text-center shadow-xs">
      <div class="inline-block animate-spin rounded-full h-8 w-8 border-4 border-blue-600 border-t-transparent mb-3"></div>
      <p class="text-sm font-semibold text-slate-600">Menghitung analitik finansial...</p>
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
          title="Penjualan Bersih (Net Sales)"
          :value="reportData.financial_summary.net_sales"
          icon="sales"
          color="blue"
          subtitle="Omzet kotor dikurangi diskon"
        />
        <MetricCard
          title="Total HPP (COGS)"
          :value="reportData.financial_summary.total_cogs"
          icon="orders"
          color="indigo"
          subtitle="Biaya modal bahan / produk terjual"
        />
        <MetricCard
          title="Estimasi Laba Kotor"
          :value="reportData.financial_summary.gross_profit"
          icon="profit"
          color="emerald"
          :badge="`${reportData.financial_summary.gross_margin_percent}%`"
          badge-type="positive"
          subtitle="Net Sales dikurangi Total HPP"
        />
        <MetricCard
          title="Total Penerimaan Bruto"
          :value="reportData.financial_summary.total_revenue"
          icon="sales"
          color="purple"
          subtitle="Termasuk Pajak & Service Charge"
        />
      </div>

      <!-- Detail Laporan Laba Rugi Operasional Sederhana -->
      <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-xs">
        <h2 class="text-base font-bold text-slate-900 mb-4">Ringkasan Laba Rugi Kasir Operasional (Operational P&L)</h2>
        <div class="space-y-3 divide-y divide-slate-100 text-xs">
          <!-- Gross Sales -->
          <div class="flex items-center justify-between pt-3">
            <span class="font-bold text-slate-700">1. Penjualan Kotor (Gross Sales)</span>
            <span class="font-bold text-slate-800">{{ formatCurrency(reportData.financial_summary.gross_sales) }}</span>
          </div>
          <!-- Discount -->
          <div class="flex items-center justify-between pt-3 text-rose-600">
            <span class="font-medium pl-4">(-) Potongan Diskon & Promosi</span>
            <span class="font-bold">- {{ formatCurrency(reportData.financial_summary.total_discount) }}</span>
          </div>
          <!-- Net Sales -->
          <div class="flex items-center justify-between pt-3 bg-slate-50 p-2.5 rounded-xl font-bold">
            <span class="text-slate-900">2. Penjualan Bersih (Net Sales)</span>
            <span class="text-blue-600 text-sm font-black">{{ formatCurrency(reportData.financial_summary.net_sales) }}</span>
          </div>
          <!-- COGS -->
          <div class="flex items-center justify-between pt-3 text-slate-600">
            <span class="font-medium pl-4">(-) Harga Pokok Penjualan (Total HPP)</span>
            <span class="font-bold text-rose-700">- {{ formatCurrency(reportData.financial_summary.total_cogs) }}</span>
          </div>
          <!-- Gross Profit -->
          <div class="flex items-center justify-between pt-3 bg-emerald-50 p-3 rounded-xl border border-emerald-100">
            <div>
              <span class="text-emerald-900 font-black text-sm block">3. Laba Kotor (Gross Profit)</span>
              <span class="text-[11px] text-emerald-700 font-semibold">Margin Efektif: {{ reportData.financial_summary.gross_margin_percent }}%</span>
            </div>
            <span class="text-emerald-700 text-base font-black">{{ formatCurrency(reportData.financial_summary.gross_profit) }}</span>
          </div>
          <!-- Tax Collected -->
          <div class="flex items-center justify-between pt-3">
            <span class="font-medium text-slate-600 pl-4">(+) Pajak Restoran Terkumpul (PB1)</span>
            <span class="font-bold text-slate-800">{{ formatCurrency(reportData.financial_summary.total_tax) }}</span>
          </div>
          <!-- Service Charge -->
          <div class="flex items-center justify-between pt-3">
            <span class="font-medium text-slate-600 pl-4">(+) Biaya Layanan Terkumpul (Service Charge)</span>
            <span class="font-bold text-slate-800">{{ formatCurrency(reportData.financial_summary.total_service_charge) }}</span>
          </div>
          <!-- Rounding -->
          <div class="flex items-center justify-between pt-3">
            <span class="font-medium text-slate-500 pl-4">(+/-) Pembulatan Nilai Kasir</span>
            <span class="font-semibold text-slate-700">{{ formatCurrency(reportData.financial_summary.total_rounding) }}</span>
          </div>
        </div>
      </div>

      <!-- Arus Kas Shift Operasional (Cash Flow Kasir) -->
      <div class="bg-white rounded-2xl border border-slate-200/90 p-6 shadow-xs">
        <h2 class="text-base font-bold text-slate-900 mb-4">Arus Kas Tambahan di Kasir (Cash In / Cash Out)</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
            <span class="text-xs font-semibold text-slate-500 uppercase block">Total Kas Masuk (Cash In)</span>
            <div class="text-lg font-black text-emerald-600 mt-1">
              {{ formatCurrency(reportData.financial_summary.shift_cash_in) }}
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Modal tambahan / setoran uang receh kasir</p>
          </div>
          <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
            <span class="text-xs font-semibold text-slate-500 uppercase block">Total Kas Keluar (Cash Out)</span>
            <div class="text-lg font-black text-rose-600 mt-1">
              {{ formatCurrency(reportData.financial_summary.shift_cash_out) }}
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Pengeluaran operasional kecil / petty cash</p>
          </div>
          <div class="p-4 rounded-xl bg-slate-50 border border-slate-100">
            <span class="text-xs font-semibold text-slate-500 uppercase block">Net Arus Kas Kasir</span>
            <div class="text-lg font-black text-slate-900 mt-1">
              {{ formatCurrency(reportData.financial_summary.net_shift_cash_flow) }}
            </div>
            <p class="text-[11px] text-slate-400 mt-1">Selisih kas masuk dikurangi kas keluar</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
