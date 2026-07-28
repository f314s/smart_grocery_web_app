<?php
/**
 * @var \App\Livewire\QuickGroceryList $this
 */
?>
<div class="grid gap-6">
    {{-- ADD ITEM FORM --}}
    <x-card
        title="Quick grocery list"
        subtitle="Add items as you spot them. The total updates after every add."
        shadow
        class="bg-base-100 border border-base-content/10"
    >
        <form
            wire:submit.prevent="addItem"
            class="space-y-5"
            aria-describedby="quick-list-help"
        >
            <p id="quick-list-help" class="sr-only">
                Pick a product, enter a quantity, choose a unit, then add to the list.
            </p>

            <div class="grid gap-4 md:grid-cols-[2fr_1fr_1fr_auto] md:items-end">
                {{-- Product --}}
                <div>
                    <label for="ql-product" class="label-text font-medium text-base-content">
                        Product
                    </label>
                    <select
                        id="ql-product"
                        wire:model="productId"
                        class="select select-bordered w-full mt-2 min-h-[44px] text-base"
                        aria-invalid="{{ $errors->has('productId') ? 'true' : 'false' }}"
                        aria-describedby="ql-product-error"
                    >
                        <option value="">— Choose a product —</option>
                        @foreach ($this->products as $product)
                            <option value="{{ $product->id }}">
                                {{ $product->name_en }}
                                @if ($product->category)
                                    · {{ $product->category }}
                                @endif
                            </option>
                        @endforeach
                    </select>
                    @error('productId')
                        <p id="ql-product-error" class="mt-1.5 text-sm text-error" role="alert">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Quantity --}}
                <div>
                    <label for="ql-quantity" class="label-text font-medium text-base-content">
                        Quantity
                    </label>
                    <input
                        id="ql-quantity"
                        type="number"
                        step="0.001"
                        min="0.001"
                        wire:model="quantity"
                        inputmode="decimal"
                        placeholder="1.5"
                        class="input input-bordered w-full mt-2 min-h-[44px] text-base font-mono tabular-nums"
                        aria-invalid="{{ $errors->has('quantity') ? 'true' : 'false' }}"
                        aria-describedby="ql-quantity-error"
                    />
                    @error('quantity')
                        <p id="ql-quantity-error" class="mt-1.5 text-sm text-error" role="alert">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Unit --}}
                <div>
                    <label for="ql-unit" class="label-text font-medium text-base-content">
                        Unit
                    </label>
                    <select
                        id="ql-unit"
                        wire:model="unit"
                        class="select select-bordered w-full mt-2 min-h-[44px] text-base font-mono"
                        aria-invalid="{{ $errors->has('unit') ? 'true' : 'false' }}"
                        aria-describedby="ql-unit-error"
                    >
                        @foreach ($this->availableUnits as $u)
                            <option value="{{ $u }}">{{ $u }}</option>
                        @endforeach
                    </select>
                    @error('unit')
                        <p id="ql-unit-error" class="mt-1.5 text-sm text-error" role="alert">
                            {{ $message }}
                        </p>
                    @enderror
                </div>

                {{-- Submit --}}
                <div>
                    <x-button
                        type="submit"
                        label="Add"
                        icon="o-plus"
                        class="btn-primary touch-target w-full md:w-auto min-h-[44px]"
                        wire:loading.attr="disabled"
                        wire:target="addItem"
                    />
                </div>
            </div>

            <span
                wire:loading
                wire:target="addItem"
                class="text-sm text-base-content/60"
                aria-live="polite"
            >
                Pricing…
            </span>
        </form>
    </x-card>

    {{-- ERROR --}}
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

    {{-- EMPTY STATE --}}
    @if (empty($items))
        <x-card
            shadow
            class="bg-base-100 border border-base-content/10 border-dashed"
        >
            <div class="text-center py-8 px-4 max-w-md mx-auto">
                <div
                    class="mx-auto mb-5 w-14 h-14 rounded-full bg-secondary/10 flex items-center justify-center"
                    aria-hidden="true"
                >
                    <x-icon name="o-shopping-bag" class="w-7 h-7 text-secondary" />
                </div>
                <h2 class="font-display text-xl font-semibold text-base-content">
                    Your list is empty
                </h2>
                <p class="mt-2 text-sm text-base-content/70 leading-relaxed">
                    Add your first item to start the list.
                </p>
            </div>
        </x-card>
    @else
        {{-- ITEMS TABLE --}}
        <x-card
            shadow
            class="bg-base-100 border border-base-content/10 overflow-hidden"
        >
            <div class="overflow-x-auto">
                <x-table
                    :headers="[
                        ['key' => 'name_en', 'label' => 'Product', 'class' => 'whitespace-nowrap'],
                        ['key' => 'quantity_display', 'label' => 'Quantity', 'class' => 'whitespace-nowrap text-right font-mono tabular-nums'],
                        ['key' => 'price_bdt_per_base_unit', 'label' => 'Per base', 'class' => 'text-right font-mono tabular-nums whitespace-nowrap'],
                        ['key' => 'line_total_bdt', 'label' => 'Line total', 'class' => 'text-right font-mono tabular-nums whitespace-nowrap font-semibold'],
                        ['key' => 'actions', 'label' => '', 'class' => 'text-right'],
                    ]"
                    :rows="$this->tableRows()"
                    striped
                >
                    @scope('cell_name_en', $row)
                        <span class="font-medium text-base-content">{{ $row['name_en'] }}</span>
                    @endscope
                    @scope('cell_price_bdt_per_base_unit', $row)
                        ৳{{ number_format((float) $row['price_bdt_per_base_unit'], 3) }}
                    @endscope
                    @scope('cell_line_total_bdt', $row)
                        <span class="text-base-content">৳{{ number_format((float) $row['line_total_bdt'], 2) }}</span>
                    @endscope
                    @scope('cell_actions', $row)
                        <button
                            type="button"
                            wire:click="removeItem({{ (int) $row['_local_id'] }})"
                            class="btn btn-ghost btn-sm touch-target inline-flex items-center gap-1 text-error"
                            aria-label="Remove {{ $row['name_en'] }} from the list"
                        >
                            <x-icon name="o-trash" class="w-4 h-4" aria-hidden="true" />
                            <span>Remove</span>
                        </button>
                    @endscope
                </x-table>
            </div>
        </x-card>

        {{-- HEADLINE TOTAL --}}
        <x-card
            shadow
            class="bg-base-100 border border-base-content/10 overflow-hidden"
            aria-live="polite"
            aria-atomic="true"
        >
            <div class="px-5 pt-6 pb-5 md:px-8 md:pt-7 md:pb-7 bg-gradient-to-br from-secondary/8 via-base-100 to-accent/8">
                <div class="flex items-end justify-between gap-4 flex-wrap">
                    <div>
                        <p class="text-[0.65rem] uppercase tracking-[0.22em] text-base-content/55 mb-2">
                            Estimated total
                        </p>
                        <p
                            class="font-mono font-semibold tabular-nums leading-none text-base-content text-5xl md:text-6xl"
                            data-test="estimated-total"
                        >
                            <span class="text-base-content/40 text-3xl md:text-4xl align-top">৳</span>{{ number_format((float) ($estimatedTotal ?? 0), 2) }}
                        </p>
                    </div>
                    <p class="text-sm text-base-content/70 font-mono tabular-nums">
                        {{ count($items) }} {{ \Illuminate\Support\Str::plural('item', count($items)) }}
                    </p>
                </div>
            </div>
        </x-card>
    @endif
</div>
