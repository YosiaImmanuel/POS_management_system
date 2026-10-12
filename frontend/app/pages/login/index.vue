<script setup lang="ts">
definePageMeta({ layout: false })

useHead({
  link: [
    { rel: 'preconnect', href: 'https://fonts.googleapis.com' },
    { rel: 'preconnect', href: 'https://fonts.gstatic.com', crossorigin: '' },
    {
      rel: 'stylesheet',
      href: 'https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap'
    }
  ]
})

const { login, loading } = useAuth()

const identifier = ref('')
const password = ref('')
const errorMessage = ref('')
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

</script>

<template>
  <div class="login-page relative min-h-screen flex items-center justify-center p-4 overflow-hidden">
    <!-- Dekorasi: bintang kecil di pojok kanan atas -->
    <svg class="absolute top-6 right-6 w-16 sm:w-24 pointer-events-none" viewBox="0 0 100 100" aria-hidden="true">
      <path d="M50 4 C54 32 68 46 96 50 C68 54 54 68 50 96 C46 68 32 54 4 50 C32 46 46 32 50 4Z"
            fill="#FBBF4E" stroke="#F59E42" stroke-width="3" stroke-linejoin="round" />
    </svg>
    <svg class="absolute top-24 right-24 sm:top-32 sm:right-40 w-8 sm:w-12 pointer-events-none" viewBox="0 0 100 100" aria-hidden="true">
      <path d="M50 4 C54 32 68 46 96 50 C68 54 54 68 50 96 C46 68 32 54 4 50 C32 46 46 32 50 4Z"
            fill="#FBBF4E" stroke="#F59E42" stroke-width="4" stroke-linejoin="round" />
    </svg>

    <!-- Dekorasi: bukit hijau di bagian bawah -->
    <div class="hill pointer-events-none" aria-hidden="true"></div>

    <div class="relative z-10 w-full max-w-sm">
      <!-- Card -->
      <div class="login-card rounded-xl px-8 py-9">

        <!-- Header -->
        <div class="text-center mb-7">
          <h1 class="text-3xl font-bold text-white tracking-tight">Login</h1>
          <p class="text-xs text-green-100/80 mt-1.5">
            Platform Manajemen Restoran &amp; Kasir
          </p>
        </div>

        <!-- Error Alert -->
        <div
          v-if="errorMessage"
          role="alert"
          class="flex items-start gap-2.5 bg-rose-50 border border-rose-200 text-rose-700 text-sm p-3 rounded-xl mb-5"
        >
          <span class="text-base shrink-0">⚠️</span>
          <span>{{ errorMessage }}</span>
        </div>

        <!-- Form -->
        <form @submit.prevent="handleLogin" class="space-y-5">
          <!-- Email/Username -->
          <div class="relative">
            <label for="identifier" class="sr-only">Email atau Username</label>
            <input
              id="identifier"
              v-model="identifier"
              type="text"
              required
              autocomplete="username"
              placeholder="Email atau Username"
              class="field w-full pl-5 pr-12 py-3 rounded-full text-sm text-white placeholder-green-50/80 transition-all"
            />
            <svg class="absolute right-5 top-1/2 -translate-y-1/2 w-4 h-4 text-white pointer-events-none" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
              <path d="M12 12a5 5 0 1 0 0-10 5 5 0 0 0 0 10Zm0 2c-4.42 0-8 2.24-8 5v1a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-1c0-2.76-3.58-5-8-5Z" />
            </svg>
          </div>

          <!-- Password -->
          <div class="relative">
            <label for="password" class="sr-only">Password</label>
            <input
              id="password"
              v-model="password"
              :type="showPassword ? 'text' : 'password'"
              required
              autocomplete="current-password"
              placeholder="Password"
              class="field w-full pl-5 pr-12 py-3 rounded-full text-sm text-white placeholder-green-50/80 transition-all"
            />
            <button
              type="button"
              @click="showPassword = !showPassword"
              :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
              class="absolute right-4 top-1/2 -translate-y-1/2 p-1 text-white/90 hover:text-white transition-colors rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70"
            >
              <!-- Gembok tertutup -->
              <svg v-if="!showPassword" class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M17 9V7a5 5 0 0 0-10 0v2a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2Zm-8-2a3 3 0 0 1 6 0v2H9V7Z" />
              </svg>
              <!-- Gembok terbuka -->
              <svg v-else class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M17 9H9V7a3 3 0 0 1 5.83-1 1 1 0 1 0 1.88-.68A5 5 0 0 0 7 7v2a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2Z" />
              </svg>
            </button>
          </div>

          <!-- Forgot password -->
          <div>
            <button
              type="button"
              class="text-xs font-medium text-white hover:underline focus:outline-none focus-visible:underline"
            >
              Forgot Password?
            </button>
          </div>

          <!-- Submit -->
          <button
            type="submit"
            :disabled="loading"
            class="w-full py-2.5 rounded-full text-sm font-semibold bg-white text-slate-800 transition-all hover:bg-green-50 active:scale-[0.98] disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-green-800 focus-visible:ring-white"
          >
            <span v-if="loading" class="flex items-center justify-center gap-2">
              <span class="w-4 h-4 border-2 border-green-800/30 border-t-green-800 rounded-full animate-spin inline-block"></span>
              Memverifikasi...
            </span>
            <span v-else>Login</span>
          </button>
        </form>
      </div>

      <!-- Footer hint -->
      <p class="relative text-center text-xs text-green-50/90 mt-5">
        POS Restaurant Management System &bull; v1.0
      </p>
    </div>
  </div>
</template>

<style scoped>
.login-page {
  background: #fdf0cf;
  font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
}

/* Bukit hijau melengkung di bawah */
.hill {
  position: absolute;
  left: -25%;
  bottom: -12vh;
  width: 150%;
  height: 42vh;
  background: #11601f;
  border-radius: 50% 50% 0 0 / 100% 100% 0 0;
}

/* Card hijau tua */
.login-card {
  background: #1b5e20;
  box-shadow: 0 24px 40px -8px rgba(0, 0, 0, 0.45), 0 8px 16px rgba(0, 0, 0, 0.2);
}

/* Input pill hijau muda */
.field {
  background: #4ea35d;
  border: 2px solid transparent;
}
.field:focus {
  outline: none;
  background: #55ad65;
  border-color: rgba(255, 255, 255, 0.85);
}
/* Cegah autofill browser mengubah warna input jadi putih/kuning */
.field:-webkit-autofill {
  -webkit-text-fill-color: #fff;
  box-shadow: 0 0 0 1000px #4ea35d inset;
  transition: background-color 9999s ease-in-out 0s;
}

</style>