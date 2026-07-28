<?php

namespace Tests\Feature;

use App\Livewire\CsvImporter;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\NamedUploadedFile;
use Tests\TestCase;

/**
 * Smoke check on the shipping catalog file. If the starter CSV is
 * malformed or has any row with bad data, this test fails loudly.
 */
class ProductCsvSeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_starter_products_csv_imports_with_no_errors(): void
    {
        $path = database_path('seeds/data/products.csv');
        $this->assertFileExists($path, 'Starter products.csv must ship with the repo.');

        $body = file_get_contents($path);
        $tmp = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($tmp, $body);
        $upload = new NamedUploadedFile($tmp, 'products.csv', 'text/csv', null, true);

        Livewire::test(CsvImporter::class)
            ->set('csv', $upload)
            ->call('import')
            ->assertSet('summary.errors', []);

        $count = Product::count();
        $this->assertGreaterThanOrEqual(20, $count, 'Starter catalog should have ~30 products.');
    }
}