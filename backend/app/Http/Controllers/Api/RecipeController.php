<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Recipe;
use App\Services\RecipeService;
use App\Support\RoleScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RecipeController extends Controller
{
    public function __construct(
        private RecipeService $recipes,
    ) {}

    public function index(): JsonResponse
    {
        $recipes = $this->scopedRecipes()
            ->with(['product', 'variant', 'ingredients.ingredientProduct'])
            ->get();

        $recipes->each(fn (Recipe $recipe) => $recipe->setAttribute(
            'cost_per_portion',
            $this->recipes->costPerPortion($recipe)
        ));

        return response()->json(['data' => $recipes]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateRecipe($request);

        $this->assertProductInOrg($validated['product_id']);
        $this->assertUniqueRecipe($validated['product_id'], $validated['variant_id'] ?? null);

        $recipe = DB::transaction(function () use ($validated) {
            $recipe = Recipe::create([
                'product_id'     => $validated['product_id'],
                'variant_id'     => $validated['variant_id'] ?? null,
                'yield_quantity' => $validated['yield_quantity'],
                'notes'          => $validated['notes'] ?? null,
            ]);

            $this->syncIngredients($recipe, $validated['ingredients']);

            return $recipe;
        });

        return response()->json(['data' => $this->present($recipe), 'message' => 'Resep berhasil dibuat.'], 201);
    }

    public function show(int $id): JsonResponse
    {
        $recipe = $this->scopedRecipes()
            ->with(['product', 'variant', 'ingredients.ingredientProduct'])
            ->findOrFail($id);

        return response()->json(['data' => $this->present($recipe)]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $recipe = $this->scopedRecipes()->findOrFail($id);

        $validated = $this->validateRecipe($request);

        $this->assertProductInOrg($validated['product_id']);
        $this->assertUniqueRecipe($validated['product_id'], $validated['variant_id'] ?? null, $recipe->id);

        DB::transaction(function () use ($recipe, $validated) {
            $recipe->update([
                'product_id'     => $validated['product_id'],
                'variant_id'     => $validated['variant_id'] ?? null,
                'yield_quantity' => $validated['yield_quantity'],
                'notes'          => $validated['notes'] ?? null,
            ]);

            $this->syncIngredients($recipe, $validated['ingredients']);
        });

        return response()->json(['data' => $this->present($recipe), 'message' => 'Resep diperbarui.']);
    }

    public function destroy(int $id): JsonResponse
    {
        $recipe = $this->scopedRecipes()->findOrFail($id);
        $recipe->delete();

        return response()->json(['message' => 'Resep dihapus.']);
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function validateRecipe(Request $request): array
    {
        return $request->validate([
            'product_id'                     => 'required|integer',
            'variant_id'                     => 'nullable|integer|exists:product_variants,id',
            'yield_quantity'                 => 'required|numeric|min:0.001',
            'notes'                          => 'nullable|string',
            'ingredients'                    => 'required|array|min:1',
            'ingredients.*.ingredient_product_id' => 'required|integer|distinct',
            'ingredients.*.quantity'         => 'required|numeric|min:0.001',
            'ingredients.*.unit'             => 'required|string|max:20',
            'ingredients.*.waste_percentage' => 'nullable|numeric|min:0|max:100',
        ]);
    }

    private function scopedRecipes()
    {
        $user = Auth::user();

        return Recipe::whereHas('product', function ($q) use ($user) {
            $q->where('organization_id', $user->organization_id);

            // Brand Manager hanya melihat resep produk brand-nya.
            if (RoleScope::isBrandScoped($user)) {
                $q->whereIn('brand_id', RoleScope::manageableBrandIds($user));
            }
        });
    }

    /**
     * @param  bool  $allowShared  Bahan baku boleh berasal dari katalog bersama (brand_id NULL).
     */
    private function assertProductInOrg(int $productId, bool $allowShared = false): void
    {
        $user = Auth::user();

        $product = \App\Models\Product::where('organization_id', $user->organization_id)
            ->findOrFail($productId);

        if (! RoleScope::isBrandScoped($user)) {
            return;
        }

        $allowed = RoleScope::manageableBrandIds($user);
        $inScope = in_array($product->brand_id, $allowed, true)
            || ($allowShared && $product->brand_id === null);

        abort_unless($inScope, 403, 'Produk ini bukan bagian dari brand yang Anda kelola.');
    }

    private function assertUniqueRecipe(int $productId, ?int $variantId, ?int $exceptId = null): void
    {
        $exists = Recipe::where('product_id', $productId)
            ->where('variant_id', $variantId)
            ->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))
            ->exists();

        if ($exists) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'product_id' => 'Resep untuk produk/varian ini sudah ada.',
            ]);
        }
    }

    private function syncIngredients(Recipe $recipe, array $ingredients): void
    {
        $recipe->ingredients()->delete();

        foreach ($ingredients as $ingredient) {
            $this->assertProductInOrg($ingredient['ingredient_product_id'], allowShared: true);

            $recipe->ingredients()->create([
                'ingredient_product_id' => $ingredient['ingredient_product_id'],
                'quantity'              => $ingredient['quantity'],
                'unit'                  => $ingredient['unit'],
                'waste_percentage'      => $ingredient['waste_percentage'] ?? 0,
            ]);
        }
    }

    private function present(Recipe $recipe): Recipe
    {
        $recipe = $recipe->fresh(['product', 'variant', 'ingredients.ingredientProduct']);
        $recipe->setAttribute('cost_per_portion', $this->recipes->costPerPortion($recipe));

        return $recipe;
    }
}
