<script setup lang="ts">
interface Ticket { id: number; status: string; priority: string; kitchen_station?: { id: number; name: string } | null; order?: { order_number?: string; order_type?: string; table_identifier?: string | null }; created_at: string; items: any[] }

definePageMeta({ middleware: 'kds-staff' })

const { $api } = useNuxtApp()
const { subscribe, unsubscribe } = useRealtime()
const { user } = useAuth()
const stationNames = ref<Record<number, string>>({})
const tickets = ref<Ticket[]>([])
const loading = ref(true)
const error = ref('')
const now = ref(Date.now())
const advancingIds = ref<Set<number>>(new Set())
const checkedItems = ref<Set<string>>(new Set())
const activeTab = ref<'all' | 'new' | 'process' | 'done'>('all')
const rushOnly = ref(false)
const showFilter = ref(false)
let errorTimer: ReturnType<typeof setTimeout> | undefined
let timer: ReturnType<typeof setInterval> | undefined
let channels: string[] = []

const nextStatus: Record<string, string> = { PENDING: 'PREPARING', PREPARING: 'READY', READY: 'SERVED' }
const outletName = computed(() => user.value?.active_outlet?.name || 'Outlet')

// API menyarangkan data pesanan di ticket.order; fallback ke properti lama.
function orderNumber(ticket: Ticket) {
  const raw = ticket.order?.order_number ?? `Tiket #${ticket.id}`
  const tail = String(raw).split('-').pop() || String(raw)
  return `#${tail.padStart(3, '0')}`
}
function orderMeta(ticket: Ticket) { return ticket.order?.table_identifier ? `Meja ${ticket.order.table_identifier}` : (ticket.order?.order_type ?? '') }
function stationName(ticket: Ticket) { return ticket.kitchen_station?.name || stationNames.value[ticket.kitchen_station_id] || '' }

// ---- Filter & tab ----
const filteredTickets = computed(() => tickets.value.filter((ticket) => {
  if (rushOnly.value && ticket.priority !== 'RUSH') return false
  if (activeTab.value === 'new') return ticket.status === 'PENDING'
  if (activeTab.value === 'process') return ticket.status === 'PREPARING'
  if (activeTab.value === 'done') return ticket.status === 'READY' || ticket.status === 'SERVED'
  return true
}))

const counts = computed(() => ({
  all: tickets.value.length,
  new: tickets.value.filter((t) => t.status === 'PENDING').length,
  process: tickets.value.filter((t) => t.status === 'PREPARING').length,
  done: tickets.value.filter((t) => t.status === 'READY' || t.status === 'SERVED').length,
}))

const tabs = computed(() => [
  { key: 'new', label: 'New Order', count: counts.value.new },
  { key: 'process', label: 'Process', count: counts.value.process },
  { key: 'done', label: 'Done', count: counts.value.done },
] as const)

// ---- Tampilan per status ----
function cardHeaderClass(status: string) {
  if (status === 'PENDING') return 'bg-[#b18a5a]'
  if (status === 'PREPARING') return 'bg-[#e8912d]'
  return 'bg-emerald-600'
}
function ticketActionLabel(ticket: Ticket) {
  if (ticket.status === 'PENDING') return 'Start'
  if (ticket.status === 'PREPARING') return 'Finish'
  return 'Sajikan'
}

function showError(message: string) {
  error.value = message
  if (errorTimer) clearTimeout(errorTimer)
  errorTimer = setTimeout(() => { error.value = '' }, 5000)
}

function minutesSince(date: string) { return Math.max(0, Math.floor((now.value - new Date(date).getTime()) / 60000)) }
function timerBadgeClass(date: string) { const age = minutesSince(date); return age < 10 ? 'bg-emerald-500' : age < 20 ? 'bg-amber-400' : 'bg-rose-500' }

// Checkbox item: progres visual staf dapur (client-side saja).
function itemKey(ticket: Ticket, item: any) { return `${ticket.id}:${item.id}` }
function toggleItem(ticket: Ticket, item: any) {
  const key = itemKey(ticket, item)
  const next = new Set(checkedItems.value)
  if (next.has(key)) next.delete(key)
  else next.add(key)
  checkedItems.value = next
}

function itemModifiers(item: any): any[] {
  const mods = item.order_item?.modifiers || item.modifiers
  if (Array.isArray(mods)) return mods
  return []
}

async function loadTickets() {
  try {
    const response = await $api('/kds/tickets')
    tickets.value = response.data || []
    // Peta id stasiun → nama, untuk tiket tanpa relasi station.
    const map: Record<number, string> = {}
    for (const station of response.stations || []) map[station.id] = station.name
    stationNames.value = map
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

async function toggleRush(ticket: Ticket) {
  if (advancingIds.value.has(ticket.id)) return
  advancingIds.value.add(ticket.id)
  try {
    const priority = ticket.priority === 'RUSH' ? 'NORMAL' : 'RUSH'
    await $api(`/kds/tickets/${ticket.id}/status`, { method: 'PATCH', body: { status: ticket.status, priority } })
    await loadTickets()
  } catch (err: any) {
    showError(err?.data?.message || 'Prioritas tiket gagal diubah.')
  } finally {
    advancingIds.value.delete(ticket.id)
  }
}

function printTicket() { window.print() }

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

  // Realtime: tiket baru/update pada stasiun mana pun di outlet ini.
  await nextTick()
  channels = Object.keys(stationNames.value).map((id) => `private-kds.${id}`)
  for (const channelName of channels) {
    const channel = subscribe(channelName)
    channel?.bind('App\\Events\\KdsTicketCreated', () => { chime(); loadTickets() })
    channel?.bind('App\\Events\\KdsTicketStatusChanged', loadTickets)
  }
})

onUnmounted(() => {
  if (timer) clearInterval(timer)
  for (const channelName of channels) unsubscribe(channelName)
})
</script>

<template>
  <div class="min-h-screen bg-slate-100 p-4 text-slate-900 md:p-6">
    <header class="mx-auto mb-5 flex max-w-[1700px] items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-[#b18a5a] text-xl">🍳</div>
        <div>
          <p class="text-[11px] font-bold uppercase tracking-wide text-slate-400">{{ outletName }}</p>
          <h1 class="text-xl font-black leading-tight">Kitchen Display</h1>
        </div>
      </div>
      <div class="flex items-center gap-3">
        <button class="rounded-xl bg-white px-4 py-2.5 text-sm font-bold shadow-sm hover:bg-slate-50" @click="loadTickets">Muat ulang</button>
        <div v-if="user" class="hidden items-center gap-2 sm:flex">
          <div class="text-right"><p class="text-sm font-bold leading-tight">{{ user.name }}</p><p class="text-[11px] text-slate-400">Kitchen</p></div>
          <div class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-800 text-sm font-black text-white">{{ (user.name || '?').charAt(0).toUpperCase() }}</div>
        </div>
      </div>
    </header>

    <!-- Tab filter status -->
    <div class="mx-auto mb-5 flex max-w-[1700px] flex-wrap items-center gap-3">
      <span class="mr-1 text-base font-black">All Order</span>
      <button
        v-for="tab in tabs"
        :key="tab.key"
        class="rounded-full border-2 px-4 py-1.5 text-sm font-bold transition"
        :class="activeTab === tab.key ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-300 bg-white text-slate-600 hover:border-slate-400'"
        @click="activeTab = tab.key"
      >{{ tab.label }} ({{ tab.count }})</button>
      <div class="relative ml-auto">
        <button class="flex items-center gap-2 rounded-lg bg-white px-4 py-2 text-sm font-bold shadow-sm hover:bg-slate-50" @click="showFilter = !showFilter">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3c-4.5 0-8 3.5-8 8 0 3.5 2 6.5 5 7.7V21h6v-2.3c3-1.2 5-4.2 5-7.7 0-4.5-3.5-8-8-8zM9 21h6" /></svg>
          Filter
        </button>
        <div v-if="showFilter" class="absolute right-0 z-20 mt-2 w-48 rounded-xl bg-white p-3 shadow-xl ring-1 ring-slate-200">
          <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold">
            <input v-model="rushOnly" type="checkbox" class="h-4 w-4 accent-[#b18a5a]">
            Hanya pesanan RUSH
          </label>
        </div>
      </div>
    </div>

    <div v-if="error" class="mx-auto mb-4 max-w-[1700px] rounded-xl bg-rose-100 p-4 text-sm font-semibold text-rose-700">{{ error }}</div>
    <div v-if="loading" class="mx-auto max-w-[1700px] text-sm text-slate-400">Memuat tiket...</div>
    <div v-else-if="!filteredTickets.length" class="mx-auto max-w-[1700px] rounded-2xl border-2 border-dashed border-slate-300 bg-white p-16 text-center text-slate-400">Tidak ada tiket pada tab ini.</div>

    <main v-else class="mx-auto grid max-w-[1700px] items-start gap-4 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
      <article v-for="ticket in filteredTickets" :key="ticket.id" class="overflow-hidden rounded-2xl bg-white shadow-md ring-1 ring-slate-200">
        <!-- Header kartu: nomor order + badge meta + stasiun + timer + bel -->
        <div class="flex items-center gap-3 p-4" :class="cardHeaderClass(ticket.status)">
          <div class="min-w-0 flex-1">
            <p class="truncate text-2xl font-black text-white">{{ orderNumber(ticket) }}</p>
            <div class="mt-1 flex flex-wrap items-center gap-1.5">
              <span v-if="stationName(ticket)" class="rounded bg-white/25 px-2 py-0.5 text-[11px] font-bold text-white">{{ stationName(ticket) }}</span>
              <span class="rounded bg-white/25 px-2 py-0.5 text-[11px] font-bold text-white">{{ orderMeta(ticket) || `Tiket ${ticket.id}` }}</span>
            </div>
          </div>
          <span
            v-if="ticket.priority === 'RUSH'"
            class="rounded-md bg-rose-600 px-2 py-1 text-[10px] font-black text-white"
          >RUSH</span>
          <span
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-sm font-black text-white"
            :class="timerBadgeClass(ticket.created_at)"
          >{{ minutesSince(ticket.created_at) }}</span>
          <button
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full text-white transition hover:brightness-110"
            :class="ticket.priority === 'RUSH' ? 'bg-rose-600' : 'bg-black/25'"
            :disabled="advancingIds.has(ticket.id)"
            title="Tandai RUSH / normal"
            @click="toggleRush(ticket)"
          >
            <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 22a2.5 2.5 0 002.45-2h-4.9A2.5 2.5 0 0012 22zm7-6v-5c0-3.1-1.6-5.6-4.5-6.3V4a2.5 2.5 0 00-5 0v.7C6.6 5.4 5 7.9 5 11v5l-2 2v1h18v-1l-2-2z" /></svg>
          </button>
        </div>

        <!-- Daftar item -->
        <div class="divide-y divide-slate-100 px-4">
          <div v-for="(item, index) in ticket.items" :key="item.id || index" class="py-3">
            <div class="flex items-start justify-between gap-3">
              <div class="min-w-0 flex-1">
                <p
                  class="text-sm font-bold leading-snug"
                  :class="checkedItems.has(itemKey(ticket, item)) ? 'text-slate-300 line-through' : 'text-slate-900'"
                >
                  {{ item.order_item?.product?.name || item.name }}
                </p>

                <!-- Varian (bila ada) -->
                <p
                  v-if="item.order_item?.variant?.name || item.variant"
                  class="mt-0.5 text-xs font-semibold"
                  :class="checkedItems.has(itemKey(ticket, item)) ? 'text-slate-300 line-through' : 'text-slate-500'"
                >
                  Varian: {{ item.order_item?.variant?.name || item.variant }}
                </p>

                <!-- Modifier / Topping (mis. Level pedas, ekstra keju, dll.) -->
                <div v-if="itemModifiers(item).length" class="mt-1.5 space-y-1">
                  <div
                    v-for="(mod, mIdx) in itemModifiers(item)"
                    :key="mIdx"
                    class="flex items-center gap-1.5 text-xs font-semibold"
                    :class="checkedItems.has(itemKey(ticket, item)) ? 'text-slate-300 line-through' : 'text-slate-700'"
                  >
                    <span class="text-amber-500 font-extrabold leading-none">+</span>
                    <span
                      class="rounded px-1.5 py-0.5 font-bold transition"
                      :class="checkedItems.has(itemKey(ticket, item)) ? 'bg-slate-100 text-slate-300 border border-slate-200' : 'bg-amber-50 text-amber-900 border border-amber-200/70'"
                    >
                      {{ typeof mod === 'object' ? mod.name : mod }}
                    </span>
                  </div>
                </div>

                <!-- Catatan Tambahan (notes) di bawah modifier -->
                <div
                  v-if="item.order_item?.notes || item.notes"
                  class="mt-2 flex items-start gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold transition"
                  :class="checkedItems.has(itemKey(ticket, item)) ? 'bg-slate-50 text-slate-300 border border-slate-200 line-through' : 'bg-orange-50/90 text-orange-900 border border-orange-200/80'"
                >
                  <span class="shrink-0 text-orange-600" :class="checkedItems.has(itemKey(ticket, item)) ? 'opacity-30' : ''">📝</span>
                  <span class="break-words italic">{{ item.order_item?.notes || item.notes }}</span>
                </div>
              </div>

              <div class="flex items-center gap-3 pt-0.5">
                <span class="text-sm font-bold text-slate-500">{{ item.order_item?.quantity || item.quantity }}x</span>
                <button
                  class="flex h-5 w-5 shrink-0 items-center justify-center rounded border-2 transition"
                  :class="checkedItems.has(itemKey(ticket, item)) ? 'border-emerald-500 bg-emerald-500' : 'border-slate-300 bg-white hover:border-slate-400'"
                  @click="toggleItem(ticket, item)"
                >
                  <svg v-if="checkedItems.has(itemKey(ticket, item))" class="h-3 w-3 text-white" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Aksi -->
        <div class="flex items-center gap-3 p-4">
          <button
            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border-2 border-slate-200 text-slate-500 hover:bg-slate-50"
            title="Cetak struk dapur"
            @click="printTicket"
          >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a2 2 0 01-2-2v-4a2 2 0 012-2h16a2 2 0 012 2v4a2 2 0 01-2 2h-2M6 14h12v7H6v-7z" /></svg>
          </button>
          <button
            v-if="ticket.status !== 'SERVED'"
            :disabled="advancingIds.has(ticket.id)"
            class="h-10 flex-1 rounded-lg text-sm font-black text-white transition hover:brightness-110 disabled:cursor-wait disabled:opacity-60"
            :class="ticket.status === 'PENDING' ? 'bg-[#8f6b42]' : 'bg-emerald-500'"
            @click="advance(ticket)"
          >{{ advancingIds.has(ticket.id) ? 'Memproses...' : ticketActionLabel(ticket) }}</button>
          <button
            v-else
            class="h-10 flex-1 cursor-default rounded-lg bg-emerald-100 text-sm font-black text-emerald-700"
          >✓ Selesai</button>
        </div>
      </article>
    </main>
  </div>
</template>
