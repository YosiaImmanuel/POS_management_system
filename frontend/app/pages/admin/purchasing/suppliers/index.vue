<script setup lang="ts">
import AdminLayout from '~/layouts/default.vue'

definePageMeta({ layout: 'default' })

const { $api } = useNuxtApp()
const { can } = useAuth()
useHead({ title: 'Suppliers - Purchasing' })

interface Supplier {
  id: number; code: string; name: string; contact_person: string | null
  phone: string | null; email: string | null; payment_term_days: number
  tax_number: string | null; is_active: boolean
}

const suppliers = ref<Supplier[]>([])
const loading = ref(true)
const search = ref('')
const showForm = ref(false)
const saving = ref(false)
const error = ref('')
const editingId = ref<number | null>(null)

const form = ref({
  code: '', name: '', contact_person: '', phone: '', email: '',
  payment_term_days: 0, tax_number: '', is_active: true,
})

async function load() {
  loading.value = true
  try {
    const q = search.value.trim() ? `?q=${encodeURIComponent(search.value.trim())}` : ''
    const res = await $api(`/purchasing/suppliers${q}`)
    suppliers.value = res.data || []
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal memuat supplier.'
  } finally {
    loading.value = false
  }
}

function openCreate() {
  editingId.value = null
  form.value = { code: '', name: '', contact_person: '', phone: '', email: '', payment_term_days: 0, tax_number: '', is_active: true }
  showForm.value = true
}

function openEdit(s: Supplier) {
  editingId.value = s.id
  form.value = {
    code: s.code, name: s.name, contact_person: s.contact_person ?? '',
    phone: s.phone ?? '', email: s.email ?? '',
    payment_term_days: s.payment_term_days, tax_number: s.tax_number ?? '', is_active: s.is_active,
  }
  showForm.value = true
}

async function save() {
  saving.value = true
  error.value = ''
  try {
    if (editingId.value) {
      await $api(`/purchasing/suppliers/${editingId.value}`, { method: 'PUT', body: form.value })
    } else {
      await $api('/purchasing/suppliers', { method: 'POST', body: form.value })
    }
    showForm.value = false
    await load()
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal menyimpan supplier.'
  } finally {
    saving.value = false
  }
}

async function toggleActive(s: Supplier) {
  try {
    await $api(`/purchasing/suppliers/${s.id}`, { method: 'PUT', body: { is_active: !s.is_active } })
    await load()
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal mengubah status.'
  }
}

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v || 0)

onMounted(load)
</script>

<template>
  <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
      <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Suppliers</h1>

      <div class="flex items-center gap-2 w-full sm:w-auto">
        <div class="relative flex-1 sm:flex-none sm:w-64">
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
            type="search"
            placeholder="Cari nama atau kode supplier..."
            class="w-full pl-9 pr-3 py-2 text-sm text-slate-700 bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-400"
            @keyup.enter="load"
          />
        </div>

        <button
          v-if="can('purchasing:manage')"
          type="button"
          class="shrink-0 inline-flex items-center justify-center gap-2 px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold rounded-lg shadow-sm transition"
          @click="openCreate"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
          </svg>
          Supplier Baru
        </button>
      </div>
    </div>

    <div v-if="error" class="mb-4 p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-sm">{{ error }}</div>

    <!-- Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100">
      <div v-if="loading" class="flex items-center justify-center h-48">
        <div class="animate-spin w-8 h-8 border-4 border-teal-500 border-t-transparent rounded-full"></div>
      </div>

      <table v-else class="w-full">
        <thead class="bg-slate-50 border-b border-slate-100">
          <tr>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide rounded-tl-2xl">Kode</th>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Nama</th>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Kontak</th>
            <th class="text-center px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Termin (hari)</th>
            <th class="text-center px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Status</th>
            <th v-if="can('purchasing:manage')" class="text-right px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide rounded-tr-2xl">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
          <tr v-for="s in suppliers" :key="s.id" class="hover:bg-slate-50 transition-colors">
            <td class="px-6 py-4 font-mono font-bold text-slate-900">{{ s.code }}</td>
            <td class="px-6 py-4 font-semibold text-slate-900">{{ s.name }}</td>
            <td class="px-6 py-4 text-slate-600">
              <div>{{ s.contact_person || '-' }}</div>
              <div class="text-xs text-slate-400">{{ s.phone || s.email || '' }}</div>
            </td>
            <td class="px-6 py-4 text-center text-slate-700">{{ s.payment_term_days }}</td>
            <td class="px-6 py-4 text-center">
              <span
                class="text-xs px-2 py-1 rounded-full font-medium"
                :class="s.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
              >{{ s.is_active ? 'Aktif' : 'Nonaktif' }}</span>
            </td>
            <td v-if="can('purchasing:manage')" class="px-6 py-4 text-right">
              <TableActions>
                <button
                  type="button"
                  class="w-full px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 transition"
                  @click="openEdit(s)"
                >
                  Edit
                </button>
                <button
                  type="button"
                  class="w-full px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 transition"
                  @click="toggleActive(s)"
                >
                  {{ s.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
              </TableActions>
            </td>
          </tr>
          <tr v-if="suppliers.length === 0">
            <td :colspan="can('purchasing:manage') ? 6 : 5" class="px-6 py-12 text-center text-slate-400">
              <div class="text-4xl mb-2"><AppIcon name="store" class="w-5 h-5" /></div>
              <div>Belum ada supplier</div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Form modal -->
    <AppModal
      v-model="showForm"
      :title="editingId ? 'Edit Supplier' : 'Supplier Baru'"
      max-width="lg"
      :saving="saving"
      @submit="save"
    >
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="form-label">Kode *</label>
          <input v-model="form.code" type="text" required class="input-field">
        </div>
        <div>
          <label class="form-label">Nama *</label>
          <input v-model="form.name" type="text" required class="input-field">
        </div>
        <div>
          <label class="form-label">PIC</label>
          <input v-model="form.contact_person" type="text" class="input-field">
        </div>
        <div>
          <label class="form-label">Telepon</label>
          <input v-model="form.phone" type="text" class="input-field">
        </div>
        <div>
          <label class="form-label">Email</label>
          <input v-model="form.email" type="email" class="input-field">
        </div>
        <div>
          <label class="form-label">NPWP</label>
          <input v-model="form.tax_number" type="text" class="input-field">
        </div>
        <div>
          <label class="form-label">Termin Pembayaran (hari)</label>
          <input v-model.number="form.payment_term_days" type="number" min="0" max="365" class="input-field">
        </div>
        <label class="flex cursor-pointer items-end gap-2 pb-2 text-sm text-slate-700">
          <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
          Aktif
        </label>
      </div>
    </AppModal>
  </div>
</template>
