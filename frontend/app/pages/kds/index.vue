<script setup lang="ts">
interface Ticket { id: number; status: string; priority: string; kitchen_station?: { id: number; name: string } | null; order?: { order_number?: string; order_type?: string; table_identifier?: string | null }; created_at: string; items: any[] }

// Tanpa layout default: halaman KDS tampil penuh tanpa sidebar.
definePageMeta({ middleware: 'kds-staff', layout: false })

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

// ---- Filter & kolom status ----
const baseTickets = computed(() =>
  tickets.value.filter((ticket) => !rushOnly.value || ticket.priority === 'RUSH'),
)

// Papan KDS tiga kolom: Waiting → Cooking → Completed.
// READY dan SERVED digabung di Completed agar perilaku lama tetap sama.
const columns = computed(() => [
  {
    key: 'PENDING',
    label: 'Menunggu',
    tickets: baseTickets.value.filter((t) => t.status === 'PENDING'),
  },
  {
    key: 'PREPARING',
    label: 'Diproses',
    tickets: baseTickets.value.filter((t) => t.status === 'PREPARING'),
  },
  {
    key: 'DONE',
    label: 'Selesai',
    tickets: baseTickets.value.filter((t) => t.status === 'READY' || t.status === 'SERVED'),
  },
])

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

// Timer tampilan kartu: mm:ss (atau j:mm:ss bila sudah lewat 1 jam).
function elapsedText(date: string) {
  const total = Math.max(0, Math.floor((now.value - new Date(date).getTime()) / 1000))
  const h = Math.floor(total / 3600)
  const m = Math.floor((total % 3600) / 60)
  const s = total % 60
  const pad = (n: number) => String(n).padStart(2, '0')
  return h > 0 ? `${h}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`
}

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
  <div class="flex min-h-screen flex-col bg-black text-slate-900 lg:h-screen lg:min-h-0">
    <!-- Header teal -->
    <div class="flex shrink-0 flex-wrap items-center gap-3 bg-[#0b5d63] px-4 py-4 text-white md:px-6">
      <div>
        <p class="text-base font-black leading-tight">Kitchen Display</p>
        <p class="text-xs font-semibold text-teal-100/80">{{ outletName }}</p>
      </div>
      <div class="relative ml-auto">
        <button class="flex items-center gap-2 rounded-lg bg-white px-4 py-2 text-sm font-bold text-slate-700 shadow-sm hover:bg-slate-50" @click="showFilter = !showFilter">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3c-4.5 0-8 3.5-8 8 0 3.5 2 6.5 5 7.7V21h6v-2.3c3-1.2 5-4.2 5-7.7 0-4.5-3.5-8-8-8zM9 21h6" /></svg>
          Filter
        </button>
        <div v-if="showFilter" class="absolute right-0 z-20 mt-2 w-48 rounded-xl bg-white p-3 text-slate-700 shadow-xl ring-1 ring-slate-200">
          <label class="flex cursor-pointer items-center gap-2 text-sm font-semibold">
            <input v-model="rushOnly" type="checkbox" class="h-4 w-4 accent-[#b18a5a]">
            Hanya pesanan RUSH
          </label>
        </div>
      </div>
    </div>

    <div v-if="error" class="mx-4 mb-3 rounded-xl bg-rose-100 p-4 text-sm font-semibold text-rose-700 md:mx-6">{{ error }}</div>
    <div v-if="loading" class="px-4 pb-4 text-sm text-slate-300 md:px-6">Memuat tiket...</div>

    <main v-else class="grid min-h-0 flex-1 grid-cols-1 gap-3 p-3 md:grid-cols-3 md:p-4">
      <section
        v-for="column in columns"
        :key="column.key"
        class="flex max-h-[75vh] min-h-0 flex-col overflow-hidden rounded-xl bg-slate-100 ring-1 ring-white/10 md:max-h-none"
      >
        <!-- Header kolom putih + total tiket status -->
        <header class="flex shrink-0 items-center justify-between border-b border-slate-300 bg-white px-4 py-3 text-slate-800">
          <h2 class="text-base font-black uppercase tracking-widest">
            {{ column.label }} ({{ column.tickets.length }})
          </h2>
        </header>

        <div class="min-h-0 flex-1 space-y-3 overflow-y-auto p-3">
          <article
            v-for="ticket in column.tickets"
            :key="ticket.id"
            class="flex flex-col overflow-hidden rounded-lg bg-white shadow-md ring-1 ring-slate-300"
          >
        <!-- Header: nomor order, stasiun, RUSH, info meja/tipe, timer -->
        <div class="px-4 py-3 text-white" :class="cardHeaderClass(ticket.status)">
          <div class="flex items-start justify-between gap-3">
            <p class="truncate text-3xl font-black leading-none tracking-tight">{{ orderNumber(ticket) }}</p>
            <div class="flex shrink-0 items-center gap-2">
              <span
                v-if="ticket.priority === 'RUSH'"
                class="rounded bg-rose-600 px-1.5 py-0.5 text-[10px] font-black"
              >RUSH</span>
              <span v-if="stationName(ticket)" class="text-sm font-bold">{{ stationName(ticket) }}</span>
              <button
                class="flex h-7 w-7 items-center justify-center rounded-full transition hover:brightness-110"
                :class="ticket.priority === 'RUSH' ? 'bg-rose-600' : 'bg-black/25'"
                :disabled="advancingIds.has(ticket.id)"
                title="Tandai RUSH / normal"
                @click="toggleRush(ticket)"
              >
                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 22a2.5 2.5 0 002.45-2h-4.9A2.5 2.5 0 0012 22zm7-6v-5c0-3.1-1.6-5.6-4.5-6.3V4a2.5 2.5 0 00-5 0v.7C6.6 5.4 5 7.9 5 11v5l-2 2v1h18v-1l-2-2z" /></svg>
              </button>
            </div>
          </div>
          <div class="mt-2 flex items-center justify-between gap-3">
            <p class="truncate text-sm font-semibold uppercase tracking-wide text-white/90">
              {{ orderMeta(ticket) || `Tiket ${ticket.id}` }}
            </p>
            <span
              class="shrink-0 rounded px-2 py-0.5 text-xl font-black tabular-nums"
              :class="timerBadgeClass(ticket.created_at)"
            >{{ elapsedText(ticket.created_at) }}</span>
          </div>
        </div>

        <!-- Daftar item -->
        <div class="divide-y divide-slate-300 bg-slate-50 px-4">
          <div v-for="(item, index) in ticket.items" :key="item.id || index" class="py-3">
            <div class="flex items-start justify-between gap-3">
              <p
                class="min-w-0 flex-1 text-lg font-extrabold leading-snug"
                :class="checkedItems.has(itemKey(ticket, item)) ? 'text-slate-300 line-through' : 'text-slate-900'"
              >
                {{ item.order_item?.quantity || item.quantity }} {{ item.order_item?.product?.name || item.name }}
              </p>
              <button
                class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded border-2 transition"
                :class="checkedItems.has(itemKey(ticket, item)) ? 'border-emerald-500 bg-emerald-500' : 'border-slate-400 bg-white hover:border-slate-500'"
                @click="toggleItem(ticket, item)"
              >
                <svg v-if="checkedItems.has(itemKey(ticket, item))" class="h-4 w-4 text-white" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
              </button>
            </div>

            <!-- Detail item: varian, modifier, catatan (rata tengah) -->
            <div class="text-center" :class="checkedItems.has(itemKey(ticket, item)) ? 'opacity-40 line-through' : ''">
              <!-- Varian (bila ada) -->
              <div v-if="item.order_item?.variant?.name || item.variant" class="mt-2">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Varian</p>
                <p class="text-sm font-semibold text-slate-600">{{ item.order_item?.variant?.name || item.variant }}</p>
              </div>

              <!-- Modifier / Topping -->
              <div v-if="itemModifiers(item).length" class="mt-2">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Modifiers</p>
                <p
                  v-for="(mod, mIdx) in itemModifiers(item)"
                  :key="mIdx"
                  class="text-sm font-semibold text-slate-600"
                >{{ typeof mod === 'object' ? mod.name : mod }}</p>
              </div>

              <!-- Catatan tambahan -->
              <div v-if="item.order_item?.notes || item.notes" class="mt-2">
                <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Catatan</p>
                <p class="break-words text-sm font-bold italic text-red-600">{{ item.order_item?.notes || item.notes }}</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Aksi: cetak + tombol status selebar kartu -->
        <div class="flex items-stretch border-t border-slate-300">
          <button
            class="flex w-12 shrink-0 items-center justify-center bg-slate-200 text-slate-600 hover:bg-slate-300"
            title="Cetak struk dapur"
            @click="printTicket"
          >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a2 2 0 01-2-2v-4a2 2 0 012-2h16a2 2 0 012 2v4a2 2 0 01-2 2h-2M6 14h12v7H6v-7z" /></svg>
          </button>
          <button
            v-if="ticket.status !== 'SERVED'"
            :disabled="advancingIds.has(ticket.id)"
            class="h-12 flex-1 text-sm font-black uppercase tracking-widest text-white transition hover:brightness-110 disabled:cursor-wait disabled:opacity-60"
            :class="ticket.status === 'PENDING' ? 'bg-[#8f6b42]' : 'bg-emerald-500'"
            @click="advance(ticket)"
          >{{ advancingIds.has(ticket.id) ? 'Memproses...' : ticketActionLabel(ticket) }}</button>
          <button
            v-else
            class="h-12 flex-1 cursor-default bg-emerald-100 text-sm font-black uppercase tracking-widest text-emerald-700"
          >✓ Selesai</button>
        </div>
          </article>

          <p v-if="!column.tickets.length" class="py-10 text-center text-sm font-semibold text-slate-400">
            Tidak ada tiket.
          </p>
        </div>
      </section>
    </main>
  </div>
</template>