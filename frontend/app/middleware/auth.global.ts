type RouteRule = {
  prefix: string
  permission: string | string[] | null
  /** Modul khusus satu profil operasional (PRD-02 BR-HQ-04). */
  businessType?: 'FNB' | 'RETAIL'
  redirect: string
}

// Urutan penting: prefix yang lebih spesifik harus berada di atas prefix yang lebih umum.
// Daftar ini juga dipakai landingPathFor() untuk mencari halaman cadangan.
const routeRules: RouteRule[] = [
  // Administrasi backoffice
  { prefix: '/admin/users', permission: 'user:view', redirect: '/' },
  { prefix: '/admin/organizations', permission: 'org:view', redirect: '/' },
  { prefix: '/admin/brands', permission: 'org:view', redirect: '/' },
  { prefix: '/admin/regions', permission: 'org:view', redirect: '/' },
  { prefix: '/admin/warehouses', permission: 'warehouse:view', redirect: '/' },
  { prefix: '/admin/config-templates', permission: 'template:view', redirect: '/' },
  { prefix: '/admin/outlet-groups', permission: 'distribution:view', redirect: '/' },
  { prefix: '/admin/distribution', permission: 'distribution:view', redirect: '/' },
  { prefix: '/admin/override-policies', permission: 'override:manage', redirect: '/' },
  { prefix: '/admin/override-monitoring', permission: 'override:view', redirect: '/' },
  { prefix: '/admin/outlets', permission: 'outlet:view', redirect: '/' },
  { prefix: '/admin/payment-methods', permission: 'payment-method:manage', redirect: '/' },
  { prefix: '/admin/devices', permission: 'device:view', redirect: '/' },
  { prefix: '/admin/catalog/categories', permission: 'category:manage', redirect: '/' },
  { prefix: '/admin/catalog/modifiers', permission: 'category:manage', businessType: 'FNB', redirect: '/' },
  { prefix: '/admin/catalog', permission: 'product:view', redirect: '/' },
  { prefix: '/admin/inventory', permission: 'inventory:view', redirect: '/' },
  { prefix: '/admin/customers', permission: 'customer:view', redirect: '/' },
  { prefix: '/admin/fnb/kds-stations', permission: 'fnb:manage_kds', businessType: 'FNB', redirect: '/' },
  { prefix: '/admin/fnb/table-layout', permission: 'fnb:manage_tables', businessType: 'FNB', redirect: '/' },
  { prefix: '/admin/fnb/recipes', permission: 'fnb:manage_recipes', businessType: 'FNB', redirect: '/' },
  { prefix: '/admin/purchasing', permission: 'purchasing:view', redirect: '/' },
  // Laporan & analitik (FRD-10): izin per halaman mengikuti route API.
  { prefix: '/admin/reports/sales', permission: 'report:view_sales', redirect: '/' },
  { prefix: '/admin/reports/products', permission: 'report:view_sales', redirect: '/' },
  { prefix: '/admin/reports/payments', permission: 'report:view_financial', redirect: '/' },
  { prefix: '/admin/reports/staff', permission: 'report:view_sales', redirect: '/' },
  { prefix: '/admin/reports/inventory', permission: ['inventory:view', 'report:view_financial'], redirect: '/' },
  { prefix: '/admin/reports/financial', permission: 'report:view_financial', redirect: '/' },
  { prefix: '/admin/reports/exceptions', permission: 'report:view_audit', redirect: '/' },
  { prefix: '/admin/retail', permission: 'retail:view', businessType: 'RETAIL', redirect: '/' },
  // Operasional
  // [OOS-001] Role KDS_DISPLAY read-only — lihat docs/OUT_OF_SCOPE.md.
  // Rule /kds/display harus di atas /kds agar tidak tertangkap prefix yang lebih umum.
  { prefix: '/kds/display', permission: ['fnb:operate_kds', 'fnb:view_kds_display'], redirect: '/' },
  { prefix: '/kds', permission: 'fnb:operate_kds', redirect: '/pos' },
  { prefix: '/pos/tables', permission: 'fnb:view_tables', businessType: 'FNB', redirect: '/' },
  { prefix: '/pos/returns', permission: 'retail:return', businessType: 'RETAIL', redirect: '/' },
  { prefix: '/pos', permission: 'pos:access', redirect: '/' },
]

// Halaman cadangan saat user tidak boleh lihat dashboard (perlu report:view_sales).
// Urut berdasarkan prioritas: kerja harian dulu, lalu backoffice.
const landingCandidates: Array<{ path: string; permission: string }> = [
  // [OOS-001] Layar display read-only.
  { path: '/kds/display', permission: 'fnb:view_kds_display' },
  { path: '/kds', permission: 'fnb:operate_kds' },
  { path: '/pos', permission: 'pos:access' },
  { path: '/admin/inventory', permission: 'inventory:view' },
  { path: '/admin/customers', permission: 'customer:view' },
  { path: '/admin/purchasing/orders', permission: 'purchasing:view' },
  { path: '/admin/catalog/products', permission: 'product:view' },
  { path: '/admin/outlets', permission: 'outlet:view' },
  { path: '/admin/users', permission: 'user:view' },
  { path: '/admin/devices', permission: 'device:view' },
  { path: '/admin/fnb/table-layout', permission: 'fnb:manage_tables' },
  { path: '/admin/fnb/recipes', permission: 'fnb:manage_recipes' },
  { path: '/admin/retail/expiry-tracker', permission: 'retail:view' },
  { path: '/admin/payment-methods', permission: 'payment-method:manage' },
]

/**
 * Halaman awal yang paling sesuai untuk user berdasarkan permission-nya.
 * TIDAK PERNAH mengembalikan '/' kecuali user memang boleh lihat dashboard
 * (report:view_sales) — mencegah redirect loop di route middleware.
 */
function landingPathFor(user: any): string {
  const roles: string[] = user?.roles || []
  if (roles.includes('PLATFORM_ADMIN')) return '/platform/organizations'
  if (roles.includes('SUPERADMIN_HQ')) return '/'
  // [OOS-001] Akun TV hanya boleh mendarat di layar display.
  if (roles.includes('KDS_DISPLAY')) return '/kds/display'

  const perms: string[] = user?.permissions || []
  const can = (permission: string) => perms.includes(permission)

  // Staf operasional tanpa akses laporan langsung ke halaman kerjanya.
  if (can('fnb:operate_kds') && !can('report:view_sales')) return '/kds'
  if (can('pos:access') && !can('report:view_sales')) return '/pos'
  if (can('report:view_sales')) return '/'

  for (const candidate of landingCandidates) {
    if (can(candidate.permission)) return candidate.path
  }

  // Fallback terakhir: dashboard. Middleware tidak akan me-redirect balik ke sini
  // (langkah 5 memakai aturan target !== '/'), sehingga tidak pernah loop.
  return '/'
}

export default defineNuxtRouteMiddleware(async (to) => {
  const token = useCookie<string | null>('auth_token')
  const pinVerifiedRaw = useCookie<string | boolean | null>('pin_verified')
  const user = useCookie<any>('auth_user')

  // Normalize pin_verified: cookie may be stored as string "true"/"false"
  const isPinVerified = pinVerifiedRaw.value === true || pinVerifiedRaw.value === 'true'

  const publicRoutes = ['/login', '/pos/login']

  const isPlatformAdmin = (u: any): boolean =>
    Array.isArray(u?.roles) && u.roles.includes('PLATFORM_ADMIN')

  // [OOS-001] Role KDS_DISPLAY read-only — lihat docs/OUT_OF_SCOPE.md.
  // Akun TV tidak memakai PIN dan hanya boleh membuka layar display.
  const roles: string[] = user.value?.roles || []
  const isKdsDisplay = roles.includes('KDS_DISPLAY')

  // Cookie sesi lama belum menyimpan has_pin → sinkronkan sekali dari /auth/me
  // supaya user tanpa PIN tidak terjebak di layar PIN.
  // business_type ikut disinkronkan agar sesi lama tidak salah gating menu.
  if (token.value && user.value
    && (user.value.has_pin === undefined || user.value.business_type === undefined)) {
    await useAuth().fetchMe()
  }

  // 1. Jika belum login (tidak ada token)
  if (!token.value) {
    if (!publicRoutes.includes(to.path)) {
      return navigateTo('/login')
    }
    return
  }

  // 2. Jika sudah ada token tetapi belum verifikasi PIN: wajib masuk /login/pin.
  //    [OOS-001] Role KDS_DISPLAY dikecualikan karena akun TV tidak memakai PIN.
  //    Hanya akun yang benar-benar punya PIN (has_pin) yang diminta verifikasi.
  if (!isPinVerified && !isKdsDisplay && user.value?.has_pin === true) {
    if (to.path !== '/login/pin') {
      return navigateTo('/login/pin')
    }
    return
  }

  // 3. Jika sudah login dan sudah verifikasi PIN, cegah kembali ke layar login / login PIN.
  //    Tujuan akhir ditentukan oleh aturan permission di bawah (kasir → /pos, dapur → /kds, dst).
  if (publicRoutes.includes(to.path) || to.path === '/login/pin') {
    return navigateTo(landingPathFor(user.value))
  }

  // 3a. [OOS-001] Akun KDS Display hanya boleh membuka layar display.
  //     Semua path lain (dashboard, POS, admin, /kds interaktif) dialihkan ke sini.
  if (isKdsDisplay && to.path !== '/kds/display') {
    return navigateTo('/kds/display')
  }

  // 3b. Panel platform (/platform/*): khusus PLATFORM_ADMIN.
  //     Platform admin diarahkan ke panel, bukan dashboard tenant.
  if (to.path.startsWith('/platform')) {
    if (!isPlatformAdmin(user.value)) {
      return navigateTo(landingPathFor(user.value))
    }
    return
  }

  // 3c. Platform admin tidak boleh masuk area tenant (dashboard/POS/KDS/admin).
  if (isPlatformAdmin(user.value)) {
    return navigateTo('/platform/organizations')
  }

  // 3d. Menu yang murni operasional outlet disembunyikan dari HQ, jadi URL-nya
  //     ikut ditutup agar tidak jadi jalan pintas:
  //     - terminal dapur (/kds, /kds/display)
  //     - denah & layout meja (FRD-13 SC-FNB-01/02/03 — pekerjaan Outlet Manager)
  //     - retur / tukar barang (FRD-21 SC-RTL-01/02 — pekerjaan Kasir & Back Office)
  //     - stasiun dapur (FRD-13 SC-FNB-07 — pekerjaan Outlet Manager)
  if (roles.includes('SUPERADMIN_HQ') && (
    to.path === '/kds'
    || to.path.startsWith('/kds/')
    || to.path === '/pos/tables'
    || to.path.startsWith('/pos/tables/')
    || to.path === '/admin/fnb/table-layout'
    || to.path.startsWith('/admin/fnb/table-layout/')
    || to.path === '/pos/returns'
    || to.path.startsWith('/pos/returns/')
    || to.path === '/admin/fnb/kds-stations'
    || to.path.startsWith('/admin/fnb/kds-stations/')
  )) {
    return navigateTo('/')
  }

  // Store Manager bersifat outlet-scoped (hanya 1 outlet), jadi halaman daftar
  // Outlet & Cabang tidak relevan dan ditutup walau punya izin outlet:view.
  if (roles.includes('STORE_MANAGER') && (to.path === '/admin/outlets' || to.path.startsWith('/admin/outlets/'))) {
    return navigateTo('/')
  }

  // Finance Head tidak diberi menu Kelola Organisasi & Audit/Exception; tutup juga URL-nya.
  if (roles.includes('FINANCE_HEAD') && [
    '/admin/organizations',
    '/admin/brands',
    '/admin/regions',
    '/admin/outlets',
    '/admin/outlet-groups',
    '/admin/reports/exceptions',
  ].some((prefix) => to.path === prefix || to.path.startsWith(`${prefix}/`))) {
    return navigateTo('/')
  }

  // Auditor mengikuti PRD/FRD: menu master/admin yang tidak mencantumkan Internal Audit ditutup.
  if (roles.includes('AUDITOR') && [
    '/admin/catalog',
    '/admin/customers',
    '/admin/organizations',
    '/admin/brands',
    '/admin/regions',
    '/admin/outlets',
    '/admin/outlet-groups',
    '/admin/users',
  ].some((prefix) => to.path === prefix || to.path.startsWith(`${prefix}/`))) {
    return navigateTo('/')
  }

  // 4. Proteksi route berbasis permission (selaras dengan RoleAndPermissionSeeder di backend).
  //    SUPERADMIN_HQ bebas akses. Role lain dicek lewat daftar permission dari API.
  if (roles.includes('SUPERADMIN_HQ')) {
    return
  }

  const can = (permission: string | string[] | null): boolean => {
    if (!permission) return true
    const perms: string[] = user.value?.permissions || []
    const required = Array.isArray(permission) ? permission : [permission]
    return required.some((p) => perms.includes(p))
  }

  // Tipe operasional efektif: outlet aktif menang, lalu tipe brand user.
  // HYBRID (atau belum diketahui) boleh membuka modul F&B maupun retail.
  const businessType = (user.value?.active_outlet?.business_type
    ?? user.value?.business_type
    ?? 'HYBRID') as string
  const allowsBusinessType = (required?: 'FNB' | 'RETAIL') =>
    !required || businessType === 'HYBRID' || businessType === required

  // 4a. Cek aturan permission yang terdaftar (specific prefix di baca lebih dulu).
  let matchedAdminRule = false
  for (const rule of routeRules) {
    if (to.path === rule.prefix || to.path.startsWith(rule.prefix + '/')) {
      matchedAdminRule = rule.prefix.startsWith('/admin')
      if (!can(rule.permission) || !allowsBusinessType(rule.businessType)) {
        return navigateTo(rule.redirect)
      }
      break
    }
  }

  // 4b. Default-deny: halaman /admin/* yang tidak terdaftar di routeRules
  //     (mis. halaman baru yang lupa didaftarkan) tetap ditolak.
  if (!matchedAdminRule && (to.path === '/admin' || to.path.startsWith('/admin/'))) {
    return navigateTo(landingPathFor(user.value))
  }

  // 5. Dashboard (/) hanya untuk yang boleh lihat laporan; staf operasional diarahkan
  //    ke halaman kerjanya. Jangan redirect bila targetnya tetap '/' (cegah loop).
  if (to.path === '/' && !can('report:view_sales')) {
    const target = landingPathFor(user.value)
    if (target !== '/') {
      return navigateTo(target)
    }
  }

  // 6. Store Manager membuka Retur / Tukar Barang dari sidebar backoffice,
  //    jadi halaman ini memakai layout default (dengan sidebar) untuk role tersebut.
  if (roles.includes('STORE_MANAGER') && (to.path === '/pos/returns' || to.path.startsWith('/pos/returns/'))) {
    setPageLayout('default')
  }
})
