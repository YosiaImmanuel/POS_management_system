<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[85vh] flex flex-col overflow-hidden">
      <!-- Header -->
      <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-xl bg-teal-100 text-teal-600 flex items-center justify-center font-bold text-sm"><AppIcon name="receipt" class="w-4 h-4" /></div>
          <div>
            <h3 class="font-bold text-slate-900 text-base">Pesanan Aktif</h3>
            <p class="text-xs text-slate-500">Pecah tagihan (split bill) atau batalkan pesanan (void)</p>
          </div>
        </div>
        <button
          type="button"
          @click="$emit('close')"
          class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 transition cursor-pointer"
        >
          <AppIcon name="x" class="w-4 h-4" />
        </button>
      </div>

      <!-- Tabs: Aktif / Riwayat (Refund) -->
      <div class="px-4 pt-3 flex gap-2 border-b border-slate-100">
        <button
          type="button"
          @click="switchMode('active')"
          class="px-3 py-2 rounded-t-lg text-xs font-bold transition cursor-pointer"
          :class="mode === 'active' ? 'bg-white text-slate-900 border-b-2 border-teal-600' : 'text-slate-500 hover:text-slate-700'"
        >
          <AppIcon name="receipt" class="w-4 h-4" /> Pesanan Aktif
        </button>
        <button
          type="button"
          @click="switchMode('history')"
          class="px-3 py-2 rounded-t-lg text-xs font-bold transition cursor-pointer"
          :class="mode === 'history' ? 'bg-white text-slate-900 border-b-2 border-teal-600' : 'text-slate-500 hover:text-slate-700'"
        >
          ↩️ Riwayat Lunas (Refund)
        </button>
      </div>

      <!-- List -->
      <div class="flex-1 overflow-y-auto p-4 space-y-3">
        <!-- History search bar -->
        <div v-if="mode === 'history'" class="flex gap-2">
          <input
            v-model="historySearch"
            type="text"
            placeholder="Cari no. order / no. HP / nama pelanggan..."
            class="flex-1 border border-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-teal-300"
            @keyup.enter="loadHistory()"
          />
          <button
            type="button"
            @click="loadHistory()"
            class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white rounded-xl text-xs font-bold transition cursor-pointer"
          >Cari</button>
        </div>

        <template v-if="mode === 'active'">
        <div v-if="loading" class="py-10 text-center text-sm text-slate-400">Memuat pesanan aktif...</div>

        <div v-else-if="orders.length === 0" class="py-10 text-center">
          <div class="text-4xl mb-2"></div>
          <div class="text-sm font-semibold text-slate-500">Tidak ada pesanan aktif</div>
          <div class="text-xs text-slate-400 mt-1">Semua pesanan sudah lunas atau dibatalkan</div>
        </div>

        <div
          v-for="order in orders"
          :key="order.id"
          class="border border-slate-200 rounded-xl p-4"
          v-show="mode === 'active'"
        >
          <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
              <div class="flex items-center gap-2 flex-wrap">
                <span class="font-extrabold text-slate-900 text-sm">{{ order.order_number }}</span>
                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">{{ order.order_type }}</span>
                <span
                  v-if="order.table_identifier"
                  class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600"
                >Meja {{ order.table_identifier }}</span>
              </div>
              <div class="text-xs text-slate-500 mt-1">
                {{ activeItems(order).length }} item · Kasir: {{ order.cashier?.name ?? '-' }} · {{ formatTime(order.created_at) }}
              </div>
            </div>
            <div class="font-extrabold text-teal-600 text-sm shrink-0">{{ formatCurrency(order.total_amount) }}</div>
          </div>

          <!-- Actions -->
          <div class="flex items-center gap-2 mt-3">
            <button
              type="button"
              @click="$emit('pay', order)"
              class="px-3 py-1.5 rounded-lg text-xs font-bold bg-teal-600 hover:bg-teal-700 text-white transition cursor-pointer"
              title="Proses pembayaran tagihan ini"
            >
              <AppIcon name="credit-card" class="w-5 h-5" /> Bayar Tagihan
            </button>
            <button
              type="button"
              :disabled="activeItems(order).length <= 1"
              @click="$emit('split', order)"
              class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 disabled:opacity-40 transition cursor-pointer"
              :title="activeItems(order).length <= 1 ? 'Minimal 2 item untuk split bill' : 'Pecah sebagian item ke tagihan baru'"
            >
               Split Bill
            </button>
            <button
              type="button"
              @click="toggleItemVoid(order.id)"
              class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-rose-600 hover:bg-rose-50 border border-rose-200 transition cursor-pointer"
              title="Batalkan satu atau beberapa item saja"
            >
               Void Item
            </button>
            <button
              type="button"
              @click="toggleVoid(order.id)"
              class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white text-rose-600 hover:bg-rose-50 border border-rose-200 transition cursor-pointer"
            >
              <AppIcon name="trash" class="w-4 h-4" /> Void
            </button>
          </div>

          <!-- Void item form -->
          <div v-if="itemVoidingId === order.id" class="mt-3 p-3 bg-rose-50 border border-rose-200 rounded-xl">
            <label class="block text-xs font-bold text-rose-700 mb-1.5">Pilih item yang dibatalkan</label>
            <div class="space-y-1.5 mb-3">
              <div
                v-for="item in activeItems(order)"
                :key="item.id"
                class="flex items-center justify-between bg-white rounded-lg px-3 py-1.5 text-xs"
              >
                <label class="flex items-center gap-2 min-w-0 cursor-pointer">
                  <input
                    v-model="itemVoidIds"
                    type="checkbox"
                    :value="item.id"
                    class="h-3.5 w-3.5 accent-rose-600"
                  >
                  <span class="font-bold text-slate-800 truncate">{{ item.product?.name ?? 'Produk #' + item.product_id }}</span>
                  <span v-if="item.notes" class="text-slate-500 italic truncate"> {{ item.notes }}</span>
                </label>
                <span class="font-extrabold text-slate-700 shrink-0">{{ item.quantity }}x</span>
              </div>
            </div>
            <label class="block text-xs font-bold text-rose-700 mb-1.5">Alasan pembatalan item (wajib)</label>
            <input
              v-model="itemVoidReason"
              type="text"
              placeholder="Contoh: salah input pesanan"
              class="w-full border-2 border-rose-200 rounded-lg px-3 py-2 text-sm focus:border-rose-400 focus:outline-none"
            />
            <div class="flex justify-end gap-2 mt-2">
              <button
                type="button"
                @click="itemVoidingId = null; itemVoidIds = []"
                class="px-3 py-1.5 rounded-lg text-xs font-bold text-slate-600 hover:bg-slate-200/60 transition cursor-pointer"
              >
                Batal
              </button>
              <button
                type="button"
                :disabled="!itemVoidReason.trim() || itemVoidIds.length === 0"
                @click="confirmItemVoid(order)"
                class="px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-600 hover:bg-rose-700 disabled:opacity-40 text-white transition cursor-pointer"
              >
                Konfirmasi Void Item ({{ itemVoidIds.length }})
              </button>
            </div>
          </div>

          <!-- Void reason form -->
          <div v-if="voidingId === order.id" class="mt-3 p-3 bg-rose-50 border border-rose-200 rounded-xl">
            <label class="block text-xs font-bold text-rose-700 mb-1.5">Alasan pembatalan (wajib)</label>
            <input
              v-model="voidReason"
              type="text"
              placeholder="Contoh: salah input pesanan"
              class="w-full border-2 border-rose-200 rounded-lg px-3 py-2 text-sm focus:border-rose-400 focus:outline-none"
              @keyup.enter="confirmVoid(order)"
            />
            <div class="flex justify-end gap-2 mt-2">
              <button
                type="button"
                @click="voidingId = null"
                class="px-3 py-1.5 rounded-lg text-xs font-bold text-slate-600 hover:bg-slate-200/60 transition cursor-pointer"
              >
                Batal
              </button>
              <button
                type="button"
                :disabled="!voidReason.trim()"
                @click="confirmVoid(order)"
                class="px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-600 hover:bg-rose-700 disabled:opacity-40 text-white transition cursor-pointer"
              >
                Konfirmasi Void
              </button>
            </div>
          </div>
        </div>
        </template>

        <!-- ── Mode: Riwayat Lunas (Refund) ── -->
        <template v-else>
          <div v-if="loadingHistory" class="py-10 text-center text-sm text-slate-400">Memuat riwayat...</div>

          <div v-else-if="historyOrders.length === 0" class="py-10 text-center">
            <div class="text-4xl mb-2"><AppIcon name="search" class="w-4 h-4" /></div>
            <div class="text-sm font-semibold text-slate-500">Tidak ada transaksi lunas ditemukan</div>
            <div class="text-xs text-slate-400 mt-1">Cari dengan nomor order atau nomor HP pelanggan</div>
          </div>

          <div
            v-for="order in historyOrders"
            :key="order.id"
            class="border border-slate-200 rounded-xl p-4"
          >
            <div class="flex items-start justify-between gap-3">
              <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                  <span class="font-extrabold text-slate-900 text-sm">{{ order.order_number }}</span>
                  <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-teal-50 text-teal-600">LUNAS</span>
                  <span v-if="order.customer" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">{{ order.customer.name }}</span>
                </div>
                <div class="text-xs text-slate-500 mt-1">{{ formatTime(order.transaction_time || order.created_at) }}</div>
              </div>
              <div class="font-extrabold text-slate-800 text-sm shrink-0">{{ formatCurrency(order.total_amount) }}</div>
            </div>

            <!-- Payment rows -->
            <div class="mt-3 space-y-2">
              <div
                v-for="payment in order.payments"
                :key="payment.id"
                class="flex items-center justify-between bg-slate-50 rounded-lg px-3 py-2 text-xs"
              >
                <div class="min-w-0">
                  <span class="font-bold text-slate-700">{{ payment.payment_method?.name ?? 'Pembayaran' }}</span>
                  <span
                    v-if="paymentRefundable(payment) <= 0"
                    class="ml-2 text-[10px] font-bold text-rose-500"
                  >REFUNDED</span>
                  <span
                    v-else-if="payment.refunded_amount > 0"
                    class="ml-2 text-[10px] font-bold text-slate-500"
                  >sisa refund {{ formatCurrency(paymentRefundable(payment)) }}</span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                  <span class="font-extrabold text-slate-800">{{ formatCurrency(payment.amount_paid) }}</span>
                  <button
                    type="button"
                    :disabled="paymentRefundable(payment) <= 0"
                    @click="openRefundForm(order, payment)"
                    class="px-2 py-1 rounded-md text-[10px] font-bold bg-white text-rose-600 hover:bg-rose-50 border border-rose-200 disabled:opacity-40 disabled:cursor-not-allowed transition cursor-pointer"
                  >
                    Refund
                  </button>
                </div>
              </div>
            </div>

            <!-- Struk transaksi lunas (FR-POS-15) -->
            <div class="mt-3 flex justify-end">
              <button
                type="button"
                @click="$emit('receipt', order)"
                class="px-3 py-1.5 rounded-lg text-xs font-bold bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition cursor-pointer"
              >
                <AppIcon name="receipt" class="w-4 h-4" /> Lihat Struk
              </button>
            </div>

            <!-- Refund form -->
            <div v-if="refundTarget?.payment.id && refundTarget?.order.id === order.id" class="mt-3 p-3 bg-rose-50 border border-rose-200 rounded-xl">
              <div class="grid grid-cols-2 gap-2 mb-2">
                <div>
                  <label class="block text-xs font-bold text-rose-700 mb-1">Nominal Refund</label>
                  <input
                    v-model.number="refundAmount"
                    type="number"
                    min="1"
                    :max="paymentRefundable(refundTarget.payment)"
                    class="w-full border-2 border-rose-200 rounded-lg px-3 py-2 text-sm focus:border-rose-400 focus:outline-none"
                  />
                </div>
                <div>
                  <label class="block text-xs font-bold text-rose-700 mb-1">Alasan (wajib)</label>
                  <input
                    v-model="refundReason"
                    type="text"
                    placeholder="Contoh: barang cacat"
                    class="w-full border-2 border-rose-200 rounded-lg px-3 py-2 text-sm focus:border-rose-400 focus:outline-none"
                  />
                </div>
              </div>
              <div class="flex items-center justify-between">
                <button
                  type="button"
                  @click="refundAmount = paymentRefundable(refundTarget.payment)"
                  class="text-[10px] font-bold text-rose-600 hover:underline cursor-pointer"
                >Refund penuh ({{ formatCurrency(paymentRefundable(refundTarget.payment)) }})</button>
                <div class="flex gap-2">
                  <button
                    type="button"
                    @click="refundTarget = null"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold text-slate-600 hover:bg-slate-200/60 transition cursor-pointer"
                  >Batal</button>
                  <button
                    type="button"
                    :disabled="!refundReason.trim() || refundAmount <= 0"
                    @click="confirmRefund()"
                    class="px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-600 hover:bg-rose-700 disabled:opacity-40 text-white transition cursor-pointer"
                  >Konfirmasi Refund</button>
                </div>
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'

const props = defineProps<{
  show: boolean
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'split', order: any): void
  (e: 'voidRequest', payload: { order: any; reason: string }): void
  (e: 'itemVoidRequest', payload: { order: any; itemIds: number[]; reason: string }): void
  (e: 'pay', order: any): void
  (e: 'refundRequest', payload: { payment: any; order: any; amount: number; reason: string }): void
  (e: 'receipt', order: any): void
}>()

const { $api } = useNuxtApp()

const orders = ref<any[]>([])
const loading = ref(false)
const voidingId = ref<number | null>(null)
const voidReason = ref('')

// Void item tunggal
const itemVoidingId = ref<number | null>(null)
const itemVoidIds = ref<number[]>([])
const itemVoidReason = ref('')

const mode = ref<'active' | 'history'>('active')
const historyOrders = ref<any[]>([])
const loadingHistory = ref(false)
const historySearch = ref('')
const refundTarget = ref<{ order: any; payment: any } | null>(null)
const refundAmount = ref(0)
const refundReason = ref('')

watch(() => props.show, (open) => {
  if (open) {
    loadOrders()
    mode.value = 'active'
  }
})

function switchMode(target: 'active' | 'history') {
  mode.value = target
  refundTarget.value = null
  if (target === 'history' && historyOrders.value.length === 0) {
    loadHistory()
  }
}

async function loadHistory() {
  loadingHistory.value = true
  try {
    const query = historySearch.value.trim() ? `?q=${encodeURIComponent(historySearch.value.trim())}` : ''
    const res = await $api(`/pos/orders/history${query}`)
    historyOrders.value = res.data || []
  } catch {
    historyOrders.value = []
  } finally {
    loadingHistory.value = false
  }
}

/** Sisa nominal yang masih bisa direfund pada satu payment. */
function paymentRefundable(payment: any): number {
  // Backend sudah memperhitungkan retur tunai pelanggan pada nilai ini.
  if (payment.refundable_amount !== undefined && payment.refundable_amount !== null) {
    return Math.max(0, Number(payment.refundable_amount))
  }

  const net = Number(payment.amount_paid) - Number(payment.change_returned ?? 0)
  return Math.max(0, net - Number(payment.refunded_amount ?? 0))
}

function openRefundForm(order: any, payment: any) {
  refundTarget.value = { order, payment }
  refundAmount.value = paymentRefundable(payment)
  refundReason.value = ''
}

function confirmRefund() {
  if (!refundTarget.value || !refundReason.value.trim() || refundAmount.value <= 0) return
  emit('refundRequest', {
    payment: refundTarget.value.payment,
    order: refundTarget.value.order,
    amount: refundAmount.value,
    reason: refundReason.value.trim(),
  })
  refundTarget.value = null
  refundReason.value = ''
  refundAmount.value = 0
}

async function loadOrders() {
  loading.value = true
  try {
    const res = await $api('/pos/orders/active')
    orders.value = res.data || []
  } catch {
    orders.value = []
  } finally {
    loading.value = false
  }
}

function toggleVoid(orderId: number) {
  if (voidingId.value === orderId) {
    voidingId.value = null
    return
  }
  voidingId.value = orderId
  voidReason.value = ''
}

/** Hanya item berstatus ACTIVE yang dapat di-void / di-split. */
function activeItems(order: any): any[] {
  return (order.items ?? []).filter((i: any) => i.status === 'ACTIVE')
}

function toggleItemVoid(orderId: number) {
  if (itemVoidingId.value === orderId) {
    itemVoidingId.value = null
    itemVoidIds.value = []
    return
  }
  itemVoidingId.value = orderId
  itemVoidIds.value = []
  itemVoidReason.value = ''
  voidingId.value = null
}

function confirmItemVoid(order: any) {
  if (!itemVoidReason.value.trim() || itemVoidIds.value.length === 0) return
  emit('itemVoidRequest', {
    order,
    itemIds: [...itemVoidIds.value],
    reason: itemVoidReason.value.trim(),
  })
  itemVoidingId.value = null
  itemVoidIds.value = []
  itemVoidReason.value = ''
}

function confirmVoid(order: any) {
  if (!voidReason.value.trim()) return
  emit('voidRequest', { order, reason: voidReason.value.trim() })
  voidingId.value = null
  voidReason.value = ''
}

function formatTime(value?: string) {
  if (!value) return '-'
  return new Date(value).toLocaleString('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' })
}

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v || 0)

defineExpose({ loadOrders, loadHistory })
</script>
