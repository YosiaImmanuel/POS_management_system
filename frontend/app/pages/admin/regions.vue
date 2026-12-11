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
  <div class="min-h-screen bg-white">
    <main class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Kelola Region</h1>
        <button
          class="bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm"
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
          <thead class="bg-slate-50 border-b border-slate-200 text-xs tracking-wide text-slate-500">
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
              <td class="px-6 py-4 text-right">
                <TableActions>
                  <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 transition"
                    @click="openEdit(region)"
                  >
                    Edit
                  </button>
                  <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 transition"
                    @click="deleteRegion(region)"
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

    <!-- Modal Tambah / Edit Region -->
    <AppModal
      v-model="showModal"
      :title="editingId ? 'Edit Region' : 'Tambah Region'"
      subtitle="Kode region unik dalam organisasi."
      max-width="md"
      :saving="submitting"
      @submit="submit"
    >
      <div v-if="errorMessage" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        {{ errorMessage }}
      </div>

      <div>
        <label class="form-label">Nama Region *</label>
        <input v-model="form.name" type="text" required class="input-field" />
      </div>
      <div>
        <label class="form-label">Kode *</label>
        <input v-model="form.code" type="text" required class="input-field font-mono uppercase" />
      </div>
    </AppModal>
  </div>
</template>
