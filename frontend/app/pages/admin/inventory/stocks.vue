<template>
  <div class="p-6 max-w-7xl mx-auto">
    <div class="mb-4 flex items-center justify-between">
      <NuxtLink to="/admin/inventory" class="text-xs font-semibold text-blue-600 hover:underline inline-flex items-center gap-1">
        <span>&larr;</span>
        <span>Kembali ke Ringkasan Inventori</span>
      </NuxtLink>
    </div>

    <div class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Matriks Saldo Stok Produk & Bahan</h1>
        <p class="text-slate-500 text-sm mt-1">Status ketersediaan stok fisik, alokasi reserved, dan batas minimum</p>
      </div>
    </div>

    <!-- Filters -->
    <div class="flex gap-3 mb-5">
      <select v-model="filter.warehouse_id" @change="fetchStocks" class="border border-slate-200 rounded-xl px-3 py-2 text-sm bg-white">
        <option value="">Semua Gudang / Storage</option>
        <option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}</option>
      </select>
      <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer bg-white border border-slate-200 px-4 py-2 rounded-xl">
        <input v-model="filter.low_stock" type="checkbox" @change="fetchStocks" class="w-4 h-4 rounded text-orange-500" />
        <span>Hanya Peringatan Stok Menipis</span>
      </label>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
      <table class="w-full">
        <thead class="bg-slate-50 border-b border-slate-100">
          <tr>
            <th class="text-left px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Produk</th>
            <th class="text-left px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Gudang</th>
            <th class="text-right px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Stok Fisik</th>
            <th class="text-right px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Tersedia</th>
            <th class="text-right px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Min. Alert</th>
            <th class="text-center px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Status</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
          <tr v-for="stock in stocks" :key="stock.id" class="hover:bg-slate-50 transition-colors">
            <td class="px-6 py-4">
              <div class="font-bold text-slate-900">{{ stock.product?.name }}</div>
              <div v-if="stock.variant" class="text-xs text-slate-400 font-mono">{{ stock.variant.variant_name }}</div>
              <div class="text-xs text-slate-400 font-mono">SKU: {{ stock.product?.sku }}</div>
            </td>
            <td class="px-6 py-4 text-sm text-slate-600">{{ stock.warehouse?.name }}</td>
            <td class="px-6 py-4 text-right font-extrabold text-slate-900">{{ stock.quantity }}</td>
            <td class="px-6 py-4 text-right text-slate-700 font-medium">
              {{ (stock.quantity - (stock.reserved_quantity || 0)).toFixed(0) }}
            </td>
            <td class="px-6 py-4 text-right text-slate-400 text-sm">{{ stock.min_stock_alert }}</td>
            <td class="px-6 py-4 text-center">
              <span
                v-if="stock.quantity <= stock.min_stock_alert"
                class="text-xs px-2.5 py-1 bg-amber-100 text-amber-800 rounded-full font-bold inline-flex items-center gap-1"
              >
                <span>⚠️</span>
                <span>Menipis</span>
              </span>
              <span
                v-else
                class="text-xs px-2.5 py-1 bg-emerald-100 text-emerald-800 rounded-full font-bold"
              >
                OK
              </span>
            </td>
          </tr>
          <tr v-if="stocks.length === 0">
            <td colspan="6" class="px-6 py-12 text-center text-slate-400">
              <div class="text-4xl mb-2">📦</div>
              <div>Belum ada data stok produk</div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'

definePageMeta({ middleware: 'auth' })
useHead({ title: 'Saldo Stok - Inventori' })

const { $api } = useNuxtApp()
const stocks = ref<any[]>([])
const warehouses = ref<any[]>([])
const filter = ref({ warehouse_id: '', low_stock: false })

async function fetchStocks() {
  const params = new URLSearchParams()
  if (filter.value.warehouse_id) params.set('warehouse_id', filter.value.warehouse_id)
  if (filter.value.low_stock) params.set('low_stock', '1')
  const res = await $api(`/inventory/stocks?${params}`)
  stocks.value = res.data || []
}

onMounted(async () => {
  const w = await $api('/warehouses')
  warehouses.value = w.data || []
  fetchStocks()
})
</script>
