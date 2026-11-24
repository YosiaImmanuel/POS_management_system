<template>
  <div class="p-6 max-w-6xl mx-auto">
    <div class="mb-4">
      <NuxtLink to="/admin/inventory?tab=opnames" class="text-xs font-semibold text-blue-600 hover:underline inline-flex items-center gap-1">
        <span>&larr;</span>
        <span>Kembali ke Daftar Opname</span>
      </NuxtLink>
    </div>

    <div v-if="loading" class="py-20 text-center text-slate-400">
      <div class="animate-spin inline-block w-6 h-6 border-2 border-blue-600 border-t-transparent rounded-full mb-2"></div>
      <div>Memuat lembar kerja opname...</div>
    </div>

    <div v-else-if="opname" class="space-y-6">
      <div class="bg-white rounded-2xl p-6 border border-slate-100 shadow-sm flex flex-wrap items-center justify-between gap-4">
        <div>
          <div class="flex items-center gap-3">
            <h1 class="text-2xl font-extrabold text-slate-900">{{ opname.opname_number }}</h1>
            <span class="text-xs px-3 py-1 rounded-full font-bold" :class="statusClass(opname.status)">
              {{ statusLabel(opname.status) }}
            </span>
            <span class="text-[11px] px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-bold">{{ opname.type }}</span>
            <span v-if="opname.category" class="text-[11px] px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-bold">
              {{ opname.category.name }}
            </span>
          </div>
          <div class="text-xs text-slate-500 mt-1 flex flex-wrap items-center gap-2">
            <span>Lokasi: <b class="text-slate-800">{{ opname.warehouse?.name }}</b></span>
            <span>•</span>
            <span>Jadwal: {{ formatDate(opname.scheduled_date) }}</span>
            <span v-if="opname.counter">•</span>
            <span v-if="opname.counter">Dihitung oleh: {{ opname.counter.name }}</span>
            <span v-if="opname.posted_at">•</span>
            <span v-if="opname.posted_at">Diposting: {{ formatDateTime(opname.posted_at) }}</span>
          </div>
          <div v-if="opname.rejection_reason" class="text-xs text-rose-600 mt-2">
            Alasan ditolak: {{ opname.rejection_reason }}
          </div>
        </div>

        <div class="flex items-center gap-2.5">
          <button
            v-if="canEdit"
            @click="saveItems"
            :disabled="saving"
            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-xs font-bold rounded-xl transition"
          >
            {{ saving ? 'Menyimpan...' : 'Simpan Hasil Hitung' }}
          </button>
          <button
            v-if="opname.status === 'PENDING_APPROVAL'"
            @click="approveOpname"
            class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition"
          >
            Setujui & Posting
          </button>
          <button
            v-if="opname.status === 'PENDING_APPROVAL'"
            @click="rejectOpname"
            class="px-4 py-2 bg-rose-100 hover:bg-rose-200 text-rose-700 text-xs font-bold rounded-xl transition"
          >
            Tolak
          </button>
        </div>
      </div>

      <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <table class="w-full">
          <thead class="bg-slate-50 border-b border-slate-100">
            <tr>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Produk</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Stok Sistem</th>
              <th class="text-center px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase w-40">Hitungan Fisik</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Selisih</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-slate-500 uppercase">Alasan / Catatan</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-50 text-sm">
            <template v-for="group in groupedItems" :key="group.key">
              <tr v-if="group.label" class="bg-slate-50">
                <td colspan="5" class="px-6 py-2.5">
                  <div class="flex items-center justify-between">
                    <span class="text-[11px] font-extrabold uppercase tracking-wide text-slate-600">{{ group.label }}</span>
                    <span class="text-[11px] text-slate-400">{{ group.items.length }} item</span>
                  </div>
                </td>
              </tr>
              <tr v-for="item in group.items" :key="item.id" class="hover:bg-slate-50">
              <td class="px-6 py-4">
                <div class="font-bold text-slate-900">{{ item.product?.name }}</div>
                <div class="text-xs text-slate-400 font-mono">{{ item.product?.sku }}</div>
                <div v-if="item.variant" class="text-[11px] text-slate-400">{{ item.variant.variant_name }}</div>
              </td>
              <td class="px-6 py-4 text-right font-semibold text-slate-700">{{ item.system_quantity }}</td>
              <td class="px-6 py-4 text-center">
                <input
                  v-if="canEdit"
                  v-model.number="item.physical_quantity"
                  @input="onPhysicalInput(item)"
                  type="number"
                  step="0.001"
                  min="0"
                  class="w-28 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-center font-bold text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
                <span v-else class="font-bold text-slate-900">{{ item.physical_quantity ?? '—' }}</span>
              </td>
              <td class="px-6 py-4 text-right font-extrabold" :class="varianceClass(item.difference_quantity)">
                {{ Number(item.difference_quantity) > 0 ? '+' : '' }}{{ item.difference_quantity ?? 0 }}
              </td>
              <td class="px-6 py-4">
                <input
                  v-if="canEdit"
                  v-model="item.reason"
                  type="text"
                  maxlength="255"
                  placeholder="Catatan selisih..."
                  class="w-full bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
                <span v-else class="text-xs text-slate-500">{{ item.reason || '—' }}</span>
              </td>
              </tr>
            </template>
            <tr v-if="!opname.items?.length">
              <td colspan="5" class="px-6 py-12 text-center text-slate-400">
                <div class="text-4xl mb-2">📋</div>
                <div>Tidak ada item pada opname ini.</div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'

definePageMeta({ middleware: 'auth' })
useHead({ title: 'Lembar Kerja Opname' })

const route = useRoute()
const { $api } = useNuxtApp()

const opname = ref<any>(null)
const loading = ref(true)

// Item dikelompokkan: kategori yang dipilih dulu, lalu stok di luar kategori.
const groupedItems = computed(() => {
  const items = opname.value?.items ?? []
  const categoryId = opname.value?.category_id

  if (!categoryId) {
    return [{ key: 'all', label: '', items }]
  }

  const inCategory = items.filter((item: any) => Number(item.product?.category_id) === Number(categoryId))
  const outside = items.filter((item: any) => Number(item.product?.category_id) !== Number(categoryId))

  return [
    { key: 'category', label: opname.value?.category?.name ?? 'Kategori', items: inCategory },
    { key: 'outside', label: 'Di luar kategori · punya stok', items: outside },
  ].filter((group) => group.items.length > 0)
})
const saving = ref(false)

const canEdit = computed(() => Boolean(opname.value) && !['APPROVED', 'REJECTED'].includes(opname.value.status))

function statusLabel(status: string) {
  if (status === 'DRAFT') return 'Draft'
  if (status === 'IN_PROGRESS') return 'Menghitung'
  if (status === 'PENDING_APPROVAL') return 'Menunggu Approval'
  if (status === 'APPROVED') return 'Selesai'
  if (status === 'REJECTED') return 'Ditolak'
  return status
}

function statusClass(status: string) {
  if (status === 'DRAFT') return 'bg-slate-100 text-slate-600'
  if (status === 'IN_PROGRESS') return 'bg-blue-100 text-blue-700'
  if (status === 'PENDING_APPROVAL') return 'bg-amber-100 text-amber-700'
  if (status === 'APPROVED') return 'bg-emerald-100 text-emerald-700'
  if (status === 'REJECTED') return 'bg-rose-100 text-rose-700'
  return 'bg-slate-100 text-slate-600'
}

function onPhysicalInput(item: any) {
  const qty = Math.max(0, Number(item.physical_quantity ?? 0))
  item.physical_quantity = qty
  item.difference_quantity = qty - Number(item.system_quantity ?? 0)
}

function varianceClass(value: any) {
  const diff = Number(value ?? 0)
  if (diff === 0) return 'text-slate-400'
  return diff > 0 ? 'text-blue-600' : 'text-rose-600'
}

function formatDate(d: string) {
  if (!d) return '—'
  return new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' })
}

function formatDateTime(d: string) {
  return new Date(d).toLocaleString('id-ID', { dateStyle: 'medium', timeStyle: 'short' })
}

async function fetchOpname() {
  loading.value = true
  try {
    const res = await $api('/inventory/opnames/' + route.params.id)
    opname.value = res.data
  } catch (e: any) {
    alert(e?.data?.message || 'Opname gagal dimuat.')
  } finally {
    loading.value = false
  }
}

async function saveItems() {
  if (!opname.value.items?.length) {
    alert('Tidak ada item untuk dihitung.')
    return
  }

  saving.value = true
  try {
    await $api('/inventory/opnames/' + route.params.id + '/items', {
      method: 'PUT',
      body: {
        items: opname.value.items.map((item: any) => ({
          product_id: item.product_id,
          variant_id: item.variant_id,
          physical_quantity: Number(item.physical_quantity ?? item.system_quantity),
          reason: item.reason || null,
        })),
      },
    })
    alert('Hasil perhitungan fisik berhasil disimpan dan menunggu persetujuan.')
    fetchOpname()
  } catch (e: any) {
    alert(e?.data?.message || 'Gagal menyimpan item opname.')
  } finally {
    saving.value = false
  }
}

async function approveOpname() {
  if (!confirm('Setujui opname ini? Stok sistem akan otomatis disesuaikan dengan stok fisik.')) return
  try {
    await $api('/inventory/opnames/' + route.params.id + '/approve', { method: 'POST' })
    alert('Stock opname berhasil diposting.')
    fetchOpname()
  } catch (e: any) {
    alert(e?.data?.message || 'Gagal menyetujui opname.')
  }
}

async function rejectOpname() {
  const reason = prompt('Alasan menolak opname ini:')
  if (!reason) return
  try {
    await $api('/inventory/opnames/' + route.params.id + '/reject', {
      method: 'POST',
      body: { reason },
    })
    alert('Stock opname ditolak.')
    fetchOpname()
  } catch (e: any) {
    alert(e?.data?.message || 'Gagal menolak opname.')
  }
}

onMounted(fetchOpname)
</script>
