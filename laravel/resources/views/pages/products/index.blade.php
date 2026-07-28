@php
    /** @var bool $hasProducts */
    $title = 'Product catalog';
@endphp

<x-layouts.app :title="$title">
    {{-- PAGE HEADER --}}
    <header class="mb-8 md:mb-10">
        <p class="text-xs font-semibold uppercase tracking-[0.22em] text-primary mb-3">
            <span class="inline-block w-6 align-middle border-t border-primary/60 mr-2" aria-hidden="true"></span>
            Pantry inventory
        </p>
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
            <div>
                <h1 class="font-display text-3xl md:text-5xl font-semibold tracking-tight text-base-content leading-tight">
                    Product catalog
                </h1>
                <p class="mt-2 max-w-prose text-base text-base-content/70 leading-relaxed">
                    The price book behind every list. Search by name, or import a CSV to update it.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-button
                    label="Import CSV"
                    icon="o-arrow-up-tray"
                    link="/products/import"
                    class="btn-primary touch-target"
                />
                <x-button
                    label="Download template"
                    icon="o-arrow-down-tray"
                    link="/products/template.csv"
                    class="btn-ghost touch-target"
                />
            </div>
        </div>
    </header>

    @if (! $hasProducts)
        {{-- EMPTY STATE --}}
        <x-card
            shadow
            class="bg-base-100 border border-base-content/10 rounded-box"
        >
            <div class="text-center py-8 px-4 max-w-md mx-auto">
                <div
                    class="mx-auto mb-5 w-14 h-14 rounded-full bg-primary/10 flex items-center justify-center"
                    aria-hidden="true"
                >
                    <x-icon name="o-rectangle-stack" class="w-7 h-7 text-primary" />
                </div>
                <h2 class="font-display text-2xl font-semibold">No products yet</h2>
                <p class="mt-2 text-base-content/70 leading-relaxed">
                    The catalog is empty. Start by importing a CSV — there's a template
                    ready to download if you'd rather not write one from scratch.
                </p>
                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    <x-button
                        label="Import CSV"
                        icon="o-arrow-up-tray"
                        link="/products/import"
                        class="btn-primary touch-target"
                    />
                    <x-button
                        label="Download template"
                        icon="o-arrow-down-tray"
                        link="/products/template.csv"
                        class="btn-ghost touch-target"
                    />
                </div>
            </div>
        </x-card>
    @else
        {{-- CATALOG TABLE (Livewire) --}}
        <livewire:product-catalog-table :key="'catalog-table'" />
    @endif
</x-layouts.app>