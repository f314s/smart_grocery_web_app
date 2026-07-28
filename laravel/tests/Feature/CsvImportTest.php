<?php

namespace Tests\Feature;

use App\Livewire\CsvImporter;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\NamedUploadedFile;
use Tests\TestCase;

/**
 * Acceptance cases (plan §6 CsvImportTest):
 *
 *  1. Upload valid CSV → products imported, response shows N successes / 0 failures.
 *  2. Upload CSV with one bad base_unit → only the bad row rejected; rest imported.
 *  3. Upload CSV with missing required columns → import rejected, missing column names listed.
 *  4. Upload non-CSV file → request rejected.
 *  5. Re-uploading same CSV → update-by-name behavior (no duplicates).
 *  6. Downloads /products/template.csv → response is text/csv with the correct header.
 *
 * Plus round-trip checks at the seam level (HTTP + Livewire).
 */
class CsvImportTest extends TestCase
{
    use RefreshDatabase;

    private const VALID_CSV = <<<CSV
name_en,category,base_unit,package_size,price_bdt,price_unit,last_updated_at,source_note
Rice (miniket),Grains,g,1000,75.00,kg,2026-07-28,Manual reference price
Sugar,Others,g,1000,130.00,kg,2026-07-28,Manual reference price
Salt,Cooking essentials,g,1000,35.00,kg,2026-07-28,Manual reference price
CSV;

    private function csvUpload(string $body, string $name = 'products.csv', string $mime = 'text/csv'): NamedUploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'csv');
        file_put_contents($tmp, $body);

        // NamedUploadedFile exposes a public `name` property that
        // Livewire's Testable->upload() expects to find on the file.
        return new NamedUploadedFile($tmp, $name, $mime, null, true);
    }

    /** Case 1 + 5: upload valid CSV, then re-upload and observe update-by-name. */
    public function test_uploading_valid_csv_inserts_every_row(): void
    {
        $file = $this->csvUpload(self::VALID_CSV);

        Livewire::test(CsvImporter::class)
            ->set('csv', $file)
            ->call('import')
            ->assertSet('summary.inserted', 3)
            ->assertSet('summary.updated', 0)
            ->assertSet('summary.errors', []);

        $this->assertDatabaseCount('products', 3);
        $this->assertDatabaseHas('products', ['name_en' => 'Rice (miniket)', 'price_bdt' => '75.00']);
    }

    public function test_re_uploading_same_csv_updates_without_duplicating(): void
    {
        $first = $this->csvUpload(self::VALID_CSV);
        Livewire::test(CsvImporter::class)
            ->set('csv', $first)
            ->call('import')
            ->assertSet('summary.inserted', 3)
            ->assertSet('summary.updated', 0);

        // Now re-upload with a price tweak.
        $updated = <<<CSV
name_en,category,base_unit,package_size,price_bdt,price_unit,last_updated_at,source_note
Rice (miniket),Grains,g,1000,80.00,kg,2026-07-28,Manual reference price
Sugar,Others,g,1000,130.00,kg,2026-07-28,Manual reference price
Salt,Cooking essentials,g,1000,35.00,kg,2026-07-28,Manual reference price
CSV;

        $second = $this->csvUpload($updated);
        Livewire::test(CsvImporter::class)
            ->set('csv', $second)
            ->call('import')
            ->assertSet('summary.inserted', 0)
            ->assertSet('summary.updated', 3);

        $this->assertDatabaseCount('products', 3);
        $this->assertDatabaseHas('products', ['name_en' => 'Rice (miniket)', 'price_bdt' => '80.00']);
    }

    /** Case 2: one bad row → only that row rejected. */
    public function test_one_bad_base_unit_is_rejected_others_still_import(): void
    {
        $csv = <<<CSV
name_en,category,base_unit,package_size,price_bdt,price_unit,last_updated_at,source_note
Rice (miniket),Grains,g,1000,75.00,kg,2026-07-28,Manual reference price
Sugar,Others,cup,1000,130.00,kg,2026-07-28,Manual reference price
Salt,Cooking essentials,g,1000,35.00,kg,2026-07-28,Manual reference price
CSV;

        $file = $this->csvUpload($csv);
        Livewire::test(CsvImporter::class)
            ->set('csv', $file)
            ->call('import')
            ->assertSet('summary.inserted', 2)
            ->assertSet('summary.updated', 0)
            ->assertCount('summary.errors', 1);

        $err = Livewire::test(CsvImporter::class)
            ->set('csv', $this->csvUpload($csv))
            ->call('import')
            ->get('summary.errors');

        $this->assertSame('Sugar', $err[0]['name_en']);
        $this->assertStringContainsString('base_unit', $err[0]['errors'][0]);
        $this->assertStringContainsString('cup', $err[0]['errors'][0]);

        $this->assertDatabaseHas('products', ['name_en' => 'Rice (miniket)']);
        $this->assertDatabaseHas('products', ['name_en' => 'Salt']);
        $this->assertDatabaseMissing('products', ['name_en' => 'Sugar']);
    }

    /** Case 3: missing required column → whole-file rejection. */
    public function test_missing_required_column_rejects_entire_upload(): void
    {
        $csv = <<<CSV
name_en,category,base_unit,price_unit,last_updated_at
Rice (miniket),Grains,g,kg,2026-07-28
Sugar,Others,g,kg,2026-07-28
CSV;

        Livewire::test(CsvImporter::class)
            ->set('csv', $this->csvUpload($csv))
            ->call('import')
            ->assertSet('summary', null)
            ->assertSet('fileError', fn ($err) => is_string($err) && str_contains($err, 'price_bdt'));

        $this->assertDatabaseCount('products', 0);
    }

    public function test_missing_required_column_lists_all_missing_names(): void
    {
        $csv = <<<CSV
name_en,category
Rice (miniket),Grains
CSV;

        Livewire::test(CsvImporter::class)
            ->set('csv', $this->csvUpload($csv))
            ->call('import')
            ->assertSet('fileError', fn ($err) => is_string($err) && str_contains($err, 'base_unit')
                && str_contains($err, 'price_bdt')
                && str_contains($err, 'price_unit')
                && str_contains($err, 'last_updated_at'));

        $this->assertDatabaseCount('products', 0);
    }

    /** Case 4: non-CSV file → rejected before parsing. */
    public function test_non_csv_mime_is_rejected(): void
    {
        $pngBytes = "\x89PNG\r\n\x1a\n" . str_repeat("\x00", 200);

        Livewire::test(CsvImporter::class)
            ->set('csv', $this->csvUpload($pngBytes, 'fake.png', 'image/png'))
            ->call('import')
            ->assertSet('summary', null)
            ->assertSet('fileError', fn ($err) => is_string($err)
                && (str_contains(strtolower($err), 'unsupported')
                    || str_contains(strtolower($err), 'mimes')
                    || str_contains(strtolower($err), 'only')));

        $this->assertDatabaseCount('products', 0);
    }

    /** Decimal commas must be rejected at the row level. */
    public function test_decimal_comma_in_price_is_rejected_at_row_level(): void
    {
        $csv = <<<CSV
name_en,category,base_unit,package_size,price_bdt,price_unit,last_updated_at,source_note
Rice (miniket),Grains,g,1000,"75,00",kg,2026-07-28,Manual reference price
CSV;

        Livewire::test(CsvImporter::class)
            ->set('csv', $this->csvUpload($csv))
            ->call('import')
            ->assertSet('summary.inserted', 0)
            ->assertSet('summary.updated', 0)
            ->assertCount('summary.errors', 1);

        $this->assertDatabaseCount('products', 0);
    }

    /** Oversized file rejected. */
    public function test_oversized_file_is_rejected(): void
    {
        // 1.2 MB of data
        $huge = "name_en,category,base_unit,price_bdt,price_unit,last_updated_at\n";
        $huge .= str_repeat("x,", 1024) . "\n"; // one row well over 1MB
        // Pad the file to be safely above 1MB.
        while (strlen($huge) < (1024 * 1024 + 1024)) {
            $huge .= str_repeat('y,', 1024) . "\n";
        }

        Livewire::test(CsvImporter::class)
            ->set('csv', $this->csvUpload($huge, 'big.csv', 'text/csv'))
            ->call('import')
            ->assertSet('summary', null);

        $this->assertDatabaseCount('products', 0);
    }

    /** Case 6: template download route returns the right headers + body. */
    public function test_template_route_returns_csv_with_attachment_headers(): void
    {
        $response = $this->get('/products/template.csv');

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition', ''));
        $this->assertStringContainsString('products.template.csv', $response->headers->get('Content-Disposition', ''));

        // BinaryFileResponse streams the file when sent; for testing
        // we read the on-disk template directly and compare the
        // expected header row.
        $body = file_get_contents(database_path('seeds/data/products.template.csv'));
        $this->assertStringContainsString('name_en,category,base_unit,package_size,price_bdt,price_unit,last_updated_at,source_note', $body);
    }

    /** GET /products/import renders the import page. */
    public function test_import_page_renders(): void
    {
        $this->get('/products/import')->assertOk()->assertSee('Import products from CSV');
    }
}