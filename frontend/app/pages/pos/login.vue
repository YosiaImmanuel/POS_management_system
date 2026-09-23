<script setup lang="ts">
const { posLogin, loading } = useAuth()

const deviceUid = ref('DEV-POS-001')
const pin = ref('')
const errorMessage = ref('')
const statusMessage = ref('')

const appendPin = (digit: string) => {
  if (pin.value.length < 6) {
    pin.value += digit
  }
}

const clearPin = () => {
  pin.value = ''
}

const backspace = () => {
  pin.value = pin.value.slice(0, -1)
}

const handlePosLogin = async () => {
  if (pin.value.length !== 6) {
    errorMessage.value = 'PIN kasir harus 6 digit.'
    return
  }

  errorMessage.value = ''
  statusMessage.value = 'Memverifikasi kasir...'
  const res = await posLogin(deviceUid.value, pin.value)
  if (res.success) {
    statusMessage.value = `Berhasil login: ${res.terminal?.outlet?.name}`
    // Arahkan sesuai peran: staf dapur masuk KDS, lainnya ke terminal kasir
    const roles: string[] = useCookie<any>('auth_user').value?.roles || []
    const destination = roles.includes('KITCHEN_STAFF') ? '/kds' : '/pos'
    setTimeout(() => {
      navigateTo(destination)
    }, 500)
  } else {
    statusMessage.value = ''
    errorMessage.value = res.message
    pin.value = ''
  }
}

const setCashierPin = (p: string) => {
  pin.value = p
}
</script>

<template>
  <div class="min-h-screen bg-slate-950 flex items-center justify-center p-4 touch-manipulation select-none">
    <div class="bg-slate-900 border border-slate-800 text-white rounded-2xl shadow-2xl p-6 sm:p-8 w-full max-w-sm tablet:max-w-md text-center">
      <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-sky-500/10 text-sky-400 mb-3 text-2xl font-bold">
        POS
      </div>
      <h1 class="text-xl sm:text-2xl font-bold tracking-tight text-slate-100">Terminal Kasir POS</h1>
      <p class="text-xs sm:text-sm text-slate-400 mt-1 mb-4">Device ID: <span class="font-mono text-sky-400">{{ deviceUid }}</span></p>

      <!-- Alert Error -->
      <div v-if="errorMessage" class="bg-red-500/10 border border-red-500/30 text-red-400 text-xs sm:text-sm p-3 rounded-lg mb-4">
        {{ errorMessage }}
      </div>

      <!-- Alert Success -->
      <div v-if="statusMessage" class="bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 text-xs sm:text-sm p-3 rounded-lg mb-4">
        {{ statusMessage }}
      </div>

      <!-- PIN Display Dots -->
      <div class="flex justify-center gap-3 sm:gap-4 my-4 sm:my-6">
        <span
          v-for="i in 6"
          :key="i"
          class="w-4 h-4 rounded-full transition-all duration-150"
          :class="i <= pin.length ? 'bg-sky-400 scale-110 shadow-lg shadow-sky-400/50' : 'bg-slate-700'"
        />
      </div>

      <!-- Numpad Grid for Tablet Touchscreen -->
      <div class="grid grid-cols-3 gap-2 sm:gap-3 mb-5">
        <button
          v-for="n in ['1', '2', '3', '4', '5', '6', '7', '8', '9']"
          :key="n"
          type="button"
          @click="appendPin(n)"
          class="bg-slate-800 hover:bg-slate-700 active:bg-sky-600 active:scale-95 text-white font-semibold text-2xl py-4 sm:py-5 rounded-xl transition-all touch-manipulation shadow-sm"
        >
          {{ n }}
        </button>
        <button
          type="button"
          @click="clearPin"
          class="bg-slate-800/80 hover:bg-red-500/20 active:scale-95 text-red-400 font-semibold text-lg py-4 sm:py-5 rounded-xl transition-all touch-manipulation"
        >
          C
        </button>
        <button
          type="button"
          @click="appendPin('0')"
          class="bg-slate-800 hover:bg-slate-700 active:bg-sky-600 active:scale-95 text-white font-semibold text-2xl py-4 sm:py-5 rounded-xl transition-all touch-manipulation shadow-sm"
        >
          0
        </button>
        <button
          type="button"
          @click="backspace"
          class="bg-slate-800/80 hover:bg-slate-700 active:scale-95 text-slate-300 font-semibold text-xl py-4 sm:py-5 rounded-xl transition-all touch-manipulation"
        >
          ⌫
        </button>
      </div>

      <!-- Tombol Submit -->
      <button
        type="button"
        :disabled="pin.length !== 6 || loading"
        @click="handlePosLogin"
        class="w-full bg-sky-600 hover:bg-sky-500 disabled:opacity-40 disabled:cursor-not-allowed text-white font-semibold py-3.5 sm:py-4 rounded-xl transition-all text-base shadow-lg shadow-sky-600/30"
      >
        {{ loading ? 'Memverifikasi...' : 'Buka Kasir' }}
      </button>

      <!-- Demo PIN Buttons -->
      <div class="mt-5 pt-4 border-t border-slate-800 flex flex-wrap justify-center gap-2">
        <button
          type="button"
          @click="setCashierPin('998877')"
          class="text-xs bg-slate-800 hover:bg-slate-700 text-slate-300 px-3 py-1.5 rounded-lg transition"
        >
          Demo PIN Kasir: 998877
        </button>
        <button
          type="button"
          @click="setCashierPin('112233')"
          class="text-xs bg-slate-800 hover:bg-slate-700 text-slate-300 px-3 py-1.5 rounded-lg transition"
        >
          Demo PIN Manager: 112233
        </button>
      </div>

      <div class="mt-4">
        <NuxtLink to="/login" class="text-xs text-sky-400 hover:underline">
          &larr; Kembali ke Login Backoffice Web
        </NuxtLink>
      </div>
    </div>
  </div>
</template>
