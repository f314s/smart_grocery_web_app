<?php

namespace App\Livewire;

use App\Models\Recipe;
use App\Services\FastApiClient;
use App\Services\FastApiException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Rule;
use Livewire\Component;

/**
 * Recipe Planner — pick a recipe, enter a headcount, get a scaled
 * shopping list with an estimated total.
 *
 * Three roles:
 *  - Validates inputs inline (rules below).
 *  - Delegates scaling/pricing to FastApiClient (HTTP layer).
 *  - Renders the scaled list via the livewire recipe-planner view +
 *    the partial pages/recipes/_result.blade.php (kept so the result
 *    can also be re-rendered in isolation if needed).
 *
 * Errors from FastAPI surface in `apiError` and render as a Mary
 * `<x-alert>` — never as a 500.
 */
#[Layout('layouts.app')]
class RecipePlanner extends Component
{
    /** The selected recipe slug; required. */
    #[Rule('required|string|max:120')]
    public string $recipeSlug = '';

    /** Headcount to scale to; must be >= 1. */
    #[Rule('required|integer|min:1|max:200')]
    public int|string $people = 4;

    /**
     * Scaled ingredient rows returned by FastAPI.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $ingredients = [];

    /** Estimated total in BDT as returned by FastAPI. */
    public float|int|null $estimatedTotal = null;

    /** Human-friendly name of the scaled recipe (e.g. "Chicken Biryani"). */
    public ?string $recipeName = null;

    /** Base servings of the scaled recipe (for context). */
    public ?int $baseServings = null;

    /** Last FastAPI error message, if any. Cleared on each submit. */
    public ?string $apiError = null;

    /** True after a successful scale; controls the result card visibility. */
    public bool $hasScaled = false;

    /**
     * FastApiClient is resolved lazily on first use so the Livewire
     * container never tries to autowire it. Bind a fake in tests
     * by overriding `bindFastApiClient()` in a test setup hook.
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
     * Recipes available for the dropdown.
     *
     * Filters out any recipe that has zero ingredients so the user
     * can never pick one that 404s from FastAPI.
     *
     * @return \Illuminate\Support\Collection<int, Recipe>
     */
    #[Computed]
    public function recipes(): \Illuminate\Support\Collection
    {
        return Recipe::query()
            ->has('ingredients')
            ->orderBy('name_en')
            ->get(['id', 'slug', 'name_en', 'base_servings']);
    }

    /**
     * Submit: validate inputs, call FastAPI, populate result state.
     */
    public function scale(): void
    {
        $this->apiError = null;
        $this->hasScaled = false;

        try {
            $payload = $this->validate([
                'recipeSlug' => ['required', 'string', 'max:120'],
                'people' => ['required', 'integer', 'min:1', 'max:200'],
            ]);
        } catch (ValidationException $e) {
            return;
        }

        try {
            $data = $this->client()->scaleRecipe(
                $payload['recipeSlug'],
                (int) $payload['people'],
            );
        } catch (FastApiException $e) {
            $this->apiError = $e->getMessage();

            return;
        }

        $this->ingredients = $data['ingredients'] ?? [];
        $this->estimatedTotal = isset($data['estimated_total_bdt'])
            ? (float) $data['estimated_total_bdt']
            : null;
        $this->recipeName = $this->resolveRecipeName($payload['recipeSlug'], $data);
        $this->baseServings = isset($data['base_servings']) ? (int) $data['base_servings'] : null;
        $this->hasScaled = true;

        // Reset any stale errors so the alert disappears on next success.
        $this->resetErrorBag();
    }

    /**
     * Pull the display name out of FastAPI's payload (it isn't in the
     * response, so we fall back to the local recipe table by slug).
     */
    private function resolveRecipeName(string $slug, array $data): ?string
    {
        $local = Recipe::query()->where('slug', $slug)->first();
        if ($local) {
            return $local->name_en;
        }

        return null;
    }

    /**
     * Whether a non-empty result is ready to render.
     */
    public function getHasResultProperty(): bool
    {
        return $this->hasScaled && $this->estimatedTotal !== null;
    }

    public function render(): View
    {
        return view('livewire.recipe-planner');
    }
}
