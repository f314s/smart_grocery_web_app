<?php

namespace App\Livewire;

use App\Models\Product;
use App\Services\FastApiClient;
use App\Services\FastApiException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use Livewire\Component;

/**
 * Quick Grocery List — add items one at a time, see the total update.
 *
 * State model:
 *  - `pendingItem` (productId, quantity, unit) is the form input.
 *  - `items` is the in-memory list of items that have been added
 *    (each with a stable local `id` so Livewire can target removals).
 *  - `rows` is the priced result returned by FastAPI for the current
 *    `items` list. Empty when nothing has been priced yet.
 *  - `estimatedTotal` mirrors FastAPI's `estimated_total_bdt`.
 *  - `apiError` holds any FastAPI error message.
 *
 * Adding an item appends to `items`, calls FastAPI to re-price the
 * whole list, and updates `rows` + `estimatedTotal`. Removing an
 * item by its local id removes from `items` and re-prices.
 */
#[Layout('layouts.app')]
class QuickGroceryList extends Component
{
    /** Selected product id; required. */
    #[Rule('required|integer|min:1')]
    public int|string $productId = '';

    /** Quantity in the user-chosen unit; required, dot-decimal, > 0. */
    #[Rule('required|numeric|min:0.001')]
    public int|string $quantity = '';

    /** Unit selector — g, kg, ml, L, pc, pk. */
    #[Rule('required|in:g,kg,ml,L,pc,pk')]
    public string $unit = 'g';

    /**
     * Items currently in the list (each carries a local id).
     *
     * @var array<int, array{id:int, product_id:int, quantity:float, unit:string}>
     */
    public array $items = [];

    /**
     * Priced rows returned by FastAPI, in the order they come back.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $rows = [];

    /** Estimated total in BDT. Null until at least one item is priced. */
    public float|int|null $estimatedTotal = null;

    /** Last FastAPI error message, or null. */
    public ?string $apiError = null;

    /** Local id sequence — monotonically increasing. */
    private int $nextLocalId = 1;

    /**
     * FastApiClient is resolved lazily on first use so the Livewire
     * container never tries to autowire it. Tests use
     * `bindFastApiClient()` or rely on `Http::fake()` to intercept.
     */
    private ?FastApiClient $api = null;

    private function client(): FastApiClient
    {
        return $this->api ??= new FastApiClient(
            (string) config('services.fastapi.url'),
        );
    }

    /**
     * Test seam — swap the client (used by feature tests so they
     * can point at Http::fake() without monkey-patching).
     */
    public function bindFastApiClient(FastApiClient $client): void
    {
        $this->api = $client;
    }

    /**
     * Products for the dropdown. Cached as a Computed property so we
     * don't query on every re-render.
     *
     * @return \Illuminate\Support\Collection<int, Product>
     */
    #[Computed]
    public function products(): \Illuminate\Support\Collection
    {
        return Product::query()
            ->orderBy('category')
            ->orderBy('name_en')
            ->get(['id', 'name_en', 'category', 'base_unit', 'price_unit']);
    }

    /**
     * Available units. The user's `unit` must be one of these.
     *
     * @return array<int, string>
     */
    public function getAvailableUnitsProperty(): array
    {
        return ['g', 'kg', 'ml', 'L', 'pc', 'pk'];
    }

    /**
     * Build the merged table rows: each priced row from FastAPI, with
     * the local item id attached so the remove button can target it.
     * Falls back to item-derived display info if `rows` hasn't been
     * populated yet (e.g., mid-add).
     *
     * @return array<int, array<string, mixed>>
     */
    #[Computed]
    public function tableRows(): array
    {
        $out = [];
        $rowsByPid = [];
        foreach ($this->rows as $r) {
            $rowsByPid[(int) ($r['product_id'] ?? 0)] = $r;
        }

        foreach ($this->items as $item) {
            $pid = (int) $item['product_id'];
            $priced = $rowsByPid[$pid] ?? null;

            $out[] = [
                'name_en' => $priced['name_en'] ?? ('Product #' . $pid),
                'quantity_display' => $priced['quantity_display']
                    ?? rtrim(rtrim(number_format((float) $item['quantity'], 3, '.', ''), '0'), '.') . ' ' . $item['unit'],
                'price_bdt_per_base_unit' => $priced['price_bdt_per_base_unit'] ?? 0,
                'line_total_bdt' => $priced['line_total_bdt'] ?? 0,
                '_local_id' => $item['id'],
            ];
        }

        return $out;
    }

    /**
     * Add the current pending item to the list and re-price.
     */
    public function addItem(): void
    {
        $this->apiError = null;

        try {
            $payload = $this->validate([
                'productId' => ['required', 'integer', 'min:1'],
                'quantity' => ['required', 'numeric', 'min:0.001'],
                'unit' => ['required', 'in:g,kg,ml,L,pc,pk'],
            ]);
        } catch (ValidationException $e) {
            return;
        }

        // Append to local list with a local id so removals are stable.
        $this->items[] = [
            'id' => $this->nextLocalId++,
            'product_id' => (int) $payload['productId'],
            'quantity' => (float) $payload['quantity'],
            'unit' => $payload['unit'],
        ];

        $this->reprice();

        // Reset only the quantity so the user can add another item of
        // the same product quickly. Keep productId + unit.
        $this->reset('quantity');
        $this->resetErrorBag();
    }

    /**
     * Remove the item with the given local id and re-price.
     */
    public function removeItem(int $localId): void
    {
        $this->items = array_values(array_filter(
            $this->items,
            static fn (array $row) => $row['id'] !== $localId,
        ));

        $this->reprice();
    }

    /**
     * Push the current item list to FastAPI and update rows + total.
     *
     * If the list is empty, clear the rows and zero the total without
     * making an HTTP call.
     */
    private function reprice(): void
    {
        $this->apiError = null;

        if (empty($this->items)) {
            $this->rows = [];
            $this->estimatedTotal = 0.0;

            return;
        }

        // FastAPI only cares about product_id, quantity, unit — strip
        // the local `id` field we use for Livewire removals.
        $payload = array_map(
            static fn (array $row) => [
                'product_id' => $row['product_id'],
                'quantity' => $row['quantity'],
                'unit' => $row['unit'],
            ],
            $this->items,
        );

        try {
            $data = $this->client()->priceQuickList($payload);
        } catch (FastApiException $e) {
            $this->apiError = $e->getMessage();
            // Don't blow away existing rows on a transient error —
            // the user can see the prior list and the alert.
            return;
        }

        $this->rows = $data['rows'] ?? [];
        $this->estimatedTotal = isset($data['estimated_total_bdt'])
            ? (float) $data['estimated_total_bdt']
            : 0.0;
    }

    public function render(): View
    {
        return view('livewire.quick-grocery-list');
    }
}
