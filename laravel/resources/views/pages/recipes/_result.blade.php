<?php
/**
 * @var \App\Livewire\RecipePlanner $this
 */
?>
<x-card
    shadow
    class="bg-base-100 border border-base-content/10 overflow-hidden"
>
    {{-- HEADLINE TOTAL --}}
    <div class="px-5 pt-6 pb-5 md:px-8 md:pt-8 md:pb-7 bg-gradient-to-br from-primary/8 via-base-100 to-secondary/8 border-b border-base-content/10">
        <p class="text-[0.65rem] uppercase tracking-[0.22em] text-base-content/55 mb-2">
            Estimated total
        </p>
        <p
            class="font-mono font-semibold tabular-nums leading-none text-base-content text-5xl md:text-6xl"
            aria-live="polite"
            aria-atomic="true"
            data-test="estimated-total"
        >
            <span class="text-base-content/40 text-3xl md:text-4xl align-top">৳</span>{{ number_format((float) $estimatedTotal, 2) }}
        </p>

        <div class="mt-4 flex flex-wrap items-baseline gap-x-5 gap-y-1 text-sm text-base-content/70">
            @if ($recipeName)
                <span class="font-display font-medium text-base-content">{{ $recipeName }}</span>
            @endif
            <span class="font-mono tabular-nums">
                for {{ (int) $this->people }} {{ \Illuminate\Support\Str::plural('person', (int) $this->people) }}
                @if ($baseServings)
                    · base {{ $baseServings }} {{ \Illuminate\Support\Str::plural('servings', $baseServings) }}
                @endif
            </span>
        </div>
    </div>

    {{-- INGREDIENTS TABLE --}}
    @if (count($ingredients) === 0)
        <div class="px-5 py-8 text-center text-base-content/70">
            <p>This recipe has no ingredients yet. Edit it to add some.</p>
        </div>
    @else
        <div class="overflow-x-auto">
            <x-table
                :headers="[
                    ['key' => 'name_en', 'label' => 'Ingredient', 'class' => 'whitespace-nowrap'],
                    ['key' => 'quantity_display', 'label' => 'Quantity', 'class' => 'whitespace-nowrap text-right font-mono tabular-nums'],
                    ['key' => 'base_unit', 'label' => 'Base', 'class' => 'text-center'],
                    ['key' => 'price_bdt_per_base_unit', 'label' => 'Per base', 'class' => 'text-right font-mono tabular-nums whitespace-nowrap'],
                    ['key' => 'line_total_bdt', 'label' => 'Line total', 'class' => 'text-right font-mono tabular-nums whitespace-nowrap font-semibold'],
                ]"
                :rows="$ingredients"
                striped
            >
                @scope('cell_name_en', $row)
                    <span class="font-medium text-base-content">{{ $row['name_en'] }}</span>
                @endscope
                @scope('cell_base_unit', $row)
                    <span class="badge badge-ghost badge-sm font-mono">{{ $row['base_unit'] }}</span>
                @endscope
                @scope('cell_price_bdt_per_base_unit', $row)
                    ৳{{ number_format((float) $row['price_bdt_per_base_unit'], 3) }}
                @endscope
                @scope('cell_line_total_bdt', $row)
                    <span class="text-base-content">৳{{ number_format((float) $row['line_total_bdt'], 2) }}</span>
                @endscope
            </x-table>
        </div>

        <p class="px-5 py-3 text-xs text-base-content/55 font-mono border-t border-base-content/10">
            {{ count($ingredients) }} {{ \Illuminate\Support\Str::plural('line', count($ingredients)) }} ·
            totals in BDT · quantities from FastAPI scaling
        </p>
    @endif
</x-card>
