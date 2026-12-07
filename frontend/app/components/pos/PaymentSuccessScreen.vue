<template>
  <transition
    enter-active-class="transition-all duration-200"
    enter-from-class="opacity-0 scale-95"
    enter-to-class="opacity-100 scale-100"
    leave-active-class="transition-all duration-150"
    leave-from-class="opacity-100"
    leave-to-class="opacity-0 scale-95"
  >
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-emerald-950/80 backdrop-blur-sm p-4">
      <div class="bg-white rounded-3xl shadow-2xl w-full max-w-md overflow-hidden">
        <!-- Success header -->
        <div class="bg-gradient-to-b from-emerald-500 to-emerald-600 text-white px-6 pt-8 pb-6 text-center relative overflow-hidden">
          <div class="absolute -top-8 -right-8 w-32 h-32 rounded-full bg-white/10"></div>
          <div class="absolute -bottom-10 -left-6 w-28 h-28 rounded-full bg-white/10"></div>

          <div class="relative">
            <div class="mx-auto w-20 h-20 rounded-full bg-white flex items-center justify-center shadow-lg mb-4">
              <svg class="w-11 h-11 text-emerald-500" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
            </div>
            <h2 class="text-2xl font-black tracking-tight">Pembayaran Berhasil!</h2>
            <p class="text-emerald-100 text-sm mt-1">{{ order?.order_number ?? '' }}</p>
          </div>
        </div>

        <!-- Body -->
        <div class="p-6">
          <!-- Change (kembalian) besar -->
          <div class="text-center mb-5">
            <p class="text-xs font-bold uppercase tracking-widest text-slate-400">Kembalian</p>
            <p class="text-5xl font-black text-emerald-600 mt-1">{{ formatCurrency(change) }}</p>
          </div>

          <!-- Payment breakdown -->
          <div v-if="paymentLines.length" class="rounded-2xl bg-slate-50 border border-slate-100 divide-y divide-slate-100 mb-5">
            <div
              v-for="(line, idx) in paymentLines"
              :key="idx"
              class="flex items-center justify-between px-4 py-2.5 text-sm"
            >
              <span class="font-semibold text-slate-700">{{ line.method_name }}</span>
              <span class="font-extrabold text-slate-900">{{ formatCurrency(line.amount) }}</span>
            </div>
            <div class="flex items-center justify-between px-4 py-2.5 text-sm bg-teal-50/60">
              <span class="font-bold text-teal-700">Total Dibayar</span>
              <span class="font-black text-teal-700">{{ formatCurrency(total) }}</span>
            </div>
          </div>

          <!-- Actions -->
          <div class="space-y-2.5">
            <button
              type="button"
              @click="$emit('print')"
              class="w-full py-3.5 bg-slate-900 hover:bg-slate-800 text-white rounded-2xl font-extrabold text-sm transition-colors cursor-pointer flex items-center justify-center gap-2"
            >
              <AppIcon name="receipt" class="w-4 h-4" /> Lihat & Cetak Struk
            </button>
            <button
              type="button"
              @click="$emit('done')"
              class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-2xl font-extrabold text-sm transition-colors cursor-pointer"
            >
               Transaksi Baru
            </button>
          </div>
        </div>
      </div>
    </div>
  </transition>
</template>

<script setup lang="ts">
defineProps<{
  show: boolean
  order?: any
  change: number
  paymentLines?: Array<{ method_name: string; amount: number }>
  total: number
}>()

defineEmits(['done', 'print'])

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v || 0)
</script>
