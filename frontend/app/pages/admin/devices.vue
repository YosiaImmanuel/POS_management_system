<script setup lang="ts">
const { token, apiBase, user, can } = useAuth()

const devices = ref<any[]>([])
const registers = ref<any[]>([])
const loading = ref(true)
const activeOutletId = ref<number | null>(null)

const newRegisterNumber = ref('')
const newRegisterName = ref('')
const newDeviceName = ref('')
const selectedRegisterId = ref<number | null>(null)
const generatedPairingCode = ref<string | null>(null)

const fetchOutletData = async () => {
  if (!activeOutletId.value) return
  loading.value = true
  try {
    const [devicesRes, registersRes] = await Promise.all([
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/outlets/${activeOutletId.value}/devices`, {
        headers: { Authorization: `Bearer ${token.value}` },
      }),
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/outlets/${activeOutletId.value}/registers`, {
        headers: { Authorization: `Bearer ${token.value}` },
      }),
    ])
    devices.value = devicesRes.data
    registers.value = registersRes.data
  } catch (err) {
    console.error(err)
  } finally {
    loading.value = false
  }
}

const handleCreateRegister = async () => {
  if (!newRegisterNumber.value || !newRegisterName.value) return
  try {
    await $fetch(`${apiBase}/outlets/${activeOutletId.value}/registers`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${token.value}` },
      body: {
        register_number: newRegisterNumber.value,
        name: newRegisterName.value,
      },
    })
    newRegisterNumber.value = ''
    newRegisterName.value = ''
    await fetchOutletData()
  } catch (err: any) {
    alert(err.data?.message || 'Gagal membuat register.')
  }
}

const handleGeneratePairingCode = async () => {
  if (!newDeviceName.value) return
  try {
    const res = await $fetch<{
      success: boolean
      data: { pairing_code: string; expires_at: string }
    }>(`${apiBase}/outlets/${activeOutletId.value}/devices/pairing-code`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${token.value}` },
      body: {
        device_name: newDeviceName.value,
        register_id: selectedRegisterId.value,
        platform: 'WEB',
      },
    })
    generatedPairingCode.value = res.data.pairing_code
    newDeviceName.value = ''
    await fetchOutletData()
  } catch (err: any) {
    alert(err.data?.message || 'Gagal membuat pairing code.')
  }
}

onMounted(async () => {
  activeOutletId.value = user.value?.active_outlet?.id || 1
  await fetchOutletData()
})
</script>

<template>
  <div style="padding: 24px; max-width: 1000px; margin: 0 auto;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
      <div>
        <NuxtLink to="/" style="font-size: 13px; color: #2563eb; text-decoration: none;">&larr; Kembali ke Dashboard</NuxtLink>
        <h1 style="font-size: 20px; font-weight: bold; margin: 6px 0 0;">Perangkat & Kasir Register (FRD-19)</h1>
      </div>
    </div>

    <!-- Generated Pairing Code Alert -->
    <div v-if="generatedPairingCode" style="background: #f0fdf4; border: 2px dashed #22c55e; padding: 20px; border-radius: 8px; margin-bottom: 24px; text-align: center;">
      <h3 style="font-size: 16px; font-weight: bold; color: #15803d; margin: 0 0 6px;">Kode Aktivasi Perangkat Baru Berhasil Dibuat:</h3>
      <div style="font-size: 36px; font-family: monospace; font-weight: 800; letter-spacing: 6px; color: #166534; margin: 8px 0;">
        {{ generatedPairingCode }}
      </div>
      <p style="font-size: 12px; color: #64748b; margin: 0;">
        Masukkan kode ini di mesin kasir pada menu <code>/pos/setup/pairing</code>. Berlaku selama 15 menit.
      </p>
      <button type="button" @click="generatedPairingCode = null" style="margin-top: 12px; font-size: 12px; background: #e2e8f0; border: none; padding: 4px 12px; border-radius: 4px; cursor: pointer;">
        Tutup
      </button>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; margin-bottom: 24px;">
      <!-- Card Buat Register Kasir — butuh device:manage -->
      <div
        v-if="can('device:manage')"
        style="background: white; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px;"
      >
        <h2 style="font-size: 16px; font-weight: 600; margin: 0 0 12px;">+ Tambah Nomor Kasir (Register)</h2>
        <div style="display: flex; gap: 8px; margin-bottom: 8px;">
          <input v-model="newRegisterNumber" placeholder="No (REG-02)" style="width: 100px; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
          <input v-model="newRegisterName" placeholder="Nama Kasir (Kasir Bar)" style="flex: 1; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
          <button type="button" @click="handleCreateRegister" style="background: #2563eb; color: white; border: none; padding: 8px 14px; border-radius: 4px; font-weight: 600; cursor: pointer;">
            Tambah
          </button>
        </div>
        <div style="margin-top: 14px;">
          <div style="font-size: 12px; font-weight: 600; color: #64748b; margin-bottom: 6px;">Register Terdaftar:</div>
          <div v-for="reg in registers" :key="reg.id" style="font-size: 13px; padding: 6px 10px; background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 4px; margin-bottom: 4px; display: flex; justify-content: space-between;">
            <span><strong>{{ reg.register_number }}</strong> - {{ reg.name }}</span>
            <span style="color: #16a34a; font-size: 12px;">Aktif</span>
          </div>
        </div>
      </div>

      <!-- Card Pairing Perangkat POS Baru — butuh device:pair -->
      <div
        v-if="can('device:pair')"
        style="background: white; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px;"
      >
        <h2 style="font-size: 16px; font-weight: 600; margin: 0 0 12px;">🔗 Aktivasi Perangkat Baru (Pairing)</h2>
        <div style="margin-bottom: 10px;">
          <label style="display: block; font-size: 12px; margin-bottom: 4px;">Nama Perangkat Mesin</label>
          <input v-model="newDeviceName" placeholder="Misal: Tablet Kasir 1" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
        </div>
        <div style="margin-bottom: 12px;">
          <label style="display: block; font-size: 12px; margin-bottom: 4px;">Ikat ke Kasir Register (Opsional)</label>
          <select v-model="selectedRegisterId" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;">
            <option :value="null">-- Tanpa Register Khusus --</option>
            <option v-for="reg in registers" :key="reg.id" :value="reg.id">
              {{ reg.register_number }} ({{ reg.name }})
            </option>
          </select>
        </div>
        <button
          type="button"
          @click="handleGeneratePairingCode"
          style="width: 100%; background: #059669; color: white; border: none; padding: 10px; border-radius: 6px; font-weight: 600; cursor: pointer;"
        >
          Generate Kode Pairing
        </button>
      </div>
    </div>

    <!-- Devices Table -->
    <div style="background: white; border-radius: 8px; border: 1px solid #e2e8f0; overflow: hidden;">
      <div style="padding: 14px 16px; border-bottom: 1px solid #e2e8f0; font-weight: 600; font-size: 15px;">
        Daftar Terminal Kasir Terdaftar (Outlet Ini)
      </div>
      <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 14px;">
        <thead style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
          <tr>
            <th style="padding: 12px 16px; font-weight: 600;">Device Name & UID</th>
            <th style="padding: 12px 16px; font-weight: 600;">Register Terkait</th>
            <th style="padding: 12px 16px; font-weight: 600;">Platform / Versi</th>
            <th style="padding: 12px 16px; font-weight: 600;">Heartbeat Terakhir</th>
            <th style="padding: 12px 16px; font-weight: 600;">Status</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading">
            <td colspan="5" style="padding: 24px; text-align: center; color: #64748b;">Memuat data perangkat...</td>
          </tr>
          <tr v-else-if="devices.length === 0">
            <td colspan="5" style="padding: 24px; text-align: center; color: #64748b;">Belum ada perangkat terdaftar.</td>
          </tr>
          <tr v-for="dev in devices" :key="dev.id" style="border-bottom: 1px solid #f1f5f9;">
            <td style="padding: 12px 16px;">
              <div style="font-weight: 600;">{{ dev.device_name }}</div>
              <div style="font-size: 11px; font-family: monospace; color: #64748b;">{{ dev.device_uid }}</div>
            </td>
            <td style="padding: 12px 16px;">
              {{ dev.register ? `${dev.register.register_number} (${dev.register.name})` : '-' }}
            </td>
            <td style="padding: 12px 16px;">
              {{ dev.platform }} (v{{ dev.app_version || '1.0' }})
            </td>
            <td style="padding: 12px 16px; font-size: 12px; color: #64748b;">
              {{ dev.last_heartbeat_at ? new Date(dev.last_heartbeat_at).toLocaleTimeString() : 'Belum pernah' }}
            </td>
            <td style="padding: 12px 16px;">
              <span :style="{
                background: dev.status === 'ACTIVE' ? '#dcfce7' : '#fef3c7',
                color: dev.status === 'ACTIVE' ? '#166534' : '#b45309',
                padding: '3px 8px',
                borderRadius: '4px',
                fontSize: '12px',
                fontWeight: '600'
              }">
                {{ dev.status }}
              </span>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
