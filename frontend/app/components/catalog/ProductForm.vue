<script setup lang="ts">
const props = withDefaults(defineProps<{ productId?: number | null }>(), { productId: null })

const emit = defineEmits<{
  (e: 'saved', id: number | null): void
  (e: 'cancel'): void
}>()

const { $api } = useNuxtApp()
const { user } = useAuth()

const isEdit = computed(() => !!props.productId)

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

const brandSelectOptions = computed(() => {
  const options = brandOptions.value.map((b: any) => ({
    value: b.id as number,
    label: `${b.name} (${typeLabel(b.business_type)})`,
  }))

  return brandScoped.value
    ? options
    : [{ value: '' as const, label: 'Katalog Bersama (semua brand)' }, ...options]
})

const categorySelectOptions = computed(() => [
  { value: '' as const, label: 'Tanpa Kategori' },
  ...categories.value.map((c: any) => ({ value: c.id as number, label: c.name })),
])

const typeOptions = [
  { value: 'STANDARD', label: 'Standard' },
  { value: 'VARIANT_PARENT', label: 'Memiliki Varian' },
  { value: 'COMBO', label: 'Paket / Combo' },
  { value: 'INGREDIENT', label: 'Bahan Baku' },
]

const unitOptions = [
  { value: 'PCS', label: 'PCS' },
  { value: 'KG', label: 'KG' },
  { value: 'PORTION', label: 'Porsi' },
  { value: 'LITER', label: 'Liter' },
]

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
    const data = await $api(`/products/${props.productId}/outlet-prices`)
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

    const res = await $api(`/outlets/${row.outlet_id}/products/${props.productId}/price`, {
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
  category_id: '' as number | '',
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
    const data = await $api(`/products/${props.productId}`)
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
      await $api(`/products/${props.productId}`, { method: 'PUT', body: payload })
      emit('saved', props.productId)
      return
    }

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
        alert(`Produk tersimpan, tetapi ketersediaan gagal diatur untuk: ${failed.join(', ')}. Atur manual lewat menu Edit.`)
      }
    }

    emit('saved', productId ?? null)
  } catch (e: any) {
    const errors = e?.data?.errors
    error.value = errors ? Object.values(errors).flat().join(', ') : (e?.data?.message ?? 'Gagal menyimpan produk.')
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <form @submit.prevent="save" class="space-y-5">
    <div class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
      <div class="sm:col-span-2">
        <label class="form-label">Nama Produk *</label>
        <input v-model="form.name" type="text" required class="input-field" placeholder="Contoh: Nasi Goreng Spesial" />
      </div>

      <div>
        <label class="form-label">SKU *</label>
        <input v-model="form.sku" type="text" required class="input-field" placeholder="NGS-001" />
      </div>
      <div>
        <label class="form-label">Barcode</label>
        <input v-model="form.barcode" type="text" class="input-field" placeholder="8801234567890" />
      </div>

      <div>
        <label class="form-label">Brand *</label>
        <FormSelect v-model="form.brand_id" :options="brandSelectOptions" placeholder="Pilih Brand" />
        <p v-if="brandScoped" class="mt-1 text-xs text-slate-500">
          Produk hanya tampil di outlet brand ini.
        </p>
      </div>
      <div>
        <label class="form-label">Kategori</label>
        <FormSelect v-model="form.category_id" :options="categorySelectOptions" placeholder="Pilih Kategori" />
      </div>

      <div>
        <label class="form-label">Tipe</label>
        <FormSelect v-model="form.type" :options="typeOptions" />
      </div>
      <div>
        <label class="form-label">Satuan</label>
        <FormSelect v-model="form.unit" :options="unitOptions" />
      </div>

      <div>
        <label class="form-label">Harga Jual (Rp) *</label>
        <input v-model.number="form.base_price" type="number" min="0" required class="input-field" />
      </div>
      <div>
        <label class="form-label">Harga Pokok (Rp)</label>
        <input v-model.number="form.base_cost" type="number" min="0" class="input-field" />
      </div>

      <div class="sm:col-span-2">
        <label class="form-label">Gambar Produk (opsional)</label>
        <div class="flex items-center gap-4">
          <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-slate-200 bg-slate-50">
            <img v-if="form.image_url" :src="form.image_url" alt="Preview" class="h-full w-full object-cover" />
            <AppIcon v-else name="tag" class="h-7 w-7 text-slate-300" />
          </div>
          <div class="flex-1 space-y-1.5">
            <input
              type="file"
              accept="image/jpeg,image/png,image/jpg,image/webp"
              :disabled="uploadingImage"
              class="block w-full cursor-pointer text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-teal-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-teal-700 hover:file:bg-teal-100"
              @change="handleImageUpload"
            />
            <p class="text-xs text-slate-400">
              {{ uploadingImage ? 'Mengunggah gambar...' : 'Format JPG, PNG, atau WEBP (maks. 2MB).' }}
            </p>
            <button
              v-if="form.image_url"
              type="button"
              class="text-xs font-medium text-rose-600 hover:underline"
              @click="form.image_url = ''"
            >
              Hapus gambar
            </button>
          </div>
        </div>
      </div>

      <div class="sm:col-span-2">
        <label class="form-label">Deskripsi</label>
        <textarea
          v-model="form.description"
          rows="3"
          class="input-field resize-none"
          placeholder="Deskripsi singkat produk..."
        ></textarea>
      </div>

      <div class="flex flex-wrap items-center gap-x-6 gap-y-2 sm:col-span-2">
        <label class="flex cursor-pointer items-center gap-2">
          <input v-model="form.is_track_stock" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500" />
          <span class="text-sm text-slate-700">Lacak Stok</span>
        </label>
        <label class="flex cursor-pointer items-center gap-2">
          <input v-model="form.tax_included" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500" />
          <span class="text-sm text-slate-700">Harga sudah include pajak</span>
        </label>
        <label class="flex cursor-pointer items-center gap-2">
          <input v-model="form.is_active" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500" />
          <span class="text-sm text-slate-700">Aktif</span>
        </label>
      </div>
    </div>

    <!-- Ketersediaan per Outlet (hanya mode buat) -->
    <div v-if="!isEdit" class="border-t border-slate-100 pt-4">
      <h3 class="text-sm font-semibold text-slate-900">Ketersediaan per Outlet</h3>
      <p class="mt-1 text-xs text-slate-500">
        Hilangkan centang untuk outlet yang tidak menjual produk ini.
      </p>
      <div class="mt-3 max-h-44 space-y-2 overflow-y-auto pr-1">
        <label
          v-for="row in outletAvailability"
          :key="row.outlet_id"
          class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 p-2.5 transition-colors hover:bg-slate-50"
        >
          <input v-model="row.is_available" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500" />
          <div class="min-w-0">
            <div class="truncate text-sm font-medium text-slate-800">{{ row.outlet_name }}</div>
            <div class="text-xs" :class="row.is_available ? 'text-slate-400' : 'font-semibold text-amber-600'">
              {{ row.is_available ? 'Tersedia' : 'Tidak dijual di outlet ini' }}
            </div>
          </div>
        </label>
        <p v-if="!outletAvailability.length" class="text-sm text-slate-400">Belum ada outlet.</p>
      </div>
    </div>

    <!-- Harga per Outlet (khusus mode edit) -->
    <div v-if="isEdit" class="border-t border-slate-100 pt-4">
      <h3 class="text-sm font-semibold text-slate-900">Harga per Outlet</h3>
      <p class="mt-1 text-xs text-slate-500">
        Harga khusus meng-override harga master ({{ formatCurrency(form.base_price) }}) di outlet terkait.
        Kosongkan untuk mengikuti harga master.
      </p>

      <div v-if="loadingOutlePrices" class="py-3 text-sm text-slate-400">Memuat data harga outlet...</div>
      <div v-else class="mt-3 max-h-60 space-y-2 overflow-y-auto pr-1">
        <div
          v-for="row in outletPrices"
          :key="row.outlet_id"
          class="rounded-lg border border-slate-200 p-2.5 transition-colors hover:bg-slate-50"
        >
          <div class="flex flex-wrap items-center gap-3">
            <div class="min-w-0 flex-1">
              <div class="truncate text-sm font-medium text-slate-800">{{ row.outlet_name }}</div>
              <div class="font-mono text-xs text-slate-400">{{ row.outlet_code }}</div>
            </div>
            <div class="flex items-center gap-2">
              <label class="flex cursor-pointer items-center gap-1.5 text-xs text-slate-600">
                <input
                  v-model="row.is_available"
                  type="checkbox"
                  class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500"
                  @change="saveOutletPrice(row)"
                />
                Tersedia
              </label>
              <input
                v-model.number="row.customPriceInput"
                type="number"
                min="0"
                :placeholder="formatCurrency(row.base_price)"
                class="w-36 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-800 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20"
              />
              <button
                type="button"
                :disabled="row.saving"
                class="rounded-lg bg-teal-600 px-3 py-2 text-xs font-semibold text-white transition-colors hover:bg-teal-700 disabled:opacity-50"
                @click="saveOutletPrice(row)"
              >
                {{ row.saving ? '...' : 'Simpan' }}
              </button>
            </div>
          </div>
          <div
            v-if="row.custom_price !== null && Number(row.custom_price) !== Number(row.base_price)"
            class="mt-2 text-[11px] font-semibold text-amber-600"
          >
            Harga khusus aktif: {{ formatCurrency(row.custom_price) }} (berbeda dari master)
          </div>
        </div>
      </div>
    </div>

    <!-- Modifier Groups: hanya untuk F&B / HYBRID. -->
    <div v-if="showModifiers" class="border-t border-slate-100 pt-4">
      <h3 class="text-sm font-semibold text-slate-900">Modifier Groups</h3>
      <p class="mt-1 text-xs text-slate-500">
        Pilih grup modifier yang berlaku untuk produk ini (topping, level pedas, dll.).
      </p>
      <div class="mt-3 grid max-h-44 grid-cols-1 gap-2 overflow-y-auto pr-1 sm:grid-cols-2">
        <label
          v-for="group in modifierGroups"
          :key="group.id"
          class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 p-2.5 transition-colors hover:bg-slate-50"
        >
          <input v-model="form.modifier_group_ids" type="checkbox" :value="group.id" class="h-4 w-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500" />
          <div>
            <div class="text-sm font-medium text-slate-800">{{ group.name }}</div>
            <div class="text-xs text-slate-400">{{ group.options?.length ?? 0 }} opsi</div>
          </div>
        </label>
      </div>
    </div>

    <div v-if="error" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
      {{ error }}
    </div>

    <div class="grid grid-cols-2 gap-3 pt-1">
      <button
        type="button"
        class="rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50"
        @click="emit('cancel')"
      >
        Batal
      </button>
      <button
        type="submit"
        :disabled="saving"
        class="rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-teal-700 disabled:opacity-50"
      >
        {{ saving ? 'Menyimpan...' : isEdit ? 'Simpan Perubahan' : 'Simpan Produk' }}
      </button>
    </div>
  </form>
</template>

<style scoped>
.form-label {
  @apply mb-1.5 block text-sm font-medium text-slate-700;
}
.input-field {
  @apply w-full rounded-lg border border-slate-200 px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-teal-500 focus:outline-none focus:ring-2 focus:ring-teal-500/20;
}
</style>
