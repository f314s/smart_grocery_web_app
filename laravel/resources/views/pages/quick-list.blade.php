@php
    $title = 'Quick grocery list';
@endphp

<x-layouts.app :title="$title">
    <header class="mb-8 md:mb-10">
        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-secondary mb-3">
            <span class="inline-block w-6 align-middle border-t border-secondary/60 mr-2" aria-hidden="true"></span>
            Hand-rolled bazaar list
        </p>
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div>
                <h1 class="font-display text-3xl md:text-5xl font-semibold tracking-tight text-base-content leading-tight">
                    Quick grocery list
                </h1>
                <p class="mt-2 max-w-prose text-base text-base-content/70 leading-relaxed">
                    Throw items in as you remember them. Totals update after every add —
                    so the surprise is at home, not at the till.
                </p>
            </div>
            <x-button
                label="Open recipe planner instead"
                icon="o-book-open"
                link="/recipes/plan"
                class="btn-ghost touch-target"
            />
        </div>
    </header>

    <livewire:quick-grocery-list :key="'quick-grocery-list'" />
</x-layouts.app>
