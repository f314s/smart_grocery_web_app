@php
    $title = 'Import products from CSV';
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
                    Import products from CSV
                </h1>
                <p class="mt-2 max-w-prose text-base text-base-content/70 leading-relaxed">
                    Bring in your full pantry list at once. We'll validate every row and only reject the bad ones.
                </p>
            </div>
            <x-button
                label="Back to catalog"
                icon="o-arrow-left"
                link="/products"
                class="btn-ghost touch-target"
            />
        </div>
    </header>

    {{-- INSTRUCTIONS / FORMAT GUIDE --}}
    <x-card
        title="CSV format"
        subtitle="One row per product. Header row is required."
        shadow
        class="bg-base-100 border border-base-content/10 mb-6"
    >
        <dl class="grid gap-3 sm:grid-cols-2 text-sm">
            <div>
                <dt class="font-semibold text-base-content">Required columns</dt>
                <dd class="mt-1 font-mono text-xs text-base-content/80">
                    name_en, base_unit, price_bdt, price_unit, last_updated_at
                </dd>
            </div>
            <div>
                <dt class="font-semibold text-base-content">Optional columns</dt>
                <dd class="mt-1 font-mono text-xs text-base-content/80">
                    category, package_size, source_note
                </dd>
            </div>
            <div>
                <dt class="font-semibold text-base-content">base_unit values</dt>
                <dd class="mt-1 font-mono text-xs text-base-content/80">
                    g, ml, pc, pk
                </dd>
            </div>
            <div>
                <dt class="font-semibold text-base-content">price_unit values</dt>
                <dd class="mt-1 font-mono text-xs text-base-content/80">
                    g, kg, ml, L, pc, pk
                </dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="font-semibold text-base-content">Notes</dt>
                <dd class="mt-1 text-base-content/70 leading-relaxed">
                    Use a dot decimal (e.g., <span class="font-mono">95.00</span>) — commas will be rejected.
                    Re-uploading the same file updates existing products by <span class="font-mono">name_en</span>;
                    no duplicates will be created.
                </dd>
            </div>
        </dl>
    </x-card>

    {{-- IMPORTER (Livewire) --}}
    <livewire:csv-importer :key="'csv-importer'" />
</x-layouts.app>