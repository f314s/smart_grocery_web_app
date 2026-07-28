<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Seeds the canonical Bangladeshi grocery catalog.
 *
 * Reads from database/seeds/data/products.csv and upserts each row keyed by
 * the canonical name_en. Re-runs against an already-populated table are
 * idempotent: rows are matched by name_en and either inserted (when the
 * product is new) or left with values refreshed (when it already exists).
 *
 * Produces the same 30 rows as the Phase 5 CSV import: same name_en,
 * category, base_unit, price_bdt, price_unit, last_updated_at, package_size
 * (when set) and source_note (when set).
 */
class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeds/data/products.csv');

        if (! is_readable($path)) {
            $this->command->error("ProductSeeder: CSV not found at {$path}");

            return;
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            $this->command->error("ProductSeeder: failed to open {$path}");

            return;
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            $this->command->error("ProductSeeder: empty CSV at {$path}");

            return;
        }

        $header = array_map(static fn ($h) => trim((string) $h), $header);

        $inserted = 0;
        $updated = 0;

        while (($row = fgetcsv($handle)) !== false) {
            // Skip blank lines.
            if (count($row) === 1 && trim((string) $row[0]) === '') {
                continue;
            }

            $rowAssoc = array_combine($header, $row);
            if ($rowAssoc === false) {
                continue;
            }

            $nameEn = trim((string) ($rowAssoc['name_en'] ?? ''));
            if ($nameEn === '') {
                continue;
            }

            $category = isset($rowAssoc['category']) && trim((string) $rowAssoc['category']) !== ''
                ? trim((string) $rowAssoc['category'])
                : null;

            $packageSizeRaw = trim((string) ($rowAssoc['package_size'] ?? ''));
            $packageSize = ($packageSizeRaw === '') ? null : $packageSizeRaw;

            $sourceNote = isset($rowAssoc['source_note']) && trim((string) $rowAssoc['source_note']) !== ''
                ? trim((string) $rowAssoc['source_note'])
                : null;

            $attributes = [
                'category' => $category,
                'base_unit' => trim((string) $rowAssoc['base_unit']),
                'package_size' => $packageSize,
                'price_bdt' => trim((string) $rowAssoc['price_bdt']),
                'price_unit' => trim((string) $rowAssoc['price_unit']),
                'last_updated_at' => trim((string) $rowAssoc['last_updated_at']),
                'source_note' => $sourceNote,
            ];

            // Detect insert vs update so we can report cleanly to the console.
            $existed = Product::where('name_en', $nameEn)->exists();

            Product::updateOrCreate(
                ['name_en' => $nameEn],
                $attributes,
            );

            $existed ? $updated++ : $inserted++;
        }

        fclose($handle);

        $this->command->info("ProductSeeder: {$inserted} inserted, {$updated} refreshed (total processed).");
    }
}
