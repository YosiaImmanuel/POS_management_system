<script setup lang="ts">
definePageMeta({ layout: false })

const { token, apiBase, logout, user } = useAuth()

interface TenantOrg {
  id: number
  name: string
  code: string
  tax_id: string | null
  is_active: boolean
  outlets_count: number
  users_count: number
  created_at: string | null
}

const orgs = ref<TenantOrg[]>([])
const loading = ref(true)
const search = ref('')
const errorMessage = ref('')

// ── Modal onboarding tenant baru ─────────────────────────────────────────────
const showCreateModal = ref(false)
const submitting = ref(false)
const form = ref({
  name: '',
  code: '',
  tax_id: '',
  admin_name: '',
  admin_email: '',
  admin_username: '',
  admin_password: '',
  admin_pin: '',
})

// Hasil onboarding (password ditampilkan sekali)
const onboardResult = ref<{
  organization: TenantOrg
  admin: { name: string; email: string }
  generated_password: string
  password_is_generated: boolean
} | null>(null)
const copied = ref(false)

// ── Modal aksi tenant ────────────────────────────────────────────────────────
const confirmAction = ref<null | { type: 'suspend' | 'activate'; org: TenantOrg }>(null)
const resetResult = ref<null | { email: string; password: string }>(null)
const actionBusy = ref(false)

const fetchOrgs = async () => {
  loading.value = true
  errorMessage.value = ''
  try {
    const res = await $fetch<{ success: boolean; data: { organizations: TenantOrg[] } }>(
      `${apiBase}/platform/organizations`,
      {
        headers: { Authorization: `Bearer ${token.value}` },
        query: search.value ? { search: search.value } : {},
      },
    )
    orgs.value = res.data.organizations
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal memuat daftar organisasi.'
  } finally {
    loading.value = false
  }
}

let searchTimer: ReturnType<typeof setTimeout> | undefined
watch(search, () => {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(fetchOrgs, 350)
})

const submitOnboarding = async () => {
  submitting.value = true
  errorMessage.value = ''
  try {
    const res = await $fetch<{
      success: boolean
      data: {
        organization: TenantOrg
        admin: { name: string; email: string }
        generated_password: string
        password_is_generated: boolean
      }
    }>(`${apiBase}/platform/organizations`, {
      method: 'POST',
      headers: { Authorization: `Bearer ${token.value}` },
      body: {
        name: form.value.name,
        code: form.value.code.toUpperCase(),
        tax_id: form.value.tax_id || null,
        admin_name: form.value.admin_name,
        admin_email: form.value.admin_email,
        admin_username: form.value.admin_username || null,
        admin_password: form.value.admin_password || null,
        admin_pin: form.value.admin_pin || null,
      },
    })
    onboardResult.value = res.data
    await fetchOrgs()
  } catch (err: any) {
    // Tampilkan error validasi (422) dari backend
    const errors = err.data?.errors
    if (errors && typeof errors === 'object') {
      const first = Object.values(errors)[0]
      errorMessage.value = Array.isArray(first) ? String(first[0]) : String(first)
    } else {
      errorMessage.value = err.data?.message || 'Gagal mendaftarkan organisasi.'
    }
  } finally {
    submitting.value = false
  }
}

const closeCreateModal = () => {
  showCreateModal.value = false
  onboardResult.value = null
  copied.value = false
  errorMessage.value = ''
  form.value = {
    name: '',
    code: '',
    tax_id: '',
    admin_name: '',
    admin_email: '',
    admin_username: '',
    admin_password: '',
    admin_pin: '',
  }
}

const copyPassword = async () => {
  const pwd = onboardResult.value?.generated_password
  if (!pwd) return
  try {
    await navigator.clipboard.writeText(pwd)
    copied.value = true
  } catch {
    // Clipboard API bisa gagal di context non-secure; abaikan
  }
}

const runConfirmAction = async () => {
  if (!confirmAction.value) return
  actionBusy.value = true
  try {
    await $fetch(
      `${apiBase}/platform/organizations/${confirmAction.value.org.id}/status`,
      {
        method: 'PATCH',
        headers: { Authorization: `Bearer ${token.value}` },
        body: { is_active: confirmAction.value.type === 'activate' },
      },
    )
    confirmAction.value = null
    await fetchOrgs()
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal mengubah status organisasi.'
    confirmAction.value = null
  } finally {
    actionBusy.value = false
  }
}

const resetSuperadminPassword = async (org: TenantOrg) => {
  if (!confirm(`Reset password superadmin untuk organisasi "${org.name}"? Password baru akan ditampilkan sekali.`)) return
  actionBusy.value = true
  try {
    const res = await $fetch<{ success: boolean; data: { admin_email: string; generated_password: string } }>(
      `${apiBase}/platform/organizations/${org.id}/superadmin/reset-password`,
      {
        method: 'POST',
        headers: { Authorization: `Bearer ${token.value}` },
      },
    )
    resetResult.value = {
      email: res.data.admin_email,
      password: res.data.generated_password,
    }
  } catch (err: any) {
    errorMessage.value = err.data?.message || 'Gagal reset password superadmin.'
  } finally {
    actionBusy.value = false
  }
}

const formatDate = (iso: string | null) => {
  if (!iso) return '-'
  return new Date(iso).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
}

onMounted(() => {
  // Guard tambahan di sisi halaman (middleware global sudah memfilter role)
  if (!user.value?.roles?.includes('PLATFORM_ADMIN')) {
    navigateTo('/login')
    return
  }
  fetchOrgs()
})
</script>

<template>
  <div class="min-h-screen bg-white">
    <!-- Top bar -->
    <header class="bg-slate-900 text-white">
      <div class="max-w-6xl mx-auto px-6 py-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
          <div class="w-9 h-9 rounded-lg bg-teal-600 flex items-center justify-center font-black">P</div>
          <div>
            <div class="font-bold text-sm leading-tight">Panel Platform SaaS</div>
            <div class="text-[11px] text-slate-400">Manajemen Tenant Organisasi</div>
          </div>
        </div>
        <div class="flex items-center gap-4">
          <span class="text-xs text-slate-300">{{ user?.name || 'Platform Admin' }}</span>
          <button
            class="text-xs bg-slate-800 hover:bg-slate-700 px-3 py-1.5 rounded-md transition"
            @click="logout"
          >
            Logout
          </button>
        </div>
      </div>
    </header>

    <main class="max-w-6xl mx-auto px-6 py-8">
      <div class="flex items-center justify-between mb-6">
        <div>
          <h1 class="text-xl font-semibold text-slate-900">Organisasi Tenant</h1>
          <p class="text-sm text-slate-500 mt-1">
            Daftarkan perusahaan baru beserta akun superadmin pertamanya.
          </p>
        </div>
        <button
          class="bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold px-4 py-2.5 rounded-lg transition shadow-sm"
          @click="showCreateModal = true"
        >
          + Onboarding Tenant Baru
        </button>
      </div>

      <div v-if="errorMessage" class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-4 py-3">
        {{ errorMessage }}
      </div>

      <!-- Search -->
      <div class="mb-4">
        <input
          v-model="search"
          type="text"
          placeholder="Cari nama atau kode organisasi..."
          class="w-full max-w-sm px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
        />
      </div>

      <!-- Table -->
      <div class="bg-white rounded-xl border border-slate-200 shadow-sm">
        <div v-if="loading" class="px-6 py-12 text-center text-sm text-slate-400">Memuat data...</div>
        <div v-else-if="orgs.length === 0" class="px-6 py-12 text-center text-sm text-slate-400">
          Belum ada organisasi terdaftar.
        </div>
        <table v-else class="w-full text-sm text-left">
          <thead class="bg-slate-50 border-b border-slate-200 text-xs tracking-wide text-slate-500">
            <tr>
              <th class="px-6 py-3.5 font-semibold rounded-tl-xl">Organisasi</th>
              <th class="px-6 py-3.5 font-semibold">Status</th>
              <th class="px-6 py-3.5 font-semibold text-center">Outlet</th>
              <th class="px-6 py-3.5 font-semibold text-center">User</th>
              <th class="px-6 py-3.5 font-semibold">Dibuat</th>
              <th class="px-6 py-3.5 font-semibold text-right rounded-tr-xl">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <tr v-for="org in orgs" :key="org.id" class="hover:bg-slate-50/70">
              <td class="px-6 py-4">
                <div class="font-semibold text-slate-900">{{ org.name }}</div>
                <div class="text-xs text-slate-400 font-mono mt-0.5">{{ org.code }}</div>
              </td>
              <td class="px-6 py-4">
                <span
                  class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold"
                  :class="org.is_active
                    ? 'bg-emerald-50 text-emerald-700'
                    : 'bg-red-50 text-red-700'"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="org.is_active ? 'bg-emerald-500' : 'bg-red-500'" />
                  {{ org.is_active ? 'Aktif' : 'Suspend' }}
                </span>
              </td>
              <td class="px-6 py-4 text-center text-slate-600">{{ org.outlets_count }}</td>
              <td class="px-6 py-4 text-center text-slate-600">{{ org.users_count }}</td>
              <td class="px-6 py-4 text-slate-500">{{ formatDate(org.created_at) }}</td>
              <td class="px-6 py-4 text-right">
                <TableActions>
                  <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm transition"
                    :class="org.is_active ? 'text-rose-600 hover:bg-rose-50' : 'text-emerald-600 hover:bg-emerald-50'"
                    @click="confirmAction = { type: org.is_active ? 'suspend' : 'activate', org }"
                  >
                    {{ org.is_active ? 'Suspend' : 'Aktifkan' }}
                  </button>
                  <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 transition"
                    @click="resetSuperadminPassword(org)"
                  >
                    Reset Password SA
                  </button>
                </TableActions>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </main>

    <!-- Modal: Onboarding tenant baru -->
    <div
      v-if="showCreateModal"
      class="fixed inset-0 bg-slate-900/60 flex items-center justify-center p-4 z-50"
      @click.self="closeCreateModal"
    >
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto">
        <!-- Step 1: form -->
        <div v-if="!onboardResult" class="p-7">
          <h2 class="text-lg font-bold text-slate-900">Onboarding Tenant Baru</h2>
          <p class="text-sm text-slate-500 mt-1 mb-6">
            Sistem akan membuat organisasi beserta akun <strong>SUPERADMIN_HQ</strong> pertamanya.
          </p>

          <div v-if="errorMessage" class="mb-4 text-sm text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2.5">
            {{ errorMessage }}
          </div>

          <div class="space-y-4">
            <div class="grid grid-cols-3 gap-3">
              <div class="col-span-2">
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nama Organisasi *</label>
                <input v-model="form.name" type="text" placeholder="PT Genzys Sentosa"
                  class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
              </div>
              <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1.5">Kode *</label>
                <input v-model="form.code" type="text" placeholder="GEN"
                  class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg uppercase font-mono focus:outline-none focus:ring-2 focus:ring-blue-500" />
              </div>
            </div>

            <div>
              <label class="block text-xs font-semibold text-slate-600 mb-1.5">NPWP / Tax ID</label>
              <input v-model="form.tax_id" type="text" placeholder="Opsional"
                class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>

            <div class="border-t border-slate-100 pt-4">
              <div class="text-xs font-bold text-slate-400 uppercase tracking-wide mb-3">Akun Superadmin Pertama</div>

              <div class="space-y-4">
                <div>
                  <label class="block text-xs font-semibold text-slate-600 mb-1.5">Nama Lengkap *</label>
                  <input v-model="form.admin_name" type="text" placeholder="Nama superadmin"
                    class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                </div>
                <div class="grid grid-cols-2 gap-3">
                  <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Email *</label>
                    <input v-model="form.admin_email" type="email" placeholder="admin@perusahaan.com"
                      class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                  </div>
                  <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Username</label>
                    <input v-model="form.admin_username" type="text" placeholder="Opsional"
                      class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                  </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                  <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">Password</label>
                    <input v-model="form.admin_password" type="text" placeholder="Kosongkan = auto-generate"
                      class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                  </div>
                  <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1.5">PIN (6 digit)</label>
                    <input v-model="form.admin_pin" type="text" maxlength="6" placeholder="Untuk login berlapis"
                      class="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" />
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="flex justify-end gap-3 mt-7">
            <button
              class="px-4 py-2.5 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition"
              @click="closeCreateModal"
            >
              Batal
            </button>
            <button
              :disabled="submitting || !form.name || !form.code || !form.admin_name || !form.admin_email"
              class="px-5 py-2.5 text-sm font-semibold text-white bg-teal-600 hover:bg-teal-700 disabled:opacity-50 disabled:cursor-not-allowed rounded-lg transition"
              @click="submitOnboarding"
            >
              {{ submitting ? 'Memproses...' : 'Daftarkan Organisasi' }}
            </button>
          </div>
        </div>

        <!-- Step 2: hasil (password ditampilkan sekali) -->
        <div v-else class="p-7 text-center">
          <div class="w-14 h-14 mx-auto rounded-full bg-emerald-100 flex items-center justify-center mb-4">
            <svg class="w-7 h-7 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
            </svg>
          </div>
          <h2 class="text-lg font-bold text-slate-900">Organisasi Berhasil Didaftarkan</h2>
          <p class="text-sm text-slate-500 mt-1">
            {{ onboardResult.organization.name }} ({{ onboardResult.organization.code }}) —
            admin: <strong>{{ onboardResult.admin.email }}</strong>
          </p>

          <div class="mt-6 bg-amber-50 border border-amber-200 rounded-xl p-4 text-left">
            <div class="text-xs font-bold text-amber-700 uppercase tracking-wide mb-2">
              {{ onboardResult.password_is_generated ? 'Password Otomatis (salin sekarang)' : 'Password yang Anda tentukan' }}
            </div>
            <div class="flex items-center gap-2">
              <code class="flex-1 bg-white border border-amber-200 rounded-lg px-3 py-2 text-sm font-mono font-bold text-slate-900">
                {{ onboardResult.generated_password }}
              </code>
              <button
                class="text-xs font-semibold px-3 py-2 rounded-lg bg-amber-600 text-white hover:bg-amber-700 transition"
                @click="copyPassword"
              >
                {{ copied ? 'Tersalin!' : 'Copy' }}
              </button>
            </div>
            <p class="text-[11px] text-amber-600 mt-2" v-if="onboardResult.password_is_generated">
              Password ini tidak akan ditampilkan lagi. Salin dan kirimkan ke superadmin organisasi.
            </p>
          </div>

          <button
            class="mt-6 w-full px-4 py-2.5 text-sm font-semibold text-white bg-slate-900 hover:bg-slate-800 rounded-lg transition"
            @click="closeCreateModal"
          >
            Selesai
          </button>
        </div>
      </div>
    </div>

    <!-- Modal: konfirmasi suspend/activate -->
    <div
      v-if="confirmAction"
      class="fixed inset-0 bg-slate-900/60 flex items-center justify-center p-4 z-50"
      @click.self="confirmAction = null"
    >
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-7 text-center">
        <h2 class="text-lg font-bold text-slate-900">
          {{ confirmAction.type === 'suspend' ? 'Suspend Organisasi?' : 'Aktifkan Organisasi?' }}
        </h2>
        <p class="text-sm text-slate-500 mt-2">
          <strong>{{ confirmAction.org.name }}</strong> —
          {{ confirmAction.type === 'suspend'
            ? 'seluruh pengguna organisasi ini tidak akan bisa login sampai diaktifkan kembali.'
            : 'pengguna organisasi ini akan bisa login kembali.' }}
        </p>
        <div class="flex justify-center gap-3 mt-6">
          <button
            class="px-4 py-2.5 text-sm font-semibold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition"
            @click="confirmAction = null"
          >
            Batal
          </button>
          <button
            :disabled="actionBusy"
            class="px-4 py-2.5 text-sm font-semibold text-white rounded-lg transition disabled:opacity-50"
            :class="confirmAction.type === 'suspend' ? 'bg-red-600 hover:bg-red-700' : 'bg-emerald-600 hover:bg-emerald-700'"
            @click="runConfirmAction"
          >
            {{ actionBusy ? 'Memproses...' : 'Ya, Lanjutkan' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Modal: hasil reset password -->
    <div
      v-if="resetResult"
      class="fixed inset-0 bg-slate-900/60 flex items-center justify-center p-4 z-50"
      @click.self="resetResult = null"
    >
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-7">
        <h2 class="text-lg font-bold text-slate-900 text-center">Password Direset</h2>
        <p class="text-sm text-slate-500 mt-2 text-center">
          Password baru untuk <strong>{{ resetResult.email }}</strong>
        </p>
        <div class="mt-5 bg-amber-50 border border-amber-200 rounded-xl p-4">
          <code class="block bg-white border border-amber-200 rounded-lg px-3 py-2 text-sm font-mono font-bold text-slate-900 text-center">
            {{ resetResult.password }}
          </code>
          <p class="text-[11px] text-amber-600 mt-2 text-center">Password ini hanya ditampilkan sekali.</p>
        </div>
        <button
          class="mt-6 w-full px-4 py-2.5 text-sm font-semibold text-white bg-slate-900 hover:bg-slate-800 rounded-lg transition"
          @click="resetResult = null"
        >
          Tutup
        </button>
      </div>
    </div>
  </div>
</template>
