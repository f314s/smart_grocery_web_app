<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\View\View;

/**
 * Page wrapper for the products catalog. The actual table is a Livewire
 * component so search and pagination can stay client-driven without
 * re-rendering the page shell.
 */
class ProductCatalogController
{
    public function index(): View
    {
        $hasProducts = Product::query()->exists();

        return view('pages.products.index', [
            'hasProducts' => $hasProducts,
        ]);
    }
}
