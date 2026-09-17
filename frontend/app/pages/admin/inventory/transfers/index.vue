<template>
  <div class="p-6 max-w-7xl mx-auto">
    <div class="mb-4">
      <NuxtLink to="/admin/inventory" class="text-xs font-semibold text-blue-600 hover:underline inline-flex items-center gap-1">
        <span>&larr;</span>
        <span>Kembali ke Ringkasan Inventori</span>
      </NuxtLink>
    </div>

    <div class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Transfer Stok Antar Gudang / Cabang</h1>
        <p class="text-gray-500 text-sm mt-1">Kelola pengiriman dan penerimaan mutasi barang antar lokasi</p>
      </div>
      <NuxtLink
        to="/admin/inventory/transfers/create"
        class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold transition shadow-xs"
      >
        + Buat Permintaan Transfer
      </NuxtLink>
    </div>

    <div class="space-y-3">
      <div
        v-for="t in transfers"
        :key="t.id"
        class="bg-white rounded-2xl border border-gray-100 p-5 shadow-xs hover:border-blue-200 transition"
      >
        <div class="flex items-center justify-between">
          <div>
            <div class="font-extrabold text-base text-gray-900 flex items-center gap-2">
              <span>{{ t.transfer_number }}</span>
              <span class="text-xs font-mono text-gray-400">#{{ t.id }}</span>
            </div>
            <div class="text-xs text-gray-600 mt-1 flex items-center gap-2">
              <span class="font-semibold text-slate-800">{{ t.from_warehouse?.name || 'Gudang Asal' }}</span>
              <span class="text-blue-500">➔</span>
              <span class="font-semibold text-slate-800">{{ t.to_warehouse?.name || 'Gudang Tujuan' }}</span>
              <span class="text-gray-300">•</span>
              <span class="text-gray-400">{{ formatDate(t.created_at) }}</span>
            </div>
          </div>

          <div class="flex items-center gap-3">
            <span
              class="text-xs px-3 py-1 rounded-full font-bold"
              :class="{
                'bg-gray-100 text-gray-600': t.status === 'DRAFT',
                'bg-blue-100 text-blue-700': t.status === 'REQUESTED',
                'bg-amber-100 text-amber-700': t.status === 'IN_TRANSIT',
                'bg-emerald-100 text-emerald-700': t.status === 'RECEIVED',
                'bg-rose-100 text-rose-700': t.status === 'REJECTED',
              }"
            >
              {{ t.status }}
            </span>

            <button
              v-if="t.status === 'REQUESTED'"
              @click="sendTransfer(t.id)"
              class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-bold transition cursor-pointer"
            >
              Kirim Barang ➔
            </button>
            <button
              v-if="t.status === 'IN_TRANSIT'"
              @click="receiveTransfer(t.id)"
              class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition cursor-pointer"
            >
              Konfirmasi Terima ✓
            </button>
          </div>
        </div>
      </div>

      <div v-if="transfers.length === 0" class="bg-white rounded-2xl border border-gray-100 p-12 text-center text-gray-400">
        <div class="text-4xl mb-2">🚚</div>
        <div class="font-medium text-gray-600">Belum ada transfer stok tercatat</div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'

definePageMeta({ middleware: 'auth' })
useHead({ title: 'Daftar Transfer Stok' })

const { $api } = useNuxtApp()
const transfers = ref<any[]>([])

async function fetchTransfers() {
  const res = await $api('/inventory/transfers')
  transfers.value = res.data || []
}

async function sendTransfer(id: number) {
  if (!confirm('Kirim transfer ini ke gudang tujuan?')) return
  await $api(`/inventory/transfers/${id}/send`, { method: 'POST' })
  fetchTransfers()
}

async function receiveTransfer(id: number) {
  if (!confirm('Konfirmasi barang fisik telah diterima?')) return
  await $api(`/inventory/transfers/${id}/receive`, { method: 'POST' })
  fetchTransfers()
}

const formatDate = (d: string) => new Date(d).toLocaleDateString('id-ID', { dateStyle: 'medium' })

onMounted(fetchTransfers)
</script>
