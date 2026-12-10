<script setup lang="ts">
import ReportFilterBar from '~/components/reports/ReportFilterBar.vue'
import MetricCard from '~/components/reports/MetricCard.vue'

const { apiBase, token, can } = useAuth()

// HPP, laba kotor, dan margin hanya untuk pemegang report:view_financial.
const canViewFinancial = computed(() => can('report:view_financial'))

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
    let url = `${apiBase}/reports/products?start_date=${activeFilters.value.start_date}&end_date=${activeFilters.value.end_date}`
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
    errorMsg.value = err?.data?.message || 'Gagal memuat laporan produk.'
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
      title="Laporan Produk & Menu"
      report-type="products"
      @filter-change="handleFilterChange"
    />

    <!-- Loading State -->
    <div v-if="isLoading" class="bg-white rounded-2xl border border-slate-200/90 p-12 text-center shadow-xs">
      <div class="inline-block animate-spin rounded-full h-8 w-8 border-4 border-blue-600 border-t-transparent mb-3"></div>
      <p class="text-sm font-semibold text-slate-600">Memuat data performa produk...</p>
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
          title="Total Omzet Produk"
          :value="reportData.summary.total_revenue"
          variant="plain"
          subtitle="Total penjualan item aktif"
        />
        <MetricCard
          title="Total Kuantitas Terjual"
          :value="reportData.summary.total_quantity"
          :is-currency="false"
          variant="plain"
          subtitle="Unit produk terlayani"
        />
        <MetricCard
          v-if="canViewFinancial"
          title="Estimasi Laba Kotor"
          :value="reportData.summary.total_gross_profit"
          variant="plain"
          subtitle="Omzet dikurangi HPP (Cost)"
        />
        <MetricCard
          v-else
          title="Kategori Terjual"
          :value="reportData.categories.length"
          :is-currency="false"
          variant="plain"
          subtitle="Kategori dengan penjualan"
        />
        <MetricCard
          title="Varian Produk Terjual"
          :value="reportData.summary.total_products_sold"
          :is-currency="false"
          variant="plain"
          subtitle="Jumlah SKU berbeda yang laku"
        />
      </div>

      <!-- Kategori Breakdown Cards -->
      <div class="bg-white rounded-3xl border border-slate-200 px-4 sm:px-6 pt-5 pb-5">
        <h2 class="text-xl font-semibold text-slate-900 mb-4">Penjualan Berdasarkan Kategori Menu</h2>
        <div v-if="reportData.categories.length === 0" class="text-center py-6 text-xs text-slate-400">
          Belum ada data kategori untuk periode ini.
        </div>
        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
          <div
            v-for="cat in reportData.categories"
            :key="cat.category_name"
            class="p-4 rounded-xl bg-slate-50 border border-slate-100 flex flex-col justify-between"
          >
            <div class="flex items-center justify-between mb-2">
              <span class="font-medium text-sm text-slate-600 truncate">{{ cat.category_name }}</span>
              <span class="text-[11px] font-semibold text-slate-500 bg-white px-2 py-0.5 rounded-md border border-slate-200">
                {{ cat.total_quantity_sold }} pcs
              </span>
            </div>
            <div class="text-lg font-semibold text-slate-900">
              {{ formatCurrency(cat.total_revenue) }}
            </div>
          </div>
        </div>
      </div>

      <!-- Tabel Daftar Produk (Best Sellers & Margin) -->
      <div class="bg-white rounded-3xl border border-slate-200 px-4 sm:px-6 pt-5 pb-2">
        <h2 class="text-xl font-semibold text-slate-900 mb-3">
          {{ canViewFinancial ? 'Peringkat Penjualan Produk & Estimasi Margin' : 'Peringkat Penjualan Produk' }}
        </h2>
        <div class="overflow-x-auto">
          <table class="w-full min-w-[720px] text-sm text-left">
            <thead class="text-xs text-slate-500">
              <tr>
                <th class="py-2 pr-4 font-medium">No</th>
                <th class="py-2 pr-4 font-medium">SKU & Nama Menu</th>
                <th class="py-2 pr-4 font-medium">Kategori</th>
                <th class="py-2 pr-4 text-center font-medium">Qty Terjual</th>
                <th class="py-2 pr-4 text-right font-medium">Total Omzet</th>
                <th v-if="canViewFinancial" class="py-2 pr-4 text-right font-medium">Total HPP</th>
                <th v-if="canViewFinancial" class="py-2 pr-4 text-right font-medium">Laba Kotor</th>
                <th v-if="canViewFinancial" class="py-2 text-center font-medium">Margin</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="reportData.products.length === 0">
                <td :colspan="canViewFinancial ? 8 : 5" class="py-6 text-center text-slate-500">Tidak ada produk terjual pada rentang tanggal ini.</td>
              </tr>
              <tr
                v-for="(p, index) in reportData.products"
                :key="p.product_id"
                class="border-t border-slate-100 first:border-t-0 hover:bg-slate-50/70"
              >
                <td class="py-3.5 pr-4 font-medium text-slate-400">{{ index + 1 }}</td>
                <td class="py-3.5 pr-4">
                  <div class="font-medium text-slate-900">{{ p.product_name }}</div>
                  <div class="text-xs text-slate-400">{{ p.product_sku || '-' }}</div>
                </td>
                <td class="py-3.5 pr-4 text-slate-600">{{ p.category_name }}</td>
                <td class="py-3.5 pr-4 text-center text-slate-600">{{ p.total_quantity_sold }}</td>
                <td class="py-3.5 pr-4 text-right font-semibold text-slate-900">{{ formatCurrency(p.total_revenue) }}</td>
                <td v-if="canViewFinancial" class="py-3.5 pr-4 text-right text-slate-500">{{ formatCurrency(p.total_cost) }}</td>
                <td v-if="canViewFinancial" class="py-3.5 pr-4 text-right font-semibold text-emerald-600">{{ formatCurrency(p.gross_profit) }}</td>
                <td v-if="canViewFinancial" class="py-3.5 text-center">
                  <span
                    class="px-2 py-0.5 rounded-full text-[11px] font-semibold"
                    :class="p.margin_percent >= 50 ? 'bg-emerald-50 text-emerald-700' : p.margin_percent >= 30 ? 'bg-blue-50 text-blue-700' : 'bg-amber-50 text-amber-700'"
                  >
                    {{ p.margin_percent }}%
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>
