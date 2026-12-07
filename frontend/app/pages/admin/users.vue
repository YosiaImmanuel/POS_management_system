<script setup lang="ts">
const { token, apiBase, can } = useAuth()

const users = ref<any[]>([])
const roles = ref<any[]>([])
const outlets = ref<any[]>([])
const brands = ref<any[]>([])
const regions = ref<any[]>([])
const loading = ref(true)
const saving = ref(false)

const showModal = ref(false)
const modalMode = ref<'create' | 'edit'>('create')
const editingId = ref<number | null>(null)

const isEdit = computed(() => modalMode.value === 'edit')

const emptyForm = () => ({
  name: '',
  username: '',
  email: '',
  phone: '',
  password: 'password123',
  pin: '',
  role_ids: [] as number[],
  outlet_ids: [] as number[],
  brand_ids: [] as number[],
  region_ids: [] as number[],
})

const form = ref(emptyForm())

// Satu user satu role: dropdown tunggal, tetap dikirim sebagai role_ids (array).
const selectedRoleId = computed({
  get: () => form.value.role_ids[0] ?? '',
  set: (value: any) => {
    form.value.role_ids = value === '' || value === null || value === undefined ? [] : [Number(value)]
  },
})

const selectedRoleName = computed(
  () => roles.value.find((r: any) => r.id === form.value.role_ids[0])?.name ?? '',
)

// Role yang pekerjaannya terikat ke satu outlet tertentu — wajib assign outlet.
const OUTLET_BOUND_ROLES = ['CASHIER', 'STORE_MANAGER', 'KITCHEN_STAFF', 'WAITER', 'KDS_DISPLAY']

// Brand scope hanya relevan untuk BRAND_MANAGER (PRD-04).
const showBrandScope = computed(() => selectedRoleName.value === 'BRAND_MANAGER')

// Region scope hanya relevan untuk AREA_MANAGER / Regional Manager (BR-HQ-12).
const showRegionScope = computed(() => selectedRoleName.value === 'AREA_MANAGER')

// Outlet scope hanya muncul untuk role yang terikat ke cabang tertentu.
const showOutletScope = computed(() => OUTLET_BOUND_ROLES.includes(selectedRoleName.value))

// Role org-wide: punya akses semua cabang secara otomatis, tidak perlu pilih outlet.
const isOrgWideRole = computed(
  () =>
    selectedRoleName.value !== '' &&
    !showOutletScope.value &&
    !showBrandScope.value &&
    !showRegionScope.value,
)

// Ketika user memilih role baru dari dropdown, reset scope lama agar tidak tertinggal.
const onRoleChange = () => {
  form.value.outlet_ids = []
  form.value.brand_ids = []
  form.value.region_ids = []
}

// Satu user satu outlet scope: dropdown tunggal, tetap dikirim sebagai outlet_ids (array).
const selectedOutletId = computed({
  get: () => form.value.outlet_ids[0] ?? '',
  set: (value: any) => {
    form.value.outlet_ids = value === '' || value === null || value === undefined ? [] : [Number(value)]
  },
})

const authHeader = () => ({ Authorization: `Bearer ${token.value}` })

// [OOS-001] PIN sekarang opsional untuk semua role lewat checkbox "Tambahkan PIN".
// editingHadPin dipakai untuk tahu apakah PIN lama ada (edit) dan perlu konfirmasi hapus.
const usePin = ref(false)
const editingHadPin = ref(false)

const fetchData = async () => {
  loading.value = true
  try {
    const [usersRes, rolesRes, outletsRes, brandsRes, regionsRes] = await Promise.all([
      $fetch<{ success: boolean; data: any }>(`${apiBase}/users`, { headers: authHeader() }),
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/roles`, { headers: authHeader() }),
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/outlets`, { headers: authHeader() }),
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/brands`, { headers: authHeader() }).catch(() => ({ success: false, data: [] as any[] })),
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/regions`, { headers: authHeader() }).catch(() => ({ success: false, data: [] as any[] })),
    ])
    users.value = usersRes.data.data || usersRes.data
    roles.value = rolesRes.data
    outlets.value = outletsRes.data
    brands.value = brandsRes.data || []
    regions.value = regionsRes.data || []
  } catch (err) {
    console.error(err)
  } finally {
    loading.value = false
  }
}

const openCreate = () => {
  modalMode.value = 'create'
  editingId.value = null
  form.value = emptyForm()
  usePin.value = false
  editingHadPin.value = false
  showModal.value = true
}

const openEdit = (userItem: any) => {
  modalMode.value = 'edit'
  editingId.value = userItem.id
  form.value = {
    name: userItem.name ?? '',
    username: userItem.username ?? '',
    email: userItem.email ?? '',
    phone: userItem.phone ?? '',
    password: '', // kosong = jangan ubah password
    pin: '',      // kosong = jangan ubah PIN
    role_ids: (userItem.roles || []).map((r: any) => r.id),
    outlet_ids: (userItem.outlets || []).map((o: any) => o.id),
    brand_ids: (userItem.brands || []).map((b: any) => b.id),
    region_ids: (userItem.regions || []).map((r: any) => r.id),
  }
  usePin.value = Boolean(userItem.has_pin)
  editingHadPin.value = Boolean(userItem.has_pin)
  showModal.value = true
}

const handleSubmit = async () => {
  if (form.value.role_ids.length === 0) {
    alert('Pilih minimal 1 role.')
    return
  }
  if (!isEdit.value && !form.value.password) {
    alert('Password wajib diisi untuk staf baru.')
    return
  }
  // [OOS-001] Checkbox PIN berlaku untuk semua role.
  if (usePin.value && !form.value.pin && (!isEdit.value || !editingHadPin.value)) {
    alert('PIN wajib diisi 6 digit.')
    return
  }
  if (usePin.value && form.value.pin && form.value.pin.length !== 6) {
    alert('PIN harus 6 digit.')
    return
  }
  if (showBrandScope.value && form.value.brand_ids.length === 0) {
    alert('Brand Manager wajib di-assign minimal 1 brand.')
    return
  }
  if (showRegionScope.value && form.value.region_ids.length === 0) {
    alert('Regional Manager wajib di-assign minimal 1 region.')
    return
  }
  // [SCOPE-001] Role terikat outlet wajib punya minimal 1 outlet yang di-assign.
  if (showOutletScope.value && form.value.outlet_ids.length === 0) {
    alert('Role ini wajib di-assign ke minimal 1 cabang/outlet.')
    return
  }
  // [OOS-001] Role KDS Display wajib punya outlet scope agar layar menampilkan outlet yang benar.
  const kdsDisplayRoleId = roles.value.find((r: any) => r.name === 'KDS_DISPLAY')?.id
  if (kdsDisplayRoleId && form.value.role_ids.includes(kdsDisplayRoleId) && form.value.outlet_ids.length === 0) {
    alert('Role KDS Display wajib di-assign minimal 1 outlet.')
    return
  }
  if (isEdit.value && editingHadPin.value && !usePin.value) {
    if (!confirm('PIN pengguna akan dihapus. Lanjutkan?')) return
  }

  saving.value = true
  try {
    const body: Record<string, any> = {
      name: form.value.name,
      email: form.value.email,
      username: form.value.username || null,
      phone: form.value.phone || null,
      role_ids: form.value.role_ids,
      outlet_ids: showOutletScope.value ? form.value.outlet_ids : [],
      brand_ids: showBrandScope.value ? form.value.brand_ids : [],
      region_ids: showRegionScope.value ? form.value.region_ids : [],
    }

    if (isEdit.value) {
      // Password hanya dikirim bila diisi (kosong = biarkan seperti semula).
      if (form.value.password) body.password = form.value.password
      // [OOS-001] Tidak dicentang = hapus PIN; kosong saat dicentang = pertahankan PIN lama.
      if (!usePin.value) body.pin = ''
      else if (form.value.pin) body.pin = form.value.pin
      await $fetch(`${apiBase}/users/${editingId.value}`, {
        method: 'PUT',
        headers: authHeader(),
        body,
      })
    } else {
      body.password = form.value.password
      body.pin = usePin.value ? form.value.pin : ''
      await $fetch(`${apiBase}/users`, {
        method: 'POST',
        headers: authHeader(),
        body,
      })
    }

    showModal.value = false
    await fetchData()
  } catch (err: any) {
    alert(err.data?.message || (isEdit.value ? 'Gagal memperbarui staf.' : 'Gagal menambahkan staf.'))
  } finally {
    saving.value = false
  }
}

const toggleStatus = async (userItem: any) => {
  const newStatus = userItem.status === 'ACTIVE' ? 'SUSPENDED' : 'ACTIVE'
  try {
    await $fetch(`${apiBase}/users/${userItem.id}/status`, {
      method: 'PATCH',
      headers: authHeader(),
      body: { status: newStatus },
    })
    userItem.status = newStatus
  } catch (err: any) {
    alert(err.data?.message || 'Gagal mengubah status.')
  }
}

// ===== Tabel: pencarian, filter, paginasi =====
const search = ref('')
const roleFilter = ref('ALL')
const statusFilter = ref('ALL')
const page = ref(1)
const perPage = 10

// Panel yang sedang terbuka: 'filter' atau id user (menu titik tiga).
const openPanel = ref<'filter' | number | null>(null)
const togglePanel = (panel: 'filter' | number) => {
  openPanel.value = openPanel.value === panel ? null : panel
}
const closePanels = () => {
  openPanel.value = null
}

const statusLabel = (status: string) => (status === 'ACTIVE' ? 'Aktif' : 'Nonaktif')

// PIN dipakai untuk login terminal POS dan otorisasi supervisor di kasir.
// KDS_DISPLAY read-only tanpa PIN (OOS-001); role kantor login lewat web.
const PIN_ROLES = ['CASHIER', 'WAITER', 'KITCHEN_STAFF', 'STORE_MANAGER']

const usesPin = (userItem: any) =>
  (userItem.roles || []).some((role: any) => PIN_ROLES.includes(role.name))

// Semua kolom yang bisa dicari (nama, email, username, telepon, role, outlet, region, brand, status).
const searchableText = (userItem: any) =>
  [
    userItem.name,
    userItem.email,
    userItem.username,
    userItem.phone,
    statusLabel(userItem.status),
    userItem.status,
    ...(userItem.roles || []).map((r: any) => r.name),
    ...(userItem.outlets || []).map((o: any) => o.name),
    ...(userItem.regions || []).map((r: any) => r.name),
    ...(userItem.brands || []).map((b: any) => b.name),
  ]
    .filter(Boolean)
    .join(' ')
    .toLowerCase()

const filteredUsers = computed(() => {
  const query = search.value.trim().toLowerCase()
  return users.value.filter((userItem: any) => {
    if (roleFilter.value !== 'ALL' && !(userItem.roles || []).some((r: any) => r.name === roleFilter.value)) {
      return false
    }
    if (statusFilter.value !== 'ALL' && userItem.status !== statusFilter.value) return false
    return query === '' || searchableText(userItem).includes(query)
  })
})

const totalPages = computed(() => Math.max(1, Math.ceil(filteredUsers.value.length / perPage)))

const pagedUsers = computed(() => {
  const start = (page.value - 1) * perPage
  return filteredUsers.value.slice(start, start + perPage)
})

const pad = (value: number) => String(value).padStart(2, '0')

const pageNumbers = computed<(number | '...')[]>(() => {
  const total = totalPages.value
  if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1)

  const current = page.value
  const pages: (number | '...')[] = [1]
  if (current > 3) pages.push('...')
  for (let i = Math.max(2, current - 1); i <= Math.min(total - 1, current + 1); i++) pages.push(i)
  if (current < total - 2) pages.push('...')
  pages.push(total)
  return pages
})

const goToPage = (target: number) => {
  page.value = Math.min(Math.max(1, target), totalPages.value)
}

watch([search, roleFilter, statusFilter], () => {
  page.value = 1
})

watch(totalPages, (total) => {
  if (page.value > total) page.value = total
})

const activeFilterCount = computed(
  () => (roleFilter.value !== 'ALL' ? 1 : 0) + (statusFilter.value !== 'ALL' ? 1 : 0),
)

const resetTableFilters = () => {
  roleFilter.value = 'ALL'
  statusFilter.value = 'ALL'
  search.value = ''
}

const rowMenuAction = async (userItem: any, action: 'edit' | 'toggle') => {
  closePanels()
  if (action === 'edit') openEdit(userItem)
  else await toggleStatus(userItem)
}

onMounted(() => {
  document.addEventListener('click', closePanels)
  fetchData()
})

onBeforeUnmount(() => {
  document.removeEventListener('click', closePanels)
})
</script>

<template>
  <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
      <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Pengguna, Role & Akses</h1>
      <button
        v-if="can('user:create')"
        type="button"
        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold rounded-lg shadow-sm transition"
        @click="openCreate"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
        </svg>
        Tambah Staf Baru
      </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5">
      <!-- Toolbar: pencarian, filter, urutan -->
      <div class="flex flex-col lg:flex-row lg:items-center gap-3 mb-4">
        <div class="relative w-full lg:max-w-xs">
          <svg
            class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            viewBox="0 0 24 24"
            aria-hidden="true"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
          </svg>
          <input
            v-model="search"
            type="search"
            placeholder="Cari nama, email, role, outlet..."
            class="w-full pl-9 pr-3 py-2.5 text-sm text-slate-700 bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-400"
          />
        </div>

        <div class="flex items-center gap-2 lg:ml-auto">
          <!-- Filter -->
          <div class="relative" @click.stop>
            <button
              type="button"
              class="inline-flex items-center gap-2 px-3.5 py-2.5 border border-slate-200 rounded-lg text-sm font-medium text-slate-600 hover:bg-slate-50 transition"
              @click="togglePanel('filter')"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5h18M6 12h12M10 19h4" />
              </svg>
              Filter
              <span
                v-if="activeFilterCount"
                class="min-w-5 h-5 px-1 inline-flex items-center justify-center rounded-full bg-blue-600 text-white text-[10px] font-bold"
              >
                {{ activeFilterCount }}
              </span>
            </button>

            <div
              v-if="openPanel === 'filter'"
              class="absolute right-0 mt-2 w-64 bg-white border border-slate-200 rounded-xl shadow-lg p-3 z-30"
            >
              <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Role</label>
              <select
                v-model="roleFilter"
                class="w-full mb-3 border border-slate-200 rounded-lg px-3 py-2 text-sm text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-400"
              >
                <option value="ALL">Semua role</option>
                <option v-for="role in roles" :key="role.id" :value="role.name">{{ role.name }}</option>
              </select>

              <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Status</label>
              <select
                v-model="statusFilter"
                class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm text-slate-700 bg-white focus:outline-none focus:ring-2 focus:ring-blue-400"
              >
                <option value="ALL">Semua status</option>
                <option value="ACTIVE">Aktif</option>
                <option value="SUSPENDED">Nonaktif</option>
              </select>

              <button
                type="button"
                class="mt-3 w-full text-xs font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg py-2 transition"
                @click="resetTableFilters(); closePanels()"
              >
                Reset filter
              </button>
            </div>
          </div>

        </div>
      </div>

      <div class="rounded-xl border border-slate-200">
        <table class="w-full text-sm text-left">
          <thead class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500">
            <tr>
              <th class="hidden sm:table-cell px-4 py-3.5 font-semibold w-12 sm:rounded-tl-xl">#</th>
              <th class="px-4 py-3.5 font-semibold rounded-tl-xl sm:rounded-tl-none">Nama & Email</th>
              <th class="px-4 py-3.5 font-semibold">Role</th>
              <th class="hidden lg:table-cell px-4 py-3.5 font-semibold">Outlet Scope</th>
              <th class="hidden xl:table-cell px-4 py-3.5 font-semibold">PIN Kasir</th>
              <th class="px-4 py-3.5 font-semibold">Status</th>
              <th class="px-4 py-3.5 font-semibold text-right rounded-tr-xl">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200 [&>tr:last-child>td:first-child]:rounded-bl-xl [&>tr:last-child>td:last-child]:rounded-br-xl">
            <tr v-if="loading">
              <td colspan="7" class="px-4 py-10 text-center text-slate-400">Memuat data pengguna...</td>
            </tr>
            <tr v-else-if="pagedUsers.length === 0">
              <td colspan="7" class="px-4 py-10 text-center text-slate-500">
                {{ users.length === 0 ? 'Belum ada staf terdaftar.' : 'Tidak ada staf yang cocok dengan pencarian atau filter.' }}
              </td>
            </tr>
            <tr
              v-for="(userItem, index) in pagedUsers"
              :key="userItem.id"
              class="hover:bg-slate-50/70 transition-colors"
            >
              <td class="hidden sm:table-cell px-4 py-3 text-xs font-semibold text-slate-400">
                {{ pad((page - 1) * perPage + index + 1) }}
              </td>
              <td class="px-4 py-3">
                <div class="font-semibold text-slate-900 truncate">{{ userItem.name }}</div>
                <div class="text-xs text-slate-500 truncate">{{ userItem.email }}</div>
              </td>
              <td class="px-4 py-3.5 text-slate-700">
                {{ (userItem.roles || []).map((r: any) => r.name).join(', ') || '—' }}
              </td>
              <td class="hidden lg:table-cell px-4 py-3 text-xs text-slate-600">
                <template v-if="userItem.roles?.some((r: any) => r.name === 'SUPERADMIN_HQ')">Semua Cabang (HQ)</template>
                <template v-else-if="userItem.outlets?.length">
                  {{ userItem.outlets.map((o: any) => o.name).join(', ') }}
                </template>
                <template v-else-if="userItem.regions?.length">Semua outlet di region</template>
                <span v-else class="text-rose-600">Belum di-assign</span>
                <div v-if="userItem.regions?.length" class="text-[11px] text-teal-700 mt-0.5">
                  Region: {{ userItem.regions.map((r: any) => r.name).join(', ') }}
                </div>
                <div v-if="userItem.brands?.length" class="text-[11px] text-indigo-600 mt-0.5">
                  Brand: {{ userItem.brands.map((b: any) => b.name).join(', ') }}
                </div>
              </td>
              <td class="hidden xl:table-cell px-4 py-3 text-xs">
                <span v-if="userItem.has_pin" class="font-semibold text-emerald-700">Sudah diatur</span>
                <span v-else-if="usesPin(userItem)" class="font-semibold text-amber-600">Belum diatur</span>
                <span v-else class="text-slate-400">Tidak dipakai</span>
              </td>
              <td class="px-4 py-3">
                <span
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold"
                  :class="userItem.status === 'ACTIVE' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700'"
                >
                  <span
                    class="w-1.5 h-1.5 rounded-full"
                    :class="userItem.status === 'ACTIVE' ? 'bg-emerald-500' : 'bg-rose-500'"
                  />
                  {{ statusLabel(userItem.status) }}
                </span>
              </td>
              <td class="px-4 py-3 text-right">
                <div class="relative inline-block" @click.stop>
                  <button
                    v-if="can('user:update')"
                    type="button"
                    class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition"
                    :aria-expanded="openPanel === userItem.id"
                    aria-label="Aksi"
                    @click="togglePanel(userItem.id)"
                  >
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                      <circle cx="4" cy="10" r="1.6" />
                      <circle cx="10" cy="10" r="1.6" />
                      <circle cx="16" cy="10" r="1.6" />
                    </svg>
                  </button>
                  <span v-else class="text-xs text-slate-300">—</span>

                  <div
                    v-if="openPanel === userItem.id"
                    class="absolute right-0 mt-1 w-44 bg-white border border-slate-200 rounded-xl shadow-lg py-1 z-30 text-left"
                  >
                    <button
                      type="button"
                      class="w-full px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 flex items-center gap-2 transition"
                      @click="rowMenuAction(userItem, 'edit')"
                    >
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 4H4v16h16v-7M18.5 2.5a2.1 2.1 0 013 3L12 15l-4 1 1-4 9.5-9.5z" />
                      </svg>
                      Edit staf
                    </button>
                    <button
                      type="button"
                      class="w-full px-3 py-2 text-sm hover:bg-slate-50 flex items-center gap-2 transition"
                      :class="userItem.status === 'ACTIVE' ? 'text-rose-600' : 'text-emerald-600'"
                      @click="rowMenuAction(userItem, 'toggle')"
                    >
                      <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v9M6.6 6.6a8 8 0 1010.8 0" />
                      </svg>
                      {{ userItem.status === 'ACTIVE' ? 'Nonaktifkan' : 'Aktifkan' }}
                    </button>
                  </div>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Paginasi (10 baris per halaman) -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-4 mt-2 border-t border-slate-100">
        <p class="text-xs text-slate-500">
          <span class="font-semibold text-slate-700">{{ pad(page) }}</span> dari {{ pad(totalPages) }} halaman
        </p>

        <div class="flex items-center gap-1">
          <button
            type="button"
            class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 disabled:opacity-40 disabled:hover:bg-transparent transition"
            :disabled="page === 1"
            aria-label="Halaman sebelumnya"
            @click="goToPage(page - 1)"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
          </button>

          <template v-for="(item, index) in pageNumbers" :key="`${item}-${index}`">
            <span v-if="item === '...'" class="w-8 h-8 flex items-center justify-center text-xs text-slate-400">…</span>
            <button
              v-else
              type="button"
              class="w-8 h-8 rounded-lg text-xs font-semibold transition"
              :class="item === page ? 'bg-blue-600 text-white' : 'text-slate-600 hover:bg-slate-100'"
              @click="goToPage(item)"
            >
              {{ pad(item) }}
            </button>
          </template>

          <button
            type="button"
            class="w-8 h-8 flex items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 disabled:opacity-40 disabled:hover:bg-transparent transition"
            :disabled="page === totalPages"
            aria-label="Halaman berikutnya"
            @click="goToPage(page + 1)"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
            </svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Form Tambah / Edit Staf -->
    <div v-if="showModal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 50; padding: 16px;">
      <div style="background: white; padding: 24px; border-radius: 8px; width: 100%; max-width: 520px; max-height: 90vh; overflow-y: auto;">
        <h2 style="font-size: 18px; font-weight: bold; margin: 0 0 16px;">
          {{ isEdit ? 'Edit Pengguna / Staf' : 'Tambah Pengguna / Staf Baru' }}
        </h2>
        <form @submit.prevent="handleSubmit">
          <div style="margin-bottom: 12px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Nama Lengkap</label>
            <input v-model="form.name" required style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
          </div>

          <div style="display: flex; gap: 12px; margin-bottom: 12px;">
            <div style="flex: 1;">
              <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Email</label>
              <input v-model="form.email" type="email" required style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
            </div>
            <div style="flex: 1;">
              <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Username (opsional)</label>
              <input v-model="form.username" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
            </div>
          </div>

          <div style="display: flex; gap: 12px; margin-bottom: 12px;">
            <div style="flex: 1;">
              <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">No. HP (opsional)</label>
              <input v-model="form.phone" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
            </div>
            <div style="flex: 1;">
              <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">
                Password <span v-if="isEdit" style="color: #64748b; font-weight: 400;">(kosongkan jika tidak diubah)</span>
              </label>
              <input
                v-model="form.password"
                type="text"
                :required="!isEdit"
                :placeholder="isEdit ? 'Tidak diubah' : ''"
                style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;"
              />
            </div>
          </div>

          <!-- [OOS-001] PIN opsional untuk semua role lewat checkbox. -->
          <div style="margin-bottom: 12px;">
            <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 500; cursor: pointer;">
              <input v-model="usePin" type="checkbox" style="width: 16px; height: 16px;" />
              Tambahkan PIN
              <span style="color: #64748b; font-weight: 400;">(opsional, 6 digit)</span>
            </label>
            <p v-if="isEdit && editingHadPin && !usePin" style="margin: 6px 0 0; font-size: 12px; color: #b45309;">
              PIN lama akan dihapus saat disimpan.
            </p>
          </div>

          <div v-if="usePin" style="margin-bottom: 12px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">
              PIN (6 digit) <span v-if="isEdit" style="color: #64748b; font-weight: 400;">(kosongkan jika tidak diubah)</span>
            </label>
            <input
              v-model="form.pin"
              maxlength="6"
              :required="!isEdit || !editingHadPin"
              :placeholder="isEdit ? 'Tidak diubah' : ''"
              style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;"
            />
          </div>

          <div style="margin-bottom: 12px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Pilih Role</label>
            <select
              v-model="selectedRoleId"
              @change="onRoleChange"
              style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff;"
            >
              <option value="">— Pilih role —</option>
              <option v-for="role in roles" :key="role.id" :value="role.id">{{ role.name }}</option>
            </select>
          </div>

          <!-- [SCOPE-001] Field outlet hanya muncul untuk role yang terikat ke cabang tertentu. -->
          <div v-if="showOutletScope" style="margin-bottom: 16px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">
              Tugaskan ke Outlet (Cabang) <span style="color: #dc2626;">*</span>
            </label>
            <select
              v-model="selectedOutletId"
              style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff;"
            >
              <option value="">— Pilih outlet —</option>
              <option v-for="outlet in outlets" :key="outlet.id" :value="outlet.id">{{ outlet.name }}</option>
            </select>
            <div style="font-size: 11px; color: #64748b; margin-top: 4px;">
              Role ini terikat ke satu cabang — wajib dipilih minimal 1 outlet.
            </div>
          </div>

          <!-- Pesan informatif untuk role org-wide yang tidak membutuhkan pilihan outlet. -->
          <div
            v-else-if="isOrgWideRole"
            style="margin-bottom: 16px; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 10px 12px; border-radius: 6px;"
          >
            <span style="color: #15803d; font-size: 13px; font-weight: 500;">
              <AppIcon name="check" class="w-4 h-4" /> Role ini tidak terikat cabang — otomatis punya akses ke semua cabang organisasi.
            </span>
          </div>

          <div v-if="showBrandScope" style="margin-bottom: 16px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">
              Brand yang Dikelola *
            </label>
            <select
              v-model="form.brand_ids"
              multiple
              size="4"
              style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff;"
            >
              <option v-for="brand in brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option>
            </select>
            <div style="font-size: 11px; color: #64748b; margin-top: 4px;">
              Brand Manager hanya dapat mengelola katalog brand yang dipilih.
            </div>
          </div>

          <div v-if="showRegionScope" style="margin-bottom: 16px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">
              Region yang Dikelola *
            </label>
            <select
              v-model="form.region_ids"
              multiple
              size="4"
              style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff;"
            >
              <option v-for="region in regions" :key="region.id" :value="region.id">{{ region.name }}</option>
            </select>
            <div style="font-size: 11px; color: #64748b; margin-top: 4px;">
              Regional Manager hanya dapat mengelola outlet dan staf di region yang dipilih.
            </div>
          </div>

          <div style="display: flex; justify-content: flex-end; gap: 8px;">
            <button type="button" @click="showModal = false" style="background: #f1f5f9; border: 1px solid #cbd5e1; padding: 8px 16px; border-radius: 6px; cursor: pointer;">Batal</button>
            <button type="submit" :disabled="saving" style="background: #2563eb; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; cursor: pointer;">
              {{ saving ? 'Menyimpan...' : (isEdit ? 'Simpan Perubahan' : 'Simpan') }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
