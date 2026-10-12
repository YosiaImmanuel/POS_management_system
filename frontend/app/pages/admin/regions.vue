<script setup lang="ts">
const { token, apiBase } = useAuth()

interface Region {
  id: number
  name: string
  code: string
}

const regions = ref<Region[]>([])
const loading = ref(true)
const errorMessage = ref('')

const showModal = ref(false)
const editingId = ref<number | null>(null)
const submitting = ref(false)
const form = ref({ name: '', code: '' })

const fetchRegions = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await $fetch<{ success: boolean; data: Region[] }>(`${apiBase}/regions`, {
      headers: { Authorization: `Bearer ${token.value}` },
    })
    regions.value = res.data
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal memuat data region.'
  } finally {
    loading.value = false
  }
}

const openAdd = () => {
  editingId.value = null
  form.value = { name: '', code: '' }
  errorMessage.value = ''
  showModal.value = true
}

const openEdit = (region: Region) => {
  editingId.value = region.id
  form.value = { name: region.name, code: region.code }
  errorMessage.value = ''
  showModal.value = true
}

const submit = async () => {
  submitting.value = true
  errorMessage.value = ''
  try {
    const body = { name: form.value.name, code: form.value.code }
    if (editingId.value) {
      await $fetch(`${apiBase}/regions/${editingId.value}`, {
        method: 'PUT',
        headers: { Authorization: `Bearer ${token.value}` },
        body,
      })
    } else {
      await $fetch(`${apiBase}/regions`, {
        method: 'POST',
        headers: { Authorization: `Bearer ${token.value}` },
        body,
      })
    }
    showModal.value = false
    await fetchRegions()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal menyimpan region.'
  } finally {
    submitting.value = false
  }
}

const deleteRegion = async (region: Region) => {
  if (!confirm(`Hapus region "${region.name}"?`)) return
  errorMessage.value = ''
  try {
    await $fetch(`${apiBase}/regions/${region.id}`, {
      method: 'DELETE',
      headers: { Authorization: `Bearer ${token.value}` },
    })
    await fetchRegions()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal menghapus region.'
  }
}

onMounted(() => {
  fetchRegions()
})
</script>

<template>
  <div class="min-h-screen bg-slate-100">
    <header class="bg-slate-900 text-white">
      <div class="max-w-4xl mx-auto px-6 py-4 flex items-center justify-between">
        <NuxtLink to="/admin/organizations" class="text-sm text-slate-300 hover:text-white transition">&larr; Struktur Organisasi</NuxtLink>
        <div class="text-sm font-bold">Region</div>
      </div>
    </header>

    <main class="max-w-4xl mx-auto px-6 py-8">
      <div class="flex items-center justify-between mb-2">
        <div>
          <h1 class="text-xl font-bold text-slate-900">Kelola Region</h1>
          <p class="text-sm text-slate-500 mt-1">
            Wilayah operasional organisasi (PRD-02, BR-HQ-02). Setiap outlet wajib terkait satu region.
          </p>
        </div>
        <button
          class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm"
          @click="openAdd"
        >
          + Tambah Region
        </button>
      </div>

      <div v-if="errorMessage" class="mt-4 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
        {{ errorMessage }}
      </div>

      <div class="mt-6 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-400">Memuat data region...</div>
        <div v-else-if="regions.length === 0" class="px-6 py-12 text-center text-sm text-slate-400">
          Belum ada region. Klik "Tambah Region" untuk membuat.
        </div>
        <table v-else class="w-full text-sm text-left">
          <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
            <tr>
              <th class="px-6 py-3.5 font-semibold">Kode</th>
              <th class="px-6 py-3.5 font-semibold">Nama Region</th>
              <th class="px-6 py-3.5 font-semibold text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="region in regions" :key="region.id" class="hover:bg-slate-50/70">
              <td class="px-6 py-4 font-mono font-bold text-slate-900">{{ region.code }}</td>
              <td class="px-6 py-4 font-semibold text-slate-900">{{ region.name }}</td>
              <td class="px-6 py-4 text-right whitespace-nowrap">
                <button
                  class="text-xs font-semibold px-3 py-1.5 rounded-md mr-1.5 bg-slate-100 text-slate-600 hover:bg-slate-200 transition"
                  @click="openEdit(region)"
                >
                  Edit
                </button>
                <button
                  class="text-xs font-semibold px-3 py-1.5 rounded-md bg-red-50 text-red-600 hover:bg-red-100 transition"
                  @click="deleteRegion(region)"
                >
                  Hapus
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </main>

    <!-- Modal Tambah / Edit Region -->
    <div
      v-if="showModal"
      class="fixed inset-0 bg-slate-900/60 flex items-center justify-center p-4 z-50"
      @click.self="showModal = false"
    >
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-7">
        <h2 class="text-lg font-bold text-slate-900">{{ editingId ? 'Edit Region' : 'Tambah Region' }}</h2>
        <p class="text-sm text-slate-500 mt-1 mb-6">Kode region unik dalam organisasi.</p>

        <div v-if="errorMessage" class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2.5">
          {{ errorMessage }}
        </div>

        <div class="space-y-4">
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nama Region *</label>
            <input v-model="form.name" type="text" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Kode *</label>
            <input v-model="form.code" type="text" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg font-mono uppercase focus:outline-none focus:ring-2 focus:ring-blue-500" />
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
