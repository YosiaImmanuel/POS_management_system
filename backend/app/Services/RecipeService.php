<?php

namespace App\Services;

use App\Models\Recipe;

class RecipeService
{
    /**
     * Resolve the recipe for a product/variant.
     * Exact variant match first, then product-level (variant_id IS NULL).
     */
    public function resolveFor(int $productId, ?int $variantId): ?Recipe
    {
        if ($variantId) {
            $recipe = Recipe::with('ingredients.ingredientProduct')
                ->where('product_id', $productId)
                ->where('variant_id', $variantId)
                ->first();

            if ($recipe) {
                return $recipe;
            }
        }

        return Recipe::with('ingredients.ingredientProduct')
            ->where('product_id', $productId)
            ->whereNull('variant_id')
            ->first();
    }

    /**
     * Explode a list of order items into aggregated ingredient lines.
     *
     * @param array $orderItems Each: ['product_id' => int, 'variant_id' => ?int, 'quantity' => numeric]
     * @return array Each: ['ingredient_product_id' => int, 'total_quantity' => float, 'notes' => string]
     */
    public function explodeForItems(array $orderItems): array
    {
        $aggregated = [];

        foreach ($orderItems as $item) {
            $recipe = $this->resolveFor((int) $item['product_id'], $item['variant_id'] ?? null);
            if (!$recipe) {
                continue;
            }

            $portions = (float) $item['quantity'] / max((float) $recipe->yield_quantity, 0.001);

            foreach ($recipe->ingredients as $ingredient) {
                $key  = (int) $ingredient->ingredient_product_id;
                $qty  = $portions * (float) $ingredient->quantity * (1 + (float) $ingredient->waste_percentage / 100);
                $name = $recipe->product?->name ?? 'Produk';

                if (!isset($aggregated[$key])) {
                    $aggregated[$key] = [
                        'ingredient_product_id' => $key,
                        'total_quantity'        => 0.0,
                        'notes'                 => "BOM: {$name}",
                    ];
                }

                $aggregated[$key]['total_quantity'] += $qty;
            }
        }

        return array_values($aggregated);
    }

    /**
     * Estimated cost per portion based on ingredient base costs.
     */
    public function costPerPortion(Recipe $recipe): float
    {
        $total = 0;

        foreach ($recipe->ingredients as $ingredient) {
            $cost = (float) ($ingredient->ingredientProduct?->base_cost ?? 0);
            $total += $cost * (float) $ingredient->quantity * (1 + (float) $ingredient->waste_percentage / 100);
        }

        return round($total / max((float) $recipe->yield_quantity, 0.001), 2);
    }
}
