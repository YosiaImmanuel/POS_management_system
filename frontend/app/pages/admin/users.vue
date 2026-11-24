<script setup lang="ts">
const { token, apiBase, can } = useAuth()

const users = ref<any[]>([])
const roles = ref<any[]>([])
const outlets = ref<any[]>([])
const brands = ref<any[]>([])
const regions = ref<any[]>([])
const loading = ref(true)
const saving = ref(false)

const showModal = ref(false)
const modalMode = ref<'create' | 'edit'>('create')
const editingId = ref<number | null>(null)

const isEdit = computed(() => modalMode.value === 'edit')

const emptyForm = () => ({
  name: '',
  username: '',
  email: '',
  phone: '',
  password: 'password123',
  pin: '',
  role_ids: [] as number[],
  outlet_ids: [] as number[],
  brand_ids: [] as number[],
  region_ids: [] as number[],
})

const form = ref(emptyForm())

// Satu user satu role: dropdown tunggal, tetap dikirim sebagai role_ids (array).
const selectedRoleId = computed({
  get: () => form.value.role_ids[0] ?? '',
  set: (value: any) => {
    form.value.role_ids = value === '' || value === null || value === undefined ? [] : [Number(value)]
  },
})

const selectedRoleName = computed(
  () => roles.value.find((r: any) => r.id === form.value.role_ids[0])?.name ?? '',
)

// Role yang pekerjaannya terikat ke satu outlet tertentu — wajib assign outlet.
const OUTLET_BOUND_ROLES = ['CASHIER', 'STORE_MANAGER', 'KITCHEN_STAFF', 'WAITER', 'KDS_DISPLAY']

// Brand scope hanya relevan untuk BRAND_MANAGER (PRD-04).
const showBrandScope = computed(() => selectedRoleName.value === 'BRAND_MANAGER')

// Region scope hanya relevan untuk AREA_MANAGER / Regional Manager (BR-HQ-12).
const showRegionScope = computed(() => selectedRoleName.value === 'AREA_MANAGER')

// Outlet scope hanya muncul untuk role yang terikat ke cabang tertentu.
const showOutletScope = computed(() => OUTLET_BOUND_ROLES.includes(selectedRoleName.value))

// Role org-wide: punya akses semua cabang secara otomatis, tidak perlu pilih outlet.
const isOrgWideRole = computed(
  () =>
    selectedRoleName.value !== '' &&
    !showOutletScope.value &&
    !showBrandScope.value &&
    !showRegionScope.value,
)

// Ketika user memilih role baru dari dropdown, reset scope lama agar tidak tertinggal.
const onRoleChange = () => {
  form.value.outlet_ids = []
  form.value.brand_ids = []
  form.value.region_ids = []
}

// Satu user satu outlet scope: dropdown tunggal, tetap dikirim sebagai outlet_ids (array).
const selectedOutletId = computed({
  get: () => form.value.outlet_ids[0] ?? '',
  set: (value: any) => {
    form.value.outlet_ids = value === '' || value === null || value === undefined ? [] : [Number(value)]
  },
})

const authHeader = () => ({ Authorization: `Bearer ${token.value}` })

// [OOS-001] PIN sekarang opsional untuk semua role lewat checkbox "Tambahkan PIN".
// editingHadPin dipakai untuk tahu apakah PIN lama ada (edit) dan perlu konfirmasi hapus.
const usePin = ref(false)
const editingHadPin = ref(false)

const fetchData = async () => {
  loading.value = true
  try {
    const [usersRes, rolesRes, outletsRes, brandsRes, regionsRes] = await Promise.all([
      $fetch<{ success: boolean; data: any }>(`${apiBase}/users`, { headers: authHeader() }),
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/roles`, { headers: authHeader() }),
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/outlets`, { headers: authHeader() }),
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/brands`, { headers: authHeader() }).catch(() => ({ success: false, data: [] as any[] })),
      $fetch<{ success: boolean; data: any[] }>(`${apiBase}/regions`, { headers: authHeader() }).catch(() => ({ success: false, data: [] as any[] })),
    ])
    users.value = usersRes.data.data || usersRes.data
    roles.value = rolesRes.data
    outlets.value = outletsRes.data
    brands.value = brandsRes.data || []
    regions.value = regionsRes.data || []
  } catch (err) {
    console.error(err)
  } finally {
    loading.value = false
  }
}

const openCreate = () => {
  modalMode.value = 'create'
  editingId.value = null
  form.value = emptyForm()
  usePin.value = false
  editingHadPin.value = false
  showModal.value = true
}

const openEdit = (userItem: any) => {
  modalMode.value = 'edit'
  editingId.value = userItem.id
  form.value = {
    name: userItem.name ?? '',
    username: userItem.username ?? '',
    email: userItem.email ?? '',
    phone: userItem.phone ?? '',
    password: '', // kosong = jangan ubah password
    pin: '',      // kosong = jangan ubah PIN
    role_ids: (userItem.roles || []).map((r: any) => r.id),
    outlet_ids: (userItem.outlets || []).map((o: any) => o.id),
    brand_ids: (userItem.brands || []).map((b: any) => b.id),
    region_ids: (userItem.regions || []).map((r: any) => r.id),
  }
  usePin.value = Boolean(userItem.pin_hash)
  editingHadPin.value = Boolean(userItem.pin_hash)
  showModal.value = true
}

const handleSubmit = async () => {
  if (form.value.role_ids.length === 0) {
    alert('Pilih minimal 1 role.')
    return
  }
  if (!isEdit.value && !form.value.password) {
    alert('Password wajib diisi untuk staf baru.')
    return
  }
  // [OOS-001] Checkbox PIN berlaku untuk semua role.
  if (usePin.value && !form.value.pin && (!isEdit.value || !editingHadPin.value)) {
    alert('PIN wajib diisi 6 digit.')
    return
  }
  if (usePin.value && form.value.pin && form.value.pin.length !== 6) {
    alert('PIN harus 6 digit.')
    return
  }
  if (showBrandScope.value && form.value.brand_ids.length === 0) {
    alert('Brand Manager wajib di-assign minimal 1 brand.')
    return
  }
  if (showRegionScope.value && form.value.region_ids.length === 0) {
    alert('Regional Manager wajib di-assign minimal 1 region.')
    return
  }
  // [SCOPE-001] Role terikat outlet wajib punya minimal 1 outlet yang di-assign.
  if (showOutletScope.value && form.value.outlet_ids.length === 0) {
    alert('Role ini wajib di-assign ke minimal 1 cabang/outlet.')
    return
  }
  // [OOS-001] Role KDS Display wajib punya outlet scope agar layar menampilkan outlet yang benar.
  const kdsDisplayRoleId = roles.value.find((r: any) => r.name === 'KDS_DISPLAY')?.id
  if (kdsDisplayRoleId && form.value.role_ids.includes(kdsDisplayRoleId) && form.value.outlet_ids.length === 0) {
    alert('Role KDS Display wajib di-assign minimal 1 outlet.')
    return
  }
  if (isEdit.value && editingHadPin.value && !usePin.value) {
    if (!confirm('PIN pengguna akan dihapus. Lanjutkan?')) return
  }

  saving.value = true
  try {
    const body: Record<string, any> = {
      name: form.value.name,
      email: form.value.email,
      username: form.value.username || null,
      phone: form.value.phone || null,
      role_ids: form.value.role_ids,
      outlet_ids: showOutletScope.value ? form.value.outlet_ids : [],
      brand_ids: showBrandScope.value ? form.value.brand_ids : [],
      region_ids: showRegionScope.value ? form.value.region_ids : [],
    }

    if (isEdit.value) {
      // Password hanya dikirim bila diisi (kosong = biarkan seperti semula).
      if (form.value.password) body.password = form.value.password
      // [OOS-001] Tidak dicentang = hapus PIN; kosong saat dicentang = pertahankan PIN lama.
      if (!usePin.value) body.pin = ''
      else if (form.value.pin) body.pin = form.value.pin
      await $fetch(`${apiBase}/users/${editingId.value}`, {
        method: 'PUT',
        headers: authHeader(),
        body,
      })
    } else {
      body.password = form.value.password
      body.pin = usePin.value ? form.value.pin : ''
      await $fetch(`${apiBase}/users`, {
        method: 'POST',
        headers: authHeader(),
        body,
      })
    }

    showModal.value = false
    await fetchData()
  } catch (err: any) {
    alert(err.data?.message || (isEdit.value ? 'Gagal memperbarui staf.' : 'Gagal menambahkan staf.'))
  } finally {
    saving.value = false
  }
}

const toggleStatus = async (userItem: any) => {
  const newStatus = userItem.status === 'ACTIVE' ? 'SUSPENDED' : 'ACTIVE'
  try {
    await $fetch(`${apiBase}/users/${userItem.id}/status`, {
      method: 'PATCH',
      headers: authHeader(),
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
  <div style="padding: 24px; max-width: 1100px; margin: 0 auto;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
      <div>
        <NuxtLink to="/" style="font-size: 13px; color: #2563eb; text-decoration: none;">&larr; Kembali ke Dashboard</NuxtLink>
        <h1 style="font-size: 20px; font-weight: bold; margin: 6px 0 0;">Pengguna, Role & Akses (FRD-01 & FRD-03)</h1>
      </div>
      <button
        v-if="can('user:create')"
        type="button"
        @click="openCreate"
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
              <span v-else-if="userItem.regions?.length">Semua outlet di region</span>
              <span v-else style="color: #dc2626;">Belum di-assign</span>
              <div v-if="userItem.regions?.length" style="font-size: 11px; color: #0f766e; margin-top: 2px;">
                Region: {{ userItem.regions.map((r: any) => r.name).join(', ') }}
              </div>
              <div v-if="userItem.brands?.length" style="font-size: 11px; color: #6366f1; margin-top: 2px;">
                Brand: {{ userItem.brands.map((b: any) => b.name).join(', ') }}
              </div>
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
              <div v-if="can('user:update')" style="display: flex; gap: 6px; flex-wrap: wrap;">
                <button
                  type="button"
                  @click="openEdit(userItem)"
                  style="font-size: 12px; padding: 4px 10px; border: 1px solid #bfdbfe; border-radius: 4px; background: #eff6ff; color: #1d4ed8; font-weight: 600; cursor: pointer;"
                >
                  Edit
                </button>
                <button
                  type="button"
                  @click="toggleStatus(userItem)"
                  style="font-size: 12px; padding: 4px 10px; border: 1px solid #cbd5e1; border-radius: 4px; background: #f8fafc; cursor: pointer;"
                >
                  {{ userItem.status === 'ACTIVE' ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal Form Tambah / Edit Staf -->
    <div v-if="showModal" style="position: fixed; inset: 0; background: rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: center; z-index: 50; padding: 16px;">
      <div style="background: white; padding: 24px; border-radius: 8px; width: 100%; max-width: 520px; max-height: 90vh; overflow-y: auto;">
        <h2 style="font-size: 18px; font-weight: bold; margin: 0 0 16px;">
          {{ isEdit ? 'Edit Pengguna / Staf' : 'Tambah Pengguna / Staf Baru' }}
        </h2>
        <form @submit.prevent="handleSubmit">
          <div style="margin-bottom: 12px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Nama Lengkap</label>
            <input v-model="form.name" required style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
          </div>

          <div style="display: flex; gap: 12px; margin-bottom: 12px;">
            <div style="flex: 1;">
              <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Email</label>
              <input v-model="form.email" type="email" required style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
            </div>
            <div style="flex: 1;">
              <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Username (opsional)</label>
              <input v-model="form.username" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
            </div>
          </div>

          <div style="display: flex; gap: 12px; margin-bottom: 12px;">
            <div style="flex: 1;">
              <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">No. HP (opsional)</label>
              <input v-model="form.phone" style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;" />
            </div>
            <div style="flex: 1;">
              <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">
                Password <span v-if="isEdit" style="color: #64748b; font-weight: 400;">(kosongkan jika tidak diubah)</span>
              </label>
              <input
                v-model="form.password"
                type="text"
                :required="!isEdit"
                :placeholder="isEdit ? 'Tidak diubah' : ''"
                style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;"
              />
            </div>
          </div>

          <!-- [OOS-001] PIN opsional untuk semua role lewat checkbox. -->
          <div style="margin-bottom: 12px;">
            <label style="display: flex; align-items: center; gap: 8px; font-size: 13px; font-weight: 500; cursor: pointer;">
              <input v-model="usePin" type="checkbox" style="width: 16px; height: 16px;" />
              Tambahkan PIN
              <span style="color: #64748b; font-weight: 400;">(opsional, 6 digit)</span>
            </label>
            <p v-if="isEdit && editingHadPin && !usePin" style="margin: 6px 0 0; font-size: 12px; color: #b45309;">
              PIN lama akan dihapus saat disimpan.
            </p>
          </div>

          <div v-if="usePin" style="margin-bottom: 12px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">
              PIN (6 digit) <span v-if="isEdit" style="color: #64748b; font-weight: 400;">(kosongkan jika tidak diubah)</span>
            </label>
            <input
              v-model="form.pin"
              maxlength="6"
              :required="!isEdit || !editingHadPin"
              :placeholder="isEdit ? 'Tidak diubah' : ''"
              style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px;"
            />
          </div>

          <div style="margin-bottom: 12px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">Pilih Role</label>
            <select
              v-model="selectedRoleId"
              @change="onRoleChange"
              style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff;"
            >
              <option value="">— Pilih role —</option>
              <option v-for="role in roles" :key="role.id" :value="role.id">{{ role.name }}</option>
            </select>
          </div>

          <!-- [SCOPE-001] Field outlet hanya muncul untuk role yang terikat ke cabang tertentu. -->
          <div v-if="showOutletScope" style="margin-bottom: 16px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">
              Tugaskan ke Outlet (Cabang) <span style="color: #dc2626;">*</span>
            </label>
            <select
              v-model="selectedOutletId"
              style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff;"
            >
              <option value="">— Pilih outlet —</option>
              <option v-for="outlet in outlets" :key="outlet.id" :value="outlet.id">{{ outlet.name }}</option>
            </select>
            <div style="font-size: 11px; color: #64748b; margin-top: 4px;">
              Role ini terikat ke satu cabang — wajib dipilih minimal 1 outlet.
            </div>
          </div>

          <!-- Pesan informatif untuk role org-wide yang tidak membutuhkan pilihan outlet. -->
          <div
            v-else-if="isOrgWideRole"
            style="margin-bottom: 16px; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 10px 12px; border-radius: 6px;"
          >
            <span style="color: #15803d; font-size: 13px; font-weight: 500;">
              ✅ Role ini tidak terikat cabang — otomatis punya akses ke semua cabang organisasi.
            </span>
          </div>

          <div v-if="showBrandScope" style="margin-bottom: 16px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">
              Brand yang Dikelola *
            </label>
            <select
              v-model="form.brand_ids"
              multiple
              size="4"
              style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff;"
            >
              <option v-for="brand in brands" :key="brand.id" :value="brand.id">{{ brand.name }}</option>
            </select>
            <div style="font-size: 11px; color: #64748b; margin-top: 4px;">
              Brand Manager hanya dapat mengelola katalog brand yang dipilih.
            </div>
          </div>

          <div v-if="showRegionScope" style="margin-bottom: 16px;">
            <label style="display: block; font-size: 13px; font-weight: 500; margin-bottom: 4px;">
              Region yang Dikelola *
            </label>
            <select
              v-model="form.region_ids"
              multiple
              size="4"
              style="width: 100%; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff;"
            >
              <option v-for="region in regions" :key="region.id" :value="region.id">{{ region.name }}</option>
            </select>
            <div style="font-size: 11px; color: #64748b; margin-top: 4px;">
              Regional Manager hanya dapat mengelola outlet dan staf di region yang dipilih.
            </div>
          </div>

          <div style="display: flex; justify-content: flex-end; gap: 8px;">
            <button type="button" @click="showModal = false" style="background: #f1f5f9; border: 1px solid #cbd5e1; padding: 8px 16px; border-radius: 6px; cursor: pointer;">Batal</button>
            <button type="submit" :disabled="saving" style="background: #2563eb; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-weight: 600; cursor: pointer;">
              {{ saving ? 'Menyimpan...' : (isEdit ? 'Simpan Perubahan' : 'Simpan') }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
