<template>
  <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">
    <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight mb-4">Katalog Produk</h1>

    <!-- Toolbar: filter di kiri, pencarian + aksi di kanan (di luar border tabel) -->
    <div class="flex flex-col lg:flex-row lg:items-center gap-3 mb-5">
      <div class="flex flex-wrap items-center gap-2">
        <!-- Kategori -->
        <div class="relative" @click.stop>
          <button
            type="button"
            class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition max-w-[16rem]"
            @click="togglePanel('category')"
          >
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5a2 2 0 011.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z" />
            </svg>
            <span class="truncate">{{ categoryLabel }}</span>
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
            </svg>
          </button>

          <div
            v-if="openPanel === 'category'"
            class="absolute left-0 mt-2 w-56 max-h-72 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-lg py-1 z-30"
          >
            <button
              type="button"
              class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
              :class="!filterCategory ? 'text-teal-700 font-semibold' : 'text-slate-600'"
              @click="selectCategory('')"
            >
              Semua Kategori
              <svg v-if="!filterCategory" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
            </button>
            <button
              v-for="cat in categories"
              :key="cat.id"
              type="button"
              class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
              :class="filterCategory === String(cat.id) ? 'text-teal-700 font-semibold' : 'text-slate-600'"
              @click="selectCategory(cat.id)"
            >
              <span class="truncate text-left">{{ cat.name }}</span>
              <svg v-if="filterCategory === String(cat.id)" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
            </button>
          </div>
        </div>

        <!-- Brand (hanya jika user punya brand) -->
        <div v-if="brandOptions.length > 0" class="relative" @click.stop>
          <button
            type="button"
            class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition max-w-[16rem]"
            @click="togglePanel('brand')"
          >
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M20 7H4a1 1 0 00-1 1v10a1 1 0 001 1h16a1 1 0 001-1V8a1 1 0 00-1-1zM8 7V5a1 1 0 011-1h6a1 1 0 011 1v2" />
            </svg>
            <span class="truncate">{{ brandLabel }}</span>
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
            </svg>
          </button>

          <div
            v-if="openPanel === 'brand'"
            class="absolute left-0 mt-2 w-56 max-h-72 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-lg py-1 z-30"
          >
            <button
              type="button"
              class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
              :class="!filterBrand ? 'text-teal-700 font-semibold' : 'text-slate-600'"
              @click="selectBrand('')"
            >
              Semua Brand
              <svg v-if="!filterBrand" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
            </button>
            <button
              v-for="b in brandOptions"
              :key="b.id"
              type="button"
              class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
              :class="filterBrand === String(b.id) ? 'text-teal-700 font-semibold' : 'text-slate-600'"
              @click="selectBrand(b.id)"
            >
              <span class="truncate text-left">{{ b.name }}</span>
              <svg v-if="filterBrand === String(b.id)" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
            </button>
          </div>
        </div>

        <!-- Status -->
        <div class="relative" @click.stop>
          <button
            type="button"
            class="inline-flex items-center gap-2 px-3.5 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition"
            @click="togglePanel('status')"
          >
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M12 21a9 9 0 100-18 9 9 0 000 18z" />
            </svg>
            {{ statusLabel }}
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
            </svg>
          </button>

          <div
            v-if="openPanel === 'status'"
            class="absolute left-0 mt-2 w-44 bg-white border border-slate-200 rounded-xl shadow-lg py-1 z-30"
          >
            <button
              v-for="opt in statusOptions"
              :key="opt.value"
              type="button"
              class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
              :class="filterStatus === opt.value ? 'text-teal-700 font-semibold' : 'text-slate-600'"
              @click="selectStatus(opt.value)"
            >
              {{ opt.label }}
              <svg v-if="filterStatus === opt.value" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
              </svg>
            </button>
          </div>
        </div>
      </div>

      <div class="flex items-center gap-2 w-full lg:w-auto lg:ml-auto">
        <div class="relative flex-1 lg:flex-none lg:w-64">
          <svg
            class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"
            fill="none"
            stroke="currentColor"
            stroke-width="2"
            viewBox="0 0 24 24"
            aria-hidden="true"
          >
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
          </svg>
          <input
            v-model="search"
            @input="debouncedFetch"
            type="search"
            placeholder="Cari nama, SKU, barcode..."
            class="w-full pl-9 pr-3 py-2 text-sm text-slate-700 bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-400"
          />
        </div>

        <button
          v-if="can('product:create')"
          type="button"
          class="shrink-0 inline-flex items-center justify-center gap-2 px-4 py-2 bg-teal-600 hover:bg-teal-700 text-white text-sm font-semibold rounded-lg shadow-sm transition"
          @click="openCreateModal"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
          </svg>
          Tambah Produk
        </button>
      </div>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100">
      <div v-if="loading" class="flex items-center justify-center h-48">
        <div class="animate-spin w-8 h-8 border-4 border-teal-500 border-t-transparent rounded-full"></div>
      </div>

      <table v-else class="w-full">
        <thead class="bg-slate-50 border-b border-slate-100">
          <tr>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide rounded-tl-2xl">Produk</th>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">SKU</th>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Kategori</th>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Brand</th>
            <th class="text-right px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Harga</th>
            <th class="text-center px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Tipe</th>
            <th class="text-center px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide">Status</th>
            <th class="text-right px-6 py-3 text-xs font-semibold text-slate-500 tracking-wide rounded-tr-2xl">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
          <tr v-for="product in products" :key="product.id" class="hover:bg-slate-50 transition-colors">
            <td class="px-6 py-4">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-slate-100 rounded-lg overflow-hidden flex-shrink-0">
                  <img v-if="product.image_url" :src="product.image_url" class="w-full h-full object-cover" />
                  <div v-else class="w-full h-full flex items-center justify-center text-lg"></div>
                </div>
                <div>
                  <div class="font-medium text-slate-900">{{ product.name }}</div>
                  <div v-if="product.barcode" class="text-xs text-slate-400">{{ product.barcode }}</div>
                </div>
              </div>
            </td>
            <td class="px-6 py-4 text-sm text-slate-600 font-mono">{{ product.sku }}</td>
            <td class="px-6 py-4 text-sm text-slate-600">{{ product.category?.name ?? '—' }}</td>
            <td class="px-6 py-4">
              <span
                v-if="product.brand"
                class="text-xs px-2 py-1 rounded-full font-medium bg-indigo-50 text-indigo-700"
              >{{ product.brand.name }}</span>
              <span v-else class="text-xs px-2 py-1 rounded-full font-medium bg-slate-100 text-slate-500">Bersama</span>
            </td>
            <td class="px-6 py-4 text-right font-semibold text-slate-800">{{ formatCurrency(product.base_price) }}</td>
            <td class="px-6 py-4 text-center">
              <span class="text-xs px-2 py-1 rounded-full font-medium"
                :class="{
                  'bg-teal-100 text-teal-700': product.type === 'STANDARD',
                  'bg-purple-100 text-purple-700': product.type === 'VARIANT_PARENT',
                  'bg-amber-100 text-amber-700': product.type === 'COMBO',
                  'bg-slate-100 text-slate-700': product.type === 'INGREDIENT',
                }"
              >{{ product.type }}</span>
            </td>
            <td class="px-6 py-4 text-center">
              <span
                class="text-xs px-2 py-1 rounded-full font-medium"
                :class="product.is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'"
              >
                {{ product.is_active ? 'Aktif' : 'Nonaktif' }}
              </span>
            </td>
            <td class="px-6 py-4 text-right">
              <div class="relative inline-block text-left" @click.stop>
                <button
                  v-if="canEditProduct(product) || canDeleteProduct(product)"
                  type="button"
                  class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition"
                  :aria-expanded="openActionsId === product.id"
                  aria-label="Aksi"
                  @click="toggleActions(product.id)"
                >
                  <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                    <circle cx="4" cy="10" r="1.6" />
                    <circle cx="10" cy="10" r="1.6" />
                    <circle cx="16" cy="10" r="1.6" />
                  </svg>
                </button>
                <span v-else class="text-xs text-slate-300">—</span>

                <div
                  v-if="openActionsId === product.id"
                  class="absolute right-0 mt-1 w-32 bg-white border border-slate-200 rounded-xl shadow-lg py-1 z-30 text-left"
                >
                  <button
                    v-if="canEditProduct(product)"
                    type="button"
                    class="block w-full px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 transition"
                    @click="openEditModal(product)"
                  >
                    Edit
                  </button>
                  <button
                    v-if="canDeleteProduct(product)"
                    type="button"
                    class="w-full text-left px-3 py-2 text-sm text-rose-600 hover:bg-rose-50 transition"
                    @click="confirmDelete(product)"
                  >
                    Hapus
                  </button>
                </div>
              </div>
            </td>
          </tr>
          <tr v-if="products.length === 0">
            <td colspan="8" class="px-6 py-12 text-center text-slate-400">
              <div class="text-4xl mb-2"><AppIcon name="box" class="w-5 h-5" /></div>
              <div>Belum ada produk</div>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div v-if="pagination.last_page > 1" class="px-6 py-4 border-t border-slate-100 flex items-center justify-between text-sm text-slate-600">
        <span>Hal. {{ pagination.current_page }} dari {{ pagination.last_page }} ({{ pagination.total }} produk)</span>
        <div class="flex gap-2">
          <button
            @click="changePage(pagination.current_page - 1)"
            :disabled="pagination.current_page === 1"
            class="px-3 py-1.5 border border-slate-200 rounded-lg disabled:opacity-40 hover:bg-slate-50 transition-colors"
          >← Prev</button>
          <button
            @click="changePage(pagination.current_page + 1)"
            :disabled="pagination.current_page === pagination.last_page"
            class="px-3 py-1.5 border border-slate-200 rounded-lg disabled:opacity-40 hover:bg-slate-50 transition-colors"
          >Next →</button>
        </div>
      </div>
    </div>

    <!-- Modal Tambah/Edit Produk -->
    <Teleport to="body">
      <div
        v-if="showProductModal"
        class="fixed inset-0 z-[60] flex items-center justify-center overflow-hidden bg-slate-900/50 p-4 backdrop-blur-sm sm:p-6"
        role="dialog"
        aria-modal="true"
        aria-labelledby="product-modal-title"
      >
        <div class="flex max-h-full w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl ring-1 ring-slate-900/5">
          <div class="flex shrink-0 items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
            <h2 id="product-modal-title" class="text-lg font-semibold text-slate-900">
              {{ editingProductId ? 'Edit Produk' : 'Tambah Produk' }}
            </h2>
            <button
              type="button"
              class="-mr-1 rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
              aria-label="Tutup"
              @click="closeProductModal"
            >
              <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <div class="flex-1 overflow-y-auto px-5 py-5 sm:px-6">
            <CatalogProductForm
              :product-id="editingProductId"
              @saved="onProductSaved"
              @cancel="closeProductModal"
            />
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'

definePageMeta({ middleware: 'auth' })
useHead({ title: 'Katalog Produk - Admin' })

const { $api } = useNuxtApp()
const { user, can } = useAuth()

const brands = ref<any[]>([])
const filterBrand = ref('')

const brandScoped = computed(() => {
  const roles = user.value?.roles ?? []
  return roles.includes('BRAND_MANAGER') && !roles.includes('SUPERADMIN_HQ')
})

const myBrandIds = computed(() => (user.value?.brands ?? []).map((b) => b.id))

// Brand Manager memakai brand dari payload login (tidak butuh akses /brands).
const brandOptions = computed(() =>
  brandScoped.value ? (user.value?.brands ?? []) : brands.value,
)

const canEditProduct = (product: any) =>
  can('product:update') && (!brandScoped.value || myBrandIds.value.includes(product.brand_id))

const canDeleteProduct = (product: any) =>
  can('product:delete') && (!brandScoped.value || myBrandIds.value.includes(product.brand_id))

const products = ref<any[]>([])
const categories = ref<any[]>([])
const loading = ref(true)
const search = ref('')
const filterCategory = ref('')
const filterStatus = ref('')
const pagination = ref({ current_page: 1, last_page: 1, total: 0 })

// Panel dropdown toolbar: satu panel terbuka dalam satu waktu.
const openPanel = ref<'category' | 'brand' | 'status' | null>(null)
const togglePanel = (panel: 'category' | 'brand' | 'status') => {
  openPanel.value = openPanel.value === panel ? null : panel
}
// Menu aksi (titik tiga) per baris tabel.
const openActionsId = ref<number | null>(null)
const toggleActions = (id: number) => {
  openActionsId.value = openActionsId.value === id ? null : id
}
const closePanels = () => {
  openPanel.value = null
  openActionsId.value = null
}

// Modal Tambah/Edit Produk.
const showProductModal = ref(false)
const editingProductId = ref<number | null>(null)

function openCreateModal() {
  editingProductId.value = null
  showProductModal.value = true
  closePanels()
}

function openEditModal(product: any) {
  editingProductId.value = product.id
  showProductModal.value = true
  closePanels()
}

function closeProductModal() {
  showProductModal.value = false
}

function onProductSaved() {
  showProductModal.value = false
  fetchProducts(pagination.value.current_page)
}

const statusOptions = [
  { value: '', label: 'Semua Status' },
  { value: 'true', label: 'Aktif' },
  { value: 'false', label: 'Nonaktif' },
]

const categoryLabel = computed(() => {
  if (!filterCategory.value) return 'Semua Kategori'
  return categories.value.find((cat) => String(cat.id) === filterCategory.value)?.name ?? 'Semua Kategori'
})

const brandLabel = computed(() => {
  if (!filterBrand.value) return 'Semua Brand'
  return brandOptions.value.find((b) => String(b.id) === filterBrand.value)?.name ?? 'Semua Brand'
})

const statusLabel = computed(
  () => statusOptions.find((opt) => opt.value === filterStatus.value)?.label ?? 'Semua Status',
)

const selectCategory = (id: number | '') => {
  filterCategory.value = id === '' ? '' : String(id)
  closePanels()
  fetchProducts()
}

const selectBrand = (id: number | '') => {
  filterBrand.value = id === '' ? '' : String(id)
  closePanels()
  fetchProducts()
}

const selectStatus = (value: string) => {
  filterStatus.value = value
  closePanels()
  fetchProducts()
}

let searchTimeout: ReturnType<typeof setTimeout>
const debouncedFetch = () => {
  clearTimeout(searchTimeout)
  searchTimeout = setTimeout(fetchProducts, 400)
}

async function fetchProducts(page = 1) {
  loading.value = true
  try {
    const params = new URLSearchParams()
    if (search.value) params.set('search', search.value)
    if (filterCategory.value) params.set('category_id', filterCategory.value)
    if (filterBrand.value) params.set('brand_id', filterBrand.value)
    if (filterStatus.value) params.set('is_active', filterStatus.value)
    params.set('page', String(page))

    const data = await $api(`/products?${params}`)
    products.value = data.data
    pagination.value = {
      current_page: data.current_page,
      last_page: data.last_page,
      total: data.total,
    }
  } finally {
    loading.value = false
  }
}

async function loadCategories() {
  const data = await $api('/categories')
  categories.value = data.data
}

async function loadBrands() {
  try {
    const data = await $api('/brands')
    brands.value = data.data
  } catch {
    brands.value = []
  }
}

function changePage(page: number) {
  fetchProducts(page)
}

async function confirmDelete(product: any) {
  if (!confirm(`Hapus produk "${product.name}"?`)) return
  await $api(`/products/${product.id}`, { method: 'DELETE' })
  fetchProducts()
}

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v)

onMounted(() => {
  document.addEventListener('click', closePanels)
  fetchProducts()
  loadCategories()
  loadBrands()
})

onBeforeUnmount(() => {
  document.removeEventListener('click', closePanels)
})
</script>
