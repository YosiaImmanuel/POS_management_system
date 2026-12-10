<template>
  <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
      <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Database Pelanggan</h1>
      <div class="flex items-center gap-2 w-full sm:w-auto">
        <div class="relative flex-1 min-w-0 sm:flex-none sm:w-64">
          <svg
            class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            viewBox="0 0 24 24"
            aria-hidden="true"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
          </svg>
          <input
            v-model="search"
            @input="debouncedFetch"
            type="search"
            placeholder="Cari nama, nomor HP, atau kode pelanggan..."
            class="w-full pl-9 pr-3 py-2 text-sm text-slate-700 bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-400"
          />
        </div>
        <button
          v-if="can('customer:create')"
          @click="openCreate"
          class="shrink-0 px-4 py-2 bg-teal-600 text-white rounded-lg text-sm font-semibold hover:bg-teal-700 transition-colors"
        >
          + Tambah Pelanggan
        </button>
      </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
      <div v-if="loading" class="flex items-center justify-center h-48">
        <div class="animate-spin w-8 h-8 border-4 border-blue-500 border-t-transparent rounded-full"></div>
      </div>
      <table v-else class="w-full">
        <thead class="bg-slate-50 border-b border-slate-100">
          <tr>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Pelanggan</th>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">No. HP</th>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Email</th>
            <th class="text-center px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Privasi</th>
            <th class="text-center px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Status</th>
            <th class="text-right px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
          <tr v-for="customer in customers" :key="customer.id" class="hover:bg-slate-50 transition-colors">
            <td class="px-6 py-4">
              <div class="font-medium text-slate-900">{{ customer.name }}</div>
              <div class="text-xs text-slate-400 font-mono">{{ customer.customer_code }}</div>
            </td>
            <td class="px-6 py-4 text-sm text-slate-700">{{ customer.phone }}</td>
            <td class="px-6 py-4 text-sm text-slate-600">{{ customer.email ?? '—' }}</td>
            <td class="px-6 py-4 text-center">
              <AppIcon v-if="customer.consent_data_privacy" name="check" class="w-5 h-5 text-emerald-600" />
              <AppIcon v-else name="x" class="w-5 h-5 text-slate-300" />
            </td>
            <td class="px-6 py-4 text-center">
              <span class="text-xs px-2 py-1 rounded-full font-medium"
                :class="customer.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
              >{{ customer.is_active ? 'Aktif' : 'Nonaktif' }}</span>
            </td>
            <td class="px-6 py-4 text-right">
              <TableActions v-if="can('customer:update') || can('customer:delete')">
                <button
                  v-if="can('customer:update')"
                  type="button"
                  class="w-full px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 transition"
                  @click="openEdit(customer)"
                >
                  Edit
                </button>
                <button
                  v-if="can('customer:delete')"
                  type="button"
                  class="w-full px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 transition"
                  @click="deleteCustomer(customer)"
                >
                  Hapus
                </button>
              </TableActions>
            </td>
          </tr>
          <tr v-if="customers.length === 0">
            <td colspan="6" class="px-6 py-12 text-center text-slate-400">
              <div class="text-4xl mb-2"><AppIcon name="users" class="w-5 h-5" /></div>
              <div>Belum ada pelanggan</div>
            </td>
          </tr>
        </tbody>
      </table>

      <div v-if="pagination.last_page > 1" class="px-6 py-4 border-t border-slate-100 flex items-center justify-between text-sm text-slate-600">
        <span>{{ pagination.total }} pelanggan</span>
        <div class="flex gap-2">
          <button @click="changePage(pagination.current_page - 1)" :disabled="pagination.current_page === 1" class="px-3 py-1.5 border border-slate-200 rounded-lg disabled:opacity-40 hover:bg-slate-50 transition-colors">← Prev</button>
          <button @click="changePage(pagination.current_page + 1)" :disabled="pagination.current_page === pagination.last_page" class="px-3 py-1.5 border border-slate-200 rounded-lg disabled:opacity-40 hover:bg-slate-50 transition-colors">Next →</button>
        </div>
      </div>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg p-6">
        <h2 class="text-xl font-bold text-slate-800 mb-5">{{ editTarget ? 'Edit Pelanggan' : 'Tambah Pelanggan' }}</h2>
        <form @submit.prevent="saveCustomer" class="space-y-4">
          <div class="grid grid-cols-2 gap-3">
            <div class="col-span-2">
              <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap *</label>
              <input v-model="form.name" type="text" required class="input-field" />
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1">No. Telepon *</label>
              <input v-model="form.phone" type="tel" required class="input-field" placeholder="08xx..." />
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
              <input v-model="form.email" type="email" class="input-field" />
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1">Jenis Kelamin</label>
              <select v-model="form.gender" class="input-field">
                <option value="">Tidak disebutkan</option>
                <option value="MALE">Laki-laki</option>
                <option value="FEMALE">Perempuan</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Lahir</label>
              <input v-model="form.birth_date" type="date" class="input-field" />
            </div>
            <div class="col-span-2">
              <label class="block text-sm font-medium text-slate-700 mb-1">Alamat</label>
              <textarea v-model="form.address" rows="2" class="input-field resize-none"></textarea>
            </div>
            <div class="col-span-2 flex items-center gap-2">
              <input v-model="form.consent_data_privacy" type="checkbox" id="consent" class="w-4 h-4 rounded text-blue-600" />
              <label for="consent" class="text-sm text-slate-700 cursor-pointer">Pelanggan setuju penggunaan data pribadi (UU PDP)</label>
            </div>
          </div>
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
import { ref, onMounted } from 'vue'

definePageMeta({ middleware: 'auth' })
useHead({ title: 'Pelanggan - Admin' })

const { $api } = useNuxtApp()
const { can } = useAuth()
const customers = ref<any[]>([])
const loading = ref(true)
const showModal = ref(false)
const saving = ref(false)
const formError = ref('')
const editTarget = ref<any>(null)
const search = ref('')
const pagination = ref({ current_page: 1, last_page: 1, total: 0 })

let searchTimeout: ReturnType<typeof setTimeout>
const debouncedFetch = () => { clearTimeout(searchTimeout); searchTimeout = setTimeout(() => fetchCustomers(), 400) }

const defaultForm = () => ({ name: '', phone: '', email: '', gender: '', birth_date: '', address: '', consent_data_privacy: false })
const form = ref(defaultForm())

async function fetchCustomers(page = 1) {
  loading.value = true
  const params = new URLSearchParams()
  if (search.value) params.set('search', search.value)
  params.set('page', String(page))
  const data = await $api(`/customers?${params}`)
  customers.value = data.data
  pagination.value = { current_page: data.current_page, last_page: data.last_page, total: data.total }
  loading.value = false
}

function changePage(p: number) { fetchCustomers(p) }
function openCreate() { editTarget.value = null; form.value = defaultForm(); showModal.value = true }
function openEdit(c: any) {
  editTarget.value = c
  form.value = { name: c.name, phone: c.phone, email: c.email ?? '', gender: c.gender ?? '', birth_date: c.birth_date ?? '', address: c.address ?? '', consent_data_privacy: c.consent_data_privacy }
  showModal.value = true
}

async function saveCustomer() {
  saving.value = true; formError.value = ''
  try {
    const payload = { ...form.value, gender: form.value.gender || null, email: form.value.email || null, birth_date: form.value.birth_date || null }
    if (editTarget.value) {
      await $api(`/customers/${editTarget.value.id}`, { method: 'PUT', body: payload })
    } else {
      await $api('/customers', { method: 'POST', body: payload })
    }
    showModal.value = false; fetchCustomers()
  } catch (e: any) { formError.value = e?.data?.message ?? 'Gagal menyimpan.' }
  finally { saving.value = false }
}

async function deleteCustomer(c: any) {
  if (!confirm(`Hapus pelanggan "${c.name}"?`)) return
  await $api(`/customers/${c.id}`, { method: 'DELETE' })
  fetchCustomers()
}

onMounted(fetchCustomers)
</script>

<style scoped>
.input-field { @apply w-full border border-slate-200 rounded-xl px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-400; }
</style>
