<script setup lang="ts">
definePageMeta({ layout: false, middleware: 'auth' })
useHead({ title: 'Retur Barang - POS' })

const { $api } = useNuxtApp()
const router = useRouter()

interface ReturnableItem {
  order_item_id: number; product_name: string; variant_name?: string | null
  quantity_sold: number; unit_price: number; quantity_returnable: number
}

const receiptNo = ref('')
const lookupResult = ref<{ order: any; items: ReturnableItem[]; return_window_days: number } | null>(null)
const error = ref('')
const success = ref('')
const loadingLookup = ref(false)
const submitting = ref(false)

const returnType = ref<'REFUND_CASH' | 'REFUND_VOUCHER' | 'EXCHANGE'>('REFUND_CASH')
const reason = ref('')
const selected = ref<Record<number, { quantity: number; condition: 'GOOD_RETURN_TO_STOCK' | 'DAMAGED_WASTE' }>>({})

async function lookup() {
  error.value = ''
  success.value = ''
  lookupResult.value = null
  selected.value = {}
  if (!receiptNo.value.trim()) return

  loadingLookup.value = true
  try {
    const res = await $api(`/retail/orders/lookup-receipt?receipt_no=${encodeURIComponent(receiptNo.value.trim())}`)
    lookupResult.value = res.data
  } catch (e: any) {
    error.value = e?.data?.message || 'Struk tidak ditemukan.'
  } finally {
    loadingLookup.value = false
  }
}

function toggleItem(item: ReturnableItem) {
  if (selected.value[item.order_item_id]) {
    delete selected.value[item.order_item_id]
  } else {
    selected.value[item.order_item_id] = { quantity: item.quantity_returnable, condition: 'GOOD_RETURN_TO_STOCK' }
  }
  selected.value = { ...selected.value }
}

const refundTotal = computed(() =>
  Object.entries(selected.value).reduce((sum, [itemId, sel]) => {
    const item = lookupResult.value?.items.find((i) => i.order_item_id === Number(itemId))
    return sum + (item ? sel.quantity * item.unit_price : 0)
  }, 0)
)

async function submitReturn() {
  submitting.value = true
  error.value = ''
  try {
    const payload = {
      receipt_no: receiptNo.value.trim(),
      return_type: returnType.value,
      reason: reason.value,
      lines: Object.entries(selected.value).map(([itemId, sel]) => ({
        original_order_item_id: Number(itemId),
        quantity: sel.quantity,
        condition: sel.condition,
      })),
    }
    const res = await $api('/retail/returns', { method: 'POST', body: payload })
    success.value = res.message || 'Retur diproses.'
    lookupResult.value = null
    selected.value = {}
    receiptNo.value = ''
    reason.value = ''
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal memproses retur.'
  } finally {
    submitting.value = false
  }
}

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v || 0)
</script>

<template>
  <div class="min-h-screen bg-slate-100">
    <header class="bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <button class="w-9 h-9 rounded-xl bg-slate-900 text-white flex items-center justify-center cursor-pointer" @click="router.back()">←</button>
        <div>
          <h1 class="font-black text-slate-900">Retur / Tukar Barang</h1>
          <p class="text-[11px] text-slate-500">Scan nomor struk asli untuk memulai</p>
        </div>
      </div>
    </header>

    <main class="max-w-3xl mx-auto p-4 space-y-4">
      <div v-if="error" class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-sm">{{ error }}</div>
      <div v-if="success" class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-700 text-sm font-bold">{{ success }}</div>

      <!-- Step 1: scan struk -->
      <div class="bg-white rounded-2xl p-5 shadow-sm">
        <label class="block text-xs font-bold text-slate-600 mb-2">Nomor Struk / Order</label>
        <div class="flex gap-2">
          <input
            v-model="receiptNo"
            type="text"
            placeholder="Scan / ketik no. order (contoh: ORD-JKT1-20261008-0001)"
            class="flex-1 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-teal-400"
            @keyup.enter="lookup"
          >
          <button
            :disabled="loadingLookup"
            class="px-5 py-2.5 bg-teal-600 hover:bg-teal-700 disabled:opacity-40 text-white text-sm font-bold rounded-xl cursor-pointer"
            @click="lookup"
          >{{ loadingLookup ? 'Mencari...' : 'Cek Struk' }}</button>
        </div>
      </div>

      <!-- Step 2: pilih item -->
      <template v-if="lookupResult">
        <div class="bg-white rounded-2xl p-5 shadow-sm">
          <div class="flex items-center justify-between mb-3">
            <div>
              <div class="font-black text-slate-900">{{ lookupResult.order.order_number }}</div>
              <div class="text-xs text-slate-500">
                {{ lookupResult.order.customer?.name || 'Pelanggan umum' }} · batas retur {{ lookupResult.return_window_days }} hari
              </div>
            </div>
            <span class="text-[10px] font-bold px-2 py-1 rounded-full bg-emerald-50 text-emerald-600">LUNAS</span>
          </div>

          <div class="divide-y divide-slate-100">
            <div v-for="item in lookupResult.items" :key="item.order_item_id" class="py-3 flex items-center gap-3">
              <input
                type="checkbox"
                :checked="!!selected[item.order_item_id]"
                class="h-4 w-4 accent-rose-600 cursor-pointer"
                @change="toggleItem(item)"
              >
              <div class="flex-1 min-w-0">
                <div class="font-bold text-sm text-slate-900">{{ item.product_name }} <span v-if="item.variant_name" class="text-slate-400">{{ item.variant_name }}</span></div>
                <div class="text-xs text-slate-500">Terjual {{ item.quantity_sold }}x · {{ formatCurrency(item.unit_price) }} · bisa diretur {{ item.quantity_returnable }}</div>
              </div>
              <template v-if="selected[item.order_item_id]">
                <input
                  v-model.number="selected[item.order_item_id].quantity"
                  type="number" min="0.001" :max="item.quantity_returnable" step="0.001"
                  class="w-20 border border-slate-200 rounded-lg px-2 py-1.5 text-sm text-center"
                >
                <select v-model="selected[item.order_item_id].condition" class="border border-slate-200 rounded-lg px-2 py-1.5 text-xs">
                  <option value="GOOD_RETURN_TO_STOCK">Layak jual</option>
                  <option value="DAMAGED_WASTE">Rusak</option>
                </select>
              </template>
            </div>
          </div>
        </div>

        <!-- Step 3: tipe retur -->
        <div class="bg-white rounded-2xl p-5 shadow-sm">
          <label class="block text-xs font-bold text-slate-600 mb-2">Tipe Retur</label>
          <div class="grid grid-cols-3 gap-2 mb-3">
            <button
              v-for="t in [
                { value: 'REFUND_CASH', label: '💸 Kembalikan Uang' },
                { value: 'EXCHANGE', label: '🔁 Tukar Barang' },
                { value: 'REFUND_VOUCHER', label: '🎟️ Voucher' },
              ]"
              :key="t.value"
              class="py-2.5 rounded-xl text-xs font-bold border-2 transition cursor-pointer"
              :class="returnType === t.value ? 'border-rose-500 bg-rose-50 text-rose-700' : 'border-slate-200 text-slate-600 hover:border-slate-300'"
              @click="returnType = t.value as any"
            >{{ t.label }}</button>
          </div>

          <label class="block text-xs font-bold text-slate-600 mb-1">Alasan retur</label>
          <input v-model="reason" type="text" placeholder="Contoh: barang cacat / salah ukuran" class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm mb-3">

          <div class="flex items-center justify-between">
            <div>
              <span class="text-xs text-slate-500 block">Total refund</span>
              <span class="font-black text-rose-600 text-lg">{{ formatCurrency(returnType === 'REFUND_CASH' ? refundTotal : 0) }}</span>
            </div>
            <button
              :disabled="submitting || !Object.keys(selected).length"
              class="px-6 py-3 bg-rose-600 hover:bg-rose-700 disabled:opacity-40 text-white text-sm font-black rounded-xl cursor-pointer"
              @click="submitReturn"
            >{{ submitting ? 'Memproses...' : 'Proses Retur' }}</button>
          </div>
        </div>
      </template>
    </main>
  </div>
</template>
