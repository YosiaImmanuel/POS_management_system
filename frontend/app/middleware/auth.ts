export default defineNuxtRouteMiddleware((to) => {
  const token = useCookie<string | null>('auth_token')

  if (!token.value && to.path !== '/login' && to.path !== '/pos/login') {
    return navigateTo('/login')
  }
})
