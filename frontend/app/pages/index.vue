<script setup lang="ts">
import MetricCard from '~/components/reports/MetricCard.vue'

const { user, fetchMe, logout, can, apiBase, token } = useAuth()

// State metric dashboard analitik (FRD-10)
const dashboardMetrics = ref<any>(null)
const isMetricsLoading = ref(false)

const fetchDashboardSummary = async () => {
  if (!can('report:view_sales')) return
  isMetricsLoading.value = true
  try {
    const res = await $fetch<{ success: boolean; data: any }>(`${apiBase}/reports/dashboard-summary`, {
      headers: {
        Authorization: `Bearer ${token.value}`,
      },
    })
    dashboardMetrics.value = res.data
  } catch (err) {
    // silently catch or show empty
  } finally {
    isMetricsLoading.value = false
  }
}

// Section hanya tampil bila minimal satu kartu laporan boleh diakses.
const showReportsSection = computed(
  () => can('report:view_sales') || can('report:view_financial') || can('inventory:view'),
)

onMounted(async () => {
  await fetchMe()
  if (!user.value) {
    navigateTo('/login')
  } else {
    await fetchDashboardSummary()
  }
})
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-800 p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">
    <!-- Top Header Bar -->
    <header class="flex flex-col sm:flex-row sm:items-center justify-between bg-white border border-slate-200 rounded-2xl p-5 mb-6 shadow-sm gap-4">
      <div>
        <div class="flex items-center gap-2 mb-1">
          <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-blue-100 text-blue-700 tracking-wide">POS RESTORAN</span>
          <span class="text-xs text-slate-400">v1.2 (Fase 1 Active)</span>
        </div>
        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
          {{ user?.organization ? user.organization.name : 'POS Multibranch Platform' }}
        </h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-0.5 flex items-center gap-2">
          <span>Outlet:</span>
          <span class="font-semibold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-100">
            {{ user?.active_outlet?.name || 'Semua Cabang' }}
          </span>
        </p>
      </div>

      <div class="flex items-center gap-4 justify-between sm:justify-end pt-3 sm:pt-0 border-t sm:border-t-0 border-slate-100">
        <div class="text-right">
          <div class="font-bold text-sm text-slate-900">{{ user?.name || 'Pengguna' }}</div>
          <div class="text-xs text-slate-500 flex items-center justify-end gap-1">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
            <span>Role: {{ user?.roles?.join(', ') || 'Staff' }}</span>
          </div>
        </div>
        <button
          type="button"
          @click="logout"
          class="px-3.5 py-2 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-xl transition-all shadow-sm active:scale-95 cursor-pointer"
        >
          Logout
        </button>
      </div>
    </header>

    <!-- SECTION: Executive Live KPI Dashboard (FRD-10) -->
    <div v-if="dashboardMetrics && can('report:view_sales')" class="mb-8 space-y-4">
      <div class="flex items-center justify-between">
        <div>
          <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
            <span>📈</span>
            <span>Ringkasan Performa Bulan Ini (Live Analytics)</span>
          </h2>
          <p class="text-xs text-slate-500 flex items-center gap-2 mt-0.5">
            <span>{{ dashboardMetrics.period?.start_date }} s/d {{ dashboardMetrics.period?.end_date }}</span>
            <span class="w-1 h-1 rounded-full bg-slate-300"></span>
            <span
              class="font-semibold px-2 py-0.5 rounded-md text-[10px]"
              :class="dashboardMetrics.freshness?.is_delayed ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700'"
            >
              {{ dashboardMetrics.freshness?.status_label }}
            </span>
          </p>
        </div>
        <NuxtLink
          to="/admin/reports/sales"
          class="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1 cursor-pointer"
        >
          <span>Buka Laporan Lengkap</span>
          <span>&rarr;</span>
        </NuxtLink>
      </div>

      <!-- KPI Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <MetricCard
          title="Omzet Bersih"
          :value="dashboardMetrics.metrics?.net_sales"
          icon="sales"
          color="blue"
          subtitle="Setelah diskon, sebelum pajak & service"
        />
        <MetricCard
          v-if="can('report:view_financial')"
          title="Estimasi Laba Kotor"
          :value="dashboardMetrics.metrics?.gross_profit"
          icon="profit"
          color="emerald"
          :badge="`${dashboardMetrics.metrics?.gross_margin_percent}%`"
          badge-type="positive"
          subtitle="Margin setelah potongan HPP"
        />
        <MetricCard
          v-else
          title="Total Pelanggan"
          :value="dashboardMetrics.metrics?.total_customers"
          :is-currency="false"
          icon="customers"
          color="emerald"
          subtitle="Pelanggan unik pada periode ini"
        />
        <MetricCard
          title="Total Transaksi"
          :value="dashboardMetrics.metrics?.total_orders"
          :is-currency="false"
          icon="orders"
          color="indigo"
          subtitle="Pesanan berhasil diselesaikan"
        />
        <MetricCard
          title="Rata-rata Order (AOV)"
          :value="dashboardMetrics.metrics?.average_order_value"
          icon="sales"
          color="amber"
          subtitle="Basket size per pesanan"
        />
      </div>
    </div>

    <!-- SECTION: Modul Laporan & Analitik (Fase 3) -->
    <div v-if="showReportsSection" class="mb-8">
      <div class="flex items-center justify-between mb-4">
        <div>
          <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
            <span>📊</span>
            <span>Modul Laporan & Analitik Bisnis (Fase 3 - FRD-10)</span>
          </h2>
          <p class="text-xs text-slate-500">Laporan operasional penjualan, performa menu terlaris, kasir, persediaan, dan jejak audit.</p>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- RPT 1: Sales Report -->
        <NuxtLink v-if="can('report:view_sales')" to="/admin/reports/sales" class="group block bg-white border border-slate-200 hover:border-blue-500 rounded-2xl p-5 transition-all duration-150 hover:shadow-md hover:-translate-y-0.5">
          <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl mb-3 group-hover:scale-110 transition-transform">
            📈
          </div>
          <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-blue-600 transition-colors">Ringkasan Penjualan</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Omzet penjualan harian, pesanan selesai, diskon, dan performa antar cabang.</p>
          <div class="mt-3 text-xs font-semibold text-blue-600 flex items-center gap-1">
            <span>Buka Laporan Sales</span>
            <span>&rarr;</span>
          </div>
        </NuxtLink>

        <!-- RPT 2: Products Report -->
        <NuxtLink v-if="can('report:view_sales')" to="/admin/reports/products" class="group block bg-white border border-slate-200 hover:border-indigo-500 rounded-2xl p-5 transition-all duration-150 hover:shadow-md hover:-translate-y-0.5">
          <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl mb-3 group-hover:scale-110 transition-transform">
            🏆
          </div>
          <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-indigo-600 transition-colors">Penjualan Menu & Produk</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Peringkat 10 menu terlaris, kontribusi kategori, dan estimasi margin keuntungan.</p>
          <div class="mt-3 text-xs font-semibold text-indigo-600 flex items-center gap-1">
            <span>Analisis Menu</span>
            <span>&rarr;</span>
          </div>
        </NuxtLink>

        <!-- RPT 3: Payments Report -->
        <NuxtLink v-if="can('report:view_sales')" to="/admin/reports/payments" class="group block bg-white border border-slate-200 hover:border-emerald-500 rounded-2xl p-5 transition-all duration-150 hover:shadow-md hover:-translate-y-0.5">
          <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl mb-3 group-hover:scale-110 transition-transform">
            💳
          </div>
          <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-emerald-600 transition-colors">Metode Pembayaran</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Rekapitulasi transaksi Cash vs Cashless (QRIS, EDC, Transfer) dan riwayat refund.</p>
          <div class="mt-3 text-xs font-semibold text-emerald-600 flex items-center gap-1">
            <span>Rekap Pembayaran</span>
            <span>&rarr;</span>
          </div>
        </NuxtLink>

        <!-- RPT 4: Staff & Cashier Report -->
        <NuxtLink v-if="can('report:view_sales')" to="/admin/reports/staff" class="group block bg-white border border-slate-200 hover:border-amber-500 rounded-2xl p-5 transition-all duration-150 hover:shadow-md hover:-translate-y-0.5">
          <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl mb-3 group-hover:scale-110 transition-transform">
            🧑‍🍳
          </div>
          <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-amber-600 transition-colors">Performa Kasir & Staf</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Produktivitas staf kasir, rekap sesi shift X/Z report, dan investigasi selisih kas fisik.</p>
          <div class="mt-3 text-xs font-semibold text-amber-600 flex items-center gap-1">
            <span>Performa Staf</span>
            <span>&rarr;</span>
          </div>
        </NuxtLink>

        <!-- RPT 5: Inventory Valuation Report -->
        <NuxtLink v-if="can('inventory:view')" to="/admin/reports/inventory" class="group block bg-white border border-slate-200 hover:border-teal-500 rounded-2xl p-5 transition-all duration-150 hover:shadow-md hover:-translate-y-0.5">
          <div class="w-11 h-11 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center text-xl mb-3 group-hover:scale-110 transition-transform">
            📦
          </div>
          <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-teal-600 transition-colors">Valuasi Stok & Opname</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Nilai total aset persediaan modal gudang dan indikator kepatuhan variansi KPI-04.</p>
          <div class="mt-3 text-xs font-semibold text-teal-600 flex items-center gap-1">
            <span>Valuasi Stok</span>
            <span>&rarr;</span>
          </div>
        </NuxtLink>

        <!-- RPT 6: Financial Report -->
        <NuxtLink v-if="can('report:view_financial')" to="/admin/reports/financial" class="group block bg-white border border-slate-200 hover:border-purple-500 rounded-2xl p-5 transition-all duration-150 hover:shadow-md hover:-translate-y-0.5">
          <div class="w-11 h-11 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl mb-3 group-hover:scale-110 transition-transform">
            💰
          </div>
          <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-purple-600 transition-colors">Finansial & Laba Kotor</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Perhitungan Net Sales, total HPP, margin laba kotor, pajak restoran PB1 & service charge.</p>
          <div class="mt-3 text-xs font-semibold text-purple-600 flex items-center gap-1">
            <span>Laporan Finansial</span>
            <span>&rarr;</span>
          </div>
        </NuxtLink>

        <!-- RPT 7: Exceptions & Audit Report -->
        <NuxtLink v-if="can('report:view_financial') || can('report:view_sales')" to="/admin/reports/exceptions" class="group block bg-white border border-slate-200 hover:border-rose-500 rounded-2xl p-5 transition-all duration-150 hover:shadow-md hover:-translate-y-0.5">
          <div class="w-11 h-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl mb-3 group-hover:scale-110 transition-transform">
            🚨
          </div>
          <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-rose-600 transition-colors">Audit & Exception</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Jejak pembatalan item kasir, void pesanan, refund, dan riwayat persetujuan supervisor.</p>
          <div class="mt-3 text-xs font-semibold text-rose-600 flex items-center gap-1">
            <span>Audit Anomali</span>
            <span>&rarr;</span>
          </div>
        </NuxtLink>
      </div>
    </div>
  </div>
</template>
