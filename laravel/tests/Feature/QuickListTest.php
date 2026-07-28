<?php

namespace Tests\Feature;

use App\Livewire\QuickGroceryList;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Acceptance cases (plan §6 QuickListTest):
 *
 *  - GET /quick-list renders 200.
 *  - Adding a row appends to the list and updates the total.
 *  - Removing a row updates the list and total.
 *  - FastAPI 404 surfaces the `detail` message.
 *  - Validation: empty product / quantity / unit → inline error.
 *  - Empty state copy on first visit.
 */
class QuickListTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Product::create([
            'id' => 1,
            'name_en' => 'Rice (miniket)',
            'category' => 'Grains',
            'base_unit' => 'g',
            'price_bdt' => 75.00,
            'price_unit' => 'kg',
            'last_updated_at' => '2026-07-28',
        ]);
        Product::create([
            'id' => 2,
            'name_en' => 'Onion (local)',
            'category' => 'Vegetables',
            'base_unit' => 'g',
            'price_bdt' => 60.00,
            'price_unit' => 'kg',
            'last_updated_at' => '2026-07-28',
        ]);
    }

    public function test_quick_list_page_renders_ok(): void
    {
        $this->get('/quick-list')->assertOk();
    }

    public function test_initial_state_shows_empty_message(): void
    {
        Livewire::test(QuickGroceryList::class)
            ->assertSet('rows', [])
            ->assertSet('estimatedTotal', null)
            ->assertSee('Add your first item to start the list.');
    }

    public function test_add_item_appends_row_and_updates_total(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            '*/price-quick-list' => \Illuminate\Support\Facades\Http::response([
                'rows' => [
                    [
                        'product_id' => 1,
                        'name_en' => 'Rice (miniket)',
                        'base_unit' => 'g',
                        'quantity_in_base_unit' => 1500.0,
                        'quantity_display' => '1.5 kg',
                        'price_bdt_per_base_unit' => 0.075,
                        'line_total_bdt' => 112.50,
                    ],
                ],
                'estimated_total_bdt' => 112.50,
            ], 200),
        ]);

        Livewire::test(QuickGroceryList::class)
            ->set('productId', 1)
            ->set('quantity', '1.5')
            ->set('unit', 'kg')
            ->call('addItem')
            ->assertSet('apiError', null)
            ->assertCount('rows', 1)
            ->assertSet('estimatedTotal', 112.50)
            ->assertSee('Rice (miniket)')
            ->assertSee('112.50')
            ->assertSee('1.5 kg');
    }

    public function test_remove_item_drops_row_and_refreshes_total(): void
    {
        $component = Livewire::test(QuickGroceryList::class)
            ->set('productId', 1)
            ->set('quantity', '1')
            ->set('unit', 'kg')
            ->call('addItem');

        // Two-step fake: first call returns a row, second call (after
        // remove) returns an empty list. Http::fake is static so we
        // re-declare with sequence() to return different bodies.
        \Illuminate\Support\Facades\Http::fake([
            '*/price-quick-list' => \Illuminate\Support\Facades\Http::sequence()
                ->push([
                    'rows' => [[
                        'product_id' => 1,
                        'name_en' => 'Rice (miniket)',
                        'base_unit' => 'g',
                        'quantity_in_base_unit' => 1000.0,
                        'quantity_display' => '1 kg',
                        'price_bdt_per_base_unit' => 0.075,
                        'line_total_bdt' => 75.00,
                    ]],
                    'estimated_total_bdt' => 75.00,
                ], 200)
                ->push([
                    'rows' => [],
                    'estimated_total_bdt' => 0.00,
                ], 200),
        ]);

        // Re-run with sequential responses.
        $component = Livewire::test(QuickGroceryList::class)
            ->set('productId', 1)
            ->set('quantity', '1')
            ->set('unit', 'kg')
            ->call('addItem')
            ->assertCount('rows', 1)
            ->assertSet('estimatedTotal', 75.00)
            ->call('removeItem', 0)
            ->assertCount('rows', 0)
            ->assertSet('estimatedTotal', 0.00);
    }

    public function test_fastapi_404_product_not_found_shows_error_not_500(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            '*/price-quick-list' => \Illuminate\Support\Facades\Http::response(
                ['detail' => 'product not found: 9999'],
                404,
            ),
        ]);

        Livewire::test(QuickGroceryList::class)
            ->set('productId', 9999)
            ->set('quantity', '1')
            ->set('unit', 'kg')
            ->call('addItem')
            ->assertSet('apiError', 'product not found: 9999')
            ->assertCount('rows', 0)
            ->assertSee('product not found: 9999');
    }

    public function test_invalid_inputs_fail_inline_validation(): void
    {
        \Illuminate\Support\Facades\Http::fake();

        Livewire::test(QuickGroceryList::class)
            ->set('productId', '')
            ->set('quantity', '1')
            ->set('unit', 'kg')
            ->call('addItem')
            ->assertHasErrors(['productId']);

        Livewire::test(QuickGroceryList::class)
            ->set('productId', 1)
            ->set('quantity', '')
            ->set('unit', 'kg')
            ->call('addItem')
            ->assertHasErrors(['quantity']);

        Livewire::test(QuickGroceryList::class)
            ->set('productId', 1)
            ->set('quantity', '1')
            ->set('unit', '')
            ->call('addItem')
            ->assertHasErrors(['unit']);

        \Illuminate\Support\Facades\Http::assertNothingSent();
    }

    public function test_products_dropdown_includes_seeded_rows(): void
    {
        $component = Livewire::test(QuickGroceryList::class)->instance();
        $names = collect($component->products)->pluck('name_en')->all();

        $this->assertContains('Rice (miniket)', $names);
        $this->assertContains('Onion (local)', $names);
    }
}
