<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the CSV import template so users can download a starter file
 * with the required columns and one example row.
 *
 * Template lives at database/seeds/data/products.template.csv so it
 * ships with the repo and is easy to keep in sync with the schema.
 */
class CsvTemplateController
{
    public function download(): BinaryFileResponse
    {
        $path = database_path('seeds/data/products.template.csv');

        abort_unless(file_exists($path), Response::HTTP_NOT_FOUND, 'Template not found.');

        return response()
            ->download($path, 'products.template.csv', [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]);
    }
}
