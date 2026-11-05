<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Brand scoping untuk katalog (BR-HQ-13: pemisahan data antar-brand).
 *
 * - products/categories.brand_id NULL = katalog bersama seluruh organisasi (dikelola HQ).
 * - brand_id terisi = katalog milik brand tersebut, dikelola BRAND_MANAGER brand itu.
 * - user_brand_scopes = brand yang menjadi tanggung jawab seorang user.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('brand_id')
                ->nullable()
                ->after('organization_id')
                ->constrained('brands')
                ->nullOnDelete();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('brand_id')
                ->nullable()
                ->after('organization_id')
                ->constrained('brands')
                ->nullOnDelete();
        });

        Schema::create('user_brand_scopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('brand_id')->constrained('brands')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'brand_id']);
        });

        $this->backfillBrandIds();
    }

    /**
     * Isi brand_id untuk data lama tanpa menebak berlebihan:
     * 1) Organisasi dengan satu brand → semua katalog jadi milik brand itu.
     * 2) Organisasi multi-brand → produk diambil dari brand outlet yang menjualnya,
     *    hanya jika seluruh outlet tersebut satu brand. Selain itu dibiarkan NULL (bersama).
     */
    private function backfillBrandIds(): void
    {
        $organizations = DB::table('organizations')->pluck('id');

        foreach ($organizations as $orgId) {
            $brandIds = DB::table('brands')->where('organization_id', $orgId)->pluck('id');

            if ($brandIds->count() === 1) {
                DB::table('products')->where('organization_id', $orgId)
                    ->update(['brand_id' => $brandIds->first()]);
                DB::table('categories')->where('organization_id', $orgId)
                    ->update(['brand_id' => $brandIds->first()]);

                continue;
            }

            $products = DB::table('products')->where('organization_id', $orgId)->get(['id']);

            foreach ($products as $product) {
                $brandsOfOutlets = DB::table('outlet_products')
                    ->join('outlets', 'outlets.id', '=', 'outlet_products.outlet_id')
                    ->where('outlet_products.product_id', $product->id)
                    ->distinct()
                    ->pluck('outlets.brand_id');

                if ($brandsOfOutlets->count() === 1) {
                    DB::table('products')->where('id', $product->id)
                        ->update(['brand_id' => $brandsOfOutlets->first()]);
                }
            }

            // Kategori mengikuti brand produknya bila seragam.
            $categories = DB::table('categories')->where('organization_id', $orgId)->get(['id']);

            foreach ($categories as $category) {
                $brandsOfProducts = DB::table('products')
                    ->where('category_id', $category->id)
                    ->whereNotNull('brand_id')
                    ->distinct()
                    ->pluck('brand_id');

                if ($brandsOfProducts->count() === 1) {
                    DB::table('categories')->where('id', $category->id)
                        ->update(['brand_id' => $brandsOfProducts->first()]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('user_brand_scopes');

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('brand_id');
        });

        Schema::table('categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('brand_id');
        });
    }
};
