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
    setTimeout(() => {
      navigateTo('/')
    }, 800)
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
  <div style="display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; background: #0f172a;">
    <div style="background: #1e293b; color: white; padding: 32px; border-radius: 12px; width: 100%; max-width: 400px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.5); text-align: center;">
      <h1 style="font-size: 22px; font-weight: bold; margin: 0 0 6px;">Terminal Kasir POS</h1>
      <p style="color: #94a3b8; font-size: 13px; margin: 0 0 16px;">Device ID: {{ deviceUid }}</p>

      <div v-if="errorMessage" style="background: #ef444422; color: #f87171; border: 1px solid #ef444455; padding: 10px; border-radius: 6px; font-size: 13px; margin-bottom: 12px;">
        {{ errorMessage }}
      </div>

      <div v-if="statusMessage" style="background: #10b98122; color: #34d399; border: 1px solid #10b98155; padding: 10px; border-radius: 6px; font-size: 13px; margin-bottom: 12px;">
        {{ statusMessage }}
      </div>

      <!-- PIN Display Dots -->
      <div style="display: flex; justify-content: center; gap: 12px; margin: 20px 0;">
        <span
          v-for="i in 6"
          :key="i"
          :style="{
            width: '16px',
            height: '16px',
            borderRadius: '50%',
            background: i <= pin.length ? '#38bdf8' : '#334155',
            transition: 'background 0.15s ease'
          }"
        />
      </div>

      <!-- Numpad Grid -->
      <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 12px; margin-bottom: 20px;">
        <button
          v-for="n in ['1', '2', '3', '4', '5', '6', '7', '8', '9']"
          :key="n"
          type="button"
          @click="appendPin(n)"
          style="background: #334155; color: white; border: none; font-size: 24px; font-weight: 600; padding: 16px 0; border-radius: 8px; cursor: pointer;"
        >
          {{ n }}
        </button>
        <button
          type="button"
          @click="clearPin"
          style="background: #475569; color: #fca5a5; border: none; font-size: 16px; font-weight: 600; padding: 16px 0; border-radius: 8px; cursor: pointer;"
        >
          C
        </button>
        <button
          type="button"
          @click="appendPin('0')"
          style="background: #334155; color: white; border: none; font-size: 24px; font-weight: 600; padding: 16px 0; border-radius: 8px; cursor: pointer;"
        >
          0
        </button>
        <button
          type="button"
          @click="backspace"
          style="background: #475569; color: white; border: none; font-size: 18px; font-weight: 600; padding: 16px 0; border-radius: 8px; cursor: pointer;"
        >
          ⌫
        </button>
      </div>

      <button
        type="button"
        :disabled="pin.length !== 6 || loading"
        @click="handlePosLogin"
        style="width: 100%; background: #0284c7; color: white; border: none; padding: 14px; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; opacity: pin.length === 6 ? 1 : 0.5;"
      >
        {{ loading ? 'Masuk...' : 'Buka Kasir' }}
      </button>

      <div style="margin-top: 20px; padding-top: 14px; border-top: 1px solid #334155; display: flex; justify-content: center; gap: 8px;">
        <button type="button" @click="setCashierPin('998877')" style="font-size: 11px; background: #334155; color: #cbd5e1; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer;">
          Demo PIN Kasir: 998877
        </button>
        <button type="button" @click="setCashierPin('112233')" style="font-size: 11px; background: #334155; color: #cbd5e1; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer;">
          Demo PIN Manager: 112233
        </button>
      </div>

      <div style="margin-top: 16px;">
        <NuxtLink to="/login" style="font-size: 13px; color: #38bdf8; text-decoration: none;">
          &larr; Kembali ke Login Backoffice Web
        </NuxtLink>
      </div>
    </div>
  </div>
</template>
