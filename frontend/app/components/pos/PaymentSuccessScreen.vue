<template>
  <transition
    enter-active-class="transition-all duration-200"
    enter-from-class="opacity-0 scale-95"
    enter-to-class="opacity-100 scale-100"
    leave-active-class="transition-all duration-150"
    leave-from-class="opacity-100"
    leave-to-class="opacity-0 scale-95"
  >
    <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
      <div
        role="dialog"
        aria-modal="true"
        aria-labelledby="payment-success-title"
        class="bg-white rounded-2xl shadow-2xl w-full max-w-lg px-8 py-10 text-center"
      >
        <div class="mx-auto w-20 h-20 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center mb-5">
          <AppIcon name="check" class="w-12 h-12" />
        </div>

        <h2 id="payment-success-title" class="text-xl font-bold text-slate-900 mb-20">Pembayaran Berhasil!</h2>

        <div class="grid grid-cols-2 gap-3">
          <button
            type="button"
            @click="$emit('print')"
            class="inline-flex items-center justify-center gap-2 px-3 py-3 border border-slate-200 bg-white rounded-xl text-xs sm:text-sm font-semibold text-slate-700 hover:bg-slate-50 transition cursor-pointer"
          >
            <AppIcon name="receipt" class="w-4 h-4 shrink-0" />
            <span>Lihat &amp; Cetak Struk</span>
          </button>
          <button
            type="button"
            @click="$emit('done')"
            class="px-3 py-3 bg-teal-600 hover:bg-teal-700 text-white rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer"
          >
            Transaksi Baru
          </button>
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
</script>
