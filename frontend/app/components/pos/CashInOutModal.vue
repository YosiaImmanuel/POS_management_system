<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col border border-slate-200 p-6">
      <!-- Title & Subtitle + Close Button -->
      <div class="flex items-start justify-between mb-5">
        <div>
          <h3 class="font-bold text-slate-900 text-lg leading-tight">
            {{ type === 'CASH_IN' ? 'Kas Masuk' : 'Kas Keluar' }}
          </h3>
          <p class="text-xs text-slate-500 mt-1">Catat transaksi kas operasional kasir</p>
        </div>
        <button
          type="button"
          @click="$emit('close')"
          class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer"
        >
          <AppIcon name="x" class="w-4 h-4" />
        </button>
      </div>

      <!-- Form Body -->
      <form @submit.prevent="submit" class="space-y-4">
        <!-- Type Selection Toggle -->
        <div class="grid grid-cols-2 gap-2 bg-slate-100 p-1 rounded-lg border border-slate-200/60">
          <button
            type="button"
            @click="type = 'CASH_IN'"
            class="py-2 text-xs font-semibold rounded-md transition cursor-pointer"
            :class="type === 'CASH_IN' ? 'bg-white text-teal-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
          >
            Kas Masuk
          </button>
          <button
            type="button"
            @click="type = 'CASH_OUT'"
            class="py-2 text-xs font-semibold rounded-md transition cursor-pointer"
            :class="type === 'CASH_OUT' ? 'bg-white text-rose-600 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
          >
            Kas Keluar
          </button>
        </div>

        <!-- Amount -->
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1.5">Nominal Tunai*</label>
          <div class="relative">
            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 font-semibold text-sm">Rp</span>
            <input
              v-model.number="amount"
              type="number"
              min="1"
              required
              placeholder="0"
              class="w-full bg-white border border-slate-200 rounded-lg pl-10 pr-3.5 py-2 text-sm font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500"
              autofocus
            />
          </div>
        </div>

        <!-- Reason -->
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1.5">Keterangan*</label>
          <input
            v-model="reason"
            type="text"
            required
            placeholder="Keterangan.."
            class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500"
          />
        </div>

        <div v-if="error" class="p-3 bg-rose-50 border border-rose-200 text-rose-600 text-xs rounded-lg font-medium">
          {{ error }}
        </div>

        <!-- Footer Actions -->
        <div class="pt-2 grid grid-cols-2 gap-3">
          <button
            type="button"
            @click="$emit('close')"
            class="py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition cursor-pointer"
          >
            Batal
          </button>
          <button
            type="submit"
            :disabled="loading || amount <= 0 || !reason.trim()"
            class="py-2.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-lg shadow-xs transition disabled:opacity-50 cursor-pointer"
          >
            {{ loading ? 'Menyimpan...' : 'Simpan Transaksi Kas' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'

const props = defineProps<{
  show: boolean
  shiftId: number
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'saved', transaction: any): void
}>()

const { $api } = useNuxtApp()

const type = ref<'CASH_IN' | 'CASH_OUT'>('CASH_OUT')
const amount = ref<number>(0)
const reason = ref('')
const loading = ref(false)
const error = ref('')

async function submit() {
  if (amount.value <= 0 || !reason.value.trim() || !props.shiftId) return
  loading.value = true
  error.value = ''

  try {
    const res = await $api('/pos/shifts/cash-transaction', {
      method: 'POST',
      body: {
        shift_id: props.shiftId,
        type: type.value,
        amount: amount.value,
        reason: reason.value.trim(),
      },
    })
    emit('saved', res.data)
    emit('close')
    amount.value = 0
    reason.value = ''
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal mencatat transaksi kas.'
  } finally {
    loading.value = false
  }
}
</script>
