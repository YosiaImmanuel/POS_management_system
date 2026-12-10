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
    <div
      v-if="showModal"
      class="fixed inset-0 z-[60] flex items-center justify-center overflow-hidden bg-slate-900/40 p-4 sm:p-6"
      role="dialog"
      aria-modal="true"
      aria-labelledby="category-modal-title"
    >
      <div class="flex max-h-full w-full max-w-md flex-col rounded-lg bg-white shadow-xl">
        <div class="flex shrink-0 items-start justify-between gap-4 px-5 pt-5 sm:px-6">
          <h2 id="category-modal-title" class="text-lg font-semibold text-slate-900">
            {{ editTarget ? 'Edit Kategori' : 'Tambah Kategori' }}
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
          <form @submit.prevent="saveCategory" class="space-y-4">
            <div>
              <label class="form-label">Nama *</label>
              <input v-model="form.name" type="text" required class="input-field" />
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <div>
                <label class="form-label">Brand *</label>
                <FormSelect v-model="form.brand_id" :options="brandSelectOptions" />
              </div>
              <div>
                <label class="form-label">Parent</label>
                <FormSelect v-model="form.parent_id" :options="parentSelectOptions" />
              </div>
              <div>
                <label class="form-label">Kode</label>
                <input v-model="form.code" type="text" class="input-field" />
              </div>
              <div>
                <label class="form-label">Urutan</label>
                <input v-model.number="form.sort_order" type="number" class="input-field" />
              </div>
            </div>

            <label class="flex cursor-pointer items-center gap-2">
              <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded text-blue-600" />
              <span class="text-sm text-slate-700">Aktif</span>
            </label>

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

const brandSelectOptions = computed(() => {
  const options = brandOptions.value.map((b: any) => ({ value: b.id as number, label: b.name }))

  return brandScoped.value
    ? options
    : [{ value: '' as const, label: 'Katalog Bersama (semua brand)' }, ...options]
})

const parentSelectOptions = computed(() => [
  { value: '' as const, label: 'Tidak ada (root)' },
  ...categories.value.map((c: any) => ({ value: c.id as number, label: c.name })),
])

// Kategori bersama (brand NULL) hanya boleh diubah HQ.
const canEditCategory = (category: any) =>
  !brandScoped.value || myBrandIds.value.includes(category.brand_id)
const loading = ref(true)
const showModal = ref(false)
const saving = ref(false)
const formError = ref('')
const editTarget = ref<any>(null)

const defaultForm = () => ({ brand_id: '' as number | '', name: '', code: '', parent_id: '' as number | '', sort_order: 0, is_active: true })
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

<style scoped>
.form-label {
  @apply mb-1.5 block text-sm font-medium text-slate-700;
}
.input-field {
  @apply w-full rounded-md border border-slate-200 px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-400;
}
</style>
