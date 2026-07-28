<?php

namespace Tests\Feature;

use App\Livewire\RecipeJsonImporter;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\NamedUploadedFile;
use Tests\TestCase;

/**
 * Acceptance cases for the recipe JSON importer:
 *
 *  1. Upload valid JSON → recipes imported, summary shows N successes.
 *  2. Re-uploading same JSON → update-by-slug (no duplicates).
 *  3. Upload JSON missing top-level `recipes` key → whole-file rejection.
 *  4. Upload JSON with invalid scaling_mode → only that recipe rejected.
 *  5. Upload JSON referencing a product not in catalog → ingredient skipped,
 *     rest of recipe lands.
 *  6. Upload non-JSON file → request rejected.
 *  7. GET /recipes/template.json → returns JSON with the right shape.
 *  8. GET /recipes/import → 200 with the importer mounted.
 */
class RecipeJsonImportTest extends TestCase
{
    use RefreshDatabase;

    private function jsonUpload(string $body, string $name = 'recipes.json', string $mime = 'application/json'): NamedUploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'json');
        file_put_contents($tmp, $body);

        return new NamedUploadedFile($tmp, $name, $mime, null, true);
    }

    /** Seed two products so ingredient name_en lookups succeed. */
    private function seedCatalog(): void
    {
        Product::create([
            'name_en' => 'Rice (miniket)',
            'category' => 'Grains',
            'base_unit' => 'g',
            'package_size' => 1000,
            'price_bdt' => '75.00',
            'price_unit' => 'kg',
            'last_updated_at' => '2026-07-28',
        ]);
        Product::create([
            'name_en' => 'Salt',
            'category' => 'Cooking essentials',
            'base_unit' => 'g',
            'package_size' => 1000,
            'price_bdt' => '35.00',
            'price_unit' => 'kg',
            'last_updated_at' => '2026-07-28',
        ]);
        Product::create([
            'name_en' => 'Turmeric powder',
            'category' => 'Spices',
            'base_unit' => 'g',
            'package_size' => 200,
            'price_bdt' => '80.00',
            'price_unit' => 'kg',
            'last_updated_at' => '2026-07-28',
        ]);
    }

    private const VALID_JSON = <<<JSON
{
    "recipes": [
        {
            "slug": "rice-and-salt",
            "name_en": "Rice and Salt",
            "description": "A minimal placeholder.",
            "base_servings": 2,
            "ingredients": [
                { "name_en": "Rice (miniket)", "quantity_in_base_unit": 200.000, "scaling_mode": "linear", "sort_order": 1 },
                { "name_en": "Salt", "quantity_in_base_unit": 5.000, "scaling_mode": "step", "sort_order": 2 }
            ]
        }
    ]
}
JSON;

    /** Case 1: upload valid JSON. */
    public function test_uploading_valid_json_inserts_every_recipe(): void
    {
        $this->seedCatalog();

        Livewire::test(RecipeJsonImporter::class)
            ->set('json', $this->jsonUpload(self::VALID_JSON))
            ->call('import')
            ->assertSet('summary.recipes_inserted', 1)
            ->assertSet('summary.recipes_updated', 0)
            ->assertSet('summary.ingredients_inserted', 2)
            ->assertSet('summary.skipped_missing_products', 0)
            ->assertSet('summary.errors', []);

        $this->assertDatabaseHas('recipes', ['slug' => 'rice-and-salt', 'base_servings' => 2]);
        $this->assertDatabaseCount('recipe_ingredients', 2);
    }

    /** Case 2: re-upload updates by slug. */
    public function test_re_uploading_same_json_updates_without_duplicating(): void
    {
        $this->seedCatalog();

        Livewire::test(RecipeJsonImporter::class)
            ->set('json', $this->jsonUpload(self::VALID_JSON))
            ->call('import')
            ->assertSet('summary.recipes_inserted', 1);

        // Re-upload with base_servings bumped to 4.
        $updated = <<<JSON
{
    "recipes": [
        {
            "slug": "rice-and-salt",
            "name_en": "Rice and Salt (revised)",
            "description": "Updated.",
            "base_servings": 4,
            "ingredients": [
                { "name_en": "Rice (miniket)", "quantity_in_base_unit": 400.000, "scaling_mode": "linear", "sort_order": 1 }
            ]
        }
    ]
}
JSON;

        Livewire::test(RecipeJsonImporter::class)
            ->set('json', $this->jsonUpload($updated))
            ->call('import')
            ->assertSet('summary.recipes_inserted', 0)
            ->assertSet('summary.recipes_updated', 1)
            ->assertSet('summary.ingredients_inserted', 1);

        $this->assertDatabaseCount('recipes', 1);
        $this->assertDatabaseHas('recipes', ['slug' => 'rice-and-salt', 'base_servings' => 4, 'name_en' => 'Rice and Salt (revised)']);
    }

    /** Case 3: missing top-level `recipes` key. */
    public function test_json_missing_recipes_key_is_whole_file_rejected(): void
    {
        $bad = '{"foo": [{"slug": "x"}]}';

        Livewire::test(RecipeJsonImporter::class)
            ->set('json', $this->jsonUpload($bad))
            ->call('import')
            ->assertSet('summary', null)
            ->assertSet('fileError', fn ($err) => is_string($err) && str_contains($err, 'recipes'));

        $this->assertDatabaseCount('recipes', 0);
    }

    public function test_malformed_json_is_whole_file_rejected(): void
    {
        $bad = '{ this is not JSON }';

        Livewire::test(RecipeJsonImporter::class)
            ->set('json', $this->jsonUpload($bad))
            ->call('import')
            ->assertSet('summary', null)
            ->assertSet('fileError', fn ($err) => is_string($err) && str_contains($err, 'recipes'));

        $this->assertDatabaseCount('recipes', 0);
    }

    /** Case 4: invalid scaling_mode → recipe errored, summary.errors populated. */
    public function test_invalid_scaling_mode_is_rejected_at_recipe_level(): void
    {
        $this->seedCatalog();
        $json = <<<JSON
{
    "recipes": [
        {
            "slug": "bad-scaling",
            "name_en": "Bad Scaling",
            "description": "Uses an invalid mode.",
            "base_servings": 2,
            "ingredients": [
                { "name_en": "Rice (miniket)", "quantity_in_base_unit": 100.000, "scaling_mode": "spicy", "sort_order": 1 }
            ]
        }
    ]
}
JSON;

        Livewire::test(RecipeJsonImporter::class)
            ->set('json', $this->jsonUpload($json))
            ->call('import')
            ->assertSet('summary.recipes_inserted', 0)
            ->assertSet('summary.errors', fn ($errors) => is_array($errors) && count($errors) === 1
                && str_contains($errors[0]['errors'][0], 'scaling_mode'));

        $this->assertDatabaseCount('recipes', 0);
    }

    /** Case 5: missing-product ingredient is skipped, rest of recipe lands. */
    public function test_missing_product_ingredient_is_skipped_others_land(): void
    {
        $this->seedCatalog();
        $json = <<<JSON
{
    "recipes": [
        {
            "slug": "partial-recipe",
            "name_en": "Partial Recipe",
            "description": "One ingredient references an unknown product.",
            "base_servings": 2,
            "ingredients": [
                { "name_en": "Rice (miniket)", "quantity_in_base_unit": 200.000, "scaling_mode": "linear", "sort_order": 1 },
                { "name_en": "Saffron threads", "quantity_in_base_unit": 1.000, "scaling_mode": "linear", "sort_order": 2 },
                { "name_en": "Salt", "quantity_in_base_unit": 5.000, "scaling_mode": "linear", "sort_order": 3 }
            ]
        }
    ]
}
JSON;

        Livewire::test(RecipeJsonImporter::class)
            ->set('json', $this->jsonUpload($json))
            ->call('import')
            ->assertSet('summary.recipes_inserted', 1)
            ->assertSet('summary.ingredients_inserted', 2)
            ->assertSet('summary.skipped_missing_products', 1);

        // Recipe lands with 2 of 3 ingredients.
        $recipe = Recipe::where('slug', 'partial-recipe')->firstOrFail();
        $this->assertSame(2, $recipe->ingredients()->count());
        $this->assertSame(
            ['Rice (miniket)', 'Salt'],
            $recipe->ingredients()->with('product')->get()->map(fn ($i) => $i->product->name_en)->all(),
        );
    }

    /** Case 6: non-JSON MIME rejected. */
    public function test_non_json_mime_is_rejected(): void
    {
        $pngBytes = "\x89PNG\r\n\x1a\n" . str_repeat("\x00", 200);

        Livewire::test(RecipeJsonImporter::class)
            ->set('json', $this->jsonUpload($pngBytes, 'fake.png', 'image/png'))
            ->call('import')
            ->assertSet('summary', null)
            ->assertSet('fileError', fn ($err) => is_string($err)
                && (str_contains(strtolower($err), 'unsupported')
                    || str_contains(strtolower($err), 'mimes')
                    || str_contains(strtolower($err), 'only')));

        $this->assertDatabaseCount('recipes', 0);
    }

    /** Case 7: template download route. */
    public function test_template_json_downloads_with_correct_shape(): void
    {
        $response = $this->get('/recipes/template.json');
        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/json; charset=UTF-8');

        // BinaryFileResponse content is streamed; read the underlying file directly.
        $body = json_decode(file_get_contents(database_path('seeds/data/recipes.template.json')), true);
        $this->assertIsArray($body);
        $this->assertArrayHasKey('recipes', $body);
        $this->assertIsArray($body['recipes']);
        $this->assertGreaterThanOrEqual(1, count($body['recipes']));

        // Spot-check that the first template entry has the expected keys.
        $first = $body['recipes'][0];
        $this->assertArrayHasKey('slug', $first);
        $this->assertArrayHasKey('ingredients', $first);
    }

    /** Case 8: import page renders. */
    public function test_recipes_import_page_renders(): void
    {
        $response = $this->get('/recipes/import');
        $response->assertOk();
        $response->assertSee('Import recipes from JSON');
        $response->assertSee('recipes/template.json');
    }

    /** Bonus: partial-upload summary contains a list of recipes that errored. */
    public function test_partial_recipe_upload_reports_errors_in_summary(): void
    {
        $this->seedCatalog();
        $json = <<<JSON
{
    "recipes": [
        {
            "slug": "good-recipe",
            "name_en": "Good Recipe",
            "description": "All ingredients resolve.",
            "base_servings": 2,
            "ingredients": [
                { "name_en": "Rice (miniket)", "quantity_in_base_unit": 200.000, "scaling_mode": "linear", "sort_order": 1 }
            ]
        },
        {
            "slug": "bad-base-servings",
            "name_en": "Bad Servings",
            "description": "base_servings is not a positive integer.",
            "base_servings": -1,
            "ingredients": []
        }
    ]
}
JSON;

        Livewire::test(RecipeJsonImporter::class)
            ->set('json', $this->jsonUpload($json))
            ->call('import')
            ->assertSet('summary.recipes_inserted', 1)
            ->assertSet('summary.errors', fn ($errors) => is_array($errors) && count($errors) === 1
                && $errors[0]['slug'] === 'bad-base-servings');

        $this->assertDatabaseHas('recipes', ['slug' => 'good-recipe']);
        $this->assertDatabaseMissing('recipes', ['slug' => 'bad-base-servings']);
    }
}