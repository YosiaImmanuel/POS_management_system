<template>
  <div class="flex h-screen bg-gray-100 overflow-hidden">

    <!-- ─── Left: Catalog Panel ──────────────────────────────────────────── -->
    <div class="flex flex-col flex-1 min-w-0 overflow-hidden">

      <!-- Top Bar -->
      <div class="bg-white border-b border-gray-200 px-4 py-3 flex items-center gap-3">
        <NuxtLink
          to="/"
          class="flex items-center gap-1.5 px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition shrink-0"
          title="Kembali ke Dashboard Backoffice"
        >
          <span>&larr;</span>
          <span class="hidden sm:inline">Dashboard</span>
        </NuxtLink>
        <div class="flex-1">
          <input
            v-model="search"
            type="text"
            placeholder="Cari produk atau scan barcode..."
            class="w-full bg-gray-100 rounded-xl px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400"
          />
        </div>
        <div class="flex items-center gap-2 text-sm text-gray-600 bg-gray-100 px-3 py-2 rounded-xl">
          <span class="w-2 h-2 rounded-full" :class="shiftStore.currentShift ? 'bg-green-500' : 'bg-red-500'"></span>
          <span>{{ shiftStore.currentShift ? `Shift #${shiftStore.currentShift.id}` : 'Shift Belum Dibuka' }}</span>
        </div>
        <button
          v-if="!shiftStore.currentShift"
          @click="showOpenShift = true"
          class="px-4 py-2 bg-blue-600 text-white text-sm font-semibold rounded-xl hover:bg-blue-700 transition-colors"
        >
          Buka Shift
        </button>
        <button
          v-else
          @click="showCloseShift = true"
          class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-semibold rounded-xl hover:bg-gray-300 transition-colors"
        >
          Tutup Shift
        </button>
      </div>

      <!-- Category Tabs -->
      <div class="bg-white border-b border-gray-200 flex gap-1 px-4 py-2 overflow-x-auto scrollbar-hide">
        <button
          @click="selectedCategory = null"
          class="flex-shrink-0 px-4 py-2 rounded-xl text-sm font-medium transition-colors"
          :class="selectedCategory === null ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
        >
          Semua
        </button>
        <button
          v-for="cat in catalog"
          :key="cat.id"
          @click="selectedCategory = cat.id"
          class="flex-shrink-0 px-4 py-2 rounded-xl text-sm font-medium transition-colors"
          :class="selectedCategory === cat.id ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'"
        >
          {{ cat.name }}
        </button>
      </div>

      <!-- Product Grid -->
      <div class="flex-1 overflow-y-auto p-4">
        <div v-if="loadingCatalog" class="flex items-center justify-center h-full">
          <div class="animate-spin w-10 h-10 border-4 border-blue-500 border-t-transparent rounded-full"></div>
        </div>

        <div v-else class="grid grid-cols-3 xl:grid-cols-4 gap-3">
          <button
            v-for="product in filteredProducts"
            :key="product.id"
            @click="openModifierModal(product)"
            class="bg-white rounded-2xl p-3 text-left shadow-sm hover:shadow-md transition-all hover:-translate-y-0.5 active:translate-y-0"
          >
            <div class="aspect-square bg-gray-100 rounded-xl mb-3 overflow-hidden">
              <img
                v-if="product.image_url"
                :src="product.image_url"
                :alt="product.name"
                class="w-full h-full object-cover"
              />
              <div v-else class="w-full h-full flex items-center justify-center text-3xl">
                🍽️
              </div>
            </div>
            <div class="font-medium text-gray-800 text-sm leading-snug mb-1">{{ product.name }}</div>
            <div class="font-bold text-blue-600">{{ formatCurrency(product.price) }}</div>
            <div v-if="product.variants?.length" class="text-xs text-gray-400 mt-0.5">
              {{ product.variants.length }} varian
            </div>
          </button>
        </div>

        <div v-if="!loadingCatalog && filteredProducts.length === 0" class="flex flex-col items-center justify-center h-64 text-gray-400">
          <div class="text-5xl mb-3">🔍</div>
          <div>Produk tidak ditemukan</div>
        </div>
      </div>
    </div>

    <!-- ─── Right: Cart Panel ──────────────────────────────────────────────── -->
    <div class="w-96 bg-white border-l border-gray-200 flex flex-col">

      <!-- Cart Header -->
      <div class="px-5 py-4 border-b border-gray-200 flex items-center justify-between">
        <div>
          <h2 class="font-bold text-gray-800">Keranjang</h2>
          <p class="text-xs text-gray-500">{{ cart.itemCount }} item</p>
        </div>
        <div class="flex gap-2">
          <select
            v-model="cart.orderType"
            class="text-xs border border-gray-200 rounded-lg px-2 py-1.5 bg-gray-50"
          >
            <option value="DINE_IN">Dine In</option>
            <option value="TAKE_AWAY">Take Away</option>
            <option value="DELIVERY">Delivery</option>
          </select>
          <button
            v-if="cart.items.length"
            @click="cart.clearCart()"
            class="text-xs text-red-500 hover:text-red-700 px-2 py-1.5 hover:bg-red-50 rounded-lg transition-colors"
          >
            Hapus Semua
          </button>
        </div>
      </div>

      <!-- Cart Items -->
      <div class="flex-1 overflow-y-auto px-4 py-3 space-y-2">
        <div v-if="cart.items.length === 0" class="flex flex-col items-center justify-center h-full text-gray-400">
          <div class="text-5xl mb-3">🛒</div>
          <div class="text-sm">Keranjang kosong</div>
          <div class="text-xs mt-1">Pilih produk untuk mulai transaksi</div>
        </div>

        <div
          v-for="(item, idx) in cart.items"
          :key="idx"
          class="bg-gray-50 rounded-xl p-3"
        >
          <div class="flex items-start justify-between gap-2">
            <div class="flex-1 min-w-0">
              <div class="font-medium text-gray-800 text-sm truncate">{{ item.name }}</div>
              <div v-if="item.variant_id" class="text-xs text-gray-500">{{ item.variant_name }}</div>
              <div v-if="item.modifiers.length" class="text-xs text-blue-600 mt-0.5">
                + {{ item.modifiers.map(m => m.name).join(', ') }}
              </div>
              <div v-if="item.notes" class="text-xs text-amber-600 italic mt-0.5">📝 {{ item.notes }}</div>
            </div>
            <button @click="cart.removeItem(idx)" class="text-gray-300 hover:text-red-400 transition-colors flex-shrink-0">✕</button>
          </div>

          <div class="flex items-center justify-between mt-2">
            <div class="flex items-center border border-gray-200 rounded-lg overflow-hidden">
              <button
                @click="cart.updateQuantity(idx, item.quantity - 1)"
                class="px-3 py-1.5 text-gray-600 hover:bg-gray-200 transition-colors font-bold"
              >−</button>
              <span class="px-3 text-sm font-bold text-gray-800">{{ item.quantity }}</span>
              <button
                @click="cart.updateQuantity(idx, item.quantity + 1)"
                class="px-3 py-1.5 text-gray-600 hover:bg-gray-200 transition-colors font-bold"
              >+</button>
            </div>
            <div class="font-bold text-gray-800 text-sm">
              {{ formatCurrency((item.unit_price + item.modifiers.reduce((s,m) => s+m.price, 0)) * item.quantity) }}
            </div>
          </div>
        </div>
      </div>

      <!-- Order Summary & Payment -->
      <div class="border-t border-gray-200 px-5 py-4">
        <div class="space-y-1.5 text-sm mb-4">
          <div class="flex justify-between text-gray-600">
            <span>Subtotal</span>
            <span>{{ formatCurrency(cart.subtotal) }}</span>
          </div>
          <div v-if="cart.taxAmount > 0" class="flex justify-between text-gray-600">
            <span>PPN ({{ (cart.taxRate * 100).toFixed(0) }}%)</span>
            <span>{{ formatCurrency(cart.taxAmount) }}</span>
          </div>
          <div v-if="cart.serviceCharge > 0" class="flex justify-between text-gray-600">
            <span>Service Charge</span>
            <span>{{ formatCurrency(cart.serviceCharge) }}</span>
          </div>
          <div v-if="cart.roundingAmount !== 0" class="flex justify-between text-gray-400 text-xs">
            <span>Pembulatan</span>
            <span>{{ formatCurrency(cart.roundingAmount) }}</span>
          </div>
          <div class="flex justify-between font-bold text-gray-900 text-base pt-2 border-t border-gray-200">
            <span>Total</span>
            <span>{{ formatCurrency(cart.totalAmount) }}</span>
          </div>
        </div>

        <button
          @click="submitOrder"
          :disabled="cart.items.length === 0 || !shiftStore.currentShift || submitting"
          class="w-full py-4 bg-blue-600 text-white rounded-2xl font-bold text-lg hover:bg-blue-700 disabled:opacity-40 transition-colors"
        >
          <span v-if="submitting">Memproses...</span>
          <span v-else>Bayar {{ formatCurrency(cart.totalAmount) }}</span>
        </button>

        <div v-if="!shiftStore.currentShift" class="text-center text-xs text-red-500 mt-2">
          Buka shift terlebih dahulu untuk memulai transaksi.
        </div>
      </div>
    </div>

    <!-- ─── Modals ──────────────────────────────────────────────────────────── -->
    <OpenShiftModal
      :show="showOpenShift"
      :register-id="registerId"
      @close="showOpenShift = false"
      @opened="onShiftOpened"
    />

    <CloseShiftModal
      :show="showCloseShift"
      :shift-id="shiftStore.currentShift?.id ?? 0"
      @close="showCloseShift = false"
      @closed="onShiftClosed"
    />

    <ProductModifierModal
      v-if="selectedProduct"
      :show="showModifierModal"
      :product-id="selectedProduct.id"
      :product-name="selectedProduct.name"
      :base-price="selectedProduct.price"
      :modifier-groups="selectedProduct.modifier_groups ?? []"
      @close="showModifierModal = false"
    />

    <PaymentModal
      v-if="pendingOrderId"
      :show="showPayment"
      :order-id="pendingOrderId"
      :total-amount="cart.totalAmount"
      @close="showPayment = false"
      @paid="onPaid"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { v4 as uuidv4 } from 'uuid'
import { usePosCartStore } from '~/stores/usePosCartStore'
import { usePosShiftStore } from '~/stores/usePosShiftStore'

definePageMeta({ layout: false, middleware: 'auth' })
useHead({ title: 'POS - Kasir' })

const cart = usePosCartStore()
const shiftStore = usePosShiftStore()
const { $api } = useNuxtApp()
const { terminal, user } = useAuth()

// State
const catalog = ref<any[]>([])
const loadingCatalog = ref(true)
const search = ref('')
const selectedCategory = ref<number | null>(null)
const selectedProduct = ref<any>(null)
const showModifierModal = ref(false)
const showOpenShift = ref(false)
const showCloseShift = ref(false)
const showPayment = ref(false)
const pendingOrderId = ref<number | null>(null)
const submitting = ref(false)

const registerId = computed(() => terminal.value?.register?.id || 1)

// Computed
const allProducts = computed(() => catalog.value.flatMap((c) => c.products || []))

const filteredProducts = computed(() => {
  let products = selectedCategory.value
    ? catalog.value.find((c) => c.id === selectedCategory.value)?.products ?? []
    : allProducts.value

  if (search.value) {
    const q = search.value.toLowerCase()
    products = products.filter(
      (p: any) =>
        p.name.toLowerCase().includes(q) ||
        p.sku?.toLowerCase().includes(q) ||
        p.barcode?.includes(q)
    )
  }

  return products
})

// Load catalog
onMounted(async () => {
  try {
    const data = await $api('/pos/catalog')
    catalog.value = data.data || []
  } catch (e) {
    console.error('Failed to load catalog:', e)
  } finally {
    loadingCatalog.value = false
  }

  // Load current shift
  try {
    const regId = registerId.value
    const data = await $api(`/pos/shifts/current?register_id=${regId}`)
    if (data.data) shiftStore.setShift(data.data)
  } catch {}
})

function openModifierModal(product: any) {
  selectedProduct.value = product
  showModifierModal.value = true
}

async function submitOrder() {
  if (cart.items.length === 0 || !shiftStore.currentShift) return
  submitting.value = true

  try {
    const payload = cart.toOrderPayload(registerId.value, shiftStore.currentShift.id, uuidv4())
    const data = await $api('/pos/orders', { method: 'POST', body: payload })
    pendingOrderId.value = data.data.id
    showPayment.value = true
  } catch (e: any) {
    alert(e?.data?.message ?? 'Gagal membuat pesanan.')
  } finally {
    submitting.value = false
  }
}

function onPaid(result: any) {
  alert(`✅ Pembayaran berhasil!\nKembalian: ${formatCurrency(result.change)}`)
  cart.clearCart()
  pendingOrderId.value = null
}

function onShiftOpened(shift: any) {
  shiftStore.setShift(shift)
}

function onShiftClosed() {
  shiftStore.clearShift()
}

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v)
</script>

<style scoped>
.scrollbar-hide::-webkit-scrollbar { display: none; }
.scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
</style>
