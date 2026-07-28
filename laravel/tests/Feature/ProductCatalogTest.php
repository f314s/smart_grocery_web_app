<?php

namespace Tests\Feature;

use App\Livewire\ProductCatalogTable;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Acceptance cases (plan §6 ProductCatalogTest):
 *
 *  1. Table renders.
 *  2. Pagination works (25 per page).
 *  3. ?q= filter narrows results (case-insensitive).
 *  4. Empty state renders when DB is empty.
 *  5. /products route returns 200.
 */
class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    private function seedCatalog(int $count = 30): void
    {
        for ($i = 1; $i <= $count; $i++) {
            Product::create([
                'name_en' => "Product {$i}",
                'category' => $i % 2 === 0 ? 'Grains' : 'Spices',
                'base_unit' => 'g',
                'price_bdt' => 10.00 + $i,
                'price_unit' => 'kg',
                'last_updated_at' => '2026-07-28',
            ]);
        }
    }

    public function test_products_page_returns_200(): void
    {
        $this->get('/products')->assertOk();
    }

    public function test_empty_state_renders_when_db_is_empty(): void
    {
        $this->get('/products')
            ->assertOk()
            ->assertSee('No products yet')
            ->assertSee('Import CSV');
    }

    public function test_table_renders_all_seeded_products(): void
    {
        $this->seedCatalog(3);

        $this->get('/products')
            ->assertOk()
            ->assertSee('Product 1')
            ->assertSee('Product 2')
            ->assertSee('Product 3');
    }

    public function test_q_filter_is_case_insensitive(): void
    {
        $this->seedCatalog(3);

        Livewire::withQueryParams(['q' => 'PRODUCT 1'])
            ->test(ProductCatalogTable::class)
            ->assertSee('Product 1')
            ->assertDontSee('Product 2')
            ->assertDontSee('Product 3');

        Livewire::withQueryParams(['q' => 'product 2'])
            ->test(ProductCatalogTable::class)
            ->assertSee('Product 2')
            ->assertDontSee('Product 1')
            ->assertDontSee('Product 3');
    }

    public function test_pagination_caps_at_25_per_page(): void
    {
        $this->seedCatalog(30);

        $component = Livewire::test(ProductCatalogTable::class)->instance();
        $products = $component->products; // Computed property accessor

        $this->assertSame(25, $products->perPage());
        $this->assertSame(30, $products->total());
    }

    public function test_catalog_groups_by_category_then_name(): void
    {
        // Seed out of order to confirm the orderBy clause.
        Product::create(['name_en' => 'Zucchini', 'category' => 'Vegetables', 'base_unit' => 'g', 'price_bdt' => 50.00, 'price_unit' => 'kg', 'last_updated_at' => '2026-07-28']);
        Product::create(['name_en' => 'Apple', 'category' => 'Fruits', 'base_unit' => 'g', 'price_bdt' => 200.00, 'price_unit' => 'kg', 'last_updated_at' => '2026-07-28']);
        Product::create(['name_en' => 'Banana', 'category' => 'Fruits', 'base_unit' => 'g', 'price_bdt' => 60.00, 'price_unit' => 'kg', 'last_updated_at' => '2026-07-28']);

        $component = Livewire::test(ProductCatalogTable::class)->instance();
        $products = $component->products->getCollection();

        $names = $products->pluck('name_en')->all();

        $this->assertSame(['Apple', 'Banana', 'Zucchini'], $names);
    }
}