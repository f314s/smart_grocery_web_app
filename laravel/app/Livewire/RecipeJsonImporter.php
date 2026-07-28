<?php

namespace App\Livewire;

use App\Models\Product;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * JSON upload + per-recipe validation + upsert pipeline for recipes.
 *
 * Design choices (mirroring App\Livewire\CsvImporter):
 *
 * 1. Per-recipe validation, NOT a transaction-wide abort. Valid recipes
 *    still land in the database when others are malformed.
 *
 * 2. Hard upload caps (enforced in `rules()` and re-checked in `import()`):
 *      - MIME must be one of application/json, text/plain (some
 *        browsers report JSON uploads as text/plain).
 *      - Size <= 1 MB (1_048_576 bytes).
 *
 * 3. Top-level shape check: file must decode to an object with a
 *    `recipes` array. Missing or wrong type → reject the WHOLE upload.
 *
 * 4. Recipe-level rules:
 *      - slug: non-empty
 *      - name_en: non-empty (defaults to slug if missing)
 *      - base_servings: positive integer (defaults to 4)
 *      - ingredients: array (can be empty)
 *
 * 5. Ingredient-level rules:
 *      - name_en: must resolve to a Product row in the catalog.
 *        Missing products are skipped (warned) — NOT a hard error, so
 *        a partially seeded catalog can still import the rest of the
 *        recipe intact. Mirrors RecipeSeeder behavior.
 *      - quantity_in_base_unit: numeric, > 0
 *      - scaling_mode ∈ {linear, fixed, step} (defaults to linear)
 *      - sort_order: integer (defaults to position in array + 1)
 *
 * 6. Upsert by slug. Each recipe is tagged `inserted` or `updated`; a
 *    missing-product ingredient is tagged `skipped_missing_product`
 *    and excluded from the success count.
 */
#[Layout('layouts.app')]
class RecipeJsonImporter extends Component
{
    use WithFileUploads;

    /** Maximum upload size in bytes (1 MB). */
    public const MAX_BYTES = 1_048_576;

    /** Allowed MIME types for a JSON file. */
    public const ALLOWED_MIMES = [
        'application/json',
        'text/plain',
        'text/json',
    ];

    /** Allowed values for the scaling_mode field. */
    public const SCALING_MODES = ['linear', 'fixed', 'step'];

    /** The uploaded file. Validated by Livewire against rules() below. */
    #[Rule('required|file|max:1024')]
    public $json;

    /**
     * Summarised results from the last import attempt.
     *
     * @var array{recipes_inserted:int,recipes_updated:int,ingredients_inserted:int,errors:array<int,array<string,mixed>>,skipped_missing_products:int}|null
     */
    public ?array $summary = null;

    /** Whole-file error (e.g., malformed JSON, missing `recipes` key). */
    public ?string $fileError = null;

    public function rules(): array
    {
        return [
            'json' => ['required', 'file', 'max:1024', 'mimes:json,txt'],
        ];
    }

    protected function messages(): array
    {
        return [
            'json.required' => 'Pick a JSON file to upload.',
            'json.file' => 'That upload is not a file.',
            'json.max' => 'JSON is too large (max 1 MB).',
            'json.mimes' => 'Only .json or .txt files are accepted.',
        ];
    }

    /**
     * Process the upload.
     *
     * Flow:
     *   1. Re-check MIME / size in PHP (Livewire's `mimes` rule uses
     *      the extension, not the sniffed MIME).
     *   2. Decode the JSON. Reject if malformed or missing `recipes`.
     *   3. For each recipe: validate + upsert; on failure, collect.
     *   4. Build the summary and dispatch an alert.
     */
    public function import(): void
    {
        $this->fileError = null;
        $this->summary = null;

        // 1. Validate the upload itself.
        try {
            $this->validate();
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->fileError = collect($e->errors())->flatten()->first() ?? 'Invalid upload.';

            return;
        }

        $file = $this->json;
        $realPath = $file?->getRealPath();

        if (! $realPath || ! file_exists($realPath)) {
            $this->fileError = 'Uploaded file could not be read.';

            return;
        }

        if (filesize($realPath) > self::MAX_BYTES) {
            $this->fileError = 'JSON is too large (max 1 MB).';

            return;
        }

        $mime = $file->getMimeType() ?? 'application/octet-stream';
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            $this->fileError = "Unsupported file type ({$mime}). Upload a JSON file.";

            return;
        }

        // 2. Decode + top-level shape check.
        $raw = file_get_contents($realPath);
        if ($raw === false || $raw === '') {
            $this->fileError = 'JSON file is empty or unreadable.';

            return;
        }

        $data = json_decode($raw, true);
        if (! is_array($data) || ! isset($data['recipes']) || ! is_array($data['recipes'])) {
            $this->fileError = 'JSON is missing a top-level "recipes" array.';

            return;
        }

        // Pre-fetch the product catalog keyed by name_en so we do not
        // issue one SELECT per ingredient.
        $productsByName = Product::query()
            ->get(['id', 'name_en'])
            ->keyBy('name_en');

        // 3. Per-recipe validation + upsert.
        $recipesInserted = 0;
        $recipesUpdated = 0;
        $ingredientsInserted = 0;
        $skippedMissingProducts = 0;
        $recipeErrors = [];

        foreach ($data['recipes'] as $recipeIndex => $recipeData) {
            $recipeErrorsForThisOne = $this->validateRecipe($recipeData, $recipeIndex);

            if (! empty($recipeErrorsForThisOne)) {
                $recipeErrors[] = [
                    'index' => $recipeIndex,
                    'slug' => is_array($recipeData) ? ($recipeData['slug'] ?? null) : null,
                    'errors' => $recipeErrorsForThisOne,
                ];
                continue;
            }

            $slug = trim((string) $recipeData['slug']);
            $existing = Recipe::query()->where('slug', $slug)->exists();

            $recipe = Recipe::updateOrCreate(
                ['slug' => $slug],
                [
                    'name_en' => trim((string) ($recipeData['name_en'] ?? $slug)),
                    'description' => $recipeData['description'] ?? null,
                    'base_servings' => (int) ($recipeData['base_servings'] ?? 4),
                ],
            );

            $existing ? $recipesUpdated++ : $recipesInserted++;

            // Reset ingredient list for this recipe so a stale entry
            // that is no longer in the JSON does not linger.
            RecipeIngredient::where('recipe_id', $recipe->id)->delete();

            $ingredients = $recipeData['ingredients'] ?? [];
            if (! is_array($ingredients)) {
                continue;
            }

            $sortOrder = 0;
            foreach ($ingredients as $ingredientData) {
                $sortOrder++;

                if (! is_array($ingredientData)) {
                    continue;
                }

                $productName = trim((string) ($ingredientData['name_en'] ?? ''));
                if ($productName === '') {
                    continue;
                }

                $product = $productsByName->get($productName);
                if ($product === null) {
                    Log::warning("RecipeJsonImporter: ingredient '{$productName}' referenced by recipe '{$slug}' not found in products table. Skipping.");
                    $skippedMissingProducts++;
                    continue;
                }

                $scalingMode = (string) ($ingredientData['scaling_mode'] ?? 'linear');
                if (! in_array($scalingMode, self::SCALING_MODES, true)) {
                    // Defensive — already caught by validateRecipe(), but
                    // keep the importer robust against caller oversight.
                    $scalingMode = 'linear';
                }

                RecipeIngredient::create([
                    'recipe_id' => $recipe->id,
                    'product_id' => $product->id,
                    'quantity_in_base_unit' => (string) ($ingredientData['quantity_in_base_unit'] ?? 0),
                    'scaling_mode' => $scalingMode,
                    'sort_order' => (int) ($ingredientData['sort_order'] ?? $sortOrder),
                ]);

                $ingredientsInserted++;
            }
        }

        $this->summary = [
            'recipes_inserted' => $recipesInserted,
            'recipes_updated' => $recipesUpdated,
            'ingredients_inserted' => $ingredientsInserted,
            'errors' => $recipeErrors,
            'skipped_missing_products' => $skippedMissingProducts,
        ];

        // Reset the file input so the user can upload again cleanly.
        $this->reset('json');

        $this->dispatch('recipe-imported', summary: $this->summary);
    }

    /**
     * Validate a single recipe and return a list of error messages.
     * An empty array means the recipe is good.
     *
     * @param  mixed  $recipeData
     * @return array<int,string>
     */
    private function validateRecipe(mixed $recipeData, int $index): array
    {
        $errors = [];

        if (! is_array($recipeData)) {
            return ["recipes[{$index}] must be an object."];
        }

        // slug
        $slug = $recipeData['slug'] ?? null;
        if ($slug === null || (is_string($slug) && trim($slug) === '')) {
            $errors[] = 'slug is required.';
        }

        // name_en (optional, defaults to slug in upsert, so warn only)
        $nameEn = $recipeData['name_en'] ?? null;
        if ($nameEn !== null && (! is_string($nameEn) || trim($nameEn) === '')) {
            $errors[] = 'name_en, if provided, must be a non-empty string.';
        }

        // base_servings (optional, defaults to 4 in upsert)
        if (isset($recipeData['base_servings'])) {
            $bs = $recipeData['base_servings'];
            if (! is_int($bs) || $bs < 1) {
                $errors[] = 'base_servings must be a positive integer.';
            }
        }

        // ingredients
        $ingredients = $recipeData['ingredients'] ?? [];
        if (! is_array($ingredients)) {
            $errors[] = 'ingredients must be an array.';
        } else {
            foreach ($ingredients as $i => $ingredientData) {
                if (! is_array($ingredientData)) {
                    $errors[] = "ingredients[{$i}] must be an object.";
                    continue;
                }

                $nameEn = $ingredientData['name_en'] ?? null;
                if ($nameEn === null || (is_string($nameEn) && trim($nameEn) === '')) {
                    $errors[] = "ingredients[{$i}].name_en is required.";
                }

                $qty = $ingredientData['quantity_in_base_unit'] ?? null;
                if ($qty === null || ! is_numeric($qty) || (float) $qty <= 0) {
                    $errors[] = "ingredients[{$i}].quantity_in_base_unit must be a positive number.";
                }

                if (isset($ingredientData['scaling_mode'])) {
                    $sm = (string) $ingredientData['scaling_mode'];
                    if (! in_array($sm, self::SCALING_MODES, true)) {
                        $errors[] = "ingredients[{$i}].scaling_mode '{$sm}' is not allowed (use " . implode(', ', self::SCALING_MODES) . ').';
                    }
                }

                if (isset($ingredientData['sort_order']) && ! is_int($ingredientData['sort_order'])) {
                    $errors[] = "ingredients[{$i}].sort_order must be an integer.";
                }
            }
        }

        return $errors;
    }

    public function render(): View
    {
        return view('livewire.recipe-json-importer');
    }
}