<script setup lang="ts">
const props = defineProps<{ show: boolean; mode: 'move' | 'merge'; order: any; tables: any[] }>()
const emit = defineEmits<{ close: []; saved: [] }>()
const { $api } = useNuxtApp()
const targetTableId = ref<number | null>(null)
const sourceOrderId = ref<number | null>(null)
const loading = ref(false)
const error = ref('')
const availableTables = computed(() => props.tables.filter((table) => table.status === 'AVAILABLE'))
const occupiedOrders = computed(() => props.tables.filter((table) => table.current_order_id && table.current_order_id !== props.order?.id))

async function submit() {
  loading.value = true
  error.value = ''
  try {
    if (props.mode === 'move') {
      await $api('/fnb/tables/move', { method: 'POST', body: { order_id: props.order.id, target_table_id: targetTableId.value } })
    } else {
      await $api('/fnb/tables/merge', { method: 'POST', body: { target_order_id: props.order.id, source_order_id: sourceOrderId.value } })
    }
    emit('saved')
    emit('close')
  } catch (err: any) {
    error.value = err?.data?.message || 'Operasi meja gagal.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/40 p-4" @click.self="emit('close')">
    <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
      <div class="flex items-center justify-between"><h2 class="text-lg font-black text-slate-900">{{ mode === 'move' ? 'Pindah meja' : 'Gabung pesanan' }}</h2><button class="text-xl text-slate-400" @click="emit('close')">×</button></div>
      <p class="mt-2 text-sm text-slate-500">{{ mode === 'move' ? 'Pilih meja kosong untuk pesanan ini.' : 'Pilih pesanan sumber untuk digabungkan.' }}</p>
      <select v-if="mode === 'move'" v-model="targetTableId" class="mt-5 w-full rounded-xl border border-slate-300 px-3 py-3 text-sm"><option :value="null">Pilih meja</option><option v-for="table in availableTables" :key="table.id" :value="table.id">Meja {{ table.table_number }}</option></select>
      <select v-else v-model="sourceOrderId" class="mt-5 w-full rounded-xl border border-slate-300 px-3 py-3 text-sm"><option :value="null">Pilih pesanan</option><option v-for="table in occupiedOrders" :key="table.current_order_id" :value="table.current_order_id">Meja {{ table.table_number }} · Order #{{ table.current_order_id }}</option></select>
      <p v-if="error" class="mt-3 text-sm font-semibold text-rose-600">{{ error }}</p>
      <button class="mt-5 w-full rounded-xl bg-teal-600 px-4 py-3 text-sm font-bold text-white disabled:opacity-40" :disabled="loading || (mode === 'move' ? !targetTableId : !sourceOrderId)" @click="submit">{{ loading ? 'Memproses...' : 'Konfirmasi' }}</button>
    </div>
  </div>
</template>
