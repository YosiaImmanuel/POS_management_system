<script setup lang="ts">
/**
 * Modal pilih meja untuk pesanan Dine In.
 *
 * Alurnya: pilih area (layout) → denah meja area itu tampil → klik meja yang
 * tersedia → emit select → POS lanjut dengan meja tersebut.
 */
interface DiningTable {
  id: number
  table_number: string
  capacity: number
  shape: 'SQUARE' | 'ROUND'
  pos_x: number
  pos_y: number
  status: string
  current_order_id: number | null
  current_order?: { id: number; order_number: string; total_amount: number; status: string } | null
}

interface DiningArea {
  id: number
  name: string
  tables: DiningTable[]
}

const props = defineProps<{ show: boolean }>()
const emit = defineEmits<{
  (e: 'close'): void
  (e: 'select', table: DiningTable): void
}>()

const { $api } = useNuxtApp()

const areas = ref<DiningArea[]>([])
const selectedAreaId = ref<number | ''>('')
const loading = ref(false)
const error = ref('')
const notice = ref('')

const selectedArea = computed(() => areas.value.find((area) => area.id === selectedAreaId.value) || null)

const statusStyles: Record<string, string> = {
  AVAILABLE: 'bg-emerald-100 border-emerald-300 text-emerald-800 hover:bg-emerald-200',
  OCCUPIED: 'bg-rose-100 border-rose-300 text-rose-800 cursor-not-allowed',
  RESERVED: 'bg-amber-100 border-amber-300 text-amber-800 cursor-not-allowed',
  BILLING: 'bg-teal-100 border-teal-300 text-teal-800 cursor-not-allowed',
  CLEANING: 'bg-slate-200 border-slate-300 text-slate-700 cursor-not-allowed',
}

const money = (value: number | null | undefined) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value || 0)

async function loadAreas() {
  loading.value = true
  error.value = ''
  notice.value = ''
  try {
    const response = await $api('/fnb/tables/status')
    areas.value = response.data || []

    const current = areas.value.find((area) => area.id === selectedAreaId.value)
    if (!current) {
      selectedAreaId.value = areas.value[0]?.id ?? ''
    }
  } catch (err: any) {
    error.value = err?.data?.message || 'Denah meja tidak dapat dimuat.'
  } finally {
    loading.value = false
  }
}

function pick(table: DiningTable) {
  if (table.status !== 'AVAILABLE' || table.current_order_id) {
    notice.value = `Meja ${table.table_number} sedang ${table.status.toLowerCase()} dan belum bisa dipakai.`
    return
  }

  notice.value = ''
  emit('select', table)
}

watch(
  () => props.show,
  (visible) => {
    if (visible) loadAreas()
  },
  { immediate: true },
)
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4" @click.self="emit('close')">
    <div class="flex h-[88vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
      <!-- Header -->
      <div class="flex items-start justify-between border-b border-slate-200 px-5 py-4">
        <div>
          <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-teal-600">Dine In</p>
          <h2 class="mt-0.5 text-lg font-black text-slate-900">Pilih Meja</h2>
          <p class="mt-0.5 text-xs text-slate-500">Pilih area, lalu klik meja yang masih hijau (tersedia).</p>
        </div>
        <button type="button" class="text-2xl leading-none text-slate-400 hover:text-slate-700" aria-label="Tutup" @click="emit('close')">×</button>
      </div>

      <!-- Area picker -->
      <div class="border-b border-slate-100 px-5 py-3">
        <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-500">Area / Layout</label>
        <select
          v-model="selectedAreaId"
          class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-800 focus:border-teal-400 focus:outline-none sm:w-64"
          :disabled="loading || !areas.length"
        >
          <option v-if="!areas.length" value="">Belum ada area</option>
          <option v-for="area in areas" :key="area.id" :value="area.id">{{ area.name }}</option>
        </select>
      </div>

      <!-- Denah -->
      <div class="min-h-0 flex-1 overflow-auto px-5 py-4">
        <div v-if="loading" class="rounded-xl bg-slate-50 p-10 text-center text-sm text-slate-500">Memuat denah meja...</div>
        <div v-else-if="error" class="rounded-xl bg-rose-50 p-4 text-sm font-semibold text-rose-700">{{ error }}</div>
        <div v-else-if="!areas.length" class="rounded-xl bg-slate-50 p-10 text-center text-sm text-slate-500">
          Belum ada area meja. Buat area & meja di menu Layout Meja.
        </div>
        <div v-else-if="!selectedArea || !selectedArea.tables.length" class="rounded-xl bg-slate-50 p-10 text-center text-sm text-slate-500">
          Area ini belum punya meja.
        </div>
        <div
          v-else
          class="relative h-full w-full overflow-auto rounded-xl bg-slate-100 p-3"
          style="min-height: 400px; background-image: linear-gradient(to right, rgba(148,163,184,.18) 1px, transparent 1px), linear-gradient(to bottom, rgba(148,163,184,.18) 1px, transparent 1px); background-size: 32px 32px;"
        >
          <button
            v-for="table in selectedArea.tables"
            :key="table.id"
            type="button"
            class="absolute flex h-28 w-32 flex-col items-center justify-center gap-0.5 border-2 text-center shadow-sm transition"
            :class="[statusStyles[table.status] || statusStyles.AVAILABLE, table.shape === 'ROUND' ? 'rounded-full' : 'rounded-xl']"
            :style="{ left: `${table.pos_x}px`, top: `${table.pos_y}px` }"
            @click="pick(table)"
          >
            <span class="text-xl font-black leading-none">{{ table.table_number }}</span>
            <span class="text-[10px] font-bold uppercase">{{ table.status }}</span>
            <span v-if="table.capacity" class="text-[11px] font-semibold opacity-80">{{ table.capacity }} kursi</span>
          </button>
        </div>

        <p v-if="notice" class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs font-semibold text-amber-700">{{ notice }}</p>
      </div>

      <!-- Footer -->
      <div class="flex items-center justify-between gap-3 border-t border-slate-200 px-5 py-3">
        <div class="flex flex-wrap gap-2 text-[10px] font-bold text-slate-500">
          <span class="flex items-center gap-1"><i class="h-2 w-2 rounded-full bg-emerald-400"></i>Tersedia</span>
          <span class="flex items-center gap-1"><i class="h-2 w-2 rounded-full bg-rose-400"></i>Terisi</span>
          <span class="flex items-center gap-1"><i class="h-2 w-2 rounded-full bg-amber-400"></i>Reservasi</span>
        </div>
        <button type="button" class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-bold text-slate-600 hover:bg-slate-200" @click="emit('close')">Batal</button>
      </div>
    </div>
  </div>
</template>
