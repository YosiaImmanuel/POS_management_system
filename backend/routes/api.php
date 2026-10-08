<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\FnbController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\KdsController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\OutletController;
use App\Http\Controllers\Api\PaymentMethodController;
use App\Http\Controllers\Api\PosController;
use App\Http\Controllers\Api\PurchasingController;
use App\Http\Controllers\Api\RecipeController;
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
    Route::middleware(['auth:sanctum', EnsureAccountActive::class])->group(function () {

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
            Route::get('/', [OrganizationController::class, 'show']);
            Route::put('/', [OrganizationController::class, 'update'])->middleware(CheckUserPermission::class . ':org:manage');
        });

        Route::get('/brands', [OrganizationController::class, 'getBrands']);
        Route::post('/brands', [OrganizationController::class, 'storeBrand'])->middleware(CheckUserPermission::class . ':org:manage');

        Route::get('/regions', [OrganizationController::class, 'getRegions']);
        Route::post('/regions', [OrganizationController::class, 'storeRegion'])->middleware(CheckUserPermission::class . ':org:manage');

        Route::get('/warehouses', [OrganizationController::class, 'getWarehouses']);
        Route::post('/warehouses', [OrganizationController::class, 'storeWarehouse'])->middleware(CheckUserPermission::class . ':warehouse:manage');

        // Outlets (read butuh outlet:view, tulis butuh outlet:manage)
        Route::get('/outlets', [OutletController::class, 'index'])->middleware(CheckUserPermission::class . ':outlet:view');
        Route::post('/outlets', [OutletController::class, 'store'])->middleware(CheckUserPermission::class . ':outlet:manage');
        Route::get('/outlets/{id}', [OutletController::class, 'show'])->middleware(CheckUserPermission::class . ':outlet:view');
        Route::put('/outlets/{id}', [OutletController::class, 'update'])->middleware(CheckUserPermission::class . ':outlet:manage');
        Route::put('/outlets/{id}/settings', [OutletController::class, 'updateSettings'])->middleware(CheckUserPermission::class . ':outlet:manage');

        // Outlet Registers & Devices
        Route::get('/outlets/{outlet_id}/registers', [DeviceController::class, 'getRegisters'])->middleware(CheckActiveOutlet::class);
        Route::post('/outlets/{outlet_id}/registers', [DeviceController::class, 'storeRegister'])->middleware([CheckActiveOutlet::class, CheckUserPermission::class . ':device:manage']);
        Route::get('/outlets/{outlet_id}/devices', [DeviceController::class, 'getDevices'])->middleware(CheckActiveOutlet::class);
        Route::post('/outlets/{outlet_id}/devices/pairing-code', [DeviceController::class, 'generatePairingCode'])->middleware([CheckActiveOutlet::class, CheckUserPermission::class . ':device:pair']);
        Route::put('/devices/{id}/peripherals', [DeviceController::class, 'updatePeripherals'])->middleware(CheckUserPermission::class . ':device:manage');

        // Roles & Permissions (RBAC)
        Route::get('/permissions', [RoleController::class, 'permissions']);
        Route::get('/roles', [RoleController::class, 'index']);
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
            Route::get('/', [CatalogController::class, 'indexCategories']);
            Route::post('/', [CatalogController::class, 'storeCategory'])->middleware(CheckUserPermission::class . ':category:manage');
            Route::put('/{id}', [CatalogController::class, 'updateCategory'])->middleware(CheckUserPermission::class . ':category:manage');
            Route::delete('/{id}', [CatalogController::class, 'destroyCategory'])->middleware(CheckUserPermission::class . ':category:manage');
        });

        Route::prefix('products')->group(function () {
            Route::get('/export', [CatalogController::class, 'exportProducts']);
            Route::post('/import', [CatalogController::class, 'importProducts'])->middleware(CheckUserPermission::class . ':product:create');
            Route::get('/', [CatalogController::class, 'indexProducts']);
            Route::post('/', [CatalogController::class, 'storeProduct'])->middleware(CheckUserPermission::class . ':product:create');
            Route::get('/{id}', [CatalogController::class, 'showProduct']);
            Route::put('/{id}', [CatalogController::class, 'updateProduct'])->middleware(CheckUserPermission::class . ':product:update');
            Route::delete('/{id}', [CatalogController::class, 'destroyProduct'])->middleware(CheckUserPermission::class . ':product:delete');
        });

        Route::prefix('modifier-groups')->group(function () {
            Route::get('/', [CatalogController::class, 'indexModifierGroups']);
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
        Route::get('/customers/search', [CustomerController::class, 'search']);
        Route::get('/customers/{id}/orders', [CustomerController::class, 'orders']);
        Route::get('/customers/{id}', [CustomerController::class, 'show']);
        Route::post('/customers', [CustomerController::class, 'store'])->middleware(CheckUserPermission::class . ':customer:create');
        Route::put('/customers/{id}', [CustomerController::class, 'update'])->middleware(CheckUserPermission::class . ':customer:update');
        Route::delete('/customers/{id}', [CustomerController::class, 'destroy'])->middleware(CheckUserPermission::class . ':customer:delete');

        // ─── FASE 1: Inventory ────────────────────────────────────────────────
        Route::prefix('inventory')->group(function () {
            Route::get('/stocks', [InventoryController::class, 'stocks']);
            Route::get('/movements', [InventoryController::class, 'movements']);
            Route::post('/adjustments', [InventoryController::class, 'storeAdjustment'])->middleware(CheckUserPermission::class . ':inventory:adjust');

            Route::prefix('transfers')->group(function () {
                Route::get('/', [InventoryController::class, 'indexTransfers']);
                Route::post('/', [InventoryController::class, 'storeTransfer'])->middleware(CheckUserPermission::class . ':inventory:transfer');
                Route::get('/{id}', [InventoryController::class, 'showTransfer']);
                Route::post('/{id}/send', [InventoryController::class, 'sendTransfer'])->middleware(CheckUserPermission::class . ':inventory:transfer');
                Route::post('/{id}/receive', [InventoryController::class, 'receiveTransfer'])->middleware(CheckUserPermission::class . ':inventory:transfer');
            });

            Route::prefix('opnames')->group(function () {
                Route::get('/', [InventoryController::class, 'indexOpnames']);
                Route::post('/', [InventoryController::class, 'storeOpname'])->middleware(CheckUserPermission::class . ':inventory:opname');
                Route::get('/{id}', [InventoryController::class, 'showOpname']);
                Route::put('/{id}/items', [InventoryController::class, 'updateOpnameItems'])->middleware(CheckUserPermission::class . ':inventory:opname');
                Route::post('/{id}/approve', [InventoryController::class, 'approveOpname'])->middleware(CheckUserPermission::class . ':inventory:opname');
            });
        });

        // ─── FASE 1: POS ──────────────────────────────────────────────────────
        Route::prefix('pos')->group(function () {
            // POS Catalog (optimized)
            Route::get('/catalog', [CatalogController::class, 'posCatalog']);

            // Shifts
            Route::get('/shifts/current', [PosController::class, 'currentShift']);
            Route::post('/shifts/open', [PosController::class, 'openShift'])->middleware(CheckUserPermission::class . ':shift:open');
            Route::post('/shifts/cash-transaction', [PosController::class, 'cashTransaction'])->middleware(CheckUserPermission::class . ':shift:cash_in_out');
            Route::post('/shifts/close', [PosController::class, 'closeShift'])->middleware(CheckUserPermission::class . ':shift:close');
            Route::get('/shifts/{id}/summary', [PosController::class, 'shiftSummary']);

            // Orders
            Route::post('/orders', [PosController::class, 'createOrder'])->middleware(CheckUserPermission::class . ':pos:create_order');
            Route::get('/orders/active', [PosController::class, 'activeOrders']);
            Route::post('/orders/hold', [PosController::class, 'holdOrder'])->middleware(CheckUserPermission::class . ':pos:hold_order');
            Route::get('/orders/held', [PosController::class, 'heldOrders']);
            Route::post('/orders/held/{id}/resume', [PosController::class, 'resumeHeldOrder'])->middleware(CheckUserPermission::class . ':pos:hold_order');
            Route::post('/orders/{id}/split', [PosController::class, 'splitOrder'])->middleware(CheckUserPermission::class . ':pos:split_bill');
            Route::post('/orders/{id}/void', [PosController::class, 'voidOrder']); // Permission: lihat PosController@voidOrder (cashier butuh supervisor, supervisor perlu pos:void_order)
            Route::post('/orders/{orderId}/items/{itemId}/void', [PosController::class, 'voidItem']); // Void item tunggal; otorisasi divalidasi di controller
            Route::get('/orders/{id}/receipt', [PosController::class, 'receiptData']);

            // Payments
            Route::get('/payment-methods', [PosController::class, 'paymentMethods']);
            Route::post('/orders/{id}/payments', [PosController::class, 'processPayment'])->middleware(CheckUserPermission::class . ':payment:process');

            // Refund pembayaran (FRD-07; otorisasi supervisor divalidasi di controller)
            Route::post('/payments/{paymentId}/refund', [PosController::class, 'refundPayment'])
                ->middleware(CheckUserPermission::class . ':payment:process');

            // Riwayat order COMPLETED untuk pencarian struk (retur/refund di kasir)
            Route::get('/orders/history', [PosController::class, 'orderHistory']);

            // Approvals
            Route::post('/approvals/authorize-in-place', [PosController::class, 'authorizeInPlace']);

            // Offline Sync
            Route::post('/sync/batch-orders', [PosController::class, 'batchSync']);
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
            Route::get('/areas', [FnbController::class, 'indexAreas']);
            Route::post('/areas', [FnbController::class, 'storeArea'])->middleware(CheckUserPermission::class . ':fnb:manage_tables');
            Route::put('/areas/{id}', [FnbController::class, 'updateArea'])->middleware(CheckUserPermission::class . ':fnb:manage_tables');
            Route::delete('/areas/{id}', [FnbController::class, 'destroyArea'])->middleware(CheckUserPermission::class . ':fnb:manage_tables');

            Route::get('/tables', [FnbController::class, 'indexTables']);
            Route::post('/tables', [FnbController::class, 'storeTable'])->middleware(CheckUserPermission::class . ':fnb:manage_tables');
            Route::get('/tables/status', [FnbController::class, 'tablesStatus']);
            Route::post('/tables/move', [FnbController::class, 'moveTable'])->middleware(CheckUserPermission::class . ':fnb:view_tables');
            Route::post('/tables/merge', [FnbController::class, 'mergeTables'])->middleware(CheckUserPermission::class . ':fnb:view_tables');
            Route::get('/tables/{id}', [FnbController::class, 'showTable']);
            Route::put('/tables/{id}', [FnbController::class, 'updateTable'])->middleware(CheckUserPermission::class . ':fnb:manage_tables');
            Route::patch('/tables/{id}/status', [FnbController::class, 'updateTableStatus'])->middleware(CheckUserPermission::class . ':fnb:view_tables');
            Route::delete('/tables/{id}', [FnbController::class, 'destroyTable'])->middleware(CheckUserPermission::class . ':fnb:manage_tables');

            // Recipes (BOM)
            Route::get('/recipes', [RecipeController::class, 'index']);
            Route::post('/recipes', [RecipeController::class, 'store'])->middleware(CheckUserPermission::class . ':fnb:manage_recipes');
            Route::get('/recipes/{id}', [RecipeController::class, 'show']);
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

            Route::get('/returns', [PurchasingController::class, 'indexReturns'])->middleware(CheckUserPermission::class . ':purchasing:view');
            Route::post('/returns', [PurchasingController::class, 'storeReturn'])->middleware(CheckUserPermission::class . ':purchasing:manage');
            Route::patch('/returns/{id}/status', [PurchasingController::class, 'updateReturnStatus'])->middleware(CheckUserPermission::class . ':purchasing:manage');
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
            // Layar KDS tunggal: semua tiket outlet user yang login (kitchen staff).
            Route::get('/tickets', [KdsController::class, 'allTickets'])->middleware(CheckUserPermission::class . ':fnb:operate_kds');
            Route::get('/stations', [KdsController::class, 'stations'])->middleware(CheckUserPermission::class . ':fnb:operate_kds');
            Route::post('/stations', [KdsController::class, 'storeStation'])->middleware(CheckUserPermission::class . ':fnb:manage_kds');
            Route::put('/stations/{id}', [KdsController::class, 'updateStation'])->middleware(CheckUserPermission::class . ':fnb:manage_kds');
            Route::delete('/stations/{id}', [KdsController::class, 'destroyStation'])->middleware(CheckUserPermission::class . ':fnb:manage_kds');
            Route::get('/stations/{id}/tickets', [KdsController::class, 'tickets'])->middleware(CheckUserPermission::class . ':fnb:operate_kds');
            Route::patch('/tickets/{id}/status', [KdsController::class, 'updateTicketStatus'])->middleware(CheckUserPermission::class . ':fnb:operate_kds');
        });
    });
});