<?php

namespace App\Providers;

use App\Models\ApprovalRequest;
use App\Models\Category;
use App\Models\ConfigDistribution;
use App\Models\ConfigurationTemplate;
use App\Models\Customer;
use App\Models\DiningArea;
use App\Models\HeldOrder;
use App\Models\KitchenStation;
use App\Models\ModifierGroup;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Outlet;
use App\Models\OutletGroup;
use App\Models\OutletOverride;
use App\Models\OutletOverridePolicy;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Region;
use App\Models\Shift;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Scopes\OrganizationScope;
use App\Scopes\OutletScope;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // ── Isolasi data multi-tenant (BRU-12, docs/tahapan/README §3.1) ──
        // Setiap query model terdaftar otomatis difilter ke organisasi/outlet
        // aktif pemohon. MODEL BARU dengan kolom organization_id / outlet_id
        // wajib didaftarkan di salah satu daftar di bawah ini.

        $organizationScoped = [
            ApprovalRequest::class, // approval lintas modul — selalu tenant-scoped
            Category::class,
            ConfigDistribution::class,
            ConfigurationTemplate::class,
            Customer::class,
            Order::class,           // riwayat lintas outlet, tetap dibatasi 1 organisasi
            ModifierGroup::class,   // induk modifier_options (divalidasi via whereHas)
            Outlet::class,
            OutletGroup::class,
            OutletOverride::class,
            OutletOverridePolicy::class,
            PaymentMethod::class,
            Product::class,
            PurchaseOrder::class,
            OrderReturn::class,
            Region::class,
            StockTransfer::class,
            Supplier::class,
            Warehouse::class,       // menutup fallback Warehouse::first() lintas tenant
        ];

        foreach ($organizationScoped as $model) {
            $model::addGlobalScope(new OrganizationScope);
        }

        $outletScoped = [
            DiningArea::class,      // denah meja selalu milik outlet terminal aktif
            HeldOrder::class,
            KitchenStation::class,
            Shift::class,           // shift kasir/register terminal aktif
        ];

        foreach ($outletScoped as $model) {
            $model::addGlobalScope(new OutletScope);
        }
    }
}
