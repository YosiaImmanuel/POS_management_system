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
    let url = `${apiBase}/reports/inventory?start_date=${activeFilters.value.start_date}&end_date=${activeFilters.value.end_date}`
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
    errorMsg.value = err?.data?.message || 'Gagal memuat laporan inventori.'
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
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Laporan Valuasi Stok & Opname</h1>
        <p class="text-sm text-slate-500 mt-0.5">Valuasi nilai aset persediaan di gudang dan pemantauan akurasi stok (KPI-04 ≤ 1.5%)</p>
      </div>
    </div>

    <!-- Filter Bar Component -->
    <ReportFilterBar
      report-type="inventory"
      @filter-change="handleFilterChange"
    />

    <!-- Loading State -->
    <div v-if="isLoading" class="bg-white rounded-2xl border border-slate-200/90 p-12 text-center shadow-xs">
      <div class="inline-block animate-spin rounded-full h-8 w-8 border-4 border-blue-600 border-t-transparent mb-3"></div>
      <p class="text-sm font-semibold text-slate-600">Memuat data valuasi inventori...</p>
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
          title="Total Nilai Aset Stok"
          :value="reportData.summary.total_asset_value"
          icon="sales"
          color="blue"
          subtitle="Valuasi modal persediaan (HPP)"
        />
        <MetricCard
          title="Gudang / Lokasi Penyimpanan"
          :value="reportData.summary.total_warehouses"
          :is-currency="false"
          icon="orders"
          color="indigo"
          subtitle="Gudang cabang aktif"
        />
        <MetricCard
          title="Peringatan Stok Menipis"
          :value="reportData.summary.total_low_stock_alerts"
          :is-currency="false"
          icon="alert"
          color="amber"
          subtitle="SKU di bawah batas minimum"
        />
        <MetricCard
          title="Tingkat Selisih Opname (KPI-04)"
          :value="`${reportData.summary.opname_variance_rate}%`"
          :is-currency="false"
          icon="profit"
          :color="reportData.summary.kpi_04_target_met ? 'emerald' : 'rose'"
          :badge="reportData.summary.kpi_04_target_met ? 'Target Tercapai (≤1.5%)' : 'Melebihi Toleransi'"
          :badge-type="reportData.summary.kpi_04_target_met ? 'positive' : 'negative'"
          subtitle="Selisih fisik vs data sistem"
        />
      </div>

      <!-- Tabel Valuasi Gudang -->
      <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs overflow-hidden">
        <h2 class="text-base font-bold text-slate-900 mb-4">Valuasi Persediaan per Gudang / Cabang</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/70 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                <th class="py-3 px-4">Nama Gudang / Cabang</th>
                <th class="py-3 px-4 text-center">Jumlah SKU</th>
                <th class="py-3 px-4 text-center">Total Kuantitas Fisik</th>
                <th class="py-3 px-4 text-right">Nilai Total Aset (HPP)</th>
                <th class="py-3 px-4 text-center">Item Stok Kritis</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-if="reportData.warehouse_valuation.length === 0">
                <td colspan="5" class="py-8 text-center text-slate-400">Tidak ada data gudang atau stok aktif.</td>
              </tr>
              <tr
                v-for="w in reportData.warehouse_valuation"
                :key="w.warehouse_id"
                class="hover:bg-slate-50/80 transition"
              >
                <td class="py-3 px-4 font-bold text-slate-800">{{ w.warehouse_name }}</td>
                <td class="py-3 px-4 text-center font-semibold text-slate-700">{{ w.total_sku }} SKU</td>
                <td class="py-3 px-4 text-center font-bold text-slate-800">{{ Number(w.total_units).toLocaleString('id-ID') }} unit</td>
                <td class="py-3 px-4 text-right font-black text-blue-600">{{ formatCurrency(w.total_asset_value) }}</td>
                <td class="py-3 px-4 text-center">
                  <span
                    v-if="w.low_stock_items > 0"
                    class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800"
                  >
                    {{ w.low_stock_items }} SKU perlu restock
                  </span>
                  <span v-else class="text-emerald-600 font-semibold">Aman</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Riwayat Stock Opname & Akurasi -->
      <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs overflow-hidden">
        <h2 class="text-base font-bold text-slate-900 mb-4">Riwayat Pelaksanaan Stock Opname</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/70 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                <th class="py-3 px-4">No. Opname</th>
                <th class="py-3 px-4">Gudang</th>
                <th class="py-3 px-4">Tanggal Pelaksanaan</th>
                <th class="py-3 px-4 text-center">Status</th>
                <th class="py-3 px-4 text-center">Total Item Dihitung</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-if="reportData.recent_opnames.length === 0">
                <td colspan="5" class="py-8 text-center text-slate-400">Tidak ada riwayat opname pada periode ini.</td>
              </tr>
              <tr
                v-for="op in reportData.recent_opnames"
                :key="op.id"
                class="hover:bg-slate-50/80 transition"
              >
                <td class="py-3 px-4 font-mono font-bold text-blue-600">{{ op.opname_number }}</td>
                <td class="py-3 px-4 font-semibold text-slate-700">{{ op.warehouse_name }}</td>
                <td class="py-3 px-4 text-slate-500">{{ op.scheduled_date }}</td>
                <td class="py-3 px-4 text-center">
                  <span
                    class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                    :class="op.status === 'APPROVED' ? 'bg-emerald-100 text-emerald-700' : op.status === 'REJECTED' ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-700'"
                  >
                    {{ op.status }}
                  </span>
                </td>
                <td class="py-3 px-4 text-center font-bold text-slate-800">{{ op.items?.length || 0 }} item</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>
