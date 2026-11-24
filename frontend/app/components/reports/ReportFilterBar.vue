<script setup lang="ts">
const props = withDefaults(
  defineProps<{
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

// Preset state
const activePreset = ref<'today' | 'yesterday' | 'last7' | 'last30' | 'thisMonth' | 'custom'>('thisMonth')

const formatDate = (date: Date) => {
  const y = date.getFullYear()
  const m = String(date.getMonth() + 1).padStart(2, '0')
  const d = String(date.getDate()).padStart(2, '0')
  return `${y}-${m}-${d}`
}

const startDate = ref('')
const endDate = ref('')
const selectedOutletId = ref<number | null>(null)
const outlets = ref<Array<{ id: number; name: string; code: string }>>([])
const isExporting = ref(false)

// Set preset dates
const applyPreset = (preset: 'today' | 'yesterday' | 'last7' | 'last30' | 'thisMonth' | 'custom') => {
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
  } else if (preset === 'thisMonth') {
    const firstDay = new Date(now.getFullYear(), now.getMonth(), 1)
    startDate.value = formatDate(firstDay)
    endDate.value = formatDate(now)
  }

  emitChange()
}

// Fetch Outlets available to this user
const fetchOutlets = async () => {
  try {
    const res = await $fetch<{ success?: boolean; data?: any[] }>(`${apiBase}/outlets`, {
      headers: {
        Authorization: `Bearer ${token.value}`,
      },
    })
    outlets.value = res.data || []
  } catch (err) {
    // If outlet:view is forbidden or error, check user's assigned outlet
    if (user.value?.active_outlet) {
      outlets.value = [user.value.active_outlet]
      selectedOutletId.value = user.value.active_outlet.id
    }
  }
}

const emitChange = () => {
  emit('filter-change', {
    start_date: startDate.value,
    end_date: endDate.value,
    outlet_id: selectedOutletId.value || null,
  })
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
      headers: {
        Authorization: `Bearer ${token.value}`,
      },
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
  applyPreset('thisMonth')
  await fetchOutlets()
})
</script>

<template>
  <div class="bg-white rounded-2xl border border-slate-200/90 p-4 sm:p-5 shadow-xs mb-6 space-y-4">
    <!-- Row 1: Presets & Export Button -->
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
      <!-- Preset Buttons -->
      <div class="flex items-center gap-1.5 overflow-x-auto pb-1 sm:pb-0 scrollbar-none">
        <button
          type="button"
          @click="applyPreset('today')"
          class="px-3 py-1.5 text-xs font-semibold rounded-xl transition-all cursor-pointer whitespace-nowrap"
          :class="activePreset === 'today' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70'"
        >
          Hari Ini
        </button>
        <button
          type="button"
          @click="applyPreset('yesterday')"
          class="px-3 py-1.5 text-xs font-semibold rounded-xl transition-all cursor-pointer whitespace-nowrap"
          :class="activePreset === 'yesterday' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70'"
        >
          Kemarin
        </button>
        <button
          type="button"
          @click="applyPreset('last7')"
          class="px-3 py-1.5 text-xs font-semibold rounded-xl transition-all cursor-pointer whitespace-nowrap"
          :class="activePreset === 'last7' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70'"
        >
          7 Hari Terakhir
        </button>
        <button
          type="button"
          @click="applyPreset('last30')"
          class="px-3 py-1.5 text-xs font-semibold rounded-xl transition-all cursor-pointer whitespace-nowrap"
          :class="activePreset === 'last30' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70'"
        >
          30 Hari Terakhir
        </button>
        <button
          type="button"
          @click="applyPreset('thisMonth')"
          class="px-3 py-1.5 text-xs font-semibold rounded-xl transition-all cursor-pointer whitespace-nowrap"
          :class="activePreset === 'thisMonth' ? 'bg-blue-600 text-white shadow-xs' : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70'"
        >
          Bulan Ini
        </button>
      </div>

      <!-- Action Buttons (Export) -->
      <div v-if="showExport && can('report:export')" class="flex items-center gap-2">
        <button
          type="button"
          @click="handleExport"
          :disabled="isExporting"
          class="flex items-center gap-2 px-3.5 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition shadow-xs cursor-pointer disabled:opacity-50"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
          </svg>
          <span>{{ isExporting ? 'Mengunduh...' : 'Ekspor CSV' }}</span>
        </button>
      </div>
    </div>

    <!-- Row 2: Custom Date Pickers & Outlet Scope Filter -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-3 border-t border-slate-100">
      <!-- Tanggal Mulai -->
      <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Dari Tanggal</label>
        <input
          type="date"
          v-model="startDate"
          @change="activePreset = 'custom'; emitChange()"
          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
        />
      </div>

      <!-- Tanggal Selesai -->
      <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
        <input
          type="date"
          v-model="endDate"
          @change="activePreset = 'custom'; emitChange()"
          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500"
        />
      </div>

      <!-- Filter Outlet / Cabang -->
      <div>
        <label class="block text-xs font-semibold text-slate-600 mb-1">Cabang / Outlet</label>
        <select
          v-model="selectedOutletId"
          @change="emitChange"
          class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 cursor-pointer"
        >
          <option :value="null">Semua Cabang (Dalam Scope)</option>
          <option v-for="outlet in outlets" :key="outlet.id" :value="outlet.id">
            {{ outlet.name }} ({{ outlet.code }})
          </option>
        </select>
      </div>

      <!-- Quick Summary Status -->
      <div class="flex items-end">
        <div class="w-full px-3 py-2 bg-slate-100/70 border border-slate-200/80 rounded-xl flex items-center justify-between text-xs text-slate-600">
          <span class="flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full bg-blue-500"></span>
            <span class="font-medium">Filter Aktif</span>
          </span>
          <span class="font-bold text-slate-800">{{ startDate }} s/d {{ endDate }}</span>
        </div>
      </div>
    </div>
  </div>
</template>
