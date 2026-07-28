<?php

use App\Http\Controllers\CsvImportController;
use App\Http\Controllers\CsvTemplateController;
use App\Http\Controllers\ProductCatalogController;
use App\Http\Controllers\QuickListPageController;
use App\Http\Controllers\RecipeImportController;
use App\Http\Controllers\RecipePlannerPageController;
use App\Http\Controllers\RecipeTemplateController;
use Illuminate\Support\Facades\Route;

/*
| Routes added by mary-ui-layout-and-theme phase:
| - Home renders the two-card landing page using the Mary-UI layout shell.
| - 404/500/503 are handled automatically by Laravel via
|   `resources/views/errors/<code>.blade.php` — no fallback route needed.
| - Real feature routes (products, recipes/plan, quick-list) are owned by
|   other agents and will be wired up in later phases.
|
| Note: Laravel 11 already registers a `/up` health-check via
| `bootstrap/app.php`. Don't redeclare it here.
*/

Route::get('/', function () {
    return view('pages.home');
})->name('home');

/*
| Routes added by csv-importer-livewire phase:
| - GET  /products                  — catalog browse (paginated, ?q= filter)
| - GET  /products/import           — import form (Livewire)
| - POST /products/import           — handle the upload (Livewire)
| - GET  /products/template.csv     — download CSV template
*/

Route::get('/products', [ProductCatalogController::class, 'index'])
    ->name('products.index');

Route::get('/products/import', [CsvImportController::class, 'show'])
    ->name('products.import.show');

Route::post('/products/import', [CsvImportController::class, 'store'])
    ->name('products.import.store');

Route::get('/products/template.csv', [CsvTemplateController::class, 'download'])
    ->name('products.template');

/*
| Routes added by recipe-planner-and-quicklist-ui phase:
| - GET /recipes/plan  — recipe planner page (RecipePlanner Livewire)
| - GET /quick-list    — quick grocery list page (QuickGroceryList Livewire)
*/

Route::get('/recipes/plan', [RecipePlannerPageController::class, 'show'])
    ->name('recipes.plan');

/*
| Recipe JSON import (parallels the products CSV import flow).
| - GET  /recipes/import           — import form (Livewire)
| - POST /recipes/import           — handle the upload (Livewire)
| - GET  /recipes/template.json    — download JSON template
*/

Route::get('/recipes/import', [RecipeImportController::class, 'show'])
    ->name('recipes.import.show');

Route::post('/recipes/import', [RecipeImportController::class, 'store'])
    ->name('recipes.import.store');

Route::get('/recipes/template.json', [RecipeTemplateController::class, 'download'])
    ->name('recipes.template');

Route::get('/quick-list', [QuickListPageController::class, 'show'])
    ->name('quick-list');
