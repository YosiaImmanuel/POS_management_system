export default defineNuxtRouteMiddleware((to) => {
  const token = useCookie<string | null>('auth_token')
  const pinVerifiedRaw = useCookie<string | boolean | null>('pin_verified')
  const user = useCookie<any>('auth_user')

  // Normalize pin_verified: cookie may be stored as string "true"/"false"
  const isPinVerified = pinVerifiedRaw.value === true || pinVerifiedRaw.value === 'true'

  const publicRoutes = ['/login', '/pos/login']

  const isPlatformAdmin = (u: any): boolean =>
    Array.isArray(u?.roles) && u.roles.includes('PLATFORM_ADMIN')

  // 1. Jika belum login (tidak ada token)
  if (!token.value) {
    if (!publicRoutes.includes(to.path)) {
      return navigateTo('/login')
    }
    return
  }

  // 2. Jika sudah ada token tetapi belum verifikasi PIN: wajib masuk /login/pin
  if (!isPinVerified) {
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

  // 4. Proteksi route berbasis permission (selaras dengan RoleAndPermissionSeeder di backend).
  //    SUPERADMIN_HQ bebas akses. Role lain dicek lewat daftar permission dari API.
  const roles: string[] = user.value?.roles || []
  if (roles.includes('SUPERADMIN_HQ')) {
    return
  }

  const can = (permission: string | null): boolean => {
    if (!permission) return true
    const perms: string[] = user.value?.permissions || []
    return perms.includes(permission)
  }

  // Urutan penting: prefix yang lebih spesifik harus berada di atas prefix yang lebih umum.
  const routeRules: Array<{ prefix: string; permission: string | null; redirect: string }> = [
    // Administrasi backoffice
    { prefix: '/admin/users', permission: 'user:view', redirect: '/' },
    { prefix: '/admin/outlets', permission: 'outlet:view', redirect: '/' },
    { prefix: '/admin/payment-methods', permission: 'payment-method:manage', redirect: '/' },
    { prefix: '/admin/devices', permission: 'device:view', redirect: '/' },
    { prefix: '/admin/catalog', permission: 'product:view', redirect: '/' },
    { prefix: '/admin/inventory', permission: 'inventory:view', redirect: '/' },
    { prefix: '/admin/customers', permission: 'customer:view', redirect: '/' },
    { prefix: '/admin/fnb/table-layout', permission: 'fnb:manage_tables', redirect: '/' },
    { prefix: '/admin/fnb/recipes', permission: 'fnb:manage_recipes', redirect: '/' },
    { prefix: '/admin/purchasing', permission: 'purchasing:view', redirect: '/' },
    { prefix: '/admin/retail', permission: 'retail:view', redirect: '/' },
    // Operasional
    { prefix: '/kds', permission: 'fnb:operate_kds', redirect: '/pos' },
    { prefix: '/pos/tables', permission: 'fnb:view_tables', redirect: '/pos' },
    { prefix: '/pos', permission: 'pos:access', redirect: '/' },
  ]

  for (const rule of routeRules) {
    if (to.path === rule.prefix || to.path.startsWith(rule.prefix + '/')) {
      if (!can(rule.permission)) {
        return navigateTo(rule.redirect)
      }
      break
    }
  }

  // 5. Dashboard (/) hanya untuk yang boleh lihat laporan; staf operasional diarahkan ke halaman kerjanya.
  if (to.path === '/' && !can('report:view_sales')) {
    return navigateTo(landingPathFor(user.value))
  }
})

/**
 * Halaman awal yang paling sesuai untuk user berdasarkan permission-nya.
 * Contoh: kasir → /pos, staf dapur → /kds, backoffice → / (dashboard),
 * platform admin → /platform/organizations.
 */
function landingPathFor(user: any): string {
  const roles: string[] = user?.roles || []
  if (roles.includes('PLATFORM_ADMIN')) return '/platform/organizations'
  if (roles.includes('SUPERADMIN_HQ')) return '/'

  const perms: string[] = user?.permissions || []
  const can = (permission: string) => perms.includes(permission)

  if (can('fnb:operate_kds') && !can('report:view_sales')) return '/kds'
  if (can('pos:access') && !can('report:view_sales')) return '/pos'
  return '/'
}
