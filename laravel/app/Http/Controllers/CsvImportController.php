<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Page wrapper for the CSV importer. The actual upload + validation
 * logic lives in App\Livewire\CsvImporter, which can be rendered on
 * this page and submitted against the same /products/import URL.
 *
 * Keeping the controller as a thin wrapper means:
 *   - The form view is a static Blade shell.
 *   - File validation, MIME checks, size caps, header checks, per-row
 *     validation, and upserts all live in the Livewire component so
 *     they can be unit tested without HTTP.
 *   - The GET vs POST distinction matches a normal HTML form pattern.
 */
class CsvImportController
{
    public function show(): View
    {
        return view('pages.products.import');
    }

    /**
     * Livewire intercepts POST /products/import before it lands here
     * (route binding to a component), so this method is a fallback
     * that simply re-renders the form. We keep it on the route so
     * non-Livewire callers (curl, tests) get a deterministic response.
     */
    public function store(): View
    {
        return view('pages.products.import');
    }
}
