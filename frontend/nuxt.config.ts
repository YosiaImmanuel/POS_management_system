// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  devtools: { enabled: true },
  modules: [
    '@nuxtjs/tailwindcss',
    '@pinia/nuxt',
    '@pinia-plugin-persistedstate/nuxt',
  ],
  tailwindcss: {
    cssPath: '~/assets/css/tailwind.css',
    configPath: 'tailwind.config.js',
    exposeConfig: false,
    viewer: false,
  },
  runtimeConfig: {
    public: {
      apiBase: 'http://127.0.0.1:8001/api/v1',
      reverbAppKey: '',
      reverbHost: '127.0.0.1',
      reverbPort: 8080,
    },
  },
})

