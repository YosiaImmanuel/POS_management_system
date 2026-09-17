<template>
  <div class="p-6 max-w-7xl mx-auto">
    <div class="mb-4">
      <NuxtLink to="/" class="text-xs font-semibold text-blue-600 hover:underline inline-flex items-center gap-1">
        <span>&larr;</span>
        <span>Kembali ke Dashboard</span>
      </NuxtLink>
    </div>
    <!-- Header Tabs -->
    <div class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Manajemen Inventori & Stok</h1>
        <p class="text-gray-500 text-sm mt-1">Monitor stok bahan baku, pergerakan mutasi, transfer gudang, dan stock opname</p>
      </div>
    </div>

    <div class="flex gap-2 mb-6">
      <button v-for="tab in tabs" :key="tab.key" @click="activeTab = tab.key"
        class="px-4 py-2 rounded-xl text-sm font-medium transition-colors"
        :class="activeTab === tab.key ? 'bg-blue-600 text-white' : 'bg-white border border-gray-200 text-gray-700 hover:bg-gray-50'"
      >
        {{ tab.label }}
      </button>
    </div>

    <!-- ─── Stocks Tab ──────────────────────────────────────────────────────── -->
    <div v-if="activeTab === 'stocks'">
      <div class="flex gap-3 mb-4">
        <select v-model="stockFilter.warehouse_id" @change="fetchStocks" class="border border-gray-200 rounded-xl px-3 py-2 text-sm">
          <option value="">Semua Gudang</option>
          <option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}</option>
        </select>
        <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
          <input v-model="stockFilter.low_stock" type="checkbox" @change="fetchStocks" class="w-4 h-4 rounded text-orange-500" />
          Hanya Stok Menipis
        </label>
      </div>

      <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full">
          <thead class="bg-gray-50 border-b border-gray-100">
            <tr>
              <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Produk</th>
              <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Gudang</th>
              <th class="text-right px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Stok</th>
              <th class="text-right px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Tersedia</th>
              <th class="text-right px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Min Alert</th>
              <th class="text-center px-6 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50">
            <tr v-for="stock in stocks" :key="stock.id" class="hover:bg-gray-50 transition-colors">
              <td class="px-6 py-4">
                <div class="font-medium text-gray-900">{{ stock.product?.name }}</div>
                <div v-if="stock.variant" class="text-xs text-gray-400">{{ stock.variant.variant_name }}</div>
              </td>
              <td class="px-6 py-4 text-sm text-gray-600">{{ stock.warehouse?.name }}</td>
              <td class="px-6 py-4 text-right font-semibold text-gray-800">{{ stock.quantity }}</td>
              <td class="px-6 py-4 text-right text-gray-600">{{ (stock.quantity - stock.reserved_quantity).toFixed(3) }}</td>
              <td class="px-6 py-4 text-right text-gray-400 text-sm">{{ stock.min_stock_alert }}</td>
              <td class="px-6 py-4 text-center">
                <span v-if="stock.quantity <= stock.min_stock_alert" class="text-xs px-2 py-1 bg-orange-100 text-orange-700 rounded-full font-medium">⚠ Menipis</span>
                <span v-else class="text-xs px-2 py-1 bg-green-100 text-green-700 rounded-full font-medium">OK</span>
              </td>
            </tr>
            <tr v-if="stocks.length === 0">
              <td colspan="6" class="px-6 py-12 text-center text-gray-400">
                <div class="text-4xl mb-2">📦</div>
                <div>Belum ada data stok</div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ─── Movements Tab ──────────────────────────────────────────────────── -->
    <div v-if="activeTab === 'movements'">
      <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full">
          <thead class="bg-gray-50 border-b border-gray-100">
            <tr>
              <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase">Waktu</th>
              <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase">Produk</th>
              <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase">Tipe</th>
              <th class="text-right px-6 py-3 text-xs font-semibold text-gray-500 uppercase">Perubahan</th>
              <th class="text-right px-6 py-3 text-xs font-semibold text-gray-500 uppercase">Sebelum</th>
              <th class="text-right px-6 py-3 text-xs font-semibold text-gray-500 uppercase">Sesudah</th>
              <th class="text-left px-6 py-3 text-xs font-semibold text-gray-500 uppercase">Catatan</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50">
            <tr v-for="move in movements" :key="move.id" class="hover:bg-gray-50 transition-colors text-sm">
              <td class="px-6 py-3 text-gray-500">{{ formatDate(move.created_at) }}</td>
              <td class="px-6 py-3 font-medium text-gray-800">{{ move.product?.name }}</td>
              <td class="px-6 py-3">
                <span class="text-xs px-2 py-1 rounded-full font-medium"
                  :class="movementTypeClass(move.type)"
                >{{ move.type }}</span>
              </td>
              <td class="px-6 py-3 text-right font-semibold"
                :class="move.quantity_change >= 0 ? 'text-green-600' : 'text-red-500'"
              >
                {{ move.quantity_change >= 0 ? '+' : '' }}{{ move.quantity_change }}
              </td>
              <td class="px-6 py-3 text-right text-gray-500">{{ move.quantity_before }}</td>
              <td class="px-6 py-3 text-right text-gray-700 font-medium">{{ move.quantity_after }}</td>
              <td class="px-6 py-3 text-gray-500 truncate max-w-xs">{{ move.notes ?? '—' }}</td>
            </tr>
            <tr v-if="movements.length === 0">
              <td colspan="7" class="px-6 py-12 text-center text-gray-400">
                <div class="text-4xl mb-2">📋</div>
                <div>Belum ada pergerakan stok</div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ─── Transfers Tab ─────────────────────────────────────────────────── -->
    <div v-if="activeTab === 'transfers'">
      <div class="flex justify-end mb-4">
        <button @click="showTransferModal = true" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-sm font-semibold hover:bg-blue-700 transition-colors">
          + Buat Transfer
        </button>
      </div>
      <div class="space-y-3">
        <div v-for="t in transfers" :key="t.id" class="bg-white rounded-2xl border border-gray-100 p-5">
          <div class="flex items-center justify-between">
            <div>
              <div class="font-semibold text-gray-900">{{ t.transfer_number }}</div>
              <div class="text-sm text-gray-500 mt-0.5">
                {{ t.from_warehouse?.name }} → {{ t.to_warehouse?.name }}
              </div>
            </div>
            <span class="text-xs px-3 py-1 rounded-full font-medium"
              :class="{
                'bg-gray-100 text-gray-600': t.status === 'DRAFT',
                'bg-blue-100 text-blue-700': t.status === 'REQUESTED',
                'bg-amber-100 text-amber-700': t.status === 'IN_TRANSIT',
                'bg-green-100 text-green-700': t.status === 'RECEIVED',
                'bg-red-100 text-red-700': t.status === 'REJECTED',
              }"
            >{{ t.status }}</span>
          </div>
          <div class="flex gap-3 mt-3">
            <button v-if="t.status === 'REQUESTED'" @click="sendTransfer(t.id)" class="text-sm text-amber-600 hover:text-amber-800 font-medium">Kirim →</button>
            <button v-if="t.status === 'IN_TRANSIT'" @click="receiveTransfer(t.id)" class="text-sm text-green-600 hover:text-green-800 font-medium">Konfirmasi Terima ✓</button>
          </div>
        </div>
        <div v-if="transfers.length === 0" class="bg-white rounded-2xl border border-gray-100 p-12 text-center text-gray-400">
          <div class="text-4xl mb-2">🚚</div>
          <div>Belum ada transfer stok</div>
        </div>
      </div>
    </div>

    <!-- ─── Opnames Tab ────────────────────────────────────────────────────── -->
    <div v-if="activeTab === 'opnames'">
      <div class="flex justify-end mb-4">
        <button @click="createOpname" class="px-4 py-2 bg-blue-600 text-white rounded-xl text-sm font-semibold hover:bg-blue-700 transition-colors">
          + Buat Opname
        </button>
      </div>
      <div class="space-y-3">
        <div v-for="o in opnames" :key="o.id" class="bg-white rounded-2xl border border-gray-100 p-5 flex items-center justify-between">
          <div>
            <div class="font-semibold text-gray-900">{{ o.opname_number }}</div>
            <div class="text-sm text-gray-500 mt-0.5">{{ o.warehouse?.name }} • {{ o.scheduled_date }}</div>
          </div>
          <div class="flex items-center gap-3">
            <span class="text-xs px-3 py-1 rounded-full font-medium"
              :class="{
                'bg-gray-100 text-gray-600': o.status === 'DRAFT',
                'bg-blue-100 text-blue-700': o.status === 'IN_PROGRESS',
                'bg-amber-100 text-amber-700': o.status === 'PENDING_APPROVAL',
                'bg-green-100 text-green-700': o.status === 'APPROVED',
                'bg-red-100 text-red-700': o.status === 'REJECTED',
              }"
            >{{ o.status }}</span>
            <button v-if="o.status === 'PENDING_APPROVAL'" @click="approveOpname(o.id)" class="text-sm text-green-600 hover:text-green-800 font-medium">Setujui</button>
            <NuxtLink :to="`/admin/inventory/opname/${o.id}`" class="text-sm text-blue-600 hover:text-blue-800 font-medium">Detail</NuxtLink>
          </div>
        </div>
        <div v-if="opnames.length === 0" class="bg-white rounded-2xl border border-gray-100 p-12 text-center text-gray-400">
          <div class="text-4xl mb-2">📊</div>
          <div>Belum ada data opname</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, watch } from 'vue'

definePageMeta({ middleware: 'auth' })
useHead({ title: 'Inventori - Admin' })

const { $api } = useNuxtApp()
const activeTab = ref('stocks')
const tabs = [
  { key: 'stocks', label: 'Posisi Stok' },
  { key: 'movements', label: 'Kartu Stok' },
  { key: 'transfers', label: 'Transfer' },
  { key: 'opnames', label: 'Opname' },
]

const stocks = ref<any[]>([])
const movements = ref<any[]>([])
const transfers = ref<any[]>([])
const opnames = ref<any[]>([])
const warehouses = ref<any[]>([])
const showTransferModal = ref(false)
const stockFilter = ref({ warehouse_id: '', low_stock: false })

async function fetchStocks() {
  const params = new URLSearchParams()
  if (stockFilter.value.warehouse_id) params.set('warehouse_id', stockFilter.value.warehouse_id)
  if (stockFilter.value.low_stock) params.set('low_stock', '1')
  const data = await $api(`/inventory/stocks?${params}`)
  stocks.value = data.data
}

async function fetchMovements() {
  const data = await $api('/inventory/movements')
  movements.value = data.data
}

async function fetchTransfers() {
  const data = await $api('/inventory/transfers')
  transfers.value = data.data
}

async function fetchOpnames() {
  const data = await $api('/inventory/opnames')
  opnames.value = data.data
}

async function sendTransfer(id: number) {
  if (!confirm('Kirim transfer ini?')) return
  await $api(`/inventory/transfers/${id}/send`, { method: 'POST' })
  fetchTransfers()
}

async function receiveTransfer(id: number) {
  if (!confirm('Konfirmasi stok diterima?')) return
  await $api(`/inventory/transfers/${id}/receive`, { method: 'POST' })
  fetchTransfers()
}

async function createOpname() {
  const warehouseId = prompt('Masukkan ID Gudang untuk opname:')
  if (!warehouseId) return
  const scheduledDate = prompt('Tanggal opname (YYYY-MM-DD):', new Date().toISOString().substring(0, 10))
  if (!scheduledDate) return
  await $api('/inventory/opnames', { method: 'POST', body: { warehouse_id: Number(warehouseId), scheduled_date: scheduledDate } })
  fetchOpnames()
}

async function approveOpname(id: number) {
  if (!confirm('Setujui opname dan terapkan penyesuaian stok?')) return
  await $api(`/inventory/opnames/${id}/approve`, { method: 'POST' })
  fetchOpnames()
}

const movementTypeClass = (type: string) => ({
  'SALE': 'bg-red-100 text-red-700',
  'RETURN': 'bg-green-100 text-green-700',
  'PURCHASE': 'bg-blue-100 text-blue-700',
  'TRANSFER_IN': 'bg-cyan-100 text-cyan-700',
  'TRANSFER_OUT': 'bg-orange-100 text-orange-700',
  'ADJUSTMENT': 'bg-purple-100 text-purple-700',
  'OPNAME': 'bg-amber-100 text-amber-700',
  'WASTE': 'bg-gray-100 text-gray-700',
}[type] ?? 'bg-gray-100 text-gray-600')

const formatDate = (d: string) => new Date(d).toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' })

watch(activeTab, (tab) => {
  if (tab === 'stocks') fetchStocks()
  if (tab === 'movements') fetchMovements()
  if (tab === 'transfers') fetchTransfers()
  if (tab === 'opnames') fetchOpnames()
})

onMounted(async () => {
  const wData = await $api('/warehouses')
  warehouses.value = wData.data ?? []
  fetchStocks()
})
</script>
