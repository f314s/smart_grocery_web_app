<?php

namespace App\Livewire;

use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * CSV upload + per-row validation + upsert pipeline for products.
 *
 * Design choices (from plan §5 + §6):
 *
 * 1. Per-row validation, NOT a transaction-wide abort.
 *    Valid rows still land in the database when others are bad.
 *
 * 2. Hard upload caps (enforced in `rules()` and re-checked in `store()`):
 *      - MIME must be one of text/csv, application/csv,
 *        application/vnd.ms-excel, text/plain.
 *      - Size <= 1 MB (1_048_576 bytes).
 *
 * 3. Header check: required columns are
 *    name_en, base_unit, price_bdt, price_unit, last_updated_at.
 *    Missing any → reject the WHOLE upload (not per-row), and the
 *    user sees which columns are missing.
 *
 * 4. Row-level rules:
 *      - base_unit ∈ {g, ml, pc, pk}
 *      - price_unit ∈ {g, kg, ml, L, pc, pk}
 *      - price_bdt: dot-decimal numeric, > 0
 *      - package_size: dot-decimal numeric (nullable), >= 0
 *      - last_updated_at: Y-m-d
 *      - name_en: non-empty, unique-by-name_en after upsert (handled
 *        via updateOrCreate — duplicates become updates, not errors)
 *
 * 5. Upsert by name_en using Product::updateOrCreate. Each row is
 *    tagged `inserted` or `updated` for the response.
 *
 * 6. Decimal commas are rejected with a clear error so users from
 *    locales where comma-decimal is common (e.g., 95,00) get a
 *    useful message instead of a silent parse failure.
 */
#[Layout('layouts.app')]
class CsvImporter extends Component
{
    use WithFileUploads;

    /** Maximum upload size in bytes (1 MB). */
    public const MAX_BYTES = 1_048_576;

    /** Allowed MIME types — covers most browser-reported CSV types. */
    public const ALLOWED_MIMES = [
        'text/csv',
        'application/csv',
        'application/vnd.ms-excel',
        'text/plain',
    ];

    /** Required CSV header columns. */
    public const REQUIRED_COLUMNS = [
        'name_en',
        'base_unit',
        'price_bdt',
        'price_unit',
        'last_updated_at',
    ];

    /** Allowed values for the base_unit column. */
    public const BASE_UNITS = ['g', 'ml', 'pc', 'pk'];

    /** Allowed values for the price_unit column. */
    public const PRICE_UNITS = ['g', 'kg', 'ml', 'L', 'pc', 'pk'];

    /**
     * The uploaded file. Validated by Livewire against rules() below.
     */
    #[Rule('required|file|max:1024')]
    public $csv;

    /**
     * Summarised results from the last import attempt.
     *
     * @var array{inserted:int,updated:int,errors:array<int,array<string,mixed>>}|null
     */
    public ?array $summary = null;

    /**
     * Whole-file error (e.g., missing required columns). When set,
     * no per-row processing happened.
     */
    public ?string $fileError = null;

    public function rules(): array
    {
        return [
            'csv' => ['required', 'file', 'max:1024', 'mimes:csv,txt'],
        ];
    }

    protected function messages(): array
    {
        return [
            'csv.required' => 'Pick a CSV file to upload.',
            'csv.file' => 'That upload is not a file.',
            'csv.max' => 'CSV is too large (max 1 MB).',
            'csv.mimes' => 'Only .csv or .txt files are accepted.',
        ];
    }

    /**
     * Process the upload.
     *
     * Flow:
     *   1. Re-check MIME / size in PHP (Livewire's `mimes` rule uses
     *      the extension, not the sniffed MIME).
     *   2. Open and parse the header. Reject if any required column
     *      is missing.
     *   3. For each data row: validate; on success, upsert; on failure,
     *      collect the error.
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

        $file = $this->csv;
        $realPath = $file?->getRealPath();

        if (! $realPath || ! file_exists($realPath)) {
            $this->fileError = 'Uploaded file could not be read.';

            return;
        }

        if (filesize($realPath) > self::MAX_BYTES) {
            $this->fileError = 'CSV is too large (max 1 MB).';

            return;
        }

        $mime = $file->getMimeType() ?? 'application/octet-stream';
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            $this->fileError = "Unsupported file type ({$mime}). Upload a CSV.";

            return;
        }

        // 2. Parse + header check.
        $handle = fopen($realPath, 'r');
        if ($handle === false) {
            $this->fileError = 'Could not open the uploaded file.';

            return;
        }

        $header = fgetcsv($handle);
        if ($header === false || $header === null) {
            fclose($handle);
            $this->fileError = 'CSV is empty or unreadable.';

            return;
        }

        $header = array_map(static fn ($h) => trim((string) $h), $header);
        $missing = array_values(array_diff(self::REQUIRED_COLUMNS, $header));
        if (! empty($missing)) {
            fclose($handle);
            $this->fileError = 'Missing required column(s): ' . implode(', ', $missing) . '.';

            return;
        }

        $headerIndex = array_flip($header);

        // 3. Per-row validation + upsert.
        $inserted = 0;
        $updated = 0;
        $rowErrors = [];
        $rowNumber = 1; // 1-based for user-friendly messages

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;

            // Skip blank rows entirely (a row of empty cells is not an error).
            if ($row === [null] || (count($row) === 1 && trim((string) $row[0]) === '')) {
                continue;
            }

            $assoc = $this->assocRow($row, $headerIndex);
            $errors = $this->validateRow($assoc);

            if (! empty($errors)) {
                $rowErrors[] = [
                    'row' => $rowNumber,
                    'name_en' => $assoc['name_en'] ?? null,
                    'errors' => $errors,
                    'raw' => $assoc,
                ];
                continue;
            }

            // 4. Upsert by name_en.
            $existing = Product::query()->where('name_en', $assoc['name_en'])->exists();
            Product::updateOrCreate(
                ['name_en' => $assoc['name_en']],
                [
                    'category' => $assoc['category'] ?? null,
                    'base_unit' => $assoc['base_unit'],
                    'package_size' => $assoc['package_size'] ?? null,
                    'price_bdt' => $assoc['price_bdt'],
                    'price_unit' => $assoc['price_unit'],
                    'last_updated_at' => $assoc['last_updated_at'],
                    'source_note' => $assoc['source_note'] ?? null,
                ],
            );

            $existing ? $updated++ : $inserted++;
        }

        fclose($handle);

        $this->summary = [
            'inserted' => $inserted,
            'updated' => $updated,
            'errors' => $rowErrors,
        ];

        // Reset the file input so the user can upload again cleanly.
        $this->reset('csv');

        $this->dispatch('csv-imported', summary: $this->summary);
    }

    /**
     * Map a numeric CSV row to an associative array using the header index.
     *
     * @param  array<int,string|null>  $row
     * @param  array<string,int>  $headerIndex
     * @return array<string,string|null>
     */
    private function assocRow(array $row, array $headerIndex): array
    {
        $out = [];
        foreach ($headerIndex as $col => $idx) {
            $out[$col] = isset($row[$idx]) ? trim((string) $row[$idx]) : null;
        }

        return $out;
    }

    /**
     * Validate a single row and return a list of error messages.
     * An empty array means the row is good.
     *
     * @param  array<string,string|null>  $row
     * @return array<int,string>
     */
    private function validateRow(array $row): array
    {
        $errors = [];

        // name_en
        if (($row['name_en'] ?? null) === null || $row['name_en'] === '') {
            $errors[] = 'name_en is required.';
        }

        // base_unit
        $baseUnit = $row['base_unit'] ?? null;
        if ($baseUnit === null || $baseUnit === '') {
            $errors[] = 'base_unit is required.';
        } elseif (! in_array($baseUnit, self::BASE_UNITS, true)) {
            $errors[] = "base_unit '{$baseUnit}' is not allowed (use " . implode(', ', self::BASE_UNITS) . ').';
        }

        // price_unit
        $priceUnit = $row['price_unit'] ?? null;
        if ($priceUnit === null || $priceUnit === '') {
            $errors[] = 'price_unit is required.';
        } elseif (! in_array($priceUnit, self::PRICE_UNITS, true)) {
            $errors[] = "price_unit '{$priceUnit}' is not allowed (use " . implode(', ', self::PRICE_UNITS) . ').';
        }

        // price_bdt — dot decimal, > 0.
        $priceBdt = $row['price_bdt'] ?? null;
        if ($priceBdt === null || $priceBdt === '') {
            $errors[] = 'price_bdt is required.';
        } else {
            $err = $this->numericError($priceBdt, 'price_bdt');
            if ($err !== null) {
                $errors[] = $err;
            } elseif ((float) $priceBdt <= 0) {
                $errors[] = 'price_bdt must be greater than 0.';
            }
        }

        // package_size — optional dot decimal, >= 0.
        $pkg = $row['package_size'] ?? null;
        if ($pkg !== null && $pkg !== '') {
            $err = $this->numericError($pkg, 'package_size');
            if ($err !== null) {
                $errors[] = $err;
            } elseif ((float) $pkg < 0) {
                $errors[] = 'package_size cannot be negative.';
            }
        }

        // last_updated_at — Y-m-d.
        $date = $row['last_updated_at'] ?? null;
        if ($date === null || $date === '') {
            $errors[] = 'last_updated_at is required.';
        } else {
            try {
                Carbon::createFromFormat('Y-m-d', $date);
            } catch (\Throwable) {
                $errors[] = "last_updated_at '{$date}' must be a YYYY-MM-DD date.";
            }
        }

        return $errors;
    }

    /**
     * Reject decimal commas; require a dot decimal number.
     */
    private function numericError(string $raw, string $field): ?string
    {
        if (str_contains($raw, ',')) {
            return "{$field} uses a comma — use a dot decimal (e.g., 95.00).";
        }
        if (! is_numeric($raw)) {
            return "{$field} '{$raw}' is not a number.";
        }

        return null;
    }

    public function render(): View
    {
        return view('livewire.csv-importer');
    }
}
