<template>
  <div class="p-4 sm:p-6 lg:p-8 max-w-7xl mx-auto">
    <h1 class="text-2xl sm:text-3xl font-semibold text-slate-900 tracking-tight mb-4">Manajemen Inventori & Stok</h1>

    <!-- Tab (tanpa border saat tidak aktif) + filter & aksi sejajar di kanan -->
    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-3 mb-5">
      <div class="flex flex-wrap items-center gap-1">
        <button
          v-for="tab in tabs"
          :key="tab.key"
          @click="activeTab = tab.key"
          class="px-3.5 py-2 rounded-lg text-sm transition-colors"
          :class="activeTab === tab.key
            ? 'bg-slate-200 text-slate-900 font-semibold'
            : 'text-slate-500 font-medium hover:bg-slate-100 hover:text-slate-800'"
        >
          {{ tab.label }}
        </button>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <!-- Posisi Stok -->
        <template v-if="activeTab === 'stocks'">
          <!-- Search: ikon saja, klik untuk mengetik -->
          <div class="flex items-center">
            <button
              v-if="!stockSearchOpen"
              type="button"
              aria-label="Cari produk"
              class="p-2 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition"
              @click.stop="openStockSearch"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
              </svg>
            </button>
            <div v-else class="relative w-56" @click.stop>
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
                ref="stockSearchInput"
                v-model="stockFilter.search"
                @input="debouncedStockSearch"
                @keydown.esc="closeToolbarPanels"
                type="search"
                placeholder="Cari produk..."
                class="w-full pl-9 pr-3 py-2 text-sm text-slate-700 bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-400"
              />
            </div>
          </div>

          <!-- Filter (stok menipis): ikon saja, tanpa border -->
          <div class="relative" @click.stop>
            <button
              type="button"
              aria-label="Filter"
              class="relative p-2 rounded-lg transition"
              :class="stockFilter.low_stock
                ? 'text-blue-600 bg-blue-50'
                : 'text-slate-500 hover:bg-slate-100 hover:text-slate-800'"
              @click="toggleStockFilter"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5h18M6 12h12M10 19h4" />
              </svg>
              <span
                v-if="stockFilter.low_stock"
                class="absolute top-1 right-1 w-1.5 h-1.5 rounded-full bg-blue-600"
              />
            </button>

            <div
              v-if="stockFilterOpen"
              class="absolute right-0 mt-2 w-56 bg-white border border-slate-200 rounded-xl shadow-lg p-3 z-30"
            >
              <label class="flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input
                  v-model="stockFilter.low_stock"
                  type="checkbox"
                  class="w-4 h-4 rounded text-blue-600"
                  @change="fetchStocks(1)"
                />
                Hanya stok menipis
              </label>
            </div>
          </div>

          <!-- Gudang -->
          <div class="relative" @click.stop>
            <button
              type="button"
              class="inline-flex items-center justify-between gap-2 w-44 px-3.5 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition"
              @click="toggleDropdown('stock-warehouse')"
            >
              <span class="truncate">{{ stockWarehouseLabel }}</span>
              <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
              </svg>
            </button>

            <div
              v-if="openDropdown === 'stock-warehouse'"
              class="absolute right-0 mt-2 w-56 max-h-72 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-lg py-1 z-30"
            >
              <button
                type="button"
                class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
                :class="!stockFilter.warehouse_id ? 'text-blue-700 font-semibold' : 'text-slate-600'"
                @click="selectStockWarehouse('')"
              >
                Semua Gudang
                <svg v-if="!stockFilter.warehouse_id" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
              </button>
              <button
                v-for="w in warehouses"
                :key="w.id"
                type="button"
                class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
                :class="stockFilter.warehouse_id === String(w.id) ? 'text-blue-700 font-semibold' : 'text-slate-600'"
                @click="selectStockWarehouse(w.id)"
              >
                <span class="truncate text-left">{{ w.name }}</span>
                <svg v-if="stockFilter.warehouse_id === String(w.id)" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
              </button>
            </div>
          </div>

          <button
            v-if="can('inventory:adjust')"
            @click="openAdjust"
            class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700 transition-colors"
          >
            + Penyesuaian Stok
          </button>
        </template>

        <!-- Kartu Stok -->
        <template v-else-if="activeTab === 'movements'">
          <!-- Search: ikon saja, klik untuk mengetik -->
          <div class="flex items-center">
            <button
              v-if="!movementSearchOpen"
              type="button"
              aria-label="Cari produk"
              class="p-2 rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition"
              @click.stop="openMovementSearch"
            >
              <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
              </svg>
            </button>
            <div v-else class="relative w-56" @click.stop>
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
                ref="movementSearchInput"
                v-model="movementFilter.search"
                @input="debouncedMovementSearch"
                @keydown.esc="closeToolbarPanels"
                type="search"
                placeholder="Cari produk..."
                class="w-full pl-9 pr-3 py-2 text-sm text-slate-700 bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-400"
              />
            </div>
          </div>

          <!-- Gudang -->
          <div class="relative" @click.stop>
            <button
              type="button"
              class="inline-flex items-center justify-between gap-2 w-44 px-3.5 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition"
              @click="toggleDropdown('movement-warehouse')"
            >
              <span class="truncate">{{ movementWarehouseLabel }}</span>
              <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
              </svg>
            </button>

            <div
              v-if="openDropdown === 'movement-warehouse'"
              class="absolute right-0 mt-2 w-56 max-h-72 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-lg py-1 z-30"
            >
              <button
                type="button"
                class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
                :class="!movementFilter.warehouse_id ? 'text-blue-700 font-semibold' : 'text-slate-600'"
                @click="selectMovementWarehouse('')"
              >
                Semua Gudang
                <svg v-if="!movementFilter.warehouse_id" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
              </button>
              <button
                v-for="w in warehouses"
                :key="w.id"
                type="button"
                class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
                :class="movementFilter.warehouse_id === String(w.id) ? 'text-blue-700 font-semibold' : 'text-slate-600'"
                @click="selectMovementWarehouse(w.id)"
              >
                <span class="truncate text-left">{{ w.name }}</span>
                <svg v-if="movementFilter.warehouse_id === String(w.id)" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
              </button>
            </div>
          </div>

          <!-- Tipe pergerakan -->
          <div class="relative" @click.stop>
            <button
              type="button"
              class="inline-flex items-center justify-between gap-2 w-40 px-3.5 py-2 text-sm font-semibold text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-50 transition"
              @click="toggleDropdown('movement-type')"
            >
              <span class="truncate">{{ movementTypeLabel }}</span>
              <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6" />
              </svg>
            </button>

            <div
              v-if="openDropdown === 'movement-type'"
              class="absolute right-0 mt-2 w-44 max-h-72 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-lg py-1 z-30"
            >
              <button
                type="button"
                class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
                :class="!movementFilter.type ? 'text-blue-700 font-semibold' : 'text-slate-600'"
                @click="selectMovementType('')"
              >
                Semua Tipe
                <svg v-if="!movementFilter.type" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
              </button>
              <button
                v-for="type in movementTypes"
                :key="type"
                type="button"
                class="w-full px-3 py-2 text-sm flex items-center justify-between gap-2 hover:bg-slate-50 transition"
                :class="movementFilter.type === type ? 'text-blue-700 font-semibold' : 'text-slate-600'"
                @click="selectMovementType(type)"
              >
                {{ type }}
                <svg v-if="movementFilter.type === type" class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
              </button>
            </div>
          </div>
        </template>

        <!-- Transfer -->
        <template v-else-if="activeTab === 'transfers'">
          <NuxtLink
            v-if="can('inventory:transfer')"
            to="/admin/inventory/transfers/create"
            class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700 transition-colors"
          >
            + Buat Transfer
          </NuxtLink>
        </template>

        <!-- Opname -->
        <template v-else>
          <button
            v-if="can('inventory:opname')"
            @click="openOpname"
            class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold hover:bg-blue-700 transition-colors"
          >
            + Buat Opname
          </button>
        </template>
      </div>
    </div>

    <div v-if="success" class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm font-medium text-emerald-700">
      {{ success }}
    </div>
    <div v-if="error" class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm font-medium text-rose-700">
      {{ error }}
    </div>

    <!-- ─── Posisi Stok ─────────────────────────────────────────────────── -->
    <div v-if="activeTab === 'stocks'">
      <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <table class="w-full">
          <thead class="bg-slate-50 border-b border-slate-100">
            <tr>
              <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Produk</th>
              <th class="text-left px-6 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Gudang</th>
              <th class="text-right px-6 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Stok</th>
              <th class="text-right px-6 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Tersedia</th>
              <th class="text-right px-6 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Min Alert</th>
              <th class="text-center px-6 py-3 text-xs font-semibold text-slate-500 uppercase tracking-wide">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-50">
            <tr v-for="stock in stocks" :key="stock.id" class="hover:bg-slate-50 transition-colors">
              <td class="px-6 py-4">
                <div class="font-medium text-slate-900">{{ stock.product?.name }}</div>
                <div v-if="stock.variant" class="text-xs text-slate-400">{{ stock.variant.variant_name }}</div>
                <div class="text-[11px] text-slate-400 font-mono">{{ stock.product?.sku }}</div>
              </td>
              <td class="px-6 py-4 text-sm text-slate-600">{{ stock.warehouse?.name }}</td>
              <td class="px-6 py-4 text-right font-semibold text-slate-800">{{ stock.quantity }}</td>
              <td class="px-6 py-4 text-right text-slate-600">{{ (Number(stock.quantity) - Number(stock.reserved_quantity || 0)).toFixed(3) }}</td>
              <td class="px-6 py-4 text-right text-slate-400 text-sm">{{ stock.min_stock_alert }}</td>
              <td class="px-6 py-4 text-center">
                <span v-if="Number(stock.quantity) <= Number(stock.min_stock_alert)" class="text-xs px-2 py-1 bg-orange-100 text-orange-700 rounded-full font-medium">Menipis</span>
                <span v-else class="text-xs px-2 py-1 bg-green-100 text-green-700 rounded-full font-medium">OK</span>
              </td>
            </tr>
            <tr v-if="!stocks.length">
              <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                <div class="text-4xl mb-2"><AppIcon name="box" class="w-5 h-5" /></div>
                <div>Belum ada data stok</div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="stockMeta.last_page > 1" class="flex items-center justify-between mt-4 text-sm text-slate-600">
        <span>{{ stockMeta.total }} baris</span>
        <div class="flex gap-2">
          <button @click="fetchStocks(stockPage - 1)" :disabled="stockPage === 1" class="px-3 py-1.5 border border-slate-200 rounded-lg disabled:opacity-40 hover:bg-slate-50">← Prev</button>
          <button @click="fetchStocks(stockPage + 1)" :disabled="stockPage === stockMeta.last_page" class="px-3 py-1.5 border border-slate-200 rounded-lg disabled:opacity-40 hover:bg-slate-50">Next →</button>
        </div>
      </div>
    </div>

    <!-- ─── Kartu Stok ──────────────────────────────────────────────────── -->
    <div v-if="activeTab === 'movements'">
      <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
        <table class="w-full">
          <thead class="bg-slate-50 border-b border-slate-100">
            <tr>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Waktu</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Produk</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Gudang</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Tipe</th>
              <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Perubahan</th>
              <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Sebelum</th>
              <th class="text-right px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Sesudah</th>
              <th class="text-left px-4 py-3 text-xs font-semibold text-slate-500 uppercase">Catatan</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-50 text-sm">
            <tr v-for="move in movements" :key="move.id" class="hover:bg-slate-50">
              <td class="px-4 py-3 text-slate-500 whitespace-nowrap">{{ formatDateTime(move.created_at) }}</td>
              <td class="px-4 py-3 font-medium text-slate-800">
                {{ move.product?.name }}
                <div v-if="move.variant" class="text-[11px] text-slate-400">{{ move.variant.variant_name }}</div>
              </td>
              <td class="px-4 py-3 text-slate-600">{{ move.warehouse?.name }}</td>
              <td class="px-4 py-3">
                <span class="text-xs px-2 py-1 rounded-full font-medium" :class="movementTypeClass(move.type)">{{ move.type }}</span>
              </td>
              <td class="px-4 py-3 text-right font-semibold" :class="Number(move.quantity_change) >= 0 ? 'text-green-600' : 'text-red-500'">
                {{ Number(move.quantity_change) >= 0 ? '+' : '' }}{{ move.quantity_change }}
              </td>
              <td class="px-4 py-3 text-right text-slate-500">{{ move.quantity_before }}</td>
              <td class="px-4 py-3 text-right text-slate-700 font-medium">{{ move.quantity_after }}</td>
              <td class="px-4 py-3 text-slate-500 max-w-xs truncate" :title="move.notes">{{ move.notes || '—' }}</td>
            </tr>
            <tr v-if="!movements.length">
              <td colspan="8" class="px-6 py-12 text-center text-slate-400">
                <div class="text-4xl mb-2"><AppIcon name="receipt" class="w-4 h-4" /></div>
                <div>Belum ada pergerakan stok</div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="movementMeta.last_page > 1" class="flex items-center justify-between mt-4 text-sm text-slate-600">
        <span>{{ movementMeta.total }} baris</span>
        <div class="flex gap-2">
          <button @click="fetchMovements(movementPage - 1)" :disabled="movementPage === 1" class="px-3 py-1.5 border border-slate-200 rounded-lg disabled:opacity-40 hover:bg-slate-50">← Prev</button>
          <button @click="fetchMovements(movementPage + 1)" :disabled="movementPage === movementMeta.last_page" class="px-3 py-1.5 border border-slate-200 rounded-lg disabled:opacity-40 hover:bg-slate-50">Next →</button>
        </div>
      </div>
    </div>

    <!-- ─── Transfer ────────────────────────────────────────────────────── -->
    <div v-if="activeTab === 'transfers'">
      <div class="space-y-3">
        <div v-for="t in transfers" :key="t.id" class="bg-white rounded-2xl border border-slate-100 p-5">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
              <div class="flex items-center gap-2">
                <span class="font-semibold text-slate-900">{{ t.transfer_number }}</span>
                <span class="text-xs text-slate-400">{{ t.items_count }} item</span>
              </div>
              <div class="text-sm text-slate-500 mt-1">
                {{ t.from_warehouse?.name }} → {{ t.to_warehouse?.name }}
              </div>
              <div class="text-xs text-slate-400 mt-1">
                Dibuat {{ formatDate(t.created_at) }}
                <span v-if="t.approver"> · Disetujui {{ t.approver.name }}</span>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <span class="text-xs px-3 py-1 rounded-full font-medium" :class="transferBadgeClass(t)">
                {{ transferStatusLabel(t) }}
              </span>

              <template v-if="t.status === 'REQUESTED' && !t.approved_at && can('inventory:transfer')">
                <button @click="approveTransfer(t)" class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-xs font-bold hover:bg-emerald-700">Setujui</button>
                <button @click="rejectTransfer(t)" class="px-3 py-1.5 bg-rose-100 text-rose-700 rounded-lg text-xs font-bold hover:bg-rose-200">Tolak</button>
              </template>

              <button
                v-if="t.status === 'REQUESTED' && t.approved_at && can('inventory:transfer')"
                @click="sendTransfer(t)"
                class="px-3 py-1.5 bg-amber-500 text-white rounded-lg text-xs font-bold hover:bg-amber-600"
              >Kirim Barang</button>

              <button
                v-if="t.status === 'IN_TRANSIT' && can('inventory:transfer')"
                @click="openReceive(t)"
                class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-xs font-bold hover:bg-emerald-700"
              >Terima</button>
            </div>
          </div>

          <div v-if="t.receiving_status" class="mt-3 text-xs text-slate-500">
            Penerimaan: <b>{{ t.receiving_status }}</b>
            <span v-if="t.receiving_notes"> · {{ t.receiving_notes }}</span>
          </div>
          <div v-if="t.rejection_reason" class="mt-2 text-xs text-rose-600">
            Alasan ditolak: {{ t.rejection_reason }}
          </div>
        </div>

        <div v-if="!transfers.length" class="bg-white rounded-2xl border border-slate-100 p-12 text-center text-slate-400">
          <div class="text-4xl mb-2"></div>
          <div>Belum ada transfer stok</div>
        </div>
      </div>

      <div v-if="transferMeta.last_page > 1" class="flex items-center justify-between mt-4 text-sm text-slate-600">
        <span>{{ transferMeta.total }} transfer</span>
        <div class="flex gap-2">
          <button @click="fetchTransfers(transferPage - 1)" :disabled="transferPage === 1" class="px-3 py-1.5 border border-slate-200 rounded-lg disabled:opacity-40 hover:bg-slate-50">← Prev</button>
          <button @click="fetchTransfers(transferPage + 1)" :disabled="transferPage === transferMeta.last_page" class="px-3 py-1.5 border border-slate-200 rounded-lg disabled:opacity-40 hover:bg-slate-50">Next →</button>
        </div>
      </div>
    </div>

    <!-- ─── Opname ──────────────────────────────────────────────────────── -->
    <div v-if="activeTab === 'opnames'">
      <div class="space-y-3">
        <div v-for="o in opnames" :key="o.id" class="bg-white rounded-2xl border border-slate-100 p-5 flex flex-wrap items-center justify-between gap-3">
          <div>
            <div class="flex items-center gap-2">
              <span class="font-semibold text-slate-900">{{ o.opname_number }}</span>
              <span class="text-[11px] px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-bold">{{ o.type }}</span>
              <span class="text-xs text-slate-400">{{ o.items_count }} item</span>
            </div>
            <div class="text-sm text-slate-500 mt-1">{{ o.warehouse?.name }} · {{ o.scheduled_date }}</div>
          </div>

          <div class="flex items-center gap-2">
            <span class="text-xs px-3 py-1 rounded-full font-medium" :class="opnameBadgeClass(o.status)">
              {{ opnameStatusLabel(o.status) }}
            </span>
            <button
              v-if="o.status === 'PENDING_APPROVAL' && can('inventory:opname')"
              @click="approveOpname(o)"
              class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-xs font-bold hover:bg-emerald-700"
            >Setujui</button>
            <button
              v-if="o.status === 'PENDING_APPROVAL' && can('inventory:opname')"
              @click="rejectOpname(o)"
              class="px-3 py-1.5 bg-rose-100 text-rose-700 rounded-lg text-xs font-bold hover:bg-rose-200"
            >Tolak</button>
            <NuxtLink :to="'/admin/inventory/opname/' + o.id" class="text-sm text-blue-600 hover:text-blue-800 font-medium">Detail</NuxtLink>
          </div>
        </div>

        <div v-if="!opnames.length" class="bg-white rounded-2xl border border-slate-100 p-12 text-center text-slate-400">
          <div class="text-4xl mb-2"><AppIcon name="chart-bar" class="w-5 h-5" /></div>
          <div>Belum ada stock opname</div>
        </div>
      </div>

      <div v-if="opnameMeta.last_page > 1" class="flex items-center justify-between mt-4 text-sm text-slate-600">
        <span>{{ opnameMeta.total }} opname</span>
        <div class="flex gap-2">
          <button @click="fetchOpnames(opnamePage - 1)" :disabled="opnamePage === 1" class="px-3 py-1.5 border border-slate-200 rounded-lg disabled:opacity-40 hover:bg-slate-50">← Prev</button>
          <button @click="fetchOpnames(opnamePage + 1)" :disabled="opnamePage === opnameMeta.last_page" class="px-3 py-1.5 border border-slate-200 rounded-lg disabled:opacity-40 hover:bg-slate-50">Next →</button>
        </div>
      </div>
    </div>

    <!-- ─── Modal Penyesuaian Stok ──────────────────────────────────────── -->
    <div v-if="showAdjust" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md p-6">
        <h2 class="text-lg font-bold text-slate-900 mb-1">Penyesuaian Stok</h2>
        <p class="text-xs text-slate-500 mb-4">Gunakan nilai negatif untuk mengurangi stok. Wajib mencantumkan alasan.</p>
        <form @submit.prevent="submitAdjust" class="space-y-3">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Gudang *</label>
            <select v-model="adjustForm.warehouse_id" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm">
              <option value="">Pilih gudang</option>
              <option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Produk *</label>
            <select v-model="adjustForm.product_id" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm">
              <option value="">Pilih produk</option>
              <option v-for="p in products" :key="p.id" :value="p.id">{{ p.name }} ({{ p.sku }})</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Perubahan Qty *</label>
            <input v-model.number="adjustForm.quantity_change" type="number" step="0.001" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm" placeholder="Contoh: -2 atau 5" />
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Alasan *</label>
            <input v-model="adjustForm.notes" type="text" required maxlength="255" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm" placeholder="Contoh: stok rusak / koreksi hitung" />
          </div>
          <div class="flex gap-3 pt-2">
            <button type="button" @click="showAdjust = false" class="flex-1 py-2.5 border border-slate-200 rounded-xl font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
            <button type="submit" :disabled="saving" class="flex-1 py-2.5 bg-blue-600 text-white rounded-xl font-semibold hover:bg-blue-700 disabled:opacity-50">
              {{ saving ? 'Menyimpan...' : 'Simpan' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- ─── Modal Buat Opname ───────────────────────────────────────────── -->
    <div v-if="showOpname" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg p-6">
        <h2 class="text-lg font-bold text-slate-900 mb-1">Buat Stock Opname</h2>
        <p class="text-xs text-slate-500 mb-4">Full count menghitung seluruh stok gudang. Cycle count hanya produk yang dipilih.</p>
        <form @submit.prevent="submitOpname" class="space-y-3">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Gudang *</label>
              <select v-model="opnameForm.warehouse_id" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm">
                <option value="">Pilih gudang</option>
                <option v-for="w in warehouses" :key="w.id" :value="w.id">{{ w.name }}</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-semibold text-slate-700 mb-1">Tanggal *</label>
              <input v-model="opnameForm.scheduled_date" type="date" required class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm" />
            </div>
          </div>
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Tipe Opname *</label>
            <select v-model="opnameForm.type" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm">
              <option value="FULL">Full Count</option>
              <option value="CYCLE">Cycle Count</option>
            </select>
          </div>
          <div v-if="opnameForm.type === 'FULL'">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Kategori Produk (opsional)</label>
            <select v-model="opnameForm.category_id" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm">
              <option value="">Semua kategori</option>
              <option v-for="cat in categories" :key="cat.id" :value="cat.id">{{ cat.name }}</option>
            </select>
            <p class="text-[11px] text-slate-400 mt-1">
              Produk di luar kategori tetap dihitung bila masih punya stok di gudang ini.
            </p>
          </div>
          <div v-if="opnameForm.type === 'CYCLE'">
            <label class="block text-xs font-semibold text-slate-700 mb-1">Produk yang dihitung *</label>
            <div class="max-h-44 overflow-y-auto border border-slate-200 rounded-xl p-2 space-y-1">
              <label v-for="p in products" :key="p.id" class="flex items-center gap-2 text-sm px-2 py-1 rounded hover:bg-slate-50 cursor-pointer">
                <input v-model="opnameForm.product_ids" type="checkbox" :value="p.id" class="w-4 h-4 rounded text-blue-600" />
                <span>{{ p.name }}</span>
                <span class="text-[11px] text-slate-400 font-mono ml-auto">{{ p.sku }}</span>
              </label>
              <p v-if="!products.length" class="text-xs text-slate-400 p-2">Belum ada produk.</p>
            </div>
          </div>
          <div class="flex gap-3 pt-2">
            <button type="button" @click="showOpname = false" class="flex-1 py-2.5 border border-slate-200 rounded-xl font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
            <button type="submit" :disabled="saving" class="flex-1 py-2.5 bg-blue-600 text-white rounded-xl font-semibold hover:bg-blue-700 disabled:opacity-50">
              {{ saving ? 'Membuat...' : 'Buat Opname' }}
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- ─── Modal Terima Transfer ───────────────────────────────────────── -->
    <div v-if="showReceive" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl p-6">
        <h2 class="text-lg font-bold text-slate-900 mb-1">Penerimaan Transfer</h2>
        <p class="text-xs text-slate-500 mb-4">
          {{ receiveTarget?.transfer_number }} · {{ receiveTarget?.from_warehouse?.name }} → {{ receiveTarget?.to_warehouse?.name }}
        </p>

        <div class="border border-slate-200 rounded-xl overflow-hidden mb-3">
          <table class="w-full text-sm">
            <thead class="bg-slate-50">
              <tr>
                <th class="text-left px-3 py-2 text-xs font-semibold text-slate-500">Produk</th>
                <th class="text-right px-3 py-2 text-xs font-semibold text-slate-500">Dikirim</th>
                <th class="text-center px-3 py-2 text-xs font-semibold text-slate-500">Diterima</th>
                <th class="text-left px-3 py-2 text-xs font-semibold text-slate-500">Alasan Selisih</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <tr v-for="item in receiveItems" :key="item.id">
                <td class="px-3 py-2 font-medium text-slate-800">
                  {{ item.product?.name }}
                  <div v-if="item.variant" class="text-[11px] text-slate-400">{{ item.variant.variant_name }}</div>
                </td>
                <td class="px-3 py-2 text-right font-semibold">{{ item.quantity_shipped }}</td>
                <td class="px-3 py-2 text-center">
                  <input v-model.number="item.quantity_received" type="number" step="0.001" min="0" :max="item.quantity_shipped" class="w-24 border border-slate-200 rounded-lg px-2 py-1 text-center font-bold" />
                </td>
                <td class="px-3 py-2">
                  <input v-model="item.reason" type="text" placeholder="Opsional" class="w-full border border-slate-200 rounded-lg px-2 py-1 text-xs" />
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div class="mb-4">
          <label class="block text-xs font-semibold text-slate-700 mb-1">Catatan Penerimaan</label>
          <textarea v-model="receiveNotes" rows="2" class="w-full border border-slate-200 rounded-xl px-3 py-2 text-sm resize-none" placeholder="Kondisi barang, selisih, atau keterangan lain..."></textarea>
        </div>

        <div class="flex gap-3">
          <button type="button" @click="showReceive = false" class="flex-1 py-2.5 border border-slate-200 rounded-xl font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
          <button type="button" @click="submitReceive" :disabled="saving" class="flex-1 py-2.5 bg-emerald-600 text-white rounded-xl font-semibold hover:bg-emerald-700 disabled:opacity-50">
            {{ saving ? 'Menyimpan...' : 'Konfirmasi Penerimaan' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, nextTick, onMounted, onBeforeUnmount, watch } from 'vue'

definePageMeta({ middleware: 'auth' })
useHead({ title: 'Inventori - Admin' })

const { $api } = useNuxtApp()
const { can } = useAuth()
const route = useRoute()

type TabKey = 'stocks' | 'movements' | 'transfers' | 'opnames'
const activeTab = ref<TabKey>((route.query.tab as TabKey) || 'stocks')
const tabs = [
  { key: 'stocks', label: 'Posisi Stok' },
  { key: 'movements', label: 'Kartu Stok' },
  { key: 'transfers', label: 'Transfer' },
  { key: 'opnames', label: 'Opname' },
] as const

const warehouses = ref<any[]>([])
const products = ref<any[]>([])
const categories = ref<any[]>([])
const saving = ref(false)
const error = ref('')
const success = ref('')
let flashTimer: ReturnType<typeof setTimeout> | undefined

function notify(message: string, isError = false) {
  if (isError) {
    error.value = message
    success.value = ''
  } else {
    success.value = message
    error.value = ''
  }
  if (flashTimer) clearTimeout(flashTimer)
  flashTimer = setTimeout(() => {
    error.value = ''
    success.value = ''
  }, 4000)
}

// ─── Posisi Stok ───────────────────────────────────────────────────────────
const stocks = ref<any[]>([])
const stockFilter = ref({ warehouse_id: '', low_stock: false, search: '' })
const stockPage = ref(1)
const stockMeta = ref({ current_page: 1, last_page: 1, total: 0 })
let stockSearchTimer: ReturnType<typeof setTimeout> | undefined

// Panel filter "stok menipis" + search yang mengembang dari ikon.
const stockFilterOpen = ref(false)
const toggleStockFilter = () => {
  stockFilterOpen.value = !stockFilterOpen.value
}

const stockSearchOpen = ref(false)
const stockSearchInput = ref<HTMLInputElement | null>(null)
const openStockSearch = async () => {
  stockSearchOpen.value = true
  await nextTick()
  stockSearchInput.value?.focus()
}

const movementSearchOpen = ref(false)
const movementSearchInput = ref<HTMLInputElement | null>(null)
const openMovementSearch = async () => {
  movementSearchOpen.value = true
  await nextTick()
  movementSearchInput.value?.focus()
}

// Dropdown toolbar (gudang & tipe): satu panel terbuka dalam satu waktu.
const openDropdown = ref<string | null>(null)
const toggleDropdown = (key: string) => {
  openDropdown.value = openDropdown.value === key ? null : key
}

// Klik di luar menutup panel; search hanya mengempis lagi bila kosong.
const closeToolbarPanels = () => {
  stockFilterOpen.value = false
  openDropdown.value = null
  if (!stockFilter.search) stockSearchOpen.value = false
  if (!movementFilter.search) movementSearchOpen.value = false
}

const stockWarehouseLabel = computed(() => {
  if (!stockFilter.value.warehouse_id) return 'Semua Gudang'
  return warehouses.value.find((w) => String(w.id) === stockFilter.value.warehouse_id)?.name ?? 'Semua Gudang'
})

const selectStockWarehouse = (id: number | '') => {
  stockFilter.value.warehouse_id = id === '' ? '' : String(id)
  openDropdown.value = null
  fetchStocks(1)
}

const debouncedStockSearch = () => {
  clearTimeout(stockSearchTimer)
  stockSearchTimer = setTimeout(() => fetchStocks(1), 400)
}

async function fetchStocks(page = 1) {
  try {
    const params = new URLSearchParams()
    if (stockFilter.value.warehouse_id) params.set('warehouse_id', stockFilter.value.warehouse_id)
    if (stockFilter.value.low_stock) params.set('low_stock', '1')
    if (stockFilter.value.search) params.set('search', stockFilter.value.search)
    params.set('page', String(page))

    const res = await $api('/inventory/stocks?' + params.toString())
    stocks.value = res.data || []
    stockPage.value = res.current_page || 1
    stockMeta.value = {
      current_page: res.current_page || 1,
      last_page: res.last_page || 1,
      total: res.total || 0,
    }
  } catch (e: any) {
    notify(e?.data?.message || 'Data stok gagal dimuat.', true)
  }
}

// ─── Kartu Stok ────────────────────────────────────────────────────────────
const movements = ref<any[]>([])
const movementFilter = ref({ warehouse_id: '', type: '', search: '' })
const movementPage = ref(1)
const movementMeta = ref({ current_page: 1, last_page: 1, total: 0 })
let movementSearchTimer: ReturnType<typeof setTimeout> | undefined

const movementTypes = ['SALE', 'RETURN', 'PURCHASE', 'TRANSFER_IN', 'TRANSFER_OUT', 'ADJUSTMENT', 'OPNAME', 'WASTE']

const movementWarehouseLabel = computed(() => {
  if (!movementFilter.value.warehouse_id) return 'Semua Gudang'
  return warehouses.value.find((w) => String(w.id) === movementFilter.value.warehouse_id)?.name ?? 'Semua Gudang'
})

const movementTypeLabel = computed(() => movementFilter.value.type || 'Semua Tipe')

const selectMovementWarehouse = (id: number | '') => {
  movementFilter.value.warehouse_id = id === '' ? '' : String(id)
  openDropdown.value = null
  fetchMovements(1)
}

const selectMovementType = (type: string) => {
  movementFilter.value.type = type
  openDropdown.value = null
  fetchMovements(1)
}

const debouncedMovementSearch = () => {
  clearTimeout(movementSearchTimer)
  movementSearchTimer = setTimeout(() => fetchMovements(1), 400)
}

async function fetchMovements(page = 1) {
  try {
    const params = new URLSearchParams()
    if (movementFilter.value.warehouse_id) params.set('warehouse_id', movementFilter.value.warehouse_id)
    if (movementFilter.value.type) params.set('type', movementFilter.value.type)
    if (movementFilter.value.search) params.set('search', movementFilter.value.search)
    params.set('page', String(page))

    const res = await $api('/inventory/movements?' + params.toString())
    movements.value = res.data || []
    movementPage.value = res.current_page || 1
    movementMeta.value = {
      current_page: res.current_page || 1,
      last_page: res.last_page || 1,
      total: res.total || 0,
    }
  } catch (e: any) {
    notify(e?.data?.message || 'Kartu stok gagal dimuat.', true)
  }
}

// ─── Transfer ──────────────────────────────────────────────────────────────
const transfers = ref<any[]>([])
const transferPage = ref(1)
const transferMeta = ref({ current_page: 1, last_page: 1, total: 0 })

async function fetchTransfers(page = 1) {
  try {
    const res = await $api('/inventory/transfers?page=' + page)
    transfers.value = res.data || []
    transferPage.value = res.current_page || 1
    transferMeta.value = {
      current_page: res.current_page || 1,
      last_page: res.last_page || 1,
      total: res.total || 0,
    }
  } catch (e: any) {
    notify(e?.data?.message || 'Data transfer gagal dimuat.', true)
  }
}

function transferStatusLabel(t: any) {
  if (t.status === 'REQUESTED' && !t.approved_at) return 'Menunggu Approval'
  if (t.status === 'REQUESTED' && t.approved_at) return 'Disetujui'
  if (t.status === 'IN_TRANSIT') return 'Dikirim'
  if (t.status === 'RECEIVED') return t.receiving_status === 'PARTIAL' ? 'Diterima Sebagian' : 'Diterima'
  if (t.status === 'REJECTED') return 'Ditolak'
  return t.status
}

function transferBadgeClass(t: any) {
  if (t.status === 'REQUESTED' && !t.approved_at) return 'bg-amber-100 text-amber-700'
  if (t.status === 'REQUESTED') return 'bg-blue-100 text-blue-700'
  if (t.status === 'IN_TRANSIT') return 'bg-indigo-100 text-indigo-700'
  if (t.status === 'RECEIVED') return t.receiving_status === 'PARTIAL' ? 'bg-orange-100 text-orange-700' : 'bg-green-100 text-green-700'
  if (t.status === 'REJECTED') return 'bg-rose-100 text-rose-700'
  return 'bg-slate-100 text-slate-600'
}

async function approveTransfer(t: any) {
  if (!confirm('Setujui transfer ' + t.transfer_number + '?')) return
  try {
    await $api('/inventory/transfers/' + t.id + '/approve', { method: 'POST' })
    notify('Transfer stok disetujui.')
    fetchTransfers(transferPage.value)
  } catch (e: any) {
    notify(e?.data?.message || 'Transfer gagal disetujui.', true)
  }
}

async function rejectTransfer(t: any) {
  const reason = prompt('Alasan menolak transfer ' + t.transfer_number + ':')
  if (!reason) return
  try {
    await $api('/inventory/transfers/' + t.id + '/reject', { method: 'POST', body: { reason } })
    notify('Transfer stok ditolak.')
    fetchTransfers(transferPage.value)
  } catch (e: any) {
    notify(e?.data?.message || 'Transfer gagal ditolak.', true)
  }
}

async function sendTransfer(t: any) {
  if (!confirm('Kirim barang untuk transfer ' + t.transfer_number + '? Stok gudang asal akan berkurang.')) return
  try {
    await $api('/inventory/transfers/' + t.id + '/send', { method: 'POST' })
    notify('Pengiriman transfer berhasil dicatat.')
    fetchTransfers(transferPage.value)
    fetchStocks(1)
    fetchMovements(1)
  } catch (e: any) {
    notify(e?.data?.message || 'Transfer gagal dikirim.', true)
  }
}

const showReceive = ref(false)
const receiveTarget = ref<any>(null)
const receiveItems = ref<any[]>([])
const receiveNotes = ref('')

async function openReceive(t: any) {
  try {
    const res = await $api('/inventory/transfers/' + t.id)
    const transfer = res.data
    receiveTarget.value = transfer
    receiveNotes.value = ''
    receiveItems.value = (transfer.items || []).map((item: any) => ({
      id: item.id,
      product: item.product,
      variant: item.variant,
      quantity_shipped: Number(item.quantity_shipped),
      quantity_received: Number(item.quantity_shipped),
      reason: '',
    }))
    showReceive.value = true
  } catch (e: any) {
    notify(e?.data?.message || 'Detail transfer gagal dimuat.', true)
  }
}

async function submitReceive() {
  saving.value = true
  try {
    await $api('/inventory/transfers/' + receiveTarget.value.id + '/receive', {
      method: 'POST',
      body: {
        items: receiveItems.value.map((item) => ({
          id: item.id,
          quantity_received: Number(item.quantity_received),
          reason: item.reason || null,
        })),
        notes: receiveNotes.value || null,
      },
    })
    showReceive.value = false
    notify('Penerimaan transfer berhasil dicatat.')
    fetchTransfers(transferPage.value)
    fetchStocks(1)
    fetchMovements(1)
  } catch (e: any) {
    notify(e?.data?.message || 'Penerimaan transfer gagal disimpan.', true)
  } finally {
    saving.value = false
  }
}

// ─── Opname ────────────────────────────────────────────────────────────────
const opnames = ref<any[]>([])
const opnamePage = ref(1)
const opnameMeta = ref({ current_page: 1, last_page: 1, total: 0 })

async function fetchOpnames(page = 1) {
  try {
    const res = await $api('/inventory/opnames?page=' + page)
    opnames.value = res.data || []
    opnamePage.value = res.current_page || 1
    opnameMeta.value = {
      current_page: res.current_page || 1,
      last_page: res.last_page || 1,
      total: res.total || 0,
    }
  } catch (e: any) {
    notify(e?.data?.message || 'Data opname gagal dimuat.', true)
  }
}

function opnameStatusLabel(status: string) {
  if (status === 'DRAFT') return 'Draft'
  if (status === 'IN_PROGRESS') return 'Menghitung'
  if (status === 'PENDING_APPROVAL') return 'Menunggu Approval'
  if (status === 'APPROVED') return 'Selesai'
  if (status === 'REJECTED') return 'Ditolak'
  return status
}

function opnameBadgeClass(status: string) {
  if (status === 'DRAFT') return 'bg-slate-100 text-slate-600'
  if (status === 'IN_PROGRESS') return 'bg-blue-100 text-blue-700'
  if (status === 'PENDING_APPROVAL') return 'bg-amber-100 text-amber-700'
  if (status === 'APPROVED') return 'bg-green-100 text-green-700'
  if (status === 'REJECTED') return 'bg-rose-100 text-rose-700'
  return 'bg-slate-100 text-slate-600'
}

const showOpname = ref(false)
const opnameForm = ref({
  warehouse_id: '',
  scheduled_date: new Date().toISOString().substring(0, 10),
  type: 'FULL',
  product_ids: [] as number[],
})

function openOpname() {
  opnameForm.value = {
    warehouse_id: '',
    scheduled_date: new Date().toISOString().substring(0, 10),
    type: 'FULL',
    product_ids: [],
  }
  showOpname.value = true
}

async function submitOpname() {
  saving.value = true
  try {
    const res = await $api('/inventory/opnames', {
      method: 'POST',
      body: {
        warehouse_id: Number(opnameForm.value.warehouse_id),
        category_id: opnameForm.value.type === 'FULL' && opnameForm.value.category_id
          ? Number(opnameForm.value.category_id)
          : null,
        scheduled_date: opnameForm.value.scheduled_date,
        type: opnameForm.value.type,
        product_ids: opnameForm.value.type === 'CYCLE' ? opnameForm.value.product_ids : [],
      },
    })
    showOpname.value = false
    notify('Stock opname berhasil dibuat.')
    fetchOpnames(1)
    if (res?.data?.id) {
      navigateTo('/admin/inventory/opname/' + res.data.id)
    }
  } catch (e: any) {
    notify(e?.data?.message || 'Stock opname gagal dibuat.', true)
  } finally {
    saving.value = false
  }
}

async function approveOpname(o: any) {
  if (!confirm('Setujui opname ' + o.opname_number + '? Selisih akan diposting ke stok.')) return
  try {
    await $api('/inventory/opnames/' + o.id + '/approve', { method: 'POST' })
    notify('Hasil stock opname berhasil diposting.')
    fetchOpnames(opnamePage.value)
    fetchStocks(1)
    fetchMovements(1)
  } catch (e: any) {
    notify(e?.data?.message || 'Opname gagal disetujui.', true)
  }
}

async function rejectOpname(o: any) {
  const reason = prompt('Alasan menolak opname ' + o.opname_number + ':')
  if (!reason) return
  try {
    await $api('/inventory/opnames/' + o.id + '/reject', { method: 'POST', body: { reason } })
    notify('Stock opname ditolak.')
    fetchOpnames(opnamePage.value)
  } catch (e: any) {
    notify(e?.data?.message || 'Opname gagal ditolak.', true)
  }
}

// ─── Penyesuaian Stok ──────────────────────────────────────────────────────
const showAdjust = ref(false)
const adjustForm = ref({ warehouse_id: '', product_id: '', quantity_change: '', notes: '' })

function openAdjust() {
  adjustForm.value = { warehouse_id: '', product_id: '', quantity_change: '', notes: '' }
  showAdjust.value = true
}

async function submitAdjust() {
  saving.value = true
  try {
    await $api('/inventory/adjustments', {
      method: 'POST',
      body: {
        warehouse_id: Number(adjustForm.value.warehouse_id),
        product_id: Number(adjustForm.value.product_id),
        quantity_change: Number(adjustForm.value.quantity_change),
        notes: adjustForm.value.notes,
      },
    })
    showAdjust.value = false
    notify('Penyesuaian stok berhasil dicatat.')
    fetchStocks(1)
    fetchMovements(1)
  } catch (e: any) {
    notify(e?.data?.message || 'Penyesuaian stok gagal disimpan.', true)
  } finally {
    saving.value = false
  }
}

// ─── Helpers ───────────────────────────────────────────────────────────────
const movementTypeClass = (type: string) => ({
  SALE: 'bg-red-100 text-red-700',
  RETURN: 'bg-green-100 text-green-700',
  PURCHASE: 'bg-blue-100 text-blue-700',
  TRANSFER_IN: 'bg-cyan-100 text-cyan-700',
  TRANSFER_OUT: 'bg-orange-100 text-orange-700',
  ADJUSTMENT: 'bg-purple-100 text-purple-700',
  OPNAME: 'bg-amber-100 text-amber-700',
  WASTE: 'bg-slate-100 text-slate-700',
}[type] ?? 'bg-slate-100 text-slate-600')

const formatDateTime = (d: string) => new Date(d).toLocaleString('id-ID', { dateStyle: 'short', timeStyle: 'short' })
const formatDate = (d: string) => new Date(d).toLocaleDateString('id-ID', { dateStyle: 'medium' })

// ─── Lifecycle ─────────────────────────────────────────────────────────────
watch(activeTab, (tab) => {
  closeToolbarPanels()
  stockSearchOpen.value = false
  movementSearchOpen.value = false
  if (tab === 'stocks') fetchStocks(stockPage.value)
  if (tab === 'movements') fetchMovements(movementPage.value)
  if (tab === 'transfers') fetchTransfers(transferPage.value)
  if (tab === 'opnames') fetchOpnames(opnamePage.value)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', closeToolbarPanels)
})

onMounted(async () => {
  document.addEventListener('click', closeToolbarPanels)
  try {
    const [wRes, pRes, cRes] = await Promise.all([
      $api('/warehouses'),
      $api('/products?per_page=200'),
      $api('/categories').catch(() => ({ data: [] })),
    ])
    warehouses.value = wRes.data ?? []
    products.value = pRes.data ?? []
    categories.value = cRes.data ?? []
  } catch {
    notify('Master gudang/produk gagal dimuat.', true)
  }

  if (activeTab.value === 'stocks') fetchStocks(1)
  if (activeTab.value === 'movements') fetchMovements(1)
  if (activeTab.value === 'transfers') fetchTransfers(1)
  if (activeTab.value === 'opnames') fetchOpnames(1)
})
</script>
