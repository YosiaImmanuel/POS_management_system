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
  <div class="min-h-screen bg-slate-100">
    <header class="bg-slate-900 text-white">
      <div class="max-w-4xl mx-auto px-6 py-4 flex items-center justify-between">
        <NuxtLink to="/admin/organizations" class="text-sm text-slate-300 hover:text-white transition">&larr; Struktur Organisasi</NuxtLink>
        <div class="text-sm font-bold">Brand</div>
      </div>
    </header>

    <main class="max-w-4xl mx-auto px-6 py-8">
      <div class="flex items-center justify-between mb-2">
        <div>
          <h1 class="text-xl font-bold text-slate-900">Kelola Brand</h1>
          <p class="text-sm text-slate-500 mt-1">
            Brand / lini bisnis organisasi (PRD-02, BR-HQ-01). Satu outlet wajib terkait satu brand.
          </p>
        </div>
        <button
          v-if="can('org:manage')"
          class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm"
          @click="openAdd"
        >
          + Tambah Brand
        </button>
      </div>

      <div v-if="errorMessage" class="mt-4 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
        {{ errorMessage }}
      </div>

      <div class="mt-6 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-400">Memuat data brand...</div>
        <div v-else-if="brands.length === 0" class="px-6 py-12 text-center text-sm text-slate-400">
          Belum ada brand. Klik "Tambah Brand" untuk membuat.
        </div>
        <table v-else class="w-full text-sm text-left">
          <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
            <tr>
              <th class="px-6 py-3.5 font-semibold">Kode</th>
              <th class="px-6 py-3.5 font-semibold">Nama Brand</th>
              <th class="px-6 py-3.5 font-semibold text-center">Status</th>
              <th v-if="can('org:manage')" class="px-6 py-3.5 font-semibold text-right">Aksi</th>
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
              <td v-if="can('org:manage')" class="px-6 py-4 text-right whitespace-nowrap">
                <button
                  class="text-xs font-semibold px-3 py-1.5 rounded-md mr-1.5 bg-slate-100 text-slate-600 hover:bg-slate-200 transition"
                  @click="openEdit(brand)"
                >
                  Edit
                </button>
                <button
                  class="text-xs font-semibold px-3 py-1.5 rounded-md bg-red-50 text-red-600 hover:bg-red-100 transition"
                  @click="deleteBrand(brand)"
                >
                  Hapus
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </main>

    <!-- Modal Tambah / Edit Brand -->
    <div
      v-if="showModal"
      class="fixed inset-0 bg-slate-900/60 flex items-center justify-center p-4 z-50"
      @click.self="showModal = false"
    >
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-7">
        <h2 class="text-lg font-bold text-slate-900">{{ editingId ? 'Edit Brand' : 'Tambah Brand' }}</h2>
        <p class="text-sm text-slate-500 mt-1 mb-6">Kode brand unik dalam organisasi (huruf besar & angka).</p>

        <div v-if="errorMessage" class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2.5">
          {{ errorMessage }}
        </div>

        <div class="space-y-4">
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nama Brand *</label>
            <input v-model="form.name" type="text" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Kode *</label>
            <input v-model="form.code" type="text" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg font-mono uppercase focus:outline-none focus:ring-2 focus:ring-blue-500" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">URL Logo (opsional)</label>
            <input v-model="form.logo_url" type="url" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
          </div>
        </div>

        <div class="flex justify-end gap-3 mt-7">
          <button
            class="px-4 py-2.5 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition"
            @click="showModal = false"
          >
            Batal
          </button>
          <button
            :disabled="submitting || !form.name || !form.code"
            class="px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed rounded-lg transition"
            @click="submit"
          >
            {{ submitting ? 'Menyimpan...' : 'Simpan' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
