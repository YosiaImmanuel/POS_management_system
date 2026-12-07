<template>
  <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">
    <div class="mb-6">
      <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">{{ isEdit ? 'Edit Produk' : 'Tambah Produk' }}</h1>
    </div>

    <form @submit.prevent="save" class="space-y-6">
      <!-- Basic Info -->
      <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
        <h2 class="font-semibold text-slate-800 mb-4">Informasi Utama</h2>
        <div class="grid grid-cols-2 gap-4">
          <div class="col-span-2">
            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Produk *</label>
            <input v-model="form.name" type="text" required class="input-field" placeholder="Contoh: Nasi Goreng Spesial" />
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">SKU *</label>
            <input v-model="form.sku" type="text" required class="input-field" placeholder="NGS-001" />
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Barcode</label>
            <input v-model="form.barcode" type="text" class="input-field" placeholder="8801234567890" />
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Brand *</label>
            <select v-model="form.brand_id" class="input-field">
              <option v-if="!brandScoped" value="">Katalog Bersama (semua brand)</option>
              <option v-for="b in brandOptions" :key="b.id" :value="b.id">
                {{ b.name }} ({{ typeLabel(b.business_type) }})
              </option>
            </select>
            <p v-if="brandScoped" class="text-xs text-slate-500 mt-1">
              Produk hanya tampil di outlet brand ini.
            </p>
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Kategori</label>
            <select v-model="form.category_id" class="input-field">
              <option value="">Tanpa Kategori</option>
              <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Tipe</label>
            <select v-model="form.type" class="input-field">
              <option value="STANDARD">Standard</option>
              <option value="VARIANT_PARENT">Memiliki Varian</option>
              <option value="COMBO">Paket / Combo</option>
              <option value="INGREDIENT">Bahan Baku</option>
            </select>
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Harga Jual (Rp) *</label>
            <input v-model.number="form.base_price" type="number" min="0" required class="input-field" />
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Harga Pokok (Rp)</label>
            <input v-model.number="form.base_cost" type="number" min="0" class="input-field" />
          </div>
          <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">Satuan</label>
            <select v-model="form.unit" class="input-field">
              <option value="PCS">PCS</option>
              <option value="KG">KG</option>
              <option value="PORTION">Porsi</option>
              <option value="LITER">Liter</option>
            </select>
          </div>
          <div class="col-span-2">
            <label class="block text-sm font-medium text-slate-700 mb-1">Gambar Produk (opsional)</label>
            <div class="flex items-center gap-4">
              <div class="w-20 h-20 rounded-xl border border-slate-200 bg-slate-50 overflow-hidden flex items-center justify-center shrink-0">
                <img v-if="form.image_url" :src="form.image_url" alt="Preview" class="w-full h-full object-cover" />
                <AppIcon v-else name="tag" class="w-7 h-7 text-slate-300" />
              </div>
              <div class="flex-1 space-y-1.5">
                <input
                  type="file"
                  accept="image/jpeg,image/png,image/jpg,image/webp"
                  @change="handleImageUpload"
                  :disabled="uploadingImage"
                  class="block w-full text-sm text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-teal-50 file:text-teal-700 hover:file:bg-teal-100 cursor-pointer"
                />
                <p class="text-xs text-slate-400">
                  {{ uploadingImage ? 'Mengunggah gambar...' : 'Format JPG, PNG, atau WEBP (maks. 2MB).' }}
                </p>
                <button
                  v-if="form.image_url"
                  type="button"
                  @click="form.image_url = ''"
                  class="text-xs text-rose-600 hover:underline font-medium cursor-pointer"
                >
                  Hapus gambar
                </button>
              </div>
            </div>
          </div>
          <div class="col-span-2">
            <label class="block text-sm font-medium text-slate-700 mb-1">Deskripsi</label>
            <textarea v-model="form.description" rows="3" class="input-field resize-none" placeholder="Deskripsi singkat produk..."></textarea>
          </div>
          <div class="flex items-center gap-6">
            <label class="flex items-center gap-2 cursor-pointer">
              <input v-model="form.is_track_stock" type="checkbox" class="w-4 h-4 rounded text-blue-600" />
              <span class="text-sm text-slate-700">Lacak Stok</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
              <input v-model="form.tax_included" type="checkbox" class="w-4 h-4 rounded text-blue-600" />
              <span class="text-sm text-slate-700">Harga sudah include pajak</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer">
              <input v-model="form.is_active" type="checkbox" class="w-4 h-4 rounded text-blue-600" />
              <span class="text-sm text-slate-700">Aktif</span>
            </label>
          </div>
        </div>
      </div>

      <!-- Harga per Outlet (khusus mode edit) -->
      <div v-if="isEdit" class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
        <h2 class="font-semibold text-slate-800 mb-1">Harga per Outlet</h2>
        <p class="text-sm text-slate-500 mb-4">
          Harga khusus meng-override harga master ({{ formatCurrency(form.base_price) }}) di outlet terkait.
          Kosongkan untuk mengikuti harga master.
        </p>
        <div v-if="loadingOutlePrices" class="text-sm text-slate-400 py-3">Memuat data harga outlet...</div>
        <div v-else class="space-y-2">
          <div
            v-for="row in outletPrices"
            :key="row.outlet_id"
            class="flex flex-wrap items-center gap-3 p-3 border border-slate-200 rounded-xl hover:bg-slate-50 transition-colors"
          >
            <div class="min-w-0 flex-1">
              <div class="text-sm font-semibold text-slate-800 truncate">{{ row.outlet_name }}</div>
              <div class="text-xs text-slate-400 font-mono">{{ row.outlet_code }}</div>
            </div>
            <div class="flex items-center gap-2">
              <label class="flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer">
                <input
                  v-model="row.is_available"
                  type="checkbox"
                  class="w-4 h-4 rounded text-blue-600"
                  @change="saveOutletPrice(row)"
                />
                Tersedia
              </label>
              <input
                v-model.number="row.customPriceInput"
                type="number"
                min="0"
                :placeholder="formatCurrency(row.base_price)"
                class="w-40 border border-slate-200 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-400"
              />
              <button
                type="button"
                :disabled="row.saving"
                @click="saveOutletPrice(row)"
                class="px-3 py-2 bg-teal-600 text-white text-xs font-bold rounded-lg hover:bg-teal-700 disabled:opacity-50 transition-colors cursor-pointer"
              >
                {{ row.saving ? '...' : 'Simpan' }}
              </button>
            </div>
            <div
              v-if="row.custom_price !== null && Number(row.custom_price) !== Number(row.base_price)"
              class="w-full text-[11px] font-bold text-amber-600"
            >
              <AppIcon name="alert" class="w-4 h-4" /> Harga khusus aktif: {{ formatCurrency(row.custom_price) }} (berbeda dari master)
            </div>
          </div>
        </div>
      </div>

      <!-- Ketersediaan per Outlet (hanya mode buat) -->
      <div v-if="!isEdit" class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
        <h2 class="font-semibold text-slate-800 mb-1">Ketersediaan per Outlet</h2>
        <p class="text-sm text-slate-500 mb-4">
          Hilangkan centang untuk outlet yang tidak menjual produk ini. Semua outlet tercentang secara default.
        </p>
        <div class="space-y-2">
          <label
            v-for="row in outletAvailability"
            :key="row.outlet_id"
            class="flex items-center gap-2 p-3 border border-slate-200 rounded-xl hover:bg-slate-50 transition-colors cursor-pointer"
          >
            <input
              v-model="row.is_available"
              type="checkbox"
              class="w-4 h-4 rounded text-blue-600"
            />
            <div class="min-w-0">
              <div class="text-sm font-semibold text-slate-800 truncate">{{ row.outlet_name }}</div>
              <div class="text-xs" :class="row.is_available ? 'text-slate-400' : 'text-amber-600 font-semibold'">
                {{ row.is_available ? 'Tersedia' : 'Tidak dijual di outlet ini' }}
              </div>
            </div>
          </label>
          <p v-if="!outletAvailability.length" class="text-sm text-slate-400">Belum ada outlet.</p>
        </div>
      </div>

      <!-- Modifier Groups: hanya untuk F&B / HYBRID. -->
      <div v-if="showModifiers" class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
        <h2 class="font-semibold text-slate-800 mb-4">Modifier Groups</h2>
        <p class="text-sm text-slate-500 mb-4">Pilih grup modifier yang berlaku untuk produk ini (topping, level pedas, dll.)</p>
        <div class="grid grid-cols-2 gap-2">
          <label
            v-for="group in modifierGroups"
            :key="group.id"
            class="flex items-center gap-2 p-3 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-50 transition-colors"
          >
            <input
              type="checkbox"
              :value="group.id"
              v-model="form.modifier_group_ids"
              class="w-4 h-4 text-blue-600 rounded"
            />
            <div>
              <div class="text-sm font-medium text-slate-800">{{ group.name }}</div>
              <div class="text-xs text-slate-400">{{ group.options?.length ?? 0 }} opsi</div>
            </div>
          </label>
        </div>
      </div>

      <div v-if="error" class="p-4 bg-red-50 border border-red-200 rounded-xl text-red-700 text-sm">{{ error }}</div>

      <div class="flex gap-3">
        <NuxtLink to="/admin/catalog/products" class="px-6 py-3 border border-slate-200 rounded-xl font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
          Batal
        </NuxtLink>
        <button type="submit" :disabled="saving" class="px-6 py-3 bg-teal-600 text-white rounded-xl font-semibold hover:bg-teal-700 disabled:opacity-50 transition-colors">
          <span v-if="saving">Menyimpan...</span>
          <span v-else>{{ isEdit ? 'Update Produk' : 'Simpan Produk' }}</span>
        </button>
      </div>
    </form>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'

definePageMeta({ middleware: 'auth' })

const route = useRoute()
const router = useRouter()
const { $api } = useNuxtApp()
const { user } = useAuth()

// Modifier (topping, level pedas) hanya relevan untuk F&B. Retail memakai
// tipe brand-nya karena Brand Manager tidak punya outlet aktif.
const businessType = computed(() => {
  const active = user.value?.active_outlet?.business_type
  return active ?? user.value?.business_type ?? 'HYBRID'
})
// Tipe brand yang dipilih lebih tepat daripada tipe user: HQ (HYBRID) yang
// membuat produk untuk brand retail tidak perlu melihat Modifier Groups.
const selectedBrand = computed(() =>
  brands.value.find((b: any) => Number(b.id) === Number(form.value.brand_id)),
)
const effectiveBusinessType = computed(() => selectedBrand.value?.business_type ?? businessType.value)
const showModifiers = computed(() => effectiveBusinessType.value !== 'RETAIL')

const typeLabel = (type?: string) =>
  type === 'FNB' ? 'F&B' : type === 'RETAIL' ? 'Retail' : 'Hybrid'

const isEdit = computed(() => route.params.id !== undefined)
useHead({ title: isEdit.value ? 'Edit Produk' : 'Tambah Produk' })

const categories = ref<any[]>([])
const modifierGroups = ref<any[]>([])
const brands = ref<any[]>([])

const brandScoped = computed(() => {
  const roles = user.value?.roles ?? []
  return roles.includes('BRAND_MANAGER') && !roles.includes('SUPERADMIN_HQ')
})

const myBrandIds = computed(() => (user.value?.brands ?? []).map((b) => b.id))

// Brand Manager memakai brand dari payload login (tidak butuh akses /brands).
const brandOptions = computed(() =>
  brandScoped.value ? (user.value?.brands ?? []) : brands.value,
)
const saving = ref(false)
const error = ref('')

const outletPrices = ref<any[]>([])
const loadingOutlePrices = ref(false)

// Mode buat: pilih outlet mana saja yang menjual produk ini (default semua).
const outletAvailability = ref<Array<{ outlet_id: number; outlet_name: string; is_available: boolean }>>([])

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v || 0)

async function loadOutletPrices() {
  if (!isEdit.value) return
  loadingOutlePrices.value = true
  try {
    const data = await $api(`/products/${route.params.id}/outlet-prices`)
    outletPrices.value = (data.data || []).map((row: any) => ({
      ...row,
      customPriceInput: row.custom_price !== null ? Number(row.custom_price) : null,
      saving: false,
    }))
  } catch (e: any) {
    console.error('Gagal memuat harga outlet:', e)
  } finally {
    loadingOutlePrices.value = false
  }
}

async function saveOutletPrice(row: any) {
  row.saving = true
  try {
    const customPrice =
      row.customPriceInput === null || row.customPriceInput === undefined || (row.customPriceInput as number) <= 0
        ? null
        : Number(row.customPriceInput)

    const res = await $api(`/outlets/${row.outlet_id}/products/${route.params.id}/price`, {
      method: 'PUT',
      body: { custom_price: customPrice, is_available: row.is_available },
    })
    row.custom_price = res.data?.custom_price ?? customPrice
    row.is_available = res.data?.is_available ?? row.is_available
  } catch (e: any) {
    const errors = e?.data?.errors
    alert(errors ? Object.values(errors).flat().join(', ') : (e?.data?.message ?? 'Gagal menyimpan harga outlet.'))
  } finally {
    row.saving = false
  }
}

const uploadingImage = ref(false)

async function handleImageUpload(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (!file) return

  uploadingImage.value = true
  try {
    const formData = new FormData()
    formData.append('image', file)
    const res = await $api('/products/upload-image', {
      method: 'POST',
      body: formData,
    })
    form.value.image_url = res.data.image_url
  } catch (e: any) {
    alert(e?.data?.message ?? 'Gagal mengunggah gambar.')
  } finally {
    uploadingImage.value = false
    input.value = ''
  }
}

const form = ref({
  name: '',
  sku: '',
  barcode: '',
  brand_id: '' as number | '',
  category_id: '',
  type: 'STANDARD',
  base_price: 0,
  base_cost: 0,
  unit: 'PCS',
  image_url: '',
  description: '',
  is_track_stock: true,
  tax_included: false,
  is_active: true,
  modifier_group_ids: [] as number[],
})

onMounted(async () => {
  const [catData, modData, brandData] = await Promise.all([
    $api('/categories'),
    $api('/modifier-groups'),
    $api('/brands').catch(() => ({ data: [] })),
  ])
  categories.value = catData.data
  modifierGroups.value = modData.data
  brands.value = brandData.data || []

  // Brand Manager dengan satu brand: langsung terisi, tidak perlu memilih.
  if (brandScoped.value && brandOptions.value.length === 1) {
    form.value.brand_id = brandOptions.value[0].id
  }

  if (isEdit.value) {
    const data = await $api(`/products/${route.params.id}`)
    const p = data.data
    form.value = {
      name: p.name,
      sku: p.sku,
      barcode: p.barcode ?? '',
      brand_id: p.brand_id ?? '',
      category_id: p.category_id ?? '',
      type: p.type,
      base_price: p.base_price,
      base_cost: p.base_cost,
      unit: p.unit,
      image_url: p.image_url ?? '',
      description: p.description ?? '',
      is_track_stock: p.is_track_stock,
      tax_included: p.tax_included,
      is_active: p.is_active,
      modifier_group_ids: p.modifier_groups?.map((g: any) => g.id) ?? [],
    }

    await loadOutletPrices()
  } else {
    const outletRes = await $api('/outlets')
    const list = (outletRes.data?.data || outletRes.data || []).filter(
      (o: any) => !brandScoped.value || myBrandIds.value.includes(o.brand_id),
    )
    outletAvailability.value = list.map((o: any) => ({
      outlet_id: o.id,
      outlet_name: o.name,
      is_available: true,
    }))
  }
})

async function save() {
  saving.value = true
  error.value = ''
  try {
    const payload = {
      ...form.value,
      brand_id: form.value.brand_id || null,
      category_id: form.value.category_id || null,
    }
    if (isEdit.value) {
      await $api(`/products/${route.params.id}`, { method: 'PUT', body: payload })
    } else {
      const created = await $api('/products', { method: 'POST', body: payload })
      const productId = created.data?.id

      // Terapkan pilihan outlet: hanya outlet yang tidak dicentang yang dikirimi
      // is_available = false (outlet lain otomatis tetap tersedia).
      if (productId) {
        const failed: string[] = []
        for (const row of outletAvailability.value) {
          if (row.is_available) continue
          try {
            await $api(`/outlets/${row.outlet_id}/products/${productId}/price`, {
              method: 'PUT',
              body: { custom_price: null, is_available: false },
            })
          } catch {
            failed.push(row.outlet_name)
          }
        }

        if (failed.length) {
          alert(`Produk tersimpan, tetapi ketersediaan gagal diatur untuk: ${failed.join(', ')}. Atur manual di halaman edit.`)
          router.push(`/admin/catalog/products/${productId}/edit`)
          return
        }
      }
    }
    router.push('/admin/catalog/products')
  } catch (e: any) {
    const errors = e?.data?.errors
    error.value = errors ? Object.values(errors).flat().join(', ') : (e?.data?.message ?? 'Gagal menyimpan produk.')
  } finally {
    saving.value = false
  }
}
</script>

<style scoped>
.input-field {
  @apply w-full border border-slate-200 rounded-xl px-4 py-2.5 text-slate-800 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400;
}
</style>
