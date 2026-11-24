<template>
  <div class="p-6 max-w-7xl mx-auto">
    <div class="mb-4">
      <NuxtLink to="/" class="text-xs font-semibold text-blue-600 hover:underline inline-flex items-center gap-1">
        <span>&larr;</span>
        <span>Kembali ke Dashboard</span>
      </NuxtLink>
    </div>
    <div class="flex items-center justify-between mb-6">
      <div>
        <h1 class="text-2xl font-bold text-slate-900">Katalog Produk</h1>
        <p class="text-slate-500 text-sm mt-1">Kelola daftar menu dan katalog produk restoran</p>
      </div>
      <NuxtLink
        v-if="can('product:create')"
        to="/admin/catalog/products/create"
        class="px-4 py-2 bg-blue-600 text-white rounded-xl font-semibold hover:bg-blue-700 transition-colors"
      >
        + Tambah Produk
      </NuxtLink>
    </div>

    <!-- Filters -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-4 mb-6 flex flex-wrap gap-3">
      <input
        v-model="search"
        @input="debouncedFetch"
        type="text"
        placeholder="Cari nama, SKU, barcode..."
        class="flex-1 min-w-48 border border-slate-200 rounded-xl px-4 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-400"
      />
      <select
        v-model="filterCategory"
        @change="fetchProducts"
        class="border border-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none"
      >
        <option value="">Semua Kategori</option>
        <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
      </select>
      <select
        v-if="brandOptions.length > 0"
        v-model="filterBrand"
        @change="fetchProducts"
        class="border border-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none"
      >
        <option value="">Semua Brand</option>
        <option v-for="b in brandOptions" :key="b.id" :value="b.id">{{ b.name }}</option>
      </select>
      <select
        v-model="filterStatus"
        @change="fetchProducts"
        class="border border-slate-200 rounded-xl px-3 py-2 text-sm focus:outline-none"
      >
        <option value="">Semua Status</option>
        <option value="true">Aktif</option>
        <option value="false">Nonaktif</option>
      </select>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
      <div v-if="loading" class="flex items-center justify-center h-48">
        <div class="animate-spin w-8 h-8 border-4 border-blue-500 border-t-transparent rounded-full"></div>
      </div>

      <table v-else class="w-full">
        <thead class="bg-slate-50 border-b border-slate-100">
          <tr>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Produk</th>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">SKU</th>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Kategori</th>
            <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Brand</th>
            <th class="text-right px-6 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Harga</th>
            <th class="text-center px-6 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Tipe</th>
            <th class="text-center px-6 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Status</th>
            <th class="px-6 py-3"></th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-50">
          <tr v-for="product in products" :key="product.id" class="hover:bg-slate-50 transition-colors">
            <td class="px-6 py-4">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-slate-100 rounded-lg overflow-hidden flex-shrink-0">
                  <img v-if="product.image_url" :src="product.image_url" class="w-full h-full object-cover" />
                  <div v-else class="w-full h-full flex items-center justify-center text-lg">🍽️</div>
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
                  'bg-blue-100 text-blue-700': product.type === 'STANDARD',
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
            <td class="px-6 py-4">
              <div class="flex gap-2 justify-end">
                <NuxtLink
                  v-if="canEditProduct(product)"
                  :to="`/admin/catalog/products/${product.id}/edit`"
                  class="text-sm text-blue-600 hover:text-blue-800 font-medium"
                >Edit</NuxtLink>
                <button
                  v-if="canDeleteProduct(product)"
                  @click="confirmDelete(product)"
                  class="text-sm text-red-500 hover:text-red-700 font-medium"
                >Hapus</button>
              </div>
            </td>
          </tr>
          <tr v-if="products.length === 0">
            <td colspan="8" class="px-6 py-12 text-center text-slate-400">
              <div class="text-4xl mb-2">📦</div>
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
  fetchProducts()
  loadCategories()
  loadBrands()
})
</script>
