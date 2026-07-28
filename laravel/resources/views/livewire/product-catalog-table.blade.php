<?php
/**
 * @var \Livewire\Livewire $__livewire
 * @var \App\Livewire\ProductCatalogTable $this
 */
?>
<div>
    {{-- Search bar --}}
    <div class="flex flex-col sm:flex-row gap-3 sm:items-end mb-5">
        <x-input
            wire:model.live.debounce.300ms="search"
            placeholder="Search by product name…"
            icon="o-magnifying-glass"
            label="Search products"
            hint="Type to filter by name. Press Esc to clear."
            class="flex-1"
            autocomplete="off"
        />
        @if ($search !== '')
            <x-button
                label="Clear"
                icon="o-x-mark"
                wire:click="clearSearch"
                class="btn-ghost touch-target"
            />
        @endif
        <x-button
            label="Import CSV"
            icon="o-arrow-up-tray"
            link="/products/import"
            class="btn-primary touch-target"
        />
    </div>

    @if ($this->products->count() === 0)
        <x-alert
            icon="o-magnifying-glass"
            title="No products match your search"
            description="Try a different keyword, or clear the search to see everything."
            class="alert-soft alert-info"
        />
    @else
        <x-card class="bg-base-100 border border-base-content/10 p-0" shadow>
            {{--
                Mobile: horizontal scroll on the table so all columns stay
                legible at 375px. Desktop: no scroll.
            --}}
            <div class="overflow-x-auto">
                <x-table
                    :headers="[
                        ['key' => 'name_en', 'label' => 'Product', 'class' => 'whitespace-nowrap'],
                        ['key' => 'category', 'label' => 'Category'],
                        ['key' => 'base_unit', 'label' => 'Base', 'class' => 'text-center'],
                        ['key' => 'price_bdt', 'label' => 'Price (BDT)', 'class' => 'text-right font-mono tabular-nums whitespace-nowrap'],
                        ['key' => 'price_unit', 'label' => 'Per', 'class' => 'text-center'],
                    ]"
                    :rows="$this->products"
                    striped
                    with-pagination
                >
                    @scope('cell_name_en', $row)
                        <span class="font-medium text-base-content">{{ $row->name_en }}</span>
                    @endscope
                    @scope('cell_category', $row)
                        <span class="text-base-content/70">{{ $row->category ?? '—' }}</span>
                    @endscope
                    @scope('cell_base_unit', $row)
                        <span class="badge badge-ghost badge-sm font-mono">{{ $row->base_unit }}</span>
                    @endscope
                    @scope('cell_price_bdt', $row)
                        ৳{{ number_format((float) $row->price_bdt, 2) }}
                    @endscope
                    @scope('cell_price_unit', $row)
                        <span class="font-mono text-sm">/ {{ $row->price_unit }}</span>
                    @endscope
                </x-table>
            </div>
        </x-card>

        <p class="mt-3 text-xs text-base-content/55 font-mono">
            {{ $this->products->total() }} {{ \Illuminate\Support\Str::plural('product', $this->products->total()) }} ·
            showing {{ $this->products->count() }} on this page
        </p>
    @endif
</div>