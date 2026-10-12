<script setup lang="ts">
const { token, apiBase } = useAuth()

const users = ref<any[]>([])
const roles = ref<any[]>([])
const outlets = ref<any[]>([])
const loading = ref(true)
const showCreateModal = ref(false)

const form = ref({
  name: '',
  username: '',
  email: '',
  phone: '',
  password: 'password123',
  pin: '',
  role_ids: [] as number[],
  outlet_ids: [] as number[],
})

// PIN hanya untuk role yang login POS via pin_hash
const needsPin = computed(() => {
  const pinRoleIds = roles.value
    .filter((r: any) => ['CASHIER', 'SUPERADMIN_HQ'].includes(r.name))
    .map((r: any) => r.id)
  return form.value.role_ids.some((id) => pinRoleIds.includes(id))
})

const fetchData = async () => {
  loading.value = true
  try {
    const [usersRes, rolesRes, outletsRes] = await Promise.all([
      $fetch<{ success: boolean; data: any }>(`${apiBase}/users`, {
        headers: { Authorization: `Bearer ${token.value}` },
      }),
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/roles`, {
        headers: { Authorization: `Bearer ${token.value}` },
      }),
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/outlets`, {
        headers: { Authorization: `Bearer ${token.value}` },
      }),
    ])
    users.value = usersRes.data.data || usersRes.data
    roles.value = rolesRes.data
    outlets.value = outletsRes.data
  } catch (err) {
    console.error(err)
  } finally {
    loading.value = false
  }
}

const handleCreate = async () => {
  if (form.value.role_ids.length === 0) {
    alert('Pilih minimal 1 role.')
    return
  }
  try {
    const body: Record<string, any> = { ...form.value }
    if (!needsPin.value) body.pin = ''
    await $fetch(`${apiBase}/users`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${token.value}` },
      body,
    })
    showCreateModal.value = false
    form.value = {
      name: '',
      username: '',
      email: '',
      phone: '',
      password: 'password123',
      pin: '',
      role_ids: [],
      outlet_ids: [],
    }
    await fetchData()
  } catch (err: any) {
    alert(err.data?.message || 'Gagal menambahkan staf.')
  }
}

const toggleStatus = async (userItem: any) => {
  const newStatus = userItem.status === 'ACTIVE' ? 'SUSPENDED' : 'ACTIVE'
  try {
    await $fetch(`${apiBase}/users/${userItem.id}/status`, {
      method: 'PATCH',
      headers: { Authorization: `Bearer ${token.value}` },
      body: { status: newStatus },
    })
    userItem.status = newStatus
  } catch (err: any) {
    alert(err.data?.message || 'Gagal mengubah status.')
  }
}

onMounted(() => {
  fetchData()
})
</script>

<template>
  <div style="padding: 24px; max-width: 1000px; margin: 0 auto;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
      <div>
        <NuxtLink to="/" style="font-size: 13px; color: #2563eb; text-decoration: none;">&larr; Kembali ke Dashboard</NuxtLink>
        <h1 style="font-size: 20px; font-weight: bold; margin: 6px 0 0;">Pengguna, Role & Akses (FRD-01 & FRD-03)</h1>
      </div>
      <button
        type="button"
        @click="showCreateModal = true"
        style="background: #2563eb; color: white; border: none; padding: 10px 16px; border-radius: 6px; font-weight: 600; cursor: pointer;"
      >
        + Tambah Staf Baru
      </button>
    </div>

    <!-- Users Table -->
    <div style="background: white; border-radius: 8px; border: 1px solid #e2e8f0; overflow: hidden;">
      <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 14px;">
        <thead style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
          <tr>
            <th style="padding: 12px 16px; font-weight: 600;">Nama & Email</th>
            <th style="padding: 12px 16px; font-weight: 600;">Role</th>
            <th style="padding: 12px 16px; font-weight: 600;">Outlet Scope</th>
            <th style="padding: 12px 16px; font-weight: 600;">PIN Kasir</th>
            <th style="padding: 12px 16px; font-weight: 600;">Status</th>
            <th style="padding: 12px 16px; font-weight: 600;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading">
            <td colspan="6" style="padding: 24px; text-align: center; color: #64748b;">Memuat data pengguna...</td>
          </tr>
          <tr v-for="userItem in users" :key="userItem.id" style="border-bottom: 1px solid #f1f5f9;">
            <td style="padding: 12px 16px;">
              <div style="font-weight: 600;">{{ userItem.name }}</div>
              <div style="font-size: 12px; color: #64748b;">{{ userItem.email }}</div>
            </td>
            <td style="padding: 12px 16px;">
              <span
                v-for="role in userItem.roles"
                :key="role.id"
                style="background: #e0f2fe; color: #0284c7; padding: 2px 6px; border-radius: 4px; font-size: 12px; font-weight: 600; margin-right: 4px;"
              >
                {{ role.name }}
              </span>
            </td>
            <td style="padding: 12px 16px; font-size: 13px;">
              <span v-if="userItem.roles?.some((r: any) => r.name === 'SUPERADMIN_HQ')" style="color: #64748b; font-style: italic;">
                Semua Cabang (HQ)
              </span>
              <span v-else-if="userItem.outlets?.length">
                {{ userItem.outlets.map((o: any) => o.name).join(', ') }}
              </span>
              <span v-else style="color: #dc2626;">Belum di-assign</span>
            </td>
            <td style="padding: 12px 16px; font-family: monospace;">
              {{ userItem.pin_hash ? '••••••' : 'Belum Ada' }}
            </td>
            <td style="padding: 12px 16px;">
              <span :style="{
                background: userItem.status === 'ACTIVE' ? '#dcfce7' : '#fee2e2',
                color: userItem.status === 'ACTIVE' ? '#166534' : '#b91c1c',
                padding: '3px 8px',
                borderRadius: '4px',
                fontSize: '12px',
                fontWeight: '600'
              }">
                {{ userItem.status }}
              </span>
            </td>
            <td style="padding: 12px 16px;">
              <button
                type="button"
                @click="toggleStatus(userItem)"
                style="font-size: 12px; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 4px; background: #f8fafc; cursor: pointer;"
              >
                {{ userItem.status === 'ACTIVE' ? 'Suspend' : 'Aktifkan' }}
              </button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal Form Tambah Staf -->
    <div v-if="showCreateModal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 50;">
      <div style="background: white; padding: 24px; border-radius: 8px; width: 100%; max-width: 480px;">
        <h2 style="font-size: 18px; font-weight: bold; margin: 0 0 16px;">Tambah Pengguna / Staf Baru</h2>
        <form @submit.prevent="handleCreate">
          <div style="margin-bottom: 12px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Nama Lengkap</label>
            <input v-model="form.name" required style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
          </div>
          <div style="display: flex; gap: 12px; margin-bottom: 12px;">
            <div style="flex: 1;">
              <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Email</label>
              <input v-model="form.email" type="email" required style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
            </div>
            <div v-if="needsPin" style="flex: 1;">
              <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">PIN Kasir (6 digit)</label>
              <input v-model="form.pin" maxlength="6" required style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
            </div>
          </div>
          <div style="margin-bottom: 12px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Pilih Role</label>
            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
              <label v-for="role in roles" :key="role.id" style="font-size: 12px; display: flex; align-items: center; gap: 4px; background: #f8fafc; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 4px; cursor: pointer;">
                <input type="checkbox" :value="role.id" v-model="form.role_ids" />
                {{ role.name }}
              </label>
            </div>
          </div>
          <div style="margin-bottom: 16px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Tugaskan ke Outlet (Scope Cabang)</label>
            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
              <label v-for="outlet in outlets" :key="outlet.id" style="font-size: 12px; display: flex; align-items: center; gap: 4px; background: #f8fafc; padding: 4px 8px; border: 1px solid #cbd5e1; border-radius: 4px; cursor: pointer;">
                <input type="checkbox" :value="outlet.id" v-model="form.outlet_ids" />
                {{ outlet.name }}
              </label>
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
