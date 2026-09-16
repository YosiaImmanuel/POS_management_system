<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\OrganizationController;
use App\Http\Controllers\Api\OutletController;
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
    });
});