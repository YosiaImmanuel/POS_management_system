<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
      <div class="flex items-center gap-3 mb-6">
        <div class="w-10 h-10 bg-red-100 rounded-xl flex items-center justify-center">
          <span class="text-red-600 text-xl">🔒</span>
        </div>
        <div>
          <h2 class="font-bold text-gray-800">Otorisasi Supervisor</h2>
          <p class="text-sm text-gray-500">{{ actionLabel }}</p>
        </div>
      </div>

      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-2">ID Supervisor</label>
        <input
          v-model="supervisorId"
          type="number"
          class="w-full border-2 border-gray-200 rounded-xl px-4 py-3 focus:border-red-400 focus:outline-none"
          placeholder="Masukkan ID pengguna supervisor"
        />
      </div>

      <div class="mb-6">
        <label class="block text-sm font-medium text-gray-700 mb-2">PIN Supervisor</label>
        <input
          v-model="pin"
          type="password"
          maxlength="6"
          class="w-full border-2 border-gray-200 rounded-xl px-4 py-3 font-mono text-xl tracking-widest focus:border-red-400 focus:outline-none"
          placeholder="••••••"
          @keyup.enter="verify"
        />
      </div>

      <div v-if="error" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm">
        {{ error }}
      </div>

      <div class="flex gap-3">
        <button
          @click="$emit('close')"
          class="flex-1 py-3 border-2 border-gray-200 rounded-xl font-semibold text-gray-700 hover:bg-gray-50 transition-colors"
        >
          Batal
        </button>
        <button
          @click="verify"
          :disabled="loading || !supervisorId || !pin"
          class="flex-1 py-3 bg-red-600 text-white rounded-xl font-semibold hover:bg-red-700 disabled:opacity-50 transition-colors"
        >
          <span v-if="loading">Memverifikasi...</span>
          <span v-else>Otorisasi</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'

const props = defineProps<{
  show: boolean
  actionType: 'VOID_ORDER' | 'REFUND' | 'MANUAL_DISCOUNT' | 'CASH_OUT'
}>()
const emit = defineEmits(['close', 'authorized'])

const { $api } = useNuxtApp()

const supervisorId = ref<number | null>(null)
const pin = ref('')
const loading = ref(false)
const error = ref('')

const actionLabels: Record<string, string> = {
  VOID_ORDER:      'Batalkan pesanan memerlukan izin supervisor.',
  REFUND:          'Proses refund memerlukan izin supervisor.',
  MANUAL_DISCOUNT: 'Diskon manual memerlukan izin supervisor.',
  CASH_OUT:        'Kas keluar memerlukan izin supervisor.',
}

const actionLabel = computed(() => actionLabels[props.actionType] ?? 'Aksi sensitif ini memerlukan otorisasi.')

async function verify() {
  if (!supervisorId.value || !pin.value) return
  loading.value = true
  error.value = ''

  try {
    const data = await $api('/pos/approvals/authorize-in-place', {
      method: 'POST',
      body: {
        supervisor_user_id: supervisorId.value,
        pin: pin.value,
        action_type: props.actionType,
      },
    })
    emit('authorized', data)
    emit('close')
    pin.value = ''
    supervisorId.value = null
  } catch (e: any) {
    error.value = e?.data?.message ?? 'Otorisasi gagal.'
  } finally {
    loading.value = false
  }
}
</script>
