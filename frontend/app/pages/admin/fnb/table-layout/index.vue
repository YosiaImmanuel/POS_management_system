<script setup lang="ts">
const { $api } = useNuxtApp()
const areas = ref<any[]>([])
const selectedArea = ref<any>(null)
const newAreaName = ref('')
const newTableNumber = ref('')
const saving = ref(false)
const loading = ref(false)
const message = ref('')
const error = ref('')

function extractError(err: any, fallback: string) {
  const errors = err?.data?.errors
  if (errors) return Object.values(errors).flat().join(', ')
  return err?.data?.message || err?.message || fallback
}

async function load() {
  loading.value = true
  try {
    const response = await $api('/fnb/areas')
    areas.value = response.data || []
    selectedArea.value = selectedArea.value
      ? areas.value.find((area) => area.id === selectedArea.value.id) || areas.value[0]
      : areas.value[0]
  } catch (err: any) {
    error.value = extractError(err, 'Gagal memuat daftar area.')
  } finally {
    loading.value = false
  }
}

async function addArea() {
  error.value = ''
  message.value = ''
  if (!newAreaName.value.trim()) { error.value = 'Nama area wajib diisi.'; return }
  saving.value = true
  try {
    await $api('/fnb/areas', { method: 'POST', body: { name: newAreaName.value.trim() } })
    newAreaName.value = ''
    message.value = 'Area berhasil ditambahkan.'
    await load()
  } catch (err: any) {
    error.value = extractError(err, 'Gagal menambah area.')
  } finally {
    saving.value = false
  }
}

async function addTable() {
  error.value = ''
  message.value = ''
  if (!selectedArea.value) { error.value = 'Pilih area terlebih dahulu.'; return }
  if (!newTableNumber.value.trim()) { error.value = 'Nomor meja wajib diisi.'; return }
  saving.value = true
  try {
    await $api('/fnb/tables', { method: 'POST', body: { dining_area_id: selectedArea.value.id, table_number: newTableNumber.value.trim(), pos_x: 24, pos_y: 24 } })
    newTableNumber.value = ''
    message.value = 'Meja berhasil ditambahkan.'
    await load()
  } catch (err: any) {
    error.value = extractError(err, 'Gagal menambah meja.')
  } finally {
    saving.value = false
  }
}

async function moveTable(event: DragEvent, table: any) {
  const target = event.currentTarget as HTMLElement
  const parent = target.parentElement
  if (!parent) return
  const rect = parent.getBoundingClientRect()
  table.pos_x = Math.max(0, Math.round(event.clientX - rect.left - 56))
  table.pos_y = Math.max(0, Math.round(event.clientY - rect.top - 48))
  saving.value = true
  message.value = ''
  error.value = ''
  try {
    await $api(`/fnb/tables/${table.id}`, { method: 'PUT', body: { pos_x: table.pos_x, pos_y: table.pos_y } })
    message.value = 'Posisi meja tersimpan.'
  } catch (err: any) {
    error.value = extractError(err, 'Gagal menyimpan posisi meja.')
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>

<template>
  <div class="min-h-screen bg-slate-50 p-4 md:p-6"><div class="mx-auto max-w-7xl"><header class="mb-6"><p class="text-xs font-bold uppercase tracking-[0.2em] text-blue-600">F&B Operations</p><h1 class="text-2xl font-black text-slate-900">Layout Meja</h1><p class="mt-1 text-sm text-slate-500">Seret meja untuk mengatur denah area.</p></header><div v-if="error" class="mb-4 rounded-xl bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 ring-1 ring-rose-200">{{ error }}</div><div class="grid gap-6 lg:grid-cols-[240px_1fr]"><aside class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200"><h2 class="font-black">Area</h2><div class="mt-3 space-y-1"><button v-for="area in areas" :key="area.id" class="w-full rounded-lg px-3 py-2 text-left text-sm font-bold" :class="selectedArea?.id === area.id ? 'bg-blue-600 text-white' : 'hover:bg-slate-100'" @click="selectedArea = area">{{ area.name }}</button></div><div class="mt-5 border-t border-slate-100 pt-4"><input v-model="newAreaName" placeholder="Nama area" class="w-full rounded-lg border border-slate-300 px-2 py-2 text-xs"><p class="mt-1 text-[10px] text-slate-400">Ketik nama area, lalu klik Tambah area.</p><button class="mt-2 w-full rounded-lg bg-slate-900 px-3 py-2 text-xs font-bold text-white disabled:opacity-40 disabled:cursor-not-allowed" :disabled="saving" @click="addArea">Tambah area</button></div></aside><main class="rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-200"><div class="mb-4 flex flex-wrap items-center justify-between gap-3"><div><h2 class="font-black">{{ selectedArea?.name || 'Pilih area' }}</h2><p class="text-xs" :class="error ? 'text-rose-600 font-bold' : (message ? 'text-emerald-600 font-bold' : 'text-slate-400')">{{ saving ? 'Menyimpan...' : (error || message) }}</p></div><div class="flex gap-2"><input v-model="newTableNumber" placeholder="Nomor meja" class="rounded-lg border border-slate-300 px-3 py-2 text-xs"><button class="rounded-lg bg-blue-600 px-3 py-2 text-xs font-bold text-white disabled:opacity-40 disabled:cursor-not-allowed" :disabled="saving" @click="addTable">Tambah meja</button></div></div><div v-if="selectedArea" class="relative min-h-[520px] overflow-hidden rounded-xl bg-slate-100" style="background-image: linear-gradient(to right, rgba(148,163,184,.18) 1px, transparent 1px), linear-gradient(to bottom, rgba(148,163,184,.18) 1px, transparent 1px); background-size: 32px 32px;"><button v-for="table in selectedArea.tables" :key="table.id" draggable="true" class="absolute flex h-24 w-28 items-center justify-center rounded-xl border-2 border-blue-300 bg-blue-100 text-sm font-black text-blue-900 shadow-sm hover:cursor-grab" :style="{ left: `${table.pos_x}px`, top: `${table.pos_y}px` }" @dragend="moveTable($event, table)">Meja {{ table.table_number }}</button></div><div v-else class="flex min-h-[520px] items-center justify-center text-sm text-slate-400">Buat atau pilih area terlebih dahulu.</div></main></div></div></div>
</template>
