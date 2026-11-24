<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col border border-slate-100 animate-in fade-in zoom-in-95 duration-150">
      <!-- Header -->
      <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
        <div class="flex items-center gap-2.5">
          <div
            class="w-8 h-8 rounded-xl flex items-center justify-center font-bold text-sm"
            :class="type === 'CASH_IN' ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600'"
          >
            {{ type === 'CASH_IN' ? '📥' : '📤' }}
          </div>
          <div>
            <h3 class="font-bold text-slate-900 text-base">
              {{ type === 'CASH_IN' ? 'Kas Masuk (Cash In)' : 'Kas Keluar (Cash Out)' }}
            </h3>
            <p class="text-xs text-slate-500">Catat transaksi kas operasional kasir</p>
          </div>
        </div>
        <button
          type="button"
          @click="$emit('close')"
          class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 transition cursor-pointer"
        >
          ✕
        </button>
      </div>

      <!-- Form Body -->
      <form @submit.prevent="submit" class="p-5 space-y-4">
        <!-- Type Selection Toggle -->
        <div class="grid grid-cols-2 gap-2 bg-slate-100 p-1.5 rounded-xl">
          <button
            type="button"
            @click="type = 'CASH_IN'"
            class="py-2 text-xs font-bold rounded-lg transition"
            :class="type === 'CASH_IN' ? 'bg-white text-emerald-600 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
          >
            📥 Kas Masuk (+)
          </button>
          <button
            type="button"
            @click="type = 'CASH_OUT'"
            class="py-2 text-xs font-bold rounded-lg transition"
            :class="type === 'CASH_OUT' ? 'bg-white text-rose-600 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
          >
            📤 Kas Keluar (−)
          </button>
        </div>

        <!-- Amount -->
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Nominal Tunai (Rp) *</label>
          <div class="relative">
            <span class="absolute left-3.5 top-2.5 text-slate-400 font-bold text-sm">Rp</span>
            <input
              v-model.number="amount"
              type="number"
              min="1"
              required
              placeholder="0"
              class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-11 pr-4 py-2.5 text-base font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
              autofocus
            />
          </div>
          <!-- Quick Amount Buttons -->
          <div class="flex gap-2 mt-2">
            <button
              v-for="preset in [20000, 50000, 100000, 200000]"
              :key="preset"
              type="button"
              @click="amount = preset"
              class="px-2.5 py-1 bg-slate-100 hover:bg-blue-50 hover:text-blue-600 text-slate-600 text-xs font-semibold rounded-lg transition"
            >
              {{ (preset / 1000) }}rb
            </button>
          </div>
        </div>

        <!-- Reason -->
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan / Alasan *</label>
          <input
            v-model="reason"
            type="text"
            required
            placeholder="Contoh: Tambah modal koin, Beli es batu, dsb."
            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
          />
        </div>

        <div v-if="error" class="p-3 bg-rose-50 text-rose-600 text-xs rounded-xl font-medium">
          {{ error }}
        </div>

        <div class="pt-2 flex gap-2.5">
          <button
            type="button"
            @click="$emit('close')"
            class="flex-1 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold rounded-xl transition"
          >
            Batal
          </button>
          <button
            type="submit"
            :disabled="loading || amount <= 0 || !reason.trim()"
            class="flex-1 py-2.5 text-white text-xs font-bold rounded-xl shadow-xs transition disabled:opacity-50 cursor-pointer"
            :class="type === 'CASH_IN' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700'"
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
