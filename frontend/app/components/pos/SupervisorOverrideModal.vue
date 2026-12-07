<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
      <div class="flex items-center gap-3 mb-6">
        <div class="w-10 h-10 bg-red-100 rounded-xl flex items-center justify-center">
          <span class="text-red-600 text-xl"><AppIcon name="lock" class="w-4 h-4" /></span>
        </div>
        <div>
          <h2 class="font-bold text-slate-800">Otorisasi Supervisor</h2>
          <p class="text-sm text-slate-500">{{ actionLabel }}</p>
        </div>
      </div>

      <p class="text-xs text-slate-500 mb-3">
        Masukkan PIN 6 digit atasan (Store Manager / Superadmin) yang berwenang.
        Sistem akan mencari otomatis pemilik PIN tersebut.
      </p>

      <div class="mb-4">
        <label class="block text-sm font-medium text-slate-700 mb-2">PIN Supervisor</label>
        <input
          ref="pinInput"
          v-model="pin"
          type="password"
          inputmode="numeric"
          maxlength="6"
          autocomplete="off"
          class="w-full border-2 border-slate-200 rounded-xl px-4 py-3 font-mono text-2xl tracking-[0.5em] text-center focus:border-red-400 focus:outline-none"
          placeholder="••••••"
          @keyup.enter="verify"
        />
      </div>

      <div v-if="error" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm">
        {{ error }}
      </div>

      <div class="flex gap-3">
        <button
          type="button"
          @click="$emit('close')"
          class="flex-1 py-3 border-2 border-slate-200 rounded-xl font-semibold text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer"
        >
          Batal
        </button>
        <button
          type="button"
          @click="verify"
          :disabled="loading || pin.length !== 6"
          class="flex-1 py-3 bg-red-600 text-white rounded-xl font-semibold hover:bg-red-700 disabled:opacity-50 transition-colors cursor-pointer"
        >
          <span v-if="loading">Memverifikasi...</span>
          <span v-else>Otorisasi</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, nextTick } from 'vue'

const props = defineProps<{
  show: boolean
  actionType: 'VOID_ORDER' | 'VOID_ITEM' | 'REFUND' | 'MANUAL_DISCOUNT' | 'CASH_OUT'
}>()
const emit = defineEmits(['close', 'authorized'])

const { $api } = useNuxtApp()
const { user } = useAuth()

const pin = ref('')
const loading = ref(false)
const error = ref('')
const pinInput = ref<HTMLInputElement | null>(null)

const actionLabels: Record<string, string> = {
  VOID_ORDER:      'Batalkan pesanan memerlukan izin supervisor.',
  VOID_ITEM:       'Batalkan item pesanan memerlukan izin supervisor.',
  REFUND:          'Proses refund memerlukan izin supervisor.',
  MANUAL_DISCOUNT: 'Diskon manual memerlukan izin supervisor.',
  CASH_OUT:        'Kas keluar memerlukan izin supervisor.',
}

const actionLabel = computed(() => actionLabels[props.actionType] ?? 'Aksi sensitif ini memerlukan otorisasi.')

watch(() => props.show, (open) => {
  if (open) {
    pin.value = ''
    error.value = ''
    nextTick(() => pinInput.value?.focus())
  }
})

async function verify() {
  if (pin.value.length !== 6) return
  loading.value = true
  error.value = ''

  try {
    // Endpoint ini mencari supervisor otomatis dari PIN (tanpa perlu ID user):
    // memvalidasi pin_hash + permission auth:supervisor_override + akses outlet.
    const res = await $api('/auth/verify-supervisor', {
      method: 'POST',
      body: {
        pin: pin.value,
        action_type: props.actionType,
        outlet_id: user.value?.active_outlet?.id ?? undefined,
      },
    })

    // Kirim kredensial supervisor: endpoint aksi sensitif (mis. void order)
    // memverifikasi ulang PIN + permission supervisor di sisi backend.
    emit('authorized', {
      supervisor_user_id: res.data.supervisor_id,
      pin: pin.value,
      supervisor: {
        id: res.data.supervisor_id,
        name: res.data.supervisor_name,
      },
    })
    emit('close')
    pin.value = ''
  } catch (e: any) {
    error.value = e?.data?.message ?? 'PIN supervisor tidak valid atau tidak berwenang.'
  } finally {
    loading.value = false
  }
}
</script>
