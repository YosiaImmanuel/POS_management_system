<script setup lang="ts">
definePageMeta({ layout: 'default' })

const { $api } = useNuxtApp()
const { can, user } = useAuth()
useHead({ title: 'Retur Pembelian - Purchasing' })

interface ReturnLine {
  id: number
  product_id: number
  product?: { name: string } | null
  quantity: number
  unit_cost: number
}

interface PurchaseReturn {
  id: number
  return_number: string
  status: 'PENDING' | 'SHIPPED' | 'REFUNDED' | 'REJECTED'
  total_amount: number
  reason: string | null
  created_by: number
  approved_by: number | null
  approved_at: string | null
  requires_approval: boolean
  supplier?: { name: string } | null
  creator?: { name: string } | null
  approver?: { name: string } | null
  goods_receipt?: {
    grn_number: string
    delivery_order_number?: string | null
    purchase_order?: { po_number: string; outlet?: { name: string } | null } | null
  } | null
  items: ReturnLine[]
}

interface GoodsReceipt {
  id: number
  grn_number: string
  delivery_order_number: string | null
  received_date: string | null
  warehouse?: { name: string } | null
  purchase_order?: {
    po_number: string
    supplier_id: number
    supplier?: { id: number; name: string } | null
    outlet?: { name: string } | null
  } | null
}

interface ReturnableLine {
  product_id: number
  variant_id: number | null
  product_name: string
  variant_name: string | null
  unit: string | null
  quantity_accepted: number
  quantity_returned: number
  quantity_returnable: number
  unit_cost: number
}

const returns = ref<PurchaseReturn[]>([])
const receipts = ref<GoodsReceipt[]>([])
const loading = ref(true)
const error = ref('')
const notice = ref('')
const statusFilter = ref('')
const threshold = ref(1_000_000)

const showForm = ref(false)
const saving = ref(false)
const loadingLines = ref(false)
const form = ref({
  goods_receipt_id: null as number | null,
  reason: '',
  lines: [] as Array<ReturnableLine & { quantity: number }>,
})

const selectedReceipt = computed(
  () => receipts.value.find(r => r.id === form.value.goods_receipt_id) ?? null,
)

const formTotal = computed(() =>
  form.value.lines.reduce((sum, l) => sum + (Number(l.quantity) || 0) * (Number(l.unit_cost) || 0), 0),
)

const needsApproval = computed(() => formTotal.value > 0 && formTotal.value >= threshold.value)

const statusBadge: Record<string, string> = {
  PENDING: 'bg-amber-50 text-amber-600',
  SHIPPED: 'bg-blue-50 text-blue-600',
  REFUNDED: 'bg-emerald-50 text-emerald-600',
  REJECTED: 'bg-rose-50 text-rose-600',
}

const statusLabel: Record<string, string> = {
  PENDING: 'Menunggu Dikirim',
  SHIPPED: 'Barang Dikirim',
  REFUNDED: 'Dana Diterima',
  REJECTED: 'Ditolak Pemasok',
}

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v || 0)

const formatDate = (v?: string | null) =>
  v ? new Date(v).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-'

function firstError(e: any): string {
  const errors = e?.data?.errors
  if (errors && typeof errors === 'object') {
    const key = Object.keys(errors)[0]
    if (key) return errors[key][0]
  }
  return e?.data?.message || 'Terjadi kesalahan.'
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    const q = statusFilter.value ? `?status=${statusFilter.value}` : ''
    const res = await $api(`/purchasing/returns${q}`)
    returns.value = res.data || []
    if (res.meta?.approval_threshold) threshold.value = Number(res.meta.approval_threshold)
  } catch (e: any) {
    error.value = firstError(e)
  } finally {
    loading.value = false
  }
}

async function loadReceipts() {
  try {
    const res = await $api('/purchasing/goods-receipts')
    receipts.value = res.data || []
  } catch (e: any) {
    error.value = firstError(e)
  }
}

async function pickReceipt() {
  form.value.lines = []
  if (!form.value.goods_receipt_id) return

  loadingLines.value = true
  error.value = ''
  try {
    const res = await $api(`/purchasing/goods-receipts/${form.value.goods_receipt_id}/returnable`)
    form.value.lines = (res.data?.lines || []).map((l: ReturnableLine) => ({ ...l, quantity: 0 }))
  } catch (e: any) {
    error.value = firstError(e)
  } finally {
    loadingLines.value = false
  }
}

function openForm() {
  form.value = { goods_receipt_id: null, reason: '', lines: [] }
  error.value = ''
  notice.value = ''
  showForm.value = true
}

async function createReturn() {
  const lines = form.value.lines
    .filter(l => Number(l.quantity) > 0)
    .map(l => ({
      product_id: l.product_id,
      variant_id: l.variant_id,
      quantity: Number(l.quantity),
      unit_cost: Number(l.unit_cost),
    }))

  if (!form.value.goods_receipt_id || !lines.length) {
    error.value = 'Pilih surat jalan dan isi minimal satu kuantitas retur.'
    return
  }

  saving.value = true
  error.value = ''
  try {
    const receipt = selectedReceipt.value
    const res = await $api('/purchasing/returns', {
      method: 'POST',
      body: {
        supplier_id: receipt?.purchase_order?.supplier_id,
        goods_receipt_id: form.value.goods_receipt_id,
        reason: form.value.reason || null,
        lines,
      },
    })
    showForm.value = false
    notice.value = res?.message || 'Retur ke supplier berhasil dicatat.'
    await load()
  } catch (e: any) {
    error.value = firstError(e)
  } finally {
    saving.value = false
  }
}

async function act(item: PurchaseReturn, status: 'SHIPPED' | 'REFUNDED' | 'REJECTED') {
  const labels: Record<string, string> = {
    SHIPPED: 'mengirim barang retur',
    REFUNDED: 'menandai dana retur sudah diterima',
    REJECTED: 'menolak retur',
  }

  if (!confirm(`Yakin ${labels[status]} ${item.return_number}?`)) return

  error.value = ''
  try {
    const res = await $api(`/purchasing/returns/${item.id}/status`, {
      method: 'PATCH',
      body: { status },
    })
    notice.value = res?.message || 'Status retur diperbarui.'
    await load()
  } catch (e: any) {
    error.value = firstError(e)
  }
}

/** Barang hanya boleh dikirim bila nilai retur di bawah ambang atau sudah disetujui approver. */
function canShip(item: PurchaseReturn): boolean {
  if (item.requires_approval) {
    return can('purchasing:approve') && item.created_by !== user?.id
  }
  return can('purchasing:manage')
}

function shipHint(item: PurchaseReturn): string {
  if (!item.requires_approval) return 'Kirim barang retur'
  if (item.created_by === user?.id) return 'Persetujuan harus oleh approver lain (bukan pembuat retur)'
  return 'Membutuhkan purchasing:approve (Brand Manager / Finance Head)'
}

onMounted(async () => {
  await load()
  if (can('purchasing:manage')) await loadReceipts()
})
</script>

<template>
  <div class="min-h-screen bg-white">
    <header class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 sm:pt-6 lg:pt-8 pb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Retur Pembelian</h1>
      <div class="flex items-center gap-3">
        <select v-model="statusFilter" class="border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold bg-white" @change="load">
          <option value="">Semua Status</option>
          <option v-for="(cls, st) in statusBadge" :key="st" :value="st">{{ statusLabel[st] }}</option>
        </select>
        <button
          v-if="can('purchasing:manage')"
          class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl transition cursor-pointer"
          @click="openForm"
        >+ Retur Baru</button>
      </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-4 sm:pb-6 lg:pb-8 space-y-4">
      <div v-if="error" class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-sm">{{ error }}</div>
      <div v-if="notice" class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-700 text-sm">{{ notice }}</div>

      <div class="bg-white rounded-2xl p-4 text-xs text-slate-500">
        Retur dengan nilai <span class="font-bold text-slate-700">{{ formatCurrency(threshold) }}</span> ke atas wajib
        disetujui Brand Manager / Finance Head sebelum barang dikirim (PRD-14 FR-PUR-09, PRD-16 BRU-17).
      </div>

      <div v-if="loading" class="py-10 text-center text-sm text-slate-400">Memuat retur pembelian...</div>

      <div v-else-if="!returns.length" class="bg-white rounded-2xl p-10 text-center text-slate-400 text-sm">
        Belum ada retur supplier.
      </div>

      <div v-for="item in returns" :key="item.id" class="bg-white rounded-2xl shadow-sm p-5">
        <div class="flex items-start justify-between gap-3 flex-wrap">
          <div>
            <div class="flex items-center gap-2 flex-wrap">
              <span class="font-black text-slate-900">{{ item.return_number }}</span>
              <span class="text-[10px] font-bold px-2 py-0.5 rounded-full" :class="statusBadge[item.status]">
                {{ statusLabel[item.status] || item.status }}
              </span>
              <span
                v-if="item.requires_approval && !item.approved_by"
                class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700"
              >Perlu Persetujuan</span>
              <span
                v-else-if="item.approved_by"
                class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700"
              >Disetujui {{ item.approver?.name }}</span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
              {{ item.supplier?.name }} ·
              {{ item.goods_receipt?.grn_number || 'tanpa surat jalan' }}
              <span v-if="item.goods_receipt?.delivery_order_number"> · SJ {{ item.goods_receipt.delivery_order_number }}</span>
              <span v-if="item.goods_receipt?.purchase_order?.outlet?.name"> · {{ item.goods_receipt.purchase_order.outlet.name }}</span>
            </p>
            <p v-if="item.reason" class="text-xs text-slate-400 mt-1">Alasan: {{ item.reason }}</p>
            <p class="text-[11px] text-slate-400 mt-1">
              Dibuat {{ item.creator?.name }}
              <span v-if="item.approved_at"> · disetujui {{ formatDate(item.approved_at) }}</span>
            </p>
          </div>
          <div class="flex items-center gap-2 flex-wrap">
            <span class="font-black text-blue-600">{{ formatCurrency(item.total_amount) }}</span>
            <button
              v-if="item.status === 'PENDING'"
              :disabled="!canShip(item)"
              :title="shipHint(item)"
              class="px-3 py-1.5 rounded-lg text-xs font-bold bg-blue-600 text-white hover:bg-blue-700 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer"
              @click="act(item, 'SHIPPED')"
            >{{ item.requires_approval ? 'Setujui & Kirim' : 'Kirim Barang' }}</button>
            <button
              v-if="item.status === 'SHIPPED' && can('purchasing:manage')"
              class="px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-600 text-white hover:bg-emerald-700 cursor-pointer"
              @click="act(item, 'REFUNDED')"
            >Dana Diterima</button>
            <button
              v-if="['PENDING', 'SHIPPED'].includes(item.status) && can('purchasing:manage')"
              class="px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-100 cursor-pointer"
              @click="act(item, 'REJECTED')"
            >Tolak</button>
          </div>
        </div>

        <div class="mt-3 flex flex-wrap gap-2">
          <span
            v-for="line in item.items"
            :key="line.id"
            class="text-[11px] font-semibold bg-slate-50 border border-slate-200 rounded-lg px-2 py-1 text-slate-600"
          >
            {{ line.product?.name }} · {{ line.quantity }}x {{ formatCurrency(line.unit_cost) }}
          </span>
        </div>
      </div>
    </main>

    <!-- Form retur baru -->
    <div v-if="showForm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-3xl p-6 max-h-[90vh] overflow-y-auto">
        <h2 class="font-black text-slate-900 mb-4">Retur ke Pemasok</h2>

        <div class="grid grid-cols-2 gap-3 text-sm mb-4">
          <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Surat Jalan (GRN) *</label>
            <select
              v-model.number="form.goods_receipt_id"
              class="w-full border border-slate-200 rounded-lg px-3 py-2"
              @change="pickReceipt"
            >
              <option :value="null" disabled>Pilih surat jalan</option>
              <option v-for="r in receipts" :key="r.id" :value="r.id">
                {{ r.grn_number }} · {{ r.purchase_order?.supplier?.name }} · {{ r.purchase_order?.po_number }}
              </option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Alasan Retur</label>
            <input v-model="form.reason" type="text" placeholder="Barang rusak / mendekati kedaluwarsa" class="w-full border border-slate-200 rounded-lg px-3 py-2">
          </div>
        </div>

        <div v-if="loadingLines" class="py-6 text-center text-xs text-slate-400">Memuat item surat jalan...</div>

        <div v-else-if="form.lines.length" class="space-y-2">
          <div class="grid grid-cols-12 gap-2 text-[10px] font-bold uppercase text-slate-400 px-1">
            <span class="col-span-5">Produk</span>
            <span class="col-span-2 text-right">Diterima</span>
            <span class="col-span-2 text-right">Sudah Retur</span>
            <span class="col-span-1 text-right">Sisa</span>
            <span class="col-span-2 text-right">Qty Retur</span>
          </div>
          <div
            v-for="line in form.lines"
            :key="`${line.product_id}-${line.variant_id ?? 0}`"
            class="grid grid-cols-12 gap-2 items-center bg-slate-50 rounded-xl px-2 py-2"
          >
            <div class="col-span-5">
              <p class="text-xs font-bold text-slate-700">
                {{ line.product_name }}<span v-if="line.variant_name"> · {{ line.variant_name }}</span>
              </p>
              <p class="text-[10px] text-slate-400">{{ formatCurrency(line.unit_cost) }} / {{ line.unit || 'unit' }}</p>
            </div>
            <span class="col-span-2 text-right text-xs text-slate-500">{{ line.quantity_accepted }}</span>
            <span class="col-span-2 text-right text-xs text-slate-500">{{ line.quantity_returned }}</span>
            <span class="col-span-1 text-right text-xs font-bold text-slate-700">{{ line.quantity_returnable }}</span>
            <input
              v-model.number="line.quantity"
              type="number"
              min="0"
              :max="line.quantity_returnable"
              step="0.001"
              :disabled="line.quantity_returnable <= 0"
              class="col-span-2 border border-slate-200 rounded-lg px-2 py-1.5 text-sm text-right disabled:bg-slate-100"
            >
          </div>
        </div>

        <div v-else-if="form.goods_receipt_id" class="py-6 text-center text-xs text-slate-400">
          Semua barang pada surat jalan ini sudah diretur.
        </div>

        <div class="mt-4 flex items-end justify-between gap-3">
          <div class="flex-1">
            <div v-if="needsApproval" class="p-2.5 bg-amber-50 border border-amber-200 rounded-lg text-[11px] text-amber-700 font-semibold">
              Nilai retur melewati ambang {{ formatCurrency(threshold) }} — perlu persetujuan Brand Manager / Finance Head
              sebelum barang dikirim.
            </div>
          </div>
          <div class="text-right">
            <span class="block text-xs font-bold text-slate-600">Total Retur</span>
            <span class="font-black text-blue-600">{{ formatCurrency(formTotal) }}</span>
          </div>
        </div>

        <div class="flex justify-end gap-2 mt-5">
          <button class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 hover:bg-slate-100 cursor-pointer" @click="showForm = false">Batal</button>
          <button
            :disabled="saving || !form.goods_receipt_id"
            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-40 text-white text-xs font-bold rounded-xl cursor-pointer"
            @click="createReturn"
          >{{ saving ? 'Menyimpan...' : 'Catat Retur' }}</button>
        </div>
      </div>
    </div>
  </div>
</template>
