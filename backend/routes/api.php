<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\ConfigDistributionController;
use App\Http\Controllers\Api\ConfigurationTemplateController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\FnbController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\KdsController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\OutletController;
use App\Http\Controllers\Api\OutletGroupController;
use App\Http\Controllers\Api\OverrideController;
use App\Http\Controllers\Api\OverridePolicyController;
use App\Http\Controllers\Api\PaymentMethodController;
use App\Http\Controllers\Api\PosController;
use App\Http\Controllers\Api\PurchasingController;
use App\Http\Controllers\Api\RecipeController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RetailController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\Platform\OrganizationController as PlatformOrganizationController;
use App\Http\Middleware\CheckActiveOutlet;
use App\Http\Middleware\CheckUserPermission;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsurePlatformAdmin;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - V1 (Fase 0: Fondasi, Organisasi, Akses & Device)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // --- Public Authentication & Device Activation ---
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login']);
        Route::post('/pos-login', [AuthController::class, 'posLogin']);
    });

    Route::prefix('devices')->group(function () {
        Route::post('/activate', [DeviceController::class, 'activateDevice']);
        Route::post('/heartbeat', [DeviceController::class, 'heartbeat']);
    });

        // --- Protected Routes (Requires Sanctum Token + Active Account) ---
        // CheckActiveOutlet dipasang global di grup ini: setiap X-Outlet-Id /
        // outlet_id yang dikirim klien wajib divalidasi ke user_outlet_scopes
        // agar seluruh endpoint yang memakai current_outlet_id otomatis aman (BRU-12).
        Route::middleware(['auth:sanctum', EnsureAccountActive::class, CheckActiveOutlet::class])->group(function () {

        // Auth Management
        Route::prefix('auth')->group(function () {
            Route::get('/me', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::post('/switch-outlet', [AuthController::class, 'switchOutlet']);
            Route::post('/verify-supervisor', [AuthController::class, 'verifySupervisor']);
            Route::post('/verify-pin', [AuthController::class, 'verifyPin']);
        });

        // Organization & Brands
        Route::prefix('organization')->group(function () {
            Route::get('/', [OrganizationController::class, 'show'])->middleware(CheckUserPermission::class . ':org:view');
            Route::put('/', [OrganizationController::class, 'update'])->middleware(CheckUserPermission::class . ':org:manage');
            // Create organisasi baru = onboarding tenant — khusus PLATFORM_ADMIN.
            // SUPERADMIN_HQ hanya mengelola organisasinya sendiri.
            Route::post('/', [OrganizationController::class, 'store'])->middleware(EnsurePlatformAdmin::class);
        });

        Route::get('/brands', [OrganizationController::class, 'getBrands'])->middleware(CheckUserPermission::class . ':org:view');
        Route::post('/brands', [OrganizationController::class, 'storeBrand'])->middleware(CheckUserPermission::class . ':org:manage');
        Route::put('/brands/{id}', [OrganizationController::class, 'updateBrand'])->middleware(CheckUserPermission::class . ':org:manage');
        Route::delete('/brands/{id}', [OrganizationController::class, 'destroyBrand'])->middleware(CheckUserPermission::class . ':org:manage');

        Route::get('/regions', [OrganizationController::class, 'getRegions'])->middleware(CheckUserPermission::class . ':org:view');
        Route::post('/regions', [OrganizationController::class, 'storeRegion'])->middleware(CheckUserPermission::class . ':org:manage');
        Route::put('/regions/{id}', [OrganizationController::class, 'updateRegion'])->middleware(CheckUserPermission::class . ':org:manage');
        Route::delete('/regions/{id}', [OrganizationController::class, 'destroyRegion'])->middleware(CheckUserPermission::class . ':org:manage');

        // Daftar gudang dipakai halaman inventori & purchasing untuk dropdown
        Route::get('/warehouses', [OrganizationController::class, 'getWarehouses'])
            ->middleware(CheckUserPermission::class . ':warehouse:view,inventory:view,purchasing:view');
        Route::post('/warehouses', [OrganizationController::class, 'storeWarehouse'])->middleware(CheckUserPermission::class . ':warehouse:manage');
        Route::put('/warehouses/{id}', [OrganizationController::class, 'updateWarehouse'])->middleware(CheckUserPermission::class . ':warehouse:manage');
        Route::delete('/warehouses/{id}', [OrganizationController::class, 'destroyWarehouse'])->middleware(CheckUserPermission::class . ':warehouse:manage');

        // Outlets (read butuh outlet:view, tulis butuh outlet:manage)
        Route::get('/outlets', [OutletController::class, 'index'])->middleware(CheckUserPermission::class . ':outlet:view');
        Route::post('/outlets', [OutletController::class, 'store'])->middleware(CheckUserPermission::class . ':outlet:manage');
        Route::get('/outlets/{id}', [OutletController::class, 'show'])->middleware(CheckUserPermission::class . ':outlet:view');
        Route::put('/outlets/{id}', [OutletController::class, 'update'])->middleware(CheckUserPermission::class . ':outlet:manage');
        Route::put('/outlets/{id}/settings', [OutletController::class, 'updateSettings'])->middleware(CheckUserPermission::class . ':outlet:manage');

        // Outlet Registers & Devices
        Route::get('/outlets/{outlet_id}/registers', [DeviceController::class, 'getRegisters'])
            ->middleware([CheckActiveOutlet::class, CheckUserPermission::class . ':device:view']);
        Route::post('/outlets/{outlet_id}/registers', [DeviceController::class, 'storeRegister'])->middleware([CheckActiveOutlet::class, CheckUserPermission::class . ':device:manage']);
        Route::get('/outlets/{outlet_id}/devices', [DeviceController::class, 'getDevices'])
            ->middleware([CheckActiveOutlet::class, CheckUserPermission::class . ':device:view']);
        Route::post('/outlets/{outlet_id}/devices/pairing-code', [DeviceController::class, 'generatePairingCode'])->middleware([CheckActiveOutlet::class, CheckUserPermission::class . ':device:pair']);
        Route::put('/devices/{id}/peripherals', [DeviceController::class, 'updatePeripherals'])->middleware(CheckUserPermission::class . ':device:manage');

        // Roles & Permissions (RBAC)
        Route::get('/permissions', [RoleController::class, 'permissions'])->middleware(CheckUserPermission::class . ':role:view');
        Route::get('/roles', [RoleController::class, 'index'])->middleware(CheckUserPermission::class . ':role:view');
        Route::post('/roles', [RoleController::class, 'store'])->middleware(CheckUserPermission::class . ':role:manage');
        Route::put('/roles/{id}', [RoleController::class, 'update'])->middleware(CheckUserPermission::class . ':role:manage');

        // Users Management (read untuk dropdown & manajemen staf; write hanya untuk user:update/create/delete)
        Route::get('/users', [UserController::class, 'index'])->middleware(CheckUserPermission::class . ':user:view');
        Route::get('/users/{id}', [UserController::class, 'show'])->middleware(CheckUserPermission::class . ':user:view');
        Route::post('/users', [UserController::class, 'store'])->middleware(CheckUserPermission::class . ':user:create');
        Route::put('/users/{id}', [UserController::class, 'update'])->middleware(CheckUserPermission::class . ':user:update');
        Route::patch('/users/{id}/status', [UserController::class, 'changeStatus'])->middleware(CheckUserPermission::class . ':user:update');

        // ─── FASE 1: Catalog ──────────────────────────────────────────────────
        Route::prefix('categories')->group(function () {
            Route::get('/', [CatalogController::class, 'indexCategories'])->middleware(CheckUserPermission::class . ':product:view');
            Route::post('/', [CatalogController::class, 'storeCategory'])->middleware(CheckUserPermission::class . ':category:manage');
            Route::put('/{id}', [CatalogController::class, 'updateCategory'])->middleware(CheckUserPermission::class . ':category:manage');
            Route::delete('/{id}', [CatalogController::class, 'destroyCategory'])->middleware(CheckUserPermission::class . ':category:manage');
        });

        Route::prefix('products')->group(function () {
            Route::get('/export', [CatalogController::class, 'exportProducts'])->middleware(CheckUserPermission::class . ':product:view');
            Route::post('/import', [CatalogController::class, 'importProducts'])->middleware(CheckUserPermission::class . ':product:create');
            Route::get('/', [CatalogController::class, 'indexProducts'])->middleware(CheckUserPermission::class . ':product:view');
            Route::post('/', [CatalogController::class, 'storeProduct'])->middleware(CheckUserPermission::class . ':product:create');
            Route::post('/upload-image', [CatalogController::class, 'uploadProductImage'])->middleware(CheckUserPermission::class . ':product:create');
            Route::get('/{id}', [CatalogController::class, 'showProduct'])->middleware(CheckUserPermission::class . ':product:view');
            Route::put('/{id}', [CatalogController::class, 'updateProduct'])->middleware(CheckUserPermission::class . ':product:update');
            Route::delete('/{id}', [CatalogController::class, 'destroyProduct'])->middleware(CheckUserPermission::class . ':product:delete');
        });

        Route::prefix('modifier-groups')->group(function () {
            Route::get('/', [CatalogController::class, 'indexModifierGroups'])->middleware(CheckUserPermission::class . ':product:view');
            Route::post('/', [CatalogController::class, 'storeModifierGroup'])->middleware(CheckUserPermission::class . ':category:manage');
            Route::put('/{id}', [CatalogController::class, 'updateModifierGroup'])->middleware(CheckUserPermission::class . ':category:manage');
            Route::delete('/{id}', [CatalogController::class, 'destroyModifierGroup'])->middleware(CheckUserPermission::class . ':category:manage');
        });

        Route::patch('/outlets/{outlet_id}/products/{product_id}/availability', [CatalogController::class, 'toggleProductAvailability'])->middleware(CheckUserPermission::class . ':product:update');

        // Harga per outlet (FRD-04)
        Route::get('/products/{id}/outlet-prices', [CatalogController::class, 'outletProductPrices'])->middleware(CheckUserPermission::class . ':price:manage');
        Route::put('/outlets/{outlet_id}/products/{product_id}/price', [CatalogController::class, 'setOutletProductPrice'])->middleware([CheckActiveOutlet::class, CheckUserPermission::class . ':price:manage']);

        // ─── FASE 1: Customers ────────────────────────────────────────────────
        Route::get('/customers', [CustomerController::class, 'index'])->middleware(CheckUserPermission::class . ':customer:view');
        Route::get('/customers/search', [CustomerController::class, 'search'])->middleware(CheckUserPermission::class . ':customer:view');
        Route::get('/customers/{id}/orders', [CustomerController::class, 'orders'])->middleware(CheckUserPermission::class . ':customer:view');
        Route::get('/customers/{id}', [CustomerController::class, 'show'])->middleware(CheckUserPermission::class . ':customer:view');
        Route::post('/customers', [CustomerController::class, 'store'])->middleware(CheckUserPermission::class . ':customer:create');
        Route::put('/customers/{id}', [CustomerController::class, 'update'])->middleware(CheckUserPermission::class . ':customer:update');
        Route::delete('/customers/{id}', [CustomerController::class, 'destroy'])->middleware(CheckUserPermission::class . ':customer:delete');

        // ─── FASE 1: Inventory ────────────────────────────────────────────────
        Route::prefix('inventory')->group(function () {
            Route::get('/stocks', [InventoryController::class, 'stocks'])->middleware(CheckUserPermission::class . ':inventory:view');
            Route::get('/movements', [InventoryController::class, 'movements'])->middleware(CheckUserPermission::class . ':inventory:view');
            Route::post('/adjustments', [InventoryController::class, 'storeAdjustment'])->middleware(CheckUserPermission::class . ':inventory:adjust');

            Route::prefix('transfers')->group(function () {
                Route::get('/', [InventoryController::class, 'indexTransfers'])->middleware(CheckUserPermission::class . ':inventory:view');
                Route::post('/', [InventoryController::class, 'storeTransfer'])->middleware(CheckUserPermission::class . ':inventory:transfer');
                Route::get('/{id}', [InventoryController::class, 'showTransfer'])->middleware(CheckUserPermission::class . ':inventory:view');
                Route::post('/{id}/approve', [InventoryController::class, 'approveTransfer'])->middleware(CheckUserPermission::class . ':inventory:transfer');
                Route::post('/{id}/reject', [InventoryController::class, 'rejectTransfer'])->middleware(CheckUserPermission::class . ':inventory:transfer');
                Route::post('/{id}/send', [InventoryController::class, 'sendTransfer'])->middleware(CheckUserPermission::class . ':inventory:transfer');
                Route::post('/{id}/receive', [InventoryController::class, 'receiveTransfer'])->middleware(CheckUserPermission::class . ':inventory:transfer');
            });

            Route::prefix('opnames')->group(function () {
                Route::get('/', [InventoryController::class, 'indexOpnames'])->middleware(CheckUserPermission::class . ':inventory:view');
                Route::post('/', [InventoryController::class, 'storeOpname'])->middleware(CheckUserPermission::class . ':inventory:opname');
                Route::get('/{id}', [InventoryController::class, 'showOpname'])->middleware(CheckUserPermission::class . ':inventory:view');
                Route::put('/{id}/items', [InventoryController::class, 'updateOpnameItems'])->middleware(CheckUserPermission::class . ':inventory:opname');
                Route::post('/{id}/approve', [InventoryController::class, 'approveOpname'])->middleware(CheckUserPermission::class . ':inventory:opname');
                Route::post('/{id}/reject', [InventoryController::class, 'rejectOpname'])->middleware(CheckUserPermission::class . ':inventory:opname');
            });
        });

        // ─── FASE 1: POS ──────────────────────────────────────────────────────
        Route::prefix('pos')->group(function () {
            // POS Catalog (optimized)
            Route::get('/catalog', [CatalogController::class, 'posCatalog'])->middleware(CheckUserPermission::class . ':pos:access');

            // Register outlet aktif (dipakai terminal POS; cukup pos:access)
            Route::get('/registers', [PosController::class, 'registers'])->middleware(CheckUserPermission::class . ':pos:access');

            // Shifts
            Route::get('/shifts/current', [PosController::class, 'currentShift'])->middleware(CheckUserPermission::class . ':pos:access');
            Route::post('/shifts/open', [PosController::class, 'openShift'])->middleware(CheckUserPermission::class . ':shift:open');
            Route::post('/shifts/cash-transaction', [PosController::class, 'cashTransaction'])->middleware(CheckUserPermission::class . ':shift:cash_in_out');
            Route::post('/shifts/close', [PosController::class, 'closeShift'])->middleware(CheckUserPermission::class . ':shift:close');
            Route::get('/shifts/{id}/summary', [PosController::class, 'shiftSummary'])->middleware(CheckUserPermission::class . ':shift:view_summary');

            // Orders
            Route::post('/orders', [PosController::class, 'createOrder'])->middleware(CheckUserPermission::class . ':pos:create_order');
            // Second round dine-in: tambah item ke bill meja yang masih OPEN.
            Route::post('/orders/{id}/items', [PosController::class, 'appendOrderItems'])->middleware(CheckUserPermission::class . ':pos:create_order');
            Route::get('/orders/active', [PosController::class, 'activeOrders'])->middleware(CheckUserPermission::class . ':pos:access');
            Route::post('/orders/hold', [PosController::class, 'holdOrder'])->middleware(CheckUserPermission::class . ':pos:hold_order');
            Route::get('/orders/held', [PosController::class, 'heldOrders'])->middleware(CheckUserPermission::class . ':pos:access');
            Route::post('/orders/held/{id}/resume', [PosController::class, 'resumeHeldOrder'])->middleware(CheckUserPermission::class . ':pos:hold_order');
            Route::post('/orders/{id}/split', [PosController::class, 'splitOrder'])->middleware(CheckUserPermission::class . ':pos:split_bill');
            Route::post('/orders/{id}/void', [PosController::class, 'voidOrder']); // Permission: lihat PosController@voidOrder (cashier butuh supervisor, supervisor perlu pos:void_order)
            Route::post('/orders/{orderId}/items/{itemId}/void', [PosController::class, 'voidItem']); // Void item tunggal; otorisasi divalidasi di controller
            Route::get('/orders/{id}/receipt', [PosController::class, 'receiptData'])->middleware(CheckUserPermission::class . ':pos:access');

            // Payments
            Route::get('/payment-methods', [PosController::class, 'paymentMethods'])->middleware(CheckUserPermission::class . ':pos:access');
            Route::post('/orders/{id}/payments', [PosController::class, 'processPayment'])->middleware(CheckUserPermission::class . ':payment:process');

            // Refund pembayaran (FRD-07; otorisasi supervisor divalidasi di controller)
            Route::post('/payments/{paymentId}/refund', [PosController::class, 'refundPayment'])
                ->middleware(CheckUserPermission::class . ':payment:process');

            // Riwayat order COMPLETED untuk pencarian struk (retur/refund di kasir)
            Route::get('/orders/history', [PosController::class, 'orderHistory'])->middleware(CheckUserPermission::class . ':pos:access');

            // Approvals
            Route::post('/approvals/authorize-in-place', [PosController::class, 'authorizeInPlace']);

            // Offline Sync
            Route::post('/sync/batch-orders', [PosController::class, 'batchSync'])->middleware(CheckUserPermission::class . ':pos:access');
        });

        // Kelola metode pembayaran organisasi (PRD-07, superadmin/finance).
        // Sengaja di luar prefix pos: ini konfigurasi level organisasi, bukan fungsi terminal kasir.
        Route::prefix('payment-methods/manage')->middleware(CheckUserPermission::class . ':payment-method:manage')->group(function () {
            Route::get('/', [PaymentMethodController::class, 'index']);
            Route::post('/', [PaymentMethodController::class, 'store']);
            Route::put('/{id}', [PaymentMethodController::class, 'update']);
            Route::delete('/{id}', [PaymentMethodController::class, 'destroy']);
        });

        // ─── FASE 2: F&B Operations (FRD-13) ─────────────────────────────────
        Route::prefix('fnb')->group(function () {
            // Areas & Tables management
            Route::get('/areas', [FnbController::class, 'indexAreas'])->middleware(CheckUserPermission::class . ':fnb:view_tables');
            Route::post('/areas', [FnbController::class, 'storeArea'])->middleware(CheckUserPermission::class . ':fnb:manage_tables');
            Route::put('/areas/{id}', [FnbController::class, 'updateArea'])->middleware(CheckUserPermission::class . ':fnb:manage_tables');
            Route::delete('/areas/{id}', [FnbController::class, 'destroyArea'])->middleware(CheckUserPermission::class . ':fnb:manage_tables');

            Route::get('/tables', [FnbController::class, 'indexTables'])->middleware(CheckUserPermission::class . ':fnb:view_tables');
            Route::post('/tables', [FnbController::class, 'storeTable'])->middleware(CheckUserPermission::class . ':fnb:manage_tables');
            Route::get('/tables/status', [FnbController::class, 'tablesStatus'])->middleware(CheckUserPermission::class . ':fnb:view_tables');
            Route::post('/tables/move', [FnbController::class, 'moveTable'])->middleware(CheckUserPermission::class . ':fnb:view_tables');
            Route::post('/tables/merge', [FnbController::class, 'mergeTables'])->middleware(CheckUserPermission::class . ':fnb:view_tables');
            Route::get('/tables/{id}', [FnbController::class, 'showTable'])->middleware(CheckUserPermission::class . ':fnb:view_tables');
            Route::put('/tables/{id}', [FnbController::class, 'updateTable'])->middleware(CheckUserPermission::class . ':fnb:manage_tables');
            Route::patch('/tables/{id}/status', [FnbController::class, 'updateTableStatus'])->middleware(CheckUserPermission::class . ':fnb:view_tables');
            Route::delete('/tables/{id}', [FnbController::class, 'destroyTable'])->middleware(CheckUserPermission::class . ':fnb:manage_tables');

            // Recipes (BOM)
            Route::get('/recipes', [RecipeController::class, 'index'])->middleware(CheckUserPermission::class . ':fnb:manage_recipes');
            Route::post('/recipes', [RecipeController::class, 'store'])->middleware(CheckUserPermission::class . ':fnb:manage_recipes');
            Route::get('/recipes/{id}', [RecipeController::class, 'show'])->middleware(CheckUserPermission::class . ':fnb:manage_recipes');
            Route::put('/recipes/{id}', [RecipeController::class, 'update'])->middleware(CheckUserPermission::class . ':fnb:manage_recipes');
            Route::delete('/recipes/{id}', [RecipeController::class, 'destroy'])->middleware(CheckUserPermission::class . ':fnb:manage_recipes');
        });

        // ─── FASE 2: Purchasing & Supplier (FRD-14) ──────────────────────────
        Route::prefix('purchasing')->group(function () {
            Route::get('/suppliers', [PurchasingController::class, 'indexSuppliers'])->middleware(CheckUserPermission::class . ':purchasing:view');
            Route::post('/suppliers', [PurchasingController::class, 'storeSupplier'])->middleware(CheckUserPermission::class . ':purchasing:manage');
            Route::put('/suppliers/{id}', [PurchasingController::class, 'updateSupplier'])->middleware(CheckUserPermission::class . ':purchasing:manage');
            Route::delete('/suppliers/{id}', [PurchasingController::class, 'destroySupplier'])->middleware(CheckUserPermission::class . ':purchasing:manage');

            Route::get('/orders', [PurchasingController::class, 'indexOrders'])->middleware(CheckUserPermission::class . ':purchasing:view');
            Route::post('/orders', [PurchasingController::class, 'storeOrder'])->middleware(CheckUserPermission::class . ':purchasing:manage');
            Route::get('/orders/{id}', [PurchasingController::class, 'showOrder'])->middleware(CheckUserPermission::class . ':purchasing:view');
            Route::post('/orders/{id}/submit', [PurchasingController::class, 'submitOrder'])->middleware(CheckUserPermission::class . ':purchasing:manage');
            Route::post('/orders/{id}/approve', [PurchasingController::class, 'approveOrder'])->middleware(CheckUserPermission::class . ':purchasing:approve');
            Route::post('/orders/{id}/cancel', [PurchasingController::class, 'cancelOrder'])->middleware(CheckUserPermission::class . ':purchasing:manage');
            Route::post('/orders/{id}/goods-receipt', [PurchasingController::class, 'storeGoodsReceipt'])->middleware(CheckUserPermission::class . ':purchasing:receive');

            // Surat jalan sebagai dasar retur (FR-PUR-06) + sisa qty yang boleh diretur.
            Route::get('/goods-receipts', [PurchasingController::class, 'indexGoodsReceipts'])->middleware(CheckUserPermission::class . ':purchasing:view');
            Route::get('/goods-receipts/{id}/returnable', [PurchasingController::class, 'returnableLines'])->middleware(CheckUserPermission::class . ':purchasing:view');

            Route::get('/returns', [PurchasingController::class, 'indexReturns'])->middleware(CheckUserPermission::class . ':purchasing:view');
            Route::post('/returns', [PurchasingController::class, 'storeReturn'])->middleware(CheckUserPermission::class . ':purchasing:manage');
            // Status retur boleh diubah pengelola (SHIPPED di bawah ambang) maupun
            // approver (SHIPPED untuk retur bernilai besar — FR-PUR-09).
            Route::patch('/returns/{id}/status', [PurchasingController::class, 'updateReturnStatus'])->middleware(CheckUserPermission::class . ':purchasing:manage,purchasing:approve');
        });

        // ─── FASE 2: Retail Operations (FRD-21) ──────────────────────────────
        Route::prefix('retail')->group(function () {
            // Kasir: lookup struk & retur pelanggan (otorisasi supervisor divalidasi di service)
            Route::get('/orders/lookup-receipt', [RetailController::class, 'lookupReceipt'])->middleware(CheckUserPermission::class . ':retail:return');
            Route::post('/returns', [RetailController::class, 'storeReturn'])->middleware(CheckUserPermission::class . ':retail:return');
            Route::get('/returns', [RetailController::class, 'indexReturns'])->middleware(CheckUserPermission::class . ':retail:view');

            // Kasir: cek stok barang di cabang lain
            Route::get('/products/{id}/multi-outlet-stock', [RetailController::class, 'multiOutletStock'])->middleware(CheckUserPermission::class . ':retail:view');

            // Backoffice: batch & kadaluarsa
            Route::get('/batches', [RetailController::class, 'indexBatches'])->middleware(CheckUserPermission::class . ':retail:view');

            // Serial number
            Route::post('/serials/verify', [RetailController::class, 'verifySerial'])->middleware(CheckUserPermission::class . ':retail:view');
            Route::post('/serials', [RetailController::class, 'storeSerials'])->middleware(CheckUserPermission::class . ':retail:manage');
        });

        // ─── PRD-02 BR-HQ-04: Outlet Configuration Template ──────────────────
        Route::prefix('config-templates')->group(function () {
            Route::get('/', [ConfigurationTemplateController::class, 'index'])->middleware(CheckUserPermission::class . ':template:view');
            Route::post('/', [ConfigurationTemplateController::class, 'store'])->middleware(CheckUserPermission::class . ':template:manage');
            Route::get('/{id}', [ConfigurationTemplateController::class, 'show'])->middleware(CheckUserPermission::class . ':template:view');
            Route::put('/{id}', [ConfigurationTemplateController::class, 'update'])->middleware(CheckUserPermission::class . ':template:manage');
            Route::delete('/{id}', [ConfigurationTemplateController::class, 'destroy'])->middleware(CheckUserPermission::class . ':template:manage');
        });

        // ─── PRD-02 BR-HQ-05: Outlet Group (target distribusi) ───────────────
        Route::prefix('outlet-groups')->group(function () {
            Route::get('/', [OutletGroupController::class, 'index'])->middleware(CheckUserPermission::class . ':distribution:view');
            Route::post('/', [OutletGroupController::class, 'store'])->middleware(CheckUserPermission::class . ':distribution:manage');
            Route::get('/{id}', [OutletGroupController::class, 'show'])->middleware(CheckUserPermission::class . ':distribution:view');
            Route::put('/{id}', [OutletGroupController::class, 'update'])->middleware(CheckUserPermission::class . ':distribution:manage');
            Route::delete('/{id}', [OutletGroupController::class, 'destroy'])->middleware(CheckUserPermission::class . ':distribution:manage');
        });

        // ─── PRD-02 BR-HQ-06: Distribusi Konfigurasi Pusat ───────────────────
        Route::prefix('distributions')->group(function () {
            Route::get('/', [ConfigDistributionController::class, 'index'])->middleware(CheckUserPermission::class . ':distribution:view');
            Route::post('/', [ConfigDistributionController::class, 'store'])->middleware(CheckUserPermission::class . ':distribution:manage');
            Route::get('/{id}', [ConfigDistributionController::class, 'show'])->middleware(CheckUserPermission::class . ':distribution:view');
        });

        // ─── PRD-02 BR-HQ-07/08/09: Override Governance ─────────────────────
        Route::prefix('override-policies')->group(function () {
            Route::get('/', [OverridePolicyController::class, 'index'])->middleware(CheckUserPermission::class . ':override:view');
            Route::put('/', [OverridePolicyController::class, 'upsert'])->middleware(CheckUserPermission::class . ':override:manage');
        });

        Route::prefix('overrides')->group(function () {
            Route::get('/active', [OverrideController::class, 'activeOverrides'])->middleware(CheckUserPermission::class . ':override:view');
            Route::post('/{id}/revert', [OverrideController::class, 'revert'])->middleware(CheckUserPermission::class . ':override:manage');
        });

        // ─── Platform SaaS Administration (multi-tenant onboarding) ──────────
        Route::prefix('platform')
            ->middleware(EnsurePlatformAdmin::class)
            ->group(function () {
                Route::get('/organizations', [PlatformOrganizationController::class, 'index']);
                Route::post('/organizations', [PlatformOrganizationController::class, 'store']);
                Route::get('/organizations/{id}', [PlatformOrganizationController::class, 'show']);
                Route::patch('/organizations/{id}/status', [PlatformOrganizationController::class, 'changeStatus']);
                Route::post('/organizations/{id}/superadmin/reset-password', [PlatformOrganizationController::class, 'resetSuperadminPassword']);
            });

        // ─── FASE 2: Kitchen Display System (KDS) ────────────────────────────
        Route::prefix('kds')->group(function () {
            // [OOS-001] Role KDS_DISPLAY read-only — lihat docs/OUT_OF_SCOPE.md.
            // GET boleh diakses fnb:operate_kds (staf dapur) atau fnb:view_kds_display (TV read-only).
            Route::get('/tickets', [KdsController::class, 'allTickets'])->middleware(CheckUserPermission::class . ':fnb:operate_kds,fnb:view_kds_display');
            Route::get('/stations', [KdsController::class, 'stations'])->middleware(CheckUserPermission::class . ':fnb:operate_kds,fnb:view_kds_display');
            Route::post('/stations', [KdsController::class, 'storeStation'])->middleware(CheckUserPermission::class . ':fnb:manage_kds');
            Route::put('/stations/{id}', [KdsController::class, 'updateStation'])->middleware(CheckUserPermission::class . ':fnb:manage_kds');
            Route::delete('/stations/{id}', [KdsController::class, 'destroyStation'])->middleware(CheckUserPermission::class . ':fnb:manage_kds');
            Route::get('/stations/{id}/tickets', [KdsController::class, 'tickets'])->middleware(CheckUserPermission::class . ':fnb:operate_kds');
            Route::patch('/tickets/{id}/status', [KdsController::class, 'updateTicketStatus'])->middleware(CheckUserPermission::class . ':fnb:operate_kds');
        });

        // ─── FASE 3: Reporting & Analytics Dashboard (FRD-10) ────────────────
        Route::prefix('reports')->group(function () {
            Route::get('/dashboard-summary', [ReportController::class, 'dashboardSummary'])
                ->middleware(CheckUserPermission::class . ':report:view_sales');
            Route::get('/sales', [ReportController::class, 'sales'])
                ->middleware(CheckUserPermission::class . ':report:view_sales');
            Route::get('/products', [ReportController::class, 'products'])
                ->middleware(CheckUserPermission::class . ':report:view_sales');
            // Payment report adalah data keuangan (FRD-10 SC-RPT-08: Finance/Management),
            // bukan laporan penjualan — jangan cukup report:view_sales.
            Route::get('/payments', [ReportController::class, 'payments'])
                ->middleware(CheckUserPermission::class . ':report:view_financial');
            // Laporan staf adalah data penjualan → cukup report:view_sales.
            Route::get('/staff', [ReportController::class, 'staff'])
                ->middleware(CheckUserPermission::class . ':report:view_sales');
            // Valuasi stok adalah data inventori → inventory:view, atau report:view_financial
            // karena FRD-10 SC-RPT-06 mencantumkan Finance sebagai aktor laporan inventori.
            // report:view_sales tetap tidak boleh (mencegah akses lewat permission laporan lain).
            Route::get('/inventory', [ReportController::class, 'inventory'])
                ->middleware(CheckUserPermission::class . ':inventory:view,report:view_financial');
            Route::get('/financial', [ReportController::class, 'financial'])
                ->middleware(CheckUserPermission::class . ':report:view_financial');
            // Audit & exception report untuk Internal Audit/Finance (FRD-10 SC-RPT-10).
            // Role penjualan (report:view_sales) tidak boleh melihat refund/void/selisih kas.
            Route::get('/exceptions', [ReportController::class, 'exceptions'])
                ->middleware(CheckUserPermission::class . ':report:view_financial');
            Route::get('/export', [ReportController::class, 'export'])
                ->middleware(CheckUserPermission::class . ':report:export');
        });
    });
});