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
const supplierSelectOptions = computed(() => suppliers.value.map((s: any) => ({ value: s.id, label: s.name })))
const warehouseSelectOptions = computed(() => poWarehouses.value.map((w: any) => ({ value: w.id, label: w.name })))
const productSelectOptions = computed(() =>
  products.value.map((p: any) => ({
    value: p.id,
    label: `${p.name} (stok: ${p.is_track_stock ? 'ya' : 'tidak'})`,
  })),
)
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

// Filter status memakai dropdown panel, bukan <select>, agar seragam dengan toolbar Katalog Produk.
const statusOptions = computed(() => [
  { value: '', label: 'Semua Status' },
  ...Object.keys(statusBadge).map((st) => ({ value: st, label: st })),
])
const statusFilterLabel = computed(
  () => statusOptions.value.find((opt) => opt.value === statusFilter.value)?.label ?? 'Semua Status',
)
const openStatusPanel = ref(false)
const selectStatus = (value: string) => {
  statusFilter.value = value
  openStatusPanel.value = false
  load()
}
const closePanels = () => { openStatusPanel.value = false }

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v || 0)

onMounted(async () => {
  document.addEventListener('click', closePanels)
  await load()
  // Dropdown supplier/gudang/produk hanya dipakai form PO baru.
  if (can('purchasing:manage')) await loadFormDeps()
})

onBeforeUnmount(() => {
  document.removeEventListener('click', closePanels)
})
</script>

<template>
  <div class="min-h-screen bg-white">
    <header class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 sm:pt-6 lg:pt-8 pb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Purchase Orders</h1>
      <div class="flex items-center gap-3">
        <div class="relative" @click.stop>
          <button
            type="button"
            class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition"
            @click="openStatusPanel = !openStatusPanel"
          >
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M12 21a9 9 0 100-18 9 9 0 000 18z" />
            </svg>
            {{ statusFilterLabel }}
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
            </svg>
          </button>

          <div
            v-if="openStatusPanel"
            class="absolute right-0 mt-2 w-52 bg-white border border-slate-200 rounded-xl shadow-lg py-1 z-30"
          >
            <button
              v-for="opt in statusOptions"
              :key="opt.value"
              type="button"
              class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
              :class="statusFilter === opt.value ? 'text-teal-700 font-semibold' : 'text-slate-600'"
              @click="selectStatus(opt.value)"
            >
              {{ opt.label }}
              <svg v-if="statusFilter === opt.value" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
            </button>
          </div>
        </div>

        <button
          v-if="can('purchasing:manage')"
          type="button"
          class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold rounded-lg shadow-sm transition"
          @click="showForm = true"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
          </svg>
          PO Baru
        </button>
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
               class="px-3 py-1.5 rounded-lg text-xs font-bold bg-teal-600 text-white hover:bg-teal-700 cursor-pointer" @click="act(po, 'approve')">Setujui</button>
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
    <AppModal
      v-model="showForm"
      title="Purchase Order Baru"
      max-width="2xl"
      :saving="saving"
      @submit="createOrder"
    >
      <div class="grid grid-cols-3 gap-3">
        <div>
          <label class="form-label">Supplier *</label>
          <FormSelect v-model="form.supplier_id" :options="supplierSelectOptions" placeholder="Pilih supplier" />
        </div>
        <div>
          <label class="form-label">Gudang Tujuan *</label>
          <FormSelect v-model="form.warehouse_id" :options="warehouseSelectOptions" placeholder="Pilih gudang" />
        </div>
        <div>
          <label class="form-label">Est. Tanggal Datang</label>
          <input v-model="form.expected_delivery_date" type="date" class="input-field">
        </div>
      </div>

      <div class="space-y-2">
        <div class="flex items-center justify-between">
          <label class="text-sm font-medium text-slate-700">Item Pesanan *</label>
          <button type="button" class="text-sm font-semibold text-teal-600 transition-colors hover:text-teal-700" @click="addItem">+ Baris</button>
        </div>
        <div v-for="(item, idx) in form.items" :key="idx" class="grid grid-cols-12 items-center gap-2">
          <div class="col-span-6">
            <FormSelect v-model="item.product_id" :options="productSelectOptions" placeholder="Pilih produk" />
          </div>
          <input v-model.number="item.quantity_ordered" type="number" min="0.001" step="0.001" placeholder="Qty" class="input-field col-span-2">
          <input v-model.number="item.unit_cost" type="number" min="0" placeholder="Harga modal" class="input-field col-span-3">
          <button v-if="form.items.length > 1" type="button" class="col-span-1 font-bold text-rose-500 hover:text-rose-700" aria-label="Hapus baris" @click="removeItem(idx)">✕</button>
        </div>
      </div>

      <div class="flex justify-between text-sm">
        <label class="mr-3 flex-1">
          <span class="form-label">Catatan</span>
          <input v-model="form.notes" type="text" class="input-field">
        </label>
        <div class="text-right">
          <span class="form-label">Total</span>
          <span class="font-semibold text-teal-600">{{ formatCurrency(formTotal) }}</span>
        </div>
      </div>

      <template #footer>
        <button
          type="button"
          class="flex-1 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50"
          @click="showForm = false"
        >
          Batal
        </button>
        <button
          type="submit"
          :disabled="saving || !form.supplier_id || !form.warehouse_id"
          class="flex-1 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-teal-700 disabled:opacity-50"
        >
          {{ saving ? 'Menyimpan...' : 'Buat PO' }}
        </button>
      </template>
    </AppModal>
  </div>
</template>
