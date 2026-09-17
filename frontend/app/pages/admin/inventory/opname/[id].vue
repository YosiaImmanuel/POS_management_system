<template>
  <div class="p-6 max-w-6xl mx-auto">
    <div class="mb-4">
      <NuxtLink to="/admin/inventory/opname" class="text-xs font-semibold text-blue-600 hover:underline inline-flex items-center gap-1">
        <span>&larr;</span>
        <span>Kembali ke Daftar Opname</span>
      </NuxtLink>
    </div>

    <div v-if="loading" class="py-20 text-center text-gray-400">
      <div class="animate-spin inline-block w-6 h-6 border-2 border-blue-600 border-t-transparent rounded-full mb-2"></div>
      <div>Memuat lembar kerja opname...</div>
    </div>

    <div v-else-if="opname" class="space-y-6">
      <!-- Header Card -->
      <div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-xs flex items-center justify-between">
        <div>
          <div class="flex items-center gap-3">
            <h1 class="text-2xl font-extrabold text-gray-900">{{ opname.opname_number }}</h1>
            <span
              class="text-xs px-3 py-1 rounded-full font-bold"
              :class="{
                'bg-blue-100 text-blue-700': opname.status === 'IN_PROGRESS',
                'bg-amber-100 text-amber-700': opname.status === 'PENDING_APPROVAL',
                'bg-emerald-100 text-emerald-700': opname.status === 'APPROVED',
              }"
            >
              {{ opname.status }}
            </span>
          </div>
          <div class="text-xs text-gray-500 mt-1 flex items-center gap-2">
            <span>Lokasi: <b class="text-slate-800">{{ opname.warehouse?.name }}</b></span>
            <span>•</span>
            <span>Jadwal: {{ opname.scheduled_date }}</span>
          </div>
        </div>

        <div class="flex items-center gap-2.5">
          <button
            v-if="opname.status !== 'APPROVED'"
            @click="saveItems"
            :disabled="saving"
            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white text-xs font-bold rounded-xl transition cursor-pointer"
          >
            {{ saving ? 'Menyimpan...' : '💾 Simpan Hasil Hitung' }}
          </button>
          <button
            v-if="opname.status === 'PENDING_APPROVAL' || opname.status === 'IN_PROGRESS'"
            @click="approveOpname"
            class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl transition cursor-pointer"
          >
            ✓ Setujui & Terapkan Penyesuaian
          </button>
        </div>
      </div>

      <!-- Items Table -->
      <div class="bg-white rounded-2xl shadow-sm border border-gray-100 overflow-hidden">
        <table class="w-full">
          <thead class="bg-gray-50 border-b border-gray-100">
            <tr>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase">Produk</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase">Stok Sistem</th>
              <th class="text-center px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase w-40">Hitungan Fisik</th>
              <th class="text-right px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase">Selisih</th>
              <th class="text-left px-6 py-3.5 text-xs font-semibold text-gray-500 uppercase">Alasan / Catatan</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50 text-sm">
            <tr v-for="item in opname.items" :key="item.id" class="hover:bg-gray-50">
              <td class="px-6 py-4">
                <div class="font-bold text-gray-900">{{ item.product?.name }}</div>
                <div class="text-xs text-gray-400 font-mono">{{ item.product?.sku }}</div>
              </td>
              <td class="px-6 py-4 text-right font-semibold text-gray-700">
                {{ item.system_quantity }}
              </td>
              <td class="px-6 py-4 text-center">
                <input
                  v-if="opname.status !== 'APPROVED'"
                  v-model.number="item.physical_quantity"
                  @input="item.difference_quantity = (item.physical_quantity ?? 0) - item.system_quantity"
                  type="number"
                  step="0.01"
                  class="w-28 bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1.5 text-center font-bold text-gray-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
                <span v-else class="font-bold text-gray-900">{{ item.physical_quantity ?? '—' }}</span>
              </td>
              <td class="px-6 py-4 text-right font-extrabold" :class="item.difference_quantity === 0 ? 'text-gray-400' : (item.difference_quantity > 0 ? 'text-blue-600' : 'text-rose-600')">
                {{ item.difference_quantity > 0 ? '+' : '' }}{{ item.difference_quantity ?? 0 }}
              </td>
              <td class="px-6 py-4">
                <input
                  v-if="opname.status !== 'APPROVED'"
                  v-model="item.reason"
                  type="text"
                  placeholder="Catatan selisih..."
                  class="w-full bg-gray-50 border border-gray-200 rounded-lg px-2.5 py-1 text-xs focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
                />
                <span v-else class="text-xs text-gray-500">{{ item.reason || '—' }}</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'

definePageMeta({ middleware: 'auth' })
useHead({ title: 'Lembar Kerja Opname' })

const route = useRoute()
const { $api } = useNuxtApp()

const opname = ref<any>(null)
const loading = ref(true)
const saving = ref(false)

async function fetchOpname() {
  loading.value = true
  try {
    const res = await $api(`/inventory/opnames/${route.params.id}`)
    opname.value = res.data
  } catch (e) {
    console.error('Failed to load opname', e)
  } finally {
    loading.value = false
  }
}

async function saveItems() {
  saving.value = true
  try {
    await $api(`/inventory/opnames/${route.params.id}/items`, {
      method: 'PUT',
      body: {
        items: opname.value.items.map((i: any) => ({
          item_id: i.id,
          physical_quantity: i.physical_quantity ?? i.system_quantity,
          reason: i.reason,
        })),
      },
    })
    alert('Hasil perhitungan fisik berhasil disimpan.')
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
    await $api(`/inventory/opnames/${route.params.id}/approve`, { method: 'POST' })
    alert('Stock opname berhasil disetujui.')
    fetchOpname()
  } catch (e: any) {
    alert(e?.data?.message || 'Gagal menyetujui opname.')
  }
}

onMounted(fetchOpname)
</script>
