<script setup lang="ts">
interface Ticket { id: number; status: string; priority: string; order?: { order_number?: string; order_type?: string; table_identifier?: string | null }; created_at: string; items: any[] }

const route = useRoute()
const { $api } = useNuxtApp()
const { subscribe, unsubscribe } = useRealtime()
const station = ref<any>(null)
const tickets = ref<Ticket[]>([])
const loading = ref(true)
const error = ref('')
const now = ref(Date.now())
const advancingIds = ref<Set<number>>(new Set())
let errorTimer: ReturnType<typeof setTimeout> | undefined
let timer: ReturnType<typeof setInterval> | undefined

const stationId = computed(() => Number(route.params.stationId))
const nextStatus: Record<string, string> = { PENDING: 'PREPARING', PREPARING: 'READY', READY: 'SERVED' }
const statusLabel: Record<string, string> = { PENDING: 'Mulai masak', PREPARING: 'Siap diambil', READY: 'Sajikan' }

// API menyarangkan data pesanan di ticket.order; fallback ke properti lama.
function orderNumber(ticket: Ticket) { return ticket.order?.order_number ?? `Tiket #${ticket.id}` }
function orderMeta(ticket: Ticket) { return ticket.order?.table_identifier ? `Meja ${ticket.order.table_identifier}` : (ticket.order?.order_type ?? '') }

function showError(message: string) {
  error.value = message
  if (errorTimer) clearTimeout(errorTimer)
  errorTimer = setTimeout(() => { error.value = '' }, 5000)
}

function minutesSince(date: string) { return Math.max(0, Math.floor((now.value - new Date(date).getTime()) / 60000)) }
function timerClass(date: string) { const age = minutesSince(date); return age < 10 ? 'border-emerald-400' : age < 20 ? 'border-amber-400' : 'border-rose-400' }
function formatTime(date: string) { return `${minutesSince(date)} mnt` }

async function loadTickets() {
  try {
    const response = await $api(`/kds/stations/${stationId.value}/tickets`)
    tickets.value = response.data || []
    station.value = response.station || station.value
  } catch (err: any) {
    showError(err?.data?.message || 'Tiket dapur tidak dapat dimuat.')
  } finally {
    loading.value = false
  }
}

async function advance(ticket: Ticket) {
  const status = nextStatus[ticket.status]
  if (!status || advancingIds.value.has(ticket.id)) return
  advancingIds.value.add(ticket.id)
  try {
    await $api(`/kds/tickets/${ticket.id}/status`, { method: 'PATCH', body: { status } })
    error.value = ''
    await loadTickets()
  } catch (err: any) {
    showError(err?.data?.message || 'Status tiket gagal diperbarui.')
  } finally {
    advancingIds.value.delete(ticket.id)
  }
}

function chime() {
  const context = new AudioContext()
  const oscillator = context.createOscillator()
  const gain = context.createGain()
  oscillator.frequency.value = 740
  gain.gain.setValueAtTime(0.08, context.currentTime)
  gain.gain.exponentialRampToValueAtTime(0.001, context.currentTime + 0.35)
  oscillator.connect(gain).connect(context.destination)
  oscillator.start()
  oscillator.stop(context.currentTime + 0.35)
}

onMounted(async () => {
  await loadTickets()
  timer = setInterval(() => { now.value = Date.now() }, 1000)
  const channelName = `private-kds.${stationId.value}`
  const channel = subscribe(channelName)
  channel?.bind('App\\Events\\KdsTicketCreated', () => { chime(); loadTickets() })
  channel?.bind('App\\Events\\KdsTicketStatusChanged', loadTickets)
})

onUnmounted(() => {
  if (timer) clearInterval(timer)
  unsubscribe(`private-kds.${stationId.value}`)
})
</script>

<template>
  <div class="min-h-screen bg-slate-950 p-4 text-white md:p-6">
    <header class="mx-auto mb-6 flex max-w-[1600px] items-end justify-between gap-4"><div><NuxtLink to="/kds" class="text-xs font-bold text-orange-400">← Semua stasiun</NuxtLink><h1 class="mt-2 text-3xl font-black">{{ station?.name || `Stasiun #${stationId}` }}</h1><p class="mt-1 text-sm text-slate-400">{{ tickets.length }} tiket aktif · layar realtime</p></div><button class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-bold hover:bg-slate-700" @click="loadTickets">Muat ulang</button></header>
    <div v-if="error" class="mx-auto mb-4 max-w-[1600px] rounded-xl bg-rose-500/15 p-4 text-sm text-rose-300">{{ error }}</div>
    <div v-if="loading" class="mx-auto max-w-[1600px] text-sm text-slate-400">Memuat tiket...</div>
    <div v-else-if="!tickets.length" class="mx-auto max-w-[1600px] rounded-2xl border border-dashed border-slate-700 p-16 text-center text-slate-400">Tidak ada tiket aktif.</div>
    <main v-else class="mx-auto grid max-w-[1600px] gap-4 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
      <article v-for="ticket in tickets" :key="ticket.id" class="rounded-2xl border-2 bg-slate-900 p-5 shadow-xl" :class="timerClass(ticket.created_at)">
        <div class="flex items-start justify-between gap-3"><div><p class="text-2xl font-black">#{{ orderNumber(ticket) }}</p><p class="mt-1 text-xs font-bold uppercase text-slate-400">{{ orderMeta(ticket) }}</p></div><span v-if="ticket.priority === 'RUSH'" class="rounded-full bg-rose-500 px-2 py-1 text-[10px] font-black">RUSH</span></div>
        <div class="mt-5 space-y-3"> <div v-for="(item, index) in ticket.items" :key="item.id || index" class="flex gap-3 border-b border-slate-800 pb-3"><span class="text-xl font-black text-orange-400">{{ item.order_item?.quantity || item.quantity }}x</span><div><p class="font-bold">{{ item.order_item?.product?.name || item.name }}</p><p v-if="item.order_item?.notes || item.notes" class="text-xs text-amber-300">{{ item.order_item?.notes || item.notes }}</p></div></div></div>
        <div class="mt-5 flex items-center justify-between gap-3"><span class="text-sm font-bold text-slate-400">{{ formatTime(ticket.created_at) }}</span><button :disabled="advancingIds.has(ticket.id)" class="flex-1 rounded-xl bg-orange-500 px-3 py-3 text-sm font-black text-slate-950 hover:bg-orange-400 disabled:opacity-50 disabled:cursor-wait" @click="advance(ticket)">{{ advancingIds.has(ticket.id) ? 'Memproses...' : (statusLabel[ticket.status] || ticket.status) }}</button></div>
      </article>
    </main>
  </div>
</template>
