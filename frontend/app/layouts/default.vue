<script setup lang="ts">
const { user, logout, can } = useAuth()
const route = useRoute()

const isMobileSidebarOpen = ref(false)

type BusinessType = 'FNB' | 'RETAIL' | 'HYBRID'

interface NavItem {
  name: string
  to: string
  icon: string
  /** Satu permission, atau daftar yang cukup dipenuhi salah satunya. */
  permission: string | string[]
  highlight?: boolean
  /** Modul khusus satu profil operasional (PRD-02 BR-HQ-04). */
  businessType?: Exclude<BusinessType, 'HYBRID'>
}

interface NavGroup {
  title: string
  items: NavItem[]
}

// Setiap menu wajib punya `permission` — hanya tampil jika user punya akses.
// SUPERADMIN_HQ otomatis lolos semua (ditangani helper can()).
const navGroups: NavGroup[] = [
  {
    title: 'Operasional',
    items: [
      { name: 'Dashboard', to: '/', icon: '🏠', permission: 'report:view_sales' },
      { name: 'Terminal Kasir POS', to: '/pos', icon: '🛒', permission: 'pos:access', highlight: true },
    ],
  },
  {
    title: 'F&B & Dapur (Fase 2)',
    items: [
      { name: 'Denah Meja', to: '/pos/tables', icon: '🪑', permission: 'fnb:view_tables', businessType: 'FNB' },
      { name: 'Stasiun Dapur (KDS)', to: '/admin/fnb/kds-stations', icon: '🍽️', permission: 'fnb:manage_kds', businessType: 'FNB' },
      { name: 'KDS Dapur', to: '/kds', icon: '🍳', permission: 'fnb:operate_kds', businessType: 'FNB' },
      {
        name: 'KDS Display (TV)',
        to: '/kds/display',
        icon: '📺',
        permission: ['fnb:operate_kds', 'fnb:view_kds_display'],
        businessType: 'FNB',
      },
      { name: 'Layout Meja', to: '/admin/fnb/table-layout', icon: '🗺️', permission: 'fnb:manage_tables', businessType: 'FNB' },
      { name: 'Resep & BOM', to: '/admin/fnb/recipes', icon: '📋', permission: 'fnb:manage_recipes', businessType: 'FNB' },
    ],
  },
  {
    title: 'Operasional Retail (Fase 2)',
    items: [
      { name: 'Retur / Tukar Barang', to: '/pos/returns', icon: '↩️', permission: 'retail:return', businessType: 'RETAIL' },
      { name: 'Batch & Kedaluwarsa', to: '/admin/retail/expiry-tracker', icon: '⏳', permission: 'retail:view', businessType: 'RETAIL' },
    ],
  },
  {
    title: 'Katalog & Menu (Fase 1)',
    items: [
      { name: 'Produk & Menu', to: '/admin/catalog/products', icon: '🍔', permission: 'product:view' },
      { name: 'Kategori Menu', to: '/admin/catalog/categories', icon: '📂', permission: 'category:manage' },
      { name: 'Modifier & Topping', to: '/admin/catalog/modifiers', icon: '🌶️', permission: 'category:manage', businessType: 'FNB' },
    ],
  },
  {
    title: 'Inventori & CRM (Fase 1)',
    items: [
      { name: 'Stok & Inventori', to: '/admin/inventory', icon: '📊', permission: 'inventory:view' },
      { name: 'Pelanggan (CRM)', to: '/admin/customers', icon: '👥', permission: 'customer:view' },
    ],
  },
  {
    title: 'Administrasi (Fase 0)',
    items: [
      { name: 'Profil Organisasi', to: '/admin/organizations', icon: '🏛️', permission: 'org:view' },
      { name: 'Brand', to: '/admin/brands', icon: '🏷️', permission: 'org:view' },
      { name: 'Region', to: '/admin/regions', icon: '🗺️', permission: 'org:view' },
      { name: 'Outlet & Cabang', to: '/admin/outlets', icon: '🏢', permission: 'outlet:view' },
      { name: 'Template Konfigurasi', to: '/admin/config-templates', icon: '🧩', permission: 'template:view' },
      { name: 'Kelompok Outlet', to: '/admin/outlet-groups', icon: '👥', permission: 'distribution:view' },
      { name: 'Distribusi Konfigurasi', to: '/admin/distribution', icon: '📡', permission: 'distribution:view' },
      // Kebijakan override adalah kewenangan HQ (PRD-02 BR-HQ-07) — brand/outlet
      // hanya memantau override aktifnya sendiri lewat Monitoring Override.
      { name: 'Kebijakan Override', to: '/admin/override-policies', icon: '🔐', permission: 'override:manage' },
      { name: 'Monitoring Override', to: '/admin/override-monitoring', icon: '👁️', permission: 'override:view' },
      { name: 'Gudang', to: '/admin/warehouses', icon: '🏬', permission: 'warehouse:view' },
      { name: 'Metode Pembayaran', to: '/admin/payment-methods', icon: '💳', permission: 'payment-method:manage' },
      { name: 'Staf & Hak Akses', to: '/admin/users', icon: '🛡️', permission: 'user:view' },
      { name: 'Perangkat Register', to: '/admin/devices', icon: '💻', permission: 'device:view' },
    ],
  },
]

// Profil operasional outlet aktif, diwarisi dari configuration template.
// Outlet tanpa template / tanpa key dianggap HYBRID (semua modul tampil).
const outletBusinessType = computed<BusinessType>(() => {
  const active = user.value?.active_outlet?.business_type as BusinessType | undefined
  return active ?? (user.value?.business_type as BusinessType | undefined) ?? 'HYBRID'
})

const matchesBusinessType = (businessType?: BusinessType) => {
  if (!businessType) return true
  return outletBusinessType.value === 'HYBRID' || outletBusinessType.value === businessType
}

const hasAnyPermission = (permission: string | string[]) => {
  const list = Array.isArray(permission) ? permission : [permission]
  return list.some((p) => can(p))
}

// Sembunyikan menu yang tidak sesuai profil outlet atau tidak boleh diakses user.
const visibleNavGroups = computed(() =>
  navGroups
    .map((group) => ({
      ...group,
      items: group.items.filter(
        (item) => matchesBusinessType(item.businessType) && hasAnyPermission(item.permission),
      ),
    }))
    .filter((group) => group.items.length > 0),
)

const isActive = (path: string) => {
  if (path === '/') return route.path === '/'
  return route.path.startsWith(path)
}
</script>

<template>
  <div class="min-h-screen bg-slate-50 flex">
    <!-- Mobile Backdrop -->
    <div
      v-if="isMobileSidebarOpen"
      @click="isMobileSidebarOpen = false"
      class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-40 lg:hidden"
    />

    <!-- Sidebar Navigation -->
    <aside
      class="fixed lg:sticky top-0 left-0 z-50 h-screen w-64 bg-slate-900 text-slate-200 flex flex-col border-r border-slate-800 transition-transform duration-200 ease-in-out shrink-0"
      :class="isMobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
    >
      <!-- Brand Header -->
      <div class="p-5 border-b border-slate-800 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <div class="w-9 h-9 rounded-xl bg-blue-600 flex items-center justify-center font-black text-white text-base shadow-md shadow-blue-500/30">
            POS
          </div>
          <div>
            <div class="font-extrabold text-sm text-white tracking-tight leading-tight">{{ user?.organization?.name || 'POS Restaurant' }}</div>
            <div class="text-[11px] text-blue-400 font-medium">{{ user?.active_outlet?.name || 'Belum ada outlet aktif' }}</div>
          </div>
        </div>

        <!-- Mobile Close Button -->
        <button
          type="button"
          @click="isMobileSidebarOpen = false"
          class="lg:hidden p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800"
        >
          ✕
        </button>
      </div>

      <!-- User Mini Profile -->
      <div class="px-4 py-3 bg-slate-800/60 border-b border-slate-800 flex items-center justify-between">
        <div class="min-w-0 flex-1">
          <div class="text-xs font-bold text-slate-200 truncate">{{ user?.name || 'Pengguna' }}</div>
          <div class="text-[10px] text-emerald-400 flex items-center gap-1">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
            <span>{{ user?.roles?.join(', ') || 'Staff' }}</span>
          </div>
        </div>
      </div>

      <!-- Nav Links -->
      <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-5 select-none">
        <div v-for="group in visibleNavGroups" :key="group.title">
          <div class="px-3 text-[10px] font-bold uppercase tracking-wider text-slate-400 mb-2">
            {{ group.title }}
          </div>
          <div class="space-y-1">
            <NuxtLink
              v-for="item in group.items"
              :key="item.to"
              :to="item.to"
              @click="isMobileSidebarOpen = false"
              class="flex items-center gap-3 px-3 py-2 rounded-xl text-xs font-semibold transition-all"
              :class="[
                isActive(item.to)
                  ? 'bg-blue-600 text-white shadow-md shadow-blue-600/30 font-bold'
                  : item.highlight
                  ? 'bg-emerald-500/10 text-emerald-400 hover:bg-emerald-500/20 border border-emerald-500/30'
                  : 'text-slate-400 hover:text-slate-100 hover:bg-slate-800/80',
              ]"
            >
              <span class="text-base leading-none">{{ item.icon }}</span>
              <span>{{ item.name }}</span>
            </NuxtLink>
          </div>
        </div>
      </nav>

      <!-- Sidebar Footer / Logout -->
      <div class="p-4 border-t border-slate-800">
        <button
          type="button"
          @click="logout"
          class="w-full flex items-center justify-center gap-2 px-3 py-2 text-xs font-bold text-rose-400 hover:text-white bg-rose-500/10 hover:bg-rose-600 rounded-xl border border-rose-500/20 transition-all cursor-pointer shadow-sm active:scale-95"
        >
          <span>🚪</span>
          <span>Keluar (Logout)</span>
        </button>
      </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 overflow-x-hidden">
      <!-- Top Bar for Mobile & Quick Status -->
      <header class="lg:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between sticky top-0 z-30">
        <button
          type="button"
          @click="isMobileSidebarOpen = true"
          class="p-2 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200"
        >
          ☰
        </button>
        <div class="font-bold text-sm text-slate-800">POS Restaurant</div>
        <NuxtLink to="/pos" class="text-xs bg-blue-600 text-white font-bold px-3 py-1.5 rounded-lg">
          POS Kasir
        </NuxtLink>
      </header>

      <!-- Page View Slot -->
      <main class="flex-1">
        <slot />
      </main>
    </div>
  </div>
</template>
