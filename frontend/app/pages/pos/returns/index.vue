<script setup lang="ts">
definePageMeta({ layout: false, middleware: 'auth' })
useHead({ title: 'Retur / Tukar Barang - POS' })

const { $api } = useNuxtApp()
const router = useRouter()
const { user } = useAuth()

// Store Manager membuka halaman ini dari sidebar backoffice, bukan alur kasir.
const isStoreManager = computed(() => user.value?.roles.includes('STORE_MANAGER') ?? false)
const backTarget = computed(() => (isStoreManager.value ? '/' : '/pos'))

interface ReturnableItem {
  order_item_id: number
  product_name: string
  variant_name?: string | null
  quantity_sold: number
  unit_price: number
  quantity_returnable: number
}

type ReturnType = 'REFUND_CASH' | 'REFUND_VOUCHER' | 'EXCHANGE'
type ItemCondition = 'GOOD_RETURN_TO_STOCK' | 'DAMAGED_WASTE'

const receiptNo = ref('')
const lookupResult = ref<{ order: any; items: ReturnableItem[]; return_window_days: number } | null>(null)
const recentOrders = ref<any[]>([])
const loadingRecent = ref(false)
const loadingLookup = ref(false)
const submitting = ref(false)
const error = ref('')
const result = ref<{ number: string; amount: number; type: ReturnType } | null>(null)

const returnType = ref<ReturnType>('REFUND_CASH')
const reason = ref('')
const selected = ref<Record<number, { quantity: number; condition: ItemCondition }>>({})
const showConfirm = ref(false)

const returnTypes: { value: ReturnType; label: string }[] = [
  { value: 'REFUND_CASH', label: 'Kembalikan Uang' },
  { value: 'REFUND_VOUCHER', label: 'Voucher' },
  { value: 'EXCHANGE', label: 'Tukar Barang' },
]

const quickReasons = ['Barang cacat', 'Salah ukuran', 'Salah barang']

const selectedLines = computed(() =>
  Object.entries(selected.value)
    .map(([itemId, sel]) => {
      const item = lookupResult.value?.items.find((i) => i.order_item_id === Number(itemId))
      return item ? { item, ...sel } : null
    })
    .filter((line): line is { item: ReturnableItem; quantity: number; condition: ItemCondition } => line !== null)
)

const selectedQuantity = computed(() =>
  selectedLines.value.reduce((sum, line) => sum + line.quantity, 0)
)

const returnValue = computed(() =>
  selectedLines.value.reduce((sum, line) => sum + line.quantity * line.item.unit_price, 0)
)

const valueLabel = computed(() => {
  if (returnType.value === 'REFUND_CASH') return 'Total refund'
  if (returnType.value === 'REFUND_VOUCHER') return 'Nilai voucher'
  return 'Nilai barang ditukar'
})

const typeNote = computed(() => {
  if (returnType.value === 'REFUND_CASH') return 'Uang tunai dikembalikan dan kas shift berkurang sebesar total refund.'
  if (returnType.value === 'REFUND_VOUCHER') return 'Nilai retur dicatat sebagai voucher, tanpa uang keluar dari kas.'
  return 'Barang retur masuk stok. Barang pengganti diproses sebagai transaksi baru di kasir.'
})

const canSubmit = computed(() =>
  selectedLines.value.length > 0 && reason.value.trim().length > 0
)

async function loadRecent() {
  loadingRecent.value = true
  try {
    const res = await $api('/pos/orders/history?limit=8')
    recentOrders.value = res.data || []
  } catch {
    recentOrders.value = []
  } finally {
    loadingRecent.value = false
  }
}

function reset() {
  receiptNo.value = ''
  lookupResult.value = null
  selected.value = {}
  reason.value = ''
  returnType.value = 'REFUND_CASH'
  result.value = null
  error.value = ''
  showConfirm.value = false
  loadRecent()
}

async function lookup(orderNumber?: string) {
  error.value = ''
  result.value = null
  selected.value = {}

  const number = (orderNumber ?? receiptNo.value).trim()
  if (!number) return

  loadingLookup.value = true
  try {
    const res = await $api(`/retail/orders/lookup-receipt?receipt_no=${encodeURIComponent(number)}`)
    receiptNo.value = number
    lookupResult.value = res.data
  } catch (e: any) {
    lookupResult.value = null
    error.value = e?.data?.message || 'Struk tidak ditemukan.'
  } finally {
    loadingLookup.value = false
  }
}

function changeQuantity(item: ReturnableItem, delta: number) {
  const current = selected.value[item.order_item_id]?.quantity ?? 0
  const next = Math.min(Math.max(current + delta, 0), item.quantity_returnable)

  if (next <= 0) {
    delete selected.value[item.order_item_id]
  } else {
    selected.value[item.order_item_id] = {
      quantity: next,
      condition: selected.value[item.order_item_id]?.condition ?? 'GOOD_RETURN_TO_STOCK',
    }
  }
  selected.value = { ...selected.value }
}

function setCondition(itemId: number, condition: ItemCondition) {
  const line = selected.value[itemId]
  if (line) line.condition = condition
}

function openConfirm() {
  if (!canSubmit.value) return
  error.value = ''
  showConfirm.value = true
}

async function submitReturn() {
  if (!lookupResult.value || !canSubmit.value) return

  submitting.value = true
  error.value = ''
  try {
    const res = await $api('/retail/returns', {
      method: 'POST',
      body: {
        receipt_no: receiptNo.value.trim(),
        return_type: returnType.value,
        reason: reason.value.trim(),
        lines: selectedLines.value.map((line) => ({
          original_order_item_id: line.item.order_item_id,
          quantity: line.quantity,
          condition: line.condition,
        })),
      },
    })

    result.value = {
      number: res.data?.return_number ?? '-',
      amount: Number(res.data?.total_refund_amount ?? 0),
      type: returnType.value,
    }
    showConfirm.value = false
    lookupResult.value = null
    selected.value = {}
    reason.value = ''
    receiptNo.value = ''
    loadRecent()
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal memproses retur.'
  } finally {
    submitting.value = false
  }
}

function formatCurrency(value: number) {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(value || 0)
}

function formatQty(value: number) {
  return Number(value.toFixed(3)).toString()
}

function formatTime(dateStr?: string) {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
}

function orderItemCount(order: any) {
  return (order.items || []).length
}

onMounted(loadRecent)
</script>

<template>
  <div class="min-h-screen bg-slate-100">
    <!-- Header -->
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white">
      <div class="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:px-6 lg:px-8">
        <button
          v-if="!isStoreManager"
          type="button"
          aria-label="Kembali ke kasir"
          class="-ml-2 flex h-12 w-12 shrink-0 cursor-pointer items-center justify-center rounded-xl text-teal-600 transition hover:bg-teal-50 active:bg-teal-100"
          @click="router.push(backTarget)"
        >
          <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
          </svg>
        </button>
        <div class="min-w-0">
          <h1 class="truncate text-xl font-semibold leading-tight text-slate-900">Retur / Tukar Barang</h1>
          <p class="truncate text-sm text-slate-500">
            {{ lookupResult ? 'Pilih item dan jenis penyelesaian' : 'Pilih transaksi terakhir atau cari nomor struk' }}
          </p>
        </div>
      </div>
    </header>

    <main
      class="mx-auto max-w-7xl space-y-4 p-4 sm:p-6 lg:p-8"
      :class="lookupResult && !result ? 'pb-36 lg:pb-8' : ''"
    >
      <!-- Hasil retur -->
      <div v-if="result" class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-8 text-center sm:p-10">
        <div class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-teal-50 text-teal-600">
          <AppIcon name="check" class="h-10 w-10" />
        </div>
        <h2 class="mt-5 text-2xl font-semibold text-slate-900">Retur berhasil diproses</h2>
        <p class="mt-1 text-base text-slate-500">Nomor retur {{ result.number }}</p>
        <div class="mt-6 rounded-xl bg-slate-50 px-4 py-4">
          <div class="text-sm text-slate-500">{{ result.type === 'REFUND_CASH' ? 'Refund tunai' : result.type === 'REFUND_VOUCHER' ? 'Nilai voucher' : 'Nilai barang ditukar' }}</div>
          <div class="mt-1 text-3xl font-semibold text-slate-900">{{ formatCurrency(result.amount) }}</div>
        </div>
        <div class="mt-6 grid gap-3 sm:grid-cols-2">
          <button
            type="button"
            class="h-14 cursor-pointer rounded-xl border border-slate-200 bg-white text-base font-semibold text-slate-700 transition hover:bg-slate-50 active:bg-slate-100"
            @click="reset"
          >
            Retur Lagi
          </button>
          <button
            type="button"
            class="h-14 cursor-pointer rounded-xl bg-teal-600 text-base font-semibold text-white transition hover:bg-teal-700 active:bg-teal-800"
            @click="router.push(backTarget)"
          >
            {{ isStoreManager ? 'Kembali ke Dashboard' : 'Kembali ke Kasir' }}
          </button>
        </div>
      </div>

      <template v-else>
        <div v-if="error && !showConfirm" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-base font-medium text-rose-700">
          {{ error }}
        </div>

        <!-- Langkah 1: pilih transaksi -->
        <template v-if="!lookupResult">
          <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5">
            <label for="receipt-no" class="mb-2 block text-sm font-medium text-slate-700">Nomor struk / order</label>
            <div class="flex gap-3">
              <div class="relative flex-1">
                <AppIcon name="search" class="pointer-events-none absolute left-4 top-1/2 h-6 w-6 -translate-y-1/2 text-slate-400" />
                <input
                  id="receipt-no"
                  v-model="receiptNo"
                  type="text"
                  autofocus
                  autocomplete="off"
                  placeholder="Ketik nomor order"
                  class="h-14 w-full rounded-xl border border-slate-200 bg-white pl-14 pr-4 text-base text-slate-900 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none focus:ring-4 focus:ring-teal-500/15"
                  @keyup.enter="lookup()"
                >
              </div>
              <button
                type="button"
                :disabled="loadingLookup || !receiptNo.trim()"
                class="h-14 shrink-0 cursor-pointer rounded-xl bg-teal-600 px-8 text-base font-semibold text-white transition hover:bg-teal-700 active:bg-teal-800 disabled:cursor-not-allowed disabled:opacity-50"
                @click="lookup()"
              >
                {{ loadingLookup ? 'Mencari...' : 'Cek Struk' }}
              </button>
            </div>
          </div>

          <div>
            <div class="mb-3 flex items-center justify-between px-1">
              <div>
                <div class="text-base font-semibold text-slate-900">Transaksi terakhir</div>
                <div class="text-sm text-slate-500">Ketuk transaksi untuk melihat item yang bisa diretur</div>
              </div>
              <button
                type="button"
                :disabled="loadingRecent"
                class="flex h-12 w-12 cursor-pointer items-center justify-center rounded-xl text-slate-500 transition hover:bg-white hover:text-slate-700 active:bg-slate-200 disabled:opacity-50"
                aria-label="Muat ulang transaksi"
                @click="loadRecent"
              >
                <AppIcon name="refresh" class="h-5 w-5" :class="loadingRecent ? 'animate-spin' : ''" />
              </button>
            </div>

            <div v-if="loadingRecent && recentOrders.length === 0" class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center text-base text-slate-400">
              Memuat transaksi...
            </div>

            <div v-else-if="recentOrders.length === 0" class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center">
              <div class="text-base font-medium text-slate-600">Belum ada transaksi lunas</div>
              <div class="mt-1 text-sm text-slate-400">Transaksi yang selesai dibayar akan muncul di sini</div>
            </div>

            <div v-else class="grid gap-3 md:grid-cols-2">
              <button
                v-for="order in recentOrders"
                :key="order.id"
                type="button"
                class="flex min-h-20 w-full cursor-pointer items-center justify-between gap-4 rounded-2xl border border-slate-200 bg-white px-5 py-4 text-left transition hover:border-teal-300 hover:bg-teal-50/50 active:bg-teal-50"
                @click="lookup(order.order_number)"
              >
                <div class="min-w-0">
                  <div class="truncate text-base font-semibold text-slate-900">{{ order.order_number }}</div>
                  <div class="mt-1 truncate text-sm text-slate-500">
                    {{ formatTime(order.transaction_time || order.created_at) }} · {{ orderItemCount(order) }} item
                    <template v-if="order.customer"> · {{ order.customer.name }}</template>
                  </div>
                </div>
                <div class="flex shrink-0 items-center gap-3">
                  <span class="text-lg font-semibold text-slate-900">{{ formatCurrency(order.total_amount) }}</span>
                  <svg class="h-5 w-5 text-slate-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                  </svg>
                </div>
              </button>
            </div>
          </div>
        </template>

        <!-- Langkah 2: pilih item & jenis penyelesaian -->
        <template v-else>
          <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_380px]">
            <!-- Kiri: transaksi + item -->
            <div class="space-y-4">
              <div class="flex items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 sm:px-5">
                <div class="min-w-0">
                  <div class="flex items-center gap-2">
                    <span class="truncate text-base font-semibold text-slate-900">{{ lookupResult.order.order_number }}</span>
                    <span class="shrink-0 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-600">LUNAS</span>
                  </div>
                  <div class="mt-0.5 text-sm text-slate-500">
                    {{ lookupResult.order.customer?.name || 'Pelanggan umum' }} · batas retur {{ lookupResult.return_window_days }} hari
                  </div>
                </div>
                <button
                  type="button"
                  class="h-12 shrink-0 cursor-pointer rounded-xl px-4 text-sm font-semibold text-teal-600 transition hover:bg-teal-50 active:bg-teal-100"
                  @click="reset"
                >
                  Ganti transaksi
                </button>
              </div>

              <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                <div class="border-b border-slate-200 px-4 py-3 sm:px-5">
                  <div class="text-base font-semibold text-slate-900">Pilih item yang diretur</div>
                  <div class="text-sm text-slate-500">Gunakan tombol − / + untuk mengatur jumlah</div>
                </div>

                <div class="divide-y divide-slate-100">
                  <div
                    v-for="item in lookupResult.items"
                    :key="item.order_item_id"
                    class="px-4 py-4 transition sm:px-5"
                    :class="selected[item.order_item_id] ? 'bg-teal-50/40' : ''"
                  >
                    <div class="flex items-start justify-between gap-3">
                      <div class="min-w-0">
                        <div class="text-base font-semibold text-slate-900">
                          {{ item.product_name }}
                          <span v-if="item.variant_name" class="font-normal text-slate-400">{{ item.variant_name }}</span>
                        </div>
                        <div class="mt-0.5 text-sm text-slate-500">
                          Terjual {{ formatQty(item.quantity_sold) }} · bisa diretur {{ formatQty(item.quantity_returnable) }}
                        </div>
                      </div>
                      <div class="shrink-0 text-base font-semibold text-slate-900">{{ formatCurrency(item.unit_price) }}</div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                      <div class="inline-flex items-center overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <button
                          type="button"
                          class="flex h-14 w-14 cursor-pointer items-center justify-center text-slate-600 transition hover:bg-slate-100 active:bg-slate-200 disabled:cursor-not-allowed disabled:opacity-40"
                          :disabled="!selected[item.order_item_id]"
                          :aria-label="`Kurangi jumlah ${item.product_name}`"
                          @click="changeQuantity(item, -1)"
                        >
                          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M5 12h14" />
                          </svg>
                        </button>
                        <div class="w-16 text-center text-lg font-semibold text-slate-900">
                          {{ formatQty(selected[item.order_item_id]?.quantity ?? 0) }}
                        </div>
                        <button
                          type="button"
                          class="flex h-14 w-14 cursor-pointer items-center justify-center text-slate-600 transition hover:bg-slate-100 active:bg-slate-200 disabled:cursor-not-allowed disabled:opacity-40"
                          :disabled="(selected[item.order_item_id]?.quantity ?? 0) >= item.quantity_returnable"
                          :aria-label="`Tambah jumlah ${item.product_name}`"
                          @click="changeQuantity(item, 1)"
                        >
                          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                            <path stroke-linecap="round" d="M12 5v14M5 12h14" />
                          </svg>
                        </button>
                      </div>

                      <div v-if="selected[item.order_item_id]" class="grid grid-cols-2 gap-1 rounded-xl bg-slate-100 p-1">
                        <button
                          type="button"
                          class="h-12 min-w-28 cursor-pointer whitespace-nowrap rounded-lg px-4 text-sm font-semibold transition"
                          :class="selected[item.order_item_id].condition === 'GOOD_RETURN_TO_STOCK'
                            ? 'bg-white text-teal-700 shadow-xs'
                            : 'text-slate-500 hover:text-slate-700'"
                          @click="setCondition(item.order_item_id, 'GOOD_RETURN_TO_STOCK')"
                        >
                          Layak Jual
                        </button>
                        <button
                          type="button"
                          class="h-12 min-w-28 cursor-pointer whitespace-nowrap rounded-lg px-4 text-sm font-semibold transition"
                          :class="selected[item.order_item_id].condition === 'DAMAGED_WASTE'
                            ? 'bg-white text-rose-600 shadow-xs'
                            : 'text-slate-500 hover:text-slate-700'"
                          @click="setCondition(item.order_item_id, 'DAMAGED_WASTE')"
                        >
                          Rusak
                        </button>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Kanan: penyelesaian + alasan + ringkasan (tablet landscape: menempel di samping) -->
            <aside class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 lg:sticky lg:top-24">
              <div class="mb-2 text-sm font-medium text-slate-700">Jenis penyelesaian</div>
              <div class="grid gap-2 sm:grid-cols-3 lg:grid-cols-1">
                <button
                  v-for="type in returnTypes"
                  :key="type.value"
                  type="button"
                  class="h-14 cursor-pointer rounded-xl border-2 text-base font-semibold transition"
                  :class="returnType === type.value
                    ? 'border-teal-600 bg-teal-50 text-teal-700'
                    : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300'"
                  @click="returnType = type.value"
                >
                  {{ type.label }}
                </button>
              </div>
              <p class="mt-2 text-sm text-slate-500">{{ typeNote }}</p>

              <div class="mt-5">
                <label for="reason" class="mb-1.5 block text-sm font-medium text-slate-700">Alasan retur*</label>
                <input
                  id="reason"
                  v-model="reason"
                  type="text"
                  autocomplete="off"
                  placeholder="Contoh: barang cacat / salah ukuran"
                  class="h-14 w-full rounded-xl border border-slate-200 bg-white px-4 text-base text-slate-900 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none focus:ring-4 focus:ring-teal-500/15"
                >
                <div class="mt-2 flex flex-wrap gap-2">
                  <button
                    v-for="r in quickReasons"
                    :key="r"
                    type="button"
                    class="h-11 cursor-pointer rounded-full border px-4 text-sm font-medium transition"
                    :class="reason === r
                      ? 'border-teal-600 bg-teal-50 text-teal-700'
                      : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300'"
                    @click="reason = r"
                  >
                    {{ r }}
                  </button>
                </div>
              </div>

              <!-- Ringkasan (hanya tablet landscape / desktop) -->
              <div class="mt-5 hidden border-t border-slate-200 pt-4 lg:block">
                <div class="text-sm text-slate-500">{{ formatQty(selectedQuantity) }} item · {{ valueLabel }}</div>
                <div class="mt-0.5 text-3xl font-semibold text-slate-900">{{ formatCurrency(returnValue) }}</div>
                <button
                  type="button"
                  :disabled="!canSubmit"
                  class="mt-4 h-14 w-full cursor-pointer rounded-xl bg-teal-600 text-base font-semibold text-white transition hover:bg-teal-700 active:bg-teal-800 disabled:cursor-not-allowed disabled:opacity-50"
                  @click="openConfirm"
                >
                  Proses Retur
                </button>
              </div>
            </aside>
          </div>
        </template>
      </template>
    </main>

    <!-- Ringkasan tetap di bawah (tablet portrait / HP) -->
    <div v-if="lookupResult && !result" class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 backdrop-blur lg:hidden">
      <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6">
        <div class="min-w-0">
          <div class="text-sm text-slate-500">{{ formatQty(selectedQuantity) }} item · {{ valueLabel }}</div>
          <div class="truncate text-2xl font-semibold text-slate-900">{{ formatCurrency(returnValue) }}</div>
        </div>
        <button
          type="button"
          :disabled="!canSubmit"
          class="h-14 shrink-0 cursor-pointer rounded-xl bg-teal-600 px-8 text-base font-semibold text-white transition hover:bg-teal-700 active:bg-teal-800 disabled:cursor-not-allowed disabled:opacity-50"
          @click="openConfirm"
        >
          Proses Retur
        </button>
      </div>
    </div>

    <!-- Konfirmasi -->
    <div v-if="showConfirm" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs">
      <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
        <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-5 py-4">
          <div>
            <h3 class="text-lg font-semibold text-slate-900">Konfirmasi Retur</h3>
            <p class="mt-0.5 text-sm text-slate-500">{{ lookupResult?.order.order_number }}</p>
          </div>
          <button
            type="button"
            class="-mr-2 flex h-12 w-12 cursor-pointer items-center justify-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
            aria-label="Tutup"
            @click="showConfirm = false"
          >
            <AppIcon name="x" class="h-5 w-5" />
          </button>
        </div>

        <div class="flex-1 space-y-4 overflow-y-auto px-5 py-4">
          <div v-if="error" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">
            {{ error }}
          </div>

          <div class="divide-y divide-slate-100 rounded-xl border border-slate-200">
            <div v-for="line in selectedLines" :key="line.item.order_item_id" class="flex items-start justify-between gap-3 px-4 py-3">
              <div class="min-w-0">
                <div class="truncate text-base font-medium text-slate-900">{{ line.item.product_name }}</div>
                <div class="text-sm text-slate-500">
                  {{ formatQty(line.quantity) }} × {{ formatCurrency(line.item.unit_price) }} ·
                  {{ line.condition === 'GOOD_RETURN_TO_STOCK' ? 'Layak jual' : 'Rusak' }}
                </div>
              </div>
              <div class="shrink-0 text-base font-semibold text-slate-900">
                {{ formatCurrency(line.quantity * line.item.unit_price) }}
              </div>
            </div>
          </div>

          <div class="rounded-xl bg-slate-50 px-4 py-3">
            <div class="flex items-center justify-between text-sm text-slate-500">
              <span>Jenis penyelesaian</span>
              <span class="font-semibold text-slate-700">{{ returnTypes.find((t) => t.value === returnType)?.label }}</span>
            </div>
            <div class="mt-2 flex items-end justify-between">
              <span class="text-sm text-slate-500">{{ valueLabel }}</span>
              <span class="text-2xl font-semibold text-slate-900">{{ formatCurrency(returnValue) }}</span>
            </div>
          </div>

          <div class="rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-500">
            Alasan: <span class="font-medium text-slate-700">{{ reason }}</span>
          </div>

          <div
            class="rounded-xl px-4 py-3 text-sm font-medium"
            :class="returnType === 'REFUND_CASH' ? 'bg-amber-50 text-amber-700' : 'bg-slate-50 text-slate-600'"
          >
            {{ typeNote }}
          </div>
        </div>

        <div class="grid grid-cols-2 gap-3 border-t border-slate-200 px-5 py-4">
          <button
            type="button"
            class="h-14 cursor-pointer rounded-xl border border-slate-200 bg-white text-base font-semibold text-slate-700 transition hover:bg-slate-50 active:bg-slate-100"
            @click="showConfirm = false"
          >
            Batal
          </button>
          <button
            type="button"
            :disabled="submitting"
            class="h-14 cursor-pointer rounded-xl bg-teal-600 text-base font-semibold text-white transition hover:bg-teal-700 active:bg-teal-800 disabled:cursor-not-allowed disabled:opacity-50"
            @click="submitReturn"
          >
            {{ submitting ? 'Memproses...' : 'Konfirmasi' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>