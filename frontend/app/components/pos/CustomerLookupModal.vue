<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col max-h-[85vh] animate-in fade-in zoom-in-95 duration-150">
      <!-- Header -->
      <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-xl bg-teal-100 text-teal-600 flex items-center justify-center font-bold text-sm">
            
          </div>
          <div>
            <h3 class="font-bold text-slate-900 text-base">Pilih Data Pelanggan</h3>
            <p class="text-xs text-slate-500">Cari pelanggan terdaftar atau daftarkan baru</p>
          </div>
        </div>
        <button
          type="button"
          @click="$emit('close')"
          class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 transition cursor-pointer"
        >
          
        </button>
      </div>

      <!-- Mode Switcher -->
      <div class="flex border-b border-slate-100 bg-slate-50/50 p-1.5 gap-1.5">
        <button
          type="button"
          @click="mode = 'search'"
          class="flex-1 py-1.5 text-xs font-bold rounded-lg transition"
          :class="mode === 'search' ? 'bg-white text-teal-600 shadow-xs' : 'text-slate-500 hover:text-slate-800'"
        >
          <AppIcon name="search" class="w-4 h-4" /> Cari Pelanggan
        </button>
        <button
          type="button"
          @click="mode = 'create'"
          class="flex-1 py-1.5 text-xs font-bold rounded-lg transition"
          :class="mode === 'create' ? 'bg-white text-teal-600 shadow-xs' : 'text-slate-500 hover:text-slate-800'"
        >
           Pelanggan Baru
        </button>
      </div>

      <!-- Tab: Search -->
      <div v-if="mode === 'search'" class="flex-1 overflow-hidden flex flex-col p-5">
        <div class="relative mb-3">
          <input
            v-model="searchQuery"
            @input="debouncedSearch"
            type="text"
            placeholder="Ketik nama, no. HP, atau kode pelanggan..."
            class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-4 py-2.5 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-transparent transition"
            autofocus
          />
          <span class="absolute left-3 top-2.5 text-slate-400 text-sm"><AppIcon name="search" class="w-4 h-4" /></span>
        </div>

        <div v-if="loading" class="py-10 text-center text-slate-400 text-sm">
          <div class="animate-spin inline-block w-5 h-5 border-2 border-teal-600 border-t-transparent rounded-full mb-2"></div>
          <div>Mencari pelanggan...</div>
        </div>

        <div v-else-if="errorMsg" class="py-10 text-center text-rose-600 text-sm">
          <div class="text-3xl mb-1.5"><AppIcon name="alert" class="w-4 h-4" /></div>
          <div class="font-medium">{{ errorMsg }}</div>
        </div>

        <div v-else-if="customers.length === 0" class="py-10 text-center text-slate-400 text-sm">
          <div class="text-3xl mb-1.5"><AppIcon name="users" class="w-5 h-5" /></div>
          <div class="font-medium text-slate-600">
            {{ searchQuery.trim().length >= 2 ? 'Pelanggan tidak ditemukan' : 'Belum ada pelanggan terdaftar' }}
          </div>
          <p class="text-xs text-slate-400 mt-1">Gunakan tab "Pelanggan Baru" untuk menambahkan</p>
        </div>

        <div v-else class="flex-1 overflow-y-auto divide-y divide-slate-100 pr-1">
          <div
            v-for="c in customers"
            :key="c.id"
            @click="selectCustomer(c)"
            class="py-3 px-2 flex items-center justify-between hover:bg-teal-50/60 rounded-xl cursor-pointer transition group"
          >
            <div>
              <div class="font-semibold text-slate-800 text-sm group-hover:text-teal-600 transition">{{ c.name }}</div>
              <div class="text-xs text-slate-500 mt-0.5 flex items-center gap-2">
                <span> {{ c.phone }}</span>
                <span v-if="c.customer_code" class="text-slate-300">•</span>
                <span v-if="c.customer_code" class="font-mono text-[11px] text-slate-400">{{ c.customer_code }}</span>
              </div>
            </div>
            <button
              type="button"
              class="px-3 py-1 bg-slate-100 group-hover:bg-teal-600 group-hover:text-white text-slate-600 rounded-lg text-xs font-bold transition"
            >
              Pilih
            </button>
          </div>
        </div>
      </div>

      <!-- Tab: Create -->
      <div v-else class="flex-1 overflow-y-auto p-5 space-y-3.5">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap *</label>
          <input
            v-model="newCustomer.name"
            type="text"
            placeholder="Contoh: Bpk. Bambang"
            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
          />
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor Telepon / WhatsApp *</label>
          <input
            v-model="newCustomer.phone"
            type="tel"
            placeholder="08xxxxxxxxxx"
            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
          />
        </div>

        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Email (Opsional)</label>
          <input
            v-model="newCustomer.email"
            type="email"
            placeholder="nama@email.com"
            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-teal-500"
          />
        </div>

        <div class="pt-1">
          <label class="flex items-start gap-2 text-xs text-slate-600 cursor-pointer">
            <input
              v-model="newCustomer.consent_data_privacy"
              type="checkbox"
              class="rounded text-teal-600 focus:ring-teal-500 mt-0.5"
            />
            <span>Pelanggan menyetujui penyimpanan data untuk program loyalitas & struk digital (PDP Compliance)</span>
          </label>
        </div>

        <div v-if="createError" class="p-2.5 bg-rose-50 text-rose-600 text-xs rounded-xl font-medium">
          {{ createError }}
        </div>

        <div class="pt-2">
          <button
            type="button"
            @click="submitCreate"
            :disabled="creating || !newCustomer.name || !newCustomer.phone"
            class="w-full py-2.5 bg-teal-600 hover:bg-teal-700 disabled:opacity-50 text-white font-bold text-xs rounded-xl transition cursor-pointer"
          >
            {{ creating ? 'Menyimpan...' : 'Simpan & Pilih Pelanggan' }}
          </button>
        </div>
      </div>

      <!-- Footer Action -->
      <div class="p-3 border-t border-slate-100 bg-slate-50 flex items-center justify-between">
        <button
          v-if="selectedId"
          type="button"
          @click="clearSelection"
          class="text-xs text-rose-600 hover:underline font-semibold"
        >
          Hapus Pelanggan dari Keranjang
        </button>
        <span v-else class="text-xs text-slate-400">Transaksi anonim diperbolehkan</span>

        <button
          type="button"
          @click="$emit('close')"
          class="px-4 py-1.5 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold rounded-lg transition"
        >
          Tutup
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, watch } from 'vue'

const props = defineProps<{
  show: boolean
  selectedId?: number | null
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'select', customer: { id: number; name: string; phone?: string } | null): void
}>()

const { $api } = useNuxtApp()

const mode = ref<'search' | 'create'>('search')
const searchQuery = ref('')
const customers = ref<any[]>([])
const loading = ref(false)
const creating = ref(false)
const errorMsg = ref('')
const createError = ref('')

const newCustomer = ref({
  name: '',
  phone: '',
  email: '',
  gender: 'OTHER',
  consent_data_privacy: true,
})

let timer: any = null
function debouncedSearch() {
  clearTimeout(timer)
  timer = setTimeout(fetchCustomers, 250)
}

async function fetchCustomers() {
  const q = searchQuery.value.trim()

  loading.value = true
  errorMsg.value = ''

  try {
    // /customers/search mewajibkan minimal 2 karakter (CustomerController::search).
    // Untuk query kosong/pendek tampilkan daftar pelanggan terdaftar agar
    // pelanggan yang baru dibuat tetap terlihat.
    const url = q.length >= 2
      ? `/customers/search?q=${encodeURIComponent(q)}`
      : '/customers?is_active=1'

    const res = await $api(url)
    customers.value = res.data || []
  } catch (e: any) {
    customers.value = []
    errorMsg.value = e?.data?.message || 'Gagal mencari pelanggan.'
  } finally {
    loading.value = false
  }
}

async function submitCreate() {
  if (!newCustomer.value.name || !newCustomer.value.phone) return
  creating.value = true
  createError.value = ''
  try {
    const res = await $api('/customers', {
      method: 'POST',
      body: newCustomer.value,
    })
    selectCustomer(res.data)
  } catch (e: any) {
    createError.value = e?.data?.message || 'Gagal menyimpan pelanggan.'
  } finally {
    creating.value = false
  }
}

function selectCustomer(customer: any) {
  emit('select', { id: customer.id, name: customer.name, phone: customer.phone })
  emit('close')
}

function clearSelection() {
  emit('select', null)
  emit('close')
}

watch(
  () => props.show,
  (val) => {
    if (val) {
      mode.value = 'search'
      searchQuery.value = ''
      fetchCustomers()
    }
  }
)

onMounted(() => {
  if (props.show) fetchCustomers()
})
</script>
