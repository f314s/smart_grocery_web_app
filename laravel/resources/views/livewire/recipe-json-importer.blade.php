<?php
/**
 * @var \App\Livewire\RecipeJsonImporter $this
 */
?>
<div
    x-data="{ summary: null }"
    @recipe-imported.window="summary = $event.detail.summary; $nextTick(() => { document.getElementById('recipe-summary')?.scrollIntoView({ behavior: 'smooth', block: 'start' }); })"
    class="space-y-6"
>
    {{-- Upload form --}}
    <x-card
        title="Upload recipes from JSON"
        subtitle="Up to 1 MB. Top-level shape: a 'recipes' array."
        shadow
        class="bg-base-100 border border-base-content/10"
    >
        <form
            wire:submit.prevent="import"
            enctype="multipart/form-data"
            class="space-y-4"
            aria-describedby="json-help"
        >
            <div id="json-help" class="text-sm text-base-content/70 leading-relaxed">
                Pick a JSON file with one or more recipes. We'll validate every recipe and only reject the
                bad ones — good recipes still get imported. Re-uploading the same file updates existing
                recipes by <span class="font-mono">slug</span>; no duplicates will be created.
            </div>

            <x-file
                wire:model="json"
                label="JSON file"
                hint="Max 1 MB. .json or .txt accepted."
                accept=".json,.txt,application/json"
                class="touch-target"
            />

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <x-button
                    type="submit"
                    label="Import JSON"
                    icon="o-arrow-up-tray"
                    class="btn-primary touch-target"
                    wire:loading.attr="disabled"
                    wire:target="import"
                />
                <x-button
                    label="Download template"
                    icon="o-arrow-down-tray"
                    link="/recipes/template.json"
                    class="btn-ghost touch-target"
                />
                <x-button
                    label="Back to planner"
                    icon="o-arrow-left"
                    link="/recipes/plan"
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
            id="recipe-summary"
            role="status"
            aria-live="polite"
            aria-atomic="true"
            class="space-y-4"
        >
            @php
                $summaryText = sprintf(
                    '%d recipe%s inserted, %d updated, %d ingredient%s populated, %d skipped (missing product), %d recipe error%s.',
                    $summary['recipes_inserted'],
                    $summary['recipes_inserted'] === 1 ? '' : 's',
                    $summary['recipes_updated'],
                    $summary['ingredients_inserted'],
                    $summary['ingredients_inserted'] === 1 ? '' : 's',
                    $summary['skipped_missing_products'],
                    count($summary['errors']),
                    count($summary['errors']) === 1 ? '' : 's',
                );
                $alertClass = count($summary['errors']) === 0 ? 'alert-soft alert-success' : 'alert-soft alert-warning';
            @endphp
            <x-alert
                icon="o-check-circle"
                title="Import complete"
                :description="$summaryText"
                :class="$alertClass"
                shadow
            >
                <x-slot:actions>
                    <x-button
                        label="View planner"
                        icon="o-arrow-right"
                        link="/recipes/plan"
                        class="btn-sm btn-primary touch-target"
                    />
                </x-slot:actions>
            </x-alert>

            @if (count($summary['errors']) > 0)
                <x-card
                    title="Recipe errors"
                    :subtitle="count($summary['errors']) . ' recipe(s) skipped. Fix and re-upload — good recipes are already in the database.'"
                    shadow
                    class="bg-base-100 border border-base-content/10"
                >
                    <div class="overflow-x-auto">
                        <x-table
                            :headers="[
                                ['key' => 'index', 'label' => '#', 'class' => 'whitespace-nowrap'],
                                ['key' => 'slug', 'label' => 'slug'],
                                ['key' => 'errors', 'label' => 'Errors'],
                            ]"
                            :rows="collect($summary['errors'])->map(fn ($e) => [
                                'index' => $e['index'] + 1,
                                'slug' => $e['slug'] ?? '—',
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