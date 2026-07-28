<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Page wrapper for the quick grocery list. The interactive part lives
 * in App\Livewire\QuickGroceryList.
 */
class QuickListPageController
{
    public function show(): View
    {
        return view('pages.quick-list');
    }
}
