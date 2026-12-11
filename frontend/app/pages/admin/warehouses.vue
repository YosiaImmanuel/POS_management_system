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

const warehouseTypeSelectOptions = computed(() =>
  typeOptions.value.map(([key, label]) => ({ value: key, label })),
)
const outletSelectOptions = computed(() => [
  ...(isHq.value ? [{ value: '', label: '— Pusat (tanpa outlet) —' }] : []),
  ...outlets.value.map((o: any) => ({ value: String(o.id), label: `${o.name} (${o.code})` })),
])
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
  <div class="min-h-screen bg-white">
    <main class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Kelola Gudang</h1>
        <button
          v-if="can('warehouse:manage')"
          class="bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm"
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
          <thead class="bg-slate-50 border-b border-slate-200 text-xs tracking-wide text-slate-500">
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
              <td v-if="can('warehouse:manage')" class="px-6 py-4 text-right">
                <TableActions>
                  <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 transition"
                    @click="openEdit(wh)"
                  >
                    Edit
                  </button>
                  <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 transition"
                    @click="deleteWarehouse(wh)"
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

    <!-- Modal Tambah / Edit Gudang -->
    <AppModal
      v-model="showModal"
      :title="editingId ? 'Edit Gudang' : 'Tambah Gudang'"
      subtitle="Store storage terikat outlet tertentu; central warehouse / kitchen bersifat lintas outlet."
      max-width="md"
      :saving="submitting"
      @submit="submit"
    >
      <div v-if="errorMessage" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        {{ errorMessage }}
      </div>

      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="form-label">Kode *</label>
          <input v-model="form.code" type="text" required class="input-field font-mono uppercase" />
        </div>
        <div>
          <label class="form-label">Tipe *</label>
          <FormSelect v-model="form.type" :options="warehouseTypeSelectOptions" />
        </div>
      </div>
      <div>
        <label class="form-label">Nama Gudang *</label>
        <input v-model="form.name" type="text" required class="input-field" />
      </div>
      <div>
        <label class="form-label">Terikat Outlet (khusus Store Storage)</label>
        <FormSelect v-model="form.outlet_id" :options="outletSelectOptions" placeholder="Tanpa outlet" />
      </div>
    </AppModal>
  </div>
</template>
