<script setup lang="ts">
const { $api } = useNuxtApp()

const recipes = ref<any[]>([])
const products = ref<any[]>([])
const loading = ref(true)
const saving = ref(false)
const error = ref('')

const form = ref({
  id: null as number | null,
  product_id: '',
  variant_id: '',
  yield_quantity: 1,
  notes: '',
  ingredients: [{ ingredient_product_id: '', quantity: 1, unit: 'gram', waste_percentage: 0 }] as any[],
})

const money = (value: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value || 0)

const estimatedCost = computed(() => {
  const total = form.value.ingredients.reduce((sum, line) => {
    const product = products.value.find((item) => item.id === Number(line.ingredient_product_id))
    return sum + (product?.base_cost || 0) * Number(line.quantity || 0) * (1 + Number(line.waste_percentage || 0) / 100)
  }, 0)

  return total / Math.max(Number(form.value.yield_quantity || 1), 0.001)
})

async function load() {
  loading.value = true

  try {
    const [recipeResponse, productResponse] = await Promise.all([$api('/fnb/recipes'), $api('/products')])
    recipes.value = recipeResponse.data || []
    products.value = productResponse.data?.data || productResponse.data || []
  } catch (err: any) {
    error.value = err?.data?.message || 'Gagal memuat data resep.'
  } finally {
    loading.value = false
  }
}

function reset() {
  form.value = {
    id: null,
    product_id: '',
    variant_id: '',
    yield_quantity: 1,
    notes: '',
    ingredients: [{ ingredient_product_id: '', quantity: 1, unit: 'gram', waste_percentage: 0 }],
  }
}

function edit(recipe: any) {
  form.value = {
    id: recipe.id,
    product_id: String(recipe.product_id),
    variant_id: recipe.variant_id ? String(recipe.variant_id) : '',
    yield_quantity: Number(recipe.yield_quantity),
    notes: recipe.notes || '',
    ingredients: recipe.ingredients.map((item: any) => ({
      ingredient_product_id: String(item.ingredient_product_id),
      quantity: Number(item.quantity),
      unit: item.unit,
      waste_percentage: Number(item.waste_percentage || 0),
    })),
  }
}

function addIngredient() {
  form.value.ingredients.push({ ingredient_product_id: '', quantity: 1, unit: 'gram', waste_percentage: 0 })
}

async function save() {
  saving.value = true
  error.value = ''

  try {
    const body = {
      ...form.value,
      product_id: Number(form.value.product_id),
      variant_id: form.value.variant_id ? Number(form.value.variant_id) : null,
      ingredients: form.value.ingredients.map((item) => ({
        ...item,
        ingredient_product_id: Number(item.ingredient_product_id),
      })),
    }

    await $api(form.value.id ? `/fnb/recipes/${form.value.id}` : '/fnb/recipes', {
      method: form.value.id ? 'PUT' : 'POST',
      body,
    })

    await load()
    reset()
  } catch (err: any) {
    error.value = err?.data?.message || 'Resep gagal disimpan.'
  } finally {
    saving.value = false
  }
}

async function remove(recipe: any) {
  if (!confirm(`Hapus resep ${recipe.product?.name || ''}?`)) return

  try {
    await $api(`/fnb/recipes/${recipe.id}`, { method: 'DELETE' })
    await load()
  } catch (err: any) {
    error.value = err?.data?.message || 'Resep gagal dihapus.'
  }
}

onMounted(load)
</script>

<template>
  <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">
    <header class="mb-6">
      <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight">Resep & BOM</h1>
    </header>

    <div v-if="error" class="mb-4 rounded-xl bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700">{{ error }}</div>

    <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
      <section class="bg-white rounded-2xl border border-slate-200 p-4 sm:p-5">
        <div class="flex items-center justify-between gap-3">
          <h2 class="text-xl font-semibold text-slate-900">{{ form.id ? 'Edit Resep' : 'Resep Baru' }}</h2>
          <button
            v-if="form.id"
            type="button"
            class="text-sm font-medium text-slate-500 hover:text-slate-700 transition-colors"
            @click="reset"
          >
            Batal
          </button>
        </div>

        <div class="mt-5 space-y-4">
          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Produk jadi</label>
            <select
              v-model="form.product_id"
              class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Pilih produk jadi</option>
              <option v-for="product in products" :key="product.id" :value="product.id">{{ product.name }}</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Yield (porsi)</label>
            <input
              v-model.number="form.yield_quantity"
              type="number"
              min="0.001"
              step="0.001"
              class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
          </div>

          <div class="border-t border-slate-100 pt-4">
            <div class="mb-2 hidden grid-cols-[minmax(0,1.5fr)_4.5rem_4.5rem_4rem_1.5rem] gap-1.5 text-xs font-semibold text-slate-600 sm:grid">
              <span>Bahan</span>
              <span>Qty</span>
              <span>Satuan</span>
              <span>Waste %</span>
              <span></span>
            </div>

            <div
              v-for="(line, index) in form.ingredients"
              :key="index"
              class="mb-1.5 grid grid-cols-2 gap-1.5 sm:grid-cols-[minmax(0,1.5fr)_4.5rem_4.5rem_4rem_1.5rem] sm:items-center"
            >
              <select
                v-model="line.ingredient_product_id"
                class="col-span-2 w-full min-w-0 px-2 py-2 text-xs border border-slate-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 sm:col-span-1"
              >
                <option value="">Bahan</option>
                <option v-for="product in products" :key="product.id" :value="product.id">{{ product.name }}</option>
              </select>
              <input
                v-model.number="line.quantity"
                type="number"
                min="0.001"
                step="0.001"
                placeholder="Qty"
                class="w-full min-w-0 px-2 py-2 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
              <input
                v-model="line.unit"
                placeholder="Satuan"
                class="w-full min-w-0 px-2 py-2 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
              <input
                v-model.number="line.waste_percentage"
                type="number"
                min="0"
                placeholder="Waste %"
                class="w-full min-w-0 px-2 py-2 text-xs border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
              />
              <button
                type="button"
                title="Hapus bahan"
                class="flex h-8 w-8 items-center justify-center justify-self-end rounded-lg text-lg leading-none text-slate-400 hover:bg-rose-50 hover:text-rose-600 transition-colors"
                @click="form.ingredients.splice(index, 1)"
              >
                ×
              </button>
            </div>

            <button
              type="button"
              class="mt-2 text-sm font-semibold text-teal-600 hover:text-teal-700 transition-colors"
              @click="addIngredient"
            >
              + Tambah bahan
            </button>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Catatan</label>
            <textarea
              v-model="form.notes"
              rows="2"
              placeholder="Opsional"
              class="w-full px-3 py-2.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
            ></textarea>
          </div>

          <div class="flex items-center justify-between rounded-xl bg-teal-50 px-3.5 py-3">
            <span class="text-sm font-medium text-teal-800">Estimasi HPP per porsi</span>
            <span class="text-sm font-semibold text-teal-800 tabular-nums">{{ money(estimatedCost) }}</span>
          </div>

          <button
            type="button"
            class="w-full rounded-lg bg-teal-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-700 disabled:opacity-50 transition-colors"
            :disabled="saving || !form.product_id || !form.ingredients.length"
            @click="save"
          >
            {{ saving ? 'Menyimpan...' : 'Simpan resep' }}
          </button>
        </div>
      </section>

      <section class="space-y-3">
        <div class="flex items-center justify-between">
          <h2 class="text-xl font-semibold text-slate-900">Daftar Resep</h2>
          <span v-if="!loading" class="text-sm text-slate-500">{{ recipes.length }} resep</span>
        </div>

        <div v-if="loading" class="flex h-40 items-center justify-center rounded-2xl border border-slate-200 bg-white">
          <div class="h-8 w-8 animate-spin rounded-full border-4 border-blue-500 border-t-transparent"></div>
        </div>

        <div
          v-else-if="recipes.length === 0"
          class="rounded-2xl border border-dashed border-slate-300 bg-white px-4 py-12 text-center"
        >
          <p class="text-sm font-medium text-slate-600">Belum ada resep</p>
          <p class="mt-1 text-sm text-slate-400">Tambahkan resep pertama lewat formulir.</p>
        </div>

        <template v-else>
          <article
            v-for="recipe in recipes"
            :key="recipe.id"
            class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5"
          >
            <div class="flex items-start justify-between gap-3">
              <div class="min-w-0">
                <h3 class="truncate text-base font-semibold text-slate-900">{{ recipe.product?.name }}</h3>
                <p class="mt-0.5 text-sm text-slate-500">
                  Yield {{ recipe.yield_quantity }} porsi · {{ recipe.ingredients?.length }} bahan
                </p>
              </div>
              <div class="flex shrink-0 items-center gap-1">
                <span class="text-xs font-medium text-slate-500">HPP</span>
                <span class="text-sm font-semibold text-teal-700 tabular-nums">{{ money(recipe.cost_per_portion) }}</span>
                <TableActions>
                  <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-slate-700 hover:bg-slate-50 transition"
                    @click="edit(recipe)"
                  >
                    Edit
                  </button>
                  <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm text-rose-600 hover:bg-rose-50 transition"
                    @click="remove(recipe)"
                  >
                    Hapus
                  </button>
                </TableActions>
              </div>
            </div>

            <div class="mt-3 flex flex-wrap gap-1.5">
              <span
                v-for="ingredient in recipe.ingredients"
                :key="ingredient.id"
                class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600"
              >
                {{ ingredient.ingredient_product?.name }} · {{ ingredient.quantity }} {{ ingredient.unit }}
              </span>
            </div>
          </article>
        </template>
      </section>
    </div>
  </div>
</template>
