import type { $Fetch } from 'ofetch'

export default defineNuxtPlugin((nuxtApp) => {
  const config = useRuntimeConfig()
  const token = useCookie<string | null>('auth_token')
  const terminal = useCookie<any>('pos_terminal')

  const api: $Fetch = $fetch.create({
    baseURL: config.public.apiBase,
    onRequest({ options }) {
      if (token.value) {
        options.headers = {
          ...options.headers,
          Authorization: `Bearer ${token.value}`,
        }
      }
      // Sesi terminal POS: semua request selalu dikontekstualisasi ke outlet perangkat,
      // agar katalog/shift/order terminal cabang tidak salah jatuh ke outlet primary user.
      if (terminal.value?.outlet?.id) {
        options.headers = {
          ...options.headers,
          'X-Outlet-Id': String(terminal.value.outlet.id),
        }
      }
    },
    onResponseError({ response }) {
      if (response.status === 401) {
        token.value = null
        navigateTo('/login')
      }
      // Sesi terminal (pos_terminal) menunjuk outlet yang tidak bisa diakses user
      // (mis. sisa sesi kasir outlet lain). Buang cookie terminal agar request
      // berikutnya memakai konteks outlet milik user, bukan 403 terus-menerus.
      if (response.status === 403 && (response._data as any)?.error_code === 'OUTLET_ACCESS_DENIED' && terminal.value) {
        terminal.value = null
      }
    },
  })

  return {
    provide: {
      api,
    },
  }
})
