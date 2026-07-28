<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Page wrapper for the recipe JSON importer. The actual upload +
 * validation logic lives in App\Livewire\RecipeJsonImporter, which is
 * rendered on this page and submitted against the same /recipes/import
 * URL.
 *
 * Keeping the controller as a thin wrapper means:
 *   - The form view is a static Blade shell.
 *   - JSON parsing, schema validation, per-recipe upsert, and
 *     ingredient resolution all live in the Livewire component so
 *     they can be unit-tested without HTTP.
 *   - The GET vs POST distinction matches a normal HTML form pattern.
 */
class RecipeImportController
{
    public function show(): View
    {
        return view('pages.recipes.import');
    }

    /**
     * Livewire intercepts POST /recipes/import before it lands here
     * (route binding to a component), so this method is a fallback
     * that simply re-renders the form. We keep it on the route so
     * non-Livewire callers (curl, tests) get a deterministic response.
     */
    public function store(): View
    {
        return view('pages.recipes.import');
    }
}