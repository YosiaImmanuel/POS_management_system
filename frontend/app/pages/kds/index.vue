<script setup lang="ts">
interface Ticket {
  id: number
  status: string
  priority: string
  kitchen_station_id?: number
  kitchen_station?: { id: number; name: string } | null
  station?: { id: number; name: string } | null
  order?: { order_number?: string; order_type?: string; table_identifier?: string | null }
  created_at: string
  items: any[]
}

// Tanpa layout default: halaman KDS tampil penuh tanpa sidebar.
definePageMeta({ middleware: 'kds-staff', layout: false })

const { $api } = useNuxtApp()
const { subscribe, unsubscribe } = useRealtime()
const { logout } = useAuth()
const stationNames = ref<Record<number, string>>({})
const tickets = ref<Ticket[]>([])
const loading = ref(true)
const error = ref('')
const now = ref(Date.now())
const advancingIds = ref<Set<number>>(new Set())
const rushOnly = ref(false)
const isFullscreen = ref(false)
const canFullscreen = ref(false)
const activeView = ref<'all' | 'PENDING' | 'PREPARING' | 'DONE'>('all')
let errorTimer: ReturnType<typeof setTimeout> | undefined
let timer: ReturnType<typeof setInterval> | undefined
let channels: string[] = []

const nextStatus: Record<string, string> = { PENDING: 'PREPARING', PREPARING: 'READY', READY: 'SERVED' }

const pad2 = (n: number) => String(n).padStart(2, '0')

function syncFullscreen() {
  isFullscreen.value = Boolean(document.fullscreenElement)
}

async function toggleFullscreen() {
  try {
    if (document.fullscreenElement) {
      await document.exitFullscreen()
    } else {
      await document.documentElement.requestFullscreen()
    }
  } catch {
    // Browser menolak fullscreen (mis. bukan dari gesture user) — abaikan.
  }
}

async function handleLogout() {
  if (!confirm('Keluar dari akun ini?')) return
  await logout()
}

// API menyarangkan data pesanan di ticket.order; fallback ke properti lama.
function orderNumber(ticket: Ticket) {
  const raw = ticket.order?.order_number ?? `Tiket #${ticket.id}`
  const tail = String(raw).split('-').pop() || String(raw)
  return `#${tail.padStart(4, '0')}`
}
function tableLabel(ticket: Ticket) { return ticket.order?.table_identifier ? `Meja ${ticket.order.table_identifier}` : '' }
function orderTypeLabel(type?: string) {
  if (type === 'DINE_IN') return 'Dine In'
  if (type === 'TAKE_AWAY') return 'Takeaway'
  if (type === 'DELIVERY') return 'Delivery'
  return type || 'POS'
}

// ---- Filter status ----
const baseTickets = computed(() =>
  tickets.value.filter((ticket) => !rushOnly.value || ticket.priority === 'RUSH'),
)

const isDone = (ticket: Ticket) => ticket.status === 'READY' || ticket.status === 'SERVED'

const views = computed(() => [
  { key: 'all' as const, label: 'Semua', count: baseTickets.value.length },
  { key: 'PENDING' as const, label: 'Menunggu', count: baseTickets.value.filter((t) => t.status === 'PENDING').length },
  { key: 'PREPARING' as const, label: 'Diproses', count: baseTickets.value.filter((t) => t.status === 'PREPARING').length },
  { key: 'DONE' as const, label: 'Selesai', count: baseTickets.value.filter(isDone).length },
])

const visibleTickets = computed(() => {
  if (activeView.value === 'PENDING') return baseTickets.value.filter((t) => t.status === 'PENDING')
  if (activeView.value === 'PREPARING') return baseTickets.value.filter((t) => t.status === 'PREPARING')
  if (activeView.value === 'DONE') return baseTickets.value.filter(isDone)
  return baseTickets.value
})

// ---- Pagination kartu (footer) ----
const page = ref(1)
const pageSize = 8
const totalPages = computed(() => Math.max(1, Math.ceil(visibleTickets.value.length / pageSize)))
const pagedTickets = computed(() => {
  const start = (page.value - 1) * pageSize
  return visibleTickets.value.slice(start, start + pageSize)
})

watch([activeView, rushOnly], () => { page.value = 1 })
watch(totalPages, (total) => {
  if (page.value > total) page.value = total
})

// ---- Warna header kartu per status ----
function cardHeaderClass(status: string) {
  if (status === 'PENDING') return 'bg-[#d96b6b]'
  if (status === 'PREPARING') return 'bg-[#e6a33c]'
  return 'bg-[#8cbf8c]'
}

// ---- Tombol aksi per status ----
function actionLabel(ticket: Ticket) {
  if (ticket.status === 'PENDING') return 'Mulai'
  if (ticket.status === 'PREPARING') return 'Tandai Selesai'
  return 'Sajikan'
}
function actionButtonClass(ticket: Ticket) {
  if (ticket.status === 'PENDING') return 'border border-slate-300 bg-white text-slate-800 hover:bg-slate-50'
  if (ticket.status === 'PREPARING') return 'bg-slate-900 text-white hover:bg-slate-800'
  return 'bg-emerald-600 text-white hover:bg-emerald-700'
}

function showError(message: string) {
  error.value = message
  if (errorTimer) clearTimeout(errorTimer)
  errorTimer = setTimeout(() => { error.value = '' }, 5000)
}

// Jam masuk tiket (HH:MM).
function clockText(date: string) {
  const d = new Date(date)
  return `${pad2(d.getHours())}:${pad2(d.getMinutes())}`
}

// Timer tampilan kartu: mm:ss (atau j:mm:ss bila sudah lewat 1 jam).
function elapsedText(date: string) {
  const total = Math.max(0, Math.floor((now.value - new Date(date).getTime()) / 1000))
  const h = Math.floor(total / 3600)
  const m = Math.floor((total % 3600) / 60)
  const s = total % 60
  return h > 0 ? `${h}:${pad2(m)}:${pad2(s)}` : `${pad2(m)}:${pad2(s)}`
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
  canFullscreen.value = Boolean(document.documentElement.requestFullscreen)
  document.addEventListener('fullscreenchange', syncFullscreen)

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
  document.removeEventListener('fullscreenchange', syncFullscreen)
  if (timer) clearInterval(timer)
  for (const channelName of channels) unsubscribe(channelName)
})
</script>

<template>
  <div class="flex min-h-screen flex-col bg-[#f3f3f3] text-slate-900 lg:h-screen lg:min-h-0">
    <!-- Header: filter status di tengah + kontrol layar di kanan -->
    <header class="relative flex flex-wrap items-center justify-center gap-2 border-b border-slate-200 bg-white px-4 py-3 md:px-6">
      <div class="flex flex-wrap items-center justify-center gap-1">
        <button
          v-for="view in views"
          :key="view.key"
          type="button"
          class="relative px-3 py-2 text-sm font-semibold uppercase tracking-wide transition focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600"
          :class="activeView === view.key ? 'text-slate-900' : 'text-slate-500 hover:text-slate-800'"
          @click="activeView = view.key"
        >
          <span v-if="activeView === view.key" class="absolute inset-x-0 -top-3 h-[3px] bg-slate-900"></span>
          {{ view.label }}
          <span class="ml-1.5 inline-flex min-w-[1.25rem] items-center justify-center rounded-sm bg-slate-200 px-1.5 py-0.5 text-xs font-semibold tabular-nums text-slate-600">
            {{ view.count }}
          </span>
        </button>
      </div>

      <div class="flex w-full items-center justify-center gap-1.5 sm:absolute sm:right-4 sm:w-auto sm:justify-end md:right-6">
        <button
          type="button"
          class="flex h-9 items-center gap-1.5 rounded-md border px-3 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500"
          :class="rushOnly ? 'border-rose-200 bg-rose-50 text-rose-600' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50'"
          :aria-pressed="rushOnly"
          @click="rushOnly = !rushOnly"
        >
          <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M12 22a2.5 2.5 0 002.45-2h-4.9A2.5 2.5 0 0012 22zm7-6v-5c0-3.1-1.6-5.6-4.5-6.3V4a2.5 2.5 0 00-5 0v.7C6.6 5.4 5 7.9 5 11v5l-2 2v1h18v-1l-2-2z" /></svg>
          RUSH
        </button>

        <button
          v-if="canFullscreen"
          type="button"
          class="flex h-9 w-9 items-center justify-center rounded-md text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600"
          :title="isFullscreen ? 'Keluar layar penuh' : 'Layar penuh'"
          :aria-label="isFullscreen ? 'Keluar layar penuh' : 'Layar penuh'"
          @click="toggleFullscreen"
        >
          <svg v-if="!isFullscreen" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5" />
          </svg>
          <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5" />
          </svg>
        </button>

        <button
          type="button"
          class="flex h-9 w-9 items-center justify-center rounded-md text-slate-500 transition hover:bg-rose-50 hover:text-rose-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500"
          title="Logout"
          aria-label="Logout"
          @click="handleLogout"
        >
          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12H3m0 0 4-4m-4 4 4 4M10 4h9a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-9" />
          </svg>
        </button>
      </div>
    </header>

    <div v-if="error" class="mx-4 mt-3 rounded-xl bg-rose-100 p-4 text-sm font-semibold text-rose-700 md:mx-6">{{ error }}</div>
    <div v-if="loading" class="px-4 py-4 text-xs font-medium text-slate-500 md:px-6">Memuat tiket...</div>

    <main v-else class="min-h-0 flex-1 overflow-y-auto p-3 md:p-4">
      <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4">
        <article
          v-for="ticket in pagedTickets"
          :key="ticket.id"
          class="flex flex-col bg-[#e8e8e8]"
        >
          <!-- Header kartu berwarna sesuai status: nomor order, jam, aksi -->
          <div class="flex items-start justify-between gap-2 px-4 py-3 text-white" :class="cardHeaderClass(ticket.status)">
            <div class="min-w-0">
              <p class="truncate text-lg font-semibold leading-tight">Order {{ orderNumber(ticket) }}</p>
              <p class="mt-0.5 text-sm font-medium text-white/90">
                {{ clockText(ticket.created_at) }}
                <span v-if="ticket.priority === 'RUSH'" class="ml-2 rounded bg-white/25 px-1.5 py-0.5 text-[10px] font-bold">RUSH</span>
              </p>
            </div>

            <div class="flex shrink-0 items-center gap-1.5">
              <button
                type="button"
                class="flex h-8 w-8 items-center justify-center text-white/90 transition hover:text-white"
                title="Cetak struk dapur"
                @click="printTicket"
              >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a2 2 0 01-2-2v-4a2 2 0 012-2h16a2 2 0 012 2v4a2 2 0 01-2 2h-2M6 14h12v7H6v-7z" /></svg>
              </button>
              <button
                type="button"
                class="flex h-8 w-8 items-center justify-center transition"
                :class="ticket.priority === 'RUSH' ? 'text-white' : 'text-white/80 hover:text-white'"
                :disabled="advancingIds.has(ticket.id)"
                title="Tandai RUSH / normal"
                @click="toggleRush(ticket)"
              >
                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 22a2.5 2.5 0 002.45-2h-4.9A2.5 2.5 0 0012 22zm7-6v-5c0-3.1-1.6-5.6-4.5-6.3V4a2.5 2.5 0 00-5 0v.7C6.6 5.4 5 7.9 5 11v5l-2 2v1h18v-1l-2-2z" /></svg>
              </button>
            </div>
          </div>

          <!-- Strip info: meja di kiri, tipe order di kanan -->
          <div class="flex items-center justify-between gap-2 bg-[#dcdcdc] px-4 py-2 text-sm text-slate-700">
            <span class="truncate font-medium">{{ tableLabel(ticket) || 'Tanpa meja' }}</span>
            <span class="shrink-0 font-medium">{{ orderTypeLabel(ticket.order?.order_type) }}</span>
          </div>

          <!-- Daftar produk -->
          <div class="flex-1 divide-y divide-slate-300/70">
            <div v-for="(item, index) in ticket.items" :key="item.id || index" class="flex gap-3 px-4 py-2.5">
              <span class="w-5 shrink-0 text-base font-semibold tabular-nums text-slate-900">{{ item.order_item?.quantity || item.quantity }}</span>
              <div class="min-w-0">
                <p class="text-base leading-snug text-slate-900">{{ item.order_item?.product?.name || item.name }}</p>

                <!-- Varian dan modifier -->
                <p v-if="item.order_item?.variant?.name || item.variant" class="text-sm text-slate-500">
                  {{ item.order_item?.variant?.name || item.variant }}
                </p>
                <p v-for="(mod, mIdx) in itemModifiers(item)" :key="mIdx" class="text-sm text-slate-500">
                  {{ typeof mod === 'object' ? mod.name : mod }}
                </p>

                <!-- Catatan -->
                <p v-if="item.order_item?.notes || item.notes" class="text-sm text-slate-500">
                  Notes: {{ item.order_item?.notes || item.notes }}
                </p>
              </div>
            </div>

            <p v-if="!ticket.items.length" class="px-4 py-3 text-sm text-slate-500">Tidak ada item.</p>
          </div>

          <!-- Footer: timer + aksi -->
          <div class="px-4 pb-4 pt-3">
            <p class="mb-3 text-center text-sm font-medium text-slate-800">
              Preparation time: <span class="tabular-nums text-rose-600">{{ elapsedText(ticket.created_at) }}</span>
            </p>

            <button
              v-if="ticket.status !== 'SERVED'"
              type="button"
              :disabled="advancingIds.has(ticket.id)"
              class="h-11 w-full rounded-md text-base font-semibold transition disabled:cursor-wait disabled:opacity-60"
              :class="actionButtonClass(ticket)"
              @click="advance(ticket)"
            >
              {{ advancingIds.has(ticket.id) ? 'Memproses...' : actionLabel(ticket) }}
            </button>
            <button
              v-else
              type="button"
              disabled
              class="h-11 w-full cursor-default rounded-md bg-slate-200 text-base font-semibold text-slate-400"
            >
              Selesai
            </button>
          </div>
        </article>
      </div>

      <p v-if="!visibleTickets.length" class="py-16 text-center text-sm font-medium text-slate-500">
        Tidak ada tiket pada filter ini.
      </p>
    </main>

    <!-- Footer: navigasi halaman kartu -->
    <footer class="flex shrink-0 items-center justify-end gap-2 border-t border-slate-200 bg-white px-4 py-2.5 md:px-6">
      <button
        type="button"
        class="flex h-8 w-8 items-center justify-center rounded-md border border-slate-300 bg-white text-slate-600 transition hover:bg-slate-50 disabled:cursor-default disabled:opacity-40"
        :disabled="page <= 1"
        aria-label="Halaman sebelumnya"
        @click="page--"
      >
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 15l6-6 6 6" />
        </svg>
      </button>
      <span class="text-sm font-medium text-slate-700">Page {{ page }} of {{ totalPages }}</span>
      <button
        type="button"
        class="flex h-8 w-8 items-center justify-center rounded-md border border-slate-300 bg-white text-slate-600 transition hover:bg-slate-50 disabled:cursor-default disabled:opacity-40"
        :disabled="page >= totalPages"
        aria-label="Halaman berikutnya"
        @click="page++"
      >
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
        </svg>
      </button>
    </footer>
  </div>
</template>
