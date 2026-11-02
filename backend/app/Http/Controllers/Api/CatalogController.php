<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ModifierGroup;
use App\Models\Outlet;
use App\Models\OutletProduct;
use App\Models\Product;
use App\Services\ProductCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    public function __construct(private ProductCatalogService $catalogService) {}

    // ─── Categories ───────────────────────────────────────────────────────────

    public function indexCategories(Request $request): JsonResponse
    {
        $orgId = Auth::user()->organization_id;

        $categories = Category::with('children')
            ->where('organization_id', $orgId)
            ->whereNull('parent_id') // root only
            ->orderBy('sort_order')
            ->get();

        return response()->json(['data' => $categories]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'       => 'required|string|max:100',
            'code'       => 'nullable|string|max:50',
            'parent_id'  => 'nullable|exists:categories,id',
            'image_url'  => 'nullable|url',
            'sort_order' => 'integer',
            'is_active'  => 'boolean',
        ]);

        $orgId = Auth::user()->organization_id;
        $slug  = $this->catalogService->generateCategorySlug($validated['name'], $orgId);

        $category = Category::create(array_merge($validated, [
            'organization_id' => $orgId,
            'slug'            => $slug,
        ]));

        return response()->json(['data' => $category], 201);
    }

    public function updateCategory(Request $request, int $id): JsonResponse
    {
        $category = Category::where('organization_id', Auth::user()->organization_id)->findOrFail($id);

        $validated = $request->validate([
            'name'       => 'sometimes|string|max:100',
            'code'       => 'nullable|string|max:50',
            'parent_id'  => 'nullable|exists:categories,id',
            'image_url'  => 'nullable|url',
            'sort_order' => 'integer',
            'is_active'  => 'boolean',
        ]);

        if (isset($validated['name']) && $validated['name'] !== $category->name) {
            $validated['slug'] = $this->catalogService->generateCategorySlug(
                $validated['name'], Auth::user()->organization_id, $id
            );
        }

        $category->update($validated);

        return response()->json(['data' => $category->fresh('children')]);
    }

    public function destroyCategory(int $id): JsonResponse
    {
        $category = Category::where('organization_id', Auth::user()->organization_id)->findOrFail($id);
        $category->delete();

        return response()->json(['message' => 'Kategori dihapus.']);
    }

    // ─── Products ─────────────────────────────────────────────────────────────

    public function indexProducts(Request $request): JsonResponse
    {
        $orgId = Auth::user()->organization_id;

        $products = Product::with(['category', 'variants'])
            ->where('organization_id', $orgId)
            ->when($request->category_id, fn($q) => $q->where('category_id', $request->category_id))
            ->when($request->search, fn($q) => $q->where(function ($q) use ($request) {
                $s = mb_strtolower($request->search);
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$s}%"])
                  ->orWhereRaw('LOWER(sku) LIKE ?', ["%{$s}%"])
                  ->orWhereRaw('LOWER(barcode) LIKE ?', ["%{$s}%"]);
            }))
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->orderBy('name')
            ->paginate(min((int) $request->query('per_page', 50), 200));

        return response()->json($products);
    }

    public function showProduct(int $id): JsonResponse
    {
        $product = Product::with(['category', 'variants', 'modifierGroups.options'])
            ->where('organization_id', Auth::user()->organization_id)
            ->findOrFail($id);

        return response()->json(['data' => $product]);
    }

    public function storeProduct(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id'         => 'nullable|exists:categories,id',
            'name'                => 'required|string|max:150',
            'sku'                 => 'required|string|unique:products,sku',
            'barcode'             => 'nullable|string|unique:products,barcode',
            'description'         => 'nullable|string',
            'type'                => 'in:STANDARD,VARIANT_PARENT,COMBO,INGREDIENT',
            'base_cost'           => 'numeric|min:0',
            'base_price'          => 'required|numeric|min:0',
            'unit'                => 'string|max:20',
            'image_url'           => 'nullable|url',
            'is_track_stock'      => 'boolean',
            'tax_included'        => 'boolean',
            'is_active'           => 'boolean',
            'modifier_group_ids'  => 'array',
            'modifier_group_ids.*' => 'exists:modifier_groups,id',
            'variants'            => 'array',
            'variants.*.sku'         => 'required|string|unique:product_variants,sku',
            'variants.*.variant_name' => 'required|string',
            'variants.*.price_adjustment' => 'numeric',
        ]);

        $validated['organization_id'] = Auth::user()->organization_id;
        $product = $this->catalogService->upsertProduct($validated);

        return response()->json(['data' => $product], 201);
    }

    public function updateProduct(Request $request, int $id): JsonResponse
    {
        $product = Product::where('organization_id', Auth::user()->organization_id)->findOrFail($id);

        $validated = $request->validate([
            'category_id'         => 'nullable|exists:categories,id',
            'name'                => 'sometimes|string|max:150',
            'sku'                 => "sometimes|string|unique:products,sku,{$id}",
            'barcode'             => "nullable|string|unique:products,barcode,{$id}",
            'description'         => 'nullable|string',
            'type'                => 'in:STANDARD,VARIANT_PARENT,COMBO,INGREDIENT',
            'base_cost'           => 'numeric|min:0',
            'base_price'          => 'numeric|min:0',
            'unit'                => 'string|max:20',
            'image_url'           => 'nullable|url',
            'is_track_stock'      => 'boolean',
            'tax_included'        => 'boolean',
            'is_active'           => 'boolean',
            'modifier_group_ids'  => 'array',
            'modifier_group_ids.*' => 'exists:modifier_groups,id',
            'variants'            => 'array',
        ]);

        $updated = $this->catalogService->upsertProduct($validated, $product);

        return response()->json(['data' => $updated]);
    }

    public function destroyProduct(int $id): JsonResponse
    {
        $product = Product::where('organization_id', Auth::user()->organization_id)->findOrFail($id);
        $product->delete();

        return response()->json(['message' => 'Produk dihapus.']);
    }

    // ─── Modifier Groups ──────────────────────────────────────────────────────

    public function indexModifierGroups(): JsonResponse
    {
        $groups = ModifierGroup::with('options')
            ->where('organization_id', Auth::user()->organization_id)
            ->get();

        return response()->json(['data' => $groups]);
    }

    public function storeModifierGroup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:100',
            'min_selection' => 'integer|min:0',
            'max_selection' => 'required|integer|min:1',
            'is_required'   => 'boolean',
            'options'       => 'array|min:1',
            'options.*.name'             => 'required|string',
            'options.*.additional_price' => 'numeric|min:0',
            'options.*.is_default'       => 'boolean',
        ]);

        $group = ModifierGroup::create(array_merge(
            collect($validated)->except('options')->toArray(),
            ['organization_id' => Auth::user()->organization_id]
        ));

        if (!empty($validated['options'])) {
            $group->options()->createMany($validated['options']);
        }

        return response()->json(['data' => $group->load('options')], 201);
    }

    public function updateModifierGroup(Request $request, int $id): JsonResponse
    {
        $group = ModifierGroup::where('organization_id', Auth::user()->organization_id)->findOrFail($id);

        $validated = $request->validate([
            'name'          => 'sometimes|string|max:100',
            'min_selection' => 'integer|min:0',
            'max_selection' => 'integer|min:1',
            'is_required'   => 'boolean',
        ]);

        $group->update($validated);

        return response()->json(['data' => $group->load('options')]);
    }

    public function destroyModifierGroup(int $id): JsonResponse
    {
        $group = ModifierGroup::where('organization_id', Auth::user()->organization_id)->findOrFail($id);
        $group->delete();

        return response()->json(['message' => 'Modifier group dihapus.']);
    }

    // ─── POS Catalog (Optimized) ───────────────────────────────────────────────

    public function posCatalog(Request $request): JsonResponse
    {
        $user = Auth::user();
        $outletId = (int) ($request->outlet_id ?: $user->current_outlet_id);

        // Outlet tujuan wajib dalam satu organisasi DAN dalam hak akses pemohon
        if (! $user->canAccessOutlet($outletId)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses ke data cabang/outlet ini.',
                'error_code' => 'OUTLET_ACCESS_DENIED',
            ], 403);
        }

        $outlet = Outlet::findOrFail($outletId);
        $catalog = $this->catalogService->getPoscatalog($outlet);

        return response()->json(['data' => $catalog]);
    }

    // ─── Harga per Outlet (FRD-04: custom_price meng-override base_price) ────

    /**
     * Daftar harga produk ini di seluruh outlet organisasi (untuk form admin).
     */
    public function outletProductPrices(int $productId): JsonResponse
    {
        $organizationId = Auth::user()->organization_id;
        $product = Product::where('organization_id', $organizationId)->findOrFail($productId);
        $outlets = Outlet::where('organization_id', $organizationId)->orderBy('name')->get();
        $map = OutletProduct::where('product_id', $productId)->get()->keyBy('outlet_id');

        return response()->json(['data' => $outlets->map(fn (Outlet $outlet) => [
            'outlet_id'     => $outlet->id,
            'outlet_name'   => $outlet->name,
            'outlet_code'   => $outlet->code,
            'base_price'    => $product->base_price,
            'custom_price'  => $map->get($outlet->id)?->custom_price,
            'is_available'  => $map->get($outlet->id)?->is_available ?? true,
            'is_registered' => $map->has($outlet->id),
        ])]);
    }

    /**
     * Set harga khusus per outlet. Kirim custom_price = null untuk reset ke harga master.
     */
    public function setOutletProductPrice(Request $request, int $outletId, int $productId): JsonResponse
    {
        $validated = $request->validate([
            'custom_price' => 'nullable|numeric|min:0',
            'is_available' => 'nullable|boolean',
        ]);

        $organizationId = Auth::user()->organization_id;
        $outlet  = Outlet::where('organization_id', $organizationId)->findOrFail($outletId);
        $product = Product::where('organization_id', $organizationId)->findOrFail($productId);

        // ── PRD-02 BR-HQ-07/08: Override Policy Guard untuk custom_price ──────
        $user = Auth::user();
        if (! $user->hasRole('SUPERADMIN_HQ') && array_key_exists('custom_price', $validated)) {
            $check = \App\Http\Controllers\Api\OverrideController::checkAllowed($organizationId, 'custom_price');
            if (! $check['allowed']) {
                return response()->json([
                    'success' => false,
                    'message' => $check['message'],
                ], 403);
            }
        }

        $outletProduct = OutletProduct::firstOrCreate(
            ['outlet_id' => $outlet->id, 'product_id' => $product->id],
            ['is_available' => true, 'is_featured' => false]
        );

        // Catat nilai pusat (base_price) sebelum custom_price diubah.
        $centralBefore = $outletProduct->custom_price;

        if (array_key_exists('custom_price', $validated)) {
            $outletProduct->custom_price = $validated['custom_price'];
        }
        if (array_key_exists('is_available', $validated)) {
            $outletProduct->is_available = $validated['is_available'];
        }
        $outletProduct->save();

        // Catat override bila user non-HQ mengubah custom_price.
        if (! $user->hasRole('SUPERADMIN_HQ') && array_key_exists('custom_price', $validated)) {
            \App\Http\Controllers\Api\OverrideController::record(
                $organizationId,
                $outlet->id,
                'custom_price',
                $product->id, // central_value berisi product_id untuk revert
                $validated['custom_price'],
                $user->id,
            );
        }

        return response()->json([
            'data'    => $outletProduct->fresh(),
            'message' => $outletProduct->custom_price !== null
                ? "Harga {$product->name} di outlet {$outlet->name} diubah menjadi {$outletProduct->custom_price}."
                : "Harga {$product->name} di outlet {$outlet->name} direset mengikuti harga master.",
        ]);
    }

    // ─── Toggle Outlet Product Availability ───────────────────────────────

    public function toggleProductAvailability(Request $request, int $outletId, int $productId): JsonResponse
    {
        // Validasi tenant: outlet & produk harus milik organisasi pemohon
        // dan outlet harus dalam hak aksesnya (404/403, bukan toggle sembarangan).
        $user = Auth::user();
        Outlet::findOrFail($outletId);
        Product::findOrFail($productId);

        if (! $user->canAccessOutlet($outletId)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses ke data cabang/outlet ini.',
                'error_code' => 'OUTLET_ACCESS_DENIED',
            ], 403);
        }

        $outletProduct = OutletProduct::firstOrCreate(
            ['outlet_id' => $outletId, 'product_id' => $productId],
            ['is_available' => true, 'is_featured' => false]
        );

        $outletProduct->is_available = !$outletProduct->is_available;
        $outletProduct->save();

        return response()->json([
            'data'    => $outletProduct,
            'message' => $outletProduct->is_available ? 'Produk tersedia.' : 'Produk habis.',
        ]);
    }

    // ─── CSV Export & Import ──────────────────────────────────────────────────

    public function exportProducts(Request $request)
    {
        $orgId = Auth::user()->organization_id;
        $products = Product::with('category')->where('organization_id', $orgId)->get();

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="products_export_' . date('Ymd_His') . '.csv"',
        ];

        $callback = function () use ($products) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['sku', 'name', 'category', 'type', 'base_cost', 'base_price', 'unit', 'barcode', 'is_active']);

            foreach ($products as $p) {
                fputcsv($handle, [
                    $p->sku,
                    $p->name,
                    $p->category?->name ?? '',
                    $p->type,
                    $p->base_cost,
                    $p->base_price,
                    $p->unit,
                    $p->barcode ?? '',
                    $p->is_active ? '1' : '0',
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function importProducts(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $orgId = Auth::user()->organization_id;
        $file = $request->file('file');
        $handle = fopen($file->getRealPath(), 'r');

        $header = fgetcsv($handle);
        if (!$header) {
            return response()->json(['message' => 'File CSV kosong.'], 422);
        }

        $headerMap = array_flip(array_map('strtolower', array_map('trim', $header)));
        $imported = 0;

        DB::beginTransaction();
        try {
            while (($row = fgetcsv($handle)) !== false) {
                if (empty($row) || !isset($row[$headerMap['sku'] ?? 0])) continue;

                $sku = trim($row[$headerMap['sku'] ?? 0]);
                $name = trim($row[$headerMap['name'] ?? 1] ?? $sku);
                $categoryName = isset($headerMap['category']) ? trim($row[$headerMap['category']] ?? '') : '';
                $type = isset($headerMap['type']) ? trim($row[$headerMap['type']] ?? 'STANDARD') : 'STANDARD';
                $baseCost = isset($headerMap['base_cost']) ? (float) ($row[$headerMap['base_cost']] ?? 0) : 0;
                $basePrice = isset($headerMap['base_price']) ? (float) ($row[$headerMap['base_price']] ?? 0) : 0;
                $unit = isset($headerMap['unit']) ? trim($row[$headerMap['unit']] ?? 'PCS') : 'PCS';
                $barcode = isset($headerMap['barcode']) ? trim($row[$headerMap['barcode']] ?? '') : null;
                $isActive = isset($headerMap['is_active']) ? (bool) ($row[$headerMap['is_active']] ?? true) : true;

                $categoryId = null;
                if (!empty($categoryName)) {
                    $cat = Category::firstOrCreate(
                        ['organization_id' => $orgId, 'name' => $categoryName],
                        ['slug' => Str::slug($categoryName), 'is_active' => true]
                    );
                    $categoryId = $cat->id;
                }

                Product::updateOrCreate(
                    ['organization_id' => $orgId, 'sku' => $sku],
                    [
                        'name' => $name,
                        'category_id' => $categoryId,
                        'type' => in_array($type, ['STANDARD', 'VARIANT_PARENT', 'COMBO', 'INGREDIENT']) ? $type : 'STANDARD',
                        'base_cost' => $baseCost,
                        'base_price' => $basePrice,
                        'unit' => $unit,
                        'barcode' => $barcode ?: null,
                        'is_active' => $isActive,
                        'is_track_stock' => true,
                    ]
                );
                $imported++;
            }
            DB::commit();
            fclose($handle);

            return response()->json(['message' => "Berhasil mengimpor {$imported} produk.", 'imported_count' => $imported]);
        } catch (\Throwable $e) {
            DB::rollBack();
            fclose($handle);
            return response()->json(['message' => 'Gagal mengimpor CSV: ' . $e->getMessage()], 422);
        }
    }
}
