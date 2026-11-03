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

/* Jam & tanggal di panel kiri (hanya tampilan) */
const now = ref<Date | null>(null)
let clockTimer: ReturnType<typeof setInterval> | undefined

const timeText = computed(() =>
  now.value
    ? now.value
        .toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', hour12: false })
        .replace('.', ':')
    : ''
)
const dateText = computed(() =>
  now.value
    ? now.value.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long' })
    : ''
)

onMounted(() => {
  now.value = new Date()
  clockTimer = setInterval(() => (now.value = new Date()), 1000)
})

onBeforeUnmount(() => {
  if (clockTimer) clearInterval(clockTimer)
})

const handleLogin = async () => {
  errorMessage.value = ''
  if (!identifier.value || !password.value) {
    errorMessage.value = 'Silakan isi email/username dan password.'
    return
  }

  const res = await login(identifier.value, password.value)
  if (res.success) {
    // [OOS-001] Akun KDS Display langsung ke layar TV tanpa verifikasi PIN.
    // Akun tanpa PIN (has_pin === false) juga tidak boleh dipaksa ke layar PIN.
    const roles: string[] = res.user?.roles || []
    if (roles.includes('KDS_DISPLAY')) {
      navigateTo('/kds/display')
    } else if (res.user?.has_pin === false) {
      navigateTo('/')
    } else {
      navigateTo('/login/pin')
    }
  } else {
    errorMessage.value = res.message
  }
}

</script>

<template>
  <div class="login-page min-h-screen flex flex-col lg:flex-row">

    <!-- Panel kiri: info & jam (di mobile jadi header ringkas) -->
    <aside class="side-panel relative overflow-hidden text-white lg:w-[40%] px-8 py-6 lg:px-12 lg:py-12 flex lg:flex-col justify-between items-center lg:items-stretch">
      <!-- Dekorasi lingkaran halus -->
      <span class="ring ring-1 pointer-events-none" aria-hidden="true"></span>
      <span class="ring ring-2 pointer-events-none" aria-hidden="true"></span>

      <!-- Jam & tanggal (hanya desktop) -->
      <div class="relative hidden lg:block">
        <p class="text-sm text-teal-100/90 capitalize">{{ dateText }}</p>
        <p class="clock mt-2 font-semibold leading-none">{{ timeText }}</p>
      </div>

      <!-- Brand -->
      <div class="relative">
        <p class="text-xl lg:text-2xl font-bold tracking-tight">
          Genzys <span class="text-teal-200">POS</span>
        </p>
        <p class="hidden lg:block text-xs text-teal-100/80 mt-1">
          Platform Manajemen Restoran &amp; Kasir
        </p>
        <p class="hidden lg:block text-[11px] text-teal-100/60 mt-6">
          POS Restaurant Management System &bull; v1.0
        </p>
      </div>
    </aside>

    <!-- Panel kanan: form login -->
    <main class="flex-1 bg-white flex items-center justify-center px-6 py-10">
      <div class="w-full max-w-sm">

        <!-- Header -->
        <div class="text-center mb-8">
          <h1 class="text-2xl font-semibold text-slate-900 tracking-tight">
            Selamat datang
          </h1>
          <p class="text-sm text-slate-500 mt-2 leading-relaxed">
            Silakan masuk dengan akun Anda untuk melanjutkan.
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
              class="field w-full pl-5 pr-12 py-3 rounded-full text-sm text-slate-800 placeholder-slate-400 transition-all"
            />
            <svg class="absolute right-5 top-1/2 -translate-y-1/2 w-4 h-4 text-teal-700 pointer-events-none" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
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
              class="field w-full pl-5 pr-12 py-3 rounded-full text-sm text-slate-800 placeholder-slate-400 transition-all"
            />
            <button
              type="button"
              @click="showPassword = !showPassword"
              :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
              class="absolute right-4 top-1/2 -translate-y-1/2 p-1 text-teal-700 hover:text-teal-900 transition-colors rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600"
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

          <!-- Submit -->
          <button
            type="submit"
            :disabled="loading"
            class="submit-btn w-full py-3 rounded-full text-sm font-semibold text-white transition-all active:scale-[0.98] disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-teal-600"
          >
            <span v-if="loading" class="flex items-center justify-center gap-2">
              <span class="w-4 h-4 border-2 border-white/40 border-t-white rounded-full animate-spin inline-block"></span>
              Memverifikasi...
            </span>
            <span v-else>Login</span>
          </button>
        </form>
      </div>
    </main>
  </div>
</template>

<style scoped>
.login-page {
  font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
  background: #ffffff;
}

/* Panel kiri teal gelap */
.side-panel {
  background: linear-gradient(160deg, #0b5d63 0%, #064a50 100%);
}
.clock {
  font-size: clamp(3rem, 6vw, 4.5rem);
  letter-spacing: -0.02em;
}

/* Lingkaran dekoratif halus */
.ring {
  position: absolute;
  border-radius: 9999px;
  border: 1px solid rgba(255, 255, 255, 0.08);
}
.ring-1 {
  width: 28rem;
  height: 28rem;
  right: -10rem;
  bottom: -9rem;
}
.ring-2 {
  width: 18rem;
  height: 18rem;
  right: -5rem;
  bottom: -4rem;
}

/* Input pill teal muda */
.field {
  background: #eaf3f3;
  border: 2px solid transparent;
}
.field:focus {
  outline: none;
  background: #ffffff;
  border-color: #0b5d63;
}
/* Cegah autofill browser mengubah warna input */
.field:-webkit-autofill {
  -webkit-text-fill-color: #1e293b;
  box-shadow: 0 0 0 1000px #eaf3f3 inset;
  transition: background-color 9999s ease-in-out 0s;
}

/* Tombol teal */
.submit-btn {
  background: #0b5d63;
  box-shadow: 0 8px 16px -6px rgba(11, 93, 99, 0.55);
}
.submit-btn:hover:not(:disabled) {
  background: #084c51;
}
</style>