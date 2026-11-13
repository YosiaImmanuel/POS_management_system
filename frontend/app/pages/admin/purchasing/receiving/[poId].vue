<script setup lang="ts">
definePageMeta({ layout: 'default' })

const route = useRoute()
const { $api } = useNuxtApp()
const { can } = useAuth()
useHead({ title: 'Terima Barang - Purchasing' })

interface PoItem {
  id: number; product: { name: string } | null; variant: { variant_name: string } | null
  quantity_ordered: number; quantity_received: number; unit_cost: number
}

const po = ref<any>(null)
const loading = ref(true)
const saving = ref(false)
const error = ref('')
const success = ref('')

const doNumber = ref('')
const notes = ref('')
const lines = ref<Record<number, any>>({})

async function load() {
  loading.value = true
  try {
    const res = await $api(`/purchasing/orders/${route.params.poId}`)
    po.value = res.data

    // Baris penerimaan diinisialisasi dari outstanding PO
    const init: Record<number, any> = {}
    for (const item of po.value.items ?? []) {
      const outstanding = Math.max(0, Number(item.quantity_ordered) - Number(item.quantity_received))
      init[item.id] = {
        purchase_order_item_id: item.id,
        outstanding,
        quantity_accepted: outstanding,
        quantity_rejected: 0,
        batch_number: '',
        expiry_date: '',
      }
    }
    lines.value = init
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal memuat PO.'
  } finally {
    loading.value = false
  }
}

const receivingAllowed = computed(() => ['APPROVED', 'PARTIALLY_RECEIVED'].includes(po.value?.status))

// Penerimaan ditutup bukan hanya karena belum disetujui — PO yang sudah lunas
// diterima atau dibatalkan juga tidak bisa menerima barang. Pesannya dibedakan
// agar tidak terbaca seperti kesalahan saat PO sebenarnya sudah selesai.
const blockedNotice = computed(() => {
  switch (po.value?.status) {
    case 'FULLY_RECEIVED':
      return { tone: 'info', text: 'PO ini sudah diterima seluruhnya. Semua barang sudah masuk stok.' }
    case 'CANCELLED':
      return { tone: 'danger', text: 'PO dibatalkan, sehingga tidak dapat menerima barang.' }
    case 'DRAFT':
      return { tone: 'warning', text: 'PO masih draft. Ajukan lalu setujui PO sebelum menerima barang.' }
    case 'SUBMITTED':
      return { tone: 'warning', text: 'PO belum disetujui. Menunggu persetujuan Brand Manager / Finance Head.' }
    default:
      return { tone: 'warning', text: 'PO harus berstatus APPROVED / PARTIALLY_RECEIVED untuk menerima barang.' }
  }
})
const hasLines = computed(() =>
  Object.values(lines.value).some((l: any) => Number(l.quantity_accepted) > 0 || Number(l.quantity_rejected) > 0)
)

async function submitReceipt() {
  saving.value = true
  error.value = ''
  success.value = ''
  try {
    const payload = {
      delivery_order_number: doNumber.value,
      notes: notes.value,
      lines: Object.values(lines.value)
        .filter((l: any) => Number(l.quantity_accepted) > 0 || Number(l.quantity_rejected) > 0)
        .map((l: any) => ({
          purchase_order_item_id: l.purchase_order_item_id,
          quantity_accepted: Number(l.quantity_accepted) || 0,
          quantity_rejected: Number(l.quantity_rejected) || 0,
          batch_number: l.batch_number || undefined,
          expiry_date: l.expiry_date || undefined,
        })),
    }

    const res = await $api(`/purchasing/orders/${route.params.poId}/goods-receipt`, { method: 'POST', body: payload })
    success.value = res.message || 'Penerimaan tercatat.'
    await load()
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal mencatat penerimaan.'
  } finally {
    saving.value = false
  }
}

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v || 0)

onMounted(load)
</script>

<template>
  <div class="min-h-screen bg-slate-100">
    <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between gap-4">
      <div>
        <NuxtLink to="/admin/purchasing/orders" class="text-xs font-bold text-blue-600 hover:underline">← Kembali ke PO</NuxtLink>
        <h1 class="text-lg font-black text-slate-900 mt-0.5">
          Terima Barang <span v-if="po" class="text-blue-600">{{ po.po_number }}</span>
        </h1>
        <p v-if="po" class="text-xs text-slate-500">
          {{ po.supplier?.name }} · Status: <b>{{ po.status }}</b>
        </p>
      </div>
    </header>

    <main class="p-6 space-y-4">
      <div v-if="error" class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-sm">{{ error }}</div>
      <div v-if="success" class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-700 text-sm">{{ success }}</div>

      <div v-if="loading" class="py-10 text-center text-sm text-slate-400">Memuat PO...</div>

      <template v-else-if="po">
        <div
          v-if="!receivingAllowed"
          class="p-4 border rounded-xl text-sm font-semibold"
          :class="{
            'bg-emerald-50 border-emerald-200 text-emerald-700': blockedNotice.tone === 'info',
            'bg-rose-50 border-rose-200 text-rose-700': blockedNotice.tone === 'danger',
            'bg-amber-50 border-amber-200 text-amber-700': blockedNotice.tone === 'warning',
          }"
        >
          {{ blockedNotice.text }}
        </div>

        <div v-else-if="!can('purchasing:receive')" class="p-4 bg-slate-50 border border-slate-200 rounded-xl text-slate-600 text-sm font-semibold">
          Anda hanya dapat melihat data PO. Pencatatan penerimaan barang butuh izin <code>purchasing:receive</code>.
        </div>

        <div v-else class="bg-white rounded-2xl shadow-sm overflow-hidden">
          <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
              <tr>
                <th class="px-4 py-3 text-left">Produk</th>
                <th class="px-4 py-3 text-center">Dipesan</th>
                <th class="px-4 py-3 text-center">Diterima s.d. kini</th>
                <th class="px-4 py-3 text-center">Terima</th>
                <th class="px-4 py-3 text-center">Tolak</th>
                <th class="px-4 py-3 text-left">Batch</th>
                <th class="px-4 py-3 text-left">Expiry</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="item in po.items" :key="item.id" class="hover:bg-slate-50">
                <td class="px-4 py-3 font-bold text-slate-900">
                  {{ item.product?.name }}
                  <span v-if="item.variant" class="text-xs text-slate-400">· {{ item.variant.variant_name }}</span>
                  <div class="text-[11px] text-slate-400 font-normal">HPP: {{ formatCurrency(item.unit_cost) }}</div>
                </td>
                <td class="px-4 py-3 text-center text-slate-700">{{ item.quantity_ordered }}</td>
                <td class="px-4 py-3 text-center text-slate-500">{{ item.quantity_received }}</td>
                <td class="px-4 py-3 text-center">
                  <input
                    v-model.number="lines[item.id].quantity_accepted"
                    type="number" min="0" :max="lines[item.id].outstanding" step="0.001"
                    class="w-20 border border-slate-200 rounded-lg px-2 py-1.5 text-center"
                  >
                </td>
                <td class="px-4 py-3 text-center">
                  <input
                    v-model.number="lines[item.id].quantity_rejected"
                    type="number" min="0" step="0.001"
                    class="w-20 border border-slate-200 rounded-lg px-2 py-1.5 text-center"
                  >
                </td>
                <td class="px-4 py-3">
                  <input
                    v-model="lines[item.id].batch_number"
                    type="text" placeholder="BATCH-01"
                    class="w-28 border border-slate-200 rounded-lg px-2 py-1.5 text-xs"
                  >
                </td>
                <td class="px-4 py-3">
                  <input
                    v-model="lines[item.id].expiry_date"
                    type="date"
                    class="w-36 border border-slate-200 rounded-lg px-2 py-1.5 text-xs"
                  >
                </td>
              </tr>
            </tbody>
          </table>

          <div class="p-4 border-t border-slate-100 grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">No. Surat Jalan Supplier</label>
              <input v-model="doNumber" type="text" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm">
            </div>
            <div>
              <label class="block text-xs font-bold text-slate-600 mb-1">Catatan</label>
              <input v-model="notes" type="text" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm">
            </div>
          </div>

          <div class="p-4 border-t border-slate-100 flex justify-end">
            <button
              :disabled="saving || !hasLines"
              class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-40 text-white text-sm font-bold rounded-xl cursor-pointer"
              @click="submitReceipt"
            >{{ saving ? 'Memproses...' : '✓ Catat Penerimaan (GRN)' }}</button>
          </div>
        </div>

        <!-- Riwayat penerimaan -->
        <div v-if="po.goods_receipts?.length" class="bg-white rounded-2xl shadow-sm p-5">
          <h2 class="text-sm font-black text-slate-900 mb-3">Riwayat Penerimaan</h2>
          <div v-for="gr in po.goods_receipts" :key="gr.id" class="border border-slate-100 rounded-xl p-3 mb-2 text-xs">
            <div class="font-bold text-slate-700">{{ gr.grn_number }} · {{ gr.received_date }} · <span class="text-emerald-600">{{ gr.status }}</span></div>
            <div class="text-slate-500 mt-1">
              <span v-for="gi in gr.items" :key="gi.id" class="inline-block bg-slate-50 border border-slate-200 rounded px-2 py-0.5 mr-1 mb-1">
                {{ gi.purchase_order_item?.product?.name }} +{{ gi.quantity_accepted }}
                <template v-if="gi.batch_number"> · Batch {{ gi.batch_number }}</template>
                <template v-if="gi.expiry_date"> (exp {{ gi.expiry_date }})</template>
              </span>
            </div>
          </div>
        </div>
      </template>
    </main>
  </div>
</template>
