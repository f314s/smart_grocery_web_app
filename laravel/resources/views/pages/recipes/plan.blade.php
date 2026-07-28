@php
    $title = 'Recipe planner';
@endphp

<x-layouts.app :title="$title">
    <header class="mb-8 md:mb-10">
        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-primary mb-3">
            <span class="inline-block w-6 align-middle border-t border-primary/60 mr-2" aria-hidden="true"></span>
            From the recipe book
        </p>
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div>
                <h1 class="font-display text-3xl md:text-5xl font-semibold tracking-tight text-base-content leading-tight">
                    Recipe planner
                </h1>
                <p class="mt-2 max-w-prose text-base text-base-content/70 leading-relaxed">
                    Pick a dish, set a headcount. Every ingredient scales, every line prices.
                    The number at the end is the one that matters.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-button
                    label="Open quick list instead"
                    icon="o-shopping-bag"
                    link="/quick-list"
                    class="btn-ghost touch-target"
                />
                <x-button
                    label="Import recipes"
                    icon="o-arrow-up-tray"
                    link="/recipes/import"
                    class="btn-ghost touch-target"
                />
            </div>
        </div>
    </header>

    <livewire:recipe-planner :key="'recipe-planner'" />
</x-layouts.app>
