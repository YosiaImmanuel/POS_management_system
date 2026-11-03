import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

export interface ModifierOption {
  modifier_option_id: number
  name: string
  price: number
}

export interface CartItem {
  product_id: number
  variant_id: number | null
  name: string
  variant_name?: string
  quantity: number
  unit_price: number
  discount_amount: number
  notes: string
  modifiers: ModifierOption[]
  image_url?: string
  // Stok tersedia di gudang outlet saat item dimasukkan (null = tidak dilacak).
  stock_available?: number | null
}

export const usePosCartStore = defineStore('posCart', () => {
  const items = ref<CartItem[]>([])
  const customerId = ref<number | null>(null)
  const customerName = ref<string>('')
  // Tanpa default: kasir wajib memilih tipe pesanan secara sadar.
  // Dine In baru terpasang setelah meja dipilih dari modal denah meja.
  const orderType = ref<'DINE_IN' | 'TAKE_AWAY' | 'DELIVERY' | null>(null)
  const diningTableId = ref<number | null>(null)
  const tableIdentifier = ref<string>('')
  const orderNotes = ref<string>('')
  const manualDiscount = ref<number>(0)

  // Settings (loaded from outlet)
  const taxRate = ref<number>(0.11)         // 11% PPN default
  const serviceChargeRate = ref<number>(0)
  const taxIncluded = ref<boolean>(false)

  // ─── Computed ──────────────────────────────────────────────────────────────

  const subtotal = computed(() => {
    return items.value.reduce((sum, item) => {
      // Number() defensif: data dari storage/backend bisa berupa string desimal ("35000.00")
      const modifierTotal = item.modifiers.reduce((m, mod) => m + (Number(mod.price) || 0), 0)
      const linePrice =
        (Number(item.unit_price) + modifierTotal) * Number(item.quantity) - (Number(item.discount_amount) || 0)
      return sum + linePrice
    }, 0)
  })

  const discountableSubtotal = computed(() => subtotal.value - manualDiscount.value)

  const serviceCharge = computed(() => {
    if (taxIncluded.value) {
      const exclTax = discountableSubtotal.value / (1 + taxRate.value)
      return exclTax * serviceChargeRate.value
    }
    return discountableSubtotal.value * serviceChargeRate.value
  })

  const taxAmount = computed(() => {
    if (taxIncluded.value) {
      return discountableSubtotal.value - (discountableSubtotal.value / (1 + taxRate.value))
    }
    return (discountableSubtotal.value + serviceCharge.value) * taxRate.value
  })

  const preRounding = computed(() => discountableSubtotal.value + serviceCharge.value + taxAmount.value)

  const roundingAmount = computed(() => {
    const rounded = Math.round(preRounding.value / 100) * 100
    return rounded - preRounding.value
  })

  const totalAmount = computed(() => Math.round(preRounding.value / 100) * 100)

  const itemCount = computed(() => items.value.reduce((sum, i) => sum + i.quantity, 0))

  // ─── Actions ───────────────────────────────────────────────────────────────

  function addItem(item: Omit<CartItem, 'quantity'> & { quantity?: number }) {
    // Pastikan semua nilai numerik benar-benar number sebelum masuk keranjang
    const normalized = {
      ...item,
      quantity: item.quantity ?? 1,
      stock_available: item.stock_available ?? null,
      unit_price: Number(item.unit_price) || 0,
      discount_amount: Number(item.discount_amount) || 0,
      modifiers: (item.modifiers ?? []).map((m) => ({
        modifier_option_id: Number(m.modifier_option_id),
        name: m.name,
        price: Number(m.price) || 0,
      })),
    }

    const existing = items.value.find(
      (i) =>
        i.product_id === normalized.product_id &&
        i.variant_id === normalized.variant_id &&
        JSON.stringify(i.modifiers) === JSON.stringify(normalized.modifiers)
    )

    if (existing && !item.notes) {
      existing.quantity += normalized.quantity
    } else {
      items.value.push(normalized)
    }
  }

  function removeItem(index: number) {
    items.value.splice(index, 1)
  }

  function updateQuantity(index: number, qty: number) {
    if (qty <= 0) {
      removeItem(index)
    } else {
      items.value[index].quantity = qty
    }
  }

  function setCustomer(id: number | null, name: string) {
    customerId.value = id
    customerName.value = name
  }

  function setManualDiscount(amount: number) {
    manualDiscount.value = amount
  }

  function clearCart() {
    items.value = []
    customerId.value = null
    customerName.value = ''
    orderNotes.value = ''
    manualDiscount.value = 0
    diningTableId.value = null
    tableIdentifier.value = ''
    // Kembali ke "belum dipilih" supaya kasir memilih tipe untuk order berikutnya.
    orderType.value = null
  }

  function toOrderPayload(registerId: number, shiftId: number, idempotencyKey: string) {
    return {
      idempotency_key: idempotencyKey,
      shift_id: shiftId,
      register_id: registerId,
      customer_id: customerId.value,
      order_type: orderType.value,
      dining_table_id: diningTableId.value,
      table_identifier: tableIdentifier.value,
      notes: orderNotes.value,
      transaction_time: new Date().toISOString(),
      discount_amount: manualDiscount.value,
      items: items.value.map((item) => ({
        product_id: item.product_id,
        variant_id: item.variant_id,
        quantity: item.quantity,
        unit_price: item.unit_price,
        discount_amount: item.discount_amount,
        notes: item.notes,
        modifiers: item.modifiers,
      })),
    }
  }

  return {
    items,
    customerId,
    customerName,
    orderType,
    diningTableId,
    tableIdentifier,
    orderNotes,
    manualDiscount,
    taxRate,
    serviceChargeRate,
    taxIncluded,
    subtotal,
    discountableSubtotal,
    serviceCharge,
    taxAmount,
    roundingAmount,
    totalAmount,
    itemCount,
    addItem,
    removeItem,
    updateQuantity,
    setCustomer,
    setManualDiscount,
    clearCart,
    toOrderPayload,
  }
})
