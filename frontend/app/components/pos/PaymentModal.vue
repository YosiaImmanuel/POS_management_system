<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl p-6 max-h-[90vh] overflow-y-auto">
      <div class="flex items-center justify-between mb-6">
        <div>
          <h2 class="text-xl font-bold text-slate-800">Proses Pembayaran</h2>
          <p class="text-xs text-slate-500">Bisa satu metode atau dipecah beberapa metode (split payment)</p>
        </div>
        <button @click="$emit('close')" class="text-slate-400 hover:text-slate-700 text-2xl cursor-pointer">✕</button>
      </div>

      <!-- Order total & sisa -->
      <div class="bg-teal-600 text-white rounded-2xl p-5 mb-5 text-center">
        <div class="text-sm opacity-80 mb-1">Total Tagihan</div>
        <div class="text-5xl font-extrabold tracking-tight">{{ formatCurrency(totalAmount) }}</div>
        <div class="mt-2 text-sm font-semibold" :class="remaining > 0.009 ? 'text-amber-300' : 'text-emerald-300'">
          {{ remaining > 0.009 ? `Belum teralokasi: ${formatCurrency(remaining)}` : '✓ Seluruh tagihan teralokasi' }}
        </div>
      </div>

      <!-- Allocated payments -->
      <div v-if="payments.length" class="mb-4 space-y-2">
        <div
          v-for="(p, idx) in payments"
          :key="idx"
          class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5"
        >
          <div class="flex items-center gap-2 min-w-0">
            <span class="font-bold text-sm text-slate-800">{{ p.method_name }}</span>
            <span v-if="p.reference_no" class="text-xs text-slate-500 truncate">Ref: {{ p.reference_no }}</span>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <span class="font-extrabold text-sm text-teal-600">{{ formatCurrency(p.amount) }}</span>
            <button
              type="button"
              @click="removePayment(idx)"
              class="text-slate-300 hover:text-rose-500 transition cursor-pointer"
            >✕</button>
          </div>
        </div>
      </div>

      <!-- Add new payment line -->
      <div class="border-2 border-dashed border-slate-200 rounded-2xl p-4 mb-4">
        <h3 class="font-semibold text-slate-700 mb-3 text-sm">
          {{ payments.length ? '+ Tambah Pembayaran Berikutnya' : 'Metode Pembayaran' }}
        </h3>

        <div class="grid grid-cols-3 gap-2 mb-3">
          <button
            v-for="method in paymentMethods"
            :key="method.id"
            @click="selectMethod(method)"
            class="py-3 px-2 border-2 rounded-xl font-medium transition-colors text-sm cursor-pointer"
            :class="selectedMethod?.id === method.id
              ? 'border-teal-500 bg-teal-50 text-teal-700'
              : 'border-slate-200 text-slate-700 hover:border-teal-300'"
          >
            {{ method.name }}
          </button>
        </div>

        <!-- Cash Input with quick amounts -->
        <template v-if="selectedMethod?.is_cash">
          <div class="mb-3">
            <label class="block text-sm font-medium text-slate-700 mb-2">Uang Diterima (Rp)</label>
            <input
              v-model.number="cashReceived"
              type="number"
              min="0"
              class="w-full border-2 border-slate-200 rounded-xl px-4 py-3 text-2xl font-bold text-slate-800 focus:border-teal-500 focus:outline-none"
            />
          </div>

          <div class="grid grid-cols-4 gap-2 mb-3">
            <button
              type="button"
              v-for="amt in quickCashAmounts"
              :key="amt"
              @click="cashReceived = amt"
              class="py-2 border-2 border-slate-200 rounded-xl text-sm font-semibold text-slate-700 hover:border-teal-400 hover:bg-teal-50 transition-colors cursor-pointer"
            >
              {{ amt >= 1000 ? (amt / 1000) + 'rb' : amt }}
            </button>
          </div>

          <div class="grid grid-cols-2 gap-2 mb-3">
            <button
              type="button"
              @click="cashReceived = roundUpToThousands(remaining)"
              class="py-2 border-2 border-teal-200 bg-teal-50 rounded-xl text-sm font-bold text-teal-700 hover:bg-teal-100 transition-colors cursor-pointer"
            >
              Uang Pas ({{ formatCurrency(remaining) }})
            </button>
            <button
              type="button"
              v-if="remaining < totalAmount"
              @click="cashReceived = roundUpToThousands(totalAmount)"
              class="py-2 border-2 border-slate-200 rounded-xl text-sm font-bold text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer"
            >
              Bayar Sisa + Sisa Sebelumnya
            </button>
          </div>

          <div v-if="cashReceived > remaining" class="bg-green-50 border border-green-200 rounded-xl p-3 mb-3 flex justify-between items-center">
            <span class="font-medium text-green-800">Kembalian dari baris ini</span>
            <span class="text-xl font-extrabold text-green-600">{{ formatCurrency(cashReceived - remaining) }}</span>
          </div>
        </template>

        <!-- Non-cash reference number -->
        <template v-if="selectedMethod && !selectedMethod.is_cash">
          <div class="mb-3">
            <label class="block text-sm font-medium text-slate-700 mb-2">
              {{ selectedMethod.requires_trace_number ? 'No. Referensi / Trace Number *' : 'No. Referensi (opsional)' }}
            </label>
            <input
              v-model="referenceNo"
              type="text"
              class="w-full border-2 border-slate-200 rounded-xl px-4 py-3 text-slate-800 focus:border-teal-500 focus:outline-none"
              placeholder="Masukkan nomor referensi..."
            />
          </div>
        </template>

        <button
          type="button"
          @click="addPaymentLine"
          :disabled="!selectedMethod || !canAddLine"
          class="w-full py-2.5 bg-slate-800 text-white rounded-xl font-bold text-sm hover:bg-slate-700 disabled:opacity-40 transition-colors cursor-pointer"
        >
          + Tambah ke Daftar Pembayaran
        </button>
      </div>

      <div v-if="error" class="mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm">{{ error }}</div>

      <button
        type="button"
        @click="processPayment"
        :disabled="loading || payments.length === 0 || remaining > 0.009"
        class="w-full py-4 bg-green-600 text-white rounded-xl font-bold text-lg hover:bg-green-700 disabled:opacity-50 transition-colors cursor-pointer"
      >
        <span v-if="loading">Memproses...</span>
        <span v-else>✓ Konfirmasi Bayar {{ formatCurrency(totalAmount) }}</span>
      </button>

      <p v-if="payments.length === 0" class="text-center text-xs text-slate-400 mt-2">
        Pilih metode & tambahkan pembayaran terlebih dahulu
      </p>
      <p v-else-if="remaining > 0.009" class="text-center text-xs text-amber-600 font-semibold mt-2">
        Sisa {{ formatCurrency(remaining) }} belum dialokasikan — tambahkan pembayaran lagi
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'

interface PaymentLine {
  payment_method_id: number
  method_name: string
  is_cash: boolean
  amount: number
  amount_tendered: number | null
  reference_no: string | null
}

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
const payments = ref<PaymentLine[]>([])
const loading = ref(false)
const error = ref('')

const quickCashAmounts = [50000, 100000, 150000, 200000, 500000, 1000000, 2000000, 5000000]

const allocated = computed(() => payments.value.reduce((s, p) => s + p.amount, 0))
const remaining = computed(() => Math.max(0, props.totalAmount - allocated.value))

const canAddLine = computed(() => {
  if (!selectedMethod.value) return false
  if (selectedMethod.value.is_cash) return cashReceived.value > 0
  if (selectedMethod.value.requires_trace_number) return !!referenceNo.value.trim()
  return true
})

watch(() => props.show, (open) => {
  if (open) {
    payments.value = []
    selectedMethod.value = null
    cashReceived.value = 0
    referenceNo.value = ''
    error.value = ''
  }
})

onMounted(async () => {
  try {
    const data = await $api('/pos/payment-methods')
    paymentMethods.value = data.data
  } catch (e) {
    console.error('Failed to load payment methods', e)
  }
})

function selectMethod(method: any) {
  selectedMethod.value = method
  cashReceived.value = method.is_cash ? Math.ceil(remaining.value) : 0
  referenceNo.value = ''
}

function roundUpToThousands(value: number): number {
  return Math.ceil(value / 1000) * 1000
}

function addPaymentLine() {
  if (!selectedMethod.value || !canAddLine.value) return

  const isCash = selectedMethod.value.is_cash
  const amount = isCash ? Math.min(cashReceived.value, remaining.value) : remaining.value
  if (amount <= 0.009) return

  payments.value.push({
    payment_method_id: selectedMethod.value.id,
    method_name: selectedMethod.value.name,
    is_cash: isCash,
    amount: Math.round(amount * 100) / 100,
    amount_tendered: isCash ? cashReceived.value : null,
    reference_no: referenceNo.value.trim() || null,
  })

  // Reset untuk baris berikutnya
  selectedMethod.value = null
  cashReceived.value = 0
  referenceNo.value = ''
}

function removePayment(idx: number) {
  payments.value.splice(idx, 1)
}

async function processPayment() {
  if (payments.value.length === 0 || remaining.value > 0.009) return
  loading.value = true
  error.value = ''

  try {
    // Contoh split: Total 100rb -> 50rb Cash (tendered 50rb) + 50rb QRIS.
    // amount_paid = nominal yang dihitung ke tagihan;
    // untuk cash, amount_paid = tendered dan backend menghitung kembalian.
    const payloadPayments = payments.value.map((p) => ({
      payment_method_id: p.payment_method_id,
      amount_paid: p.is_cash && p.amount_tendered ? p.amount_tendered : p.amount,
      payment_reference_no: p.reference_no,
    }))

    const data = await $api(`/pos/orders/${props.orderId}/payments`, {
      method: 'POST',
      body: { payments: payloadPayments },
    })

    // Kembalian total = selisih tendered cash vs amount yang dibebankan
    const change = payments.value.reduce(
      (s, p) => s + (p.is_cash && p.amount_tendered ? Math.max(0, p.amount_tendered - p.amount) : 0),
      0,
    )

    emit('paid', {
      order: data.data,
      change,
      lines: payments.value.map((p) => ({ method_name: p.method_name, amount: p.amount })),
      total: props.totalAmount,
    })
    emit('close')
  } catch (e: any) {
    error.value = e?.data?.message ?? 'Pembayaran gagal.'
  } finally {
    loading.value = false
  }
}

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v || 0)
</script>
