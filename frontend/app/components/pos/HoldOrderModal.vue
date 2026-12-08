<template>
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md h-[520px] max-h-[85vh] border border-slate-200 overflow-hidden flex flex-col">
      <!-- Title & Subtitle + Close Button -->
      <div class="flex items-start justify-between gap-4 px-6 py-5 border-b border-slate-200">
        <div>
          <h3 class="font-semibold text-slate-900 text-lg leading-tight">
            {{ activeTab === 'list' ? 'Daftar Pesanan Tertahan' : 'Tahan Keranjang Saat Ini' }}
          </h3>
          <p class="text-xs text-slate-500 mt-1">
            {{ activeTab === 'list' ? 'Lanjutkan pesanan yang sebelumnya ditahan' : 'Simpan sementara keranjang untuk dilanjutkan nanti' }}
          </p>
        </div>
        <button
          type="button"
          @click="$emit('close')"
          class="w-8 h-8 shrink-0 flex items-center justify-center rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition cursor-pointer"
        >
          <AppIcon name="x" class="w-4 h-4" />
        </button>
      </div>

      <!-- Content: List of Held Orders -->
      <div v-if="activeTab === 'list'" class="flex-1 overflow-y-auto px-6 py-4">
        <div v-if="loading" class="py-12 text-center text-slate-400 text-sm">
          <div class="animate-spin inline-block w-5 h-5 border-2 border-teal-600 border-t-transparent rounded-full mb-2"></div>
          <div>Memuat pesanan tertahan...</div>
        </div>

        <div v-else-if="heldOrders.length === 0" class="py-12 text-center text-slate-400">
          <div class="font-medium text-slate-600 text-sm">Tidak ada pesanan tertahan</div>
          <p class="text-xs text-slate-400 mt-1">Gunakan tombol "Tahan Keranjang" untuk menyimpan sementara</p>
        </div>

        <div v-else class="divide-y divide-slate-200">
          <div
            v-for="h in heldOrders"
            :key="h.id"
            class="py-3.5 flex items-center justify-between gap-3"
          >
            <div class="min-w-0">
              <div class="font-semibold text-slate-900 text-sm truncate">
                {{ h.hold_reference_name }}
              </div>
              <div class="text-xs text-slate-400 mt-0.5">
                {{ h.cart_data?.items?.length || 0 }} item · Ditahan {{ formatDate(h.created_at) }}
              </div>
            </div>

            <button
              type="button"
              @click="resumeOrder(h)"
              class="shrink-0 px-3.5 py-2 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-lg shadow-xs transition cursor-pointer"
            >
              Lanjutkan
            </button>
          </div>
        </div>
      </div>

      <!-- Content: Hold Current Cart Form -->
      <div v-else class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1.5">
            Keterangan*
          </label>
          <input
            v-model="referenceName"
            type="text"
            required
            placeholder="Keterangan.."
            class="w-full bg-white border border-slate-200 rounded-lg px-3.5 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500"
            autofocus
          />
          <p class="text-[11px] text-slate-400 mt-1.5">
            Beri label yang mudah diingat agar kasir lain dapat melanjutkan pesanan ini.
          </p>
        </div>

        <div v-if="error" class="p-3 bg-rose-50 border border-rose-200 text-rose-600 text-xs rounded-lg font-medium">
          {{ error }}
        </div>

        <div class="pt-2 grid grid-cols-2 gap-3">
          <button
            type="button"
            @click="activeTab = 'list'"
            class="py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition cursor-pointer"
          >
            Batal
          </button>
          <button
            type="button"
            @click="submitHold"
            :disabled="submitting || !referenceName.trim()"
            class="py-2.5 bg-teal-600 hover:bg-teal-700 disabled:opacity-50 text-white text-xs font-semibold rounded-lg shadow-xs transition cursor-pointer"
          >
            {{ submitting ? 'Menyimpan...' : 'Tahan Keranjang Ini' }}
          </button>
        </div>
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
  initialMode?: 'list' | 'hold'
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
    emit('close')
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
      activeTab.value = props.initialMode ?? 'list'
      fetchHeldOrders()
    }
  }
)

onMounted(() => {
  if (props.show) fetchHeldOrders()
})
</script>
