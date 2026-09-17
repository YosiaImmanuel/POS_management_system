<template>
  <div class="p-6 max-w-7xl mx-auto">
    <div class="mb-4">
      <NuxtLink to="/admin/inventory" class="text-xs font-semibold text-blue-600 hover:underline inline-flex items-center gap-1">
        <span>&larr;</span>
        <span>Kembali ke Ringkasan Inventori</span>
      </NuxtLink>
    </div>

    <div class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-900">Stock Opname & Hitungan Fisik</h1>
        <p class="text-gray-500 text-sm mt-1">Audit berkala stok sistem vs stok fisik di rak dan gudang</p>
      </div>
      <button
        @click="showCreateModal = true"
        class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold transition shadow-xs cursor-pointer"
      >
        + Jadwalkan Stock Opname
      </button>
    </div>

    <div class="space-y-3">
      <div
        v-for="o in opnames"
        :key="o.id"
        class="bg-white rounded-2xl border border-gray-100 p-5 shadow-xs flex items-center justify-between hover:border-blue-200 transition"
      >
        <div>
          <div class="font-extrabold text-base text-gray-900 flex items-center gap-2">
            <span>{{ o.opname_number }}</span>
            <span class="text-xs font-mono text-gray-400">#{{ o.id }}</span>
          </div>
          <div class="text-xs text-gray-600 mt-1 flex items-center gap-2">
            <span class="font-semibold text-slate-800">{{ o.warehouse?.name || 'Gudang' }}</span>
            <span class="text-gray-300">•</span>
            <span>Jadwal: {{ o.scheduled_date }}</span>
          </div>
        </div>

        <div class="flex items-center gap-3">
          <span
            class="text-xs px-3 py-1 rounded-full font-bold"
            :class="{
              'bg-gray-100 text-gray-600': o.status === 'DRAFT',
              'bg-blue-100 text-blue-700': o.status === 'IN_PROGRESS',
              'bg-amber-100 text-amber-700': o.status === 'PENDING_APPROVAL',
              'bg-emerald-100 text-emerald-700': o.status === 'APPROVED',
              'bg-rose-100 text-rose-700': o.status === 'REJECTED',
            }"
          >
            {{ o.status }}
          </span>

          <button
            v-if="o.status === 'PENDING_APPROVAL'"
            @click="approveOpname(o.id)"
            class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold transition cursor-pointer"
          >
            Setujui & Terapkan
          </button>

          <NuxtLink
            :to="`/admin/inventory/opname/${o.id}`"
            class="px-3.5 py-1.5 bg-gray-100 hover:bg-blue-50 text-gray-700 hover:text-blue-600 rounded-lg text-xs font-bold transition"
          >
            Buka Lembar Kerja ➔
          </NuxtLink>
        </div>
      </div>

      <div v-if="opnames.length === 0" class="bg-white rounded-2xl border border-gray-100 p-12 text-center text-gray-400">
        <div class="text-4xl mb-2">📊</div>
        <div class="font-medium text-gray-600">Belum ada sesi stock opname</div>
      </div>
    </div>

    <!-- Create Modal -->
    <div v-if="showCreateModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4">
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
        <h3 class="font-bold text-gray-900 text-base mb-4">Jadwalkan Stock Opname Baru</h3>
        <div class="space-y-4">
          <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">Pilih Gudang *</label>
            <select v-model="createForm.warehouse_id" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm">
              <option value="">Pilih Lokasi Gudang...</option>
              <option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-gray-700 mb-1">Tanggal Rencana Opname *</label>
            <input v-model="createForm.scheduled_date" type="date" class="w-full bg-gray-50 border border-gray-200 rounded-xl px-3.5 py-2.5 text-sm" />
          </div>
        </div>
        <div class="mt-6 flex justify-end gap-2.5">
          <button @click="showCreateModal = false" class="px-4 py-2 text-xs font-bold text-gray-600 rounded-xl bg-gray-100 hover:bg-gray-200">Batal</button>
          <button @click="submitCreateOpname" :disabled="!createForm.warehouse_id || !createForm.scheduled_date" class="px-5 py-2 text-xs font-bold text-white rounded-xl bg-blue-600 hover:bg-blue-700 disabled:opacity-50">
            Mulai Sesi Opname
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'

definePageMeta({ middleware: 'auth' })
useHead({ title: 'Stock Opname' })

const { $api } = useNuxtApp()
const opnames = ref<any[]>([])
const warehouses = ref<any[]>([])
const showCreateModal = ref(false)

const createForm = ref({
  warehouse_id: '',
  scheduled_date: new Date().toISOString().substring(0, 10),
})

async function fetchOpnames() {
  const res = await $api('/inventory/opnames')
  opnames.value = res.data || []
}

async function approveOpname(id: number) {
  if (!confirm('Setujui hasil stock opname dan lakukan penyesuaian stok otomatis?')) return
  await $api(`/inventory/opnames/${id}/approve`, { method: 'POST' })
  fetchOpnames()
}

async function submitCreateOpname() {
  await $api('/inventory/opnames', {
    method: 'POST',
    body: {
      warehouse_id: Number(createForm.value.warehouse_id),
      scheduled_date: createForm.value.scheduled_date,
    },
  })
  showCreateModal.value = false
  fetchOpnames()
}

onMounted(async () => {
  const w = await $api('/warehouses')
  warehouses.value = w.data || []
  fetchOpnames()
})
</script>
