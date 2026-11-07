<script setup lang="ts">
const { token, apiBase, user, can } = useAuth()

interface Warehouse {
  id: number
  code: string
  name: string
  type: string
  outlet_id: number | null
  is_active: boolean
  outlet?: { id: number; name: string } | null
}

interface Outlet {
  id: number
  name: string
  code: string
}

const TYPE_LABELS: Record<string, string> = {
  STORE_STORAGE: 'Gudang Toko (Store Storage)',
  CENTRAL_WAREHOUSE: 'Gudang Pusat (Central Warehouse)',
  CENTRAL_KITCHEN: 'Central Kitchen',
}

// Gudang pusat / central kitchen hanya untuk HQ (BR-HQ-12).
const isHq = computed(() => user.value?.roles?.includes('SUPERADMIN_HQ') ?? false)
const typeOptions = computed(() =>
  Object.entries(TYPE_LABELS).filter(([key]) => isHq.value || key === 'STORE_STORAGE'),
)

const warehouses = ref<Warehouse[]>([])
const outlets = ref<Outlet[]>([])
const loading = ref(true)
const errorMessage = ref('')

const showModal = ref(false)
const editingId = ref<number | null>(null)
const submitting = ref(false)
const form = ref({ code: '', name: '', type: 'STORE_STORAGE', outlet_id: '' })

const fetchWarehouses = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const [whRes, outletRes] = await Promise.all([
      $fetch<{ success: boolean; data: Warehouse[] }>(`${apiBase}/warehouses`, {
        headers: { Authorization: `Bearer ${token.value}` },
      }),
      $fetch<{ success: boolean; data: Outlet[] }>(`${apiBase}/outlets`, {
        headers: { Authorization: `Bearer ${token.value}` },
      }).catch(() => ({ success: false, data: [] as Outlet[] })),
    ])
    warehouses.value = whRes.data
    outlets.value = outletRes.data
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal memuat data gudang.'
  } finally {
    loading.value = false
  }
}

const openAdd = () => {
  editingId.value = null
  form.value = { code: '', name: '', type: 'STORE_STORAGE', outlet_id: '' }
  errorMessage.value = ''
  showModal.value = true
}

const openEdit = (wh: Warehouse) => {
  editingId.value = wh.id
  form.value = {
    code: wh.code,
    name: wh.name,
    type: wh.type,
    outlet_id: wh.outlet_id ? String(wh.outlet_id) : '',
  }
  errorMessage.value = ''
  showModal.value = true
}

const submit = async () => {
  submitting.value = true
  errorMessage.value = ''
  try {
    const body: Record<string, any> = {
      code: form.value.code,
      name: form.value.name,
      type: form.value.type,
    }
    if (form.value.outlet_id) body.outlet_id = Number(form.value.outlet_id)

    if (editingId.value) {
      await $fetch(`${apiBase}/warehouses/${editingId.value}`, {
        method: 'PUT',
        headers: { Authorization: `Bearer ${token.value}` },
        body,
      })
    } else {
      await $fetch(`${apiBase}/warehouses`, {
        method: 'POST',
        headers: { Authorization: `Bearer ${token.value}` },
        body,
      })
    }
    showModal.value = false
    await fetchWarehouses()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal menyimpan gudang.'
  } finally {
    submitting.value = false
  }
}

const deleteWarehouse = async (wh: Warehouse) => {
  if (!confirm(`Hapus gudang "${wh.name}"?`)) return
  errorMessage.value = ''
  try {
    await $fetch(`${apiBase}/warehouses/${wh.id}`, {
      method: 'DELETE',
      headers: { Authorization: `Bearer ${token.value}` },
    })
    await fetchWarehouses()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal menghapus gudang.'
  }
}

onMounted(() => {
  fetchWarehouses()
})
</script>

<template>
  <div class="min-h-screen bg-slate-100">
    <header class="bg-slate-900 text-white">
      <div class="max-w-5xl mx-auto px-6 py-4 flex items-center justify-between">
        <NuxtLink :to="can('org:view') ? '/admin/organizations' : '/'" class="text-sm text-slate-300 hover:text-white transition">
          &larr; {{ can('org:view') ? 'Struktur Organisasi' : 'Dashboard' }}
        </NuxtLink>
        <div class="text-sm font-bold">Gudang</div>
      </div>
    </header>

    <main class="max-w-5xl mx-auto px-6 py-8">
      <div class="flex items-center justify-between mb-2">
        <div>
          <h1 class="text-xl font-bold text-slate-900">Kelola Gudang</h1>
          <p class="text-sm text-slate-500 mt-1">
            Gudang & central kitchen organisasi (PRD-02, BR-HQ-13). Store storage terkait outlet; central warehouse / kitchen bersifat pusat.
          </p>
        </div>
        <button
          v-if="can('warehouse:manage')"
          class="bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm"
          @click="openAdd"
        >
          + Tambah Gudang
        </button>
      </div>

      <div v-if="errorMessage" class="mt-4 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
        {{ errorMessage }}
      </div>

      <div class="mt-6 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-400">Memuat data gudang...</div>
        <div v-else-if="warehouses.length === 0" class="px-6 py-12 text-center text-sm text-slate-400">
          Belum ada gudang. Klik "Tambah Gudang" untuk membuat.
        </div>
        <table v-else class="w-full text-sm text-left">
          <thead class="bg-slate-50 border-b border-slate-200 text-xs uppercase tracking-wide text-slate-500">
            <tr>
              <th class="px-6 py-3.5 font-semibold">Kode</th>
              <th class="px-6 py-3.5 font-semibold">Nama</th>
              <th class="px-6 py-3.5 font-semibold">Tipe</th>
              <th class="px-6 py-3.5 font-semibold">Terikat Outlet</th>
              <th class="px-6 py-3.5 font-semibold text-center">Status</th>
              <th v-if="can('warehouse:manage')" class="px-6 py-3.5 font-semibold text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="wh in warehouses" :key="wh.id" class="hover:bg-slate-50/70">
              <td class="px-6 py-4 font-mono font-bold text-slate-900">{{ wh.code }}</td>
              <td class="px-6 py-4 font-semibold text-slate-900">{{ wh.name }}</td>
              <td class="px-6 py-4 text-slate-600">{{ TYPE_LABELS[wh.type] || wh.type }}</td>
              <td class="px-6 py-4 text-slate-600">{{ wh.outlet?.name || 'Pusat' }}</td>
              <td class="px-6 py-4 text-center">
                <span
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold"
                  :class="wh.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="wh.is_active ? 'bg-emerald-500' : 'bg-slate-400'" />
                  {{ wh.is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td v-if="can('warehouse:manage')" class="px-6 py-4 text-right whitespace-nowrap">
                <button
                  class="text-xs font-semibold px-3 py-1.5 rounded-md mr-1.5 bg-slate-100 text-slate-600 hover:bg-slate-200 transition"
                  @click="openEdit(wh)"
                >
                  Edit
                </button>
                <button
                  class="text-xs font-semibold px-3 py-1.5 rounded-md bg-red-50 text-red-600 hover:bg-red-100 transition"
                  @click="deleteWarehouse(wh)"
                >
                  Hapus
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </main>

    <!-- Modal Tambah / Edit Gudang -->
    <div
      v-if="showModal"
      class="fixed inset-0 bg-slate-900/60 flex items-center justify-center p-4 z-50"
      @click.self="showModal = false"
    >
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-7">
        <h2 class="text-lg font-bold text-slate-900">{{ editingId ? 'Edit Gudang' : 'Tambah Gudang' }}</h2>
        <p class="text-sm text-slate-500 mt-1 mb-6">
          Store storage terikat outlet tertentu; central warehouse / kitchen bersifat lintas outlet.
        </p>

        <div v-if="errorMessage" class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2.5">
          {{ errorMessage }}
        </div>

        <div class="space-y-4">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Kode *</label>
              <input v-model="form.code" type="text" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg font-mono uppercase focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Tipe *</label>
              <select v-model="form.type" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                <option v-for="[key, label] in typeOptions" :key="key" :value="key">{{ label }}</option>
              </select>
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nama Gudang *</label>
            <input v-model="form.name" type="text" required class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Terikat Outlet (khusus Store Storage)</label>
            <select v-model="form.outlet_id" class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
              <option v-if="isHq" value="">— Pusat (tanpa outlet) —</option>
              <option v-for="outlet in outlets" :key="outlet.id" :value="String(outlet.id)">
                {{ outlet.name }} ({{ outlet.code }})
              </option>
            </select>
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
            :disabled="submitting || !form.code || !form.name"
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
