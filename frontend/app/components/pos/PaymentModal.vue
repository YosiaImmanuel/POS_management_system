<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl p-6 max-h-[90vh] overflow-y-auto">
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-bold text-gray-800">Proses Pembayaran</h2>
        <button @click="$emit('close')" class="text-gray-400 hover:text-gray-700 text-2xl">✕</button>
      </div>

      <!-- Order total -->
      <div class="bg-blue-600 text-white rounded-2xl p-5 mb-6 text-center">
        <div class="text-sm opacity-80 mb-1">Total Tagihan</div>
        <div class="text-5xl font-extrabold tracking-tight">{{ formatCurrency(totalAmount) }}</div>
      </div>

      <!-- Payment methods -->
      <div class="mb-5">
        <h3 class="font-semibold text-gray-700 mb-3">Metode Pembayaran</h3>
        <div class="grid grid-cols-3 gap-2">
          <button
            v-for="method in paymentMethods"
            :key="method.id"
            @click="selectMethod(method)"
            class="py-3 px-2 border-2 rounded-xl font-medium transition-colors text-sm"
            :class="selectedMethod?.id === method.id
              ? 'border-blue-500 bg-blue-50 text-blue-700'
              : 'border-gray-200 text-gray-700 hover:border-blue-300'"
          >
            {{ method.name }}
          </button>
        </div>
      </div>

      <!-- Cash Input with quick amounts -->
      <template v-if="selectedMethod?.is_cash">
        <div class="mb-4">
          <label class="block text-sm font-medium text-gray-700 mb-2">Uang Diterima (Rp)</label>
          <input
            v-model.number="cashReceived"
            type="number"
            class="w-full border-2 border-gray-200 rounded-xl px-4 py-3 text-2xl font-bold text-gray-800 focus:border-blue-500 focus:outline-none"
          />
        </div>

        <div class="grid grid-cols-4 gap-2 mb-5">
          <button
            v-for="amt in quickCashAmounts"
            :key="amt"
            @click="cashReceived = amt"
            class="py-2 border-2 border-gray-200 rounded-xl text-sm font-semibold text-gray-700 hover:border-blue-400 hover:bg-blue-50 transition-colors"
          >
            {{ amt >= 1000 ? (amt / 1000) + 'rb' : amt }}
          </button>
        </div>

        <div v-if="cashReceived >= totalAmount" class="bg-green-50 border border-green-200 rounded-xl p-4 mb-4 flex justify-between items-center">
          <span class="font-medium text-green-800">Kembalian</span>
          <span class="text-2xl font-extrabold text-green-600">{{ formatCurrency(cashReceived - totalAmount) }}</span>
        </div>
      </template>

      <!-- Non-cash reference number -->
      <template v-if="selectedMethod && !selectedMethod.is_cash">
        <div class="mb-5">
          <label class="block text-sm font-medium text-gray-700 mb-2">
            {{ selectedMethod.requires_trace_number ? 'No. Referensi / Trace Number *' : 'No. Referensi (opsional)' }}
          </label>
          <input
            v-model="referenceNo"
            type="text"
            class="w-full border-2 border-gray-200 rounded-xl px-4 py-3 text-gray-800 focus:border-blue-500 focus:outline-none"
            placeholder="Masukkan nomor referensi..."
          />
        </div>
      </template>

      <div v-if="error" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm">{{ error }}</div>

      <button
        @click="processPayment"
        :disabled="loading || !canPay"
        class="w-full py-4 bg-green-600 text-white rounded-xl font-bold text-lg hover:bg-green-700 disabled:opacity-50 transition-colors"
      >
        <span v-if="loading">Memproses...</span>
        <span v-else>✓ Konfirmasi Bayar</span>
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'

const props = defineProps<{
  show: boolean
  orderId: number
  totalAmount: number
}>()
const emit = defineEmits(['close', 'paid'])

const { $api } = useNuxtApp()

const paymentMethods = ref<any[]>([])
const selectedMethod = ref<any>(null)
const cashReceived = ref(0)
const referenceNo = ref('')
const loading = ref(false)
const error = ref('')

const quickCashAmounts = [50000, 100000, 150000, 200000, 500000, 1000000, 2000000, 5000000]

const canPay = computed(() => {
  if (!selectedMethod.value) return false
  if (selectedMethod.value.is_cash) return cashReceived.value >= props.totalAmount
  if (selectedMethod.value.requires_trace_number) return !!referenceNo.value
  return true
})

onMounted(async () => {
  const data = await $api('/pos/payment-methods')
  paymentMethods.value = data.data
})

function selectMethod(method: any) {
  selectedMethod.value = method
  cashReceived.value = method.is_cash ? props.totalAmount : 0
}

async function processPayment() {
  if (!canPay.value) return
  loading.value = true
  error.value = ''

  try {
    const payments = [{
      payment_method_id: selectedMethod.value.id,
      amount_paid: selectedMethod.value.is_cash ? cashReceived.value : props.totalAmount,
      payment_reference_no: referenceNo.value || null,
    }]

    const data = await $api(`/pos/orders/${props.orderId}/payments`, {
      method: 'POST',
      body: { payments },
    })

    emit('paid', {
      order: data.data,
      change: selectedMethod.value.is_cash ? cashReceived.value - props.totalAmount : 0,
    })
    emit('close')
  } catch (e: any) {
    error.value = e?.data?.message ?? 'Pembayaran gagal.'
  } finally {
    loading.value = false
  }
}

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v)
</script>
