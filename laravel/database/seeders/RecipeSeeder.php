<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;

/**
 * Seeds the BD recipe book from database/seeds/data/recipes.json.
 *
 * Idempotency:
 *   - Each recipe is upserted by its `slug` (unique key). Re-running
 *     refreshes name_en / description / base_servings and rebuilds the
 *     full set of ingredients for that recipe (delete-then-insert on
 *     recipe_ingredients with FK ON DELETE CASCADE would also work, but
 *     direct delete here keeps the operation explicit and avoids hidden
 *     cascades during seed).
 *
 * Ingredient resolution:
 *   - Each ingredient references a product by `name_en`. We resolve to
 *     `products.id` and upsert the recipe_ingredients row on the
 *     `(recipe_id, product_id)` composite unique key.
 *   - If a referenced product is missing we DO NOT throw — we log a
 *     warning and skip that one ingredient. This keeps a partial catalog
 *     from crashing the seeder, while the rest of the recipe still lands.
 */
class RecipeSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeds/data/recipes.json');

        if (! is_readable($path)) {
            $this->command->error("RecipeSeeder: JSON not found at {$path}");

            return;
        }

        $raw = file_get_contents($path);
        if ($raw === false) {
            $this->command->error("RecipeSeeder: failed to read {$path}");

            return;
        }

        $data = json_decode($raw, true);
        if (! is_array($data) || ! isset($data['recipes']) || ! is_array($data['recipes'])) {
            $this->command->error('RecipeSeeder: recipes.json is malformed (missing "recipes" array).');

            return;
        }

        // Pre-fetch the product catalog keyed by name_en so we do not issue
        // one SELECT per ingredient.
        $productsByName = Product::query()
            ->get(['id', 'name_en'])
            ->keyBy('name_en');

        $recipeCount = 0;
        $ingredientCount = 0;
        $skippedIngredients = 0;

        foreach ($data['recipes'] as $recipeData) {
            $slug = trim((string) ($recipeData['slug'] ?? ''));
            if ($slug === '') {
                $this->command->warn('RecipeSeeder: skipping recipe with empty slug.');
                continue;
            }

            $recipe = Recipe::updateOrCreate(
                ['slug' => $slug],
                [
                    'name_en' => trim((string) ($recipeData['name_en'] ?? $slug)),
                    'description' => $recipeData['description'] ?? null,
                    'base_servings' => (int) ($recipeData['base_servings'] ?? 4),
                ],
            );

            $recipeCount++;

            // Reset ingredient list for this recipe so a stale entry that
            // is no longer in the JSON does not linger after a refresh.
            RecipeIngredient::where('recipe_id', $recipe->id)->delete();

            $ingredients = $recipeData['ingredients'] ?? [];
            if (! is_array($ingredients) || $ingredients === []) {
                $this->command->warn("RecipeSeeder: recipe '{$slug}' has no ingredients.");
                continue;
            }

            foreach ($ingredients as $ingredient) {
                $productName = trim((string) ($ingredient['name_en'] ?? ''));
                if ($productName === '') {
                    continue;
                }

                $product = $productsByName->get($productName);
                if ($product === null) {
                    Log::warning("RecipeSeeder: ingredient '{$productName}' referenced by recipe '{$slug}' not found in products table. Skipping.");
                    $this->command->warn("RecipeSeeder: missing product '{$productName}' for recipe '{$slug}' — skipped.");
                    $skippedIngredients++;
                    continue;
                }

                RecipeIngredient::updateOrCreate(
                    [
                        'recipe_id' => $recipe->id,
                        'product_id' => $product->id,
                    ],
                    [
                        'quantity_in_base_unit' => (string) ($ingredient['quantity_in_base_unit'] ?? 0),
                        'scaling_mode' => (string) ($ingredient['scaling_mode'] ?? 'linear'),
                        'sort_order' => (int) ($ingredient['sort_order'] ?? 0),
                    ],
                );

                $ingredientCount++;
            }
        }

        $this->command->info("RecipeSeeder: {$recipeCount} recipes, {$ingredientCount} ingredients populated, {$skippedIngredients} missing-product references skipped.");
    }
}
