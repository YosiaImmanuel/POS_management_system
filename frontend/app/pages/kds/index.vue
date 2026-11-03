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
const { user, logout } = useAuth()
const stationNames = ref<Record<number, string>>({})
const tickets = ref<Ticket[]>([])
const loading = ref(true)
const error = ref('')
const now = ref(Date.now())
const advancingIds = ref<Set<number>>(new Set())
const checkedItems = ref<Set<string>>(new Set())
// Tiket yang dropdown-nya dibalik dari kondisi default (lihat isExpanded).
const toggledIds = ref<Set<number>>(new Set())
const rushOnly = ref(false)
const showFilter = ref(false)
const isFullscreen = ref(false)
const canFullscreen = ref(false)
let errorTimer: ReturnType<typeof setTimeout> | undefined
let timer: ReturnType<typeof setInterval> | undefined
let channels: string[] = []

const nextStatus: Record<string, string> = { PENDING: 'PREPARING', PREPARING: 'READY', READY: 'SERVED' }
const outletName = computed(() => user.value?.active_outlet?.name || 'Outlet')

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
// Backend me-load relasi `station`; `kitchen_station` dan peta stationNames jadi cadangan.
function stationName(ticket: Ticket) {
  return ticket.station?.name
    || ticket.kitchen_station?.name
    || (ticket.kitchen_station_id ? stationNames.value[ticket.kitchen_station_id] : '')
    || ''
}

// ---- Dropdown daftar produk ----
// Default: kolom Diproses terbuka (dapur perlu melihat produk), Menunggu dan Selesai tertutup.
function defaultExpanded(ticket: Ticket) { return ticket.status === 'PREPARING' }
function isExpanded(ticket: Ticket) { return defaultExpanded(ticket) !== toggledIds.value.has(ticket.id) }
function toggleExpanded(ticket: Ticket) {
  const next = new Set(toggledIds.value)
  if (next.has(ticket.id)) next.delete(ticket.id)
  else next.add(ticket.id)
  toggledIds.value = next
}

// ---- Filter & kolom status ----
const baseTickets = computed(() =>
  tickets.value.filter((ticket) => !rushOnly.value || ticket.priority === 'RUSH'),
)

// Papan KDS tiga kolom: Menunggu → Diproses → Selesai.
// READY dan SERVED digabung di Selesai agar perilaku lama tetap sama.
const columns = computed(() => [
  { key: 'PENDING', label: 'Menunggu', tickets: baseTickets.value.filter((t) => t.status === 'PENDING') },
  { key: 'PREPARING', label: 'Diproses', tickets: baseTickets.value.filter((t) => t.status === 'PREPARING') },
  { key: 'DONE', label: 'Selesai', tickets: baseTickets.value.filter((t) => t.status === 'READY' || t.status === 'SERVED') },
])

// ---- Summary produk di kolom Diproses ----
// Total per produk dari semua tiket yang sedang diproses (client-side, tanpa endpoint baru).
const summary = computed(() => {
  const totals = new Map<string, number>()
  for (const ticket of baseTickets.value) {
    if (ticket.status !== 'PREPARING') continue
    for (const item of ticket.items) {
      const name = item.order_item?.product?.name || item.name || 'Produk'
      const qty = Number(item.order_item?.quantity || item.quantity || 1)
      totals.set(name, (totals.get(name) || 0) + qty)
    }
  }
  return [...totals.entries()]
    .map(([name, total]) => ({ name, total }))
    .sort((a, b) => b.total - a.total || a.name.localeCompare(b.name))
})

// ---- Tampilan per status ----
function cardHeaderClass(status: string) {
  if (status === 'PENDING') return 'bg-[#e53935]'
  if (status === 'PREPARING') return 'bg-[#e8912d]'
  return 'bg-slate-500'
}
function isDone(ticket: Ticket) { return ticket.status === 'READY' || ticket.status === 'SERVED' }

// ---- Centang produk (client-side saja; hilang saat refresh) ----
function itemKey(ticket: Ticket, item: any) { return `${ticket.id}:${item.id}` }
// Kartu Selesai selalu tampil tercentang dan terkunci.
function isChecked(ticket: Ticket, item: any) { return isDone(ticket) || checkedItems.value.has(itemKey(ticket, item)) }
// Centang hanya bisa dilakukan di kolom Diproses.
function canCheck(ticket: Ticket) { return ticket.status === 'PREPARING' }
function toggleItem(ticket: Ticket, item: any) {
  if (!canCheck(ticket)) return
  const key = itemKey(ticket, item)
  const next = new Set(checkedItems.value)
  if (next.has(key)) next.delete(key)
  else next.add(key)
  checkedItems.value = next
}
function allChecked(ticket: Ticket) {
  return ticket.items.every((item) => checkedItems.value.has(itemKey(ticket, item)))
}
function checkAll(ticket: Ticket) {
  if (!canCheck(ticket)) return
  const next = new Set(checkedItems.value)
  for (const item of ticket.items) next.add(itemKey(ticket, item))
  checkedItems.value = next
}

// ---- Tombol aksi per status ----
function ticketActionLabel(ticket: Ticket) {
  if (ticket.status === 'PENDING') return 'Start'
  if (ticket.status === 'PREPARING') return allChecked(ticket) ? 'SELESAI' : 'SELESAI SEMUA'
  return 'Sajikan'
}
function actionButtonClass(ticket: Ticket) {
  return ticket.status === 'PENDING' ? 'bg-[#e8912d] hover:bg-[#d4821f]' : 'bg-emerald-600 hover:bg-emerald-700'
}
// Diproses: SELESAI SEMUA mencentang semua produk dulu, SELESAI baru mengubah status.
function onAction(ticket: Ticket) {
  if (ticket.status === 'PREPARING' && !allChecked(ticket)) {
    checkAll(ticket)
    return
  }
  advance(ticket)
}

function showError(message: string) {
  error.value = message
  if (errorTimer) clearTimeout(errorTimer)
  errorTimer = setTimeout(() => { error.value = '' }, 5000)
}

// Timer tampilan kartu: mm:ss (atau j:mm:ss bila sudah lewat 1 jam).
function elapsedText(date: string) {
  const total = Math.max(0, Math.floor((now.value - new Date(date).getTime()) / 1000))
  const h = Math.floor(total / 3600)
  const m = Math.floor((total % 3600) / 60)
  const s = total % 60
  const pad = (n: number) => String(n).padStart(2, '0')
  return h > 0 ? `${h}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`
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
  <div class="flex min-h-screen flex-col bg-black text-slate-900 lg:h-screen lg:min-h-0">
    <!-- Topbar kontrol: fullscreen + logout. Disembunyikan saat layar penuh. -->
    <div v-if="!isFullscreen" class="flex shrink-0 items-center justify-end bg-white px-4 py-2 shadow-sm">
      <div class="flex items-center justify-end gap-1.5">
        <button
          v-if="canFullscreen"
          type="button"
          class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600"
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
          class="flex h-9 w-9 items-center justify-center rounded-lg text-slate-500 transition hover:bg-rose-50 hover:text-rose-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500"
          title="Logout"
          aria-label="Logout"
          @click="handleLogout"
        >
          <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12H3m0 0 4-4m-4 4 4 4M10 4h9a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-9" />
          </svg>
        </button>
      </div>
    </div>

    <!-- Header teal -->
    <div class="flex shrink-0 flex-wrap items-center gap-3 bg-[#0b5d63] px-4 py-4 text-white md:px-6">
      <div>
        <p class="text-lg font-extrabold leading-tight">Kitchen Display</p>
        <p class="text-[11px] font-semibold text-teal-100/80">{{ outletName }}</p>
      </div>
      <div class="relative ml-auto">
        <button class="flex items-center gap-2 rounded-lg bg-white px-3.5 py-1.5 text-xs font-bold text-slate-700 shadow-sm hover:bg-slate-50" @click="showFilter = !showFilter">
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
    <div v-if="loading" class="px-4 pb-4 text-xs text-slate-300 md:px-6">Memuat tiket...</div>

    <main v-else class="grid min-h-0 flex-1 grid-cols-1 gap-3 p-3 md:grid-cols-[1fr_3fr_1fr] md:p-4">
      <section
        v-for="column in columns"
        :key="column.key"
        class="flex max-h-[75vh] min-h-0 flex-col overflow-hidden rounded-xl bg-white ring-1 ring-white/10 md:max-h-none"
      >
        <!-- Header kolom putih + total tiket status -->
        <header class="flex shrink-0 items-center justify-between px-3 pb-2 pt-3 text-slate-800">
          <h2 class="text-lg font-bold">
            {{ column.label }} ({{ column.tickets.length }})
          </h2>
        </header>

        <!-- Diproses (layar xl): 3 kolom sama lebar = Summary + 2 kartu tiket -->
        <div
          class="flex min-h-0 flex-1"
          :class="column.key === 'PREPARING' ? 'xl:grid xl:grid-cols-3 xl:grid-rows-1 xl:gap-3 xl:px-3 xl:pb-3 xl:pt-0' : ''"
        >
        <!-- Summary: total semua produk yang sedang diproses -->
        <aside
          v-if="column.key === 'PREPARING'"
          class="mb-3 ml-3 min-h-0 w-44 shrink-0 overflow-y-auto rounded-lg bg-emerald-50 p-3 ring-1 ring-emerald-100 xl:m-0 xl:w-auto"
        >
          <h3 class="mb-2 text-base font-extrabold text-emerald-700">Summary</h3>
          <ul v-if="summary.length" class="divide-y divide-emerald-100">
            <li v-for="row in summary" :key="row.name" class="flex items-start justify-between gap-2 py-2">
              <span class="min-w-0 break-words text-xs font-medium leading-snug text-slate-700">{{ row.name }}</span>
              <span class="shrink-0 text-xs font-extrabold tabular-nums text-emerald-700">{{ row.total }}x</span>
            </li>
          </ul>
          <p v-else class="text-xs font-semibold text-slate-400">Belum ada produk.</p>
        </aside>

        <div
          class="min-h-0 min-w-0 flex-1 overflow-y-auto px-3 pb-3 pt-0"
          :class="column.key === 'PREPARING' ? 'grid grid-cols-1 content-start items-start gap-3 xl:col-span-2 xl:grid-cols-2 xl:p-0' : 'space-y-3'"
        >
          <!-- Satu template kartu untuk ketiga kolom; beda hanya warna, centang, dan tombol aksi. -->
          <article
            v-for="ticket in column.tickets"
            :key="ticket.id"
            class="flex flex-col overflow-hidden rounded-lg bg-white shadow-md ring-1 ring-slate-300"
          >
            <!-- Header (grid 3 kolom x 2 baris):
                 baris 1: nomor order | timer (tengah) | RUSH + jam masuk
                 baris 2: meja/stasiun | dropdown (tengah, di bawah timer) | cetak, RUSH, jumlah item -->
            <div
              class="grid grid-cols-[1fr_auto_1fr] items-center gap-x-2 gap-y-1.5 px-3 py-2.5 text-white"
              :class="cardHeaderClass(ticket.status)"
            >
              <p class="min-w-0 truncate text-xl font-extrabold leading-none tracking-tight">{{ orderNumber(ticket) }}</p>

              <!-- Timer berjalan hanya untuk tiket yang sedang diproses -->
              <div class="flex justify-center">
                <span
                  v-if="ticket.status === 'PREPARING'"
                  class="text-base font-extrabold tabular-nums"
                >{{ elapsedText(ticket.created_at) }}</span>
              </div>

              <div class="flex items-center justify-end gap-2">
                <span
                  v-if="ticket.priority === 'RUSH'"
                  class="rounded bg-white px-1.5 py-0.5 text-[10px] font-black leading-none text-[#e53935]"
                >RUSH</span>
              </div>

              <p class="min-w-0 truncate text-xs font-bold text-white/90">
                {{ tableLabel(ticket) || stationName(ticket) }}
              </p>

              <!-- Tombol dropdown, tepat di bawah timer -->
              <div class="flex justify-center">
                <button
                  type="button"
                  class="flex h-6 w-6 items-center justify-center transition hover:opacity-70"
                  :aria-expanded="isExpanded(ticket)"
                  :aria-label="isExpanded(ticket) ? 'Tutup daftar produk' : 'Buka daftar produk'"
                  @click="toggleExpanded(ticket)"
                >
                  <svg
                    class="h-4 w-4 transition-transform"
                    :class="isExpanded(ticket) ? 'rotate-180' : ''"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2.5"
                    viewBox="0 0 24 24"
                  >
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
                  </svg>
                </button>
              </div>

              <div class="flex items-center justify-end gap-2">
                <button
                  class="flex h-6 w-6 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                  title="Cetak struk dapur"
                  @click="printTicket"
                >
                  <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a2 2 0 01-2-2v-4a2 2 0 012-2h16a2 2 0 012 2v4a2 2 0 01-2 2h-2M6 14h12v7H6v-7z" /></svg>
                </button>
                <button
                  class="flex h-6 w-6 items-center justify-center rounded-full transition"
                  :class="ticket.priority === 'RUSH' ? 'bg-white text-[#e53935]' : 'bg-white/15 text-white hover:bg-white/25'"
                  :disabled="advancingIds.has(ticket.id)"
                  title="Tandai RUSH / normal"
                  @click="toggleRush(ticket)"
                >
                  <svg class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 22a2.5 2.5 0 002.45-2h-4.9A2.5 2.5 0 0012 22zm7-6v-5c0-3.1-1.6-5.6-4.5-6.3V4a2.5 2.5 0 00-5 0v.7C6.6 5.4 5 7.9 5 11v5l-2 2v1h18v-1l-2-2z" /></svg>
                </button>
              </div>
            </div>

            <!-- Bar abu-abu: tipe order -->
            <div class="bg-[#d9d9d9] px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-slate-700">
              {{ orderTypeLabel(ticket.order?.order_type) }}
            </div>

            <!-- Daftar produk (dropdown) -->
            <div v-if="isExpanded(ticket)" class="px-3 py-1">
              <div v-for="(item, index) in ticket.items" :key="item.id || index" class="py-2">
                <div class="flex items-center justify-between gap-3">
                  <p
                    class="min-w-0 flex-1 text-sm font-normal leading-snug"
                    :class="isChecked(ticket, item) ? 'text-slate-300 line-through' : 'text-slate-900'"
                  >
                    <span class="inline-block w-7 font-bold">{{ item.order_item?.quantity || item.quantity }}x</span>{{ item.order_item?.product?.name || item.name }}
                  </p>
                  <button
                    class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border-2 transition"
                    :class="[
                      isChecked(ticket, item)
                        ? 'border-emerald-500 bg-emerald-500 text-white'
                        : 'border-amber-400 text-amber-500',
                      canCheck(ticket) && !isChecked(ticket, item) ? 'hover:bg-amber-50' : '',
                      !canCheck(ticket) ? 'cursor-default' : '',
                      ticket.status === 'PENDING' ? 'opacity-40' : '',
                    ]"
                    :disabled="!canCheck(ticket)"
                    :aria-label="isChecked(ticket, item) ? 'Batalkan item' : 'Tandai item selesai'"
                    @click="toggleItem(ticket, item)"
                  >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                  </button>
                </div>

                <!-- Varian dan modifier tanpa label, tepat di bawah produknya -->
                <p v-if="item.order_item?.variant?.name || item.variant" class="mt-1 pl-7 text-xs font-semibold text-slate-500">
                  {{ item.order_item?.variant?.name || item.variant }}
                </p>
                <p v-for="(mod, mIdx) in itemModifiers(item)" :key="mIdx" class="mt-1 pl-7 text-xs font-semibold text-slate-500">
                  {{ typeof mod === 'object' ? mod.name : mod }}
                </p>

                <!-- Catatan -->
                <p v-if="item.order_item?.notes || item.notes" class="mt-1.5 break-words pl-7 text-[11px] leading-snug text-slate-500">
                  <span class="font-bold">Note:</span> {{ item.order_item?.notes || item.notes }}
                </p>
              </div>
            </div>

            <!-- Aksi: cetak + tombol status selebar kartu -->
            <div class="mt-auto flex items-stretch border-t border-slate-300">
              <button
                v-if="ticket.status !== 'SERVED'"
                :disabled="advancingIds.has(ticket.id)"
                class="flex h-10 flex-1 items-center justify-center gap-2 text-xs font-extrabold uppercase tracking-wider text-white transition disabled:cursor-wait disabled:opacity-60"
                :class="actionButtonClass(ticket)"
                @click="onAction(ticket)"
              >
                {{ advancingIds.has(ticket.id) ? 'Memproses...' : ticketActionLabel(ticket) }}
                <svg v-if="ticket.status === 'PREPARING' && !advancingIds.has(ticket.id)" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 12l4 4L16 6M11 12l4 4L23 6" /></svg>
              </button>
              <button
                v-else
                class="h-10 flex-1 cursor-default bg-emerald-100 text-xs font-extrabold uppercase tracking-wider text-emerald-700"
              >✓ Selesai</button>
            </div>
          </article>

          <p v-if="!column.tickets.length" class="col-span-full py-10 text-center text-xs font-semibold text-slate-400">
            Tidak ada tiket.
          </p>
        </div>
        </div>
      </section>
    </main>
  </div>
</template>