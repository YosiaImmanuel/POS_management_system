<script setup lang="ts">
const { login, loading } = useAuth()

const identifier = ref('admin@pos.com')
const password = ref('password123')
const errorMessage = ref('')

const handleLogin = async () => {
  errorMessage.value = ''
  const res = await login(identifier.value, password.value)
  if (res.success) {
    navigateTo('/')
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
  <div style="display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 20px;">
    <div style="background: white; padding: 32px; border-radius: 8px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); width: 100%; max-width: 420px; border: 1px solid #e2e8f0;">
      <div style="text-align: center; margin-bottom: 24px;">
        <h1 style="font-size: 24px; font-weight: bold; margin: 0 0 8px;">POS Multibranch</h1>
        <p style="color: #64748b; font-size: 14px; margin: 0;">Backoffice & Store Management</p>
      </div>

      <div v-if="errorMessage" style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 12px; border-radius: 6px; font-size: 14px; margin-bottom: 16px;">
        {{ errorMessage }}
      </div>

      <form @submit.prevent="handleLogin">
        <div style="margin-bottom: 16px;">
          <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 6px;">Email atau Username</label>
          <input
            v-model="identifier"
            type="text"
            required
            style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; box-sizing: border-box;"
          />
        </div>

        <div style="margin-bottom: 20px;">
          <label style="display: block; font-size: 14px; font-weight: 500; margin-bottom: 6px;">Password</label>
          <input
            v-model="password"
            type="password"
            required
            style="width: 100%; padding: 10px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px; box-sizing: border-box;"
          />
        </div>

        <button
          type="submit"
          :disabled="loading"
          style="width: 100%; background: #2563eb; color: white; border: none; padding: 12px; border-radius: 6px; font-size: 16px; font-weight: 600; cursor: pointer;"
        >
          {{ loading ? 'Memproses...' : 'Masuk' }}
        </button>
      </form>

      <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid #f1f5f9;">
        <p style="font-size: 12px; color: #64748b; margin-bottom: 8px; font-weight: 600;">Akun Demo Cepat:</p>
        <div style="display: flex; gap: 6px; flex-wrap: wrap;">
          <button type="button" @click="fillCredential('admin@pos.com')" style="padding: 6px 10px; font-size: 12px; border: 1px solid #cbd5e1; border-radius: 4px; background: #f8fafc; cursor: pointer;">
            Superadmin HQ
          </button>
          <button type="button" @click="fillCredential('manager@pos.com')" style="padding: 6px 10px; font-size: 12px; border: 1px solid #cbd5e1; border-radius: 4px; background: #f8fafc; cursor: pointer;">
            Store Manager
          </button>
          <button type="button" @click="fillCredential('cashier@pos.com')" style="padding: 6px 10px; font-size: 12px; border: 1px solid #cbd5e1; border-radius: 4px; background: #f8fafc; cursor: pointer;">
            Kasir
          </button>
        </div>
      </div>

      <div style="margin-top: 16px; text-align: center;">
        <NuxtLink to="/pos/login" style="font-size: 13px; color: #2563eb; text-decoration: none;">
          Beralih ke Layar Kasir POS (PIN Login) &rarr;
        </NuxtLink>
      </div>
    </div>
  </div>
</template>
