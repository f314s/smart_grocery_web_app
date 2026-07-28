<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the recipe JSON import template so users can download a starter
 * file with the required shape and one example recipe.
 *
 * Template lives at database/seeds/data/recipes.template.json so it ships
 * with the repo and stays in sync with the schema.
 */
class RecipeTemplateController
{
    public function download(): BinaryFileResponse
    {
        $path = database_path('seeds/data/recipes.template.json');

        abort_unless(file_exists($path), Response::HTTP_NOT_FOUND, 'Template not found.');

        return response()
            ->download($path, 'recipes.template.json', [
                'Content-Type' => 'application/json; charset=UTF-8',
            ]);
    }
}