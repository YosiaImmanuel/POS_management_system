<template>
  <!-- z-[60]: harus di atas modal Pesanan Aktif (z-50) yang membuka struk riwayat. -->
  <div v-if="show" class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/75 backdrop-blur-xs p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm overflow-hidden flex flex-col my-auto border border-slate-100 animate-in fade-in zoom-in-95 duration-150">
      
      <!-- Top Action Bar (Screen Only) -->
      <div class="p-4 bg-slate-900 text-white flex items-center justify-between print:hidden">
        <div class="flex items-center gap-2">
          <span class="text-emerald-400 font-bold"></span>
          <span class="text-xs font-bold uppercase tracking-wider">Transaksi Berhasil</span>
        </div>
        <button
          type="button"
          @click="$emit('close')"
          class="text-slate-400 hover:text-white p-1 rounded-lg text-lg leading-none cursor-pointer"
        >
          
        </button>
      </div>

      <!-- Thermal Receipt Canvas -->
      <div id="thermal-receipt" class="p-6 bg-amber-50/20 text-slate-800 font-mono text-xs leading-relaxed select-text">
        <!-- Store Brand Header -->
        <div class="text-center pb-4 border-b border-dashed border-slate-300">
          <div class="font-extrabold text-base tracking-wide text-slate-900 uppercase">
            {{ receiptData?.outlet?.name || '-' }}
          </div>
          <div class="text-[11px] text-slate-600 mt-1">
            {{ receiptData?.outlet?.address || 'Jl. Jend. Sudirman Kav. 52, SCBD' }}
          </div>
          <div class="text-[11px] text-slate-500">
            Telp: {{ receiptData?.outlet?.phone || '021-5551234' }}
          </div>
        </div>

        <!-- Meta Info -->
        <div class="py-3 border-b border-dashed border-slate-300 space-y-1 text-[11px]">
          <div class="flex justify-between">
            <span class="text-slate-500">No. Order</span>
            <span class="font-bold text-slate-900">{{ receiptData?.order_number || '-' }}</span>
          </div>
          <div class="flex justify-between">
            <span class="text-slate-500">Waktu</span>
            <span>{{ formatDate(receiptData?.created_at) }}</span>
          </div>
          <div class="flex justify-between">
            <span class="text-slate-500">Kasir / Reg</span>
            <span>{{ receiptData?.cashier?.name || 'Kasir' }} (REG-01)</span>
          </div>
          <div class="flex justify-between">
            <span class="text-slate-500">Tipe Layanan</span>
            <span class="font-semibold uppercase">{{ receiptData?.order_type || 'TAKE_AWAY' }}</span>
          </div>
          <div v-if="receiptData?.customer" class="flex justify-between">
            <span class="text-slate-500">Pelanggan</span>
            <span class="font-bold text-teal-700">{{ receiptData.customer.name }}</span>
          </div>
        </div>

        <!-- Items Table -->
        <div class="py-3 border-b border-dashed border-slate-300 space-y-2">
          <div v-for="(item, idx) in receiptData?.items || []" :key="idx" class="space-y-0.5">
            <div class="flex justify-between font-bold text-slate-900">
              <span class="flex-1 pr-2 truncate">{{ item.product?.name || item.name || 'Produk' }}</span>
              <span class="shrink-0">{{ formatCurrency(item.total_price || (item.unit_price * item.quantity)) }}</span>
            </div>
            <div class="text-[10px] text-slate-500 flex justify-between">
              <span>{{ item.quantity }} x {{ formatCurrency(item.unit_price) }}</span>
              <span v-if="item.variant?.variant_name">({{ item.variant.variant_name }})</span>
            </div>
            <!-- Modifiers -->
            <div v-if="item.modifiers?.length" class="text-[10px] text-teal-600 pl-2">
              <div v-for="m in item.modifiers" :key="m.id">
                + {{ m.name }} ({{ formatCurrency(m.price) }})
              </div>
            </div>
            <div v-if="item.notes" class="text-[10px] text-amber-700 italic pl-2">
              Catatan: {{ item.notes }}
            </div>
          </div>
        </div>

        <!-- Totals Calculation -->
        <div class="py-3 border-b border-dashed border-slate-300 space-y-1.5 text-[11px]">
          <div class="flex justify-between text-slate-600">
            <span>Subtotal</span>
            <span>{{ formatCurrency(receiptData?.subtotal || 0) }}</span>
          </div>
          <div v-if="receiptData?.discount_amount > 0" class="flex justify-between text-rose-600 font-semibold">
            <span>Diskon</span>
            <span>-{{ formatCurrency(receiptData.discount_amount) }}</span>
          </div>
          <div v-if="receiptData?.tax_amount > 0" class="flex justify-between text-slate-600">
            <span>PPN (11%)</span>
            <span>{{ formatCurrency(receiptData.tax_amount) }}</span>
          </div>
          <div v-if="receiptData?.service_charge_amount > 0" class="flex justify-between text-slate-600">
            <span>Service Charge</span>
            <span>{{ formatCurrency(receiptData.service_charge_amount) }}</span>
          </div>
          <div v-if="receiptData?.rounding_amount" class="flex justify-between text-slate-400 text-[10px]">
            <span>Pembulatan</span>
            <span>{{ formatCurrency(receiptData.rounding_amount) }}</span>
          </div>
          <div class="flex justify-between text-base font-extrabold text-slate-950 pt-2 border-t border-slate-200">
            <span>TOTAL</span>
            <span>{{ formatCurrency(receiptData?.total_amount || 0) }}</span>
          </div>
        </div>

        <!-- Payments Section -->
        <div class="py-3 border-b border-dashed border-slate-300 space-y-1 text-[11px]">
          <div v-for="(p, pidx) in receiptData?.payments || []" :key="pidx" class="flex justify-between">
            <span class="text-slate-600">{{ p.payment_method?.name || 'Pembayaran' }}</span>
            <span class="font-bold">{{ formatCurrency(p.amount_paid) }}</span>
          </div>
          <div class="flex justify-between font-bold text-emerald-700 pt-1">
            <span>Kembalian</span>
            <span>{{ formatCurrency(changeAmount) }}</span>
          </div>
        </div>

        <!-- Footer Thank You Note -->
        <div class="text-center pt-4 space-y-1 text-[10px] text-slate-500">
          <p class="font-bold text-slate-700">*** TERIMA KASIH ATAS KUNJUNGAN ANDA ***</p>
          <p>Kritik & Saran: info@nusantarabistro.com</p>
          <p class="text-[9px] text-slate-400 font-sans mt-2">Powered by POS Restaurant System</p>
        </div>
      </div>

      <!-- Action Buttons (Screen Only) -->
      <div class="p-4 bg-slate-50 border-t border-slate-100 flex gap-2.5 print:hidden">
        <button
          type="button"
          @click="printReceipt"
          class="flex-1 py-3 bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold rounded-xl flex items-center justify-center gap-2 shadow-sm transition cursor-pointer"
        >
          <span><AppIcon name="printer" class="w-4 h-4" /></span>
          <span>Cetak Struk Thermal</span>
        </button>
        <button
          type="button"
          @click="$emit('close')"
          class="px-5 py-3 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold rounded-xl transition cursor-pointer"
        >
          Selesai
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{
  show: boolean
  receiptData: any
  change?: number
}>()

const emit = defineEmits<{
  (e: 'close'): void
}>()

const changeAmount = computed(() => {
  if (props.change !== undefined) return props.change
  const payments = props.receiptData?.payments || []
  return payments.reduce((sum: number, p: any) => sum + (parseFloat(p.change_returned) || 0), 0)
})

function printReceipt() {
  window.print()
}

function formatDate(dateStr?: string) {
  if (!dateStr) return new Date().toLocaleString('id-ID')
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
  #thermal-receipt, #thermal-receipt * {
    visibility: visible;
  }
  #thermal-receipt {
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
