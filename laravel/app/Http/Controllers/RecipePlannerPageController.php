<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Page wrapper for the recipe planner. The actual form + result table
 * live in App\Livewire\RecipePlanner so they can be unit-tested
 * without HTTP.
 */
class RecipePlannerPageController
{
    public function show(): View
    {
        return view('pages.recipes.plan');
    }
}
