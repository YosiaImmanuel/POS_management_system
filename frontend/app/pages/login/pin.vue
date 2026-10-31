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

const handleKeydown = (e: KeyboardEvent) => {
  if (loading.value) return
  if (e.key >= '0' && e.key <= '9') {
    e.preventDefault()
    appendPin(e.key)
  } else if (e.key === 'Backspace') {
    e.preventDefault()
    backspace()
  } else if (e.key === 'Delete' || e.key === 'Escape') {
    e.preventDefault()
    clearPin()
  } else if (e.key === 'Enter') {
    e.preventDefault()
    handleVerifyPin()
  }
}

onMounted(() => {
  if (!token.value) {
    navigateTo('/login')
    return
  }
  // [OOS-001] Role KDS Display tidak memakai PIN; langsung ke layar display.
  if ((user.value?.roles || []).includes('KDS_DISPLAY')) {
    navigateTo('/kds/display')
    return
  }
  window.addEventListener('keydown', handleKeydown)
})

onBeforeUnmount(() => {
  window.removeEventListener('keydown', handleKeydown)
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
    // [OOS-001] Role KDS Display langsung ke layar display.
    if (roles.includes('KDS_DISPLAY')) {
      navigateTo('/kds/display')
      return
    }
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
  <div class="pin-page min-h-screen flex flex-col lg:flex-row select-none">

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
          Genzys <span class="text-teal-300">POS</span>
        </p>
        <p class="hidden lg:block text-xs text-teal-100/80 mt-1">
          Platform Manajemen Restoran &amp; Kasir
        </p>
        <p class="hidden lg:block text-[11px] text-teal-100/60 mt-6">
          POS Restaurant Management System &bull; v1.0
        </p>
      </div>
    </aside>

    <!-- Panel kanan: form PIN -->
    <main class="flex-1 bg-white flex items-center justify-center px-6 py-10">
      <div class="w-full max-w-sm text-center">

        <!-- Header -->
        <h1 class="text-2xl font-semibold text-slate-900 tracking-tight">
          Masukkan PIN Anda
        </h1>
        <p class="text-sm text-slate-500 mt-2 leading-relaxed">
          Masukkan 6 digit PIN untuk memverifikasi bahwa ini benar-benar Anda.
        </p>

        <!-- Error -->
        <div
          v-if="errorMessage"
          role="alert"
          class="flex items-center gap-2 bg-rose-50 border border-rose-200 text-rose-700 text-sm p-3 rounded-xl mt-5 text-left"
        >
          <span>⚠️</span>
          <span>{{ errorMessage }}</span>
        </div>

        <!-- PIN Dots Indicator -->
        <div class="flex justify-center items-center gap-4 mt-7 mb-8" aria-live="polite">
          <span
            v-for="i in 6"
            :key="i"
            class="dot w-3 h-3 rounded-full transition-all duration-200"
            :class="i <= pin.length ? 'dot-filled scale-110' : 'dot-empty'"
          />
        </div>

        <!-- Numpad -->
        <div class="grid grid-cols-3 gap-x-5 gap-y-4 justify-items-center mx-auto max-w-[15rem] mb-8">
          <button
            v-for="n in ['1', '2', '3', '4', '5', '6', '7', '8', '9']"
            :key="n"
            type="button"
            @click="appendPin(n)"
            class="key"
          >
            {{ n }}
          </button>

          <!-- Clear -->
          <button
            type="button"
            @click="clearPin"
            aria-label="Hapus semua"
            class="key key-clear"
          >
            C
          </button>

          <!-- 0 -->
          <button type="button" @click="appendPin('0')" class="key">
            0
          </button>

          <!-- Backspace -->
          <button
            type="button"
            @click="backspace"
            aria-label="Hapus satu digit"
            class="key key-back"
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
          class="verify-btn w-full max-w-[15rem] mx-auto py-3 rounded-full text-sm font-semibold text-white transition-all active:scale-[0.98] disabled:opacity-50 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-teal-600"
        >
          <span v-if="loading" class="flex items-center justify-center gap-2">
            <span class="w-4 h-4 border-2 border-white/40 border-t-white rounded-full animate-spin inline-block"></span>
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
        <div class="flex flex-col items-center gap-2 mt-6">
          <button
            type="button"
            @click="logout"
            class="text-xs font-medium text-teal-800 hover:underline transition-colors"
          >
            ← Keluar
          </button>
        </div>
      </div>
    </main>
  </div>
</template>

<style scoped>
.pin-page {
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

/* Titik indikator PIN */
.dot-filled {
  background: #0b5d63;
  border: 2px solid #0b5d63;
}
.dot-empty {
  background: transparent;
  border: 2px solid #8fbfc2;
}

/* Tombol numpad bulat */
.key {
  width: 4rem;
  height: 4rem;
  border-radius: 9999px;
  display: grid;
  place-items: center;
  font-size: 1.25rem;
  font-weight: 600;
  color: #0f2f33;
  background: #eaf3f3;
  border: 1px solid #d3e5e6;
  cursor: pointer;
  transition: transform 0.08s, background-color 0.15s, box-shadow 0.15s;
}
.key:hover {
  background: #dcebec;
}
.key:active {
  transform: scale(0.94);
  background: #cfe3e4;
}
.key:focus-visible {
  outline: 2px solid #0b5d63;
  outline-offset: 2px;
}

/* Tombol hapus semua */
.key-clear {
  background: #fff1e6;
  border-color: #ffd9bd;
  color: #ea580c;
  font-size: 1.1rem;
}
.key-clear:hover {
  background: #ffe6d1;
}
.key-clear:active {
  background: #ffdcc0;
}

/* Tombol backspace: tanpa latar, seperti referensi */
.key-back {
  background: transparent;
  border-color: transparent;
  color: #0f2f33;
}
.key-back:hover {
  background: #eaf3f3;
}

/* Tombol verifikasi */
.verify-btn {
  background: #0b5d63;
  box-shadow: 0 8px 16px -6px rgba(11, 93, 99, 0.55);
}
.verify-btn:hover:not(:disabled) {
  background: #084c51;
}
</style>