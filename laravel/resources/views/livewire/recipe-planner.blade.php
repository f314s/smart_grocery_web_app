<?php
/**
 * @var \App\Livewire\RecipePlanner $this
 */
?>
<div class="grid gap-6 lg:grid-cols-[1fr_1.4fr] items-start">
    {{-- LEFT COLUMN: form --}}
    <x-card
        title="Recipe planner"
        subtitle="Pick a dish and a headcount. Scaling and pricing live in FastAPI."
        shadow
        class="bg-base-100 border border-base-content/10"
    >
        <form
            wire:submit.prevent="scale"
            class="space-y-5"
            aria-describedby="recipe-planner-help"
        >
            <p id="recipe-planner-help" class="text-sm text-base-content/70 leading-relaxed">
                We scale every ingredient to your headcount and price it from your product
                catalogue. Only recipes with at least one ingredient are listed.
            </p>

            {{-- Recipe selector --}}
            <div>
                <label for="recipe-slug" class="label-text font-medium text-base-content">
                    Recipe
                </label>
                <select
                    id="recipe-slug"
                    wire:model="recipeSlug"
                    class="select select-bordered w-full mt-2 min-h-[44px] text-base"
                    aria-describedby="recipe-slug-error"
                    aria-invalid="{{ $errors->has('recipeSlug') ? 'true' : 'false' }}"
                >
                    <option value="">— Choose a recipe —</option>
                    @foreach ($this->recipes as $recipe)
                        <option value="{{ $recipe->slug }}">
                            {{ $recipe->name_en }}
                        </option>
                    @endforeach
                </select>
                @error('recipeSlug')
                    <p id="recipe-slug-error" class="mt-1.5 text-sm text-error" role="alert">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            {{-- People input --}}
            <div>
                <label for="people" class="label-text font-medium text-base-content">
                    People
                </label>
                <input
                    id="people"
                    type="number"
                    wire:model="people"
                    min="1"
                    max="200"
                    inputmode="numeric"
                    class="input input-bordered w-full mt-2 min-h-[44px] text-base font-mono tabular-nums"
                    aria-describedby="people-hint people-error"
                    aria-invalid="{{ $errors->has('people') ? 'true' : 'false' }}"
                />
                <p id="people-hint" class="mt-1.5 text-xs text-base-content/60">
                    How many people are you cooking for? Must be at least 1.
                </p>
                @error('people')
                    <p id="people-error" class="mt-1.5 text-sm text-error" role="alert">
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <x-button
                    type="submit"
                    label="Scale the recipe"
                    icon="o-scale"
                    class="btn-primary touch-target"
                    wire:loading.attr="disabled"
                    wire:target="scale"
                />
                <span
                    wire:loading
                    wire:target="scale"
                    class="text-sm text-base-content/60"
                    aria-live="polite"
                >
                    Asking the pricing service…
                </span>
            </div>
        </form>
    </x-card>

    {{-- RIGHT COLUMN: result --}}
    <div
        class="space-y-5"
        aria-live="polite"
        aria-atomic="false"
    >
        @if ($apiError)
            <div role="alert">
                <x-alert
                    icon="o-exclamation-triangle"
                    title="Pricing service said no"
                    :description="$apiError"
                    class="alert-soft alert-error"
                    shadow
                />
            </div>
        @endif

        @if (! $hasScaled && ! $apiError)
            <x-card
                shadow
                class="bg-base-100 border border-base-content/10 border-dashed"
            >
                <div class="text-center py-8 px-4 max-w-md mx-auto">
                    <div
                        class="mx-auto mb-5 w-14 h-14 rounded-full bg-primary/10 flex items-center justify-center"
                        aria-hidden="true"
                    >
                        <x-icon name="o-clipboard-document-list" class="w-7 h-7 text-primary" />
                    </div>
                    <h2 class="font-display text-xl font-semibold text-base-content">
                        Your scaled list lands here
                    </h2>
                    <p class="mt-2 text-sm text-base-content/70 leading-relaxed">
                        Pick a recipe and people count to see the scaled list.
                    </p>
                </div>
            </x-card>
        @endif

        @if ($hasScaled && $estimatedTotal !== null)
            @include('pages.recipes._result')
        @endif
    </div>
</div>
