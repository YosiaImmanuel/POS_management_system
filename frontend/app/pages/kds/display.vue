<script setup lang="ts">
/**
 * Layar display KDS (TV dapur) — READ-ONLY.
 *
 * Papan 3 kolom: PENDING / PREPARING / READY. Tiap kartu hanya berisi kode
 * tiket (#angka). Tanpa tombol aksi.
 * Akses cukup permission `fnb:operate_kds` (diatur aturan global `/kds`),
 * TIDAK memakai middleware 'kds-staff' agar manager/superadmin juga bisa memantau.
 *
 * Cakupan data mengikuti outlet aktif user yang login (current_outlet_id),
 * jadi satu layar = satu outlet. Untuk 2 outlet F&B, buka layar ini di tiap
 * TV dengan akun outlet masing-masing.
 */
interface Ticket {
  id: number
  status: string
  priority: string
  kitchen_station_id?: number
  kitchen_station?: { id: number; name: string } | null
  order?: { order_number?: string; order_type?: string; table_identifier?: string | null }
  created_at: string
  items: any[]
}

definePageMeta({ layout: 'display' })

useHead({
  link: [
    { rel: 'preconnect', href: 'https://fonts.googleapis.com' },
    { rel: 'preconnect', href: 'https://fonts.gstatic.com', crossorigin: '' },
    {
      rel: 'stylesheet',
      href: 'https://fonts.googleapis.com/css2?family=Montserrat:wght@500;600;700;800&display=swap',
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
let channels: string[] = []

// Tiga kolom tetap (selalu tampil walau kosong), sesuai urutan alur dapur.
// `tone` menentukan warna kolom (lihat CSS di bawah).
const columns = computed(() => [
  { status: 'PENDING', label: 'PENDING', tone: 'pending', tickets: tickets.value.filter((t) => t.status === 'PENDING') },
  { status: 'PREPARING', label: 'PREPARING', tone: 'preparing', tickets: tickets.value.filter((t) => t.status === 'PREPARING') },
  { status: 'READY', label: 'READY', tone: 'ready', tickets: tickets.value.filter((t) => t.status === 'READY') },
])

// API menyarangkan data pesanan di ticket.order; fallback ke properti lama.
// Tampil tanpa tanda '#', seperti pada desain referensi (mis. 206).
function orderNumber(ticket: Ticket) {
  const raw = ticket.order?.order_number ?? `Tiket #${ticket.id}`
  const tail = String(raw).split('-').pop() || String(raw)
  return tail.padStart(3, '0')
}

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
  for (const channelName of channels) unsubscribe(channelName)
})
</script>

<template>
  <div class="display-page h-screen overflow-hidden p-4">
    <div v-if="loading" class="flex h-full items-center justify-center text-lg text-teal-100/80">
      Memuat tiket...
    </div>

    <div v-else-if="error" class="flex h-full items-center justify-center text-lg text-rose-200">
      {{ error }}
    </div>

    <div v-else class="grid h-full gap-4" style="grid-template-columns: repeat(3, minmax(0, 1fr))">
      <section v-for="column in columns" :key="column.status" class="col" :class="`col--${column.tone}`">
        <header class="col__head">
          <h2>{{ column.label }}</h2>
        </header>

        <div class="col__body">
          <article v-for="ticket in column.tickets" :key="ticket.id" class="pill">
            {{ orderNumber(ticket) }}
          </article>
        </div>
      </section>
    </div>
  </div>
</template>

<style scoped>
/* Background halaman dibiarkan seperti semula. */
.display-page {
  font-family: 'Montserrat', ui-sans-serif, system-ui, sans-serif;
  background: linear-gradient(160deg, #0b5d63 0%, #064a50 100%);
}

/* ---------- Kolom (mengikuti referensi: header berwarna + badan terang) ---------- */
.col {
  /* Default = tone "orange / getting ready" */
  --head: #f04e0f;
  --body: #dcdcdc;
  --pill: #5f5f5f;

  display: flex;
  min-height: 0;
  flex-direction: column;
  overflow: hidden;
  border-radius: 0.75rem;
  background: var(--body);
  box-shadow: 0 8px 24px rgb(0 0 0 / 0.25);
}

/* Pending: oranye-merah, sama seperti "GETTING READY" */
.col--pending {
  --head: #f04e0f;
  --body: #dcdcdc;
  --pill: #5f5f5f;
}

/* Preparing: oranye lebih hangat, tetap satu keluarga dengan Pending */
.col--preparing {
  --head: #f58a0b;
  --body: #dcdcdc;
  --pill: #5f5f5f;
}

/* Ready: hijau + badan krem + pil hitam, sama seperti "ORDERS READY" */
.col--ready {
  --head: #3d8b12;
  --body: #e6e6c3;
  --pill: #1c1c1c;
}

.col__head {
  background: var(--head);
  padding: 1rem 1.25rem;
  text-align: center;
}
.col__head h2 {
  font-size: 1.5rem;
  font-weight: 700;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: #fff;
}

.col__body {
  display: grid;
  flex: 1;
  min-height: 0;
  align-content: start;
  gap: 0.75rem;
  overflow-y: auto;
  padding: 1.25rem;
  /* 3 kartu per baris, seperti gambar contoh */
  grid-template-columns: repeat(3, minmax(0, 1fr));
  scrollbar-width: none;
}
.col__body::-webkit-scrollbar {
  display: none;
}

/* ---------- Pil nomor pesanan ---------- */
.pill {
  display: flex;
  align-items: center;
  justify-content: center;
  /* Persegi panjang lebar (sekitar 1.8 : 1), sudut sedikit membulat */
  aspect-ratio: 11 / 6;
  border-radius: 0.5rem;
  background: var(--pill);
  border: 1px solid rgb(255 255 255 / 0.08);
  font-size: clamp(1.25rem, 2.2vw, 2.5rem);
  font-weight: 500;
  font-variant-numeric: tabular-nums;
  letter-spacing: 0.02em;
  color: #fff;
}
</style>