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
  <div class="min-h-screen bg-white">
    <header class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 sm:pt-6 lg:pt-8 pb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Suppliers</h1>
      <button
        v-if="can('purchasing:manage')"
        class="px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold rounded-xl transition cursor-pointer"
        @click="openCreate"
      >+ Supplier Baru</button>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-4 sm:pb-6 lg:pb-8">
      <div v-if="error" class="mb-4 p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-sm">{{ error }}</div>

      <div class="mb-4">
        <input
          v-model="search"
          type="text"
          placeholder="Cari nama atau kode supplier..."
          class="w-full max-w-md bg-white border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400"
          @keyup.enter="load"
        >
      </div>

      <div v-if="loading" class="py-10 text-center text-sm text-slate-400">Memuat supplier...</div>

      <div v-else class="bg-white rounded-2xl shadow-sm overflow-hidden">
        <table class="w-full text-sm">
          <thead class="bg-slate-50 text-slate-500 text-xs">
            <tr>
              <th class="px-4 py-3 text-left">Kode</th>
              <th class="px-4 py-3 text-left">Nama</th>
              <th class="px-4 py-3 text-left">Kontak</th>
              <th class="px-4 py-3 text-center">Termin (hari)</th>
              <th class="px-4 py-3 text-center">Status</th>
              <th v-if="can('purchasing:manage')" class="px-4 py-3 text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-if="!suppliers.length">
              <td colspan="6" class="px-4 py-10 text-center text-slate-400">Belum ada supplier terdaftar.</td>
            </tr>
            <tr v-for="s in suppliers" :key="s.id" class="hover:bg-slate-50">
              <td class="px-4 py-3 font-mono font-bold text-slate-700">{{ s.code }}</td>
              <td class="px-4 py-3 font-bold text-slate-900">{{ s.name }}</td>
              <td class="px-4 py-3 text-slate-600">
                <div>{{ s.contact_person || '-' }}</div>
                <div class="text-xs text-slate-400">{{ s.phone || s.email || '' }}</div>
              </td>
              <td class="px-4 py-3 text-center text-slate-700">{{ s.payment_term_days }}</td>
              <td class="px-4 py-3 text-center">
                <span
                  class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                  :class="s.is_active ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500'"
                >{{ s.is_active ? 'AKTIF' : 'NONAKTIF' }}</span>
              </td>
              <td v-if="can('purchasing:manage')" class="px-4 py-3 text-right">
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
          </tbody>
        </table>
      </div>
    </main>

    <!-- Form modal -->
    <div v-if="showForm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg p-6">
        <h2 class="font-black text-slate-900 mb-4">{{ editingId ? 'Edit Supplier' : 'Supplier Baru' }}</h2>

        <div class="grid grid-cols-2 gap-3 text-sm">
          <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Kode *</label>
            <input v-model="form.code" type="text" class="w-full border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-400">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Nama *</label>
            <input v-model="form.name" type="text" class="w-full border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-blue-400">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">PIC</label>
            <input v-model="form.contact_person" type="text" class="w-full border border-slate-200 rounded-lg px-3 py-2">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Telepon</label>
            <input v-model="form.phone" type="text" class="w-full border border-slate-200 rounded-lg px-3 py-2">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Email</label>
            <input v-model="form.email" type="email" class="w-full border border-slate-200 rounded-lg px-3 py-2">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">NPWP</label>
            <input v-model="form.tax_number" type="text" class="w-full border border-slate-200 rounded-lg px-3 py-2">
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Termin Pembayaran (hari)</label>
            <input v-model.number="form.payment_term_days" type="number" min="0" max="365" class="w-full border border-slate-200 rounded-lg px-3 py-2">
          </div>
          <label class="flex items-end gap-2 pb-2 text-xs font-bold text-slate-600 cursor-pointer">
            <input v-model="form.is_active" type="checkbox" class="h-4 w-4 accent-blue-600">
            Aktif
          </label>
        </div>

        <div class="flex justify-end gap-2 mt-5">
          <button class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer" @click="showForm = false">Batal</button>
          <button
            :disabled="saving || !form.code || !form.name"
            class="px-4 py-2 bg-teal-600 hover:bg-teal-700 disabled:opacity-40 text-white text-xs font-bold rounded-xl cursor-pointer"
            @click="save"
          >{{ saving ? 'Menyimpan...' : 'Simpan' }}</button>
        </div>
      </div>
    </div>
  </div>
</template>
