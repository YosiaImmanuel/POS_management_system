<?php

namespace App\Services;

use App\Models\Category;
use App\Models\ModifierGroup;
use App\Models\Outlet;
use App\Models\OutletProduct;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Stock;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductCatalogService
{
    /**
     * Get the full POS catalog for a specific outlet.
     * Optimized single-query for use on the POS terminal.
     */
    public function getPoscatalog(Outlet $outlet): array
    {
        $organizationId = $outlet->organization_id;

        // Katalog per brand: brand_id NULL = katalog bersama organisasi.
        $categories = Category::where('organization_id', $organizationId)
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('brand_id')->orWhere('brand_id', $outlet->brand_id))
            ->orderBy('sort_order')
            ->get();

        $products = Product::with(['variants', 'modifierGroups.options'])
            ->where('organization_id', $organizationId)
            ->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('brand_id')->orWhere('brand_id', $outlet->brand_id))
            ->get();

        // Build outlet product availability & pricing map
        $outletProductMap = OutletProduct::where('outlet_id', $outlet->id)
            ->get()
            ->keyBy('product_id');

        // Pengaturan pajak/service normalisasi agar kalkulasi kasir = kalkulasi server
        $settings = OrderCalculationService::settingsForOutlet($outlet->id);

        // Stok tersedia per produk di gudang outlet ini, dipakai POS untuk
        // peringatan "stok habis" sebelum kasir menagih.
        $warehouse = Warehouse::resolveForOutlet($outlet->id);

        $stockMap = $warehouse
            ? Stock::where('warehouse_id', $warehouse->id)
                ->get()
                ->keyBy(fn (Stock $stock) => $stock->product_id . ':' . ($stock->variant_id ?? '0'))
            : collect();

        return $categories->map(function (Category $category) use ($products, $outletProductMap, $settings, $stockMap, $warehouse) {
            $categoryProducts = $products->where('category_id', $category->id)->values();

            return [
                'id'       => $category->id,
                'name'     => $category->name,
                'image_url' => $category->image_url,
                'settings' => $settings,
                'products' => $categoryProducts->map(function (Product $product) use ($outletProductMap, $stockMap, $warehouse) {
                    $outletProduct = $outletProductMap->get($product->id);

                    // Skip product if explicitly unavailable at this outlet
                    if ($outletProduct && !$outletProduct->is_available) {
                        return null;
                    }

                    $activeVariants = $product->variants->where('is_active', true)->values();

                    // Stok tersedia = on-hand - reserved pada gudang outlet ini.
                    $availableFor = function (?int $variantId) use ($product, $stockMap, $warehouse): ?float {
                        // Tanpa gudang outlet, stok tidak bisa ditebak — jangan tampilkan 0.
                        if (! $product->is_track_stock || ! $warehouse) {
                            return null;
                        }

                        $stock = $stockMap->get($product->id . ':' . ($variantId ?? '0'));

                        return $stock
                            ? (float) $stock->quantity - (float) $stock->reserved_quantity
                            : 0.0;
                    };

                    return [
                        'id'             => $product->id,
                        'name'           => $product->name,
                        'sku'            => $product->sku,
                        'barcode'        => $product->barcode,
                        'type'           => $product->type,
                        'price'          => $outletProduct?->custom_price ?? $product->base_price,
                        'base_price'     => $product->base_price,
                        'image_url'      => $product->image_url,
                        'unit'           => $product->unit,
                        'is_track_stock' => $product->is_track_stock,
                        'tax_included'   => $product->tax_included,
                        'is_featured'    => $outletProduct?->is_featured ?? false,
                        'stock_available' => $activeVariants->isEmpty() ? $availableFor(null) : null,
                        'variants'       => $activeVariants->map(fn (ProductVariant $variant) => array_merge(
                            $variant->toArray(),
                            ['stock_available' => $availableFor($variant->id)],
                        ))->values(),
                        'modifier_groups' => $product->modifierGroups->map(function (ModifierGroup $group) {
                            return [
                                'id'            => $group->id,
                                'name'          => $group->name,
                                'min_selection' => $group->min_selection,
                                'max_selection' => $group->max_selection,
                                'is_required'   => $group->is_required,
                                'options'       => $group->options->where('is_active', true)->values(),
                            ];
                        }),
                    ];
                })->filter()->values(),
            ];
        })
            // Sembunyikan kategori tanpa produk tersedia (mis. outlet retail yang
            // belum punya katalog sendiri) agar kasir tidak melihat chip kosong.
            ->filter(fn (array $category) => $category['products']->isNotEmpty())
            ->values()
            ->toArray();
    }

    /**
     * Resolve effective selling price for a product at a specific outlet.
     */
    public function getEffectivePrice(Product $product, int $outletId): float
    {
        $outletProduct = OutletProduct::where('outlet_id', $outletId)
            ->where('product_id', $product->id)
            ->first();

        return (float) ($outletProduct?->custom_price ?? $product->base_price);
    }

    /**
     * Create or update a product with its variants and modifier group associations.
     */
    public function upsertProduct(array $data, ?Product $product = null): Product
    {
        return DB::transaction(function () use ($data, $product) {
            // Ingat harga master lama untuk sinkronisasi harga per-outlet
            $oldBasePrice = $product ? (float) $product->base_price : null;
            $productData = collect($data)->only([
                'organization_id', 'brand_id', 'category_id', 'name', 'sku', 'barcode',
                'description', 'type', 'base_cost', 'base_price', 'unit',
                'image_url', 'is_track_stock', 'tax_included', 'is_active',
            ])->toArray();

            if (!$product) {
                $product = Product::create($productData);
            } else {
                $product->update($productData);
            }

            // Sync modifier groups
            if (isset($data['modifier_group_ids'])) {
                $product->modifierGroups()->sync($data['modifier_group_ids']);
            }

            // Jika harga master berubah, harga per-outlet yang masih mengikuti harga lama
            // ikut diperbarui agar POS menampilkan harga terbaru (FRD-04: custom_price meng-override base_price).
            if (isset($productData['base_price']) && $oldBasePrice !== null && (float) $productData['base_price'] !== $oldBasePrice) {
                OutletProduct::where('product_id', $product->id)
                    ->where('custom_price', $oldBasePrice)
                    ->update(['custom_price' => (float) $productData['base_price']]);
            }

            // Handle variants
            if (isset($data['variants'])) {
                foreach ($data['variants'] as $variantData) {
                    if (isset($variantData['id'])) {
                        ProductVariant::where('id', $variantData['id'])
                            ->where('product_id', $product->id)
                            ->update($variantData);
                    } else {
                        $product->variants()->create($variantData);
                    }
                }
            }

            return $product->fresh(['variants', 'modifierGroups.options', 'category']);
        });
    }

    /**
     * Generate a unique slug for a category within an organization.
     */
    public function generateCategorySlug(string $name, int $organizationId, ?int $excludeId = null): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $counter = 1;

        while (
            Category::where('organization_id', $organizationId)
                ->where('slug', $slug)
                ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
                ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
