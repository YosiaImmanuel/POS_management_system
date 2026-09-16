<script setup lang="ts">
const { user, fetchMe, logout, can, apiBase, token } = useAuth()

const supervisorPin = ref('')
const supervisorResult = ref<{ success: boolean; message: string; name?: string } | null>(null)
const showSupervisorModal = ref(false)

onMounted(async () => {
  await fetchMe()
  if (!user.value) {
    navigateTo('/login')
  }
})

const handleVerifySupervisor = async () => {
  supervisorResult.value = null
  try {
    const res = await $fetch<{
      success: boolean
      message: string
      data: { supervisor_name: string }
    }>(`${apiBase}/auth/verify-supervisor`, {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${token.value}`,
      },
      body: {
        pin: supervisorPin.value,
        outlet_id: user.value?.active_outlet?.id,
      },
    })
    supervisorResult.value = {
      success: true,
      message: 'Otorisasi Berhasil!',
      name: res.data.supervisor_name,
    }
  } catch (err: any) {
    supervisorResult.value = {
      success: false,
      message: err.data?.message || 'PIN supervisor tidak valid.',
    }
  }
}
</script>

<template>
  <div style="padding: 24px; max-width: 1000px; margin: 0 auto;">
    <!-- Top Header Navbar -->
    <div style="display: flex; justify-content: space-between; align-items: center; background: white; padding: 16px 20px; border-radius: 8px; border: 1px solid #e2e8f0; margin-bottom: 24px;">
      <div>
        <h1 style="font-size: 20px; font-weight: bold; margin: 0 0 4px;">POS Multibranch Platform</h1>
        <p style="margin: 0; font-size: 13px; color: #64748b;">
          Organisasi: <strong>{{ user?.organization ? user.organization.name : 'Pusat' }}</strong>
          <span style="margin: 0 8px;">•</span>
          Outlet Aktif: <span style="background: #e0f2fe; color: #0284c7; padding: 2px 8px; border-radius: 4px; font-weight: 600;">{{ user?.active_outlet?.name || 'Semua Outlet' }}</span>
        </p>
      </div>

      <div style="display: flex; align-items: center; gap: 12px;">
        <div style="text-align: right;">
          <div style="font-weight: 600; font-size: 14px;">{{ user?.name }}</div>
          <div style="font-size: 12px; color: #64748b;">Role: {{ user?.roles?.join(', ') }}</div>
        </div>
        <button
          type="button"
          @click="logout"
          style="background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; padding: 8px 14px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer;"
        >
          Logout
        </button>
      </div>
    </div>

    <!-- Modul Fase 0 Navigasi Card Grid -->
    <h2 style="font-size: 16px; font-weight: bold; margin-bottom: 12px; color: #334155;">Menu Fondasi & Administrasi (Fase 0)</h2>
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px; margin-bottom: 32px;">
      
      <!-- Card 1: Outlets -->
      <NuxtLink to="/admin/outlets" style="text-decoration: none; color: inherit;">
        <div style="background: white; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; cursor: pointer; transition: transform 0.1s; height: 100%; box-sizing: border-box;">
          <div style="font-size: 24px; margin-bottom: 8px;">🏢</div>
          <h3 style="font-size: 16px; font-weight: 600; margin: 0 0 6px;">Manajemen Outlet & Cabang</h3>
          <p style="font-size: 13px; color: #64748b; margin: 0;">Kelola daftar cabang, alamat, timezone, konfigurasi pajak, dan jam buka (FRD-02).</p>
        </div>
      </NuxtLink>

      <!-- Card 2: Users & Roles -->
      <NuxtLink to="/admin/users" style="text-decoration: none; color: inherit;">
        <div style="background: white; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; cursor: pointer; transition: transform 0.1s; height: 100%; box-sizing: border-box;">
          <div style="font-size: 24px; margin-bottom: 8px;">👥</div>
          <h3 style="font-size: 16px; font-weight: 600; margin: 0 0 6px;">Pengguna, Role & Hak Akses</h3>
          <p style="font-size: 13px; color: #64748b; margin: 0;">Daftar staf, matriks RBAC permissions, dan batasan outlet scope (FRD-01 & FRD-03).</p>
        </div>
      </NuxtLink>

      <!-- Card 3: Devices & Registers -->
      <NuxtLink to="/admin/devices" style="text-decoration: none; color: inherit;">
        <div style="background: white; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; cursor: pointer; transition: transform 0.1s; height: 100%; box-sizing: border-box;">
          <div style="font-size: 24px; margin-bottom: 8px;">💻</div>
          <h3 style="font-size: 16px; font-weight: 600; margin: 0 0 6px;">Perangkat & Kasir Register</h3>
          <p style="font-size: 13px; color: #64748b; margin: 0;">Kelola nomor register, aktivasi pairing code terminal kasir POS, dan printer (FRD-19).</p>
        </div>
      </NuxtLink>

      <!-- Card 4: Terminal POS Quick Launch -->
      <NuxtLink to="/pos/login" style="text-decoration: none; color: inherit;">
        <div style="background: #0f172a; color: white; border-radius: 8px; padding: 20px; cursor: pointer; transition: transform 0.1s; height: 100%; box-sizing: border-box;">
          <div style="font-size: 24px; margin-bottom: 8px;">⚡</div>
          <h3 style="font-size: 16px; font-weight: 600; margin: 0 0 6px;">Buka Terminal Kasir POS</h3>
          <p style="font-size: 13px; color: #94a3b8; margin: 0;">Masuk ke antarmuka kasir cepat menggunakan numpad PIN 6 digit.</p>
        </div>
      </NuxtLink>
    </div>

    <!-- Test Otorisasi PIN Supervisor (SC-AUTH-02) -->
    <div style="background: white; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px;">
      <h3 style="font-size: 15px; font-weight: 600; margin: 0 0 8px;">Uji Coba Autentikasi Berlapis / PIN Supervisor (SC-AUTH-02)</h3>
      <p style="font-size: 13px; color: #64748b; margin: 0 0 14px;">
        Verifikasi otorisasi supervisor untuk aksi sensitif (void/refund). Coba masukkan PIN Store Manager: <code>112233</code>.
      </p>

      <div style="display: flex; gap: 10px; max-width: 400px;">
        <input
          v-model="supervisorPin"
          type="password"
          maxlength="6"
          placeholder="PIN Supervisor (6 digit)"
          style="flex: 1; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 14px;"
        />
        <button
          type="button"
          @click="handleVerifySupervisor"
          style="background: #0284c7; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer;"
        >
          Otorisasi
        </button>
      </div>

      <div v-if="supervisorResult" :style="{
        marginTop: '12px',
        padding: '10px 14px',
        borderRadius: '6px',
        fontSize: '13px',
        background: supervisorResult.success ? '#dcfce7' : '#fee2e2',
        color: supervisorResult.success ? '#15803d' : '#b91c1c',
      }">
        <strong>{{ supervisorResult.message }}</strong>
        <span v-if="supervisorResult.name"> Disetujui oleh: {{ supervisorResult.name }}</span>
      </div>
    </div>
  </div>
</template>
