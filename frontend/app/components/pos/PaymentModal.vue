<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4">
    <div
      role="dialog"
      aria-modal="true"
      aria-labelledby="payment-modal-title"
      class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden"
    >
      <div class="flex items-start justify-between gap-4 px-6 pt-5 pb-4 border-b border-slate-100">
        <div>
          <h2 id="payment-modal-title" class="text-lg font-bold text-slate-900">{{ modalTitle }}</h2>
          <p class="text-xs text-slate-500 mt-0.5">{{ modalSubtitle }}</p>
        </div>
        <button
          type="button"
          @click="$emit('close')"
          class="p-1.5 -mr-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer"
          aria-label="Tutup"
        >
          <AppIcon name="x" class="w-5 h-5" />
        </button>
      </div>

      <div class="px-6 py-5 overflow-y-auto">
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 mb-4 flex items-center justify-between gap-3">
          <div>
            <div class="text-xs font-medium text-slate-500">Total Tagihan</div>
            <div class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ formatCurrency(totalAmount) }}</div>
          </div>
          <div class="text-right">
            <div class="text-xs font-medium text-slate-500">Sisa Tagihan</div>
            <div class="text-lg font-bold" :class="remaining > 0.009 ? 'text-amber-600' : 'text-emerald-600'">
              {{ formatCurrency(remaining) }}
            </div>
          </div>
        </div>

        <div v-if="payments.length" class="mb-4 space-y-2">
          <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wide text-slate-500">Pembayaran Ditambahkan</span>
            <span class="text-xs text-slate-400">{{ payments.length }} metode</span>
          </div>
          <div
            v-for="(p, idx) in payments"
            :key="idx"
            class="flex items-center gap-3 bg-teal-50/60 border border-teal-100 rounded-xl px-3.5 py-3"
          >
            <span class="w-9 h-9 rounded-lg bg-white border border-teal-100 flex items-center justify-center text-teal-600 shrink-0">
              <AppIcon :name="p.is_cash ? 'currency' : 'credit-card'" class="w-4 h-4" />
            </span>
            <div class="min-w-0 flex-1">
              <div class="text-sm font-semibold text-slate-800 truncate">{{ p.method_name }}</div>
              <div v-if="p.reference_no" class="text-xs text-slate-500 truncate">Ref: {{ p.reference_no }}</div>
            </div>
            <div class="text-sm font-bold text-teal-700 shrink-0">{{ formatCurrency(p.amount) }}</div>
            <button
              type="button"
              @click="removePayment(idx)"
              class="p-1.5 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition shrink-0 cursor-pointer"
              aria-label="Hapus pembayaran"
            >
              <AppIcon name="trash" class="w-4 h-4" />
            </button>
          </div>
        </div>

        <template v-if="step === 'detail' && selectedMethod">
          <div class="flex items-center gap-3 p-3.5 border border-slate-200 rounded-xl bg-white mb-4">
            <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0" :class="methodAccent(selectedMethod)">
              <AppIcon :name="methodIcon(selectedMethod)" class="w-5 h-5" />
            </span>
            <div class="min-w-0 flex-1">
              <div class="text-sm font-semibold text-slate-800 truncate">{{ selectedMethod.name }}</div>
              <div class="text-xs text-slate-500 mt-0.5">{{ methodDescription(selectedMethod) }}</div>
            </div>
            <button type="button" @click="backToMethod" class="text-xs font-semibold text-teal-700 hover:text-teal-800 shrink-0 cursor-pointer">
              Ganti
            </button>
          </div>

          <div v-if="!selectedMethod.is_cash" class="mb-4">
            <div class="text-sm font-medium text-slate-700 mb-2">Nominal Dibayar</div>
            <div class="w-full border-2 border-slate-200 bg-slate-50 rounded-xl px-4 py-3 text-lg font-bold text-slate-800">
              {{ formatCurrency(remaining) }}
            </div>
          </div>

          <template v-if="selectedMethod.is_cash">
            <div class="mb-3">
              <label for="cash-received" class="block text-sm font-medium text-slate-700 mb-2">Uang Diterima (Rp)</label>
              <input
                id="cash-received"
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
                class="py-2 px-2 border-2 border-teal-200 bg-teal-50 rounded-xl text-xs sm:text-sm font-bold text-teal-700 hover:bg-teal-100 transition-colors cursor-pointer"
              >
                Uang Pas ({{ formatCurrency(remaining) }})
              </button>
              <button
                type="button"
                v-if="remaining < totalAmount"
                @click="cashReceived = roundUpToThousands(totalAmount)"
                class="py-2 px-2 border-2 border-slate-200 rounded-xl text-xs sm:text-sm font-bold text-slate-700 hover:bg-slate-50 transition-colors cursor-pointer"
              >
                Bayar Sisa + Sisa Sebelumnya
              </button>
            </div>

            <div v-if="cashReceived > remaining" class="bg-green-50 border border-green-200 rounded-xl p-3 mb-3 flex justify-between items-center">
              <span class="text-sm font-medium text-green-800">Kembalian dari baris ini</span>
              <span class="text-lg font-extrabold text-green-600">{{ formatCurrency(cashReceived - remaining) }}</span>
            </div>
          </template>

          <template v-if="!selectedMethod.is_cash">
            <div class="mb-4">
              <label for="payment-reference" class="block text-sm font-medium text-slate-700 mb-2">
                {{ selectedMethod.requires_trace_number ? 'No. Referensi / Trace Number *' : 'No. Referensi (opsional)' }}
              </label>
              <input
                id="payment-reference"
                v-model="referenceNo"
                type="text"
                class="w-full border-2 border-slate-200 rounded-xl px-4 py-3 text-slate-800 focus:border-teal-500 focus:outline-none"
                placeholder="Masukkan nomor referensi..."
              />
            </div>
          </template>
        </template>

        <template v-else>
          <div
            v-if="remaining <= 0.009 && payments.length"
            class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3.5"
          >
            <span class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
              <AppIcon name="check" class="w-5 h-5" />
            </span>
            <div>
              <p class="text-sm font-semibold text-emerald-800">Tagihan sudah terpenuhi</p>
              <p class="text-xs text-emerald-700 mt-0.5">Periksa rincian pembayaran lalu konfirmasi.</p>
            </div>
          </div>

          <template v-else>
            <div class="flex items-center justify-between mb-2">
              <h3 class="text-sm font-semibold text-slate-700">
                {{ payments.length ? 'Tambah Metode Pembayaran' : 'Pilih Metode Pembayaran' }}
              </h3>
              <span v-if="payments.length" class="text-xs text-slate-400">Split payment</span>
            </div>

            <div v-if="methodsLoading" class="flex items-center justify-center py-10">
              <div class="animate-spin w-7 h-7 border-4 border-teal-500 border-t-transparent rounded-full"></div>
            </div>

            <p v-else-if="methodsError" class="text-center text-sm text-rose-600 py-8">{{ methodsError }}</p>

            <p v-else-if="paymentMethods.length === 0" class="text-center text-sm text-slate-500 py-8">
              Belum ada metode pembayaran aktif untuk outlet ini.
            </p>

            <div v-else class="space-y-2">
              <button
                v-for="method in paymentMethods"
                :key="method.id"
                type="button"
                @click="selectMethod(method)"
                class="w-full flex items-center gap-3 p-3.5 border-2 rounded-xl text-left transition cursor-pointer"
                :class="selectedMethod?.id === method.id
                  ? 'border-teal-500 bg-teal-50/50'
                  : 'border-slate-200 hover:border-slate-300 hover:bg-slate-50'"
              >
                <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0" :class="methodAccent(method)">
                  <AppIcon :name="methodIcon(method)" class="w-5 h-5" />
                </span>
                <span class="min-w-0 flex-1">
                  <span class="block text-sm font-semibold text-slate-800 truncate">{{ method.name }}</span>
                  <span class="block text-xs text-slate-500 mt-0.5">{{ methodDescription(method) }}</span>
                </span>
                <span
                  class="w-5 h-5 rounded-full border-2 flex items-center justify-center shrink-0"
                  :class="selectedMethod?.id === method.id ? 'border-teal-600' : 'border-slate-300'"
                >
                  <span v-if="selectedMethod?.id === method.id" class="w-2.5 h-2.5 rounded-full bg-teal-600"></span>
                </span>
              </button>
            </div>
          </template>
        </template>

        <div v-if="error" class="mt-4 p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm" role="alert">
          {{ error }}
        </div>
      </div>

      <div class="px-6 py-4 border-t border-slate-100 bg-slate-50">
        <template v-if="remaining > 0.009">
          <button
            v-if="step === 'method' || !selectedMethod"
            type="button"
            @click="goToDetail"
            :disabled="!selectedMethod || methodsLoading"
            class="w-full py-3 bg-teal-600 text-white rounded-xl font-bold hover:bg-teal-700 disabled:opacity-40 transition-colors cursor-pointer"
          >
            Lanjut
          </button>
          <div v-else class="flex gap-2">
            <button
              type="button"
              @click="backToMethod"
              class="px-4 py-3 border border-slate-200 bg-white rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-50 transition cursor-pointer"
            >
              Kembali
            </button>
            <button
              type="button"
              @click="addPaymentLine"
              :disabled="!canAddLine"
              class="flex-1 py-3 bg-teal-600 text-white rounded-xl font-bold hover:bg-teal-700 disabled:opacity-40 transition-colors cursor-pointer"
            >
              {{ remainingAfterAdd > 0.009 ? 'Tambah Metode Lain' : 'Lanjut ke Pembayaran' }}
            </button>
          </div>
        </template>

        <button
          v-else
          type="button"
          @click="processPayment"
          :disabled="loading || payments.length === 0"
          class="w-full py-3.5 bg-teal-600 text-white rounded-xl font-bold hover:bg-teal-700 disabled:opacity-50 transition-colors cursor-pointer"
        >
          <span v-if="loading">Memproses...</span>
          <span v-else>Konfirmasi Bayar {{ formatCurrency(totalAmount) }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'

interface PaymentMethod {
  id: number
  name: string
  type: string
  is_cash: boolean
  requires_trace_number: boolean
}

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

const paymentMethods = ref<PaymentMethod[]>([])
const selectedMethod = ref<PaymentMethod | null>(null)
const cashReceived = ref(0)
const referenceNo = ref('')
const payments = ref<PaymentLine[]>([])
const step = ref<'method' | 'detail'>('method')
const loading = ref(false)
const methodsLoading = ref(true)
const methodsError = ref('')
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

const remainingAfterAdd = computed(() => {
  if (!selectedMethod.value || !canAddLine.value) return remaining.value
  const amount = selectedMethod.value.is_cash
    ? Math.min(cashReceived.value, remaining.value)
    : remaining.value
  return Math.max(0, remaining.value - amount)
})

const modalTitle = computed(() => {
  if (step.value === 'detail') return 'Detail Pembayaran'
  if (remaining.value <= 0.009 && payments.value.length) return 'Konfirmasi Pembayaran'
  return 'Metode Pembayaran'
})

const modalSubtitle = computed(() => {
  if (step.value === 'detail' && selectedMethod.value) return `Masukkan detail pembayaran ${selectedMethod.value.name}.`
  if (remaining.value <= 0.009 && payments.value.length) return 'Tagihan sudah terpenuhi. Periksa rincian lalu konfirmasi.'
  return 'Pilih satu atau beberapa metode pembayaran (split payment).'
})

function methodIcon(method: PaymentMethod): string {
  switch (method.type) {
    case 'CASH': return 'currency'
    case 'QRIS': return 'qr-code'
    case 'CARD': return 'credit-card'
    case 'EWALLET': return 'wallet'
    case 'BANK_TRANSFER': return 'bank'
    case 'VOUCHER': return 'ticket'
    case 'GIFT_CARD': return 'gift'
    default: return method.is_cash ? 'currency' : 'credit-card'
  }
}

function methodAccent(method: PaymentMethod): string {
  switch (method.type) {
    case 'CASH': return 'bg-emerald-50 text-emerald-600'
    case 'QRIS': return 'bg-indigo-50 text-indigo-600'
    case 'CARD': return 'bg-orange-50 text-orange-600'
    case 'EWALLET': return 'bg-purple-50 text-purple-600'
    case 'BANK_TRANSFER': return 'bg-sky-50 text-sky-600'
    case 'VOUCHER': return 'bg-amber-50 text-amber-600'
    case 'GIFT_CARD': return 'bg-rose-50 text-rose-600'
    default: return 'bg-slate-100 text-slate-600'
  }
}

function methodDescription(method: PaymentMethod): string {
  switch (method.type) {
    case 'CASH': return 'Terima uang tunai dan hitung kembalian'
    case 'QRIS': return 'Pindai kode QRIS dari pelanggan'
    case 'CARD': return 'Kartu debit/kredit melalui mesin EDC'
    case 'EWALLET': return 'Pembayaran melalui dompet digital'
    case 'BANK_TRANSFER': return 'Pembayaran melalui transfer bank'
    case 'VOUCHER': return 'Tukar voucher pelanggan'
    case 'GIFT_CARD': return 'Gunakan saldo gift card'
    default: return method.is_cash ? 'Pembayaran tunai' : 'Pembayaran non-tunai'
  }
}

watch(() => props.show, (open) => {
  if (open) {
    payments.value = []
    selectedMethod.value = null
    cashReceived.value = 0
    referenceNo.value = ''
    step.value = 'method'
    error.value = ''
  }
})

async function loadPaymentMethods() {
  methodsLoading.value = true
  methodsError.value = ''
  try {
    const data = await $api('/pos/payment-methods')
    paymentMethods.value = data.data || []
  } catch (e) {
    console.error('Failed to load payment methods', e)
    methodsError.value = 'Gagal memuat metode pembayaran.'
  } finally {
    methodsLoading.value = false
  }
}

onMounted(loadPaymentMethods)

function selectMethod(method: PaymentMethod) {
  selectedMethod.value = method
}

function goToDetail() {
  if (!selectedMethod.value || remaining.value <= 0.009) return
  cashReceived.value = selectedMethod.value.is_cash ? Math.ceil(remaining.value) : 0
  referenceNo.value = ''
  step.value = 'detail'
}

function backToMethod() {
  step.value = 'method'
  cashReceived.value = 0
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

  selectedMethod.value = null
  cashReceived.value = 0
  referenceNo.value = ''
  step.value = 'method'
}

function removePayment(idx: number) {
  payments.value.splice(idx, 1)
}

async function processPayment() {
  if (payments.value.length === 0 || remaining.value > 0.009) return
  loading.value = true
  error.value = ''

  try {
    const payloadPayments = payments.value.map((p) => ({
      payment_method_id: p.payment_method_id,
      amount_paid: p.is_cash && p.amount_tendered ? p.amount_tendered : p.amount,
      payment_reference_no: p.reference_no,
    }))

    const data = await $api(`/pos/orders/${props.orderId}/payments`, {
      method: 'POST',
      body: { payments: payloadPayments },
    })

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
