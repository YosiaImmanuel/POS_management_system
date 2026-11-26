<template>
  <!-- Open Shift Modal -->
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-8">
      <h2 class="text-2xl font-bold text-slate-800 mb-2">Buka Shift Kasir</h2>
      <p class="text-slate-500 mb-6">Masukkan jumlah uang modal awal di laci kasir.</p>

      <div class="mb-6">
        <label class="block text-sm font-medium text-slate-700 mb-2">Modal Awal (Rp)</label>
        <input
          v-model.number="startingCash"
          type="number"
          min="0"
          step="1000"
          class="w-full border-2 border-slate-200 rounded-xl px-4 py-3 text-2xl font-bold text-slate-800 focus:border-teal-500 focus:outline-none"
          placeholder="0"
        />
      </div>

      <!-- Quick amount buttons -->
      <div class="grid grid-cols-3 gap-2 mb-6">
        <button
          v-for="amount in quickAmounts"
          :key="amount"
          @click="startingCash = amount"
          class="py-3 border-2 border-slate-200 rounded-xl font-semibold text-slate-700 hover:border-teal-400 hover:bg-teal-50 transition-colors"
        >
          {{ formatCurrency(amount) }}
        </button>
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
          @click="openShift"
          :disabled="loading"
          class="flex-1 py-3 bg-teal-600 text-white rounded-xl font-semibold hover:bg-teal-700 disabled:opacity-50 transition-colors"
        >
          <span v-if="loading">Membuka...</span>
          <span v-else>Buka Shift</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { usePosShiftStore } from '~/stores/usePosShiftStore'

const props = defineProps<{ show: boolean; registerId: number | null }>()
const emit = defineEmits(['close', 'opened'])

const shiftStore = usePosShiftStore()
const { $api } = useNuxtApp()

const startingCash = ref(0)
const loading = ref(false)
const error = ref('')
const quickAmounts = [100000, 200000, 500000, 1000000, 2000000, 5000000]

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v)

async function openShift() {
  if (!props.registerId) {
    error.value = 'Register kasir tidak ditemukan untuk outlet ini. Tambahkan lewat menu "Perangkat Register".'
    return
  }
  loading.value = true
  error.value = ''
  try {
    const data = await $api('/pos/shifts/open', {
      method: 'POST',
      body: { register_id: props.registerId, starting_cash: startingCash.value },
    })
    shiftStore.setShift(data.data)
    emit('opened', data.data)
    emit('close')
  } catch (e: any) {
    error.value = e?.data?.message ?? 'Gagal membuka shift.'
  } finally {
    loading.value = false
  }
}
</script>
