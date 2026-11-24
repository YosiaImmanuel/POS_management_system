<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/70 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col max-h-[85vh] border border-slate-100 animate-in fade-in zoom-in-95 duration-150">
      
      <!-- Header -->
      <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
        <div class="flex items-center gap-2.5">
          <div class="w-8 h-8 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center font-bold text-sm">
            ⏸️
          </div>
          <div>
            <h3 class="font-bold text-slate-900 text-base">Pesanan Tertahan (Hold Cart)</h3>
            <p class="text-xs text-slate-500">Simpan pesanan sementara atau lanjutkan pesanan sebelumnya</p>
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

      <!-- Mode Tabs -->
      <div class="flex border-b border-slate-100 bg-slate-50/50 p-1.5 gap-1.5">
        <button
          type="button"
          @click="activeTab = 'list'"
          class="flex-1 py-1.5 text-xs font-bold rounded-lg transition"
          :class="activeTab === 'list' ? 'bg-white text-blue-600 shadow-xs' : 'text-slate-500 hover:text-slate-800'"
        >
          Daftar Tertahan ({{ heldOrders.length }})
        </button>
        <button
          v-if="hasActiveCart"
          type="button"
          @click="activeTab = 'hold'"
          class="flex-1 py-1.5 text-xs font-bold rounded-lg transition"
          :class="activeTab === 'hold' ? 'bg-white text-blue-600 shadow-xs' : 'text-slate-500 hover:text-slate-800'"
        >
          + Tahan Keranjang Saat Ini
        </button>
      </div>

      <!-- Content: List of Held Orders -->
      <div v-if="activeTab === 'list'" class="flex-1 overflow-y-auto p-5">
        <div v-if="loading" class="py-12 text-center text-slate-400 text-sm">
          <div class="animate-spin inline-block w-5 h-5 border-2 border-blue-600 border-t-transparent rounded-full mb-2"></div>
          <div>Memuat pesanan tertahan...</div>
        </div>

        <div v-else-if="heldOrders.length === 0" class="py-12 text-center text-slate-400">
          <div class="text-3xl mb-2">📭</div>
          <div class="font-medium text-slate-600 text-sm">Tidak ada pesanan tertahan</div>
          <p class="text-xs text-slate-400 mt-1">Gunakan tombol "Tahan Keranjang" untuk menyimpan sementara</p>
        </div>

        <div v-else class="space-y-3">
          <div
            v-for="h in heldOrders"
            :key="h.id"
            class="p-4 bg-slate-50/80 hover:bg-amber-50/60 rounded-xl border border-slate-200/70 flex items-center justify-between transition"
          >
            <div>
              <div class="font-bold text-slate-900 text-sm flex items-center gap-2">
                <span>{{ h.hold_reference_name }}</span>
                <span class="text-[10px] px-2 py-0.5 rounded-full bg-amber-100 text-amber-700 font-bold">
                  {{ h.cart_data?.items?.length || 0 }} item
                </span>
              </div>
              <div class="text-xs text-slate-400 mt-1">
                Ditahan pada: {{ formatDate(h.created_at) }}
              </div>
            </div>

            <button
              type="button"
              @click="resumeOrder(h)"
              class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs transition cursor-pointer"
            >
              Lanjutkan ➔
            </button>
          </div>
        </div>
      </div>

      <!-- Content: Hold Current Cart Form -->
      <div v-else class="flex-1 overflow-y-auto p-5 space-y-4">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">
            Nama Referensi / Catatan Tahan *
          </label>
          <input
            v-model="referenceName"
            type="text"
            required
            placeholder="Contoh: Meja 5 - Ibu Dewi, Takeaway Mas Adit"
            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-sm focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
            autofocus
          />
          <p class="text-[11px] text-slate-400 mt-1">
            Beri label yang mudah diingat agar kasir lain dapat melanjutkan pesanan ini.
          </p>
        </div>

        <div v-if="error" class="p-3 bg-rose-50 text-rose-600 text-xs rounded-xl font-medium">
          {{ error }}
        </div>

        <div class="pt-2 flex gap-2.5">
          <button
            type="button"
            @click="activeTab = 'list'"
            class="flex-1 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold rounded-xl transition"
          >
            Batal
          </button>
          <button
            type="button"
            @click="submitHold"
            :disabled="submitting || !referenceName.trim()"
            class="flex-1 py-2.5 bg-amber-500 hover:bg-amber-600 disabled:opacity-50 text-white text-xs font-bold rounded-xl shadow-xs transition cursor-pointer"
          >
            {{ submitting ? 'Menyimpan...' : 'Tahan Keranjang Ini' }}
          </button>
        </div>
      </div>

      <!-- Footer -->
      <div class="p-3 border-t border-slate-100 bg-slate-50 flex justify-end">
        <button
          type="button"
          @click="$emit('close')"
          class="px-4 py-1.5 bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-bold rounded-lg transition"
        >
          Tutup
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, watch } from 'vue'

const props = defineProps<{
  show: boolean
  hasActiveCart: boolean
  cartData?: any
  registerId: number | null
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'resumed', cartData: any): void
  (e: 'held'): void
}>()

const { $api } = useNuxtApp()

const activeTab = ref<'list' | 'hold'>('list')
const heldOrders = ref<any[]>([])
const referenceName = ref('')
const loading = ref(false)
const submitting = ref(false)
const error = ref('')

async function fetchHeldOrders() {
  loading.value = true
  try {
    const res = await $api(`/pos/orders/held?register_id=${props.registerId}`)
    heldOrders.value = res.data || []
  } catch (e) {
    console.error('Failed to fetch held orders', e)
  } finally {
    loading.value = false
  }
}

async function submitHold() {
  if (!referenceName.value.trim() || !props.cartData) return
  submitting.value = true
  error.value = ''
  try {
    await $api('/pos/orders/hold', {
      method: 'POST',
      body: {
        register_id: props.registerId,
        hold_reference_name: referenceName.value.trim(),
        cart_data: props.cartData,
      },
    })
    referenceName.value = ''
    emit('held')
    activeTab.value = 'list'
    fetchHeldOrders()
  } catch (e: any) {
    error.value = e?.data?.message || 'Gagal menahan pesanan.'
  } finally {
    submitting.value = false
  }
}

async function resumeOrder(held: any) {
  try {
    const res = await $api(`/pos/orders/held/${held.id}/resume`, { method: 'POST' })
    emit('resumed', res.data)
    emit('close')
  } catch (e: any) {
    alert(e?.data?.message || 'Gagal melanjutkan pesanan.')
  }
}

function formatDate(dateStr?: string) {
  if (!dateStr) return '-'
  return new Date(dateStr).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
}

watch(
  () => props.show,
  (val) => {
    if (val) {
      activeTab.value = props.hasActiveCart ? 'hold' : 'list'
      fetchHeldOrders()
    }
  }
)

onMounted(() => {
  if (props.show) fetchHeldOrders()
})
</script>
