<script setup lang="ts">
definePageMeta({ layout: false })

const { user, token, verifyMyPin, loading, logout } = useAuth()

const pin = ref('')
const errorMessage = ref('')
const showDemoPin = ref(false)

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

const fillDemoPin = (p: string) => {
  pin.value = p
  handleVerifyPin()
}

// First letter of user's name for avatar
const avatarInitial = computed(() => {
  const name = user.value?.name || ''
  return name.charAt(0).toUpperCase() || '?'
})
</script>

<template>
  <div
    class="min-h-screen flex items-center justify-center p-4 select-none"
    style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);"
  >
    <!-- Background decoration -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
      <div class="absolute -top-40 -right-40 w-80 h-80 rounded-full opacity-10" style="background: radial-gradient(circle, #3b82f6, transparent)"></div>
      <div class="absolute -bottom-40 -left-40 w-80 h-80 rounded-full opacity-10" style="background: radial-gradient(circle, #6366f1, transparent)"></div>
    </div>

    <div class="relative w-full max-w-sm">
      <div class="bg-white rounded-3xl shadow-2xl p-8 border border-slate-100">

        <!-- Header: Avatar + Name + Role -->
        <div class="flex flex-col items-center text-center mb-6">
          <!-- Avatar circle with initial -->
          <div
            class="w-16 h-16 rounded-full flex items-center justify-center mb-3 text-2xl font-black text-white shadow-lg"
            style="background: linear-gradient(135deg, #2563eb, #4f46e5);"
          >
            {{ avatarInitial }}
          </div>
          <h1 class="text-xl font-black text-slate-900 leading-tight">
            Verifikasi PIN
          </h1>
          <p class="text-sm text-slate-500 mt-1">
            Halo, <strong class="text-slate-700">{{ user?.name || 'Pengguna' }}</strong>
          </p>
          <span class="mt-2 inline-block px-3 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-500 uppercase tracking-wide">
            {{ user?.roles?.join(' · ') || 'Staff' }}
          </span>
        </div>

        <!-- Error -->
        <div
          v-if="errorMessage"
          class="flex items-center gap-2 bg-rose-50 border border-rose-200 text-rose-700 text-sm p-3 rounded-xl mb-4"
        >
          <span>⚠️</span>
          <span>{{ errorMessage }}</span>
        </div>

        <!-- PIN Dots Indicator -->
        <div class="flex justify-center gap-3 mb-6">
          <span
            v-for="i in 6"
            :key="i"
            class="w-3 h-3 rounded-full transition-all duration-200"
            :class="i <= pin.length ? 'scale-125' : 'bg-slate-200'"
            :style="i <= pin.length ? 'background: linear-gradient(135deg, #2563eb, #4f46e5); box-shadow: 0 0 8px rgba(59,130,246,0.5);' : ''"
          />
        </div>

        <!-- Numpad -->
        <div class="grid grid-cols-3 gap-3 mb-4">
          <button
            v-for="n in ['1', '2', '3', '4', '5', '6', '7', '8', '9']"
            :key="n"
            type="button"
            @click="appendPin(n)"
            class="bg-slate-50 hover:bg-slate-100 active:bg-blue-50 active:scale-95 text-slate-800 font-bold text-xl py-4 rounded-2xl border border-slate-200 transition-all cursor-pointer shadow-sm"
          >
            {{ n }}
          </button>

          <!-- Clear -->
          <button
            type="button"
            @click="clearPin"
            class="bg-rose-50 hover:bg-rose-100 active:scale-95 text-rose-500 font-bold text-sm py-4 rounded-2xl border border-rose-200 transition-all cursor-pointer"
          >
            C
          </button>

          <!-- 0 -->
          <button
            type="button"
            @click="appendPin('0')"
            class="bg-slate-50 hover:bg-slate-100 active:bg-blue-50 active:scale-95 text-slate-800 font-bold text-xl py-4 rounded-2xl border border-slate-200 transition-all cursor-pointer shadow-sm"
          >
            0
          </button>

          <!-- Backspace -->
          <button
            type="button"
            @click="backspace"
            class="bg-slate-50 hover:bg-slate-100 active:scale-95 text-slate-500 font-bold text-xl py-4 rounded-2xl border border-slate-200 transition-all cursor-pointer"
          >
            ⌫
          </button>
        </div>

        <!-- Verify Button -->
        <button
          type="button"
          :disabled="pin.length !== 6 || loading"
          @click="handleVerifyPin"
          class="w-full py-3.5 rounded-xl text-sm font-bold text-white transition-all active:scale-95 disabled:opacity-40 disabled:cursor-not-allowed shadow-md"
          style="background: linear-gradient(135deg, #2563eb, #4f46e5);"
        >
          <span v-if="loading" class="flex items-center justify-center gap-2">
            <span class="w-4 h-4 border-2 border-white/30 border-t-white rounded-full animate-spin inline-block"></span>
            Memverifikasi...
          </span>
          <span v-else>Verifikasi &amp; Masuk →</span>
        </button>

        <!-- Demo PIN Toggle -->
        <div class="mt-5 pt-4 border-t border-slate-100">
          <div class="text-center">
            <button
              type="button"
              @click="showDemoPin = !showDemoPin"
              class="text-xs font-semibold text-blue-600 hover:text-blue-700 transition-colors"
            >
              {{ showDemoPin ? '▾ Sembunyikan Demo PIN' : '▸ Lihat Demo PIN' }}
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
            <div v-if="showDemoPin" class="mt-3 p-3 bg-slate-50 border border-slate-200 rounded-xl space-y-1.5">
              <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-2">Klik untuk langsung masuk:</p>

              <button
                type="button"
                @click="fillDemoPin('998877')"
                class="w-full flex items-center justify-between p-2.5 rounded-lg bg-white border border-slate-200 hover:border-blue-400 text-xs transition-all cursor-pointer"
              >
                <span class="font-medium text-slate-700">🧑‍💼 Kasir (Siti Rahma)</span>
                <code class="font-mono font-black text-blue-600 bg-blue-50 px-2 py-0.5 rounded">998877</code>
              </button>

              <button
                type="button"
                @click="fillDemoPin('112233')"
                class="w-full flex items-center justify-between p-2.5 rounded-lg bg-white border border-slate-200 hover:border-blue-400 text-xs transition-all cursor-pointer"
              >
                <span class="font-medium text-slate-700">👔 Manager (Budi Santoso)</span>
                <code class="font-mono font-black text-blue-600 bg-blue-50 px-2 py-0.5 rounded">112233</code>
              </button>

              <button
                type="button"
                @click="fillDemoPin('123456')"
                class="w-full flex items-center justify-between p-2.5 rounded-lg bg-white border border-slate-200 hover:border-blue-400 text-xs transition-all cursor-pointer"
              >
                <span class="font-medium text-slate-700">🛡️ Superadmin HQ</span>
                <code class="font-mono font-black text-blue-600 bg-blue-50 px-2 py-0.5 rounded">123456</code>
              </button>
            </div>
          </transition>

          <!-- Logout link -->
          <div class="text-center mt-3">
            <button
              type="button"
              @click="logout"
              class="text-[11px] text-slate-400 hover:text-rose-500 transition-colors"
            >
              ← Ganti Akun / Keluar
            </button>
          </div>
        </div>
      </div>

      <p class="text-center text-xs text-slate-500 mt-5">
        POS Restaurant Management System &bull; v1.0
      </p>
    </div>
  </div>
</template>
