<script setup lang="ts">
const { token, apiBase, can } = useAuth()

interface Brand {
  id: number
  name: string
  code: string
  logo_url: string | null
  is_active: boolean
}

const brands = ref<Brand[]>([])
const loading = ref(true)
const errorMessage = ref('')

// Modal tambah / edit
const showModal = ref(false)
const editingId = ref<number | null>(null)
const submitting = ref(false)
const form = ref({ name: '', code: '', logo_url: '' })

const fetchBrands = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await $fetch<{ success: boolean; data: Brand[] }>(`${apiBase}/brands`, {
      headers: { Authorization: `Bearer ${token.value}` },
    })
    brands.value = res.data
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal memuat data brand.'
  } finally {
    loading.value = false
  }
}

const openAdd = () => {
  editingId.value = null
  form.value = { name: '', code: '', logo_url: '' }
  errorMessage.value = ''
  showModal.value = true
}

const openEdit = (brand: Brand) => {
  editingId.value = brand.id
  form.value = { name: brand.name, code: brand.code, logo_url: brand.logo_url || '' }
  errorMessage.value = ''
  showModal.value = true
}

const submit = async () => {
  submitting.value = true
  errorMessage.value = ''
  try {
    const body: Record<string, any> = { name: form.value.name, code: form.value.code }
    if (form.value.logo_url) body.logo_url = form.value.logo_url

    if (editingId.value) {
      await $fetch(`${apiBase}/brands/${editingId.value}`, {
        method: 'PUT',
        headers: { Authorization: `Bearer ${token.value}` },
        body,
      })
    } else {
      await $fetch(`${apiBase}/brands`, {
        method: 'POST',
        headers: { Authorization: `Bearer ${token.value}` },
        body,
      })
    }
    showModal.value = false
    await fetchBrands()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal menyimpan brand.'
  } finally {
    submitting.value = false
  }
}

const deleteBrand = async (brand: Brand) => {
  if (!confirm(`Hapus brand "${brand.name}"?`)) return
  errorMessage.value = ''
  try {
    await $fetch(`${apiBase}/brands/${brand.id}`, {
      method: 'DELETE',
      headers: { Authorization: `Bearer ${token.value}` },
    })
    await fetchBrands()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal menghapus brand.'
  }
}

onMounted(() => {
  fetchBrands()
})
</script>

<template>
  <div class="min-h-screen bg-white">
    <main class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Kelola Brand</h1>
        <button
          v-if="can('org:manage')"
          class="bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm"
          @click="openAdd"
        >
          + Tambah Brand
        </button>
      </div>

      <div v-if="errorMessage" class="mt-4 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
        {{ errorMessage }}
      </div>

      <div class="mt-6 bg-white rounded-xl border border-slate-200 shadow-sm">
        <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-400">Memuat data brand...</div>
        <div v-else-if="brands.length === 0" class="px-6 py-12 text-center text-sm text-slate-400">
          Belum ada brand. Klik "Tambah Brand" untuk membuat.
        </div>
        <table v-else class="w-full text-sm text-left">
          <thead class="bg-slate-50 border-b border-slate-200 text-xs tracking-wide text-slate-500">
            <tr>
              <th class="px-6 py-3.5 font-semibold rounded-tl-xl">Kode</th>
              <th class="px-6 py-3.5 font-semibold">Nama Brand</th>
              <th class="px-6 py-3.5 font-semibold text-center">Status</th>
              <th v-if="can('org:manage')" class="px-6 py-3.5 font-semibold text-right rounded-tr-xl">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="brand in brands" :key="brand.id" class="hover:bg-slate-50/70">
              <td class="px-6 py-4 font-mono font-bold text-slate-900">{{ brand.code }}</td>
              <td class="px-6 py-4 font-semibold text-slate-900">{{ brand.name }}</td>
              <td class="px-6 py-4 text-center">
                <span
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold"
                  :class="brand.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="brand.is_active ? 'bg-emerald-500' : 'bg-slate-400'" />
                  {{ brand.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td v-if="can('org:manage')" class="px-6 py-4 text-right">
                <TableActions>
                  <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 transition"
                    @click="openEdit(brand)"
                  >
                    Edit
                  </button>
                  <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 transition"
                    @click="deleteBrand(brand)"
                  >
                    Hapus
                  </button>
                </TableActions>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </main>

    <!-- Modal Tambah / Edit Brand -->
    <AppModal
      v-model="showModal"
      :title="editingId ? 'Edit Brand' : 'Tambah Brand'"
      subtitle="Kode brand unik dalam organisasi (huruf besar & angka)."
      max-width="md"
      :saving="submitting"
      @submit="submit"
    >
      <div v-if="errorMessage" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        {{ errorMessage }}
      </div>

      <div>
        <label class="form-label">Nama Brand *</label>
        <input v-model="form.name" type="text" required class="input-field" />
      </div>
      <div>
        <label class="form-label">Kode *</label>
        <input v-model="form.code" type="text" required class="input-field font-mono uppercase" />
      </div>
      <div>
        <label class="form-label">URL Logo (opsional)</label>
        <input v-model="form.logo_url" type="url" class="input-field" />
      </div>
    </AppModal>
  </div>
</template>
