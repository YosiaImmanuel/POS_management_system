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
                $q->where('name', 'ilike', "%{$request->search}%")
                  ->orWhere('sku', 'ilike', "%{$request->search}%")
                  ->orWhere('barcode', 'ilike', "%{$request->search}%");
            }))
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->orderBy('name')
            ->paginate(50);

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
        $outlet = Outlet::findOrFail($request->outlet_id ?? Auth::user()->current_outlet_id);
        $catalog = $this->catalogService->getPoscatalog($outlet);

        return response()->json(['data' => $catalog]);
    }

    // ─── Toggle Outlet Product Availability ───────────────────────────────────

    public function toggleProductAvailability(Request $request, int $outletId, int $productId): JsonResponse
    {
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
}
