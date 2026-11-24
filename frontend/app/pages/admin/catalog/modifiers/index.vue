<template>
  <div class="p-6 max-w-7xl mx-auto">
    <div class="mb-4">
      <NuxtLink to="/" class="text-xs font-semibold text-blue-600 hover:underline inline-flex items-center gap-1">
        <span>&larr;</span>
        <span>Kembali ke Dashboard</span>
      </NuxtLink>
    </div>
    <div class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Modifier & Opsi Pilihan</h1>
        <p class="text-slate-500 text-sm mt-1">Kelola topping, level pedas, ukuran cup, dan add-ons lainnya</p>
      </div>
      <button @click="openCreate" class="px-4 py-2 bg-blue-600 text-white rounded-xl font-semibold hover:bg-blue-700 transition-colors">
        + Tambah Modifier Group
      </button>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
      <div v-for="group in modifierGroups" :key="group.id" class="bg-white rounded-2xl shadow-sm border border-slate-100 p-5">
        <div class="flex items-start justify-between mb-3">
          <div>
            <h3 class="font-semibold text-slate-900">{{ group.name }}</h3>
            <p class="text-[11px] text-indigo-600 mt-0.5">
              {{ group.brand?.name ?? 'Katalog bersama' }}
            </p>
            <p class="text-xs text-slate-500 mt-0.5">
              Pilih {{ group.min_selection }}–{{ group.max_selection }} •
              <span :class="group.is_required ? 'text-red-500' : 'text-slate-400'">
                {{ group.is_required ? 'Wajib' : 'Opsional' }}
              </span>
            </p>
          </div>
          <div class="flex gap-2">
            <button @click="openEdit(group)" class="text-xs text-blue-600 hover:text-blue-800 font-medium">Edit</button>
            <button @click="deleteGroup(group)" class="text-xs text-red-500 hover:text-red-700 font-medium">Hapus</button>
          </div>
        </div>
        <div class="space-y-1.5">
          <div
            v-for="option in group.options"
            :key="option.id"
            class="flex items-center justify-between text-sm"
          >
            <span class="text-slate-700">
              <span v-if="option.is_default" class="text-blue-500 mr-1">★</span>
              {{ option.name }}
            </span>
            <span v-if="option.additional_price > 0" class="text-green-600 font-medium">
              +{{ formatCurrency(option.additional_price) }}
            </span>
            <span v-else class="text-slate-400">Gratis</span>
          </div>
        </div>
      </div>
      <div v-if="modifierGroups.length === 0 && !loading" class="col-span-full flex flex-col items-center justify-center h-48 text-slate-400">
        <div class="text-4xl mb-2">🎛️</div>
        <div>Belum ada modifier group</div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg p-6 max-h-[90vh] overflow-y-auto">
        <h2 class="text-xl font-bold text-slate-800 mb-5">{{ editTarget ? 'Edit' : 'Tambah' }} Modifier Group</h2>
        <form @submit.prevent="saveGroup" class="space-y-4">
          <div v-if="!brandScoped">
            <label class="block text-sm font-medium text-slate-700 mb-1">Brand</label>
            <select v-model="form.brand_id" class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none">
              <option :value="null">Katalog bersama (semua brand)</option>
              <option v-for="b in brands" :key="b.id" :value="b.id">{{ b.name }}</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Group *</label>
            <input v-model="form.name" type="text" required class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400" placeholder="Contoh: Level Pedas" />
          </div>
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1">Min Pilihan</label>
              <input v-model.number="form.min_selection" type="number" min="0" class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none" />
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1">Max Pilihan *</label>
              <input v-model.number="form.max_selection" type="number" min="1" required class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none" />
            </div>
          </div>
          <label class="flex items-center gap-2 cursor-pointer">
            <input v-model="form.is_required" type="checkbox" class="w-4 h-4 rounded text-blue-600" />
            <span class="text-sm text-slate-700">Wajib dipilih</span>
          </label>

          <div class="border-t border-slate-100 pt-4">
            <div class="flex items-center justify-between mb-3">
              <h3 class="font-medium text-slate-800">Opsi</h3>
              <button type="button" @click="addOption" class="text-sm text-blue-600 hover:text-blue-800 font-medium">+ Tambah Opsi</button>
            </div>
            <div v-for="(opt, i) in form.options" :key="i" class="flex gap-2 mb-2 items-center">
              <input v-model="opt.name" type="text" placeholder="Nama opsi" required class="flex-1 border border-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none" />
              <input v-model.number="opt.additional_price" type="number" min="0" placeholder="+ Harga" class="w-28 border border-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none" />
              <button type="button" @click="removeOption(i)" class="text-slate-300 hover:text-red-400 transition-colors text-lg">×</button>
            </div>
          </div>

          <div v-if="formError" class="p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm">{{ formError }}</div>
          <div class="flex gap-3 pt-2">
            <button type="button" @click="showModal = false" class="flex-1 py-2.5 border border-slate-200 rounded-xl font-semibold text-slate-700 hover:bg-slate-50 transition-colors">Batal</button>
            <button type="submit" :disabled="saving" class="flex-1 py-2.5 bg-blue-600 text-white rounded-xl font-semibold hover:bg-blue-700 disabled:opacity-50 transition-colors">
              {{ saving ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </form>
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

// Brand Manager tidak memilih brand — backend mengisi brand-nya otomatis.
const brandScoped = computed(() => {
  const roles = user.value?.roles ?? []
  return roles.includes('BRAND_MANAGER') && !roles.includes('SUPERADMIN_HQ')
})
const loading = ref(true)
const showModal = ref(false)
const saving = ref(false)
const formError = ref('')
const editTarget = ref<any>(null)

const defaultForm = () => ({
  brand_id: null as number | null,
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
    brand_id: g.brand_id ?? null,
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
    if (editTarget.value) {
      await $api(`/modifier-groups/${editTarget.value.id}`, { method: 'PUT', body: form.value })
    } else {
      await $api('/modifier-groups', { method: 'POST', body: form.value })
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
