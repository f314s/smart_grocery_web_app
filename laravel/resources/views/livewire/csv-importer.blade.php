<?php
/**
 * @var \App\Livewire\CsvImporter $this
 */
?>
<div
    x-data="{ summary: null }"
    @csv-imported.window="summary = $event.detail.summary; $nextTick(() => { document.getElementById('csv-summary')?.scrollIntoView({ behavior: 'smooth', block: 'start' }); })"
    class="space-y-6"
>
    {{-- Upload form --}}
    <x-card
        title="Upload a product CSV"
        subtitle="Up to 1 MB. Required columns: name_en, base_unit, price_bdt, price_unit, last_updated_at."
        shadow
        class="bg-base-100 border border-base-content/10"
    >
        <form
            wire:submit.prevent="import"
            enctype="multipart/form-data"
            class="space-y-4"
            aria-describedby="csv-help"
        >
            <div id="csv-help" class="text-sm text-base-content/70 leading-relaxed">
                Pick a CSV file with one product per row. We'll validate every row and only reject the
                bad ones — good rows still get imported.
            </div>

            <x-file
                wire:model="csv"
                label="CSV file"
                hint="Max 1 MB. .csv or .txt accepted."
                accept=".csv,.txt,text/csv"
                class="touch-target"
            />

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <x-button
                    type="submit"
                    label="Import CSV"
                    icon="o-arrow-up-tray"
                    class="btn-primary touch-target"
                    wire:loading.attr="disabled"
                    wire:target="import"
                />
                <x-button
                    label="Download template"
                    icon="o-arrow-down-tray"
                    link="/products/template.csv"
                    class="btn-ghost touch-target"
                />
                <x-button
                    label="Back to catalog"
                    icon="o-arrow-left"
                    link="/products"
                    class="btn-ghost touch-target"
                />

                <span
                    wire:loading
                    wire:target="import"
                    class="text-sm text-base-content/60 ml-auto"
                    aria-live="polite"
                >
                    Importing…
                </span>
            </div>
        </form>
    </x-card>

    {{-- Whole-file error --}}
    @if ($fileError)
        <div role="alert" aria-live="assertive">
            <x-alert
                icon="o-exclamation-triangle"
                title="Import failed"
                :description="$fileError"
                class="alert-soft alert-error"
                shadow
            />
        </div>
    @endif

    {{-- Summary --}}
    @if ($summary)
        <div
            id="csv-summary"
            role="status"
            aria-live="polite"
            aria-atomic="true"
            class="space-y-4"
        >
            <x-alert
                icon="o-check-circle"
                title="Import complete"
                :description="sprintf(
                    '%d inserted, %d updated, %d row error%s.',
                    $summary['inserted'],
                    $summary['updated'],
                    count($summary['errors']),
                    count($summary['errors']) === 1 ? '' : 's',
                )"
                class="{{ count($summary['errors']) === 0 ? 'alert-soft alert-success' : 'alert-soft alert-warning' }}"
                shadow
            >
                <x-slot:actions>
                    <x-button
                        label="View catalog"
                        icon="o-arrow-right"
                        link="/products"
                        class="btn-sm btn-primary touch-target"
                    />
                </x-slot:actions>
            </x-alert>

            @if (count($summary['errors']) > 0)
                <x-card
                    title="Row errors"
                    :subtitle="count($summary['errors']) . ' row(s) skipped. Fix and re-upload — good rows are already in the database.'"
                    shadow
                    class="bg-base-100 border border-base-content/10"
                >
                    <div class="overflow-x-auto">
                        <x-table
                            :headers="[
                                ['key' => 'row', 'label' => 'Row', 'class' => 'whitespace-nowrap'],
                                ['key' => 'name_en', 'label' => 'name_en'],
                                ['key' => 'errors', 'label' => 'Errors'],
                            ]"
                            :rows="collect($summary['errors'])->map(fn ($e) => [
                                'row' => $e['row'],
                                'name_en' => $e['name_en'] ?? '—',
                                'errors' => $e['errors'],
                            ])"
                            striped
                        >
                            @scope('cell_errors', $row)
                                <ul class="space-y-1">
                                    @foreach ($row['errors'] as $msg)
                                        <li class="flex items-start gap-2 text-sm text-error">
                                            <span aria-hidden="true" class="mt-1 inline-block w-1.5 h-1.5 rounded-full bg-error shrink-0"></span>
                                            <span>{{ $msg }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endscope
                        </x-table>
                    </div>
                </x-card>
            @endif
        </div>
    @endif
</div>