<template>
  <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto" @click="openPanel = null">
    <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight mb-4">Modifier & Opsi Pilihan</h1>

    <!-- Toolbar: filter di kiri, pencarian + aksi di kanan (di luar border tabel) -->
    <div class="flex flex-col lg:flex-row lg:items-center gap-3 mb-5">
      <div class="flex flex-wrap items-center gap-2">
        <!-- Aturan Pilih -->
        <div class="relative" @click.stop>
          <button
            type="button"
            class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition max-w-[16rem]"
            @click="togglePanel('required')"
          >
            <AppIcon name="tag" class="w-4 h-4 text-slate-400 shrink-0" />
            <span class="truncate">{{ requiredLabel }}</span>
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
            </svg>
          </button>

          <div
            v-if="openPanel === 'required'"
            class="absolute left-0 mt-2 w-52 bg-white border border-slate-200 rounded-xl shadow-lg py-1 z-30"
          >
            <button
              v-for="opt in [
                { value: 'ALL', label: 'Semua Aturan' },
                { value: 'REQUIRED', label: 'Wajib Dipilih' },
                { value: 'OPTIONAL', label: 'Opsional' },
              ]"
              :key="opt.value"
              type="button"
              class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
              :class="requiredFilter === opt.value ? 'text-teal-700 font-semibold' : 'text-slate-600'"
              @click="selectRequired(opt.value as any)"
            >
              <span>{{ opt.label }}</span>
              <svg v-if="requiredFilter === opt.value" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
            </button>
          </div>
        </div>

        <!-- Brand (tanpa opsi Katalog Bersama, cukup Semua Brand) -->
        <div v-if="!brandScoped" class="relative" @click.stop>
          <button
            type="button"
            class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition max-w-[16rem]"
            @click="togglePanel('brand')"
          >
            <AppIcon name="store" class="w-4 h-4 text-slate-400 shrink-0" />
            <span class="truncate">{{ brandLabel }}</span>
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
            </svg>
          </button>

          <div
            v-if="openPanel === 'brand'"
            class="absolute left-0 mt-2 w-56 max-h-72 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-lg py-1 z-30"
          >
            <button
              type="button"
              class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
              :class="brandFilter === 'ALL' ? 'text-teal-700 font-semibold' : 'text-slate-600'"
              @click="selectBrand('ALL')"
            >
              <span>Semua Brand</span>
              <svg v-if="brandFilter === 'ALL'" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
            </button>
            <button
              v-for="b in brands"
              :key="b.id"
              type="button"
              class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
              :class="brandFilter === b.id ? 'text-teal-700 font-semibold' : 'text-slate-600'"
              @click="selectBrand(b.id)"
            >
              <span class="truncate text-left">{{ b.name }}</span>
              <svg v-if="brandFilter === b.id" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
            </button>
          </div>
        </div>
      </div>

      <!-- Search + Tambah Modifier Group di kanan -->
      <div class="flex flex-1 items-center justify-end gap-2">
        <div class="relative flex-1 sm:flex-initial sm:w-64">
          <AppIcon name="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
          <input
            v-model="searchQuery"
            type="text"
            placeholder="Cari nama group atau opsi..."
            class="w-full pl-9 pr-3 py-2 text-sm bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500"
          />
        </div>
        <button @click="openCreate" class="px-4 py-2 bg-teal-600 text-white text-sm rounded-lg font-semibold hover:bg-teal-700 transition-colors cursor-pointer shrink-0">
          + Tambah Modifier Group
        </button>
      </div>
    </div>

    <!-- Tabel Terstruktur -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
      <div v-if="loading" class="p-12 text-center text-sm text-slate-400">
        Memuat data modifier...
      </div>

      <div v-else-if="filteredGroups.length === 0" class="p-12 flex flex-col items-center justify-center text-center">
        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mb-3">
          <AppIcon name="tag" class="w-6 h-6" />
        </div>
        <div class="font-semibold text-slate-700 text-sm">
          {{ modifierGroups.length === 0 ? 'Belum ada modifier group' : 'Tidak ada modifier yang sesuai filter' }}
        </div>
        <p class="text-xs text-slate-400 mt-1 mb-4">
          {{ modifierGroups.length === 0 ? 'Tambahkan grup opsi seperti Ukuran Gelas atau Level Pedas untuk menu Anda.' : 'Coba ubah kata kunci pencarian atau filter.' }}
        </p>
        <button
          v-if="modifierGroups.length === 0"
          @click="openCreate"
          class="px-4 py-2 bg-teal-600 text-white text-xs font-semibold rounded-xl hover:bg-teal-700 transition-colors cursor-pointer"
        >
          + Tambah Modifier Group
        </button>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500 tracking-wider">
              <th class="px-6 py-3.5">Nama Group & Brand</th>
              <th class="px-6 py-3.5">Aturan Pilih</th>
              <th class="px-6 py-3.5">Daftar Opsi & Harga</th>
              <th class="px-6 py-3.5 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 text-sm">
            <tr v-for="group in filteredGroups" :key="group.id" class="hover:bg-slate-50/70 transition-colors">
              <td class="px-6 py-4 align-top">
                <div class="font-semibold text-slate-900">{{ group.name }}</div>
                <span
                  class="inline-block mt-1 px-2 py-0.5 rounded-md text-[11px] font-medium"
                  :class="group.brand ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-600'"
                >
                  {{ group.brand?.name ?? 'Katalog Bersama' }}
                </span>
              </td>
              <td class="px-6 py-4 align-top whitespace-nowrap">
                <span
                  class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold"
                  :class="group.is_required ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-600'"
                >
                  {{ group.is_required ? 'Wajib' : 'Opsional' }}
                </span>
                <div class="text-xs text-slate-500 mt-1">
                  Pilih {{ group.min_selection }}–{{ group.max_selection }}
                </div>
              </td>
              <td class="px-6 py-4 align-top">
                <div class="flex flex-wrap gap-1.5">
                  <span
                    v-for="option in group.options"
                    :key="option.id"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs border border-slate-200 bg-slate-50 text-slate-700"
                  >
                    <span class="font-medium">{{ option.name }}</span>
                    <span v-if="option.additional_price > 0" class="text-teal-700 font-semibold">
                      +{{ formatCurrency(option.additional_price) }}
                    </span>
                    <span v-else class="text-slate-400">Gratis</span>
                  </span>
                </div>
              </td>
              <td class="px-6 py-4 align-top text-right">
                <TableActions>
                  <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 transition"
                    @click="openEdit(group)"
                  >
                    Edit
                  </button>
                  <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 transition"
                    @click="deleteGroup(group)"
                  >
                    Hapus
                  </button>
                </TableActions>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal -->
    <div
      v-if="showModal"
      class="fixed inset-0 z-[60] flex items-center justify-center overflow-hidden bg-slate-900/40 p-4 sm:p-6"
      role="dialog"
      aria-modal="true"
      aria-labelledby="modifier-modal-title"
    >
      <div class="flex max-h-full w-full max-w-lg flex-col rounded-lg bg-white shadow-xl">
        <div class="flex shrink-0 items-start justify-between gap-4 px-5 pt-5 sm:px-6">
          <h2 id="modifier-modal-title" class="text-lg font-semibold text-slate-900">
            {{ editTarget ? 'Edit' : 'Tambah' }} Modifier Group
          </h2>
          <button
            type="button"
            class="-mr-1 rounded-md p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
            aria-label="Tutup"
            @click="showModal = false"
          >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
          </button>
        </div>

        <div class="flex-1 overflow-y-auto px-5 pb-5 pt-4 sm:px-6 sm:pb-6">
          <form @submit.prevent="saveGroup" class="space-y-4">
            <div v-if="!brandScoped">
              <label class="form-label">Brand</label>
              <FormSelect v-model="form.brand_id" :options="brandSelectOptions" />
            </div>

            <div>
              <label class="form-label">Nama Group *</label>
              <input
                v-model="form.name"
                type="text"
                required
                class="input-field"
                placeholder="Contoh: Level Pedas"
              />
            </div>

            <div class="grid grid-cols-2 gap-4">
              <div>
                <label class="form-label">Min Pilihan</label>
                <input v-model.number="form.min_selection" type="number" min="0" class="input-field" />
              </div>
              <div>
                <label class="form-label">Max Pilihan *</label>
                <input v-model.number="form.max_selection" type="number" min="1" required class="input-field" />
              </div>
            </div>

            <label class="flex cursor-pointer items-center gap-2">
              <input v-model="form.is_required" type="checkbox" class="h-4 w-4 rounded text-blue-600" />
              <span class="text-sm text-slate-700">Wajib dipilih</span>
            </label>

            <div class="border-t border-slate-100 pt-4">
              <div class="mb-3 flex items-center justify-between">
                <h3 class="text-sm font-semibold text-slate-900">Opsi</h3>
                <button
                  type="button"
                  class="text-sm font-semibold text-teal-600 transition-colors hover:text-teal-700"
                  @click="addOption"
                >
                  + Tambah Opsi
                </button>
              </div>
              <div v-for="(opt, i) in form.options" :key="i" class="mb-2 flex items-center gap-2">
                <input
                  v-model="opt.name"
                  type="text"
                  placeholder="Nama opsi"
                  required
                  class="min-w-0 flex-1 rounded-md border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-400"
                />
                <input
                  v-model.number="opt.additional_price"
                  type="number"
                  min="0"
                  placeholder="+ Harga"
                  class="w-28 shrink-0 rounded-md border border-slate-200 px-3 py-2 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-400"
                />
                <button
                  type="button"
                  class="flex h-8 w-8 shrink-0 items-center justify-center rounded-md text-lg leading-none text-slate-400 transition-colors hover:bg-rose-50 hover:text-rose-600"
                  aria-label="Hapus opsi"
                  @click="removeOption(i)"
                >
                  ×
                </button>
              </div>
            </div>

            <div v-if="formError" class="rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
              {{ formError }}
            </div>

            <div class="grid grid-cols-2 gap-3 pt-1">
              <button
                type="button"
                class="rounded-md border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50"
                @click="showModal = false"
              >
                Batal
              </button>
              <button
                type="submit"
                :disabled="saving"
                class="rounded-md bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-teal-700 disabled:opacity-50"
              >
                {{ saving ? 'Menyimpan...' : 'Simpan' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'

definePageMeta({ middleware: 'auth' })
useHead({ title: 'Modifier Groups - Admin' })

const { $api } = useNuxtApp()
const { user } = useAuth()
const modifierGroups = ref<any[]>([])
const brands = ref<any[]>([])
const searchQuery = ref('')
const requiredFilter = ref<'ALL' | 'REQUIRED' | 'OPTIONAL'>('ALL')
const brandFilter = ref<string | number>('ALL')
const openPanel = ref<'required' | 'brand' | null>(null)

const togglePanel = (panel: 'required' | 'brand') => {
  openPanel.value = openPanel.value === panel ? null : panel
}

const selectRequired = (val: 'ALL' | 'REQUIRED' | 'OPTIONAL') => {
  requiredFilter.value = val
  openPanel.value = null
}

const selectBrand = (val: string | number) => {
  brandFilter.value = val
  openPanel.value = null
}

const requiredLabel = computed(() => {
  if (requiredFilter.value === 'REQUIRED') return 'Wajib Dipilih'
  if (requiredFilter.value === 'OPTIONAL') return 'Opsional'
  return 'Semua Aturan'
})

const brandLabel = computed(() => {
  if (brandFilter.value === 'ALL') return 'Semua Brand'
  return brands.value.find((b: any) => Number(b.id) === Number(brandFilter.value))?.name ?? 'Semua Brand'
})

const filteredGroups = computed(() => {
  const q = searchQuery.value.trim().toLowerCase()
  return modifierGroups.value.filter((g: any) => {
    if (requiredFilter.value === 'REQUIRED' && !g.is_required) return false
    if (requiredFilter.value === 'OPTIONAL' && g.is_required) return false
    if (brandFilter.value !== 'ALL' && Number(g.brand_id) !== Number(brandFilter.value)) {
      return false
    }
    if (!q) return true
    const matchName = g.name?.toLowerCase().includes(q)
    const matchOption = (g.options || []).some((o: any) => o.name?.toLowerCase().includes(q))
    return matchName || matchOption
  })
})

// Brand Manager tidak memilih brand — backend mengisi brand-nya otomatis.
const brandScoped = computed(() => {
  const roles = user.value?.roles ?? []
  return roles.includes('BRAND_MANAGER') && !roles.includes('SUPERADMIN_HQ')
})

const brandSelectOptions = computed(() => [
  { value: '' as const, label: 'Katalog bersama (semua brand)' },
  ...brands.value.map((b: any) => ({ value: b.id as number, label: b.name })),
])
const loading = ref(true)
const showModal = ref(false)
const saving = ref(false)
const formError = ref('')
const editTarget = ref<any>(null)

const defaultForm = () => ({
  brand_id: '' as number | '',
  name: '', min_selection: 0, max_selection: 1, is_required: false,
  options: [{ name: '', additional_price: 0 }],
})
const form = ref(defaultForm())

async function fetchGroups() {
  loading.value = true
  const data = await $api('/modifier-groups')
  modifierGroups.value = data.data
  loading.value = false
}

async function fetchBrands() {
  if (brandScoped.value) return
  const data = await $api('/brands').catch(() => ({ data: [] }))
  brands.value = data.data ?? []
}

function openCreate() { editTarget.value = null; form.value = defaultForm(); showModal.value = true }
function openEdit(g: any) {
  editTarget.value = g
  form.value = {
    brand_id: g.brand_id ?? '',
    name: g.name, min_selection: g.min_selection, max_selection: g.max_selection, is_required: g.is_required,
    options: g.options.map((o: any) => ({ name: o.name, additional_price: o.additional_price })),
  }
  showModal.value = true
}
function addOption() { form.value.options.push({ name: '', additional_price: 0 }) }
function removeOption(i: number) { form.value.options.splice(i, 1) }

async function saveGroup() {
  saving.value = true; formError.value = ''
  try {
    const payload = { ...form.value, brand_id: form.value.brand_id || null }
    if (editTarget.value) {
      await $api(`/modifier-groups/${editTarget.value.id}`, { method: 'PUT', body: payload })
    } else {
      await $api('/modifier-groups', { method: 'POST', body: payload })
    }
    showModal.value = false; fetchGroups()
  } catch (e: any) { formError.value = e?.data?.message ?? 'Gagal menyimpan.' }
  finally { saving.value = false }
}

async function deleteGroup(g: any) {
  if (!confirm(`Hapus modifier group "${g.name}"?`)) return
  await $api(`/modifier-groups/${g.id}`, { method: 'DELETE' })
  fetchGroups()
}

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v)

onMounted(() => {
  fetchGroups()
  fetchBrands()
})
</script>

<style scoped>
.form-label {
  @apply mb-1.5 block text-sm font-medium text-slate-700;
}
.input-field {
  @apply w-full rounded-md border border-slate-200 px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-400;
}
</style>
