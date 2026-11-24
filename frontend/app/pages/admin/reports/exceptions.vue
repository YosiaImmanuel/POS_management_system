<script setup lang="ts">
import ReportFilterBar from '~/components/reports/ReportFilterBar.vue'
import MetricCard from '~/components/reports/MetricCard.vue'

const { apiBase, token } = useAuth()

const isLoading = ref(true)
const reportData = ref<any>(null)
const errorMsg = ref<string | null>(null)
const activeTab = ref<'void_items' | 'cancelled_orders' | 'refunds' | 'shift_discrepancies' | 'approvals'>('void_items')

const activeFilters = ref<{ start_date: string; end_date: string; outlet_id?: number | null }>({
  start_date: '',
  end_date: '',
})

const fetchReport = async () => {
  isLoading.value = true
  errorMsg.value = null

  try {
    let url = `${apiBase}/reports/exceptions?start_date=${activeFilters.value.start_date}&end_date=${activeFilters.value.end_date}`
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
    errorMsg.value = err?.data?.message || 'Gagal memuat laporan anomali & exception.'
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
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Laporan Audit & Anomali (Exceptions)</h1>
        <p class="text-sm text-slate-500 mt-0.5">Penelusuran transaksi sensitif: pembatalan item (void), pembatalan tagihan, refund, dan persetujuan supervisor (BRU-08 & KPI-05)</p>
      </div>
    </div>

    <!-- Filter Bar Component -->
    <ReportFilterBar
      report-type="exceptions"
      @filter-change="handleFilterChange"
    />

    <!-- Loading State -->
    <div v-if="isLoading" class="bg-white rounded-2xl border border-slate-200/90 p-12 text-center shadow-xs">
      <div class="inline-block animate-spin rounded-full h-8 w-8 border-4 border-blue-600 border-t-transparent mb-3"></div>
      <p class="text-sm font-semibold text-slate-600">Memeriksa catatan jejak audit...</p>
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
          title="Item Dibatalkan (Void)"
          :value="reportData.summary.total_void_items"
          :is-currency="false"
          icon="alert"
          color="amber"
          :badge="formatCurrency(reportData.summary.total_void_value)"
          badge-type="negative"
          subtitle="Item pesanan yang dibatalkan"
        />
        <MetricCard
          title="Pesanan Dibatalkan"
          :value="reportData.summary.total_cancelled_orders"
          :is-currency="false"
          icon="orders"
          color="rose"
          subtitle="Seluruh bill/pesanan dibatalkan"
        />
        <MetricCard
          title="Transaksi Refund"
          :value="reportData.summary.total_refund_transactions"
          :is-currency="false"
          icon="sales"
          color="purple"
          :badge="formatCurrency(reportData.summary.total_refund_amount)"
          badge-type="negative"
          subtitle="Pengembalian dana pelanggan"
        />
        <MetricCard
          title="Selisih Kas Shift"
          :value="reportData.summary.shifts_with_discrepancy"
          :is-currency="false"
          icon="alert"
          color="indigo"
          subtitle="Sesi shift selisih kas fisik"
        />
      </div>

      <!-- Tab Navigation for Exception Types -->
      <div class="border-b border-slate-200 flex gap-2 overflow-x-auto scrollbar-none">
        <button
          type="button"
          @click="activeTab = 'void_items'"
          class="pb-3 px-4 text-xs font-bold transition border-b-2 whitespace-nowrap cursor-pointer"
          :class="activeTab === 'void_items' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800'"
        >
          Void Item Kasir ({{ reportData.void_items.length }})
        </button>
        <button
          type="button"
          @click="activeTab = 'cancelled_orders'"
          class="pb-3 px-4 text-xs font-bold transition border-b-2 whitespace-nowrap cursor-pointer"
          :class="activeTab === 'cancelled_orders' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800'"
        >
          Pesanan Dibatalkan ({{ reportData.cancelled_orders.length }})
        </button>
        <button
          type="button"
          @click="activeTab = 'refunds'"
          class="pb-3 px-4 text-xs font-bold transition border-b-2 whitespace-nowrap cursor-pointer"
          :class="activeTab === 'refunds' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800'"
        >
          Pengembalian Dana / Refund ({{ reportData.refunded_payments.length }})
        </button>
        <button
          type="button"
          @click="activeTab = 'shift_discrepancies'"
          class="pb-3 px-4 text-xs font-bold transition border-b-2 whitespace-nowrap cursor-pointer"
          :class="activeTab === 'shift_discrepancies' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800'"
        >
          Selisih Kasir ({{ reportData.shift_discrepancies.length }})
        </button>
        <button
          type="button"
          @click="activeTab = 'approvals'"
          class="pb-3 px-4 text-xs font-bold transition border-b-2 whitespace-nowrap cursor-pointer"
          :class="activeTab === 'approvals' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-800'"
        >
          Otorisasi Supervisor ({{ reportData.approval_requests.length }})
        </button>
      </div>

      <!-- Tab Content 1: Void Items -->
      <div v-if="activeTab === 'void_items'" class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs overflow-hidden">
        <h2 class="text-base font-bold text-slate-900 mb-4">Riwayat Pembatalan Item Kasir (Void Items)</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/70 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                <th class="py-3 px-4">No. Order & Cabang</th>
                <th class="py-3 px-4">Menu Dibatalkan</th>
                <th class="py-3 px-4 text-center">Qty</th>
                <th class="py-3 px-4 text-right">Nilai Void</th>
                <th class="py-3 px-4">Alasan Pembatalan</th>
                <th class="py-3 px-4">Kasir & Penyetuju</th>
                <th class="py-3 px-4">Waktu</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-if="reportData.void_items.length === 0">
                <td colspan="7" class="py-8 text-center text-slate-400">Tidak ada pembatalan item kasir pada rentang waktu ini.</td>
              </tr>
              <tr v-for="item in reportData.void_items" :key="item.id" class="hover:bg-slate-50/80 transition">
                <td class="py-3 px-4">
                  <div class="font-bold text-slate-800">{{ item.order_number }}</div>
                  <div class="text-[11px] text-slate-400">{{ item.outlet_name }}</div>
                </td>
                <td class="py-3 px-4 font-semibold text-slate-800">{{ item.product_name }}</td>
                <td class="py-3 px-4 text-center font-bold text-slate-700">{{ item.quantity }}</td>
                <td class="py-3 px-4 text-right font-black text-rose-600">{{ formatCurrency(item.total_price) }}</td>
                <td class="py-3 px-4 text-slate-600 italic">"{{ item.void_reason || 'Tanpa catatan' }}"</td>
                <td class="py-3 px-4 text-slate-700">
                  <div><span class="text-slate-400">Kasir:</span> {{ item.cashier_name || '-' }}</div>
                  <div class="text-[11px] text-blue-600 font-semibold"><span class="text-slate-400">Supervisor:</span> {{ item.voided_by_user || '-' }}</div>
                </td>
                <td class="py-3 px-4 text-slate-500 whitespace-nowrap">{{ new Date(item.voided_at).toLocaleString('id-ID') }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Tab Content 2: Cancelled Orders -->
      <div v-else-if="activeTab === 'cancelled_orders'" class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs overflow-hidden">
        <h2 class="text-base font-bold text-slate-900 mb-4">Riwayat Pembatalan Seluruh Tagihan (Void Order)</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/70 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                <th class="py-3 px-4">No. Order & Cabang</th>
                <th class="py-3 px-4">Kasir Pelaksana</th>
                <th class="py-3 px-4 text-right">Total Tagihan</th>
                <th class="py-3 px-4">Alasan Pembatalan</th>
                <th class="py-3 px-4">Waktu Batal</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-if="reportData.cancelled_orders.length === 0">
                <td colspan="5" class="py-8 text-center text-slate-400">Tidak ada pembatalan order tagihan pada rentang waktu ini.</td>
              </tr>
              <tr v-for="order in reportData.cancelled_orders" :key="order.id" class="hover:bg-slate-50/80 transition">
                <td class="py-3 px-4">
                  <div class="font-bold text-slate-800">{{ order.order_number }}</div>
                  <div class="text-[11px] text-slate-400">{{ order.outlet_name }}</div>
                </td>
                <td class="py-3 px-4 font-semibold text-slate-700">{{ order.cashier_name }}</td>
                <td class="py-3 px-4 text-right font-black text-rose-600">{{ formatCurrency(order.total_amount) }}</td>
                <td class="py-3 px-4 text-slate-600 italic">"{{ order.cancel_reason || 'Pesanan dibatalkan' }}"</td>
                <td class="py-3 px-4 text-slate-500 whitespace-nowrap">{{ new Date(order.cancelled_at).toLocaleString('id-ID') }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Tab Content 3: Refunds -->
      <div v-else-if="activeTab === 'refunds'" class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs overflow-hidden">
        <h2 class="text-base font-bold text-slate-900 mb-4">Riwayat Pengembalian Uang (Refund Payments)</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/70 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                <th class="py-3 px-4">No. Order & Cabang</th>
                <th class="py-3 px-4">Metode Bayar</th>
                <th class="py-3 px-4 text-right">Uang Terbayar Awal</th>
                <th class="py-3 px-4 text-right">Nominal Direfund</th>
                <th class="py-3 px-4">Alasan Refund</th>
                <th class="py-3 px-4">Otorisator Refund</th>
                <th class="py-3 px-4">Waktu Refund</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-if="reportData.refunded_payments.length === 0">
                <td colspan="7" class="py-8 text-center text-slate-400">Tidak ada transaksi refund pada periode ini.</td>
              </tr>
              <tr v-for="ref in reportData.refunded_payments" :key="ref.id" class="hover:bg-slate-50/80 transition">
                <td class="py-3 px-4">
                  <div class="font-bold text-slate-800">{{ ref.order_number }}</div>
                  <div class="text-[11px] text-slate-400">{{ ref.outlet_name }}</div>
                </td>
                <td class="py-3 px-4 font-semibold text-slate-700">{{ ref.payment_method }}</td>
                <td class="py-3 px-4 text-right text-slate-600">{{ formatCurrency(ref.amount_paid) }}</td>
                <td class="py-3 px-4 text-right font-black text-rose-600">{{ formatCurrency(ref.refunded_amount) }}</td>
                <td class="py-3 px-4 text-slate-600 italic">"{{ ref.refund_reason || 'Permintaan refund pelanggan' }}"</td>
                <td class="py-3 px-4 font-semibold text-blue-600">{{ ref.refunded_by_user || '-' }}</td>
                <td class="py-3 px-4 text-slate-500 whitespace-nowrap">{{ ref.refunded_at ? new Date(ref.refunded_at).toLocaleString('id-ID') : '-' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Tab Content 4: Shift Discrepancies -->
      <div v-else-if="activeTab === 'shift_discrepancies'" class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs overflow-hidden">
        <h2 class="text-base font-bold text-slate-900 mb-4">Investigasi Selisih Kasir (Shift Closing Discrepancies)</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/70 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                <th class="py-3 px-4">Shift ID & Cabang</th>
                <th class="py-3 px-4">Kasir</th>
                <th class="py-3 px-4 text-right">Ekspektasi Kas</th>
                <th class="py-3 px-4 text-right">Kas Fisik Dihitung</th>
                <th class="py-3 px-4 text-right">Selisih</th>
                <th class="py-3 px-4">Alasan Kasir</th>
                <th class="py-3 px-4">Waktu Tutup Shift</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-if="reportData.shift_discrepancies.length === 0">
                <td colspan="7" class="py-8 text-center text-emerald-600 font-semibold">Tidak ada selisih kas fisik register. Semua shift cocok (Rp 0).</td>
              </tr>
              <tr v-for="shift in reportData.shift_discrepancies" :key="shift.id" class="hover:bg-slate-50/80 transition">
                <td class="py-3 px-4">
                  <div class="font-bold text-slate-800">Shift #{{ shift.id }}</div>
                  <div class="text-[11px] text-slate-400">{{ shift.outlet_name }}</div>
                </td>
                <td class="py-3 px-4 font-semibold text-slate-700">{{ shift.cashier_name }}</td>
                <td class="py-3 px-4 text-right text-slate-600">{{ formatCurrency(shift.expected_ending_cash) }}</td>
                <td class="py-3 px-4 text-right font-bold text-slate-800">{{ formatCurrency(shift.actual_ending_cash) }}</td>
                <td class="py-3 px-4 text-right font-black" :class="shift.difference_amount < 0 ? 'text-rose-600' : 'text-emerald-600'">
                  {{ formatCurrency(shift.difference_amount) }}
                </td>
                <td class="py-3 px-4 text-slate-600 italic">"{{ shift.difference_reason || 'Tidak ada catatan' }}"</td>
                <td class="py-3 px-4 text-slate-500 whitespace-nowrap">{{ shift.closed_at ? new Date(shift.closed_at).toLocaleString('id-ID') : '-' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Tab Content 5: Supervisor Approvals -->
      <div v-else-if="activeTab === 'approvals'" class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs overflow-hidden">
        <h2 class="text-base font-bold text-slate-900 mb-4">Permintaan Otorisasi Supervisor Kasir (Approval Requests)</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-left border-collapse text-xs">
            <thead>
              <tr class="border-b border-slate-200 bg-slate-50/70 text-slate-600 font-bold uppercase tracking-wider text-[11px]">
                <th class="py-3 px-4">Jenis Aksi</th>
                <th class="py-3 px-4">Cabang</th>
                <th class="py-3 px-4">Pemohon</th>
                <th class="py-3 px-4">Penyetuju</th>
                <th class="py-3 px-4 text-center">Status</th>
                <th class="py-3 px-4">Alasan</th>
                <th class="py-3 px-4">Waktu</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-if="reportData.approval_requests.length === 0">
                <td colspan="7" class="py-8 text-center text-slate-400">Tidak ada permintaan otorisasi supervisor pada periode ini.</td>
              </tr>
              <tr v-for="appr in reportData.approval_requests" :key="appr.id" class="hover:bg-slate-50/80 transition">
                <td class="py-3 px-4 font-bold text-slate-800">{{ appr.action_type }}</td>
                <td class="py-3 px-4 text-slate-600">{{ appr.outlet_name }}</td>
                <td class="py-3 px-4 font-semibold text-slate-700">{{ appr.requested_by_user }}</td>
                <td class="py-3 px-4 font-semibold text-blue-600">{{ appr.approved_by_user || '-' }}</td>
                <td class="py-3 px-4 text-center">
                  <span
                    class="px-2.5 py-0.5 rounded-full text-[11px] font-bold"
                    :class="appr.status === 'APPROVED' ? 'bg-emerald-100 text-emerald-700' : appr.status === 'REJECTED' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-700'"
                  >
                    {{ appr.status }}
                  </span>
                </td>
                <td class="py-3 px-4 text-slate-600 italic">"{{ appr.reason || '-' }}"</td>
                <td class="py-3 px-4 text-slate-500 whitespace-nowrap">{{ new Date(appr.created_at).toLocaleString('id-ID') }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</template>
