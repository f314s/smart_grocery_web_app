<?php

namespace Tests\Feature;

use App\Livewire\RecipePlanner;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\RecipeIngredient;
use App\Services\FastApiException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Acceptance cases (plan §6 RecipePlannerTest):
 *
 *  - GET /recipes/plan renders 200.
 *  - Dropdown lists only recipes with >= 1 ingredient.
 *  - Submitting a valid recipe + people produces a scaled list + total.
 *  - FastAPI 404 surfaces the `detail` message instead of 500.
 *  - Validation: empty recipe / zero / negative people → inline error.
 */
class RecipePlannerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed a recipe with 3 ingredients.
        $rice = Product::create([
            'name_en' => 'Rice (miniket)',
            'category' => 'Grains',
            'base_unit' => 'g',
            'price_bdt' => 75.00,
            'price_unit' => 'kg',
            'last_updated_at' => '2026-07-28',
        ]);
        $onion = Product::create([
            'name_en' => 'Onion (local)',
            'category' => 'Vegetables',
            'base_unit' => 'g',
            'price_bdt' => 60.00,
            'price_unit' => 'kg',
            'last_updated_at' => '2026-07-28',
        ]);
        $ghee = Product::create([
            'name_en' => 'Ghee',
            'category' => 'Cooking essentials',
            'base_unit' => 'g',
            'price_bdt' => 1800.00,
            'price_unit' => 'kg',
            'last_updated_at' => '2026-07-28',
        ]);

        $this->recipe = Recipe::create([
            'slug' => 'chicken-biryani',
            'name_en' => 'Chicken Biryani',
            'base_servings' => 4,
        ]);

        RecipeIngredient::create([
            'recipe_id' => $this->recipe->id,
            'product_id' => $rice->id,
            'quantity_in_base_unit' => 600,
            'scaling_mode' => 'linear',
            'sort_order' => 1,
        ]);
        RecipeIngredient::create([
            'recipe_id' => $this->recipe->id,
            'product_id' => $onion->id,
            'quantity_in_base_unit' => 300,
            'scaling_mode' => 'linear',
            'sort_order' => 2,
        ]);
        RecipeIngredient::create([
            'recipe_id' => $this->recipe->id,
            'product_id' => $ghee->id,
            'quantity_in_base_unit' => 100,
            'scaling_mode' => 'fixed',
            'sort_order' => 3,
        ]);

        // Also create a recipe with NO ingredients — must NOT appear.
        Recipe::create([
            'slug' => 'orphan-recipe',
            'name_en' => 'Orphan',
            'base_servings' => 2,
        ]);
    }

    private Recipe $recipe;

    public function test_recipes_plan_page_renders_ok(): void
    {
        $this->get('/recipes/plan')->assertOk();
    }

    public function test_dropdown_lists_only_recipes_with_ingredients(): void
    {
        $component = Livewire::test(RecipePlanner::class)->instance();
        $slugs = collect($component->recipes)->pluck('slug')->all();
        $names = collect($component->recipes)->pluck('name_en')->all();

        // The recipe with ingredients should be listed…
        $this->assertContains('chicken-biryani', $slugs);
        $this->assertContains('Chicken Biryani', $names);

        // …and the orphan must NOT be listed.
        $this->assertNotContains('orphan-recipe', $slugs);
    }

    public function test_valid_submit_calls_api_and_renders_scaled_list(): void
    {
        // Fake the FastAPI response so we don't need the container.
        \Illuminate\Support\Facades\Http::fake([
            '*/scale-recipe' => \Illuminate\Support\Facades\Http::response([
                'recipe_slug' => 'chicken-biryani',
                'people' => 6,
                'base_servings' => 4,
                'ingredients' => [
                    [
                        'product_id' => 1,
                        'name_en' => 'Rice (miniket)',
                        'base_unit' => 'g',
                        'quantity_in_base_unit' => 900.0,
                        'quantity_display' => '900 g',
                        'price_bdt_per_base_unit' => 0.075,
                        'line_total_bdt' => 67.50,
                    ],
                    [
                        'product_id' => 2,
                        'name_en' => 'Onion (local)',
                        'base_unit' => 'g',
                        'quantity_in_base_unit' => 450.0,
                        'quantity_display' => '450 g',
                        'price_bdt_per_base_unit' => 0.06,
                        'line_total_bdt' => 27.00,
                    ],
                    [
                        'product_id' => 3,
                        'name_en' => 'Ghee',
                        'base_unit' => 'g',
                        'quantity_in_base_unit' => 100.0,
                        'quantity_display' => '100 g',
                        'price_bdt_per_base_unit' => 1.80,
                        'line_total_bdt' => 180.00,
                    ],
                ],
                'estimated_total_bdt' => 274.50,
            ], 200),
        ]);

        Livewire::test(RecipePlanner::class)
            ->set('recipeSlug', 'chicken-biryani')
            ->set('people', 6)
            ->call('scale')
            ->assertSet('apiError', null)
            ->assertSet('estimatedTotal', 274.50)
            ->assertCount('ingredients', 3)
            ->assertSee('Chicken Biryani')
            ->assertSee('274.50') // total in BDT
            ->assertSee('900 g')
            ->assertSee('100 g');

        \Illuminate\Support\Facades\Http::assertSent(function ($request) {
            return str_ends_with($request->url(), '/scale-recipe');
        });
    }

    public function test_fastapi_404_detail_message_surfaces_in_state(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            '*/scale-recipe' => \Illuminate\Support\Facades\Http::response(
                ['detail' => 'recipe not found: nope'],
                404,
            ),
        ]);

        Livewire::test(RecipePlanner::class)
            ->set('recipeSlug', 'nope')
            ->set('people', 6)
            ->call('scale')
            ->assertSet('ingredients', [])
            ->assertSet('estimatedTotal', null)
            ->assertSet('apiError', 'recipe not found: nope')
            ->assertSee('recipe not found: nope');
    }

    public function test_missing_recipe_slug_shows_inline_validation_error(): void
    {
        Livewire::test(RecipePlanner::class)
            ->set('recipeSlug', '')
            ->set('people', 6)
            ->call('scale')
            ->assertSet('hasScaled', false)
            ->assertHasErrors(['recipeSlug']);

        // Make sure we did NOT call FastAPI when validation failed.
        \Illuminate\Support\Facades\Http::fake();
        Livewire::test(RecipePlanner::class)
            ->set('recipeSlug', '')
            ->set('people', 6)
            ->call('scale')
            ->assertHasErrors(['recipeSlug']);
        \Illuminate\Support\Facades\Http::assertNothingSent();
    }

    public function test_zero_or_negative_people_shows_inline_validation_error(): void
    {
        Livewire::test(RecipePlanner::class)
            ->set('recipeSlug', 'chicken-biryani')
            ->set('people', 0)
            ->call('scale')
            ->assertHasErrors(['people']);

        Livewire::test(RecipePlanner::class)
            ->set('recipeSlug', 'chicken-biryani')
            ->set('people', -3)
            ->call('scale')
            ->assertHasErrors(['people']);
    }

    public function test_initial_state_shows_empty_message(): void
    {
        Livewire::test(RecipePlanner::class)
            ->assertSet('hasScaled', false)
            ->assertSee('Pick a recipe and people count to see the scaled list.');
    }

    public function test_recipe_with_zero_ingredients_does_not_appear_in_dropdown(): void
    {
        $component = Livewire::test(RecipePlanner::class)->instance();

        $slugs = collect($component->recipes)->pluck('slug')->all();
        $this->assertContains('chicken-biryani', $slugs);
        $this->assertNotContains('orphan-recipe', $slugs);
    }
}
