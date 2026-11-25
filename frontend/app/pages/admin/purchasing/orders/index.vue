<script setup lang="ts">
definePageMeta({ layout: 'default' })

const { $api } = useNuxtApp()
const { can, user } = useAuth()
useHead({ title: 'Purchase Orders - Purchasing' })

interface PoItem {
  id?: number; product_id: number; product?: { name: string }
  quantity_ordered: number; quantity_received?: number
  unit_cost: number; total_cost?: number
}

interface PurchaseOrder {
  id: number; po_number: string; status: string; created_by?: number
  supplier: { name: string } | null
  warehouse: { name: string } | null
  outlet?: { name: string } | null
  total_amount: number; order_date: string
  expected_delivery_date: string | null
  items: PoItem[]
}

const orders = ref<PurchaseOrder[]>([])
const suppliers = ref<any[]>([])
const warehouses = ref<any[]>([])
const products = ref<any[]>([])
const loading = ref(true)
const error = ref('')
const statusFilter = ref('')

const showForm = ref(false)
const saving = ref(false)
const form = ref({
  supplier_id: null as number | null,
  warehouse_id: null as number | null,
  expected_delivery_date: '',
  notes: '',
  items: [{ product_id: null as number | null, quantity_ordered: 1, unit_cost: 0 }] as any[],
})

// PO wajib punya outlet; gudang pusat (outlet_id null) tidak bisa jadi tujuan PO.
const poWarehouses = computed(() => warehouses.value.filter((w: any) => w.outlet_id))
const selectedOutletId = computed(
  () => poWarehouses.value.find((w: any) => w.id === form.value.warehouse_id)?.outlet_id ?? null,
)

async function load() {
  loading.value = true
  try {
    const q = statusFilter.value ? `?status=${statusFilter.value}` : ''
    const res = await $api(`/purchasing/orders${q}`)
    orders.value = res.data || []
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal memuat PO.'
  } finally {
    loading.value = false
  }
}

async function loadFormDeps() {
  try {
    const [sup, wh, prod] = await Promise.all([
      $api('/purchasing/suppliers'),
      $api('/warehouses'),
      $api('/products'),
    ])
    suppliers.value = (sup.data || []).filter((s: any) => s.is_active)
    warehouses.value = wh.data || []
    products.value = prod.data || []
  } catch {}
}

const formTotal = computed(() =>
  form.value.items.reduce((sum, i) => sum + (Number(i.quantity_ordered) || 0) * (Number(i.unit_cost) || 0), 0)
)

function addItem() {
  form.value.items.push({ product_id: null, quantity_ordered: 1, unit_cost: 0 })
}

function removeItem(idx: number) {
  if (form.value.items.length > 1) form.value.items.splice(idx, 1)
}

async function createOrder() {
  if (!selectedOutletId.value) {
    error.value = 'Pilih gudang yang terikat pada outlet.'
    return
  }

  saving.value = true
  error.value = ''
  try {
    const payload = {
      ...form.value,
      outlet_id: selectedOutletId.value,
      items: form.value.items
        .filter((i) => i.product_id && Number(i.quantity_ordered) > 0)
        .map((i) => ({
          product_id: i.product_id,
          quantity_ordered: Number(i.quantity_ordered),
          unit_cost: Number(i.unit_cost),
        })),
    }
    await $api('/purchasing/orders', { method: 'POST', body: payload })
    showForm.value = false
    form.value = { supplier_id: null, warehouse_id: null, expected_delivery_date: '', notes: '', items: [{ product_id: null, quantity_ordered: 1, unit_cost: 0 }] }
    await load()
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal membuat PO.'
  } finally {
    saving.value = false
  }
}

async function act(po: PurchaseOrder, action: 'submit' | 'approve' | 'cancel') {
  try {
    await $api(`/purchasing/orders/${po.id}/${action}`, { method: 'POST' })
    await load()
  } catch (e: any) {
    error.value = e?.data?.message || `Gagal ${action} PO.`
  }
}

const statusBadge: Record<string, string> = {
  DRAFT: 'bg-slate-100 text-slate-600',
  SUBMITTED: 'bg-amber-50 text-amber-600',
  APPROVED: 'bg-blue-50 text-blue-600',
  PARTIALLY_RECEIVED: 'bg-violet-50 text-violet-600',
  FULLY_RECEIVED: 'bg-emerald-50 text-emerald-600',
  CANCELLED: 'bg-rose-50 text-rose-600',
}

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v || 0)

onMounted(async () => {
  await load()
  // Dropdown supplier/gudang/produk hanya dipakai form PO baru.
  if (can('purchasing:manage')) await loadFormDeps()
})
</script>

<template>
  <div class="min-h-screen bg-white">
    <header class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 sm:pt-6 lg:pt-8 pb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Purchase Orders</h1>
      <div class="flex items-center gap-3">
        <select v-model="statusFilter" class="border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold bg-white" @change="load">
          <option value="">Semua Status</option>
          <option v-for="(cls, st) in statusBadge" :key="st" :value="st">{{ st }}</option>
        </select>
        <button
          v-if="can('purchasing:manage')"
          class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition cursor-pointer"
          @click="showForm = true"
        >+ PO Baru</button>
      </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-4 sm:pb-6 lg:pb-8 space-y-4">
      <div v-if="error" class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-sm">{{ error }}</div>
      <div v-if="loading" class="py-10 text-center text-sm text-slate-400">Memuat purchase order...</div>

      <div v-else-if="!orders.length" class="bg-white rounded-2xl p-10 text-center text-slate-400 text-sm">
        Belum ada purchase order.
      </div>

      <div v-for="po in orders" :key="po.id" class="bg-white rounded-2xl shadow-sm p-5">
        <div class="flex items-start justify-between gap-3 flex-wrap">
          <div>
            <div class="flex items-center gap-2">
              <span class="font-black text-slate-900">{{ po.po_number }}</span>
              <span class="text-[10px] font-bold px-2 py-0.5 rounded-full" :class="statusBadge[po.status]">{{ po.status }}</span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
              {{ po.supplier?.name }} · {{ po.warehouse?.name }} · Tgl order {{ po.order_date }}
              <span v-if="po.expected_delivery_date"> · Est. datang {{ po.expected_delivery_date }}</span>
            </p>
          </div>
          <div class="flex items-center gap-2">
            <span class="font-black text-blue-600">{{ formatCurrency(po.total_amount) }}</span>
            <button v-if="po.status === 'DRAFT' && can('purchasing:manage')" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-amber-500 text-white hover:bg-amber-600 cursor-pointer" @click="act(po, 'submit')">Ajukan</button>
            <button
              v-if="po.status === 'SUBMITTED' && can('purchasing:approve') && po.created_by !== user?.id"
               class="px-3 py-1.5 rounded-lg text-xs font-bold bg-blue-600 text-white hover:bg-blue-700 cursor-pointer" @click="act(po, 'approve')">Setujui</button>
            <button v-if="['DRAFT','SUBMITTED'].includes(po.status) && can('purchasing:manage')" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-100 cursor-pointer" @click="act(po, 'cancel')">Batal</button>
            <!-- Penerimaan hanya untuk PO yang sudah disetujui (FR-PUR-04). -->
            <NuxtLink
              v-if="can('purchasing:receive') && ['APPROVED', 'PARTIALLY_RECEIVED'].includes(po.status)"
              :to="`/admin/purchasing/receiving/${po.id}`"
              class="px-3 py-1.5 rounded-lg text-xs font-bold bg-slate-800 text-white hover:bg-slate-700 cursor-pointer"
            >Terima Barang</NuxtLink>
          </div>
        </div>

        <div class="mt-3 flex flex-wrap gap-2">
          <span
            v-for="item in po.items"
            :key="item.id"
            class="text-[11px] font-semibold bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 text-slate-600"
          >
            {{ item.product?.name }} · {{ item.quantity_ordered }}x
          </span>
        </div>
      </div>
    </main>

    <!-- Create PO modal -->
    <div v-if="showForm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl p-6 max-h-[90vh] overflow-y-auto">
        <h2 class="font-black text-slate-900 mb-4">Purchase Order Baru</h2>

        <div class="grid grid-cols-3 gap-3 text-sm mb-4">
          <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Supplier *</label>
            <select v-model.number="form.supplier_id" class="w-full border border-slate-200 rounded-lg px-3 py-2">
              <option :value="null" disabled>Pilih supplier</option>
              <option v-for="s in suppliers" :key="s.id" :value="s.id">{{ s.name }}</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Gudang Tujuan *</label>
            <select v-model.number="form.warehouse_id" class="w-full border border-slate-200 rounded-lg px-3 py-2">
              <option :value="null" disabled>Pilih gudang</option>
              <option v-for="w in poWarehouses" :key="w.id" :value="w.id">{{ w.name }}</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Est. Tanggal Datang</label>
            <input v-model="form.expected_delivery_date" type="date" class="w-full border border-slate-200 rounded-lg px-3 py-2">
          </div>
        </div>

        <div class="space-y-2">
          <div class="flex items-center justify-between">
            <label class="text-xs font-bold text-slate-600">Item Pesanan *</label>
            <button class="text-xs font-bold text-blue-600 hover:underline cursor-pointer" @click="addItem">+ Baris</button>
          </div>
          <div v-for="(item, idx) in form.items" :key="idx" class="grid grid-cols-12 gap-2 items-center">
            <select v-model.number="item.product_id" class="col-span-6 border border-slate-200 rounded-lg px-3 py-2 text-sm">
              <option :value="null" disabled>Pilih produk</option>
              <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }} (stok: {{ p.is_track_stock ? 'ya' : 'tidak' }})</option>
            </select>
            <input v-model.number="item.quantity_ordered" type="number" min="0.001" step="0.001" placeholder="Qty" class="col-span-2 border border-slate-200 rounded-lg px-3 py-2 text-sm">
            <input v-model.number="item.unit_cost" type="number" min="0" placeholder="Harga modal" class="col-span-3 border border-slate-200 rounded-lg px-3 py-2 text-sm">
            <button v-if="form.items.length > 1" class="col-span-1 text-rose-500 hover:text-rose-700 font-bold cursor-pointer" @click="removeItem(idx)">✕</button>
          </div>
        </div>

        <div class="mt-3 flex justify-between text-sm">
          <label class="flex-1 mr-3">
            <span class="block text-xs font-bold text-slate-600 mb-1">Catatan</span>
            <input v-model="form.notes" type="text" class="w-full border border-slate-200 rounded-lg px-3 py-2">
          </label>
          <div class="text-right">
            <span class="block text-xs font-bold text-slate-600">Total</span>
            <span class="font-black text-blue-600">{{ formatCurrency(formTotal) }}</span>
          </div>
        </div>

        <div class="flex justify-end gap-2 mt-5">
          <button class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer" @click="showForm = false">Batal</button>
          <button
            :disabled="saving || !form.supplier_id || !form.warehouse_id"
            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-40 text-white text-xs font-bold rounded-xl cursor-pointer"
            @click="createOrder"
          >{{ saving ? 'Menyimpan...' : 'Buat PO' }}</button>
        </div>
      </div>
    </div>
  </div>
</template>
