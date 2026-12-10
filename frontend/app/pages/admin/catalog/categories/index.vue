<template>
  <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
      <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Kategori Menu</h1>
      <button @click="openCreate" class="px-4 py-2 bg-teal-600 text-white rounded-xl font-semibold hover:bg-teal-700 transition-colors">
        + Tambah Kategori
      </button>
    </div>

    <!-- Category Tree -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
      <div v-if="loading" class="flex items-center justify-center h-48">
        <div class="animate-spin w-8 h-8 border-4 border-blue-500 border-t-transparent rounded-full"></div>
      </div>

      <table v-else class="w-full">
        <thead class="bg-slate-50 border-b border-slate-100">
          <tr>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Nama</th>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Kode</th>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Brand</th>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Slug</th>
            <th class="text-center px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Status</th>
            <th class="text-right px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
          <template v-for="cat in categories" :key="cat.id">
            <!-- Parent -->
            <tr class="hover:bg-slate-50 transition-colors">
              <td class="px-6 py-4 font-medium text-slate-900"> {{ cat.name }}</td>
              <td class="px-6 py-4 text-sm text-slate-500 font-mono">{{ cat.code ?? '—' }}</td>
              <td class="px-6 py-4">
                <span v-if="cat.brand" class="text-xs px-2 py-1 rounded-full font-medium bg-indigo-50 text-indigo-700">{{ cat.brand.name }}</span>
                <span v-else class="text-xs px-2 py-1 rounded-full font-medium bg-slate-100 text-slate-500">Bersama</span>
              </td>
              <td class="px-6 py-4 text-sm text-slate-500">{{ cat.slug }}</td>
              <td class="px-6 py-4 text-center">
                <span class="text-xs px-2 py-1 rounded-full font-medium"
                  :class="cat.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
                >{{ cat.is_active ? 'Aktif' : 'Nonaktif' }}</span>
              </td>
              <td class="px-6 py-4 text-right">
                <TableActions v-if="canEditCategory(cat)">
                  <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 transition"
                    @click="openEdit(cat)"
                  >
                    Edit
                  </button>
                  <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 transition"
                    @click="deleteCategory(cat)"
                  >
                    Hapus
                  </button>
                </TableActions>
              </td>
            </tr>
            <!-- Children -->
            <tr v-for="child in cat.children" :key="child.id" class="hover:bg-slate-50 transition-colors bg-slate-50/50">
              <td class="px-6 py-3 text-slate-700 pl-12">↳ {{ child.name }}</td>
              <td class="px-6 py-3 text-sm text-slate-400 font-mono">{{ child.code ?? '—' }}</td>
              <td class="px-6 py-3">
                <span v-if="child.brand" class="text-xs px-2 py-1 rounded-full font-medium bg-indigo-50 text-indigo-700">{{ child.brand.name }}</span>
                <span v-else class="text-xs px-2 py-1 rounded-full font-medium bg-slate-100 text-slate-500">Bersama</span>
              </td>
              <td class="px-6 py-3 text-sm text-slate-400">{{ child.slug }}</td>
              <td class="px-6 py-3 text-center">
                <span class="text-xs px-2 py-1 rounded-full font-medium"
                  :class="child.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
                >{{ child.is_active ? 'Aktif' : 'Nonaktif' }}</span>
              </td>
              <td class="px-6 py-3 text-right">
                <TableActions v-if="canEditCategory(child)">
                  <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 transition"
                    @click="openEdit(child)"
                  >
                    Edit
                  </button>
                  <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 transition"
                    @click="deleteCategory(child)"
                  >
                    Hapus
                  </button>
                </TableActions>
              </td>
            </tr>
          </template>
          <tr v-if="categories.length === 0">
            <td colspan="6" class="px-6 py-12 text-center text-slate-400">
              <div class="text-4xl mb-2"></div>
              <div>Belum ada kategori</div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Create/Edit Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
        <h2 class="text-xl font-bold text-slate-800 mb-5">{{ editTarget ? 'Edit Kategori' : 'Tambah Kategori' }}</h2>
        <form @submit.prevent="saveCategory" class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Brand *</label>
            <select v-model="form.brand_id" class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
              <option v-if="!brandScoped" value="">Katalog Bersama (semua brand)</option>
              <option v-for="b in brandOptions" :key="b.id" :value="b.id">{{ b.name }}</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Nama *</label>
            <input v-model="form.name" type="text" required class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400" />
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Kode</label>
            <input v-model="form.code" type="text" class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400" />
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Parent (opsional)</label>
            <select v-model="form.parent_id" class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400">
              <option value="">Tidak ada (root)</option>
              <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Urutan</label>
            <input v-model.number="form.sort_order" type="number" class="w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400" />
          </div>
          <label class="flex items-center gap-2 cursor-pointer">
            <input v-model="form.is_active" type="checkbox" class="w-4 h-4 rounded text-blue-600" />
            <span class="text-sm text-slate-700">Aktif</span>
          </label>
          <div v-if="formError" class="p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm">{{ formError }}</div>
          <div class="flex gap-3 pt-2">
            <button type="button" @click="showModal = false" class="flex-1 py-2.5 border border-slate-200 rounded-xl font-semibold text-slate-700 hover:bg-slate-50 transition-colors">Batal</button>
            <button type="submit" :disabled="saving" class="flex-1 py-2.5 bg-teal-600 text-white rounded-xl font-semibold hover:bg-teal-700 disabled:opacity-50 transition-colors">
              {{ saving ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'

definePageMeta({ middleware: 'auth' })
useHead({ title: 'Kategori Produk - Admin' })

const { $api } = useNuxtApp()
const { user } = useAuth()

const categories = ref<any[]>([])
const brands = ref<any[]>([])

const brandScoped = computed(() => {
  const roles = user.value?.roles ?? []
  return roles.includes('BRAND_MANAGER') && !roles.includes('SUPERADMIN_HQ')
})

const myBrandIds = computed(() => (user.value?.brands ?? []).map((b) => b.id))

// Brand Manager memakai brand dari payload login (tidak butuh akses /brands).
const brandOptions = computed(() =>
  brandScoped.value ? (user.value?.brands ?? []) : brands.value,
)

// Kategori bersama (brand NULL) hanya boleh diubah HQ.
const canEditCategory = (category: any) =>
  !brandScoped.value || myBrandIds.value.includes(category.brand_id)
const loading = ref(true)
const showModal = ref(false)
const saving = ref(false)
const formError = ref('')
const editTarget = ref<any>(null)

const defaultForm = () => ({ brand_id: '' as number | '', name: '', code: '', parent_id: '', sort_order: 0, is_active: true })
const form = ref(defaultForm())

async function fetchCategories() {
  loading.value = true
  const [catData, brandData] = await Promise.all([
    $api('/categories'),
    $api('/brands').catch(() => ({ data: [] })),
  ])
  categories.value = catData.data
  brands.value = brandData.data || []
  loading.value = false
}

function openCreate() {
  editTarget.value = null
  form.value = defaultForm()
  if (brandScoped.value && brandOptions.value.length === 1) {
    form.value.brand_id = brandOptions.value[0].id
  }
  showModal.value = true
}

function openEdit(cat: any) {
  editTarget.value = cat
  form.value = {
    brand_id: cat.brand_id ?? '',
    name: cat.name,
    code: cat.code ?? '',
    parent_id: cat.parent_id ?? '',
    sort_order: cat.sort_order,
    is_active: cat.is_active,
  }
  showModal.value = true
}

async function saveCategory() {
  saving.value = true
  formError.value = ''
  try {
    const payload = {
      ...form.value,
      brand_id: form.value.brand_id || null,
      parent_id: form.value.parent_id || null,
    }
    if (editTarget.value) {
      await $api(`/categories/${editTarget.value.id}`, { method: 'PUT', body: payload })
    } else {
      await $api('/categories', { method: 'POST', body: payload })
    }
    showModal.value = false
    fetchCategories()
  } catch (e: any) {
    formError.value = e?.data?.message ?? 'Gagal menyimpan.'
  } finally {
    saving.value = false
  }
}

async function deleteCategory(cat: any) {
  if (!confirm(`Hapus kategori "${cat.name}"?`)) return
  await $api(`/categories/${cat.id}`, { method: 'DELETE' })
  fetchCategories()
}

onMounted(fetchCategories)
</script>
