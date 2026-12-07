<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    title: string
    reportType: string
    showExport?: boolean
  }>(),
  {
    showExport: true,
  },
)

const emit = defineEmits<{
  (e: 'filter-change', filters: { start_date: string; end_date: string; outlet_id?: number | null }): void
}>()

const { apiBase, token, can, user } = useAuth()

type Preset = 'today' | 'yesterday' | 'last7' | 'last30' | 'thisMonth' | 'custom'

const presets: { key: Exclude<Preset, 'custom'>; label: string }[] = [
  { key: 'today', label: 'Hari Ini' },
  { key: 'yesterday', label: 'Kemarin' },
  { key: 'last7', label: '7 Hari Terakhir' },
  { key: 'last30', label: '30 Hari Terakhir' },
  { key: 'thisMonth', label: 'Bulan Ini' },
]

const activePreset = ref<Preset>('thisMonth')
const startDate = ref('')
const endDate = ref('')
const selectedOutletId = ref<number | null>(null)
const outlets = ref<Array<{ id: number; name: string; code: string }>>([])
const isExporting = ref(false)

// Panel yang sedang terbuka: filter tanggal atau pilihan cabang.
const openPanel = ref<'date' | 'outlet' | null>(null)
const togglePanel = (panel: 'date' | 'outlet') => {
  openPanel.value = openPanel.value === panel ? null : panel
}
const closePanels = () => {
  openPanel.value = null
}

const formatDate = (date: Date) => {
  const y = date.getFullYear()
  const m = String(date.getMonth() + 1).padStart(2, '0')
  const d = String(date.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

const emitChange = () => {
  emit('filter-change', {
    start_date: startDate.value,
    end_date: endDate.value,
    outlet_id: selectedOutletId.value || null,
  })
}

const applyPreset = (preset: Exclude<Preset, 'custom'>) => {
  activePreset.value = preset
  const now = new Date()

  if (preset === 'today') {
    startDate.value = formatDate(now)
    endDate.value = formatDate(now)
  } else if (preset === 'yesterday') {
    const yesterday = new Date(now)
    yesterday.setDate(now.getDate() - 1)
    startDate.value = formatDate(yesterday)
    endDate.value = formatDate(yesterday)
  } else if (preset === 'last7') {
    const past7 = new Date(now)
    past7.setDate(now.getDate() - 6)
    startDate.value = formatDate(past7)
    endDate.value = formatDate(now)
  } else if (preset === 'last30') {
    const past30 = new Date(now)
    past30.setDate(now.getDate() - 29)
    startDate.value = formatDate(past30)
    endDate.value = formatDate(now)
  } else {
    const firstDay = new Date(now.getFullYear(), now.getMonth(), 1)
    startDate.value = formatDate(firstDay)
    endDate.value = formatDate(now)
  }

  emitChange()
}

// Input tanggal manual: preset aktif dilepas, data langsung dimuat ulang.
const onCustomDate = () => {
  activePreset.value = 'custom'
  emitChange()
}

const shortDate = (value: string) => {
  if (!value) return '—'
  return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(
    new Date(`${value}T00:00:00`),
  )
}

const rangeLabel = computed(() => {
  if (activePreset.value !== 'custom') {
    return presets.find((preset) => preset.key === activePreset.value)?.label ?? 'Pilih tanggal'
  }
  return `${shortDate(startDate.value)} – ${shortDate(endDate.value)}`
})

const selectedOutletLabel = computed(() => {
  if (!selectedOutletId.value) return 'Semua Cabang'
  return outlets.value.find((outlet) => outlet.id === selectedOutletId.value)?.name ?? 'Semua Cabang'
})

// Filter cabang hanya berguna bila scope user mencakup lebih dari satu outlet.
// Store Manager (satu outlet) tidak perlu dropdown — "Semua Cabang" menyesatkan
// karena datanya tetap hanya outlet yang di-assign.
const showOutletFilter = computed(() => outlets.value.length > 1)

const selectOutlet = (id: number | null) => {
  selectedOutletId.value = id
  closePanels()
  emitChange()
}

const fetchOutlets = async () => {
  try {
    const res = await $fetch<{ success?: boolean; data?: any[] }>(`${apiBase}/outlets`, {
      headers: { Authorization: `Bearer ${token.value}` },
    })
    outlets.value = res.data || []
  } catch {
    // Tanpa outlet:view, pakai outlet aktif user sebagai satu-satunya pilihan.
    if (user.value?.active_outlet) {
      outlets.value = [user.value.active_outlet]
      selectedOutletId.value = user.value.active_outlet.id
      emitChange()
    }
  }
}

const handleExport = async () => {
  if (isExporting.value) return
  isExporting.value = true

  try {
    let url = `${apiBase}/reports/export?type=${props.reportType}&start_date=${startDate.value}&end_date=${endDate.value}`
    if (selectedOutletId.value) {
      url += `&outlet_id=${selectedOutletId.value}`
    }

    const response = await fetch(url, {
      headers: { Authorization: `Bearer ${token.value}` },
    })

    if (!response.ok) {
      throw new Error('Gagal mengunduh berkas laporan.')
    }

    const blob = await response.blob()
    const downloadUrl = window.URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = downloadUrl
    a.download = `laporan_${props.reportType}_${startDate.value}_sd_${endDate.value}.csv`
    document.body.appendChild(a)
    a.click()
    a.remove()
    window.URL.revokeObjectURL(downloadUrl)
  } catch (err: any) {
    alert(err?.message || 'Terjadi kesalahan saat mengunduh laporan.')
  } finally {
    isExporting.value = false
  }
}

onMounted(async () => {
  document.addEventListener('click', closePanels)
  applyPreset('thisMonth')
  await fetchOutlets()
})

onBeforeUnmount(() => {
  document.removeEventListener('click', closePanels)
})
</script>

<template>
  <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
    <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">{{ title }}</h1>

    <div class="flex flex-wrap items-center gap-2">
      <!-- Filter tanggal: preset cepat + rentang manual -->
      <div class="relative" @click.stop>
        <button
          type="button"
          class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition"
          @click="togglePanel('date')"
        >
          <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <rect x="3" y="5" width="18" height="16" rx="2" />
            <path stroke-linecap="round" d="M8 3v4M16 3v4M3 10h18" />
          </svg>
          {{ rangeLabel }}
          <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
          </svg>
        </button>

        <div
          v-if="openPanel === 'date'"
          class="absolute right-0 mt-2 w-72 bg-white border border-slate-200 rounded-xl shadow-lg p-3 z-30"
        >
          <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">Rentang cepat</p>
          <div class="flex flex-wrap gap-1.5">
            <button
              v-for="preset in presets"
              :key="preset.key"
              type="button"
              class="px-2.5 py-1.5 text-[11px] font-semibold rounded-lg transition"
              :class="activePreset === preset.key ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
              @click="applyPreset(preset.key); closePanels()"
            >
              {{ preset.label }}
            </button>
          </div>

          <div class="grid grid-cols-2 gap-2 mt-3 pt-3 border-t border-slate-100">
            <div>
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Dari</label>
              <input
                v-model="startDate"
                type="date"
                class="w-full px-2.5 py-2 bg-white border border-slate-200 rounded-lg text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-400"
                @change="onCustomDate"
              />
            </div>
            <div>
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Sampai</label>
              <input
                v-model="endDate"
                type="date"
                class="w-full px-2.5 py-2 bg-white border border-slate-200 rounded-lg text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-400"
                @change="onCustomDate"
              />
            </div>
          </div>
        </div>
      </div>

      <!-- Export CSV -->
      <button
        v-if="showExport && can('report:export')"
        type="button"
        class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition disabled:opacity-50"
        :disabled="isExporting"
        @click="handleExport"
      >
        <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l-4-4m4 4l4-4M4 17v2a2 2 0 002 2h12a2 2 0 002-2v-2" />
        </svg>
        {{ isExporting ? 'Mengunduh...' : 'Export' }}
      </button>

      <!-- Pilihan cabang: hanya jika scope user mencakup >1 outlet -->
      <div v-if="showOutletFilter" class="relative" @click.stop>
        <button
          type="button"
          class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition max-w-[16rem]"
          @click="togglePanel('outlet')"
        >
          <span class="truncate">{{ selectedOutletLabel }}</span>
          <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
          </svg>
        </button>

        <div
          v-if="openPanel === 'outlet'"
          class="absolute right-0 mt-2 w-64 max-h-72 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-lg py-1 z-30"
        >
          <button
            type="button"
            class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
            :class="!selectedOutletId ? 'text-blue-700 font-semibold' : 'text-slate-600'"
            @click="selectOutlet(null)"
          >
            Semua Cabang
            <svg v-if="!selectedOutletId" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
          </button>

          <button
            v-for="outlet in outlets"
            :key="outlet.id"
            type="button"
            class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
            :class="selectedOutletId === outlet.id ? 'text-blue-700 font-semibold' : 'text-slate-600'"
            @click="selectOutlet(outlet.id)"
          >
            <span class="truncate text-left">{{ outlet.name }}</span>
            <svg v-if="selectedOutletId === outlet.id" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
