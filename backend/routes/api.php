<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\OutletController;
use App\Http\Controllers\Api\PosController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\UserController;
use App\Http\Middleware\CheckActiveOutlet;
use App\Http\Middleware\CheckUserPermission;
use App\Http\Middleware\EnsureAccountActive;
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
            Route::put('/', [OrganizationController::class, 'update']);
        });

        Route::get('/brands', [OrganizationController::class, 'getBrands']);
        Route::post('/brands', [OrganizationController::class, 'storeBrand']);

        Route::get('/regions', [OrganizationController::class, 'getRegions']);
        Route::post('/regions', [OrganizationController::class, 'storeRegion']);

        Route::get('/warehouses', [OrganizationController::class, 'getWarehouses']);
        Route::post('/warehouses', [OrganizationController::class, 'storeWarehouse']);

        // Outlets
        Route::apiResource('outlets', OutletController::class);
        Route::put('/outlets/{id}/settings', [OutletController::class, 'updateSettings']);

        // Outlet Registers & Devices
        Route::get('/outlets/{outlet_id}/registers', [DeviceController::class, 'getRegisters'])->middleware(CheckActiveOutlet::class);
        Route::post('/outlets/{outlet_id}/registers', [DeviceController::class, 'storeRegister'])->middleware(CheckActiveOutlet::class);
        Route::get('/outlets/{outlet_id}/devices', [DeviceController::class, 'getDevices'])->middleware(CheckActiveOutlet::class);
        Route::post('/outlets/{outlet_id}/devices/pairing-code', [DeviceController::class, 'generatePairingCode'])->middleware(CheckActiveOutlet::class);
        Route::put('/devices/{id}/peripherals', [DeviceController::class, 'updatePeripherals']);

        // Roles & Permissions (RBAC)
        Route::get('/permissions', [RoleController::class, 'permissions']);
        Route::apiResource('roles', RoleController::class)->only(['index', 'store', 'update']);

        // Users Management
        Route::apiResource('users', UserController::class);
        Route::patch('/users/{id}/status', [UserController::class, 'changeStatus']);

        // ─── FASE 1: Catalog ──────────────────────────────────────────────────
        Route::prefix('categories')->group(function () {
            Route::get('/', [CatalogController::class, 'indexCategories']);
            Route::post('/', [CatalogController::class, 'storeCategory']);
            Route::put('/{id}', [CatalogController::class, 'updateCategory']);
            Route::delete('/{id}', [CatalogController::class, 'destroyCategory']);
        });

        Route::prefix('products')->group(function () {
            Route::get('/export', [CatalogController::class, 'exportProducts']);
            Route::post('/import', [CatalogController::class, 'importProducts']);
            Route::get('/', [CatalogController::class, 'indexProducts']);
            Route::post('/', [CatalogController::class, 'storeProduct']);
            Route::get('/{id}', [CatalogController::class, 'showProduct']);
            Route::put('/{id}', [CatalogController::class, 'updateProduct']);
            Route::delete('/{id}', [CatalogController::class, 'destroyProduct']);
        });

        Route::prefix('modifier-groups')->group(function () {
            Route::get('/', [CatalogController::class, 'indexModifierGroups']);
            Route::post('/', [CatalogController::class, 'storeModifierGroup']);
            Route::put('/{id}', [CatalogController::class, 'updateModifierGroup']);
            Route::delete('/{id}', [CatalogController::class, 'destroyModifierGroup']);
        });

        Route::patch('/outlets/{outlet_id}/products/{product_id}/availability', [CatalogController::class, 'toggleProductAvailability']);

        // ─── FASE 1: Customers ────────────────────────────────────────────────
        Route::apiResource('customers', CustomerController::class);
        Route::get('/customers/search', [CustomerController::class, 'search']);
        Route::get('/customers/{id}/orders', [CustomerController::class, 'orders']);

        // ─── FASE 1: Inventory ────────────────────────────────────────────────
        Route::prefix('inventory')->group(function () {
            Route::get('/stocks', [InventoryController::class, 'stocks']);
            Route::get('/movements', [InventoryController::class, 'movements']);
            Route::post('/adjustments', [InventoryController::class, 'storeAdjustment']);

            Route::prefix('transfers')->group(function () {
                Route::get('/', [InventoryController::class, 'indexTransfers']);
                Route::post('/', [InventoryController::class, 'storeTransfer']);
                Route::get('/{id}', [InventoryController::class, 'showTransfer']);
                Route::post('/{id}/send', [InventoryController::class, 'sendTransfer']);
                Route::post('/{id}/receive', [InventoryController::class, 'receiveTransfer']);
            });

            Route::prefix('opnames')->group(function () {
                Route::get('/', [InventoryController::class, 'indexOpnames']);
                Route::post('/', [InventoryController::class, 'storeOpname']);
                Route::get('/{id}', [InventoryController::class, 'showOpname']);
                Route::put('/{id}/items', [InventoryController::class, 'updateOpnameItems']);
                Route::post('/{id}/approve', [InventoryController::class, 'approveOpname']);
            });
        });

        // ─── FASE 1: POS ──────────────────────────────────────────────────────
        Route::prefix('pos')->group(function () {
            // POS Catalog (optimized)
            Route::get('/catalog', [CatalogController::class, 'posCatalog']);

            // Shifts
            Route::get('/shifts/current', [PosController::class, 'currentShift']);
            Route::post('/shifts/open', [PosController::class, 'openShift']);
            Route::post('/shifts/cash-transaction', [PosController::class, 'cashTransaction']);
            Route::post('/shifts/close', [PosController::class, 'closeShift']);
            Route::get('/shifts/{id}/summary', [PosController::class, 'shiftSummary']);

            // Orders
            Route::post('/orders', [PosController::class, 'createOrder']);
            Route::get('/orders/active', [PosController::class, 'activeOrders']);
            Route::post('/orders/hold', [PosController::class, 'holdOrder']);
            Route::get('/orders/held', [PosController::class, 'heldOrders']);
            Route::post('/orders/held/{id}/resume', [PosController::class, 'resumeHeldOrder']);
            Route::post('/orders/{id}/split', [PosController::class, 'splitOrder']);
            Route::post('/orders/{id}/void', [PosController::class, 'voidOrder']);
            Route::get('/orders/{id}/receipt', [PosController::class, 'receiptData']);

            // Payments
            Route::get('/payment-methods', [PosController::class, 'paymentMethods']);
            Route::post('/orders/{id}/payments', [PosController::class, 'processPayment']);

            // Approvals
            Route::post('/approvals/authorize-in-place', [PosController::class, 'authorizeInPlace']);

            // Offline Sync
            Route::post('/sync/batch-orders', [PosController::class, 'batchSync']);
        });
    });
});