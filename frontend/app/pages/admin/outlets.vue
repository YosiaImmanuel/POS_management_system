<script setup lang="ts">
const { token, apiBase } = useAuth()

const outlets = ref<any[]>([])
const loading = ref(true)
const showCreateModal = ref(false)

const form = ref({
  brand_id: 1,
  code: '',
  name: '',
  address: '',
  phone: '',
  tax_rate: 10,
  service_charge_rate: 5,
})

const fetchOutlets = async () => {
  loading.value = true
  try {
    const res = await $fetch<{ success: boolean; data: any[] }>(`${apiBase}/outlets`, {
      headers: { Authorization: `Bearer ${token.value}` },
    })
    outlets.value = res.data
  } catch (err) {
    console.error(err)
  } finally {
    loading.value = false
  }
}

const handleCreate = async () => {
  try {
    await $fetch(`${apiBase}/outlets`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${token.value}` },
      body: form.value,
    })
    showCreateModal.value = false
    form.value = {
      brand_id: 1,
      code: '',
      name: '',
      address: '',
      phone: '',
      tax_rate: 10,
      service_charge_rate: 5,
    }
    await fetchOutlets()
  } catch (err: any) {
    alert(err.data?.message || 'Gagal membuat outlet.')
  }
}

onMounted(() => {
  fetchOutlets()
})
</script>

<template>
  <div style="padding: 24px; max-width: 1000px; margin: 0 auto;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
      <div>
        <NuxtLink to="/" style="font-size: 13px; color: #2563eb; text-decoration: none;">&larr; Kembali ke Dashboard</NuxtLink>
        <h1 style="font-size: 20px; font-weight: bold; margin: 6px 0 0;">Manajemen Cabang / Outlet (FRD-02)</h1>
      </div>
      <button
        type="button"
        @click="showCreateModal = true"
        style="background: #2563eb; color: white; border: none; padding: 10px 16px; border-radius: 6px; font-weight: 600; cursor: pointer;"
      >
        + Tambah Outlet Baru
      </button>
    </div>

    <!-- Outlet Table -->
    <div style="background: white; border-radius: 8px; border: 1px solid #e2e8f0; overflow: hidden;">
      <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 14px;">
        <thead style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
          <tr>
            <th style="padding: 12px 16px; font-weight: 600;">Kode</th>
            <th style="padding: 12px 16px; font-weight: 600;">Nama Outlet</th>
            <th style="padding: 12px 16px; font-weight: 600;">Brand</th>
            <th style="padding: 12px 16px; font-weight: 600;">Pajak & Service</th>
            <th style="padding: 12px 16px; font-weight: 600;">Status</th>
            <th style="padding: 12px 16px; font-weight: 600;">Gudang / Kasir</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading">
            <td colspan="6" style="padding: 24px; text-align: center; color: #64748b;">Memuat data outlet...</td>
          </tr>
          <tr v-else-if="outlets.length === 0">
            <td colspan="6" style="padding: 24px; text-align: center; color: #64748b;">Belum ada outlet terdaftar.</td>
          </tr>
          <tr v-for="outlet in outlets" :key="outlet.id" style="border-bottom: 1px solid #f1f5f9;">
            <td style="padding: 12px 16px; font-family: monospace; font-weight: bold;">{{ outlet.code }}</td>
            <td style="padding: 12px 16px;">
              <div style="font-weight: 600;">{{ outlet.name }}</div>
              <div style="font-size: 12px; color: #64748b;">{{ outlet.address || 'Tanpa alamat' }}</div>
            </td>
            <td style="padding: 12px 16px;">{{ outlet.brand?.name || '-' }}</td>
            <td style="padding: 12px 16px;">
              Pajak: {{ outlet.tax_rate }}% | Service: {{ outlet.service_charge_rate }}%
            </td>
            <td style="padding: 12px 16px;">
              <span style="background: #dcfce7; color: #166534; padding: 3px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">
                {{ outlet.status }}
              </span>
            </td>
            <td style="padding: 12px 16px; font-size: 13px; color: #475569;">
              {{ outlet.warehouses?.length || 0 }} Gudang • {{ outlet.registers?.length || 0 }} Register
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal Form Tambah Outlet -->
    <div v-if="showCreateModal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 50;">
      <div style="background: white; padding: 24px; border-radius: 8px; width: 100%; max-width: 460px;">
        <h2 style="font-size: 18px; font-weight: bold; margin: 0 0 16px;">Tambah Outlet Baru</h2>
        <form @submit.prevent="handleCreate">
          <div style="margin-bottom: 12px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Kode Outlet (Unik)</label>
            <input v-model="form.code" placeholder="Misal: NB-BDG-01" required style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
          </div>
          <div style="margin-bottom: 12px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Nama Outlet</label>
            <input v-model="form.name" placeholder="Misal: Nusantara Bistro - Bandung" required style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
          </div>
          <div style="margin-bottom: 12px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Alamat</label>
            <textarea v-model="form.address" rows="2" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;"></textarea>
          </div>
          <div style="display: flex; gap: 12px; margin-bottom: 16px;">
            <div style="flex: 1;">
              <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Tarif Pajak (%)</label>
              <input v-model.number="form.tax_rate" type="number" step="0.5" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
            </div>
            <div style="flex: 1;">
              <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Service Charge (%)</label>
              <input v-model.number="form.service_charge_rate" type="number" step="0.5" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
            </div>
          </div>
          <div style="display: flex; justify-content: flex-end; gap: 8px;">
            <button type="button" @click="showCreateModal = false" style="background: #f1f5f9; border: 1px solid #cbd5e1; padding: 8px 16px; border-radius: 6px; cursor: pointer;">Batal</button>
            <button type="submit" style="background: #2563eb; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; cursor: pointer;">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
