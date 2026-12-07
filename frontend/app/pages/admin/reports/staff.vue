<script setup lang="ts">
import ReportFilterBar from '~/components/reports/ReportFilterBar.vue'
import MetricCard from '~/components/reports/MetricCard.vue'

const { apiBase, token, can } = useAuth()

// Rekonsiliasi kas shift (X/Z report) hanya untuk pemegang shift:view_summary
// atau report:view_financial — bukan pemegang report:view_sales murni.
const canViewShiftReconciliation = computed(() => reportData.value?.can_view_shift_reconciliation === true)

// Nilai void adalah nominal uang (domain audit & exception) → report:view_financial,
// atau pos:void_item karena Outlet Manager berwenang membatalkan item di outletnya.
const canViewVoidValue = computed(() => can('report:view_financial') || can('pos:void_item'))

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
    let url = `${apiBase}/reports/staff?start_date=${activeFilters.value.start_date}&end_date=${activeFilters.value.end_date}`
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
    errorMsg.value = err?.data?.message || 'Gagal memuat laporan staf.'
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
      title="Laporan Performa Kasir & Staf"
      report-type="staff"
      @filter-change="handleFilterChange"
    />

    <!-- Loading State -->
    <div v-if="isLoading" class="bg-white rounded-2xl border border-slate-200/90 p-12 text-center shadow-xs">
      <div class="inline-block animate-spin rounded-full h-8 w-8 border-4 border-blue-600 border-t-transparent mb-3"></div>
      <p class="text-sm font-semibold text-slate-600">Memuat data performa kasir...</p>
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
      <div
        class="grid grid-cols-1 sm:grid-cols-2 gap-4"
        :class="canViewShiftReconciliation ? 'lg:grid-cols-4' : ''"
      >
        <MetricCard
          title="Total Kasir Bertugas"
          :value="reportData.summary.total_cashiers"
          :is-currency="false"
          icon="customers"
          color="blue"
          subtitle="Staf pemegang transaksi"
        />
        <MetricCard
          title="Total Shift Selesai"
          :value="reportData.summary.total_shifts"
          :is-currency="false"
          icon="orders"
          color="indigo"
          subtitle="Sesi register kasir ditutup"
        />
        <MetricCard
          v-if="canViewShiftReconciliation"
          title="Shift Berdiscrepancy"
          :value="reportData.summary.shifts_with_discrepancy"
          :is-currency="false"
          icon="alert"
          color="amber"
          subtitle="Sesi dengan selisih kas fisik"
        />
        <MetricCard
          v-if="canViewShiftReconciliation"
          title="Total Selisih Kas Shift"
          :value="reportData.summary.total_difference_amount"
          icon="sales"
          :color="reportData.summary.total_difference_amount < 0 ? 'rose' : 'emerald'"
          subtitle="Perbedaan aktual vs ekspektasi"
        />
      </div>

      <!-- Tabel Produktivitas Kasir -->
      <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs overflow-hidden">
        <h2 class="text-base font-bold text-slate-900 mb-4">Produktivitas Penjualan per Kasir</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/70 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                <th class="py-3 px-4">Nama Kasir</th>
                <th class="py-3 px-4 text-center">Total Pesanan</th>
                <th class="py-3 px-4 text-center">Selesai</th>
                <th class="py-3 px-4 text-center">Batal / Refund</th>
                <th class="py-3 px-4 text-right">Total Omzet Penjualan</th>
                <th class="py-3 px-4 text-right">Rata-rata Transaksi</th>
                <th class="py-3 px-4 text-center">Pembatalan Item (Void)</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-if="reportData.staff_performance.length === 0">
                <td colspan="7" class="py-8 text-center text-slate-400">Tidak ada riwayat aktivitas kasir pada rentang tanggal ini.</td>
              </tr>
              <tr
                v-for="s in reportData.staff_performance"
                :key="s.user_id"
                class="hover:bg-slate-50/80 transition"
              >
                <td class="py-3 px-4">
                  <div class="font-bold text-slate-800">{{ s.user_name }}</div>
                  <div class="text-[11px] text-slate-400">{{ s.user_email }}</div>
                </td>
                <td class="py-3 px-4 text-center font-bold text-slate-700">{{ s.total_orders }}</td>
                <td class="py-3 px-4 text-center font-semibold text-emerald-600">{{ s.completed_orders }}</td>
                <td class="py-3 px-4 text-center font-semibold text-rose-600">{{ s.cancelled_orders + s.refunded_orders }}</td>
                <td class="py-3 px-4 text-right font-black text-blue-600">{{ formatCurrency(s.total_sales) }}</td>
                <td class="py-3 px-4 text-right text-slate-600">{{ formatCurrency(s.average_sale_value) }}</td>
                <td class="py-3 px-4 text-center">
                  <span
                    v-if="s.void_item_count > 0"
                    class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800"
                  >
                    {{ s.void_item_count }} item<template v-if="canViewVoidValue"> ({{ formatCurrency(s.total_void_value) }})</template>
                  </span>
                  <span v-else class="text-slate-400 font-semibold">-</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Riwayat Shift & Selisih Kas Fisik (hanya shift:view_summary / report:view_financial) -->
      <div
        v-if="canViewShiftReconciliation"
        class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs overflow-hidden"
      >
        <h2 class="text-base font-bold text-slate-900 mb-4">Pemeriksaan Rekonsiliasi Kas Shift (X/Z Report)</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/70 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                <th class="py-3 px-4">Shift ID & Cabang</th>
                <th class="py-3 px-4">Kasir Penanggung Jawab</th>
                <th class="py-3 px-4">Waktu Buka / Tutup</th>
                <th class="py-3 px-4 text-right">Kas Awal</th>
                <th class="py-3 px-4 text-right">Ekspektasi Kas</th>
                <th class="py-3 px-4 text-right">Kas Fisik Aktual</th>
                <th class="py-3 px-4 text-right">Selisih</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-if="reportData.recent_shifts.length === 0">
                <td colspan="7" class="py-8 text-center text-slate-400">Tidak ada riwayat shift register pada rentang tanggal ini.</td>
              </tr>
              <tr
                v-for="shift in reportData.recent_shifts"
                :key="shift.shift_id"
                class="hover:bg-slate-50/80 transition"
              >
                <td class="py-3 px-4">
                  <div class="font-bold text-slate-800">Shift #{{ shift.shift_id }}</div>
                  <div class="text-[11px] text-slate-500">{{ shift.outlet_name }}</div>
                </td>
                <td class="py-3 px-4 font-semibold text-slate-700">{{ shift.cashier_name }}</td>
                <td class="py-3 px-4 text-slate-500">
                  <div>{{ shift.opened_at ? new Date(shift.opened_at).toLocaleString('id-ID') : '-' }}</div>
                  <div class="text-[11px] text-slate-400">{{ shift.closed_at ? new Date(shift.closed_at).toLocaleString('id-ID') : '(Shift Masih Terbuka)' }}</div>
                </td>
                <td class="py-3 px-4 text-right text-slate-600">{{ formatCurrency(shift.starting_cash) }}</td>
                <td class="py-3 px-4 text-right text-slate-600">{{ formatCurrency(shift.expected_ending_cash) }}</td>
                <td class="py-3 px-4 text-right font-bold text-slate-800">{{ shift.actual_ending_cash !== null ? formatCurrency(shift.actual_ending_cash) : '-' }}</td>
                <td class="py-3 px-4 text-right">
                  <span
                    v-if="shift.difference_amount !== null && shift.difference_amount != 0"
                    class="font-black px-2 py-0.5 rounded-md text-[11px]"
                    :class="shift.difference_amount < 0 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700'"
                  >
                    {{ formatCurrency(shift.difference_amount) }}
                  </span>
                  <span v-else-if="shift.actual_ending_cash !== null" class="font-semibold text-emerald-600">Cocok (Rp 0)</span>
                  <span v-else class="text-slate-400">-</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>
