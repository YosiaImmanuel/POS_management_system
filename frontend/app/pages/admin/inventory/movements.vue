<template>
  <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
      <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Kartu Stok & Audit Mutasi</h1>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
      <table class="w-full">
        <thead class="bg-slate-50 border-b border-slate-100">
          <tr>
            <th class="text-left px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Waktu</th>
            <th class="text-left px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Produk</th>
            <th class="text-left px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Gudang</th>
            <th class="text-left px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Tipe Mutasi</th>
            <th class="text-right px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Perubahan</th>
            <th class="text-right px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Sebelum</th>
            <th class="text-right px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Sesudah</th>
            <th class="text-left px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Catatan</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-50 text-sm">
          <tr v-for="move in movements" :key="move.id" class="hover:bg-slate-50 transition-colors">
            <td class="px-6 py-3.5 text-slate-500 text-xs">{{ formatDate(move.created_at) }}</td>
            <td class="px-6 py-3.5 font-bold text-slate-900">{{ move.product?.name }}</td>
            <td class="px-6 py-3.5 text-slate-600">{{ move.warehouse?.name }}</td>
            <td class="px-6 py-3.5">
              <span class="text-xs px-2.5 py-1 rounded-full font-bold" :class="movementTypeClass(move.type)">
                {{ move.type }}
              </span>
            </td>
            <td class="px-6 py-3.5 text-right font-extrabold" :class="move.quantity_change >= 0 ? 'text-emerald-600' : 'text-rose-600'">
              {{ move.quantity_change >= 0 ? '+' : '' }}{{ move.quantity_change }}
            </td>
            <td class="px-6 py-3.5 text-right text-slate-500">{{ move.quantity_before }}</td>
            <td class="px-6 py-3.5 text-right text-slate-800 font-bold">{{ move.quantity_after }}</td>
            <td class="px-6 py-3.5 text-slate-500 text-xs truncate max-w-xs">{{ move.notes || '—' }}</td>
          </tr>
          <tr v-if="movements.length === 0">
            <td colspan="8" class="px-6 py-12 text-center text-slate-400">
              <div class="text-4xl mb-2"><AppIcon name="receipt" class="w-4 h-4" /></div>
              <div>Belum ada mutasi stok tercatat</div>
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
useHead({ title: 'Kartu Stok - Inventori' })

const { $api } = useNuxtApp()
const movements = ref<any[]>([])

async function fetchMovements() {
  const res = await $api('/inventory/movements')
  movements.value = res.data || []
}

const movementTypeClass = (type: string) => ({
  SALE: 'bg-rose-100 text-rose-700',
  RETURN: 'bg-emerald-100 text-emerald-700',
  PURCHASE: 'bg-blue-100 text-blue-700',
  TRANSFER_IN: 'bg-cyan-100 text-cyan-700',
  TRANSFER_OUT: 'bg-orange-100 text-orange-700',
  ADJUSTMENT: 'bg-purple-100 text-purple-700',
  OPNAME: 'bg-amber-100 text-amber-700',
  WASTE: 'bg-slate-100 text-slate-700',
}[type] ?? 'bg-slate-100 text-slate-600')

const formatDate = (d: string) => new Date(d).toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' })

onMounted(fetchMovements)
</script>
