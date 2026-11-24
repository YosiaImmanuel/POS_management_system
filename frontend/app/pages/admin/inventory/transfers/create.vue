<template>
  <div class="p-6 max-w-4xl mx-auto">
    <div class="mb-4">
      <NuxtLink to="/admin/inventory/transfers" class="text-xs font-semibold text-blue-600 hover:underline inline-flex items-center gap-1">
        <span>&larr;</span>
        <span>Kembali ke Daftar Transfer</span>
      </NuxtLink>
    </div>

    <div class="mb-6">
      <h1 class="text-2xl font-bold text-slate-900">Buat Permintaan Transfer Stok</h1>
      <p class="text-slate-500 text-sm mt-1">Pindahkan stok produk antar gudang atau cabang</p>
    </div>

    <form @submit.prevent="submitTransfer" class="space-y-6">
      <!-- Warehouses Selection -->
      <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
        <h2 class="font-bold text-slate-900 text-base mb-4">Lokasi Asal & Tujuan</h2>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Gudang Pengirim (Asal) *</label>
            <select v-model="form.from_warehouse_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm">
              <option value="">Pilih Gudang Asal</option>
              <option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Gudang Penerima (Tujuan) *</label>
            <select v-model="form.to_warehouse_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm">
              <option value="">Pilih Gudang Tujuan</option>
              <option v-for="w in filteredToWarehouses" :key="w.id" :value="w.id">{{ w.name }}</option>
            </select>
          </div>
          <div class="col-span-2">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Pengiriman</label>
            <textarea v-model="form.notes" rows="2" placeholder="Alasan transfer atau instruksi sopir/kurir..." class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-sm resize-none"></textarea>
          </div>
        </div>
      </div>

      <!-- Transfer Items -->
      <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
        <div class="flex items-center justify-between mb-4">
          <h2 class="font-bold text-slate-900 text-base">Item yang Ditransfer</h2>
          <button type="button" @click="addItem" class="text-xs font-bold text-blue-600 hover:text-blue-800">
            + Tambah Baris
          </button>
        </div>

        <div class="space-y-3">
          <div v-for="(item, idx) in form.items" :key="idx" class="flex items-center gap-3">
            <div class="flex-1">
              <select v-model="item.product_id" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 text-sm">
                <option value="">Pilih Produk...</option>
                <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }} ({{ p.sku }})</option>
              </select>
            </div>
            <div class="w-32">
              <input v-model.number="item.quantity_requested" type="number" step="0.01" min="0.01" required placeholder="Jumlah" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm text-right font-bold" />
            </div>
            <button type="button" @click="removeItem(idx)" :disabled="form.items.length === 1" class="p-2 text-slate-400 hover:text-rose-500 disabled:opacity-30">
              ✕
            </button>
          </div>
        </div>
      </div>

      <div v-if="error" class="p-3 bg-rose-50 text-rose-600 text-xs rounded-xl font-medium">{{ error }}</div>

      <div class="flex justify-end gap-3">
        <NuxtLink to="/admin/inventory/transfers" class="px-5 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold rounded-xl transition">
          Batal
        </NuxtLink>
        <button type="submit" :disabled="submitting" class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition shadow-xs">
          {{ submitting ? 'Membuat Transfer...' : 'Kirim Permintaan Transfer' }}
        </button>
      </div>
    </form>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'

definePageMeta({ middleware: 'auth' })
useHead({ title: 'Buat Transfer Stok' })

const router = useRouter()
const { $api } = useNuxtApp()

const warehouses = ref<any[]>([])
const products = ref<any[]>([])
const submitting = ref(false)
const error = ref('')

const form = ref({
  from_warehouse_id: '',
  to_warehouse_id: '',
  notes: '',
  items: [{ product_id: '', quantity_requested: 1 }],
})

const filteredToWarehouses = computed(() =>
  warehouses.value.filter((w) => w.id !== Number(form.value.from_warehouse_id))
)

function addItem() {
  form.value.items.push({ product_id: '', quantity_requested: 1 })
}

function removeItem(idx: number) {
  if (form.value.items.length > 1) form.value.items.splice(idx, 1)
}

async function submitTransfer() {
  submitting.value = true
  error.value = ''
  try {
    await $api('/inventory/transfers', {
      method: 'POST',
      body: {
        from_warehouse_id: Number(form.value.from_warehouse_id),
        to_warehouse_id: Number(form.value.to_warehouse_id),
        notes: form.value.notes,
        items: form.value.items.map((i) => ({
          product_id: Number(i.product_id),
          quantity_requested: Number(i.quantity_requested),
        })),
      },
    })
    router.push('/admin/inventory?tab=transfers')
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal membuat transfer.'
  } finally {
    submitting.value = false
  }
}

onMounted(async () => {
  const [wRes, pRes] = await Promise.all([$api('/warehouses'), $api('/products?per_page=200')])
  warehouses.value = wRes.data || []
  products.value = pRes.data || []
})
</script>
