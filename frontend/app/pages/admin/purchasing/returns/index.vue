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

const receiptSelectOptions = computed(() =>
  receipts.value.map((r: any) => ({
    value: r.id,
    label: `${r.grn_number} · ${r.purchase_order?.supplier?.name} · ${r.purchase_order?.po_number}`,
  })),
)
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
  PENDING: 'Menunggu',
  SHIPPED: 'Dikirim',
  REFUNDED: 'Selesai',
  REJECTED: 'Ditolak',
}

// Filter status memakai dropdown panel, bukan <select>, agar seragam dengan toolbar Katalog Produk.
const statusOptions = computed(() => [
  { value: '', label: 'Semua Status' },
  ...Object.keys(statusBadge).map((st) => ({ value: st, label: statusLabel[st] ?? st })),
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

async function pickReceipt(value?: string | number | null) {
  const receiptId = value ?? form.value.goods_receipt_id
  form.value.lines = []
  if (!receiptId) return

  loadingLines.value = true
  error.value = ''
  try {
    const res = await $api(`/purchasing/goods-receipts/${receiptId}/returnable`)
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

function hasActions(item: PurchaseReturn): boolean {
  return item.status === 'PENDING' || (item.status === 'SHIPPED' && can('purchasing:manage'))
}

const hasAnyActions = computed(() => returns.value.some((item) => hasActions(item)))

onMounted(async () => {
  document.addEventListener('click', closePanels)
  await load()
  if (can('purchasing:manage')) await loadReceipts()
})

onBeforeUnmount(() => {
  document.removeEventListener('click', closePanels)
})
</script>

<template>
  <div class="min-h-screen bg-white">
    <header class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 sm:pt-6 lg:pt-8 pb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Retur Pembelian</h1>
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
            class="absolute right-0 mt-2 w-56 bg-white border border-slate-200 rounded-xl shadow-lg py-1 z-30"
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
          @click="openForm"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
          </svg>
          Retur Baru
        </button>
      </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-4 sm:pb-6 lg:pb-8 space-y-4">
      <div v-if="error" class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-sm">{{ error }}</div>
      <div v-if="notice" class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-700 text-sm">{{ notice }}</div>

      <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-400">Memuat retur pembelian...</div>
        <div v-else-if="!returns.length" class="px-6 py-12 text-center text-sm text-slate-400">
          Belum ada retur supplier.
        </div>
        <table v-else class="w-full text-sm text-left">
          <thead class="bg-slate-50 border-b border-slate-200 text-xs tracking-wide text-slate-500">
            <tr>
              <th class="px-6 py-3.5 font-semibold">No. Retur</th>
              <th class="px-6 py-3.5 font-semibold">Supplier</th>
              <th class="px-6 py-3.5 font-semibold">Surat Jalan</th>
              <th class="px-6 py-3.5 font-semibold">Alasan</th>
              <th class="px-6 py-3.5 font-semibold">Item</th>
              <th class="px-6 py-3.5 font-semibold text-right">Total</th>
              <th class="px-6 py-3.5 font-semibold text-center">Status</th>
              <th v-if="hasAnyActions" class="px-6 py-3.5 font-semibold text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="item in returns" :key="item.id" class="hover:bg-slate-50/70">
              <td class="px-6 py-4">
                <div class="flex items-center gap-2 flex-wrap">
                  <span class="font-mono font-bold text-slate-900">{{ item.return_number }}</span>
                  <span
                    v-if="item.requires_approval && !item.approved_by"
                    class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 whitespace-nowrap"
                  >Perlu Persetujuan</span>
                  <span
                    v-else-if="item.approved_by"
                    class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 whitespace-nowrap"
                  >Disetujui {{ item.approver?.name }}</span>
                </div>
                <div class="text-xs text-slate-400">
                  Dibuat {{ item.creator?.name }}
                  <span v-if="item.approved_at"> · disetujui {{ formatDate(item.approved_at) }}</span>
                </div>
              </td>
              <td class="px-6 py-4 font-semibold text-slate-900">{{ item.supplier?.name ?? '-' }}</td>
              <td class="px-6 py-4 text-slate-600">
                <div>{{ item.goods_receipt?.grn_number || 'tanpa surat jalan' }}</div>
                <div
                  v-if="item.goods_receipt?.delivery_order_number || item.goods_receipt?.purchase_order?.outlet?.name"
                  class="text-xs text-slate-400"
                >
                  <span v-if="item.goods_receipt?.delivery_order_number">SJ {{ item.goods_receipt.delivery_order_number }}</span>
                  <span v-if="item.goods_receipt?.delivery_order_number && item.goods_receipt?.purchase_order?.outlet?.name"> · </span>
                  <span v-if="item.goods_receipt?.purchase_order?.outlet?.name">{{ item.goods_receipt.purchase_order.outlet.name }}</span>
                </div>
              </td>
              <td class="px-6 py-4 text-slate-600">{{ item.reason || '—' }}</td>
              <td class="px-6 py-4">
                <div class="flex flex-wrap gap-x-3 gap-y-1">
                  <span
                    v-for="line in item.items"
                    :key="line.id"
                    class="text-[11px] font-semibold text-slate-600"
                  >
                    {{ line.product?.name }} · {{ line.quantity }}x {{ formatCurrency(line.unit_cost) }}
                  </span>
                  <span v-if="!item.items.length" class="text-xs text-slate-400">—</span>
                </div>
              </td>
              <td class="px-6 py-4 text-right font-semibold text-slate-800 whitespace-nowrap">{{ formatCurrency(item.total_amount) }}</td>
              <td class="px-6 py-4 text-center">
                <span class="inline-block whitespace-nowrap text-[10px] font-bold px-2 py-0.5 rounded-full" :class="statusBadge[item.status]">
                  {{ statusLabel[item.status] || item.status }}
                </span>
              </td>
              <td v-if="hasAnyActions" class="px-6 py-4 text-right">
                <TableActions v-if="hasActions(item)">
                  <button
                    v-if="item.status === 'PENDING'"
                    type="button"
                    :disabled="!canShip(item)"
                    :title="shipHint(item)"
                    class="w-full px-3 py-2 text-left text-sm text-teal-700 hover:bg-teal-50 disabled:opacity-40 disabled:cursor-not-allowed transition"
                    @click="act(item, 'SHIPPED')"
                  >
                    {{ item.requires_approval ? 'Setujui & Kirim' : 'Kirim Barang' }}
                  </button>
                  <button
                    v-if="item.status === 'SHIPPED' && can('purchasing:manage')"
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-emerald-700 hover:bg-emerald-50 transition"
                    @click="act(item, 'REFUNDED')"
                  >
                    Dana Diterima
                  </button>
                  <button
                    v-if="['PENDING', 'SHIPPED'].includes(item.status) && can('purchasing:manage')"
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 transition"
                    @click="act(item, 'REJECTED')"
                  >
                    Tolak
                  </button>
                </TableActions>
                <span v-else class="text-xs text-slate-300">—</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </main>

    <!-- Form retur baru -->
    <AppModal
      v-model="showForm"
      title="Retur ke Pemasok"
      max-width="3xl"
      :saving="saving"
      @submit="createReturn"
    >
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="form-label">Surat Jalan (GRN) *</label>
          <FormSelect
            v-model="form.goods_receipt_id"
            :options="receiptSelectOptions"
            placeholder="Pilih surat jalan"
            @update:model-value="pickReceipt"
          />
        </div>
        <div>
          <label class="form-label">Alasan Retur</label>
          <input v-model="form.reason" type="text" placeholder="Barang rusak / mendekati kedaluwarsa" class="input-field">
        </div>
      </div>

      <div v-if="loadingLines" class="py-6 text-center text-xs text-slate-400">Memuat item surat jalan...</div>

      <div v-else-if="form.lines.length" class="space-y-2">
        <div class="grid grid-cols-12 gap-2 px-1 text-[10px] font-semibold text-slate-400">
          <span class="col-span-5">Produk</span>
          <span class="col-span-2 text-right">Diterima</span>
          <span class="col-span-2 text-right">Sudah Retur</span>
          <span class="col-span-1 text-right">Sisa</span>
          <span class="col-span-2 text-right">Qty Retur</span>
        </div>
        <div
          v-for="line in form.lines"
          :key="`${line.product_id}-${line.variant_id ?? 0}`"
          class="grid grid-cols-12 items-center gap-2 rounded-lg bg-slate-50 px-2 py-2"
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
            class="input-field col-span-2 text-right disabled:bg-slate-100"
          >
        </div>
      </div>

      <div v-else-if="form.goods_receipt_id" class="py-6 text-center text-xs text-slate-400">
        Semua barang pada surat jalan ini sudah diretur.
      </div>

      <div class="flex items-end justify-between gap-3">
        <div class="flex-1">
          <div v-if="needsApproval" class="rounded-lg border border-amber-200 bg-amber-50 p-2.5 text-[11px] font-semibold text-amber-700">
            Nilai retur melewati ambang {{ formatCurrency(threshold) }} — perlu persetujuan Brand Manager / Finance Head
            sebelum barang dikirim.
          </div>
        </div>
        <div class="text-right">
          <span class="form-label">Total Retur</span>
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
          :disabled="saving || !form.goods_receipt_id"
          class="flex-1 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-teal-700 disabled:opacity-50"
        >
          {{ saving ? 'Menyimpan...' : 'Catat Retur' }}
        </button>
      </template>
    </AppModal>
  </div>
</template>
