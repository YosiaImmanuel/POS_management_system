<script setup lang="ts">
const { login, loading, user } = useAuth()

const identifier = ref('admin@pos.com')
const password = ref('password123')
const errorMessage = ref('')

const handleLogin = async () => {
  errorMessage.value = ''
  const res = await login(identifier.value, password.value)
  if (res.success) {
    if (user.value?.roles?.includes('CASHIER') && !user.value?.roles?.includes('SUPERADMIN_HQ')) {
      navigateTo('/pos')
    } else {
      navigateTo('/')
    }
  } else {
    errorMessage.value = res.message
  }
}

const fillCredential = (email: string) => {
  identifier.value = email
  password.value = 'password123'
}
</script>

<template>
  <div class="min-h-screen bg-slate-50 flex items-center justify-center p-4">
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-8 w-full max-w-md">
      <div class="text-center mb-6">
        <h1 class="text-2xl font-bold text-slate-900">POS Multibranch</h1>
        <p class="text-sm text-slate-500 mt-1">Backoffice & Store Management</p>
      </div>

      <div v-if="errorMessage" class="bg-red-50 border border-red-200 text-red-700 text-sm p-3 rounded-lg mb-4">
        {{ errorMessage }}
      </div>

      <form @submit.prevent="handleLogin" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Email atau Username</label>
          <input
            v-model="identifier"
            type="text"
            required
            class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-lg text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition"
          />
        </div>

        <div>
          <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
          <input
            v-model="password"
            type="password"
            required
            class="w-full px-3.5 py-2.5 bg-white border border-slate-300 rounded-lg text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition"
          />
        </div>

        <button
          type="submit"
          :disabled="loading"
          class="w-full bg-blue-600 hover:bg-blue-700 text-white font-medium py-2.5 rounded-lg text-sm transition shadow-sm disabled:opacity-50"
        >
          {{ loading ? 'Memproses...' : 'Masuk ke Sistem' }}
        </button>
      </form>

      <div class="mt-6 pt-5 border-t border-slate-100">
        <p class="text-xs font-semibold text-slate-400 mb-2">Akun Demo Cepat:</p>
        <div class="flex flex-wrap gap-2">
          <button
            type="button"
            @click="fillCredential('admin@pos.com')"
            class="px-2.5 py-1 text-xs bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-md border border-slate-200 transition"
          >
            Superadmin HQ
          </button>
          <button
            type="button"
            @click="fillCredential('manager@pos.com')"
            class="px-2.5 py-1 text-xs bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-md border border-slate-200 transition"
          >
            Store Manager
          </button>
          <button
            type="button"
            @click="fillCredential('cashier@pos.com')"
            class="px-2.5 py-1 text-xs bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-md border border-slate-200 transition"
          >
            Kasir
          </button>
        </div>
      </div>

      <div class="mt-4 text-center">
        <NuxtLink to="/pos/login" class="text-xs font-medium text-blue-600 hover:underline">
          Beralih ke Layar Kasir POS (PIN Login) &rarr;
        </NuxtLink>
      </div>
    </div>
  </div>
</template>
