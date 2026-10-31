<script setup lang="ts">
/**
 * Layar display KDS (TV dapur) — READ-ONLY, papan antrian 3 kolom.
 *
 * Menunggu (biru) → Diproses (merah) → Selesai (hijau).
 * Kartu hanya berisi nomor antrian; kolom Selesai menambah jenis order.
 * Delivery tidak ditampilkan di sini (tetap masuk KDS dapur).
 *
 * Akses cukup permission `fnb:operate_kds` (diatur aturan global `/kds`),
 * TIDAK memakai middleware 'kds-staff' agar manager/superadmin juga bisa memantau.
 * [OOS-001] Role KDS_DISPLAY (read-only, tanpa PIN) diatur di auth.global.ts —
 * lihat docs/OUT_OF_SCOPE.md.
 * Cakupan data mengikuti outlet aktif user yang login (current_outlet_id).
 */
interface Ticket {
  id: number
  order_id?: number
  status: string
  priority: string
  kitchen_station_id?: number
  kitchen_station?: { id: number; name: string } | null
  order?: { order_number?: string; order_type?: string; table_identifier?: string | null }
  created_at: string
  completed_at?: string | null
  items: any[]
}

type QueueStatus = 'MENUNGGU' | 'DIPROSES' | 'SELESAI'

interface QueueOrder {
  orderId: number
  number: string
  orderType: string
  tableIdentifier: string
  status: QueueStatus
  createdAt: string
  completedAt: string | null
}

definePageMeta({ layout: 'display' })

useHead({
  link: [
    { rel: 'preconnect', href: 'https://fonts.googleapis.com' },
    { rel: 'preconnect', href: 'https://fonts.gstatic.com', crossorigin: '' },
    {
      rel: 'stylesheet',
      href: 'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap',
    },
  ],
})

const { $api } = useNuxtApp()
const { subscribe, unsubscribe } = useRealtime()

const stationNames = ref<Record<number, string>>({})
const tickets = ref<Ticket[]>([])
const loading = ref(true)
const error = ref('')

let refreshTimer: ReturnType<typeof setInterval> | undefined
let clockTimer: ReturnType<typeof setInterval> | undefined
let channels: string[] = []

// Jam di header, format: "Sun, 5 Jul 2026 - 19:54:01"
const now = ref(new Date())
const DAYS = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']
const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
const clockText = computed(() => {
  const d = now.value
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${DAYS[d.getDay()]}, ${d.getDate()} ${MONTHS[d.getMonth()]} ${d.getFullYear()} - ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`
})

// Nomor antrian = urutan terakhir nomor order, tanpa nol depan (mis. 0006 → 6).
function queueNumber(order: any) {
  const raw = String(order?.order_number ?? '')
  const tail = raw.split('-').pop() ?? ''
  const parsed = Number(tail)
  if (tail && Number.isFinite(parsed) && parsed > 0) return String(parsed)
  return tail || '—'
}

function orderTypeLabel(type: string) {
  if (type === 'DINE_IN') return 'Dine In'
  if (type === 'TAKE_AWAY') return 'Takeaway'
  return type
}

/**
 * Gabungkan tiket per order (satu order bisa punya >1 tiket: dapur + bar).
 * Status order:
 *  - semua PENDING          → Menunggu
 *  - semua READY/SERVED     → Selesai
 *  - selain itu (campuran)  → Diproses
 */
const queueOrders = computed<QueueOrder[]>(() => {
  const grouped = new Map<number, { order: any; tickets: Ticket[] }>()

  for (const ticket of tickets.value) {
    const order = ticket.order
    if (!order || order.order_type === 'DELIVERY') continue

    const key = ticket.order_id ?? ticket.id
    const entry = grouped.get(key)
    if (entry) entry.tickets.push(ticket)
    else grouped.set(key, { order, tickets: [ticket] })
  }

  const list: QueueOrder[] = []
  grouped.forEach((entry, orderId) => {
    const statuses = entry.tickets.map((t) => t.status)
    let status: QueueStatus
    if (statuses.every((s) => s === 'PENDING')) status = 'MENUNGGU'
    else if (statuses.every((s) => s === 'READY' || s === 'SERVED')) status = 'SELESAI'
    else status = 'DIPROSES'

    const completed = entry.tickets
      .map((t) => t.completed_at)
      .filter((v): v is string => Boolean(v))
      .sort()

    list.push({
      orderId,
      number: queueNumber(entry.order),
      orderType: entry.order.order_type ?? '',
      tableIdentifier: entry.order.table_identifier || '-',
      status,
      createdAt: entry.tickets[0]?.created_at ?? '',
      completedAt: completed.length ? completed[completed.length - 1] : null,
    })
  })

  return list
})

const columns = computed(() => {
  const oldestFirst = (a: QueueOrder, b: QueueOrder) => a.createdAt.localeCompare(b.createdAt)

  return [
    {
      key: 'MENUNGGU' as const,
      label: 'Menunggu',
      headerClass: 'bg-[#1e7cf2]',
      orders: queueOrders.value.filter((o) => o.status === 'MENUNGGU').sort(oldestFirst),
    },
    {
      key: 'DIPROSES' as const,
      label: 'Diproses',
      headerClass: 'bg-[#e53935]',
      orders: queueOrders.value.filter((o) => o.status === 'DIPROSES').sort(oldestFirst),
    },
    {
      key: 'SELESAI' as const,
      label: 'Selesai',
      headerClass: 'bg-[#2db860]',
      orders: queueOrders.value
        .filter((o) => o.status === 'SELESAI')
        .sort((a, b) => (b.completedAt ?? b.createdAt).localeCompare(a.completedAt ?? a.createdAt))
        .slice(0, 10),
    },
  ]
})

const processOrders = computed(() => columns.value[1]?.orders ?? [])

// Kartu Diproses mengecil otomatis saat antrian bertambah.
const processGridStyle = computed(() => {
  const count = processOrders.value.length
  let cols = 1
  if (count >= 3 && count <= 4) cols = 2
  else if (count >= 5) cols = 3

  const rows = Math.max(1, Math.ceil(count / cols))
  const scroll = count > 9

  return {
    gridTemplateColumns: `repeat(${cols}, minmax(0, 1fr))`,
    gridTemplateRows: scroll
      ? `repeat(${rows}, minmax(160px, 1fr))`
      : `repeat(${rows}, minmax(0, 1fr))`,
  }
})

const processNumberClass = computed(() => {
  const count = processOrders.value.length
  if (count <= 1) return 'text-[200px] leading-none'
  if (count === 2) return 'text-[150px] leading-none'
  if (count <= 4) return 'text-[110px] leading-none'
  if (count <= 9) return 'text-[80px] leading-none'
  return 'text-[60px] leading-none'
})

const processSubClass = computed(() => {
  const count = processOrders.value.length
  if (count <= 1) return 'text-2xl'
  if (count <= 4) return 'text-lg'
  return 'text-base'
})

async function loadTickets() {
  try {
    const response = await $api('/kds/tickets')
    tickets.value = response.data || []
    const map: Record<number, string> = {}
    for (const station of response.stations || []) map[station.id] = station.name
    stationNames.value = map
    error.value = ''
  } catch (err: any) {
    error.value = err?.data?.message || 'Tiket dapur tidak dapat dimuat.'
  } finally {
    loading.value = false
  }
}

onMounted(async () => {
  clockTimer = setInterval(() => {
    now.value = new Date()
  }, 1000)

  await loadTickets()

  // Fallback bila koneksi realtime terputus.
  refreshTimer = setInterval(loadTickets, 20_000)

  await nextTick()
  channels = Object.keys(stationNames.value).map((id) => `private-kds.${id}`)
  for (const channelName of channels) {
    const channel = subscribe(channelName)
    channel?.bind('App\\Events\\KdsTicketCreated', loadTickets)
    channel?.bind('App\\Events\\KdsTicketStatusChanged', loadTickets)
  }
})

onUnmounted(() => {
  if (refreshTimer) clearInterval(refreshTimer)
  if (clockTimer) clearInterval(clockTimer)
  for (const channelName of channels) unsubscribe(channelName)
})
</script>

<template>
  <div class="display-page flex h-screen flex-col overflow-hidden">
    <!-- Bar tanggal & jam -->
    <div class="bg-white py-2 text-center text-xl font-semibold tabular-nums text-slate-800 shadow-sm">
      {{ clockText }}
    </div>

    <div v-if="loading" class="flex flex-1 items-center justify-center text-lg text-teal-100/80">
      Memuat tiket...
    </div>

    <div v-else-if="error" class="flex flex-1 items-center justify-center text-lg text-rose-200">
      {{ error }}
    </div>

    <!-- Tiga kolom dengan lebar sama -->
    <div
      v-else
      class="grid min-h-0 flex-1 gap-3 p-3"
      style="grid-template-columns: repeat(3, minmax(0, 1fr))"
    >
      <section
        v-for="column in columns"
        :key="column.key"
        class="flex min-h-0 flex-col overflow-hidden rounded-lg bg-[#e8e8e8] shadow-md"
      >
        <!-- Header status -->
        <header
          class="px-4 py-6 text-center text-xl font-semibold tracking-wide text-white"
          :class="column.headerClass"
        >
          {{ column.label }}
        </header>

        <!-- Diproses (angka besar, penuh selebar kolom) -->
        <div
  v-if="column.key === 'DIPROSES'"
  class="grid min-h-0 flex-1 overflow-y-auto"
  :style="processGridStyle"
>
          <article
            v-for="order in column.orders"
            :key="order.orderId"
            class="flex min-h-0 flex-col items-center justify-center bg-[#e8e8e8]"
          >
            <span class="font-bold tabular-nums text-[#4a4a4a]" :class="processNumberClass">
              {{ order.number }}
            </span>
            <span class="mt-3 font-semibold uppercase text-slate-600" :class="processSubClass">
  {{ order.tableIdentifier }}
</span>
<span
  class="font-bold uppercase tracking-wider text-slate-600"
  :class="processSubClass"
>
  {{ orderTypeLabel(order.orderType) }}
</span>
          </article>
          <p
            v-if="!column.orders.length"
            class="col-span-full flex items-center justify-center bg-[#e8e8e8] text-4xl text-slate-400"
          >
            —
          </p>
        </div>

        <!-- Menunggu & Selesai: tanpa garis, jarak antar baris lebih lega -->
        <div v-else class="min-h-0 flex-1 space-y-8 overflow-y-auto px-8 py-8">
          <div
            v-for="order in column.orders"
            :key="order.orderId"
            class="flex items-center gap-6"
          >
            <span class="min-w-[5.5rem] text-6xl font-bold tabular-nums text-slate-700">
              {{ order.number }}
            </span>
            <div class="flex flex-col leading-tight">
              <span class="text-xl font-semibold uppercase text-slate-600">{{ order.tableIdentifier }}</span>
              <span class="text-base font-bold uppercase tracking-wider text-slate-600">
                {{ orderTypeLabel(order.orderType) }}
              </span>
            </div>
          </div>
          <p v-if="!column.orders.length" class="py-6 text-center text-sm text-slate-400">—</p>
        </div>
      </section>
    </div>
  </div>
</template>

<style scoped>
.display-page {
  font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
  background: linear-gradient(160deg, #0b5d63 0%, #064a50 100%);
}
</style>