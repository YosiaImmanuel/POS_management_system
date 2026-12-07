<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ModifierGroup;
use App\Models\Outlet;
use App\Models\OutletProduct;
use App\Models\Product;
use App\Models\User;
use App\Services\ProductCatalogService;
use App\Support\RoleScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CatalogController extends Controller
{
    public function __construct(private ProductCatalogService $catalogService) {}

    // ─── Brand scope (BR-HQ-13) ───────────────────────────────────────────────

    /**
     * Daftar brand yang boleh dibaca; null berarti tanpa batas brand.
     * Outlet-scoped (Store Manager) dibatasi ke brand outlet-nya, bukan seluruh
     * organisasi — kalau tidak, katalog menampilkan produk brand lain.
     */
    private function brandFilter(User $user): ?array
    {
        return RoleScope::readableBrandIds($user);
    }

    /**
     * Brand Manager hanya boleh menulis katalog brand-nya; HQ bebas, termasuk
     * brand_id NULL untuk katalog bersama organisasi.
     */
    private function resolveBrandId(User $user, ?int $brandId): ?int
    {
        if (! RoleScope::isBrandScoped($user)) {
            return $brandId;
        }

        $allowed = RoleScope::manageableBrandIds($user);

        if ($brandId === null && count($allowed) === 1) {
            $brandId = $allowed[0];
        }

        if ($brandId === null || ! in_array($brandId, $allowed, true)) {
            throw ValidationException::withMessages([
                'brand_id' => 'Pilih brand yang menjadi tanggung jawab Anda.',
            ]);
        }

        return $brandId;
    }

    private function guardCategoryScope(User $user, Category $category): void
    {
        if (RoleScope::isBrandScoped($user)
            && ! in_array($category->brand_id, RoleScope::manageableBrandIds($user), true)) {
            abort(403, 'Kategori ini bukan milik brand yang Anda kelola.');
        }
    }

    private function guardProductScope(User $user, Product $product): void
    {
        if (RoleScope::isBrandScoped($user)
            && ! in_array($product->brand_id, RoleScope::manageableBrandIds($user), true)) {
            abort(403, 'Produk ini bukan milik brand yang Anda kelola.');
        }
    }

    private function guardModifierGroupScope(User $user, ModifierGroup $group): void
    {
        if (RoleScope::isBrandScoped($user)
            && ! in_array($group->brand_id, RoleScope::manageableBrandIds($user), true)) {
            abort(403, 'Modifier ini bukan milik brand yang Anda kelola.');
        }
    }

    /** Modifier brand lain tidak boleh dipakai produk brand sendiri (NULL = bersama). */
    private function guardModifierGroupsForProduct(User $user, array $groupIds): void
    {
        if ($groupIds === [] || ! RoleScope::isBrandScoped($user)) {
            return;
        }

        $invalid = ModifierGroup::whereIn('id', $groupIds)
            ->whereNotNull('brand_id')
            ->whereNotIn('brand_id', RoleScope::manageableBrandIds($user))
            ->exists();

        if ($invalid) {
            throw ValidationException::withMessages([
                'modifier_group_ids' => 'Modifier ini bukan milik brand Anda.',
            ]);
        }
    }

    /** Kategori brand lain tidak boleh dipakai produk brand sendiri (kategori NULL = bersama). */
    private function guardCategoryForProduct(User $user, ?int $categoryId): void
    {
        if ($categoryId === null || ! RoleScope::isBrandScoped($user)) {
            return;
        }

        $category = Category::find($categoryId);

        if ($category && $category->brand_id !== null
            && ! in_array($category->brand_id, RoleScope::manageableBrandIds($user), true)) {
            throw ValidationException::withMessages([
                'category_id' => 'Kategori ini bukan milik brand Anda.',
            ]);
        }
    }

    /** Harga/ketersediaan per outlet hanya untuk produk & outlet brand yang sama. */
    private function guardOutletProductBrand(User $user, Outlet $outlet, Product $product): void
    {
        if (! RoleScope::isBrandScoped($user)) {
            return;
        }

        if (! in_array($product->brand_id, RoleScope::manageableBrandIds($user), true)
            || $outlet->brand_id !== $product->brand_id) {
            abort(403, 'Produk atau outlet ini bukan bagian dari brand yang Anda kelola.');
        }
    }

    // ─── Categories ───────────────────────────────────────────────────────────

    public function indexCategories(Request $request): JsonResponse
    {
        $user = Auth::user();
        $brandFilter = $this->brandFilter($user);

        $query = Category::with(['children' => function ($q) use ($brandFilter) {
                if ($brandFilter !== null) {
                    $q->where(fn ($inner) => $inner->whereNull('brand_id')->orWhereIn('brand_id', $brandFilter));
                }
            }])
            ->where('organization_id', $user->organization_id)
            ->whereNull('parent_id') // root only
            ->orderBy('sort_order');

        if ($brandFilter !== null) {
            $query->where(fn ($q) => $q->whereNull('brand_id')->orWhereIn('brand_id', $brandFilter));
        }

        return response()->json(['data' => $query->get()]);
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'brand_id'   => ['nullable', 'integer', $this->orgExists('brands')],
            'name'       => 'required|string|max:100',
            'code'       => 'nullable|string|max:50',
            'parent_id'  => 'nullable|exists:categories,id',
            'image_url'  => 'nullable|url',
            'sort_order' => 'integer',
            'is_active'  => 'boolean',
        ]);

        $validated['brand_id'] = $this->resolveBrandId($user, $validated['brand_id'] ?? null);

        $orgId = $user->organization_id;
        $slug  = $this->catalogService->generateCategorySlug($validated['name'], $orgId);

        $category = Category::create(array_merge($validated, [
            'organization_id' => $orgId,
            'slug'            => $slug,
        ]));

        return response()->json(['data' => $category], 201);
    }

    public function updateCategory(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        $category = Category::where('organization_id', $user->organization_id)->findOrFail($id);

        $this->guardCategoryScope($user, $category);

        $validated = $request->validate([
            'brand_id'   => ['nullable', 'integer', $this->orgExists('brands')],
            'name'       => 'sometimes|string|max:100',
            'code'       => 'nullable|string|max:50',
            'parent_id'  => 'nullable|exists:categories,id',
            'image_url'  => 'nullable|url',
            'sort_order' => 'integer',
            'is_active'  => 'boolean',
        ]);

        if (array_key_exists('brand_id', $validated)) {
            $validated['brand_id'] = $this->resolveBrandId($user, $validated['brand_id']);
        }

        if (isset($validated['name']) && $validated['name'] !== $category->name) {
            $validated['slug'] = $this->catalogService->generateCategorySlug(
                $validated['name'], $user->organization_id, $id
            );
        }

        $category->update($validated);

        return response()->json(['data' => $category->fresh('children')]);
    }

    public function destroyCategory(int $id): JsonResponse
    {
        $user = Auth::user();
        $category = Category::where('organization_id', $user->organization_id)->findOrFail($id);

        $this->guardCategoryScope($user, $category);

        $category->delete();

        return response()->json(['message' => 'Kategori dihapus.']);
    }

    // ─── Products ─────────────────────────────────────────────────────────────

    public function indexProducts(Request $request): JsonResponse
    {
        $user = Auth::user();
        $brandFilter = $this->brandFilter($user);

        $query = Product::with(['brand', 'category', 'variants'])
            ->where('organization_id', $user->organization_id)
            ->when($brandFilter !== null, fn ($q) => $q->where(
                fn ($inner) => $inner->whereNull('brand_id')->orWhereIn('brand_id', $brandFilter)
            ))
            ->when($request->brand_id, fn($q) => $q->where('brand_id', $request->brand_id))
            ->when($request->category_id, fn($q) => $q->where('category_id', $request->category_id))
            ->when($request->search, fn($q) => $q->where(function ($q) use ($request) {
                $s = mb_strtolower($request->search);
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$s}%"])
                  ->orWhereRaw('LOWER(sku) LIKE ?', ["%{$s}%"])
                  ->orWhereRaw('LOWER(barcode) LIKE ?', ["%{$s}%"]);
            }))
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->orderBy('name');

        return response()->json(
            $query->paginate(min((int) $request->query('per_page', 50), 200))
        );
    }

    public function showProduct(int $id): JsonResponse
    {
        $user = Auth::user();
        $product = Product::with(['brand', 'category', 'variants', 'modifierGroups.options'])
            ->where('organization_id', $user->organization_id)
            ->findOrFail($id);

        $this->guardProductScope($user, $product);

        return response()->json(['data' => $product]);
    }

    public function storeProduct(Request $request): JsonResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'brand_id'            => ['nullable', 'integer', $this->orgExists('brands')],
            'category_id'         => 'nullable|exists:categories,id',
            'name'                => 'required|string|max:150',
            'sku'                 => 'required|string|unique:products,sku',
            'barcode'             => 'nullable|string|unique:products,barcode',
            'description'         => 'nullable|string',
            'type'                => 'in:STANDARD,VARIANT_PARENT,COMBO,INGREDIENT',
            'base_cost'           => 'numeric|min:0',
            'base_price'          => 'required|numeric|min:0',
            'unit'                => 'string|max:20',
            'image_url'           => 'nullable|string|max:500',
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

        $validated['brand_id'] = $this->resolveBrandId($user, $validated['brand_id'] ?? null);
        $this->guardCategoryForProduct($user, $validated['category_id'] ?? null);
        $this->guardModifierGroupsForProduct($user, $validated['modifier_group_ids'] ?? []);

        $validated['organization_id'] = $user->organization_id;
        $product = $this->catalogService->upsertProduct($validated);

        return response()->json(['data' => $product], 201);
    }

    public function updateProduct(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        $product = Product::where('organization_id', $user->organization_id)->findOrFail($id);

        $this->guardProductScope($user, $product);

        $validated = $request->validate([
            'brand_id'            => ['nullable', 'integer', $this->orgExists('brands')],
            'category_id'         => 'nullable|exists:categories,id',
            'name'                => 'sometimes|string|max:150',
            'sku'                 => "sometimes|string|unique:products,sku,{$id}",
            'barcode'             => "nullable|string|unique:products,barcode,{$id}",
            'description'         => 'nullable|string',
            'type'                => 'in:STANDARD,VARIANT_PARENT,COMBO,INGREDIENT',
            'base_cost'           => 'numeric|min:0',
            'base_price'          => 'numeric|min:0',
            'unit'                => 'string|max:20',
            'image_url'           => 'nullable|string|max:500',
            'is_track_stock'      => 'boolean',
            'tax_included'        => 'boolean',
            'is_active'           => 'boolean',
            'modifier_group_ids'  => 'array',
            'modifier_group_ids.*' => 'exists:modifier_groups,id',
            'variants'            => 'array',
        ]);

        if (array_key_exists('brand_id', $validated)) {
            $validated['brand_id'] = $this->resolveBrandId($user, $validated['brand_id']);
        }

        if (array_key_exists('category_id', $validated)) {
            $this->guardCategoryForProduct($user, $validated['category_id']);
        }

        if (array_key_exists('modifier_group_ids', $validated)) {
            $this->guardModifierGroupsForProduct($user, $validated['modifier_group_ids']);
        }

        $updated = $this->catalogService->upsertProduct($validated, $product);

        return response()->json(['data' => $updated]);
    }

    public function uploadProductImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $path = $request->file('image')->store('products', 'public');
        $url = asset('storage/' . $path);

        return response()->json([
            'success' => true,
            'data' => [
                'image_url' => $url,
                'path' => $path,
            ],
        ]);
    }

    public function destroyProduct(int $id): JsonResponse
    {
        $user = Auth::user();
        $product = Product::where('organization_id', $user->organization_id)->findOrFail($id);

        $this->guardProductScope($user, $product);

        $product->delete();

        return response()->json(['message' => 'Produk dihapus.']);
    }

    // ─── Modifier Groups ──────────────────────────────────────────────────────

    public function indexModifierGroups(): JsonResponse
    {
        $user = Auth::user();
        $brandFilter = $this->brandFilter($user);

        $groups = ModifierGroup::with(['options', 'brand'])
            ->where('organization_id', $user->organization_id)
            ->when($brandFilter !== null, fn ($q) => $q->where(
                fn ($inner) => $inner->whereNull('brand_id')->orWhereIn('brand_id', $brandFilter)
            ))
            ->get();

        return response()->json(['data' => $groups]);
    }

    public function storeModifierGroup(Request $request): JsonResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'brand_id'      => ['nullable', 'integer', $this->orgExists('brands')],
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
            [
                'organization_id' => $user->organization_id,
                'brand_id' => $this->resolveBrandId($user, $validated['brand_id'] ?? null),
            ]
        ));

        if (!empty($validated['options'])) {
            $group->options()->createMany($validated['options']);
        }

        return response()->json(['data' => $group->load('options')], 201);
    }

    public function updateModifierGroup(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        $group = ModifierGroup::where('organization_id', $user->organization_id)->findOrFail($id);

        $this->guardModifierGroupScope($user, $group);

        $validated = $request->validate([
            'brand_id'      => ['nullable', 'integer', $this->orgExists('brands')],
            'name'          => 'sometimes|string|max:100',
            'min_selection' => 'integer|min:0',
            'max_selection' => 'integer|min:1',
            'is_required'   => 'boolean',
        ]);

        if (array_key_exists('brand_id', $validated)) {
            $validated['brand_id'] = $this->resolveBrandId($user, $validated['brand_id']);
        }

        $group->update($validated);

        return response()->json(['data' => $group->load('options')]);
    }

    public function destroyModifierGroup(int $id): JsonResponse
    {
        $user = Auth::user();
        $group = ModifierGroup::where('organization_id', $user->organization_id)->findOrFail($id);

        $this->guardModifierGroupScope($user, $group);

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
        $user = Auth::user();
        $organizationId = $user->organization_id;
        $product = Product::where('organization_id', $organizationId)->findOrFail($productId);

        $this->guardProductScope($user, $product);

        $outletQuery = Outlet::where('organization_id', $organizationId);

        // Brand Manager hanya melihat outlet brand produk tersebut.
        if (RoleScope::isBrandScoped($user)) {
            $outletQuery->where('brand_id', $product->brand_id);
        }

        $outlets = $outletQuery->orderBy('name')->get();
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

        $user = Auth::user();
        $organizationId = $user->organization_id;
        $outlet  = Outlet::where('organization_id', $organizationId)->findOrFail($outletId);
        $product = Product::where('organization_id', $organizationId)->findOrFail($productId);

        $this->guardOutletProductBrand($user, $outlet, $product);

        // ── PRD-02 BR-HQ-07/08: Override Policy Guard untuk custom_price ──────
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
        $outlet = Outlet::where('organization_id', $user->organization_id)->findOrFail($outletId);
        $product = Product::where('organization_id', $user->organization_id)->findOrFail($productId);

        if (! $user->canAccessOutlet($outletId)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki hak akses ke data cabang/outlet ini.',
                'error_code' => 'OUTLET_ACCESS_DENIED',
            ], 403);
        }

        $this->guardOutletProductBrand($user, $outlet, $product);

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
        $user = Auth::user();
        $brandFilter = $this->brandFilter($user);

        $products = Product::with('category')
            ->where('organization_id', $user->organization_id)
            ->when($brandFilter !== null, fn ($q) => $q->where(
                fn ($inner) => $inner->whereNull('brand_id')->orWhereIn('brand_id', $brandFilter)
            ))
            ->get();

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

        $user = Auth::user();
        $orgId = $user->organization_id;

        // Brand Manager mengimpor ke brand-nya; tanpa brand yang jelas, tolak
        // agar produk tidak jatuh menjadi katalog bersama.
        $importBrandId = null;
        if (RoleScope::isBrandScoped($user)) {
            $allowed = RoleScope::manageableBrandIds($user);
            if (count($allowed) !== 1) {
                return response()->json([
                    'message' => 'Tetapkan tepat satu brand untuk akun ini sebelum mengimpor produk.',
                ], 422);
            }
            $importBrandId = $allowed[0];
        }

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
                        ['organization_id' => $orgId, 'brand_id' => $importBrandId, 'name' => $categoryName],
                        [
                            'slug' => $this->catalogService->generateCategorySlug($categoryName, $orgId),
                            'is_active' => true,
                        ]
                    );
                    $categoryId = $cat->id;
                }

                Product::updateOrCreate(
                    ['organization_id' => $orgId, 'sku' => $sku],
                    [
                        'brand_id' => $importBrandId,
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
