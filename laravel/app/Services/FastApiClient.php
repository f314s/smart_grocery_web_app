<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Thin wrapper around the FastAPI pricing/scaling service.
 *
 * Reads the base URL from `config('services.fastapi.url')` which is wired
 * up in `config/services.php` from the `FASTAPI_URL` env. All HTTP calls
 * share a 5-second timeout — the FastAPI service runs in the same
 * Docker network so anything beyond that is a real outage, not a slow
 * answer.
 *
 * Errors are surfaced as `FastApiException` so callers can render the
 * FastAPI-supplied `detail` message in the UI without leaking it as a
 * 500. Both 404 ("recipe not found: ..." / "product not found: ...")
 * and 422 (validation) come back with `{ "detail": "..." }` from
 * FastAPI and are caught here.
 */
class FastApiClient
{
    /**
     * @param  string  $baseUrl  Resolved base URL, e.g. "http://api:8001".
     */
    public function __construct(
        private readonly string $baseUrl,
    ) {
    }

    /**
     * Build a client preconfigured with the timeout and JSON accept
     * header. Returned as a PendingRequest so additional calls can
     * chain off of it (useful for tests that inspect outgoing
     * requests).
     */
    private function http()
    {
        return Http::timeout(5)
            ->acceptJson()
            ->asJson()
            ->baseUrl(rtrim($this->baseUrl, '/'));
    }

    /**
     * Scale a recipe to `people` servings and return the FastAPI
     * response payload as an associative array.
     *
     * @param  string  $recipeSlug  The recipe slug (e.g. "chicken-biryani").
     * @param  int  $people  Headcount to scale to (>= 1).
     * @return array{
     *     recipe_slug: string,
     *     people: int,
     *     base_servings: int,
     *     ingredients: array<int, array<string, mixed>>,
     *     estimated_total_bdt: float|int|string
     * }
     *
     * @throws FastApiException When FastAPI returns 404, 422, or any
     *                          non-2xx response. The message is the
     *                          `detail` field from FastAPI when present.
     */
    public function scaleRecipe(string $recipeSlug, int $people): array
    {
        $this->assertPositiveInt($people, 'people');

        return $this->post('/scale-recipe', [
            'recipe_slug' => $recipeSlug,
            'people' => $people,
        ]);
    }

    /**
     * Price a hand-built list of items and return rows + total.
     *
     * Each item is `{ product_id: int, quantity: int|float, unit: string }`.
     *
     * @param  array<int, array{product_id:int, quantity:int|float, unit:string}>  $items
     * @return array{
     *     rows: array<int, array<string, mixed>>,
     *     estimated_total_bdt: float|int|string
     * }
     *
     * @throws FastApiException On any non-2xx response from FastAPI.
     */
    public function priceQuickList(array $items): array
    {
        foreach ($items as $i => $item) {
            if (! isset($item['product_id'], $item['quantity'], $item['unit'])) {
                throw new \InvalidArgumentException(
                    "Item at index {$i} is missing product_id, quantity, or unit.",
                );
            }
        }

        return $this->post('/price-quick-list', [
            'items' => array_values($items),
        ]);
    }

    /**
     * Centralised POST helper that turns FastAPI's `{"detail": "..."}`
     * responses into FastApiException. Also handles connection errors
     * (e.g., FastAPI container down) and unexpected HTTP statuses
     * uniformly.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws FastApiException
     */
    private function post(string $path, array $payload): array
    {
        try {
            $response = $this->http()->post($path, $payload);
        } catch (ConnectionException $e) {
            throw new FastApiException(
                'Could not reach the pricing service. Check that the FastAPI container is running.',
                previous: $e,
            );
        }

        if (! $response->successful()) {
            $status = $response->status();
            $body = $response->json();

            $detail = is_array($body) && isset($body['detail']) && is_string($body['detail'])
                ? $body['detail']
                : "Pricing service returned HTTP {$status}.";

            // FastAPI uses 404 for both "recipe not found" and
            // "product not found". Surface that string verbatim so the
            // UI can show "recipe not found: foo" to the user.
            throw new FastApiException($detail, status: $status);
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new FastApiException(
                'Pricing service returned a malformed response (not JSON).',
                status: $response->status(),
            );
        }

        /** @var array<string, mixed> $data */
        return $data;
    }

    private function assertPositiveInt(int $value, string $field): void
    {
        if ($value < 1) {
            throw new \InvalidArgumentException("{$field} must be >= 1, got {$value}.");
        }
    }
}
