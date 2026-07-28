@php
    $title = 'Import recipes from JSON';
@endphp

<x-layouts.app :title="$title">
    {{-- PAGE HEADER --}}
    <header class="mb-8 md:mb-10">
        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-primary mb-3">
            <span class="inline-block w-6 align-middle border-t border-primary/60 mr-2" aria-hidden="true"></span>
            Bulk upload
        </p>
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div>
                <h1 class="font-display text-3xl md:text-5xl font-semibold tracking-tight text-base-content leading-tight">
                    Import recipes from JSON
                </h1>
                <p class="mt-2 max-w-prose text-base text-base-content/70 leading-relaxed">
                    Bring in your full recipe book at once. We'll validate every recipe and only reject the bad ones.
                </p>
            </div>
            <x-button
                label="Back to planner"
                icon="o-arrow-left"
                link="/recipes/plan"
                class="btn-ghost touch-target"
            />
        </div>
    </header>

    {{-- INSTRUCTIONS / FORMAT GUIDE --}}
    <x-card
        title="JSON format"
        subtitle="Top-level object with a 'recipes' array. One object per recipe."
        shadow
        class="bg-base-100 border border-base-content/10 mb-6"
    >
        <dl class="grid gap-3 sm:grid-cols-2 text-sm">
            <div>
                <dt class="font-semibold text-base-content">Required top-level shape</dt>
                <dd class="mt-1 font-mono text-xs text-base-content/80">
                    { "recipes": [ { ... } ] }
                </dd>
            </div>
            <div>
                <dt class="font-semibold text-base-content">Required recipe fields</dt>
                <dd class="mt-1 font-mono text-xs text-base-content/80">
                    slug, name_en, base_servings, ingredients
                </dd>
            </div>
            <div>
                <dt class="font-semibold text-base-content">Required ingredient fields</dt>
                <dd class="mt-1 font-mono text-xs text-base-content/80">
                    name_en, quantity_in_base_unit, scaling_mode, sort_order
                </dd>
            </div>
            <div>
                <dt class="font-semibold text-base-content">scaling_mode values</dt>
                <dd class="mt-1 font-mono text-xs text-base-content/80">
                    linear, fixed, step
                </dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="font-semibold text-base-content">Notes</dt>
                <dd class="mt-1 text-base-content/70 leading-relaxed">
                    Each ingredient's <span class="font-mono">name_en</span> must match a product in your
                    catalog — otherwise that ingredient is skipped (with a warning in the summary) but the rest
                    of the recipe still lands. Re-uploading the same file updates existing recipes by
                    <span class="font-mono">slug</span>; no duplicates will be created.
                </dd>
            </div>
        </dl>
    </x-card>

    {{-- IMPORTER (Livewire) --}}
    <livewire:recipe-json-importer :key="'recipe-json-importer'" />
</x-layouts.app>