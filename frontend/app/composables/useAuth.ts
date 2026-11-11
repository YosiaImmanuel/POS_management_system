import { usePosShiftStore } from '~/stores/usePosShiftStore'

export interface User {
  id: number
  name: string
  username: string | null
  email: string
  phone: string | null
  /** true bila akun punya PIN keamanan (layar /login/pin hanya untuk mereka). */
  has_pin?: boolean
  organization: {
    id: number
    name: string
    code: string
  } | null
  roles: string[]
  permissions: string[]
  /** Tipe operasional efektif user; untuk Brand Manager diturunkan dari brand-nya. */
  business_type?: 'FNB' | 'RETAIL' | 'HYBRID'
  active_outlet: {
    id: number
    name: string
    code: string
    timezone: string
    currency: string
    /** Profil operasional outlet, diwarisi dari configuration template (PRD-02 BR-HQ-04). */
    business_type?: 'FNB' | 'RETAIL' | 'HYBRID'
  } | null
  available_outlets: Array<{
    id: number
    name: string
    code: string
  }>
  /** Brand yang menjadi tanggung jawab user (BRAND_MANAGER). */
  brands?: Array<{
    id: number
    name: string
    code: string
    /** Tipe operasional brand, diturunkan dari outlet-nya. */
    business_type?: 'FNB' | 'RETAIL' | 'HYBRID'
  }>
  /** Region yang menjadi tanggung jawab user (AREA_MANAGER / BR-HQ-12). */
  regions?: Array<{
    id: number
    name: string
    code: string
  }>
}

export const useAuth = () => {
  const config = useRuntimeConfig()
  const apiBase = config.public.apiBase

  const token = useCookie<string | null>('auth_token', {
    maxAge: 60 * 60 * 24 * 7, // 7 days
    sameSite: 'lax',
  })

  const terminal = useCookie<any>('pos_terminal', {
    maxAge: 60 * 60 * 24 * 7,
    sameSite: 'lax',
  })

  const pinVerified = useCookie<boolean>('pin_verified', {
    maxAge: 60 * 60 * 24,
    sameSite: 'lax',
    default: () => false,
  })

  const user = useCookie<User | null>('auth_user', {
    maxAge: 60 * 60 * 24 * 7,
    sameSite: 'lax',
    default: () => null,
  })
  const loading = useState<boolean>('auth_loading', () => false)

  const isAuthenticated = computed(() => Boolean(token.value && user.value))

  const login = async (identifier: string, password: string) => {
    loading.value = true
    try {
      const res = await $fetch<{
        success: boolean
        message: string
        data: { token: string; user: User }
      }>(`${apiBase}/auth/login`, {
        method: 'POST',
        body: { identifier, password },
      })

      if (res.success) {
        token.value = res.data.token
        user.value = res.data.user
        // Login backoffice bukan sesi terminal kasir: buang sesi terminal lama
        // agar header X-Outlet-Id dari perangkat sebelumnya tidak bocor ke user
        // ini (bisa memicu 403 OUTLET_ACCESS_DENIED di seluruh halaman POS).
        terminal.value = null
        pinVerified.value = false // Require PIN next
        return { success: true, message: res.message, user: res.data.user }
      }
      return { success: false, message: 'Login gagal.' }
    } catch (err: any) {
      const msg = err.data?.message || 'Identifier atau password tidak valid.'
      return { success: false, message: msg }
    } finally {
      loading.value = false
    }
  }

  const posLogin = async (deviceUid: string, pin: string) => {
    loading.value = true
    try {
      const res = await $fetch<{
        success: boolean
        message: string
        data: { token: string; user: any; terminal: any }
      }>(`${apiBase}/auth/pos-login`, {
        method: 'POST',
        body: { device_uid: deviceUid, pin },
      })

      if (res.success) {
        token.value = res.data.token
        terminal.value = res.data.terminal
        pinVerified.value = true
        user.value = {
          ...res.data.user,
          active_outlet: res.data.terminal.outlet,
          available_outlets: [res.data.terminal.outlet],
        }
        return { success: true, message: res.message, terminal: res.data.terminal }
      }
      return { success: false, message: 'Login kasir gagal.' }
    } catch (err: any) {
      const msg = err.data?.message || 'PIN kasir tidak valid.'
      return { success: false, message: msg }
    } finally {
      loading.value = false
    }
  }

  const verifyMyPin = async (pin: string) => {
    loading.value = true
    try {
      const res = await $fetch<{
        success: boolean
        message: string
        data: any
      }>(`${apiBase}/auth/verify-pin`, {
        method: 'POST',
        headers: {
          Authorization: `Bearer ${token.value}`,
        },
        body: { pin },
      })

      if (res.success) {
        pinVerified.value = true
        return { success: true, message: res.message }
      }
      return { success: false, message: 'PIN tidak valid.' }
    } catch (err: any) {
      const msg = err.data?.message || 'PIN keamanan tidak valid.'
      return { success: false, message: msg }
    } finally {
      loading.value = false
    }
  }

  const fetchMe = async () => {
    if (!token.value) return null
    try {
      const res = await $fetch<{
        success: boolean
        data: { user: User }
      }>(`${apiBase}/auth/me`, {
        headers: {
          Authorization: `Bearer ${token.value}`,
        },
      })
      if (res.success) {
        // Trim organization agar cookie tidak membawa field berat (created_at, dst.)
        const u = res.data.user
        if (u.organization) {
          u.organization = {
            id: u.organization.id,
            name: u.organization.name,
            code: u.organization.code,
          }
        }
        user.value = u
        return user.value
      }
    } catch (err) {
      token.value = null
      user.value = null
      pinVerified.value = false
    }
    return null
  }

  const logout = async () => {
    if (token.value) {
      try {
        await $fetch(`${apiBase}/auth/logout`, {
          method: 'POST',
          headers: {
            Authorization: `Bearer ${token.value}`,
          },
        })
      } catch (err) {
        // ignore
      }
    }
    token.value = null
    user.value = null
    pinVerified.value = false
    terminal.value = null

    // Status shift POS tersimpan di localStorage — jangan diwariskan ke kasir
    // berikutnya yang login di browser yang sama.
    const shiftStore = usePosShiftStore()
    shiftStore.clearShift()
    shiftStore.setRegisterId(null)

    navigateTo('/login')
  }

  const can = (permission: string) => {
    if (!user.value) return false
    if (user.value.roles.includes('SUPERADMIN_HQ')) return true
    if (user.value.permissions.includes('*')) return true
    return user.value.permissions.includes(permission)
  }

  return {
    token,
    terminal,
    pinVerified,
    user,
    loading,
    isAuthenticated,
    login,
    posLogin,
    verifyMyPin,
    fetchMe,
    logout,
    can,
    apiBase,
  }
}
