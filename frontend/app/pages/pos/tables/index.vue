<script setup lang="ts">
interface DiningTable {
  id: number
  table_number: string
  capacity: number
  shape: 'SQUARE' | 'ROUND'
  pos_x: number
  pos_y: number
  status: string
  current_order_id: number | null
  current_order?: { id: number; order_number: string; total_amount: number; status: string; created_at: string } | null
}

interface DiningArea { id: number; name: string; tables: DiningTable[] }

import MoveMergeTableModal from '~/components/fnb/MoveMergeTableModal.vue'

const { $api } = useNuxtApp()
const { user } = useAuth()
const { subscribe, unsubscribe } = useRealtime()
const areas = ref<DiningArea[]>([])
const loading = ref(true)
const error = ref('')
const selectedTable = ref<DiningTable | null>(null)
const operation = ref<'move' | 'merge' | null>(null)

const statusStyles: Record<string, string> = {
  AVAILABLE: 'bg-emerald-100 border-emerald-300 text-emerald-800',
  OCCUPIED: 'bg-rose-100 border-rose-300 text-rose-800',
  RESERVED: 'bg-amber-100 border-amber-300 text-amber-800',
  BILLING: 'bg-blue-100 border-blue-300 text-blue-800',
  CLEANING: 'bg-slate-200 border-slate-300 text-slate-700',
}

const allTables = computed(() => areas.value.flatMap((area) => area.tables))
const money = (value: number | null | undefined) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value || 0)

async function loadTables() {
  try {
    error.value = ''
    const response = await $api('/fnb/tables/status')
    areas.value = response.data || []
  } catch (err: any) {
    error.value = err?.data?.message || 'Denah meja tidak dapat dimuat.'
  } finally {
    loading.value = false
  }
}

function selectTable(table: DiningTable) {
  if (table.status === 'AVAILABLE') {
    navigateTo({ path: '/pos', query: { table_id: table.id } })
    return
  }
  selectedTable.value = table
}

// Second round: buka POS dalam mode menambah item ke bill meja ini.
function addOrder(table: DiningTable) {
  if (!table.current_order_id) return
  navigateTo({ path: '/pos', query: { table_id: table.id, append_order_id: table.current_order_id } })
}

function openOperation(mode: 'move' | 'merge') {
  operation.value = mode
}

function closeOperation() {
  operation.value = null
  selectedTable.value = null
}

onMounted(async () => {
  await loadTables()
  const outletId = user.value?.active_outlet?.id
  if (outletId) subscribe(`private-outlets.${outletId}`)?.bind('DiningTableStatusChanged', loadTables)
})

onUnmounted(() => {
  const outletId = user.value?.active_outlet?.id
  if (outletId) unsubscribe(`private-outlets.${outletId}`)
})
</script>

<template>
  <div class="min-h-screen bg-slate-50 p-4 md:p-6">
    <div class="mx-auto max-w-7xl">
      <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
          <p class="text-xs font-bold uppercase tracking-[0.2em] text-blue-600">F&B Operations</p>
          <h1 class="text-2xl font-black text-slate-900">Denah Meja</h1>
          <p class="mt-1 text-sm text-slate-500">Pantau status meja dan pesanan aktif secara realtime.</p>
        </div>
        <button class="rounded-xl bg-white px-4 py-2 text-sm font-bold text-slate-700 shadow-sm ring-1 ring-slate-200 hover:bg-slate-100" @click="loadTables">Muat ulang</button>
      </header>

      <div class="mb-5 flex flex-wrap gap-2 text-xs font-bold text-slate-600">
        <span v-for="(style, status) in statusStyles" :key="status" class="flex items-center gap-2 rounded-full bg-white px-3 py-2 ring-1 ring-slate-200"><i class="h-2.5 w-2.5 rounded-full" :class="style.split(' ')[0]"></i>{{ status }}</span>
      </div>

      <div v-if="error" class="mb-4 rounded-xl bg-rose-50 p-4 text-sm font-semibold text-rose-700">{{ error }}</div>
      <div v-if="loading" class="rounded-2xl bg-white p-12 text-center text-sm text-slate-500 shadow-sm">Memuat denah meja...</div>
      <div v-else-if="!areas.length" class="rounded-2xl bg-white p-12 text-center text-sm text-slate-500 shadow-sm">Belum ada area meja.</div>
      <section v-for="area in areas" :key="area.id" class="mb-6 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
        <div class="mb-4 flex items-center justify-between"><h2 class="font-extrabold text-slate-900">{{ area.name }}</h2><span class="text-xs font-semibold text-slate-400">{{ area.tables.length }} meja</span></div>
        <div class="relative min-h-[300px] overflow-auto rounded-xl bg-slate-100 p-3" style="background-image: linear-gradient(to right, rgba(148,163,184,.18) 1px, transparent 1px), linear-gradient(to bottom, rgba(148,163,184,.18) 1px, transparent 1px); background-size: 32px 32px;">
          <button v-for="table in area.tables" :key="table.id" class="absolute flex h-24 w-28 flex-col items-center justify-center border-2 text-center shadow-sm transition hover:-translate-y-0.5 hover:shadow-md" :class="[statusStyles[table.status] || statusStyles.AVAILABLE, table.shape === 'ROUND' ? 'rounded-full' : 'rounded-xl']" :style="{ left: `${table.pos_x}px`, top: `${table.pos_y}px` }" @click="selectTable(table)">
            <span class="text-base font-black">{{ table.table_number }}</span><span class="text-[10px] font-bold uppercase">{{ table.status }}</span><span v-if="table.current_order" class="mt-1 max-w-24 truncate text-[10px]">{{ money(table.current_order.total_amount) }}</span>
          </button>
        </div>
      </section>
    </div>

    <div v-if="selectedTable" class="fixed inset-0 z-40 flex items-center justify-center bg-slate-950/40 p-4" @click.self="selectedTable = null">
      <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
        <div class="flex items-start justify-between"><div><p class="text-xs font-bold uppercase tracking-widest text-slate-400">Meja {{ selectedTable.table_number }}</p><h2 class="mt-1 text-xl font-black text-slate-900">{{ selectedTable.status }}</h2></div><button class="text-xl text-slate-400" @click="selectedTable = null">×</button></div>
        <div v-if="selectedTable.current_order" class="mt-5 rounded-xl bg-slate-50 p-4"><div class="flex justify-between text-sm"><span class="font-semibold text-slate-500">{{ selectedTable.current_order.order_number }}</span><strong>{{ money(selectedTable.current_order.total_amount) }}</strong></div></div>
        <button class="mt-5 w-full rounded-xl bg-emerald-600 px-3 py-3 text-sm font-bold text-white disabled:opacity-40" :disabled="!selectedTable.current_order_id" @click="addOrder(selectedTable)">Tambah pesanan</button>
        <div class="mt-2 grid grid-cols-2 gap-2"><button class="rounded-xl bg-blue-600 px-3 py-3 text-sm font-bold text-white disabled:opacity-40" :disabled="!selectedTable.current_order_id" @click="openOperation('move')">Pindah meja</button><button class="rounded-xl bg-slate-900 px-3 py-3 text-sm font-bold text-white disabled:opacity-40" :disabled="!selectedTable.current_order_id" @click="openOperation('merge')">Gabung meja</button></div>
      </div>
    </div>
    <MoveMergeTableModal v-if="operation && selectedTable" :show="true" :mode="operation" :order="selectedTable.current_order" :tables="allTables" @close="closeOperation" @saved="loadTables" />
  </div>
</template>
