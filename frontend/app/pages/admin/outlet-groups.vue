<script setup lang="ts">
const { token, apiBase, can } = useAuth()

interface OutletGroup {
  id: number
  name: string
  code: string
  description: string | null
  outlets_count: number
  outlets?: any[]
}

const groups = ref<OutletGroup[]>([])
const outlets = ref<any[]>([])
const loading = ref(true)
const errorMessage = ref('')

const showModal = ref(false)
const editingId = ref<number | null>(null)
const submitting = ref(false)
const form = ref({ name: '', code: '', description: '', outlet_ids: [] as number[] })

const canManage = computed(() => can('distribution:manage'))

const fetchAll = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const [gRes, oRes] = await Promise.all([
      $fetch<{ success: boolean; data: OutletGroup[] }>(`${apiBase}/outlet-groups`, { headers: { Authorization: `Bearer ${token.value}` } }),
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/outlets`, { headers: { Authorization: `Bearer ${token.value}` } }).catch(() => ({ success: false, data: [] })),
    ])
    groups.value = gRes.data
    outlets.value = oRes.data
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal memuat data kelompok outlet.'
  } finally {
    loading.value = false
  }
}

const openAdd = () => {
  editingId.value = null
  form.value = { name: '', code: '', description: '', outlet_ids: [] }
  errorMessage.value = ''
  showModal.value = true
}

const openEdit = async (group: OutletGroup) => {
  editingId.value = group.id
  errorMessage.value = ''
  try {
    const res = await $fetch<{ success: boolean; data: OutletGroup }>(`${apiBase}/outlet-groups/${group.id}`, {
      headers: { Authorization: `Bearer ${token.value}` },
    })
    form.value = {
      name: res.data.name,
      code: res.data.code,
      description: res.data.description || '',
      outlet_ids: (res.data.outlets || []).map((o) => o.id),
    }
    showModal.value = true
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal memuat detail kelompok.'
  }
}

const submit = async () => {
  submitting.value = true
  errorMessage.value = ''
  try {
    const body: Record<string, any> = {
      name: form.value.name,
      code: form.value.code,
      description: form.value.description || null,
      outlet_ids: form.value.outlet_ids,
    }
    if (editingId.value) {
      await $fetch(`${apiBase}/outlet-groups/${editingId.value}`, {
        method: 'PUT',
        headers: { Authorization: `Bearer ${token.value}` },
        body,
      })
    } else {
      await $fetch(`${apiBase}/outlet-groups`, {
        method: 'POST',
        headers: { Authorization: `Bearer ${token.value}` },
        body,
      })
    }
    showModal.value = false
    await fetchAll()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal menyimpan kelompok outlet.'
  } finally {
    submitting.value = false
  }
}

const deleteGroup = async (group: OutletGroup) => {
  if (!confirm(`Hapus kelompok "${group.name}"?`)) return
  errorMessage.value = ''
  try {
    await $fetch(`${apiBase}/outlet-groups/${group.id}`, {
      method: 'DELETE',
      headers: { Authorization: `Bearer ${token.value}` },
    })
    await fetchAll()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal menghapus kelompok.'
  }
}

const toggleOutlet = (id: number) => {
  const idx = form.value.outlet_ids.indexOf(id)
  if (idx >= 0) form.value.outlet_ids.splice(idx, 1)
  else form.value.outlet_ids.push(id)
}

onMounted(() => {
  fetchAll()
})
</script>

<template>
  <div class="min-h-screen bg-white">
    <main class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Kelompok Outlet</h1>
        <button
          v-if="canManage"
          class="bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm"
          @click="openAdd"
        >
          + Tambah Kelompok
        </button>
      </div>

      <div v-if="errorMessage" class="mt-4 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
        {{ errorMessage }}
      </div>

      <div class="mt-6 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-400">Memuat data kelompok outlet...</div>
        <div v-else-if="groups.length === 0" class="px-6 py-12 text-center text-sm text-slate-400">
          Belum ada kelompok outlet. Klik "Tambah Kelompok" untuk membuat.
        </div>
        <table v-else class="w-full text-sm text-left">
          <thead class="bg-slate-50 border-b border-slate-200 text-xs tracking-wide text-slate-500">
            <tr>
              <th class="px-6 py-3.5 font-semibold">Kode</th>
              <th class="px-6 py-3.5 font-semibold">Nama Kelompok</th>
              <th class="px-6 py-3.5 font-semibold text-center">Jumlah Outlet</th>
              <th class="px-6 py-3.5 font-semibold text-right" v-if="canManage">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="group in groups" :key="group.id" class="hover:bg-slate-50/70">
              <td class="px-6 py-4 font-mono font-bold text-slate-900">{{ group.code }}</td>
              <td class="px-6 py-4">
                <div class="font-semibold text-slate-900">{{ group.name }}</div>
                <div v-if="group.description" class="text-xs text-slate-500">{{ group.description }}</div>
              </td>
              <td class="px-6 py-4 text-center">
                <span class="inline-flex items-center justify-center min-w-[2rem] px-2 py-0.5 rounded-full text-xs font-bold bg-teal-50 text-teal-700">
                  {{ group.outlets_count }}
                </span>
              </td>
              <td v-if="canManage" class="px-6 py-4 text-right">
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
    </main>

    <!-- Modal Tambah / Edit Kelompok -->
    <AppModal
      v-model="showModal"
      :title="editingId ? 'Edit Kelompok Outlet' : 'Tambah Kelompok Outlet'"
      subtitle="Pilih outlet yang menjadi member kelompok ini."
      max-width="md"
      :saving="submitting"
      @submit="submit"
    >
      <div v-if="errorMessage" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        {{ errorMessage }}
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="form-label">Nama Kelompok *</label>
          <input v-model="form.name" type="text" required class="input-field" />
        </div>
        <div>
          <label class="form-label">Kode *</label>
          <input v-model="form.code" type="text" required class="input-field font-mono uppercase" />
        </div>
      </div>
      <div>
        <label class="form-label">Deskripsi</label>
        <textarea v-model="form.description" rows="2" class="input-field resize-none"></textarea>
      </div>
      <div>
        <label class="form-label">Member Outlet</label>
        <div v-if="outlets.length === 0" class="py-2 text-xs text-slate-400">Belum ada outlet.</div>
        <div v-else class="max-h-48 divide-y divide-slate-100 overflow-y-auto rounded-lg border border-slate-200">
          <label
            v-for="outlet in outlets"
            :key="outlet.id"
            class="flex cursor-pointer items-center gap-3 px-3 py-2.5 hover:bg-slate-50"
          >
            <input
              type="checkbox"
              :checked="form.outlet_ids.includes(outlet.id)"
              class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500"
              @change="toggleOutlet(outlet.id)"
            />
            <div class="min-w-0 flex-1">
              <div class="truncate text-sm font-semibold text-slate-800">{{ outlet.name }}</div>
              <div class="font-mono text-xs text-slate-400">{{ outlet.code }}</div>
            </div>
          </label>
        </div>
        <p class="mt-1 text-xs text-slate-400">{{ form.outlet_ids.length }} outlet terpilih.</p>
      </div>
    </AppModal>
  </div>
</template>
