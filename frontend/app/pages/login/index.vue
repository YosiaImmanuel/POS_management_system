<script setup lang="ts">
definePageMeta({ layout: false })

const { login, loading } = useAuth()

const identifier = ref('')
const password = ref('')
const errorMessage = ref('')
const showDemoAccounts = ref(false)
const showPassword = ref(false)

const handleLogin = async () => {
  errorMessage.value = ''
  if (!identifier.value || !password.value) {
    errorMessage.value = 'Silakan isi email/username dan password.'
    return
  }

  const res = await login(identifier.value, password.value)
  if (res.success) {
    navigateTo('/login/pin')
  } else {
    errorMessage.value = res.message
  }
}

const fillCredential = (email: string) => {
  identifier.value = email
  password.value = 'password123'
  showDemoAccounts.value = false
}
</script>

<template>
  <div class="min-h-screen flex items-center justify-center p-4" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);">
    <!-- Background decoration -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
      <div class="absolute -top-40 -right-40 w-80 h-80 rounded-full opacity-10" style="background: radial-gradient(circle, #3b82f6, transparent)"></div>
      <div class="absolute -bottom-40 -left-40 w-80 h-80 rounded-full opacity-10" style="background: radial-gradient(circle, #6366f1, transparent)"></div>
    </div>

    <div class="relative w-full max-w-md">
      <!-- Card -->
      <div class="bg-white rounded-3xl shadow-2xl p-8 border border-slate-100">

        <!-- Logo + Header -->
        <div class="flex flex-col items-center text-center mb-8">
          <div
            class="w-16 h-16 rounded-2xl flex items-center justify-center mb-4 shadow-lg"
            style="background: linear-gradient(135deg, #2563eb, #4f46e5);"
          >
            <span class="text-white font-black text-lg tracking-wide">POS</span>
          </div>
          <h1 class="text-2xl font-black text-slate-900 tracking-tight leading-tight">
            Masuk ke Sistem
          </h1>
          <p class="text-sm text-slate-500 mt-1">
            Platform Manajemen Restoran &amp; Kasir
          </p>
        </div>

        <!-- Error Alert -->
        <div
          v-if="errorMessage"
          class="flex items-start gap-2.5 bg-rose-50 border border-rose-200 text-rose-700 text-sm p-3.5 rounded-xl mb-5"
        >
          <span class="text-base shrink-0">⚠️</span>
          <span>{{ errorMessage }}</span>
        </div>

        <!-- Form -->
        <form @submit.prevent="handleLogin" class="space-y-5">
          <!-- Email/Username -->
          <div>
            <label class="block text-xs font-bold text-slate-600 uppercase tracking-widest mb-1.5">
              Email atau Username
            </label>
            <input
              v-model="identifier"
              type="text"
              required
              autocomplete="username"
              placeholder="contoh: cashier@pos.com"
              class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:border-blue-500 transition-all"
              style="focus-ring-color: rgba(59,130,246,0.2)"
            />
          </div>

          <!-- Password -->
          <div>
            <label class="block text-xs font-bold text-slate-600 uppercase tracking-widest mb-1.5">
              Password
            </label>
            <div class="relative">
              <input
                v-model="password"
                :type="showPassword ? 'text' : 'password'"
                required
                autocomplete="current-password"
                placeholder="••••••••"
                class="w-full px-4 py-3 pr-12 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:border-blue-500 transition-all"
              />
              <button
                type="button"
                @click="showPassword = !showPassword"
                class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 transition-colors"
              >
                <span class="text-base">{{ showPassword ? '🙈' : '👁️' }}</span>
              </button>
            </div>
          </div>

          <!-- Submit -->
          <button
            type="submit"
            :disabled="loading"
            class="w-full py-3.5 rounded-xl text-sm font-bold text-white transition-all active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed shadow-lg"
            style="background: linear-gradient(135deg, #2563eb, #4f46e5);"
          >
            <span v-if="loading" class="flex items-center justify-center gap-2">
              <span class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin inline-block"></span>
              Memverifikasi...
            </span>
            <span v-else>Masuk →</span>
          </button>
        </form>

        <!-- Demo Accounts -->
        <div class="mt-6 pt-5 border-t border-slate-100">
          <div class="text-center">
            <button
              type="button"
              @click="showDemoAccounts = !showDemoAccounts"
              class="text-xs font-semibold text-blue-600 hover:text-blue-700 transition-colors"
            >
              {{ showDemoAccounts ? '▾ Sembunyikan Akun Demo' : '▸ Lihat Akun Demo' }}
            </button>
          </div>

          <transition
            enter-active-class="transition-all duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-2"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-2"
          >
            <div v-if="showDemoAccounts" class="mt-3 p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-2">
              <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Klik untuk isi otomatis:</p>

              <button
                type="button"
                @click="fillCredential('cashier@pos.com')"
                class="w-full flex items-center justify-between p-2.5 rounded-lg bg-white border border-slate-200 hover:border-blue-400 hover:bg-blue-50 text-xs transition-all text-left cursor-pointer"
              >
                <div>
                  <div class="font-bold text-slate-800">🧑‍💼 Kasir (Siti Rahma)</div>
                  <div class="text-slate-400 mt-0.5">cashier@pos.com</div>
                </div>
                <span class="text-[10px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-100 shrink-0 ml-2">Pilih</span>
              </button>

              <button
                type="button"
                @click="fillCredential('manager@pos.com')"
                class="w-full flex items-center justify-between p-2.5 rounded-lg bg-white border border-slate-200 hover:border-blue-400 hover:bg-blue-50 text-xs transition-all text-left cursor-pointer"
              >
                <div>
                  <div class="font-bold text-slate-800">👔 Store Manager (Budi Santoso)</div>
                  <div class="text-slate-400 mt-0.5">manager@pos.com</div>
                </div>
                <span class="text-[10px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-100 shrink-0 ml-2">Pilih</span>
              </button>

              <button
                type="button"
                @click="fillCredential('admin@pos.com')"
                class="w-full flex items-center justify-between p-2.5 rounded-lg bg-white border border-slate-200 hover:border-blue-400 hover:bg-blue-50 text-xs transition-all text-left cursor-pointer"
              >
                <div>
                  <div class="font-bold text-slate-800">🛡️ Super Administrator HQ</div>
                  <div class="text-slate-400 mt-0.5">admin@pos.com</div>
                </div>
                <span class="text-[10px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-md border border-blue-100 shrink-0 ml-2">Pilih</span>
              </button>

              <p class="text-[10px] text-slate-400 text-center pt-1">
                Semua password: <code class="font-mono font-bold text-slate-600">password123</code>
              </p>
            </div>
          </transition>
        </div>
      </div>

      <!-- Footer hint -->
      <p class="text-center text-xs text-slate-500 mt-5">
        POS Restaurant Management System &bull; v1.0
      </p>
    </div>
  </div>
</template>
