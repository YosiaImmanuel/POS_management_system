<script setup lang="ts">
import MetricCard from '~/components/reports/MetricCard.vue'

const { user, fetchMe, logout, can, apiBase, token, terminal } = useAuth()

const supervisorPin = ref('')
const supervisorResult = ref<{ success: boolean; message: string; name?: string } | null>(null)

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

// Tipe operasional efektif (outlet aktif → tipe brand → HYBRID).
const businessType = computed(() => user.value?.active_outlet?.business_type ?? user.value?.business_type ?? 'HYBRID')
const isFnb = computed(() => businessType.value === 'HYBRID' || businessType.value === 'FNB')

// Section hanya tampil bila minimal satu kartu di dalamnya boleh diakses.
const showReportsSection = computed(() => can('report:view_sales') || can('report:view_financial'))
const showOpsSection = computed(() => can('product:view') || can('category:manage') || can('inventory:view'))
const showOrgSection = computed(() =>
  can('customer:view') || can('outlet:view') || can('user:view') || can('device:view')
  || (can('fnb:manage_kds') && isFnb.value),
)

onMounted(async () => {
  await fetchMe()
  if (!user.value) {
    navigateTo('/login')
  } else {
    await fetchDashboardSummary()
  }
})

const handleVerifySupervisor = async () => {
  supervisorResult.value = null
  try {
    const res = await $fetch<{
      success: boolean
      message: string
      data: { supervisor_name: string }
    }>(`${apiBase}/auth/verify-supervisor`, {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${token.value}`,
      },
      body: {
        pin: supervisorPin.value,
        outlet_id: user.value?.active_outlet?.id,
      },
    })
    supervisorResult.value = {
      success: true,
      message: 'Otorisasi Berhasil!',
      name: res.data.supervisor_name,
    }
  } catch (err: any) {
    supervisorResult.value = {
      success: false,
      message: err.data?.message || 'PIN supervisor tidak valid.',
    }
  }
}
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
          subtitle="Penerimaan penjualan bersih"
        />
        <MetricCard
          title="Estimasi Laba Kotor"
          :value="dashboardMetrics.metrics?.gross_profit"
          icon="profit"
          color="emerald"
          :badge="`${dashboardMetrics.metrics?.gross_margin_percent}%`"
          badge-type="positive"
          subtitle="Margin setelah potongan HPP"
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

    <!-- SECTION: Terminal Kasir POS (Highlighted Action Hero) -->
    <div
      v-if="can('pos:access')"
      class="bg-gradient-to-br from-slate-900 via-slate-800 to-indigo-950 text-white rounded-3xl p-6 sm:p-8 mb-8 shadow-xl relative overflow-hidden"
    >
      <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="max-w-xl">
          <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-500/20 text-blue-300 text-xs font-medium border border-blue-400/30 mb-3">
            <span class="animate-pulse w-2 h-2 rounded-full bg-emerald-400"></span>
            <span>Workstation Kasir Siap Pakai</span>
          </div>
          <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-white mb-2">
            Terminal Kasir POS
          </h2>
          <p class="text-sm text-slate-300 leading-relaxed">
            Antarmuka pemesanan cepat layar sentuh (katalog menu, modifier varian, keranjang, buka/tutup shift, dan checkout pembayaran).
          </p>
        </div>

        <div class="flex flex-wrap sm:flex-nowrap gap-3 shrink-0">
          <NuxtLink
            to="/pos"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3.5 bg-blue-600 hover:bg-blue-500 active:scale-95 text-white text-sm font-bold rounded-2xl shadow-lg shadow-blue-600/30 transition-all cursor-pointer"
          >
            <span>🛒</span>
            <span>Buka Mesin Kasir POS</span>
          </NuxtLink>

          <NuxtLink
            to="/pos/login"
            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-3.5 bg-slate-800/80 hover:bg-slate-700 active:scale-95 text-slate-200 text-sm font-semibold rounded-2xl border border-slate-700 transition-all cursor-pointer"
          >
            <span>🔢</span>
            <span>Login Kasir via PIN</span>
          </NuxtLink>
        </div>
      </div>
    </div>

    <!-- SECTION: Modul Fase 1 (Core Operasional) -->
    <div v-if="showOpsSection" class="mb-8">
      <div class="flex items-center justify-between mb-4">
        <div>
          <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
            <span>📦</span>
            <span>Modul Operasional & Inventori (Fase 1)</span>
          </h2>
          <p class="text-xs text-slate-500">Katalog menu restoran, varian modifier, bahan baku stok, dan data pelanggan.</p>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Produk Menu -->
        <NuxtLink v-if="can('product:view')" to="/admin/catalog/products" class="group block bg-white border border-slate-200 hover:border-blue-500 rounded-2xl p-5 transition-all duration-150 hover:shadow-md hover:-translate-y-0.5">
          <div class="w-11 h-11 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl mb-3 group-hover:scale-110 transition-transform">
            🍔
          </div>
          <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-blue-600 transition-colors">Produk & Menu</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Kelola daftar menu makanan, minuman, harga dasar, SKU, dan barcode.</p>
          <div class="mt-3 text-xs font-semibold text-blue-600 flex items-center gap-1">
            <span>Buka Katalog Produk</span>
            <span>&rarr;</span>
          </div>
        </NuxtLink>

        <!-- Card 2: Kategori Menu -->
        <NuxtLink v-if="can('category:manage')" to="/admin/catalog/categories" class="group block bg-white border border-slate-200 hover:border-indigo-500 rounded-2xl p-5 transition-all duration-150 hover:shadow-md hover:-translate-y-0.5">
          <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl mb-3 group-hover:scale-110 transition-transform">
            📂
          </div>
          <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-indigo-600 transition-colors">Kategori Menu</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Hierarki klasifikasi kategori menu (Makanan Utama, Kopi, Snack, Dessert).</p>
          <div class="mt-3 text-xs font-semibold text-indigo-600 flex items-center gap-1">
            <span>Kelola Kategori</span>
            <span>&rarr;</span>
          </div>
        </NuxtLink>

        <!-- Card 3: Modifiers & Topping -->
        <NuxtLink v-if="can('category:manage') && isFnb" to="/admin/catalog/modifiers" class="group block bg-white border border-slate-200 hover:border-purple-500 rounded-2xl p-5 transition-all duration-150 hover:shadow-md hover:-translate-y-0.5">
          <div class="w-11 h-11 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl mb-3 group-hover:scale-110 transition-transform">
            🌶️
          </div>
          <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-purple-600 transition-colors">Modifier & Opsi</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Grup opsi kustomisasi: level pedas, ukuran cup, topping keju, dan extra telur.</p>
          <div class="mt-3 text-xs font-semibold text-purple-600 flex items-center gap-1">
            <span>Atur Modifier</span>
            <span>&rarr;</span>
          </div>
        </NuxtLink>

        <!-- Card 4: Inventori & Bahan Baku -->
        <NuxtLink v-if="can('inventory:view')" to="/admin/inventory" class="group block bg-white border border-slate-200 hover:border-amber-500 rounded-2xl p-5 transition-all duration-150 hover:shadow-md hover:-translate-y-0.5">
          <div class="w-11 h-11 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl mb-3 group-hover:scale-110 transition-transform">
            📊
          </div>
          <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-amber-600 transition-colors">Stok & Inventori</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Monitoring stok gudang, mutasi stok, transfer antar cabang, dan stock opname.</p>
          <div class="mt-3 text-xs font-semibold text-amber-600 flex items-center gap-1">
            <span>Buka Inventori</span>
            <span>&rarr;</span>
          </div>
        </NuxtLink>
      </div>
    </div>

    <!-- SECTION: Modul Pelanggan (CRM) & Fondasi (Fase 0) -->
    <div v-if="showOrgSection" class="mb-8">
      <div class="flex items-center justify-between mb-4">
        <div>
          <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
            <span>⚙️</span>
            <span>Pelanggan (CRM) & Fondasi Organisasi</span>
          </h2>
          <p class="text-xs text-slate-500">Database pelanggan loyalty, manajemen cabang outlet, akses staf, dan perangkat kasir.</p>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 5: Customers -->
        <NuxtLink v-if="can('customer:view')" to="/admin/customers" class="group block bg-white border border-slate-200 hover:border-emerald-500 rounded-2xl p-5 transition-all duration-150 hover:shadow-md hover:-translate-y-0.5">
          <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl mb-3 group-hover:scale-110 transition-transform">
            👥
          </div>
          <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-emerald-600 transition-colors">Database Pelanggan</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Data riwayat member, nomor kontak, preferensi, dan riwayat pesanan (CRM).</p>
          <div class="mt-3 text-xs font-semibold text-emerald-600 flex items-center gap-1">
            <span>Kelola Member</span>
            <span>&rarr;</span>
          </div>
        </NuxtLink>

        <!-- Card 6: Outlets -->
        <NuxtLink v-if="can('outlet:view')" to="/admin/outlets" class="group block bg-white border border-slate-200 hover:border-slate-400 rounded-2xl p-5 transition-all duration-150 hover:shadow-md hover:-translate-y-0.5">
          <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xl mb-3 group-hover:scale-110 transition-transform">
            🏢
          </div>
          <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-slate-800 transition-colors">Outlet & Cabang</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Daftar cabang, konfigurasi pajak/service charge, dan jam operasional cabang.</p>
          <div class="mt-3 text-xs font-semibold text-slate-600 flex items-center gap-1">
            <span>Lihat Cabang</span>
            <span>&rarr;</span>
          </div>
        </NuxtLink>

        <!-- Card 7: Users & Roles -->
        <NuxtLink v-if="can('user:view')" to="/admin/users" class="group block bg-white border border-slate-200 hover:border-slate-400 rounded-2xl p-5 transition-all duration-150 hover:shadow-md hover:-translate-y-0.5">
          <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xl mb-3 group-hover:scale-110 transition-transform">
            🛡️
          </div>
          <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-slate-800 transition-colors">Staf & Hak Akses</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Daftar akun staf, matriks peran RBAC, dan batasan cakupan cabang outlet.</p>
          <div class="mt-3 text-xs font-semibold text-slate-600 flex items-center gap-1">
            <span>Kelola Staf</span>
            <span>&rarr;</span>
          </div>
        </NuxtLink>

        <!-- Card 8: Devices & Registers -->
        <NuxtLink v-if="can('device:view')" to="/admin/devices" class="group block bg-white border border-slate-200 hover:border-slate-400 rounded-2xl p-5 transition-all duration-150 hover:shadow-md hover:-translate-y-0.5">
          <div class="w-11 h-11 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xl mb-3 group-hover:scale-110 transition-transform">
            💻
          </div>
          <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-slate-800 transition-colors">Perangkat Kasir POS</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Register mesin kasir, pairing code aktivasi terminal baru, printer & scanner.</p>
          <div class="mt-3 text-xs font-semibold text-slate-600 flex items-center gap-1">
            <span>Kelola Perangkat</span>
            <span>&rarr;</span>
          </div>
        </NuxtLink>

        <!-- Card 9: KDS Stations (Fase 2 - F&B) -->
        <NuxtLink v-if="can('fnb:manage_kds') && isFnb" to="/admin/fnb/kds-stations" class="group block bg-white border border-slate-200 hover:border-orange-500 rounded-2xl p-5 transition-all duration-150 hover:shadow-md hover:-translate-y-0.5">
          <div class="w-11 h-11 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center text-xl mb-3 group-hover:scale-110 transition-transform">
            🍳
          </div>
          <h3 class="font-bold text-slate-900 text-base mb-1 group-hover:text-slate-800 transition-colors">Stasiun Dapur (KDS)</h3>
          <p class="text-xs text-slate-500 leading-relaxed">Stasiun masak & routing kategori menu — wajib ada agar tiket dapur terbit di layar KDS.</p>
          <div class="mt-3 text-xs font-semibold text-slate-600 flex items-center gap-1">
            <span>Kelola Stasiun</span>
            <span>&rarr;</span>
          </div>
        </NuxtLink>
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

    <!-- SECTION: Test Otorisasi PIN Supervisor (SC-AUTH-02) -->
    <div v-if="can('auth:supervisor_override')" class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm">
      <div class="max-w-xl">
        <h3 class="text-base font-bold text-slate-900 mb-1">
          🔐 Uji Coba Otorisasi Supervisor / Manager PIN (SC-AUTH-02)
        </h3>
        <p class="text-xs text-slate-500 mb-4">
          Verifikasi otorisasi supervisor untuk void pesanan atau diskon manual. Masukkan PIN demo Store Manager: <code class="font-mono bg-slate-100 px-1.5 py-0.5 rounded text-slate-800 font-bold">112233</code>.
        </p>

        <div class="flex gap-2">
          <input
            v-model="supervisorPin"
            type="password"
            maxlength="6"
            placeholder="PIN Supervisor (6 digit)"
            class="flex-1 px-3.5 py-2 text-sm bg-slate-50 border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
          />
          <button
            type="button"
            @click="handleVerifySupervisor"
            class="px-5 py-2 text-sm font-semibold text-white bg-slate-900 hover:bg-slate-800 rounded-xl transition cursor-pointer shadow-sm active:scale-95"
          >
            Verifikasi
          </button>
        </div>

        <div v-if="supervisorResult" class="mt-3 p-3 text-xs font-medium rounded-xl border" :class="supervisorResult.success ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-rose-50 border-rose-200 text-rose-800'">
          <strong>{{ supervisorResult.message }}</strong>
          <span v-if="supervisorResult.name"> Disetujui oleh: {{ supervisorResult.name }}</span>
        </div>
      </div>
    </div>
  </div>
</template>
