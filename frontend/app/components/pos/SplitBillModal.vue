<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col max-h-[85vh] border border-slate-100 animate-in fade-in zoom-in-95 duration-150">
      <!-- Header -->
      <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-xl bg-purple-100 text-purple-600 flex items-center justify-center font-bold text-sm">
            ✂️
          </div>
          <div>
            <h3 class="font-bold text-slate-900 text-base">Pecah Tagihan (Split Bill)</h3>
            <p class="text-xs text-slate-500">Pindahkan item pesanan ke tagihan (order) baru</p>
          </div>
        </div>
        <button
          type="button"
          @click="$emit('close')"
          class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-200/50 transition cursor-pointer"
        >
          ✕
        </button>
      </div>

      <div class="p-5 flex-1 overflow-y-auto space-y-4">
        <p class="text-xs text-slate-500">
          Pilih item-item yang ingin dipisahkan ke dalam bill/tagihan baru:
        </p>

        <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden bg-slate-50/50">
          <label
            v-for="item in orderItems"
            :key="item.id"
            class="p-3.5 flex items-center justify-between hover:bg-purple-50/50 cursor-pointer transition select-none"
          >
            <div class="flex items-center gap-3">
              <input
                v-model="selectedItemIds"
                :value="item.id"
                type="checkbox"
                class="w-4 h-4 rounded text-purple-600 focus:ring-purple-500"
              />
              <div>
                <div class="font-bold text-slate-900 text-sm">{{ item.product?.name || item.name }}</div>
                <div class="text-xs text-slate-500">
                  {{ item.quantity }} x {{ formatCurrency(item.unit_price) }}
                </div>
              </div>
            </div>
            <span class="font-bold text-sm text-slate-800">
              {{ formatCurrency(item.total_price || (item.unit_price * item.quantity)) }}
            </span>
          </label>
        </div>

        <div v-if="error" class="p-3 bg-rose-50 text-rose-600 text-xs rounded-xl font-medium">
          {{ error }}
        </div>
      </div>

      <!-- Actions -->
      <div class="p-4 border-t border-slate-100 bg-slate-50 flex gap-2.5">
        <button
          type="button"
          @click="$emit('close')"
          class="flex-1 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold rounded-xl transition"
        >
          Batal
        </button>
        <button
          type="button"
          @click="submitSplit"
          :disabled="submitting || selectedItemIds.length === 0 || selectedItemIds.length >= orderItems.length"
          class="flex-1 py-2.5 bg-purple-600 hover:bg-purple-700 disabled:opacity-50 text-white text-xs font-bold rounded-xl shadow-xs transition cursor-pointer"
        >
          {{ submitting ? 'Memproses...' : `Pecah ${selectedItemIds.length} Item ke Bill Baru` }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'

const props = defineProps<{
  show: boolean
  orderId: number
  orderItems: any[]
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'splitSuccess', result: any): void
}>()

const { $api } = useNuxtApp()
const selectedItemIds = ref<number[]>([])
const submitting = ref(false)
const error = ref('')

async function submitSplit() {
  if (selectedItemIds.value.length === 0 || !props.orderId) return
  submitting.value = true
  error.value = ''

  try {
    const res = await $api(`/pos/orders/${props.orderId}/split`, {
      method: 'POST',
      body: { item_ids: selectedItemIds.value },
    })
    emit('splitSuccess', res)
    emit('close')
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal memecah tagihan.'
  } finally {
    submitting.value = false
  }
}

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v || 0)
</script>
