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

const { user, token, verifyMyPin, loading, logout } = useAuth()

const pin = ref('')
const errorMessage = ref('')

onMounted(() => {
  if (!token.value) {
    navigateTo('/login')
  }
})

const appendPin = (digit: string) => {
  if (pin.value.length < 6) {
    pin.value += digit
    if (pin.value.length === 6) {
      handleVerifyPin()
    }
  }
}

const clearPin = () => {
  pin.value = ''
  errorMessage.value = ''
}

const backspace = () => {
  pin.value = pin.value.slice(0, -1)
  errorMessage.value = ''
}

const handleVerifyPin = async () => {
  if (pin.value.length !== 6) {
    errorMessage.value = 'PIN harus 6 digit angka.'
    return
  }

  errorMessage.value = ''
  const res = await verifyMyPin(pin.value)
  if (res.success) {
    const roles: string[] = user.value?.roles || []
    const isCashierOnly = roles.includes('CASHIER') && !roles.includes('SUPERADMIN_HQ') && !roles.includes('STORE_MANAGER')
    if (isCashierOnly) {
      navigateTo('/pos')
    } else {
      navigateTo('/')
    }
  } else {
    errorMessage.value = res.message
    pin.value = ''
  }
}

</script>

<template>
  <div class="pin-page relative min-h-screen flex items-center justify-center p-4 overflow-hidden select-none">
    <!-- Dekorasi: bintang kecil -->
    <svg class="absolute top-8 left-8 sm:left-28 w-7 sm:w-10 pointer-events-none" viewBox="0 0 100 100" aria-hidden="true">
      <path d="M50 4 C54 32 68 46 96 50 C68 54 54 68 50 96 C46 68 32 54 4 50 C32 46 46 32 50 4Z" fill="#FBBF4E" />
    </svg>
    <svg class="absolute top-6 right-6 sm:right-24 w-14 sm:w-24 pointer-events-none" viewBox="0 0 100 100" aria-hidden="true">
      <path d="M50 4 C54 32 68 46 96 50 C68 54 54 68 50 96 C46 68 32 54 4 50 C32 46 46 32 50 4Z" fill="#FBBF4E" />
    </svg>
    <svg class="absolute top-8 right-1 sm:right-10 w-6 sm:w-10 pointer-events-none" viewBox="0 0 100 100" aria-hidden="true">
      <path d="M50 4 C54 32 68 46 96 50 C68 54 54 68 50 96 C46 68 32 54 4 50 C32 46 46 32 50 4Z" fill="#FBBF4E" />
    </svg>

    <!-- Dekorasi: bukit hijau di bagian bawah -->
    <div class="hill pointer-events-none" aria-hidden="true"></div>

    <div class="relative z-10 w-full max-w-sm">
      <div class="pin-card rounded-[32px] px-8 py-8">

        <!-- Header -->
        <div class="text-center mb-6">
          <h1 class="text-2xl font-bold text-white tracking-tight leading-tight">
            Verifikasi PIN
          </h1>
        </div>

        <!-- Error -->
        <div
          v-if="errorMessage"
          role="alert"
          class="flex items-center gap-2 bg-rose-50 border border-rose-200 text-rose-700 text-sm p-3 rounded-xl mb-4"
        >
          <span>⚠️</span>
          <span>{{ errorMessage }}</span>
        </div>

        <!-- PIN Dots Indicator -->
        <div class="flex justify-center mb-5">
          <div class="dots-wrap flex items-center gap-3 px-4 py-2 rounded-full">
            <span
              v-for="i in 6"
              :key="i"
              class="w-3.5 h-3.5 rounded-full transition-all duration-200"
              :class="i <= pin.length ? 'bg-white scale-110' : 'bg-white/30'"
            />
          </div>
        </div>

        <!-- Numpad -->
        <div class="grid grid-cols-3 gap-3 mb-5">
          <button
            v-for="n in ['1', '2', '3', '4', '5', '6', '7', '8', '9']"
            :key="n"
            type="button"
            @click="appendPin(n)"
            class="key text-white font-bold text-xl py-3 rounded-2xl cursor-pointer"
          >
            {{ n }}
          </button>

          <!-- Clear -->
          <button
            type="button"
            @click="clearPin"
            aria-label="Hapus semua"
            class="key key-clear font-bold text-lg py-3 rounded-2xl cursor-pointer"
          >
            C
          </button>

          <!-- 0 -->
          <button
            type="button"
            @click="appendPin('0')"
            class="key text-white font-bold text-xl py-3 rounded-2xl cursor-pointer"
          >
            0
          </button>

          <!-- Backspace -->
          <button
            type="button"
            @click="backspace"
            aria-label="Hapus satu digit"
            class="key text-white py-3 rounded-2xl cursor-pointer flex items-center justify-center"
          >
            <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M21 5H9l-6 7 6 7h12a1 1 0 0 0 1-1V6a1 1 0 0 0-1-1Z" />
              <path d="m13 9 4 6m0-6-4 6" />
            </svg>
          </button>
        </div>

        <!-- Verify Button -->
        <button
          type="button"
          :disabled="pin.length !== 6 || loading"
          @click="handleVerifyPin"
          class="w-full py-3 rounded-full text-sm font-semibold bg-white text-green-900 shadow-lg transition-all hover:bg-green-50 active:scale-[0.98] disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-offset-green-800 focus-visible:ring-white"
        >
          <span v-if="loading" class="flex items-center justify-center gap-2">
            <span class="w-4 h-4 border-2 border-green-800/30 border-t-green-800 rounded-full animate-spin inline-block"></span>
            Memverifikasi...
          </span>
          <span v-else class="flex items-center justify-center gap-2">
            Verifikasi &amp; Masuk
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M5 12h14m-6-6 6 6-6 6" />
            </svg>
          </span>
        </button>

        <!-- Links bawah -->
        <div class="flex items-center justify-between mt-4 px-1">
          <button
            type="button"
            class="text-xs font-medium text-green-100 hover:text-white hover:underline transition-colors"
          >
            Lupa PIN Kasir?
          </button>
          <button
            type="button"
            @click="logout"
            class="text-xs font-medium text-green-100 hover:text-white hover:underline transition-colors"
          >
            ← Keluar
          </button>
        </div>
      </div>

      <p class="relative text-center text-xs text-green-50/90 mt-5">
        POS Restaurant Management System &bull; v1.0
      </p>
    </div>
  </div>
</template>

<style scoped>
.pin-page {
  background: #fdf0cf;
  font-family: 'Poppins', ui-sans-serif, system-ui, sans-serif;
}

/* Bukit hijau melengkung di bawah (sama seperti halaman login) */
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
.pin-card {
  background: #1b5e20;
  box-shadow: 0 24px 40px -8px rgba(0, 0, 0, 0.45), 0 8px 16px rgba(0, 0, 0, 0.2);
}

/* Wadah titik PIN */
.dots-wrap {
  background: rgba(0, 0, 0, 0.22);
  border: 1px solid rgba(255, 255, 255, 0.08);
}

/* Tombol numpad dengan efek timbul */
.key {
  background: #2e6b3a;
  box-shadow: 0 4px 0 #154a1d, 0 8px 10px rgba(0, 0, 0, 0.18);
  transition: transform 0.08s, box-shadow 0.08s, background-color 0.15s;
}
.key:hover {
  background: #357a43;
}
.key:active {
  transform: translateY(3px);
  box-shadow: 0 1px 0 #154a1d, 0 3px 4px rgba(0, 0, 0, 0.18);
}
.key:focus-visible {
  outline: 2px solid #fff;
  outline-offset: 2px;
}

/* Tombol hapus semua */
.key-clear {
  background: #ffe1e1;
  color: #ef4444;
  box-shadow: 0 4px 0 #d9a7a7, 0 8px 10px rgba(0, 0, 0, 0.18);
}
.key-clear:hover {
  background: #ffd0d0;
}
.key-clear:active {
  box-shadow: 0 1px 0 #d9a7a7, 0 3px 4px rgba(0, 0, 0, 0.18);
}
</style>