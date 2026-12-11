<script setup lang="ts">
const { token, apiBase, can, user } = useAuth()

interface Organization {
  id: number
  name: string
  code: string
  tax_id: string | null
  is_active: boolean
  brands: any[]
  regions: any[]
  outlets: any[]
}

const org = ref<Organization | null>(null)
const loading = ref(true)
const errorMessage = ref('')
const successMessage = ref('')

// Edit profil organisasi
const editing = ref(false)
const editForm = ref({ name: '', tax_id: '' })
const saving = ref(false)

// Create organisasi baru (fitur tambahan, di luar PRD-02)
const showCreateModal = ref(false)
const creating = ref(false)
const createError = ref('')
const createdPassword = ref('')
const createForm = ref({
  name: '',
  code: '',
  tax_id: '',
  admin_name: '',
  admin_email: '',
  admin_username: '',
  admin_pin: '',
})

// Create organisasi baru = onboarding tenant — khusus PLATFORM_ADMIN.
// SUPERADMIN_HQ hanya mengelola organisasinya sendiri.
const canCreateOrg = computed(() => user.value?.roles.includes('PLATFORM_ADMIN') ?? false)

const fetchOrg = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await $fetch<{ success: boolean; data: Organization }>(`${apiBase}/organization`, {
      headers: { Authorization: `Bearer ${token.value}` },
    })
    org.value = res.data
    editForm.value = { name: res.data.name, tax_id: res.data.tax_id || '' }
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal memuat profil organisasi.'
  } finally {
    loading.value = false
  }
}

const startEdit = () => {
  if (!org.value) return
  editForm.value = { name: org.value.name, tax_id: org.value.tax_id || '' }
  editing.value = true
  errorMessage.value = ''
  successMessage.value = ''
}

const saveEdit = async () => {
  saving.value = true
  errorMessage.value = ''
  successMessage.value = ''
  try {
    const res = await $fetch<{ success: boolean; data: Organization; message?: string }>(`${apiBase}/organization`, {
      method: 'PUT',
      headers: { Authorization: `Bearer ${token.value}` },
      body: { name: editForm.value.name, tax_id: editForm.value.tax_id || null },
    })
    org.value = { ...org.value!, ...res.data }
    editing.value = false
    successMessage.value = res.message || 'Profil organisasi berhasil diperbarui.'
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal memperbarui profil organisasi.'
  } finally {
    saving.value = false
  }
}

const openCreateModal = () => {
  createForm.value = { name: '', code: '', tax_id: '', admin_name: '', admin_email: '', admin_username: '', admin_pin: '' }
  createError.value = ''
  createdPassword.value = ''
  showCreateModal.value = true
}

const submitCreate = async () => {
  creating.value = true
  createError.value = ''
  try {
    const body: Record<string, any> = {
      name: createForm.value.name,
      code: createForm.value.code,
      admin_name: createForm.value.admin_name,
      admin_email: createForm.value.admin_email,
    }
    if (createForm.value.tax_id) body.tax_id = createForm.value.tax_id
    if (createForm.value.admin_username) body.admin_username = createForm.value.admin_username
    if (createForm.value.admin_pin) body.admin_pin = createForm.value.admin_pin

    const res = await $fetch<{ success: boolean; data: { generated_password: string; password_is_generated: boolean } }>(
      `${apiBase}/organization`,
      { method: 'POST', headers: { Authorization: `Bearer ${token.value}` }, body },
    )
    createdPassword.value = res.data.generated_password
  } catch (err: any) {
    createError.value = err.data?.message || 'Gagal membuat organisasi baru.'
  } finally {
    creating.value = false
  }
}

const closeCreateModal = () => {
  showCreateModal.value = false
  createdPassword.value = ''
}

onMounted(() => {
  fetchOrg()
})
</script>

<template>
  <div class="min-h-screen bg-white">
    <main class="max-w-7xl mx-auto p-4 sm:p-6 lg:p-8">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
        <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Struktur Organisasi</h1>
        <button
          v-if="canCreateOrg"
          class="bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm"
          @click="openCreateModal"
        >
          + Tambah Organisasi Baru
        </button>
      </div>

      <div v-if="errorMessage" class="mt-4 text-sm text-amber-800 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3">
        {{ errorMessage }}
      </div>
      <div v-if="successMessage" class="mt-4 text-sm text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-lg px-4 py-3">
        {{ successMessage }}
      </div>

      <!-- Profil Organisasi -->
      <div class="mt-6 bg-white rounded-xl border border-slate-200 shadow-sm p-6">
        <div v-if="loading" class="py-10 text-center text-sm text-slate-400">Memuat profil organisasi...</div>
        <template v-else-if="org">
          <div v-if="!editing" class="space-y-4">
            <div>
              <div class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Nama Organisasi</div>
              <div class="text-lg font-bold text-slate-900 mt-1">{{ org.name }}</div>
            </div>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <div class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Kode</div>
                <div class="text-sm font-mono font-bold text-slate-700 mt-1">{{ org.code }}</div>
              </div>
              <div>
                <div class="text-xs font-semibold text-slate-400 uppercase tracking-wide">NPWP / Tax ID</div>
                <div class="text-sm text-slate-700 mt-1">{{ org.tax_id || '-' }}</div>
              </div>
            </div>
            <div class="grid grid-cols-3 gap-4 pt-2 border-t border-slate-100">
              <div>
                <div class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Brand</div>
                <div class="text-2xl font-black text-blue-600 mt-1">{{ org.brands?.length || 0 }}</div>
              </div>
              <div>
                <div class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Region</div>
                <div class="text-2xl font-black text-blue-600 mt-1">{{ org.regions?.length || 0 }}</div>
              </div>
              <div>
                <div class="text-xs font-semibold text-slate-400 uppercase tracking-wide">Outlet</div>
                <div class="text-2xl font-black text-blue-600 mt-1">{{ org.outlets?.length || 0 }}</div>
              </div>
            </div>
            <div v-if="can('org:manage')" class="pt-2">
              <button
                class="text-xs font-semibold px-3 py-1.5 rounded-md bg-slate-100 text-slate-600 hover:bg-slate-200 transition"
                @click="startEdit"
              >
                Edit Profil
              </button>
            </div>
          </div>

          <!-- Form Edit -->
          <form v-else class="space-y-4" @submit.prevent="saveEdit">
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nama Organisasi *</label>
              <input
                v-model="editForm.name"
                type="text"
                required
                class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">NPWP / Tax ID</label>
              <input
                v-model="editForm.tax_id"
                type="text"
                class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
            </div>
            <div class="flex justify-end gap-3 pt-2">
              <button
                type="button"
                class="px-4 py-2.5 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition"
                @click="editing = false"
              >
                Batal
              </button>
              <button
                type="submit"
                :disabled="saving"
                class="px-5 py-2.5 text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 disabled:opacity-50 rounded-lg transition"
              >
                {{ saving ? 'Menyimpan...' : 'Simpan' }}
              </button>
            </div>
          </form>
        </template>
      </div>

      <!-- Quick links ke halaman struktur -->
      <div class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
        <NuxtLink
          to="/admin/brands"
          class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 hover:border-blue-300 hover:shadow transition"
        >
          <div class="text-2xl"><AppIcon name="tag" class="w-4 h-4" /></div>
          <div class="font-bold text-slate-900 mt-2">Brand</div>
          <div class="text-xs text-slate-500 mt-1">Kelola brand / lini bisnis</div>
        </NuxtLink>
        <NuxtLink
          to="/admin/regions"
          class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 hover:border-blue-300 hover:shadow transition"
        >
          <div class="text-2xl"></div>
          <div class="font-bold text-slate-900 mt-2">Region</div>
          <div class="text-xs text-slate-500 mt-1">Kelola wilayah operasional</div>
        </NuxtLink>
        <NuxtLink
          to="/admin/warehouses"
          class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 hover:border-blue-300 hover:shadow transition"
        >
          <div class="text-2xl"></div>
          <div class="font-bold text-slate-900 mt-2">Gudang</div>
          <div class="text-xs text-slate-500 mt-1">Kelola gudang & central kitchen</div>
        </NuxtLink>
      </div>
    </main>

    <!-- Modal Create Organisasi Baru (fitur tambahan) -->
    <AppModal
      v-model="showCreateModal"
      :title="createdPassword ? 'Organisasi Berhasil Dibuat' : 'Tambah Organisasi Baru'"
      :subtitle="createdPassword ? undefined : 'Fitur tambahan di luar PRD-02. Buat organisasi (tenant) baru lengkap dengan superadmin pertamanya.'"
      max-width="lg"
      :saving="creating"
      submit-label="Buat Organisasi"
      @submit="submitCreate"
      @close="closeCreateModal"
    >
      <template v-if="!createdPassword">
        <div v-if="createError" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
          {{ createError }}
        </div>

        <div>
          <h3 class="mb-3 text-sm font-semibold text-slate-900">Data Organisasi</h3>
          <div class="space-y-4">
            <div>
              <label class="form-label">Nama Organisasi *</label>
              <input v-model="createForm.name" type="text" required class="input-field" />
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="form-label">Kode (Huruf Besar) *</label>
                <input v-model="createForm.code" type="text" placeholder="GEN" required class="input-field font-mono uppercase" />
              </div>
              <div>
                <label class="form-label">NPWP / Tax ID</label>
                <input v-model="createForm.tax_id" type="text" class="input-field" />
              </div>
            </div>
          </div>
        </div>

        <div class="border-t border-slate-100 pt-4">
          <h3 class="mb-3 text-sm font-semibold text-slate-900">Superadmin Pertama</h3>
          <div class="space-y-4">
            <div>
              <label class="form-label">Nama Superadmin *</label>
              <input v-model="createForm.admin_name" type="text" required class="input-field" />
            </div>
            <div>
              <label class="form-label">Email Superadmin *</label>
              <input v-model="createForm.admin_email" type="email" required class="input-field" />
            </div>
            <div class="grid grid-cols-2 gap-3">
              <div>
                <label class="form-label">Username (opsional)</label>
                <input v-model="createForm.admin_username" type="text" class="input-field" />
              </div>
              <div>
                <label class="form-label">PIN 6 Digit (opsional)</label>
                <input v-model="createForm.admin_pin" type="text" maxlength="6" pattern="[0-9]{6}" class="input-field" />
              </div>
            </div>
          </div>
        </div>

        <p class="text-xs text-slate-400">
          Kosongkan password untuk digenerate otomatis (ditampilkan sekali setelah berhasil).
        </p>
      </template>

      <template v-else>
        <p class="text-sm text-slate-600">
          Organisasi baru beserta superadmin pertamanya sudah aktif. Salin password di bawah sebelum menutup dialog —
          <strong>password hanya ditampilkan sekali</strong>.
        </p>
        <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
          <div class="text-xs font-semibold uppercase text-slate-500">Password Superadmin</div>
          <div class="mt-1 select-all font-mono text-lg font-bold text-slate-900">{{ createdPassword }}</div>
        </div>
      </template>

      <template #footer>
        <template v-if="createdPassword">
          <button
            type="button"
            class="ml-auto rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-teal-700"
            @click="closeCreateModal"
          >
            Selesai
          </button>
        </template>
        <template v-else>
          <button
            type="button"
            class="flex-1 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50"
            @click="closeCreateModal"
          >
            Batal
          </button>
          <button
            type="submit"
            :disabled="creating || !createForm.name || !createForm.code || !createForm.admin_name || !createForm.admin_email"
            class="flex-1 rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-teal-700 disabled:opacity-50"
          >
            {{ creating ? 'Membuat...' : 'Buat Organisasi' }}
          </button>
        </template>
      </template>
    </AppModal>
  </div>
</template>
