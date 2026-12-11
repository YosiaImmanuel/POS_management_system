<script setup lang="ts">
const { token, apiBase } = useAuth()

interface PaymentMethod {
  id: number
  name: string
  code: string
  type: string
  is_cash: boolean
  requires_trace_number: boolean
  is_active: boolean
}

interface AvailableType {
  type: string
  is_cash: boolean
  requires_trace_number: boolean
}

const TYPE_LABELS: Record<string, string> = {
  CASH: 'Tunai (Cash)',
  QRIS: 'QRIS',
  CARD: 'Kartu Kredit/Debit',
  EWALLET: 'E-wallet',
  BANK_TRANSFER: 'Transfer Bank',
  VOUCHER: 'Voucher',
  GIFT_CARD: 'Gift Card',
}

const methods = ref<PaymentMethod[]>([])
const availableTypes = ref<AvailableType[]>([])
const loading = ref(true)
const errorMessage = ref('')

// Modal tambah metode
const showAddModal = ref(false)
const submitting = ref(false)
const form = ref({ type: '', name: '' })

const fetchMethods = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await $fetch<{
      success: boolean
      data: { payment_methods: PaymentMethod[]; available_types: AvailableType[] }
    }>(`${apiBase}/payment-methods/manage`, {
      headers: { Authorization: `Bearer ${token.value}` },
    })
    methods.value = res.data.payment_methods
    availableTypes.value = res.data.available_types
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal memuat metode pembayaran.'
  } finally {
    loading.value = false
  }
}

// Tipe yang belum dikonfigurasi boleh ditambahkan
const remainingTypes = computed(() =>
  availableTypes.value.filter((t) => !methods.value.some((m) => m.type === t.type)),
)

const typeSelectOptions = computed(() =>
  remainingTypes.value.map((t: any) => ({ value: t.type, label: TYPE_LABELS[t.type] || t.type })),
)

const openAddModal = () => {
  form.value = { type: '', name: '' }
  errorMessage.value = ''
  showAddModal.value = true
}

const submitAdd = async () => {
  submitting.value = true
  errorMessage.value = ''
  try {
    await $fetch(`${apiBase}/payment-methods/manage`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${token.value}` },
      body: { type: form.value.type, name: form.value.name },
    })
    showAddModal.value = false
    await fetchMethods()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal menambahkan metode pembayaran.'
  } finally {
    submitting.value = false
  }
}

const toggleActive = async (method: PaymentMethod) => {
  errorMessage.value = ''
  try {
    await $fetch(`${apiBase}/payment-methods/manage/${method.id}`, {
      method: 'PUT',
      headers: { Authorization: `Bearer ${token.value}` },
      body: { is_active: !method.is_active },
    })
    await fetchMethods()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal mengubah status metode.'
  }
}

const deleteMethod = async (method: PaymentMethod) => {
  if (!confirm(`Hapus metode "${method.name}"?`)) return
  errorMessage.value = ''
  try {
    const res = await $fetch<{ message?: string }>(`${apiBase}/payment-methods/manage/${method.id}`, {
      method: 'DELETE',
      headers: { Authorization: `Bearer ${token.value}` },
    })
    if (res.message) {
      // Backend bisa saja menonaktifkan alih-alih menghapus bila sudah terpakai
      errorMessage.value = res.message
    }
    await fetchMethods()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal menghapus metode.'
  }
}

onMounted(() => {
  fetchMethods()
})
</script>

<template>
  <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
      <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Kelola Metode Pembayaran</h1>
      <button
        class="bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm disabled:opacity-50 disabled:cursor-not-allowed"
        :disabled="remainingTypes.length === 0"
        @click="openAddModal"
      >
        + Tambah Metode
      </button>
    </div>

    <div v-if="errorMessage" class="mt-4 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
      {{ errorMessage }}
    </div>

    <div class="mt-6 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
      <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-400">Memuat data...</div>
      <div v-else-if="methods.length === 0" class="px-6 py-12 text-center text-sm text-slate-400">
        Belum ada metode pembayaran. Klik "Tambah Metode" untuk mengonfigurasi.
      </div>
      <table v-else class="w-full text-sm text-left">
        <thead class="bg-slate-50 border-b border-slate-200 text-xs tracking-wide text-slate-500">
          <tr>
            <th class="px-6 py-3.5 font-semibold">Metode</th>
            <th class="px-6 py-3.5 font-semibold">Tipe</th>
            <th class="px-6 py-3.5 font-semibold text-center">Kas</th>
            <th class="px-6 py-3.5 font-semibold text-center">No. Trace</th>
            <th class="px-6 py-3.5 font-semibold text-center">Status</th>
            <th class="px-6 py-3.5 font-semibold text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <tr v-for="method in methods" :key="method.id" class="hover:bg-slate-50/70">
            <td class="px-6 py-4 font-semibold text-slate-900">{{ method.name }}</td>
            <td class="px-6 py-4 text-slate-600">{{ TYPE_LABELS[method.type] || method.type }}</td>
            <td class="px-6 py-4 text-center">{{ method.is_cash ? 'Ya' : '-' }}</td>
            <td class="px-6 py-4 text-center">{{ method.requires_trace_number ? 'Wajib' : '-' }}</td>
            <td class="px-6 py-4 text-center">
              <span
                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold"
                :class="method.is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500'"
              >
                <span class="w-1.5 h-1.5 rounded-full" :class="method.is_active ? 'bg-emerald-500' : 'bg-slate-400'" />
                {{ method.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </td>
            <td class="px-6 py-4 text-right">
              <TableActions>
                <button
                  type="button"
                  class="w-full px-3 py-2 text-left text-sm transition"
                  :class="method.is_active ? 'text-slate-700 hover:bg-slate-50' : 'text-emerald-600 hover:bg-emerald-50'"
                  @click="toggleActive(method)"
                >
                  {{ method.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
                <button
                  type="button"
                  class="w-full px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 transition"
                  @click="deleteMethod(method)"
                >
                  Hapus
                </button>
              </TableActions>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <p class="mt-4 text-xs text-slate-400">
      Daftar tipe mengikuti Payment Method State pada PRD-07 (BR-POS-16 s.d. BR-POS-20):
      Cash, QRIS, Card, E-wallet, Bank Transfer, Voucher, Gift Card. Satu tipe hanya dikonfigurasi sekali.
    </p>

    <!-- Modal tambah metode -->
    <AppModal
      v-model="showAddModal"
      title="Tambah Metode Pembayaran"
      subtitle="Pilih tipe metode, lalu beri label tampilan untuk kasir."
      max-width="md"
      :saving="submitting"
      @submit="submitAdd"
    >
      <div v-if="errorMessage" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
        {{ errorMessage }}
      </div>

      <div>
        <label class="form-label">Tipe Metode *</label>
        <FormSelect
          v-model="form.type"
          :options="typeSelectOptions"
          placeholder="Pilih tipe..."
          required
        />
      </div>
      <div>
        <label class="form-label">Label Tampilan *</label>
        <input v-model="form.name" type="text" required placeholder="Misal: GoPay, BCA EDC" class="input-field" />
      </div>
    </AppModal>
  </div>
</template>
