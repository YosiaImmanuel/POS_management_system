export default defineNuxtRouteMiddleware((to) => {
  const token = useCookie<string | null>('auth_token')
  const pinVerifiedRaw = useCookie<string | boolean | null>('pin_verified')
  const user = useCookie<any>('auth_user')

  // Normalize pin_verified: cookie may be stored as string "true"/"false"
  const isPinVerified = pinVerifiedRaw.value === true || pinVerifiedRaw.value === 'true'

  const publicRoutes = ['/login', '/pos/login']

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

  // 3. Jika sudah login dan sudah verifikasi PIN, cegah kembali ke layar login / login PIN
  if (publicRoutes.includes(to.path) || to.path === '/login/pin') {
    const roles: string[] = user.value?.roles || []
    if (roles.includes('CASHIER') && !roles.includes('SUPERADMIN_HQ') && !roles.includes('STORE_MANAGER')) {
      return navigateTo('/pos')
    }
    return navigateTo('/')
  }

  // 4. Role-based Route Protection
  const roles: string[] = user.value?.roles || []
  const isCashierOnly = roles.includes('CASHIER') && !roles.includes('SUPERADMIN_HQ') && !roles.includes('STORE_MANAGER')

  // Jika Kasir mencoba membuka halaman backoffice admin atau dashboard HQ:
  if (isCashierOnly) {
    if (to.path.startsWith('/admin') || to.path === '/') {
      return navigateTo('/pos')
    }
  }
})
