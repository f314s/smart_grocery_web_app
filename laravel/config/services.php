<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Stripe, Mailgun, SparkPost and others. This file provides a sane
    | default location for this type of information, allowing packages to
    | have a conventional place to find your service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_TOKEN'),
    ],

    /*
    |--------------------------------------------------------------------------
    | FastAPI Pricing Service
    |--------------------------------------------------------------------------
    |
    | Base URL for the FastAPI scaling/pricing microservice. Inside the
    | Docker network this is `http://api:8001`; locally, point it at
    | `http://localhost:8001`. FastApiClient reads from
    | `config('services.fastapi.url')` — never from env() directly.
    |
    */
    'fastapi' => [
        'url' => env('FASTAPI_URL', 'http://localhost:8001'),
    ],

];
