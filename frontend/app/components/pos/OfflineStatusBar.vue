<template>
  <div
    v-if="!isOnline || pendingCount > 0"
    class="px-4 py-2 text-xs font-bold flex items-center justify-between transition-all duration-300 shadow-xs"
    :class="!isOnline ? 'bg-amber-500 text-slate-950' : 'bg-emerald-600 text-white'"
  >
    <div class="flex items-center gap-2">
      <span class="inline-block w-2.5 h-2.5 rounded-full animate-ping" :class="!isOnline ? 'bg-slate-950' : 'bg-emerald-200'"></span>
      <span>
        {{ !isOnline ? '<AppIcon name="alert" class="w-4 h-4" /> MODE OFFLINE — Transaksi tetap dapat dibuat & disimpan di antrean lokal' : ' Jaringan Online Pulih' }}
      </span>
      <span v-if="pendingCount > 0" class="px-2 py-0.5 rounded-full bg-slate-950/20 text-white font-mono text-[11px]">
        {{ pendingCount }} pesanan tersimpan
      </span>
    </div>

    <div class="flex items-center gap-2">
      <button
        v-if="isOnline && pendingCount > 0"
        type="button"
        @click="syncOfflineOrders"
        :disabled="syncing"
        class="px-3 py-1 bg-white text-emerald-800 rounded-lg text-xs font-bold hover:bg-emerald-50 transition cursor-pointer"
      >
        {{ syncing ? 'Menyinkronkan...' : 'Sinkronkan Sekarang ' }}
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue'

const { $api } = useNuxtApp()

const isOnline = ref(true)
const pendingCount = ref(0)
const syncing = ref(false)

const STORAGE_KEY = 'pos_offline_orders_queue'

function getQueue(): any[] {
  try {
    const raw = localStorage.getItem(STORAGE_KEY)
    return raw ? JSON.parse(raw) : []
  } catch {
    return []
  }
}

function updatePendingCount() {
  pendingCount.value = getQueue().length
}

async function syncOfflineOrders() {
  const queue = getQueue()
  if (queue.length === 0) return

  syncing.value = true
  try {
    const res = await $api('/pos/sync/batch-orders', {
      method: 'POST',
      body: { orders: queue },
    })

    // Remove successfully processed
    const results = res.results || []
    const successKeys = new Set(results.filter((r: any) => r.status === 'success').map((r: any) => r.idempotency_key))
    const remaining = queue.filter((item: any) => !successKeys.has(item.idempotency_key))

    localStorage.setItem(STORAGE_KEY, JSON.stringify(remaining))
    updatePendingCount()
  } catch (e) {
    console.error('Failed to sync offline orders', e)
  } finally {
    syncing.value = false
  }
}

function handleOnline() {
  isOnline.value = true
  syncOfflineOrders()
}

function handleOffline() {
  isOnline.value = false
}

onMounted(() => {
  if (typeof window !== 'undefined') {
    isOnline.value = window.navigator.onLine
    window.addEventListener('online', handleOnline)
    window.addEventListener('offline', handleOffline)
    updatePendingCount()
  }
})

onUnmounted(() => {
  if (typeof window !== 'undefined') {
    window.removeEventListener('online', handleOnline)
    window.removeEventListener('offline', handleOffline)
  }
})
</script>
