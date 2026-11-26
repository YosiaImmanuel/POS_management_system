<template>
  <!-- Modal overlay -->
  <div v-if="show" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg p-6 max-h-[90vh] overflow-y-auto">
      <div class="flex items-center justify-between mb-6">
        <h2 class="text-xl font-bold text-slate-800">Modifier: {{ productName }}</h2>
        <button @click="$emit('close')" class="text-slate-400 hover:text-slate-700 text-2xl leading-none">✕</button>
      </div>

      <!-- Modifier Groups -->
      <div v-for="group in modifierGroups" :key="group.id" class="mb-6">
        <div class="flex items-center gap-2 mb-3">
          <h3 class="font-semibold text-slate-800">{{ group.name }}</h3>
          <span
            v-if="group.is_required"
            class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded-full font-medium"
          >Wajib</span>
          <span class="text-xs text-slate-500">(maks. {{ group.max_selection }})</span>
        </div>

        <div class="space-y-2">
          <label
            v-for="option in group.options"
            :key="option.id"
            class="flex items-center gap-3 p-3 border-2 rounded-xl cursor-pointer transition-colors"
            :class="isSelected(group, option) ? 'border-teal-500 bg-teal-50' : 'border-slate-200 hover:border-slate-300'"
          >
            <input
              v-if="group.max_selection === 1"
              type="radio"
              :name="`group-${group.id}`"
              :checked="isSelected(group, option)"
              @change="selectOption(group, option)"
              class="w-4 h-4 text-teal-600"
            />
            <input
              v-else
              type="checkbox"
              :checked="isSelected(group, option)"
              @change="toggleOption(group, option)"
              class="w-4 h-4 text-teal-600 rounded"
            />
            <div class="flex-1">
              <span class="font-medium text-slate-800">{{ option.name }}</span>
            </div>
            <span v-if="Number(option.additional_price) > 0" class="text-sm text-green-600 font-medium">
              +{{ formatCurrency(Number(option.additional_price)) }}
            </span>
          </label>
        </div>
      </div>

      <!-- Notes -->
      <div class="mb-6">
        <label class="block text-sm font-medium text-slate-700 mb-2">Catatan (opsional)</label>
        <input
          v-model="notes"
          type="text"
          class="w-full border-2 border-slate-200 rounded-xl px-4 py-2 text-slate-800 focus:border-teal-500 focus:outline-none"
          placeholder="Tidak pedas, tanpa bawang, dll..."
        />
      </div>

      <!-- Price Summary -->
      <div class="bg-slate-50 rounded-xl p-4 mb-6">
        <div class="flex justify-between text-slate-600 text-sm">
          <span>Harga Dasar</span>
          <span>{{ formatCurrency(safeBasePrice) }}</span>
        </div>
        <div v-if="modifierTotal > 0" class="flex justify-between text-green-600 text-sm mt-1">
          <span>Modifier</span>
          <span>+{{ formatCurrency(modifierTotal) }}</span>
        </div>
        <div class="flex justify-between font-bold text-slate-800 mt-2 pt-2 border-t border-slate-200">
          <span>Total per item</span>
          <span>{{ formatCurrency(safeBasePrice + modifierTotal) }}</span>
        </div>
      </div>

      <!-- Qty & Add to Cart -->
      <div class="flex items-center gap-4">
        <div class="flex items-center border-2 border-slate-200 rounded-xl overflow-hidden">
          <button @click="qty = Math.max(1, qty - 1)" class="px-4 py-3 font-bold text-slate-700 hover:bg-slate-100 transition-colors">−</button>
          <span class="px-4 font-bold text-slate-800 text-lg">{{ qty }}</span>
          <button @click="qty++" class="px-4 py-3 font-bold text-slate-700 hover:bg-slate-100 transition-colors">+</button>
        </div>
        <button
          @click="addToCart"
          :disabled="!isValid"
          class="flex-1 py-3 bg-teal-600 text-white rounded-xl font-bold hover:bg-teal-700 disabled:opacity-50 transition-colors"
        >
          Tambah ke Keranjang • {{ formatCurrency((safeBasePrice + modifierTotal) * qty) }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { usePosCartStore } from '~/stores/usePosCartStore'

interface ModifierOption { id: number; name: string; additional_price: number }
interface ModifierGroup { id: number; name: string; min_selection: number; max_selection: number; is_required: boolean; options: ModifierOption[] }

const props = defineProps<{
  show: boolean
  productId: number
  variantId?: number | null
  productName: string
  basePrice: number
  modifierGroups: ModifierGroup[]
  stockAvailable?: number | null
}>()

const emit = defineEmits(['close'])
const cart = usePosCartStore()

const qty = ref(1)
const notes = ref('')
const selectedOptions = ref<Record<number, ModifierOption[]>>({})

// Normalisasi tipe angka: backend mengirim decimal sebagai string ("35000.00").
// Tanpa konversi, basePrice + modifierTotal menghasilkan konkatenasi string -> NaN.
const safeBasePrice = computed(() => Number(props.basePrice) || 0)

const modifierTotal = computed(() => {
  return Object.values(selectedOptions.value)
    .flat()
    .reduce((s, o) => s + (Number(o.additional_price) || 0), 0)
})

// Pilih otomatis opsi default (is_default) agar modifier wajib langsung valid
const initDefaults = () => {
  const init: Record<number, ModifierOption[]> = {}
  for (const group of props.modifierGroups) {
    if (group.is_required && group.min_selection > 0) {
      const def = group.options?.find((o) => (o as any).is_default) ?? group.options?.[0]
      if (def) init[group.id] = [def]
    }
  }
  selectedOptions.value = init
}
initDefaults()

const isValid = computed(() => {
  for (const group of props.modifierGroups) {
    const selected = selectedOptions.value[group.id]?.length ?? 0
    if (group.is_required && selected < group.min_selection) return false
  }
  return true
})

function isSelected(group: ModifierGroup, option: ModifierOption) {
  return selectedOptions.value[group.id]?.some((o) => o.id === option.id) ?? false
}

function selectOption(group: ModifierGroup, option: ModifierOption) {
  selectedOptions.value[group.id] = [option]
}

function toggleOption(group: ModifierGroup, option: ModifierOption) {
  const current = selectedOptions.value[group.id] ?? []
  const idx = current.findIndex((o) => o.id === option.id)
  if (idx >= 0) {
    selectedOptions.value[group.id] = current.filter((_, i) => i !== idx)
  } else if (current.length < group.max_selection) {
    selectedOptions.value[group.id] = [...current, option]
  }
}

function addToCart() {
  if (!isValid.value) return

  const modifiers = Object.values(selectedOptions.value).flat().map((o) => ({
    modifier_option_id: o.id,
    name: o.name,
    price: o.additional_price,
  }))

  cart.addItem({
    product_id: props.productId,
    variant_id: props.variantId ?? null,
    name: props.productName,
    quantity: qty.value,
    unit_price: safeBasePrice.value,
    discount_amount: 0,
    notes: notes.value,
    modifiers,
    stock_available: props.stockAvailable ?? null,
  })

  emit('close')
  qty.value = 1
  notes.value = ''
  initDefaults()
}

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v)
</script>
