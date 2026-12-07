<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm overflow-hidden flex flex-col my-auto border border-slate-100 animate-in fade-in zoom-in-95 duration-150">
      
      <!-- Top Action Bar -->
      <div class="p-4 bg-slate-900 text-white flex items-center justify-between print:hidden">
        <div class="flex items-center gap-2">
          <span class="text-teal-400 font-bold"><AppIcon name="chart-bar" class="w-5 h-5" /></span>
          <span class="text-xs font-bold uppercase tracking-wider">
            {{ isZReport ? 'Laporan Tutup Shift (Z-Report)' : 'Laporan Ringkasan Shift (X-Report)' }}
          </span>
        </div>
        <button
          type="button"
          @click="$emit('close')"
          class="text-slate-400 hover:text-white p-1 rounded-lg text-lg leading-none cursor-pointer"
        >
          
        </button>
      </div>

      <!-- Thermal Print Canvas -->
      <div id="shift-report" class="p-6 bg-slate-50/50 text-slate-800 font-mono text-xs leading-relaxed select-text">
        <!-- Header -->
        <div class="text-center pb-4 border-b border-dashed border-slate-300">
          <div class="font-extrabold text-base text-slate-900 uppercase">
            {{ summary?.shift?.outlet?.name || '-' }}
          </div>
          <div class="text-[11px] font-bold text-slate-600 mt-1 uppercase tracking-wider">
            {{ isZReport ? '*** Z-REPORT (CLOSING) ***' : '*** X-REPORT (MID-SHIFT) ***' }}
          </div>
        </div>

        <!-- Meta -->
        <div class="py-3 border-b border-dashed border-slate-300 space-y-1 text-[11px]">
          <div class="flex justify-between">
            <span class="text-slate-500">Shift ID</span>
            <span class="font-bold">#{{ summary?.shift?.id }} ({{ summary?.shift?.register?.register_number || 'REG-01' }})</span>
          </div>
          <div class="flex justify-between">
            <span class="text-slate-500">Kasir</span>
            <span class="font-bold">{{ summary?.shift?.user?.name || 'Kasir' }}</span>
          </div>
          <div class="flex justify-between">
            <span class="text-slate-500">Buka Shift</span>
            <span>{{ formatDate(summary?.shift?.opened_at) }}</span>
          </div>
          <div v-if="summary?.shift?.closed_at" class="flex justify-between">
            <span class="text-slate-500">Tutup Shift</span>
            <span>{{ formatDate(summary?.shift?.closed_at) }}</span>
          </div>
        </div>

        <!-- Sales Metrics -->
        <div class="py-3 border-b border-dashed border-slate-300 space-y-1.5 text-[11px]">
          <div class="font-bold text-slate-900 mb-1 uppercase tracking-wider text-[10px]">Ringkasan Penjualan</div>
          <div class="flex justify-between">
            <span class="text-slate-600">Total Transaksi</span>
            <span class="font-bold">{{ summary?.total_orders ?? 0 }} pesanan</span>
          </div>
          <div class="flex justify-between text-base font-extrabold text-slate-900 pt-1 border-t border-slate-200">
            <span>Total Omzet</span>
            <span>{{ formatCurrency(summary?.total_sales ?? 0) }}</span>
          </div>
        </div>

        <!-- Cash Drawer Movement -->
        <div class="py-3 border-b border-dashed border-slate-300 space-y-1.5 text-[11px]">
          <div class="font-bold text-slate-900 mb-1 uppercase tracking-wider text-[10px]">Rekonsiliasi Kas Laci (Drawer)</div>
          <div class="flex justify-between text-slate-600">
            <span>Modal Awal (Starting Cash)</span>
            <span>{{ formatCurrency(summary?.shift?.starting_cash ?? 0) }}</span>
          </div>
          <div class="flex justify-between text-emerald-700">
            <span>Kas Masuk (Cash In)</span>
            <span>+{{ formatCurrency(summary?.cash_in_total ?? 0) }}</span>
          </div>
          <div class="flex justify-between text-rose-700">
            <span>Kas Keluar (Cash Out)</span>
            <span>-{{ formatCurrency(summary?.cash_out_total ?? 0) }}</span>
          </div>
          <div class="flex justify-between font-bold text-slate-900 pt-1.5 border-t border-slate-200">
            <span>Ekspektasi Kas Sistem</span>
            <span>{{ formatCurrency(summary?.expected_cash ?? summary?.shift?.expected_ending_cash ?? 0) }}</span>
          </div>
          <div v-if="summary?.actual_cash !== null && summary?.actual_cash !== undefined" class="flex justify-between font-bold text-slate-900">
            <span>Hitungan Kas Fisik</span>
            <span>{{ formatCurrency(summary?.actual_cash) }}</span>
          </div>
          <div
            v-if="summary?.difference !== null && summary?.difference !== undefined"
            class="flex justify-between font-extrabold text-sm pt-1 border-t border-slate-200"
            :class="summary?.difference === 0 ? 'text-emerald-600' : (summary?.difference > 0 ? 'text-teal-600' : 'text-rose-600')"
          >
            <span>Selisih (Variance)</span>
            <span>{{ summary?.difference >= 0 ? '+' : '' }}{{ formatCurrency(summary?.difference) }}</span>
          </div>
          <div v-if="summary?.shift?.difference_reason" class="text-[10px] text-amber-700 italic mt-1">
            Alasan Selisih: {{ summary.shift.difference_reason }}
          </div>
        </div>

        <!-- Signatures Area for Z-Report -->
        <div class="pt-5 pb-2 grid grid-cols-2 gap-4 text-center text-[10px] text-slate-500">
          <div>
            <div class="h-10 border-b border-slate-300"></div>
            <div class="mt-1 font-semibold text-slate-700">Kasir</div>
          </div>
          <div>
            <div class="h-10 border-b border-slate-300"></div>
            <div class="mt-1 font-semibold text-slate-700">Store Manager</div>
          </div>
        </div>
      </div>

      <!-- Actions -->
      <div class="p-4 bg-slate-50 border-t border-slate-100 flex gap-2.5 print:hidden">
        <button
          type="button"
          @click="printReport"
          class="flex-1 py-3 bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold rounded-xl flex items-center justify-center gap-2 transition cursor-pointer"
        >
          <span><AppIcon name="printer" class="w-4 h-4" /></span>
          <span>Cetak Laporan</span>
        </button>
        <button
          type="button"
          @click="$emit('close')"
          class="px-5 py-3 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer"
        >
          Tutup
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
  show: boolean
  summary: any
}>()

defineEmits<{
  (e: 'close'): void
}>()

const isZReport = computed(() => props.summary?.shift?.status === 'CLOSED')

function printReport() {
  window.print()
}

function formatDate(dateStr?: string) {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v || 0)
</script>

<style>
@media print {
  body * {
    visibility: hidden;
  }
  #shift-report, #shift-report * {
    visibility: visible;
  }
  #shift-report {
    position: absolute;
    left: 0;
    top: 0;
    width: 80mm;
    margin: 0;
    padding: 10px;
    background: white !important;
  }
}
</style>
