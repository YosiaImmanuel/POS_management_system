<script setup lang="ts">
const { user, logout, can } = useAuth()
const route = useRoute()

// State sidebar
const isMobileSidebarOpen = ref(false)
const isCollapsed = useCookie<boolean>('sidebar_collapsed', {
  default: () => false,
  sameSite: 'lax',
})
const isProfileModalOpen = ref(false)
const openDropdowns = ref<Record<string, boolean>>({})

type BusinessType = 'FNB' | 'RETAIL' | 'HYBRID'

interface NavItem {
  name: string
  to: string
  /** Satu permission, atau daftar yang cukup dipenuhi salah satunya. */
  permission: string | string[]
  highlight?: boolean
  /** Role yang tidak perlu melihat menu ini walau punya permission-nya. */
  hiddenForRoles?: string[]
  /** Modul khusus satu profil operasional (PRD-02 BR-HQ-04). */
  businessType?: Exclude<BusinessType, 'HYBRID'>
}

interface NavGroup {
  id: string
  title: string
  icon: string
  items: NavItem[]
}

// Menu dikelompokkan berdasarkan alur operasional bisnis (F&B / Retail / Superadmin)
const navGroups: NavGroup[] = [
  {
    id: 'dashboard',
    title: 'Dashboard',
    icon: 'dashboard',
    items: [
      { name: 'Dashboard', to: '/', permission: 'report:view_sales' },
    ],
  },
  {
    id: 'pos',
    title: 'Terminal Kasir',
    icon: 'pos',
    items: [
      {
        name: 'Terminal Kasir POS',
        to: '/pos',
        permission: 'pos:access',
        highlight: true,
        hiddenForRoles: ['SUPERADMIN_HQ'],
      },
    ],
  },
  {
    id: 'operations',
    title: 'Operasional',
    icon: 'operations',
    items: [
      // Denah & layout meja adalah pekerjaan Outlet Manager (FRD-13 SC-FNB-01/02/03).
      { name: 'Denah Meja', to: '/pos/tables', permission: 'fnb:view_tables', businessType: 'FNB', hiddenForRoles: ['SUPERADMIN_HQ'] },
      { name: 'Layout Meja', to: '/admin/fnb/table-layout', permission: 'fnb:manage_tables', businessType: 'FNB', hiddenForRoles: ['SUPERADMIN_HQ'] },
      { name: 'KDS Dapur', to: '/kds', permission: 'fnb:operate_kds', businessType: 'FNB', hiddenForRoles: ['SUPERADMIN_HQ'] },
      {
        name: 'KDS Display (TV)',
        to: '/kds/display',
        permission: ['fnb:operate_kds', 'fnb:view_kds_display'],
        businessType: 'FNB',
        hiddenForRoles: ['SUPERADMIN_HQ'],
      },
      // Retur diproses kasir/back office outlet (FRD-21 SC-RTL-01/02), bukan HQ.
      { name: 'Retur / Tukar Barang', to: '/pos/returns', permission: 'retail:return', businessType: 'RETAIL', hiddenForRoles: ['SUPERADMIN_HQ'] },
    ],
  },
  {
    id: 'catalog',
    title: 'Katalog & Menu',
    icon: 'catalog',
    items: [
      { name: 'Produk & Menu', to: '/admin/catalog/products', permission: 'product:view' },
      { name: 'Kategori Menu', to: '/admin/catalog/categories', permission: 'category:manage' },
      { name: 'Modifier & Topping', to: '/admin/catalog/modifiers', permission: 'category:manage', businessType: 'FNB' },
      { name: 'Resep & BOM', to: '/admin/fnb/recipes', permission: 'fnb:manage_recipes', businessType: 'FNB' },
    ],
  },
  {
    id: 'inventory',
    title: 'Inventori & Stok',
    icon: 'inventory',
    items: [
      { name: 'Stok & Inventori', to: '/admin/inventory', permission: 'inventory:view' },
      { name: 'Gudang Cabang', to: '/admin/warehouses', permission: 'warehouse:view' },
      // Pengadaan berlaku untuk F&B maupun retail (PRD-14), bukan modul retail saja.
      { name: 'Pembelian', to: '/admin/purchasing/orders', permission: 'purchasing:view' },
      { name: 'Retur Pembelian', to: '/admin/purchasing/returns', permission: 'purchasing:view' },
      { name: 'Supplier', to: '/admin/purchasing/suppliers', permission: 'purchasing:view' },
      { name: 'Batch & Kedaluwarsa', to: '/admin/retail/expiry-tracker', permission: 'retail:view', businessType: 'RETAIL' },
    ],
  },
  {
    id: 'crm',
    title: 'Pelanggan (CRM)',
    icon: 'crm',
    items: [
      { name: 'Data Pelanggan', to: '/admin/customers', permission: 'customer:view' },
    ],
  },
  {
    id: 'reports',
    title: 'Laporan & Analitik',
    icon: 'reports',
    items: [
      { name: 'Ringkasan Penjualan', to: '/admin/reports/sales', permission: 'report:view_sales' },
      { name: 'Penjualan Produk', to: '/admin/reports/products', permission: 'report:view_sales' },
      { name: 'Metode Pembayaran', to: '/admin/reports/payments', permission: 'report:view_sales' },
      { name: 'Performa Kasir & Staf', to: '/admin/reports/staff', permission: 'report:view_sales' },
      { name: 'Valuasi Stok & Opname', to: '/admin/reports/inventory', permission: 'inventory:view' },
      { name: 'Finansial & Laba Kotor', to: '/admin/reports/financial', permission: 'report:view_financial' },
      { name: 'Audit & Exception', to: '/admin/reports/exceptions', permission: ['report:view_financial', 'report:view_sales'] },
    ],
  },
  {
    id: 'organization',
    title: 'Kelola Organisasi',
    icon: 'organization',
    items: [
      { name: 'Profil Organisasi', to: '/admin/organizations', permission: 'org:view' },
      { name: 'Brand', to: '/admin/brands', permission: 'org:view' },
      { name: 'Region', to: '/admin/regions', permission: 'org:view' },
      { name: 'Outlet & Cabang', to: '/admin/outlets', permission: 'outlet:view' },
      { name: 'Kelompok Outlet', to: '/admin/outlet-groups', permission: 'distribution:view' },
    ],
  },
  {
    id: 'config',
    title: 'Konfigurasi Sistem',
    icon: 'config',
    items: [
      { name: 'Template Konfigurasi', to: '/admin/config-templates', permission: 'template:view' },
      { name: 'Distribusi Konfigurasi', to: '/admin/distribution', permission: 'distribution:view' },
      // Konfigurasi stasiun dapur = pengaturan routing, bukan operasional harian.
      { name: 'Stasiun Dapur (KDS)', to: '/admin/fnb/kds-stations', permission: 'fnb:manage_kds', businessType: 'FNB', hiddenForRoles: ['SUPERADMIN_HQ'] },
      { name: 'Kebijakan Override', to: '/admin/override-policies', permission: 'override:manage' },
      { name: 'Monitoring Override', to: '/admin/override-monitoring', permission: 'override:view' },
      { name: 'Metode Pembayaran', to: '/admin/payment-methods', permission: 'payment-method:manage' },
    ],
  },
  {
    id: 'access',
    title: 'Akses & Perangkat',
    icon: 'security',
    items: [
      { name: 'Staf & Hak Akses', to: '/admin/users', permission: 'user:view' },
      { name: 'Perangkat Register', to: '/admin/devices', permission: 'device:view' },
    ],
  },
]

// Profil operasional outlet aktif, diwarisi dari configuration template
const outletBusinessType = computed<BusinessType>(() => {
  const active = user.value?.active_outlet?.business_type as BusinessType | undefined
  return active ?? (user.value?.business_type as BusinessType | undefined) ?? 'HYBRID'
})

const matchesBusinessType = (businessType?: BusinessType) => {
  if (!businessType) return true
  return outletBusinessType.value === 'HYBRID' || outletBusinessType.value === businessType
}

const currentRoles = computed<string[]>(() => user.value?.roles ?? [])

const hasAnyPermission = (permission: string | string[]) => {
  const list = Array.isArray(permission) ? permission : [permission]
  return list.some((p) => can(p))
}

// Filter menu ketat sesuai role, permission, dan profil bisnis outlet aktif
const visibleNavGroups = computed(() =>
  navGroups
    .map((group) => ({
      ...group,
      items: group.items.filter(
        (item) =>
          matchesBusinessType(item.businessType)
          && hasAnyPermission(item.permission)
          && !item.hiddenForRoles?.some((role) => currentRoles.value.includes(role)),
      ),
    }))
    .filter((group) => group.items.length > 0),
)

const isActive = (path: string) => {
  if (path === '/') return route.path === '/'
  return route.path.startsWith(path)
}

const isGroupActive = (group: NavGroup) => {
  return group.items.some((item) => isActive(item.to))
}

const toggleDropdown = (groupId: string) => {
  if (isCollapsed.value) {
    isCollapsed.value = false
    openDropdowns.value[groupId] = true
  } else {
    openDropdowns.value[groupId] = !openDropdowns.value[groupId]
  }
}

// Buka otomatis accordion grup yang memuat menu aktif
const checkAndOpenActiveDropdown = () => {
  for (const group of visibleNavGroups.value) {
    if (group.items.length > 1) {
      if (isGroupActive(group)) {
        openDropdowns.value[group.id] = true
      }
    }
  }
}

watch(
  () => route.path,
  () => {
    checkAndOpenActiveDropdown()
  },
  { immediate: true },
)

const userInitials = computed(() => {
  const name = user.value?.name?.trim() || 'U'
  const parts = name.split(' ')
  if (parts.length >= 2) {
    return (parts[0][0] + parts[1][0]).toUpperCase()
  }
  return name.slice(0, 2).toUpperCase()
})

const handleLogout = async () => {
  isProfileModalOpen.value = false
  await logout()
}
</script>

<template>
  <div class="min-h-screen bg-slate-100 flex">
    <!-- Mobile Backdrop -->
    <div
      v-if="isMobileSidebarOpen"
      @click="isMobileSidebarOpen = false"
      class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-40 lg:hidden"
    />

    <!-- Sidebar Navigation -->
    <aside
      class="fixed lg:sticky top-0 left-0 z-50 h-screen bg-slate-100 text-slate-700 flex flex-col border-r border-slate-200 shadow-xs transition-all duration-200 ease-in-out shrink-0 select-none"
      :class="[
        isMobileSidebarOpen ? 'translate-x-0 w-64' : '-translate-x-full lg:translate-x-0',
        isCollapsed ? 'lg:w-[76px]' : 'lg:w-64',
      ]"
    >
      <!-- Header: Logo & Nama + Toggle Buka/Tutup -->
      <div
        class="h-16 px-4 border-b border-slate-200/70 flex items-center shrink-0"
        :class="isCollapsed ? 'justify-center' : 'justify-between'"
      >
        <div class="flex items-center gap-3 min-w-0">
          <!-- Logo Mark (General Modern Badge) -->
          <button
            type="button"
            @click="isCollapsed = !isCollapsed"
            class="w-10 h-10 rounded-xl bg-gradient-to-tr from-blue-600 to-indigo-600 flex items-center justify-center text-white shadow-md shadow-blue-500/25 shrink-0 hover:scale-105 active:scale-95 transition-transform cursor-pointer"
            :title="isCollapsed ? 'Buka Sidebar' : 'Tutup Sidebar'"
          >
            <!-- Sleek General Spark / Starburst Icon -->
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83" />
            </svg>
          </button>

          <!-- Nama Aplikasi & Outlet (Hanya saat terbuka) -->
          <div v-if="!isCollapsed" class="min-w-0">
            <div class="font-extrabold text-sm text-slate-900 tracking-tight leading-tight truncate">
              {{ user?.organization?.name || 'POS System' }}
            </div>
            <div v-if="user?.active_outlet?.name" class="text-[11px] text-blue-600 font-semibold truncate">
              {{ user.active_outlet.name }}
            </div>
          </div>
        </div>

        <!-- Tombol Toggle Buka/Tutup di Layar Desktop (Saat Terbuka) -->
        <button
          v-if="!isCollapsed"
          type="button"
          @click="isCollapsed = true"
          class="hidden lg:flex p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200 transition-colors cursor-pointer"
          title="Tutup Sidebar"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
          </svg>
        </button>

        <!-- Mobile Close Button -->
        <button
          type="button"
          @click="isMobileSidebarOpen = false"
          class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Navigasi Menu Langsung (Tanpa search / inbox / banner promo) -->
      <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1.5 custom-scrollbar">
        <template v-for="group in visibleNavGroups" :key="group.id">
          <!-- 1. KASUS SINGLE ITEM (Contoh: Dashboard atau POS Kasir) -->
          <div v-if="group.items.length === 1">
            <NuxtLink
              :to="group.items[0].to"
              @click="isMobileSidebarOpen = false"
              class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150 group"
              :class="[
                isActive(group.items[0].to)
                  ? 'bg-blue-600 text-white font-bold shadow-sm shadow-blue-500/25'
                  : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/70',
                isCollapsed ? 'justify-center px-0' : '',
              ]"
              :title="isCollapsed ? group.items[0].name : undefined"
            >
              <!-- Icon General -->
              <span class="shrink-0">
                <!-- Dashboard Icon -->
                <svg v-if="group.icon === 'dashboard'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <rect x="3" y="3" width="7" height="7" rx="1.5" />
                  <rect x="14" y="3" width="7" height="7" rx="1.5" />
                  <rect x="14" y="14" width="7" height="7" rx="1.5" />
                  <rect x="3" y="14" width="7" height="7" rx="1.5" />
                </svg>
                <!-- POS Kasir Icon -->
                <svg v-else-if="group.icon === 'pos'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                </svg>
                <!-- CRM Icon -->
                <svg v-else-if="group.icon === 'crm'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                <!-- Default Grid -->
                <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
              </span>

              <span v-if="!isCollapsed" class="truncate">{{ group.items[0].name }}</span>
            </NuxtLink>
          </div>

          <!-- 2. KASUS DROPDOWN GROUP (Hierarki Referensi Gambar 2) -->
          <div v-else class="space-y-1">
            <!-- Parent Header Pill -->
            <button
              type="button"
              @click="toggleDropdown(group.id)"
              class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold transition-all duration-150 cursor-pointer"
              :class="[
                isGroupActive(group)
                  ? 'bg-slate-200/70 text-slate-900 font-bold'
                  : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/60',
                isCollapsed ? 'justify-center px-0' : 'justify-between',
              ]"
              :title="isCollapsed ? group.title : undefined"
            >
              <div class="flex items-center gap-3 min-w-0" :class="isCollapsed ? 'justify-center' : ''">
                <!-- Icon General Kategori (Universal F&B & Retail) -->
                <span class="shrink-0">
                  <!-- Operasional -->
                  <svg v-if="group.icon === 'operations'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                  </svg>
                  <!-- Katalog / Produk -->
                  <svg v-else-if="group.icon === 'catalog'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                  </svg>
                  <!-- Inventori / Stok -->
                  <svg v-else-if="group.icon === 'inventory'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                  </svg>
                  <!-- Laporan & Analitik -->
                  <svg v-else-if="group.icon === 'reports'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                  </svg>
                  <!-- Organisasi -->
                  <svg v-else-if="group.icon === 'organization'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z" />
                  </svg>
                  <!-- Konfigurasi -->
                  <svg v-else-if="group.icon === 'config'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                  </svg>
                  <!-- Akses & Perangkat -->
                  <svg v-else-if="group.icon === 'security'" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                  </svg>
                  <!-- Fallback -->
                  <svg v-else class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                  </svg>
                </span>

                <span v-if="!isCollapsed" class="truncate">{{ group.title }}</span>
              </div>

              <!-- Indikator Chevron (Buka / Tutup) -->
              <span v-if="!isCollapsed" class="text-slate-400 shrink-0">
                <svg
                  class="w-3.5 h-3.5 transition-transform duration-200"
                  :class="openDropdowns[group.id] ? 'rotate-180' : ''"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2.2"
                  viewBox="0 0 24 24"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
              </span>
            </button>

            <!-- Sub-menu dengan Tree Line Ala Referensi Gambar 2 (Saat Terbuka) -->
            <div
              v-if="!isCollapsed && openDropdowns[group.id]"
              class="ml-5 pl-3 border-l-2 border-slate-200 space-y-1 py-1"
            >
              <NuxtLink
                v-for="item in group.items"
                :key="item.to"
                :to="item.to"
                @click="isMobileSidebarOpen = false"
                class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-xs transition-all duration-150 select-none group/item"
                :class="[
                  isActive(item.to)
                    ? 'bg-blue-600 text-white font-bold shadow-xs shadow-blue-500/25'
                    : 'text-slate-600 hover:text-slate-900 hover:bg-slate-200/70 font-medium',
                ]"
              >
                <!-- Ikon Folder Kecil (Sesuai Referensi Gambar 2) -->
                <svg
                  class="w-3.5 h-3.5 shrink-0 opacity-70 group-hover/item:opacity-100"
                  fill="none"
                  stroke="currentColor"
                  stroke-width="2"
                  viewBox="0 0 24 24"
                >
                  <path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z" />
                </svg>
                <span class="truncate">{{ item.name }}</span>
              </NuxtLink>
            </div>
          </div>
        </template>
      </nav>

      <!-- Bagian Bawah: Profile Kosongan & Hanya Nama Saja (Bisa diklik -> Buka Modal) -->
      <div class="p-3 border-t border-slate-200/70 bg-slate-100 shrink-0">
        <button
          type="button"
          @click="isProfileModalOpen = true"
          class="w-full flex items-center gap-3 p-2 rounded-2xl hover:bg-slate-200/70 transition-all text-left group cursor-pointer"
          :class="isCollapsed ? 'justify-center px-0' : 'justify-between'"
          :title="isCollapsed ? (user?.name || 'Profil Akun') : undefined"
        >
          <div class="flex items-center gap-3 min-w-0" :class="isCollapsed ? 'justify-center' : ''">
            <!-- Avatar Placeholder Bundar -->
            <div class="w-9 h-9 rounded-full bg-slate-100 border border-slate-200 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0 group-hover:border-blue-500 group-hover:text-blue-600 group-hover:bg-blue-50 transition-all shadow-2xs">
              {{ userInitials }}
            </div>

            <!-- Hanya Nama Saja (Tanpa Role) -->
            <div v-if="!isCollapsed" class="min-w-0">
              <div class="text-xs font-bold text-slate-800 truncate group-hover:text-blue-600 transition-colors">
                {{ user?.name || 'Pengguna' }}
              </div>
            </div>
          </div>

          <!-- Indikator Klik / Panah -->
          <div v-if="!isCollapsed" class="text-slate-400 group-hover:text-slate-600 shrink-0">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
            </svg>
          </div>
        </button>
      </div>
    </aside>

    <!-- Modal Profil & Logout -->
    <Teleport to="body">
      <div
        v-if="isProfileModalOpen"
        class="fixed inset-0 z-[100] flex items-center justify-center p-4 select-none"
      >
        <!-- Modal Backdrop -->
        <div
          class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity"
          @click="isProfileModalOpen = false"
        />

        <!-- Modal Dialog Box -->
        <div class="relative bg-white rounded-3xl shadow-2xl border border-slate-100 max-w-sm w-full p-6 space-y-6 z-10 animate-in fade-in zoom-in-95 duration-150">
          <!-- Tombol Tutup X -->
          <button
            type="button"
            @click="isProfileModalOpen = false"
            class="absolute top-4 right-4 p-2 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-full transition-all cursor-pointer"
          >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>

          <!-- Profil Header / Avatar -->
          <div class="flex flex-col items-center text-center space-y-3 pt-2">
            <div class="w-20 h-20 rounded-full bg-gradient-to-tr from-blue-600 to-indigo-600 text-white text-2xl font-black flex items-center justify-center shadow-lg shadow-blue-500/25 ring-4 ring-blue-50">
              {{ userInitials }}
            </div>
            <div>
              <h3 class="text-lg font-bold text-slate-900 leading-tight">{{ user?.name || 'Pengguna' }}</h3>
              <p class="text-xs text-slate-500 mt-1">{{ user?.email || user?.username || '-' }}</p>
            </div>
          </div>

          <!-- Informasi Akun -->
          <div class="bg-slate-50 rounded-2xl p-4 border border-slate-100 space-y-2.5 text-xs">
            <div class="flex items-center justify-between py-1 border-b border-slate-200/60">
              <span class="text-slate-500 font-medium">Organisasi</span>
              <span class="text-slate-800 font-bold">{{ user?.organization?.name || '-' }}</span>
            </div>
            <div class="flex items-center justify-between py-1 border-b border-slate-200/60">
              <span class="text-slate-500 font-medium">Outlet Aktif</span>
              <span class="text-slate-800 font-bold truncate max-w-[170px]">{{ user?.active_outlet?.name || 'Semua Cabang (HQ)' }}</span>
            </div>
            <div class="flex items-center justify-between py-1">
              <span class="text-slate-500 font-medium">Hak Akses</span>
              <span class="text-blue-600 font-bold">{{ user?.roles?.join(', ') || 'Staff' }}</span>
            </div>
          </div>

          <!-- Tombol Logout -->
          <div class="space-y-2 pt-1">
            <button
              type="button"
              @click="handleLogout"
              class="w-full flex items-center justify-center gap-2 py-3 px-4 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 shadow-md shadow-rose-600/20 active:scale-98 transition-all cursor-pointer"
            >
              <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
              </svg>
              <span>Keluar (Logout)</span>
            </button>
            <button
              type="button"
              @click="isProfileModalOpen = false"
              class="w-full py-2 text-xs font-semibold text-slate-500 hover:text-slate-800 transition-colors cursor-pointer"
            >
              Tutup
            </button>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 overflow-x-hidden">
      <!-- Top Bar for Mobile -->
      <header class="lg:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between sticky top-0 z-30">
        <button
          type="button"
          @click="isMobileSidebarOpen = true"
          class="p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
          </svg>
        </button>
        <div class="font-bold text-sm text-slate-800 truncate px-2">
          {{ user?.organization?.name || 'POS System' }}
        </div>
        <NuxtLink
          v-if="can('pos:access')"
          to="/pos"
          class="text-xs bg-blue-600 text-white font-bold px-3 py-1.5 rounded-lg shadow-xs"
        >
          POS
        </NuxtLink>
        <div v-else class="w-8"></div>
      </header>

      <!-- Page View Slot -->
      <main class="flex-1 bg-white">
        <slot />
      </main>
    </div>
  </div>
</template>

<style scoped>
.custom-scrollbar::-webkit-scrollbar {
  width: 5px;
}
.custom-scrollbar::-webkit-scrollbar-track {
  background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
  background-color: #cbd5e1;
  border-radius: 9999px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
  background-color: #94a3b8;
}
</style>
