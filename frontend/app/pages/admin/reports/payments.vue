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
    let url = `${apiBase}/reports/payments?start_date=${activeFilters.value.start_date}&end_date=${activeFilters.value.end_date}`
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
    errorMsg.value = err?.data?.message || 'Gagal memuat laporan pembayaran.'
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
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Laporan Metode Pembayaran</h1>
        <p class="text-sm text-slate-500 mt-0.5">Rekapitulasi penerimaan kasir, proporsi tunai vs non-tunai, dan histori refund</p>
      </div>
    </div>

    <!-- Filter Bar Component -->
    <ReportFilterBar
      report-type="payments"
      @filter-change="handleFilterChange"
    />

    <!-- Loading State -->
    <div v-if="isLoading" class="bg-white rounded-2xl border border-slate-200/90 p-12 text-center shadow-xs">
      <div class="inline-block animate-spin rounded-full h-8 w-8 border-4 border-blue-600 border-t-transparent mb-3"></div>
      <p class="text-sm font-semibold text-slate-600">Memuat data transaksi pembayaran...</p>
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
          title="Total Penerimaan Bersih"
          :value="reportData.summary.total_net_amount"
          icon="sales"
          color="blue"
          subtitle="Total kas & transfer sukses diterima"
        />
        <MetricCard
          title="Pembayaran Tunai (Cash)"
          :value="reportData.summary.total_cash"
          icon="sales"
          color="emerald"
          :badge="`${reportData.summary.cash_ratio_percent}%`"
          badge-type="positive"
          subtitle="Pangsa pembayaran tunai"
        />
        <MetricCard
          title="Pembayaran Non-Tunai"
          :value="reportData.summary.total_cashless"
          icon="orders"
          color="indigo"
          :badge="`${reportData.summary.cashless_ratio_percent}%`"
          badge-type="neutral"
          subtitle="QRIS, Kartu Debit/Kredit, E-Wallet"
        />
        <MetricCard
          title="Total Pengembalian (Refund)"
          :value="reportData.summary.total_refunded_amount"
          icon="alert"
          color="rose"
          :badge="`${reportData.summary.total_refund_count}x`"
          badge-type="negative"
          subtitle="Akumulasi dana yang direfund"
        />
      </div>

      <!-- Tabel Rincian per Metode Pembayaran -->
      <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs overflow-hidden">
        <h2 class="text-base font-bold text-slate-900 mb-4">Rincian Penerimaan per Metode Pembayaran</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/70 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                <th class="py-3 px-4">Metode Pembayaran</th>
                <th class="py-3 px-4">Tipe</th>
                <th class="py-3 px-4 text-center">Jumlah Transaksi</th>
                <th class="py-3 px-4 text-right">Total Uang Diterima</th>
                <th class="py-3 px-4 text-right">Kembalian Kasir</th>
                <th class="py-3 px-4 text-right">Penerimaan Bersih</th>
                <th class="py-3 px-4 text-center">Pangsa (%)</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-if="reportData.methods.length === 0">
                <td colspan="7" class="py-8 text-center text-slate-400">Tidak ada riwayat pembayaran pada rentang tanggal ini.</td>
              </tr>
              <tr
                v-for="m in reportData.methods"
                :key="m.id"
                class="hover:bg-slate-50/80 transition"
              >
                <td class="py-3 px-4">
                  <div class="font-bold text-slate-800">{{ m.name }}</div>
                  <div class="text-[11px] text-slate-400 font-mono">{{ m.code }}</div>
                </td>
                <td class="py-3 px-4">
                  <span
                    class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                    :class="m.is_cash ? 'bg-emerald-100 text-emerald-700' : 'bg-indigo-100 text-indigo-700'"
                  >
                    {{ m.is_cash ? 'Tunai' : 'Non-Tunai' }}
                  </span>
                </td>
                <td class="py-3 px-4 text-center font-bold text-slate-700">{{ m.transaction_count }}</td>
                <td class="py-3 px-4 text-right text-slate-600">{{ formatCurrency(m.total_amount_paid) }}</td>
                <td class="py-3 px-4 text-right text-rose-600">{{ formatCurrency(m.total_change_returned) }}</td>
                <td class="py-3 px-4 text-right font-black text-blue-600">{{ formatCurrency(m.net_amount) }}</td>
                <td class="py-3 px-4 text-center">
                  <div class="font-bold text-slate-800">{{ m.share_percent }}%</div>
                  <div class="w-16 bg-slate-100 rounded-full h-1.5 mx-auto mt-1 overflow-hidden">
                    <div class="bg-blue-600 h-1.5 rounded-full" :style="{ width: `${m.share_percent}%` }"></div>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>
