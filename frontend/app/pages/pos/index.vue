<template>
  <div class="flex flex-col h-screen bg-slate-100 overflow-hidden select-none">
    <!-- ─── Offline Banner Indicator ───────────────────────────────────────── -->
    <OfflineStatusBar />

    <!-- ─── Main POS Layout (2 Columns) ────────────────────────────────────── -->
    <div class="flex flex-1 min-h-0 overflow-hidden">
      <!-- ─── Left: Catalog Panel ──────────────────────────────────────────── -->
      <div class="flex flex-col flex-1 min-w-0 overflow-hidden">

        <!-- Header katalog: menu, brand, dan tab kategori satu blok tanpa garis pemisah -->
        <div class="h-14 shrink-0 bg-white px-4 flex items-center gap-3">
          <!-- Button Toggle Sidebar Kasir (Drawer) -->
          <div class="flex items-center gap-2 shrink-0">
            <button
              type="button"
              @click="isPosDrawerOpen = true"
              class="flex items-center justify-center w-9 h-9 -ml-1 rounded-lg text-teal-600 hover:text-teal-700 active:scale-95 transition cursor-pointer"
              title="Menu Kasir"
            >
              <svg
                class="w-6 h-6"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round"
              >
                <path d="M4 6h16" />
                <path d="M4 12h16" />
                <path d="M4 18h16" />
              </svg>
            </button>
            <div class="text-xl lg:text-2xl font-extrabold tracking-tight text-slate-900 leading-tight whitespace-nowrap">
              GenZys<span class="text-teal-600">POS</span>
            </div>
          </div>
        </div>

        <!-- Category Tabs + Search (tinggi 68px, garis bawah rata dengan Order Details) -->
        <div class="h-[68px] shrink-0 bg-white border-b border-slate-200 px-4 flex items-center gap-3">
          <div class="flex-1 min-w-0 overflow-x-auto scrollbar-hide">
            <div class="inline-flex items-center gap-1 bg-slate-100 rounded-xl p-1.5">
              <button
                @click="selectedCategory = null"
                class="flex-shrink-0 px-5 py-2 rounded-lg text-xs font-semibold transition-all cursor-pointer"
                :class="selectedCategory === null ? 'bg-teal-600 text-white shadow-sm' : 'text-slate-600 hover:bg-teal-50 hover:text-teal-700'"
              >
                Semua
              </button>
              <button
                v-for="cat in catalog"
                :key="cat.id"
                @click="selectedCategory = cat.id"
                class="flex-shrink-0 px-5 py-2 rounded-lg text-xs font-semibold transition-all cursor-pointer"
                :class="selectedCategory === cat.id ? 'bg-teal-600 text-white shadow-sm' : 'text-slate-600 hover:bg-teal-50 hover:text-teal-700'"
              >
                {{ cat.name }}
              </button>
            </div>
          </div>

          <div class="relative w-56 sm:w-72 xl:w-96 shrink-0">
            <svg
              class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none"
              viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
              stroke-linecap="round" stroke-linejoin="round"
            >
              <circle cx="11" cy="11" r="7" />
              <path d="m20 20-3.5-3.5" />
            </svg>
            <input
              v-model="search"
              type="text"
              placeholder="Cari produk atau scan barcode..."
              class="w-full bg-slate-100 rounded-xl pl-9 pr-4 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-teal-400"
            />
          </div>
        </div>

        <!-- Product Grid -->
        <div class="flex-1 overflow-y-auto p-4">
          <div v-if="loadingCatalog" class="flex items-center justify-center h-full">
            <div class="animate-spin w-10 h-10 border-4 border-teal-500 border-t-transparent rounded-full"></div>
          </div>

          <div v-else class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-3.5">
            <button
              v-for="product in filteredProducts"
              :key="product.id"
              :disabled="isOutOfStock(product)"
              @click="openModifierModal(product)"
              class="bg-white rounded-2xl p-3 text-left shadow-xs hover:shadow-md transition-all hover:-translate-y-0.5 active:translate-y-0 border border-slate-100 flex flex-col cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed disabled:hover:shadow-xs disabled:hover:translate-y-0"
            >
              <div class="relative aspect-square bg-slate-50 rounded-xl mb-2.5 overflow-hidden flex items-center justify-center">
                <div
                  v-if="isOutOfStock(product)"
                  class="absolute inset-0 bg-black/55 text-white text-xs font-semibold flex items-center justify-center tracking-wide"
                >
                  STOK HABIS
                </div>
                <img
                  v-if="product.image_url"
                  :src="product.image_url"
                  :alt="product.name"
                  class="w-full h-full object-cover"
                />
                <!-- Placeholder netral (bukan ikon F&B) untuk produk tanpa gambar -->
                <div v-else class="text-slate-300">
                  <svg
                    class="w-12 h-12"
                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
                    stroke-linecap="round" stroke-linejoin="round"
                  >
                    <path d="m7.5 4.27 9 5.15" />
                    <path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z" />
                    <path d="m3.3 7 8.7 5 8.7-5" />
                    <path d="M12 22V12" />
                  </svg>
                </div>
              </div>
              <div class="font-medium text-slate-900 text-sm leading-snug line-clamp-1 mb-1">{{ product.name }}</div>
              <div class="font-semibold text-teal-600 text-sm mt-auto">{{ formatCurrency(product.price) }}</div>
              <div v-if="product.variants?.length" class="text-[10px] text-slate-400 mt-0.5">
                {{ product.variants.length }} varian pilihan
              </div>
            </button>
          </div>

          <div v-if="!loadingCatalog && filteredProducts.length === 0" class="flex flex-col items-center justify-center h-64 text-slate-400">
            <div class="text-4xl mb-2"><AppIcon name="search" class="w-4 h-4" /></div>
            <div class="text-sm font-medium">Produk tidak ditemukan</div>
          </div>
        </div>
      </div>

      <!-- ─── Right: Cart Panel ──────────────────────────────────────────────── -->
      <div class="w-96 bg-white border-l border-slate-200 flex flex-col">

        <!-- Header Order: dibuat lebih tinggi supaya baris "Order Details" bisa pendek
             namun garis bawahnya tetap rata dengan bar tab katalog (56 + 68 = 85 + 39) -->
        <div class="h-[79px] shrink-0 px-5 pt-4 border-b border-slate-200 flex items-start justify-between gap-2">
          <div class="min-w-0">
            <h2 class="font-semibold text-slate-900 text-2xl leading-tight">Order</h2>
            <p v-if="appendOrderId" class="text-[11px] font-medium text-emerald-600 truncate">
              + Tambah ke {{ appendOrderLabel || `order #${appendOrderId}` }}
            </p>
            <p v-else-if="cart.customerName" class="text-[11px] font-medium text-teal-600 truncate">
               {{ cart.customerName }}
            </p>
          </div>
        </div>

        <!-- Order Details: baris label pendek, garis bawah tetap rata dengan bar tab katalog -->
        <div class="h-[45px] shrink-0 bg-slate-50 border-b border-slate-200 px-5 flex items-center justify-between">
          <span class="text-[11px] font-semibold tracking-wider text-slate-500">Order Details</span>

          <div class="flex items-center gap-1">
            <button
              type="button"
              @click="openHoldFromCart"
              class="flex items-center justify-center w-7 h-7 rounded-lg text-teal-600 hover:text-teal-700 hover:bg-teal-100 active:scale-95 transition cursor-pointer"
              title="Tahan Keranjang Saat Ini"
            >
              <svg
                class="w-4 h-4"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round"
              >
                <rect x="6" y="4" width="4" height="16" rx="1" />
                <rect x="14" y="4" width="4" height="16" rx="1" />
              </svg>
            </button>

            <button
              v-if="cart.items.length"
              type="button"
              @click="cart.clearCart()"
              class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-[11px] font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 hover:text-rose-700 transition cursor-pointer"
              title="Kosongkan keranjang"
            >
              <svg
                class="w-3.5 h-3.5"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                stroke-linecap="round" stroke-linejoin="round"
              >
                <path d="M3 6h18" />
                <path d="M8 6V4h8v2" />
                <path d="M19 6l-1 14H6L5 6" />
                <path d="M10 11v6" />
                <path d="M14 11v6" />
              </svg>
              <span>Clear</span>
            </button>
          </div>
        </div>

        <!-- Tipe pesanan: isi dari Order Details. Retail tidak punya tipe pesanan -->
        <div v-if="!isRetail" class="shrink-0 px-5 py-3">
          <div class="grid grid-cols-3 gap-1.5">
            <button
              v-for="type in orderTypes"
              :key="type.value"
              type="button"
              class="flex flex-col items-center gap-0.5 rounded-xl border-2 px-1 py-2 transition"
              :class="cart.orderType === type.value
                ? 'border-teal-500 bg-teal-50 text-teal-700'
                : 'border-slate-200 bg-white text-slate-500 hover:border-slate-300 hover:bg-slate-50'"
              :disabled="Boolean(appendOrderId)"
              @click="selectOrderType(type.value)"
            >
              <!-- Ikon tipe pesanan (SVG, bukan emoji) -->
              <svg
                v-if="type.value === 'DINE_IN'"
                class="w-5 h-5"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round"
              >
                <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2" />
                <path d="M7 2v20" />
                <path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Z" />
                <path d="M21 15v7" />
              </svg>
              <svg
                v-else-if="type.value === 'TAKE_AWAY'"
                class="w-5 h-5"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round"
              >
                <path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z" />
                <path d="M3 6h18" />
                <path d="M16 10a4 4 0 0 1-8 0" />
              </svg>
              <svg
                v-else
                class="w-5 h-5"
                viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                stroke-linecap="round" stroke-linejoin="round"
              >
                <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2" />
                <path d="M15 18H9" />
                <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.48-4.35A1 1 0 0 0 17.52 8H14" />
                <circle cx="17" cy="18" r="2" />
                <circle cx="7" cy="18" r="2" />
              </svg>
              <span class="text-[11px] font-medium">{{ type.label }}</span>
              <span v-if="type.value === 'DINE_IN' && cart.diningTableId" class="text-[10px] font-semibold text-teal-600">
                Meja {{ cart.tableIdentifier || cart.diningTableId }}
              </span>
            </button>
          </div>
        </div>

        <!-- Cart Items -->
        <div class="flex-1 overflow-y-auto px-4 py-3 space-y-2">
          <div v-if="cart.items.length === 0" class="flex flex-col items-center justify-center h-full text-slate-400">
            <svg
              class="w-12 h-12 mb-2 text-slate-300"
              viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"
              stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
            >
              <circle cx="9" cy="21" r="1" />
              <circle cx="20" cy="21" r="1" />
              <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6" />
            </svg>
            <div class="text-sm font-semibold text-slate-600">Belum ada item</div>
            <div class="text-xs text-slate-400 mt-0.5">Pilih produk di katalog untuk transaksi</div>
          </div>

          <div
            v-for="(item, idx) in cart.items"
            :key="idx"
            class="bg-slate-50 rounded-xl p-3 border border-slate-100"
          >
            <div class="flex items-start justify-between gap-2">
              <div class="flex-1 min-w-0">
                <div class="font-medium text-slate-900 text-sm truncate">{{ item.name }}</div>
                <div v-if="item.variant_id" class="text-xs text-slate-500 font-medium">{{ item.variant_name }}</div>
                <div v-if="item.modifiers.length" class="text-xs text-teal-600 mt-0.5">
                  + {{ item.modifiers.map(m => m.name).join(', ') }}
                </div>
                <div v-if="item.notes" class="text-xs text-amber-600 italic mt-0.5"> {{ item.notes }}</div>
                <div
                  v-if="item.stock_available != null && Number(item.quantity) > Number(item.stock_available)"
                  class="text-[11px] text-rose-600 font-medium mt-0.5"
                >
                  <AppIcon name="alert" class="w-4 h-4" /> Melebihi stok — tersedia {{ item.stock_available }}
                </div>
              </div>
              <button @click="cart.removeItem(idx)" class="text-slate-300 hover:text-rose-500 transition-colors flex-shrink-0 cursor-pointer"></button>
            </div>

            <div class="flex items-center justify-between mt-2.5">
              <div class="flex items-center border border-slate-200 rounded-lg overflow-hidden bg-white">
                <button
                  @click="cart.updateQuantity(idx, item.quantity - 1)"
                  class="px-2.5 py-1 text-slate-600 hover:bg-slate-100 transition-colors font-medium cursor-pointer"
                >−</button>
                <span class="px-2.5 text-xs font-semibold text-slate-900">{{ item.quantity }}</span>
                <button
                  @click="cart.updateQuantity(idx, item.quantity + 1)"
                  class="px-2.5 py-1 text-slate-600 hover:bg-slate-100 transition-colors font-medium cursor-pointer"
                >+</button>
              </div>
              <div class="font-semibold text-slate-900 text-sm">
                {{ formatCurrency((item.unit_price + item.modifiers.reduce((s,m) => s+m.price, 0)) * item.quantity) }}
              </div>
            </div>
          </div>
        </div>

        <!-- Order Summary & Payment -->
        <div class="border-t border-slate-200 px-5 py-4 bg-white">
          <div class="space-y-1.5 text-xs mb-4">
            <div class="flex justify-between text-slate-600">
              <span>Subtotal</span>
              <span class="font-semibold">{{ formatCurrency(cart.subtotal) }}</span>
            </div>
            <div v-if="cart.taxAmount > 0" class="flex justify-between text-slate-600">
              <span>PPN ({{ (cart.taxRate * 100).toFixed(0) }}%)</span>
              <span>{{ formatCurrency(cart.taxAmount) }}</span>
            </div>
            <div v-if="cart.serviceCharge > 0" class="flex justify-between text-slate-600">
              <span>Service Charge</span>
              <span>{{ formatCurrency(cart.serviceCharge) }}</span>
            </div>
            <div v-if="cart.roundingAmount !== 0" class="flex justify-between text-slate-400 text-[11px]">
              <span>Pembulatan</span>
              <span>{{ formatCurrency(cart.roundingAmount) }}</span>
            </div>
            <div class="flex justify-between font-semibold text-slate-900 text-base pt-2 border-t border-slate-200">
              <span>Total Tagihan</span>
              <span class="text-teal-600">{{ formatCurrency(cart.totalAmount) }}</span>
            </div>
          </div>

          <button
            @click="submitOrder"
            :disabled="cart.items.length === 0 || !shiftStore.currentShift || submitting || needsTable"
            class="w-full py-3.5 bg-teal-600 text-white rounded-2xl font-semibold text-base hover:bg-teal-700 disabled:opacity-40 transition-colors shadow-xs cursor-pointer"
          >
            <span v-if="submitting">Memproses...</span>
            <span v-else>{{ !cart.orderType ? 'Pilih tipe pesanan' : needsTable ? 'Pilih meja dulu' : cart.diningTableId ? 'Kirim ke dapur' : `Bayar ${formatCurrency(cart.totalAmount)}` }}</span>
          </button>

          <div v-if="!cart.orderType && cart.items.length" class="text-center text-xs text-amber-600 font-medium mt-2">
            Pilih tipe pesanan (Dine In / Take Away / Delivery) sebelum menyimpan.
          </div>

          <div v-if="needsTable" class="text-center text-xs text-rose-500 font-medium mt-2">
            Tipe Dine In wajib memilih meja.
            <button type="button" class="underline hover:text-rose-700" @click="showTablePicker = true">Pilih meja</button>
          </div>

          <div v-if="!shiftStore.currentShift" class="text-center text-xs text-rose-500 font-medium mt-2">
            Buka shift terlebih dahulu untuk memulai transaksi.
          </div>
        </div>
      </div>
    </div>

    <!-- ─── Modals ──────────────────────────────────────────────────────────── -->
    <TablePickerModal
      :show="showTablePicker"
      @close="showTablePicker = false"
      @select="onTableSelected"
    />

    <OpenShiftModal
      :show="showOpenShift"
      :register-id="registerId"
      @close="showOpenShift = false"
      @opened="onShiftOpened"
    />

    <CloseShiftModal
      :show="showCloseShift"
      :shift-id="shiftStore.currentShift?.id ?? 0"
      @close="showCloseShift = false"
      @closed="onShiftClosed"
    />

    <ProductModifierModal
      v-if="selectedProduct"
      :show="showModifierModal"
      :product-id="selectedProduct.id"
      :product-name="selectedProduct.name"
      :base-price="selectedProduct.price"
      :modifier-groups="selectedProduct.modifier_groups ?? []"
      :stock-available="selectedProduct.stock_available"
      @close="showModifierModal = false"
    />

    <PaymentModal
      v-if="pendingOrderId"
      :show="showPayment"
      :order-id="pendingOrderId"
      :total-amount="payTotalAmount > 0 ? payTotalAmount : cart.totalAmount"
      @close="onPaymentClosed"
      @paid="onPaid"
    />

    <CustomerLookupModal
      :show="showCustomerLookup"
      :selected-id="cart.customerId"
      @close="showCustomerLookup = false"
      @select="onCustomerSelected"
    />

    <ReceiptPreviewModal
      :show="showReceipt"
      :receipt-data="lastPaidOrder"
      :change="lastChange"
      @close="showReceipt = false"
    />

    <CashInOutModal
      :show="showCashInOut"
      :shift-id="shiftStore.currentShift?.id ?? 0"
      @close="showCashInOut = false"
      @saved="onCashTransactionSaved"
    />

    <ShiftSummaryPrint
      :show="showShiftSummary"
      :summary="currentShiftSummaryData"
      @close="showShiftSummary = false"
    />

    <HoldOrderModal
      :show="showHoldModal"
      :initial-mode="holdModalMode"
      :has-active-cart="cart.items.length > 0"
      :cart-data="{ items: cart.items, customer_id: cart.customerId, order_type: cart.orderType }"
      :register-id="registerId"
      @close="showHoldModal = false"
      @held="onOrderHeld"
      @resumed="onOrderResumed"
    />

    <!-- Toast Alert Notification (POS) -->
    <div
      v-if="posAlert"
      class="fixed top-5 right-5 z-[60] w-full max-w-sm bg-white border border-slate-200 border-l-4 rounded-xl shadow-lg p-4 flex items-start gap-3"
      :class="{
        'border-l-emerald-500': posAlert.type === 'success',
        'border-l-blue-500': posAlert.type === 'info',
        'border-l-amber-500': posAlert.type === 'warning',
        'border-l-rose-500': posAlert.type === 'error',
      }"
    >
      <div
        class="shrink-0 mt-0.5"
        :class="{
          'text-emerald-600': posAlert.type === 'success',
          'text-blue-600': posAlert.type === 'info',
          'text-amber-500': posAlert.type === 'warning',
          'text-rose-600': posAlert.type === 'error',
        }"
      >
        <AppIcon
          :name="posAlert.type === 'success' ? 'check' : posAlert.type === 'warning' ? 'alert' : posAlert.type === 'error' ? 'x' : 'info'"
          class="w-5 h-5"
        />
      </div>
      <div class="flex-1 min-w-0">
        <div
          class="text-sm font-semibold leading-snug"
          :class="{
            'text-emerald-700': posAlert.type === 'success',
            'text-blue-700': posAlert.type === 'info',
            'text-amber-700': posAlert.type === 'warning',
            'text-rose-700': posAlert.type === 'error',
          }"
        >
          {{ posAlert.title }}
        </div>
        <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">{{ posAlert.message }}</p>
      </div>
      <button
        type="button"
        @click="posAlert = null"
        class="shrink-0 text-slate-400 hover:text-slate-600 transition cursor-pointer"
      >
        <AppIcon name="x" class="w-4 h-4" />
      </button>
    </div>

    <ActiveOrdersModal
      ref="activeOrdersRef"
      :show="showActiveOrders"
      @close="showActiveOrders = false"
      @split="onActiveOrderSplit"
      @void-request="onActiveOrderVoid"
      @item-void-request="onActiveOrderItemVoid"
      @pay="payActiveOrder"
      @refund-request="onActiveOrderRefund"
      @receipt="onShowReceipt"
    />

    <SplitBillModal
      v-if="splitTargetOrder"
      :show="showSplitBill"
      :order-id="splitTargetOrder.id"
      :order-items="splitTargetOrder.items ?? []"
      @close="showSplitBill = false"
      @split-success="onSplitSuccess"
    />

    <SupervisorOverrideModal
      :show="showSupervisorOverride"
      :action-type="overrideAction"
      @close="showSupervisorOverride = false"
      @authorized="onVoidAuthorized"
    />

    <PaymentSuccessScreen
      :show="showPaymentSuccess"
      :order="lastPaidOrder"
      :change="lastChange"
      :payment-lines="lastPaymentLines"
      :total="lastPaymentTotal"
      @print="onPrintReceiptFromSuccess"
      @done="onSuccessDone"
    />

    <!-- ─── Off-Canvas Collapsible Sidebar (Menu Kasir) ───────────────────── -->
    <transition
      enter-active-class="transition-opacity duration-200"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition-opacity duration-150"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="isPosDrawerOpen"
        @click="isPosDrawerOpen = false"
        class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50"
      />
    </transition>

    <!-- Slide-over Drawer (gaya sidebar backoffice) -->
    <div
      class="fixed inset-y-0 left-0 z-50 w-80 bg-slate-100 text-slate-700 shadow-2xl border-r border-slate-200 flex flex-col transition-transform duration-300 ease-out"
      :class="isPosDrawerOpen ? 'translate-x-0' : '-translate-x-full'"
    >
      <!-- Drawer Header: logo + brand + outlet aktif -->
      <div class="h-16 px-4 flex items-center justify-between shrink-0">
        <div class="flex items-center gap-3 min-w-0">
          <img src="/logo.png" alt="Logo" class="h-8 w-8 object-contain shrink-0" />
          <div class="min-w-0">
            <div class="font-extrabold text-sm text-slate-900 tracking-tight leading-tight truncate">
              GenZys<span class="text-teal-600">POS</span>
            </div>
            <div v-if="user?.active_outlet?.name" class="text-[11px] text-blue-600 font-semibold truncate">
              {{ user.active_outlet.name }}
            </div>
          </div>
        </div>
        <button
          type="button"
          @click="isPosDrawerOpen = false"
          class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200 transition-colors cursor-pointer"
          title="Tutup Menu"
        >
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>

      <!-- Action Nav Links -->
      <div class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
        <div class="px-3 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Pesanan</div>

        <!-- Pelanggan: dipilih dari menu kasir, bukan dari panel Order -->
        <button
          type="button"
          @click="showCustomerLookup = true; isPosDrawerOpen = false"
          class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-200/70 transition text-left cursor-pointer"
        >
          <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
          </svg>
          <span class="min-w-0 truncate">
            {{ cart.customerName ? `Pelanggan: ${cart.customerName}` : 'Pilih / Tambah Pelanggan' }}
          </span>
        </button>

        <div class="px-3 pt-4 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Operasional Kasir</div>

        <!-- Cash In / Out -->
        <button
          v-if="shiftStore.currentShift"
          type="button"
          @click="showCashInOut = true; isPosDrawerOpen = false"
          class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-200/70 transition text-left cursor-pointer"
        >
          <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7 10l-3 3 3 3M4 13h9M17 14l3-3-3-3M20 11h-9" />
          </svg>
          <span>Catat Kas Masuk / Kas Keluar</span>
        </button>

        <!-- X-Report -->
        <button
          v-if="shiftStore.currentShift"
          type="button"
          @click="openShiftSummary"
          class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-200/70 transition text-left cursor-pointer"
        >
          <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 20h18M7 20v-6M12 20V8M17 20v-4" />
          </svg>
          <span>Laporan Ringkasan Shift</span>
        </button>

        <!-- Held Orders -->
        <button
          type="button"
          @click="holdModalMode = 'list'; showHoldModal = true; isPosDrawerOpen = false"
          class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-200/70 transition text-left cursor-pointer"
        >
          <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <rect x="6" y="4" width="4" height="16" rx="1" />
            <rect x="14" y="4" width="4" height="16" rx="1" />
          </svg>
          <span>Daftar Pesanan Tertahan</span>
        </button>

        <!-- Active Orders: Split Bill & Void -->
        <button
          type="button"
          @click="openActiveOrders"
          class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-200/70 transition text-left cursor-pointer"
        >
          <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M7 3h10a1 1 0 011 1v16l-3-2-3 2-3-2-3 2V4a1 1 0 011-1z" />
            <path stroke-linecap="round" d="M9 8h6M9 12h4" />
          </svg>
          <span>{{ isRetail ? 'Pesanan Aktif' : 'Pesanan Aktif' }}</span>
        </button>

        <!-- Retail: retur / tukar barang (PRD-21) -->
        <NuxtLink
          v-if="canUseRetailReturn"
          to="/pos/returns"
          class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold text-slate-600 hover:text-slate-900 hover:bg-slate-200/70 transition"
        >
          <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h10a5 5 0 015 5v2M7 6l-4 4 4 4" />
          </svg>
          <span>Retur / Tukar Barang</span>
        </NuxtLink>

        <!-- Seksi navigasi backoffice: hanya untuk Manager/Superadmin,
             supaya label tidak menggantung tanpa item untuk kasir. -->
        <div
          v-if="user?.roles?.includes('SUPERADMIN_HQ') || user?.roles?.includes('STORE_MANAGER')"
          class="px-3 pt-4 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400"
        >
          Aksi & Navigasi
        </div>

        <!-- Backoffice Link (Only if Manager / Superadmin) -->
        <NuxtLink
          v-if="user?.roles?.includes('SUPERADMIN_HQ') || user?.roles?.includes('STORE_MANAGER')"
          to="/"
          class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-xs font-semibold text-teal-700 hover:text-teal-800 hover:bg-teal-50 transition"
        >
          <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V5a2 2 0 012-2h6a2 2 0 012 2v16M15 21V9h4a2 2 0 012 2v10M9 7h2M9 11h2" />
          </svg>
          <span>Buka Dashboard Backoffice</span>
        </NuxtLink>
      </div>

      <!-- Info kasir & status shift: di bawah daftar menu -->
      <div class="px-3 pb-3 space-y-3 shrink-0">
        <!-- Cashier Info Badge -->
        <div class="p-3.5 rounded-2xl bg-white border border-slate-200 shadow-xs">
          <div class="flex items-center justify-between mb-1.5">
            <span class="text-[11px] font-semibold text-slate-500">Kasir Bertugas</span>
            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-600 border border-emerald-200">ONLINE</span>
          </div>
          <div class="font-semibold text-sm text-slate-900 truncate">{{ user?.name || 'Kasir' }}</div>
          <div class="text-[11px] text-slate-500 mt-1">Outlet: <span class="text-slate-700 font-medium">{{ user?.active_outlet?.name || '-' }}</span></div>
          <div class="text-[11px] text-slate-500">Terminal: <span class="text-slate-700 font-medium">{{ terminal?.device_name || '-' }}</span></div>
          <div class="text-[11px] text-slate-500">Register: <span class="font-mono text-teal-600 font-semibold">REG-01</span></div>
        </div>

        <!-- Shift Quick Control -->
        <div class="p-3.5 rounded-2xl bg-white border border-slate-200 shadow-xs">
          <div class="flex items-center justify-between mb-2">
            <span class="text-[11px] font-semibold text-slate-500">Status Shift</span>
            <span class="text-[11px] font-semibold" :class="shiftStore.currentShift ? 'text-emerald-600' : 'text-rose-600'">
              {{ shiftStore.currentShift ? `Shift #${shiftStore.currentShift.id}` : 'Shift Belum Dibuka' }}
            </span>
          </div>
          <button
            v-if="!shiftStore.currentShift"
            @click="showOpenShift = true; isPosDrawerOpen = false"
            class="w-full py-2 bg-teal-600 hover:bg-teal-700 text-white text-xs font-semibold rounded-xl transition cursor-pointer"
          >
            Buka Shift Sekarang
          </button>
          <button
            v-else
            @click="showCloseShift = true; isPosDrawerOpen = false"
            class="w-full py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl transition cursor-pointer"
          >
            Tutup Shift Kasir
          </button>
        </div>
      </div>

      <!-- Drawer Footer -->
      <div class="p-3 border-t border-slate-200/70 shrink-0">
        <button
          type="button"
          @click="logout"
          class="w-full flex items-center justify-center gap-2 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold rounded-xl border border-rose-200 transition cursor-pointer"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4M16 17l5-5-5-5M21 12H9" />
          </svg>
          <span>Keluar Sesi Kasir</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue'
import { v4 as uuidv4 } from 'uuid'
import { usePosCartStore } from '~/stores/usePosCartStore'
import { usePosShiftStore } from '~/stores/usePosShiftStore'

import OfflineStatusBar from '~/components/pos/OfflineStatusBar.vue'
import OpenShiftModal from '~/components/pos/OpenShiftModal.vue'
import CloseShiftModal from '~/components/pos/CloseShiftModal.vue'
import ProductModifierModal from '~/components/pos/ProductModifierModal.vue'
import PaymentModal from '~/components/pos/PaymentModal.vue'
import CustomerLookupModal from '~/components/pos/CustomerLookupModal.vue'
import ReceiptPreviewModal from '~/components/pos/ReceiptPreviewModal.vue'
import CashInOutModal from '~/components/pos/CashInOutModal.vue'
import ShiftSummaryPrint from '~/components/pos/ShiftSummaryPrint.vue'
import HoldOrderModal from '~/components/pos/HoldOrderModal.vue'
import ActiveOrdersModal from '~/components/pos/ActiveOrdersModal.vue'
import SplitBillModal from '~/components/pos/SplitBillModal.vue'
import SupervisorOverrideModal from '~/components/pos/SupervisorOverrideModal.vue'
import PaymentSuccessScreen from '~/components/pos/PaymentSuccessScreen.vue'
import TablePickerModal from '~/components/pos/TablePickerModal.vue'

definePageMeta({ layout: false, middleware: 'auth' })
useHead({ title: 'POS - Kasir' })

const cart = usePosCartStore()
const shiftStore = usePosShiftStore()
const { $api } = useNuxtApp()
const { terminal, user, logout, can } = useAuth()
const route = useRoute()

// State
const isPosDrawerOpen = ref(false)
const catalog = ref<any[]>([])
const loadingCatalog = ref(true)
const search = ref('')
const selectedCategory = ref<number | null>(null)
const selectedProduct = ref<any>(null)

// Modals visibility
const showModifierModal = ref(false)
const showOpenShift = ref(false)
const showCloseShift = ref(false)
const showPayment = ref(false)
const showCustomerLookup = ref(false)
const showReceipt = ref(false)
const showCashInOut = ref(false)
const showShiftSummary = ref(false)
const showHoldModal = ref(false)
const holdModalMode = ref<'list' | 'hold'>('list')

const posAlert = ref<{
  type: 'success' | 'info' | 'warning' | 'error'
  title: string
  message: string
} | null>(null)
let posAlertTimer: ReturnType<typeof setTimeout> | null = null

function showPosAlert(
  type: 'success' | 'info' | 'warning' | 'error',
  title: string,
  message: string,
) {
  posAlert.value = { type, title, message }
  if (posAlertTimer) clearTimeout(posAlertTimer)
  posAlertTimer = setTimeout(() => {
    posAlert.value = null
  }, 3500)
}

function openHoldFromCart() {
  if (cart.items.length === 0) {
    showPosAlert('warning', 'Keranjang Masih Kosong', 'Pilih produk terlebih dahulu sebelum menahan pesanan.')
    return
  }
  holdModalMode.value = 'hold'
  showHoldModal.value = true
}
const showActiveOrders = ref(false)
const showSplitBill = ref(false)
const showSupervisorOverride = ref(false)

const pendingOrderId = ref<number | null>(null)
const payTotalAmount = ref(0)
const payingFromActiveOrders = ref(false)
const showPaymentSuccess = ref(false)
const lastPaymentLines = ref<Array<{ method_name: string; amount: number }>>([])
const lastPaymentTotal = ref(0)
const splitTargetOrder = ref<any>(null)
const pendingVoid = ref<{ order: any; reason: string } | null>(null)
const pendingItemVoid = ref<{ order: any; itemIds: number[]; reason: string } | null>(null)
const pendingRefund = ref<{ payment: any; order: any; amount: number; reason: string } | null>(null)
const overrideAction = ref<'VOID_ORDER' | 'VOID_ITEM' | 'REFUND'>('VOID_ORDER')
const activeOrdersRef = ref<InstanceType<typeof ActiveOrdersModal> | null>(null)

// Second round: tambah item ke bill meja yang sudah OPEN (bukan order baru).
const appendOrderId = ref<number | null>(null)
const appendOrderLabel = ref('')
const lastPaidOrder = ref<any>(null)
const lastChange = ref<number>(0)
const currentShiftSummaryData = ref<any>(null)
const submitting = ref(false)

// Dine In wajib punya meja: meja adalah konteks bill (occupy + release saat bayar).
// Tanpa meja, order tidak bisa dilacak di Denah Meja dan tidak bisa ditambah pesanan.
const needsTable = computed(() => cart.orderType === 'DINE_IN' && !cart.diningTableId)

// Outlet retail: penjualan langsung tanpa dine-in/meja (PRD-21).
const isRetail = computed(() => user.value?.active_outlet?.business_type === 'RETAIL')

// Retur/tukar barang hanya untuk outlet retail & hybrid (PRD-21 SC-RTL-01).
// Outlet F&B murni tidak punya alur retur barang, jadi menunya disembunyikan.
const canUseRetailReturn = computed(() => {
  const roles = user.value?.roles ?? []
  if (roles.includes('SUPERADMIN_HQ')) return false
  const type = user.value?.active_outlet?.business_type ?? user.value?.business_type ?? 'HYBRID'
  return can('retail:return') && type !== 'FNB'
})

// Retail tidak punya pilihan tipe order; default TAKE_AWAY agar tombol bayar aktif.
watch(
  () => [isRetail.value, cart.orderType] as const,
  () => {
    if (isRetail.value && cart.orderType !== 'TAKE_AWAY') cart.orderType = 'TAKE_AWAY'
  },
  { immediate: true },
)

// Pilihan tipe pesanan dalam bentuk kartu (bukan dropdown).
const orderTypes = [
  { value: 'DINE_IN' as const, label: 'Dine In' },
  { value: 'TAKE_AWAY' as const, label: 'Take Away' },
  { value: 'DELIVERY' as const, label: 'Delivery' },
]

const showTablePicker = ref(false)

// Dine In butuh meja, jadi tipe baru benar-benar dipakai setelah meja dipilih.
function selectOrderType(type: 'DINE_IN' | 'TAKE_AWAY' | 'DELIVERY') {
  // Mode tambah pesanan: meja sudah terikat ke bill, tidak boleh diganti.
  if (appendOrderId.value) return

  if (type === 'DINE_IN') {
    showTablePicker.value = true
    return
  }

  cart.orderType = type
  // Pindah ke tipe tanpa meja → lepas meja supaya tidak menempel ke bill meja lain.
  cart.diningTableId = null
  cart.tableIdentifier = ''
}

function onTableSelected(table: { id: number; table_number: string }) {
  cart.diningTableId = table.id
  cart.tableIdentifier = table.table_number
  cart.orderType = 'DINE_IN'
  showTablePicker.value = false
}

const registerId = ref<number | null>(terminal.value?.register?.id ?? null)

async function resolveRegisterId() {
  // Register yang tersimpan bisa milik outlet lain (login akun kasir outlet
  // berbeda di browser yang sama), jadi selalu divalidasi ulang ke daftar
  // register outlet aktif.
  // Pakai endpoint POS (cukup pos:access) — bukan /outlets, karena kasir tidak
  // punya permission outlet:view sehingga /outlets akan 403.
  const fetchRegisters = async (): Promise<any[]> => {
    const res = await $api('/pos/registers')
    return res.data || []
  }

  let registers: any[] = []
  try {
    registers = await fetchRegisters()
  } catch (e) {
    // Percobaan pertama bisa gagal (403) bila cookie terminal lama menunjuk outlet
    // lain. Plugin api membuang cookie tersebut, jadi coba sekali lagi.
    try {
      registers = await fetchRegisters()
    } catch (e2) {
      console.error('Gagal memuat register outlet:', e2)
      return
    }
  }

  const stillValid = registers.some((r: any) => r.id === registerId.value)
  if (!stillValid) registerId.value = registers[0]?.id ?? null
}

// Computed
const allProducts = computed(() => catalog.value.flatMap((c) => c.products || []))

const filteredProducts = computed(() => {
  let products = selectedCategory.value
    ? catalog.value.find((c) => c.id === selectedCategory.value)?.products ?? []
    : allProducts.value

  if (search.value) {
    const q = search.value.toLowerCase()
    products = products.filter(
      (p: any) =>
        p.name.toLowerCase().includes(q) ||
        p.sku?.toLowerCase().includes(q) ||
        String(p.barcode ?? '').includes(q)
    )
  }

  return products
})

// Load catalog & shift
onMounted(async () => {
  const tableId = Number(route.query.table_id)
  if (Number.isInteger(tableId) && tableId > 0) {
    cart.diningTableId = tableId
    cart.orderType = 'DINE_IN'
    try {
      const tableResponse = await $api(`/fnb/tables/${tableId}`)
      cart.tableIdentifier = tableResponse.data?.table_number || String(tableId)
    } catch {
      cart.tableIdentifier = String(tableId)
    }

    // Mode tambah pesanan: bill meja sudah ada, jadi item baru ditempelkan ke order itu.
    const appendId = Number(route.query.append_order_id)
    if (Number.isInteger(appendId) && appendId > 0) {
      appendOrderId.value = appendId
      try {
        const active = await $api('/pos/orders/active')
        const target = (active.data || []).find((order: any) => order.id === appendId)
        if (!target) {
          alert('Pesanan meja ini sudah dibayar atau ditutup. Silakan buat pesanan baru.')
          await navigateTo('/pos/tables')
          return
        }
        appendOrderLabel.value = target.order_number
      } catch {
        // Gagal memuat daftar pesanan aktif — biarkan, backend tetap memvalidasi.
      }
    }
  } else {
    // Retail: tidak ada pilihan tipe order, langsung penjualan.
    // F&B: tipe pesanan sengaja dikosongkan; kasir wajib memilih dulu.
    cart.orderType = isRetail.value ? 'TAKE_AWAY' : null
  }

  try {
    const data = await $api('/pos/catalog')
    const categories = data.data || []

    // Normalisasi tipe angka (backend mengirim decimal sebagai string) + ambil pengaturan pajak outlet
    categories.flatMap((c: any) => c.products || []).forEach((p: any) => {
      p.price = Number(p.price)
      p.base_price = Number(p.base_price)
      p.modifier_groups?.forEach((g: any) =>
        g.options?.forEach((o: any) => {
          o.additional_price = Number(o.additional_price)
        }),
      )
      p.variants?.forEach((v: any) => {
        v.price_adjustment = Number(v.price_adjustment ?? 0)
      })
    })

    catalog.value = categories

    const settings = categories[0]?.settings
    if (settings) {
      cart.taxRate = Number(settings.tax_rate ?? 0)
      cart.serviceChargeRate = Number(settings.service_charge_rate ?? 0)
      cart.taxIncluded = Boolean(settings.tax_included ?? false)
    }
  } catch (e) {
    console.error('Failed to load catalog:', e)
  } finally {
    loadingCatalog.value = false
  }

  await resolveRegisterId()

  if (registerId.value) {
    try {
      const data = await $api(`/pos/shifts/current?register_id=${registerId.value}`)
      // Selalu sinkronkan: shift yang tersimpan bisa milik kasir/outlet lain.
      shiftStore.setShift(data.data ?? null)
    } catch {
      shiftStore.setShift(null)
    }
  } else {
    shiftStore.setShift(null)
  }
})

function isOutOfStock(product: any) {
  if (!product?.is_track_stock) return false
  if (product.variants?.length) return false
  if (product.stock_available === null || product.stock_available === undefined) return false
  return Number(product.stock_available) <= 0
}

function openModifierModal(product: any) {
  if (isOutOfStock(product)) {
    alert(`Stok ${product.name} habis di gudang outlet ini.`)
    return
  }

  // Untuk outlet tipe RETAIL, langsung tambahkan ke keranjang tanpa membuka modal modifier/catatan.
  if (isRetail.value) {
    cart.addItem({
      product_id: product.id,
      variant_id: product.variant_id ?? null,
      name: product.name,
      quantity: 1,
      unit_price: Number(product.price) || 0,
      discount_amount: 0,
      notes: '',
      modifiers: [],
      stock_available: product.stock_available ?? null,
    })
    return
  }

  selectedProduct.value = product
  showModifierModal.value = true
}

async function submitOrder() {
  if (cart.items.length === 0 || !shiftStore.currentShift) return

  // Retail tidak memilih tipe order; backend tetap menerima TAKE_AWAY.
  if (isRetail.value) cart.orderType = 'TAKE_AWAY'

  if (!cart.orderType) {
    alert('Pilih tipe pesanan dulu: Dine In, Take Away, atau Delivery.')
    return
  }

  if (needsTable.value) {
    alert('Pesanan Dine In wajib memilih meja.\nBuka Denah Meja, pilih meja yang tersedia, lalu input pesanan.')
    return
  }

  const overStock = cart.items.filter(
    (item: any) => item.stock_available != null && Number(item.quantity) > Number(item.stock_available),
  )
  if (overStock.length) {
    alert(
      'Stok tidak mencukupi:\n' +
        overStock
          .map((item: any) => `- ${item.name}: diminta ${item.quantity}, tersedia ${item.stock_available}`)
          .join('\n'),
    )
    return
  }

  const regId = registerId.value
  if (!regId) {
    alert('Register kasir untuk outlet ini belum terdaftar. Tambahkan lewat menu "Perangkat Register".')
    return
  }
  // Second round: tambahkan item ke bill meja yang sudah ada.
  if (appendOrderId.value) {
    submitting.value = true
    try {
      const payload = cart.toOrderPayload(regId, shiftStore.currentShift.id, uuidv4())
      await $api(`/pos/orders/${appendOrderId.value}/items`, { method: 'POST', body: { items: payload.items } })
      cart.clearCart()
      alert('Pesanan tambahan dikirim ke dapur.')
      await navigateTo('/pos/tables')
    } catch (e: any) {
      alert(e?.data?.message ?? 'Gagal menambah pesanan.')
    } finally {
      submitting.value = false
    }
    return
  }

  submitting.value = true

  try {
    const payload = cart.toOrderPayload(regId, shiftStore.currentShift.id, uuidv4())
    const data = await $api('/pos/orders', { method: 'POST', body: payload })

    if (cart.diningTableId) {
      cart.clearCart()
      alert(`Pesanan ${data.data?.order_number || ''} dikirim ke dapur.`)
      await navigateTo('/pos/tables')
      return
    }

    pendingOrderId.value = data.data.id
    showPayment.value = true
  } catch (e: any) {
    alert(e?.data?.message ?? 'Gagal membuat pesanan.')
  } finally {
    submitting.value = false
  }
}

async function onPaid(result: any) {
  lastPaidOrder.value = result.order
  lastChange.value = result.change ?? 0
  lastPaymentLines.value = result.lines ?? []
  lastPaymentTotal.value = result.total ?? 0
  payTotalAmount.value = 0

  // Fetch full receipt data including items & outlet (siap untuk cetak)
  try {
    if (result.order?.id) {
      const receiptRes = await $api(`/pos/orders/${result.order.id}/receipt`)
      if (receiptRes.data) lastPaidOrder.value = receiptRes.data
    }
  } catch {}

  showPaymentSuccess.value = true

  // Hanya kosongkan keranjang jika pembayaran berasal dari alur cart,
  // bukan dari pembayaran pesanan aktif (split bill / dine-in).
  if (!payingFromActiveOrders.value) {
    cart.clearCart()
  }
  payingFromActiveOrders.value = false
  pendingOrderId.value = null
}

function onPrintReceiptFromSuccess() {
  showPaymentSuccess.value = false
  showReceipt.value = true
}

/**
 * Buka struk transaksi lunas dari tab Riwayat. Data lengkap (termasuk identitas
 * outlet) diambil dari server; bila gagal, pakai baris riwayat yang sudah ada
 * agar tombol tidak diam saja.
 */
async function onShowReceipt(order: any) {
  let data = order

  try {
    const res = await $api(`/pos/orders/${order.id}/receipt`)
    data = res.data ?? order
  } catch {
    data = order
  }

  lastPaidOrder.value = data
  lastChange.value = (data?.payments ?? [])
    .reduce((sum: number, p: any) => sum + (Number(p.change_returned) || 0), 0)
  showReceipt.value = true
}

function onSuccessDone() {
  showPaymentSuccess.value = false
}

function onCustomerSelected(customer: any) {
  if (customer) {
    cart.setCustomer(customer.id, customer.name)
  } else {
    cart.setCustomer(null, '')
  }
}

function onShiftOpened(shift: any) {
  shiftStore.setShift(shift)
}

async function onShiftClosed(closedShift?: any) {
  const shiftId = closedShift?.id || shiftStore.currentShift?.id
  shiftStore.clearShift()
  if (shiftId) {
    try {
      const res = await $api(`/pos/shifts/${shiftId}/summary`)
      currentShiftSummaryData.value = res.data
      showShiftSummary.value = true
    } catch {}
  }
}

async function openShiftSummary() {
  if (!shiftStore.currentShift?.id) return
  isPosDrawerOpen.value = false
  try {
    const res = await $api(`/pos/shifts/${shiftStore.currentShift.id}/summary`)
    currentShiftSummaryData.value = res.data
    showShiftSummary.value = true
  } catch (e: any) {
    alert(e?.data?.message || 'Gagal memuat ringkasan shift.')
  }
}

function onCashTransactionSaved(tx: any) {
  alert(` Kas ${tx.type === 'CASH_IN' ? 'Masuk' : 'Keluar'} senilai ${formatCurrency(tx.amount)} berhasil dicatat.`)
}

function onOrderHeld() {
  alert('Pesanan berhasil ditahan.')
  cart.clearCart()
}

function onOrderResumed(cartData: any) {
  if (cartData?.items) {
    cart.items = cartData.items
    cart.customerId = cartData.customer_id ?? null
    cart.orderType = cartData.order_type ?? null
  }
}

// ─── Pesanan Aktif: Split Bill, Void & Bayar Ulang ─────────────────────────

function openActiveOrders() {
  isPosDrawerOpen.value = false
  showActiveOrders.value = true
}

function onActiveOrderSplit(order: any) {
  splitTargetOrder.value = order
  showActiveOrders.value = false
  showSplitBill.value = true
}

async function onSplitSuccess(result: any) {
  const newOrder = result?.new_order
  const original = result?.original_order
  showSplitBill.value = false
  splitTargetOrder.value = null
  showActiveOrders.value = true

  alert(
    ` Tagihan berhasil dipecah.\n\n` +
    `Bill baru: ${newOrder?.order_number ?? '-'} (${formatCurrency(newOrder?.total_amount ?? 0)})\n` +
    `Bill asli ${original?.order_number ?? ''}: ${formatCurrency(original?.total_amount ?? 0)}`,
  )
}

function onActiveOrderVoid({ order, reason }: { order: any; reason: string }) {
  pendingVoid.value = { order, reason }

  // Kasir dengan izin khusus boleh void langsung (sesuai FRD-16 core approval)
  if (can('pos:void_order')) {
    doVoidOrder()
    return
  }

  // Tanpa izin: wajib verifikasi PIN supervisor terlebih dahulu
  overrideAction.value = 'VOID_ORDER'
  showSupervisorOverride.value = true
}

function onActiveOrderItemVoid({ order, itemIds, reason }: { order: any; itemIds: number[]; reason: string }) {
  pendingItemVoid.value = { order, itemIds, reason }

  // Void item memakai izin sendiri (pos:void_item), terpisah dari void order.
  if (can('pos:void_item')) {
    doVoidItem()
    return
  }

  overrideAction.value = 'VOID_ITEM'
  showSupervisorOverride.value = true
}

function onActiveOrderRefund(payload: { payment: any; order: any; amount: number; reason: string }) {
  pendingRefund.value = payload

  // Kasir dengan izin refund boleh langsung memproses
  if (can('pos:refund')) {
    doRefundPayment()
    return
  }

  // Tanpa izin: wajib verifikasi PIN supervisor yang berwenang refund
  overrideAction.value = 'REFUND'
  showSupervisorOverride.value = true
}

function onVoidAuthorized(auth: any) {
  const creds = auth?.supervisor_user_id && auth?.pin
    ? { supervisor_user_id: auth.supervisor_user_id, supervisor_pin: auth.pin }
    : undefined

  if (pendingVoid.value) {
    doVoidOrder(creds)
  } else if (pendingItemVoid.value) {
    doVoidItem(creds)
  } else if (pendingRefund.value) {
    doRefundPayment(creds)
  }
}

async function doVoidItem(supervisor?: { supervisor_user_id: number; supervisor_pin: string }) {
  if (!pendingItemVoid.value) return
  const { order, itemIds, reason } = pendingItemVoid.value

  try {
    const results = await Promise.all(
      itemIds.map((itemId) =>
        $api(`/pos/orders/${order.id}/items/${itemId}/void`, {
          method: 'POST',
          body: {
            reason,
            ...(supervisor ?? {}),
          },
        }),
      ),
    )

    showSupervisorOverride.value = false
    pendingItemVoid.value = null
    const lastTotal = results.at(-1)?.data?.total_amount
    alert(` ${itemIds.length} item berhasil dibatalkan dari ${order.order_number}. Total sekarang: ${formatCurrency(lastTotal ?? 0)}`)
    activeOrdersRef.value?.loadOrders()
  } catch (e: any) {
    const status = e?.status ?? e?.statusCode ?? e?.response?.status
    if (status === 403 && !supervisor) {
      // Backend menuntut otorisasi supervisor → buka modal PIN.
      // pendingItemVoid dipertahankan agar void lanjut setelah PIN valid.
      overrideAction.value = 'VOID_ITEM'
      showSupervisorOverride.value = true
      return
    }
    showSupervisorOverride.value = false
    pendingItemVoid.value = null
    alert(e?.data?.message ?? 'Gagal membatalkan item.')
    activeOrdersRef.value?.loadOrders()
  }
}

async function doVoidOrder(supervisor?: { supervisor_user_id: number; supervisor_pin: string }) {
  if (!pendingVoid.value) return
  const { order, reason } = pendingVoid.value

  try {
    const res = await $api(`/pos/orders/${order.id}/void`, {
      method: 'POST',
      body: {
        reason,
        ...(supervisor ?? {}),
      },
    })

    showSupervisorOverride.value = false
    pendingVoid.value = null
    alert(` Pesanan ${res.data?.order_number ?? order.order_number} berhasil dibatalkan.`)
    activeOrdersRef.value?.loadOrders()
  } catch (e: any) {
    const status = e?.status ?? e?.statusCode ?? e?.response?.status
    if (status === 403 && !supervisor) {
      // Backend menuntut otorisasi supervisor → buka modal PIN.
      // pendingVoid dipertahankan agar void lanjut setelah PIN valid.
      overrideAction.value = 'VOID_ORDER'
      showSupervisorOverride.value = true
      return
    }
    showSupervisorOverride.value = false
    pendingVoid.value = null
    alert(e?.data?.message ?? 'Gagal membatalkan pesanan.')
  }
}

async function doRefundPayment(supervisor?: { supervisor_user_id: number; supervisor_pin: string }) {
  if (!pendingRefund.value) return
  const { payment, amount, reason } = pendingRefund.value

  try {
    const res = await $api(`/pos/payments/${payment.id}/refund`, {
      method: 'POST',
      body: {
        amount,
        reason,
        ...(supervisor ?? {}),
      },
    })

    showSupervisorOverride.value = false
    pendingRefund.value = null
    alert(`↩️ ${res.message ?? 'Refund berhasil diproses.'}`)
    activeOrdersRef.value?.loadOrders()
    activeOrdersRef.value?.loadHistory()
  } catch (e: any) {
    const status = e?.status ?? e?.statusCode ?? e?.response?.status
    if (status === 403 && !supervisor) {
      overrideAction.value = 'REFUND'
      showSupervisorOverride.value = true
      return
    }
    showSupervisorOverride.value = false
    pendingRefund.value = null
    alert(e?.data?.message ?? 'Gagal memproses refund.')
  }
}

function payActiveOrder(order: any) {
  showActiveOrders.value = false
  payingFromActiveOrders.value = true
  pendingOrderId.value = order.id
  payTotalAmount.value = Number(order.total_amount) || 0
  showPayment.value = true
}

function onPaymentClosed() {
  showPayment.value = false
  // Reset nominal pembayaran order aktif agar keranjang berikutnya
  // kembali memakai total dari cart yang sedang berjalan.
  payTotalAmount.value = 0
  payingFromActiveOrders.value = false
}

const formatCurrency = (v: number) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(v || 0)
</script>

<style scoped>
.scrollbar-hide::-webkit-scrollbar { display: none; }
.scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
</style>
