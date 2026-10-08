/**
 * Halaman /kds hanya untuk role KITCHEN_STAFF (keputusan desain: ketat).
 * Permission fnb:operate_kds saja tidak cukup — superadmin/manager ikut ditolak
 * agar layar dapur benar-benar khusus staf dapur per outlet.
 */
export default defineNuxtRouteMiddleware(() => {
  const user = useCookie<any>('auth_user')
  const roles: string[] = user.value?.roles || []

  if (!roles.includes('KITCHEN_STAFF')) {
    return navigateTo('/')
  }
})
