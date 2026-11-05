<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Brand scoping untuk modifier group (BR-HQ-13).
 *
 * Modifier (topping, level pedas, ukuran cup) adalah data katalog yang juga
 * harus terpisah antar-brand. brand_id NULL = dipakai bersama organisasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('modifier_groups', function (Blueprint $table) {
            $table->foreignId('brand_id')
                ->nullable()
                ->after('organization_id')
                ->constrained('brands')
                ->nullOnDelete();
        });

        $this->backfillBrandIds();
    }

    public function down(): void
    {
        Schema::table('modifier_groups', function (Blueprint $table) {
            $table->dropConstrainedForeignId('brand_id');
        });
    }

    /**
     * Isi brand_id dari pemakaian nyata: modifier yang hanya dipakai produk
     * satu brand menjadi milik brand itu. Organisasi satu brand → semua.
     */
    private function backfillBrandIds(): void
    {
        $organizations = DB::table('organizations')->pluck('id');

        foreach ($organizations as $orgId) {
            $brandIds = DB::table('brands')->where('organization_id', $orgId)->pluck('id');

            if ($brandIds->count() === 1) {
                DB::table('modifier_groups')
                    ->where('organization_id', $orgId)
                    ->update(['brand_id' => $brandIds->first()]);

                continue;
            }

            $groupIds = DB::table('modifier_groups')->where('organization_id', $orgId)->pluck('id');

            foreach ($groupIds as $groupId) {
                $productBrands = DB::table('product_modifier_groups')
                    ->join('products', 'products.id', '=', 'product_modifier_groups.product_id')
                    ->where('product_modifier_groups.modifier_group_id', $groupId)
                    ->whereNotNull('products.brand_id')
                    ->distinct()
                    ->pluck('products.brand_id');

                if ($productBrands->count() === 1) {
                    DB::table('modifier_groups')
                        ->where('id', $groupId)
                        ->update(['brand_id' => $productBrands->first()]);
                }
            }
        }
    }
};
