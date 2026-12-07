<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
      <h2 class="text-2xl font-bold text-slate-800 mb-2">Tutup Shift</h2>
      <p class="text-slate-500 mb-1 text-sm">Hitung uang fisik di laci kasir, lalu input di bawah.</p>
      <p class="text-amber-600 text-xs mb-6 font-medium">
        <AppIcon name="alert" class="w-4 h-4" /> Jangan cek jumlah sistem sebelum menghitung uang fisik.
      </p>

      <div class="mb-6">
        <label class="block text-sm font-medium text-slate-700 mb-2">Uang Fisik Aktual (Rp)</label>
        <input
          v-model.number="actualCash"
          type="number"
          min="0"
          class="w-full border-2 border-slate-200 rounded-xl px-4 py-3 text-2xl font-bold text-slate-800 focus:border-teal-500 focus:outline-none"
          placeholder="0"
        />
      </div>

      <div class="mb-6">
        <label class="block text-sm font-medium text-slate-700 mb-2">Keterangan (opsional)</label>
        <input
          v-model="reason"
          type="text"
          class="w-full border-2 border-slate-200 rounded-xl px-4 py-3 text-slate-800 focus:border-teal-500 focus:outline-none"
          placeholder="Alasan selisih jika ada..."
        />
      </div>

      <div v-if="error" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm">
        {{ error }}
      </div>

      <div class="flex gap-3">
        <button
          @click="$emit('close')"
          class="flex-1 py-3 border-2 border-slate-200 rounded-xl font-semibold text-slate-700 hover:bg-slate-50 transition-colors"
        >
          Batal
        </button>
        <button
          @click="closeShift"
          :disabled="loading"
          class="flex-1 py-3 bg-red-600 text-white rounded-xl font-semibold hover:bg-red-700 disabled:opacity-50 transition-colors"
        >
          <span v-if="loading">Menutup...</span>
          <span v-else>Tutup Shift</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { usePosShiftStore } from '~/stores/usePosShiftStore'

const props = defineProps<{ show: boolean; shiftId: number }>()
const emit = defineEmits(['close', 'closed'])

const shiftStore = usePosShiftStore()
const { $api } = useNuxtApp()

const actualCash = ref(0)
const reason = ref('')
const loading = ref(false)
const error = ref('')

async function closeShift() {
  loading.value = true
  error.value = ''
  try {
    const data = await $api('/pos/shifts/close', {
      method: 'POST',
      body: {
        shift_id: props.shiftId,
        actual_ending_cash: actualCash.value,
        difference_reason: reason.value,
      },
    })
    shiftStore.clearShift()
    emit('closed', data.data)
    emit('close')
  } catch (e: any) {
    error.value = e?.data?.message ?? 'Gagal menutup shift.'
  } finally {
    loading.value = false
  }
}
</script>
