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
  <div class="min-h-screen bg-slate-100">
    <header class="bg-slate-900 text-white">
      <div class="max-w-4xl mx-auto px-6 py-4 flex items-center justify-between">
        <NuxtLink to="/admin/organizations" class="text-sm text-slate-300 hover:text-white transition">&larr; Struktur Organisasi</NuxtLink>
        <div class="text-sm font-bold">Kelompok Outlet</div>
      </div>
    </header>

    <main class="max-w-4xl mx-auto px-6 py-8">
      <div class="flex items-center justify-between mb-2">
        <div>
          <h1 class="text-xl font-bold text-slate-900">Kelompok Outlet (PRD-02)</h1>
          <p class="text-sm text-slate-500 mt-1">
            Kelompok outlet sebagai target distribusi konfigurasi pusat (BR-HQ-05).
          </p>
        </div>
        <button
          v-if="canManage"
          class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm"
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
          <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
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
                <span class="inline-flex items-center justify-center min-w-[2rem] px-2 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700">
                  {{ group.outlets_count }}
                </span>
              </td>
              <td v-if="canManage" class="px-6 py-4 text-right whitespace-nowrap">
                <button
                  class="text-xs font-semibold px-3 py-1.5 rounded-md mr-1.5 bg-slate-100 text-slate-600 hover:bg-slate-200 transition"
                  @click="openEdit(group)"
                >
                  Edit
                </button>
                <button
                  class="text-xs font-semibold px-3 py-1.5 rounded-md bg-red-50 text-red-600 hover:bg-red-100 transition"
                  @click="deleteGroup(group)"
                >
                  Hapus
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </main>

    <!-- Modal Tambah / Edit Kelompok -->
    <div
      v-if="showModal"
      class="fixed inset-0 bg-slate-900/60 flex items-center justify-center p-4 z-50 overflow-y-auto"
      @click.self="showModal = false"
    >
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-7 my-8">
        <h2 class="text-lg font-bold text-slate-900">{{ editingId ? 'Edit Kelompok Outlet' : 'Tambah Kelompok Outlet' }}</h2>
        <p class="text-sm text-slate-500 mt-1 mb-6">
          Pilih outlet yang menjadi member kelompok ini.
        </p>

        <div v-if="errorMessage" class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2.5">
          {{ errorMessage }}
        </div>

        <form class="space-y-4" @submit.prevent="submit">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nama Kelompok *</label>
              <input v-model="form.name" type="text" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Kode *</label>
              <input v-model="form.code" type="text" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg font-mono uppercase focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Deskripsi</label>
            <textarea v-model="form.description" rows="2" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Member Outlet</label>
            <div v-if="outlets.length === 0" class="text-xs text-slate-400 py-2">Belum ada outlet.</div>
            <div v-else class="max-h-48 overflow-y-auto border border-slate-200 rounded-lg divide-y divide-slate-100">
              <label
                v-for="outlet in outlets"
                :key="outlet.id"
                class="flex items-center gap-3 px-3 py-2.5 hover:bg-slate-50 cursor-pointer"
              >
                <input
                  type="checkbox"
                  :checked="form.outlet_ids.includes(outlet.id)"
                  class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"
                  @change="toggleOutlet(outlet.id)"
                />
                <div class="flex-1 min-w-0">
                  <div class="text-sm font-semibold text-slate-800 truncate">{{ outlet.name }}</div>
                  <div class="text-xs text-slate-400 font-mono">{{ outlet.code }}</div>
                </div>
              </label>
            </div>
            <p class="text-xs text-slate-400 mt-1">{{ form.outlet_ids.length }} outlet terpilih.</p>
          </div>

          <div class="flex justify-end gap-3 pt-2">
            <button type="button" class="px-4 py-2.5 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition" @click="showModal = false">
              Batal
            </button>
            <button type="submit" :disabled="submitting || !form.name || !form.code" class="px-5 py-2.5 text-sm font-semibold text-white bg-blue-600 hover:bg-blue-700 disabled:opacity-50 rounded-lg transition">
              {{ submitting ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
