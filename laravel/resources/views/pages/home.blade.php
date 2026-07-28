@php
    /** @var \Illuminate\View\View $__view */
    $title = 'Plan your bazaar run';
@endphp

<x-layouts.app :title="$title">
    {{-- HERO --}}
    <section class="grid gap-10 md:grid-cols-[1.4fr_1fr] md:items-end">
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.22em] text-primary mb-4">
                <span class="inline-block w-6 align-middle border-t border-primary/60 mr-2" aria-hidden="true"></span>
                Edition 01 · the household ledger
            </p>
            <h1 class="font-display text-4xl sm:text-5xl md:text-6xl font-semibold tracking-tight leading-[1.05] text-base-content">
                Build a grocery list the way
                <span class="text-primary italic">a cook</span>
                would write one.
            </h1>
            <p class="mt-6 max-w-prose text-base md:text-lg text-base-content/75 leading-relaxed">
                Pick a recipe and a headcount, or throw together a quick list from whatever's already
                in the kitchen. Every line ends in a single number — the
                <em class="not-italic font-semibold text-base-content">estimated total</em> —
                so the surprise is at home, not at the till.
            </p>
        </div>

        <aside class="hidden md:block ledger-card" aria-hidden="true">
            <div class="rounded-box border border-base-content/10 bg-base-100/70 grain-field p-6">
                <p class="text-[0.65rem] uppercase tracking-[0.22em] text-base-content/55">Today's tally</p>
                <p class="mt-3 font-mono text-5xl font-semibold text-base-content tabular-nums leading-none">
                    ৳1,284<span class="text-base-content/40 text-3xl">.50</span>
                </p>
                <ul class="mt-5 text-sm space-y-2 font-mono tabular-nums">
                    <li class="flex justify-between"><span class="text-base-content/70">Biryani · 6 ppl</span><span>৳842</span></li>
                    <li class="flex justify-between"><span class="text-base-content/70">Onion · 1 kg</span><span>৳120</span></li>
                    <li class="flex justify-between"><span class="text-base-content/70">Ghee · 200 g</span><span>৳322.50</span></li>
                </ul>
                <p class="mt-4 text-[0.7rem] text-base-content/55">Sample numbers. Real prices come from your catalogue.</p>
            </div>
        </aside>
    </section>

    {{-- TWO CARDS --}}
    <section class="mt-14 md:mt-20">
        <div class="flex items-baseline justify-between mb-6">
            <h2 class="font-display text-2xl md:text-3xl font-semibold">Choose your starting point</h2>
            <p class="hidden md:block text-sm text-base-content/60">Two doors, same pantry.</p>
        </div>

        <div class="grid gap-6 md:grid-cols-2">
            {{-- RECIPE PLANNER CARD --}}
            <x-card
                title="Recipe planner"
                subtitle="Pick a dish, set a headcount, get a list."
                class="card-link group bg-base-100 border border-base-content/10 rounded-box p-6 md:p-8"
                shadow
            >
                <x-slot:figure>
                    <div class="bg-gradient-to-br from-primary/15 via-base-100 to-secondary/15 p-6 md:p-8 border-b border-base-content/10 -m-6 md:-m-8 mb-6 md:mb-8">
                        <div class="flex items-center justify-between">
                            <span class="text-[0.65rem] uppercase tracking-[0.22em] text-base-content/55">For 6 people</span>
                            <span class="font-mono text-xs text-base-content/55">3 servings × 2</span>
                        </div>
                        <p class="font-display text-3xl md:text-4xl font-semibold mt-2 leading-tight">
                            Chicken Biryani
                        </p>
                        <ul class="mt-5 grid grid-cols-2 gap-x-4 gap-y-2 font-mono text-sm tabular-nums">
                            <li class="flex justify-between border-b border-dashed border-base-content/15 pb-1"><span class="text-base-content/70">Rice</span><span>900 g</span></li>
                            <li class="flex justify-between border-b border-dashed border-base-content/15 pb-1"><span class="text-base-content/70">Onion</span><span>600 g</span></li>
                            <li class="flex justify-between border-b border-dashed border-base-content/15 pb-1"><span class="text-base-content/70">Ghee</span><span>200 g</span></li>
                            <li class="flex justify-between border-b border-dashed border-base-content/15 pb-1"><span class="text-base-content/70">Chicken</span><span>1.2 kg</span></li>
                        </ul>
                    </div>
                </x-slot:figure>

                <p class="text-base-content/75 leading-relaxed">
                    Recipe scaling lives in FastAPI — choose a recipe, set the headcount, and we'll
                    roll each ingredient up to the exact quantity, including prices from your catalogue.
                </p>

                <div class="ledger-rule my-5"></div>

                <dl class="flex items-baseline justify-between">
                    <dt class="text-xs uppercase tracking-[0.18em] text-base-content/55">Estimated total</dt>
                    <dd class="font-mono text-2xl font-semibold tabular-nums text-base-content">৳842<span class="text-base-content/40">.00</span></dd>
                </dl>

                <x-slot:actions>
                    <x-button
                        link="/recipes/plan"
                        label="Open recipe planner"
                        icon-right="o-arrow-right"
                        class="btn-primary touch-target"
                    />
                </x-slot:actions>
            </x-card>

            {{-- QUICK GROCERY LIST CARD --}}
            <x-card
                title="Quick grocery list"
                subtitle="Throw items in as you remember them."
                class="card-link group bg-base-100 border border-base-content/10 rounded-box p-6 md:p-8"
                shadow
            >
                <x-slot:figure>
                    <div class="bg-gradient-to-br from-secondary/15 via-base-100 to-accent/15 p-6 md:p-8 border-b border-base-content/10 -m-6 md:-m-8 mb-6 md:mb-8">
                        <div class="flex items-center justify-between">
                            <span class="text-[0.65rem] uppercase tracking-[0.22em] text-base-content/55">In-progress list</span>
                            <span class="font-mono text-xs text-base-content/55">3 items</span>
                        </div>
                        <p class="font-display text-3xl md:text-4xl font-semibold mt-2 leading-tight">
                            Tonight's run
                        </p>
                        <ul class="mt-5 space-y-2 font-mono text-sm tabular-nums">
                            <li class="flex items-center justify-between border-b border-dashed border-base-content/15 pb-1">
                                <span class="flex items-center gap-2 text-base-content/80">
                                    <span class="w-2 h-2 rounded-full bg-primary" aria-hidden="true"></span>
                                    Mustard oil · 500 ml
                                </span>
                                <span>৳210</span>
                            </li>
                            <li class="flex items-center justify-between border-b border-dashed border-base-content/15 pb-1">
                                <span class="flex items-center gap-2 text-base-content/80">
                                    <span class="w-2 h-2 rounded-full bg-secondary" aria-hidden="true"></span>
                                    Green chili · 250 g
                                </span>
                                <span>৳80</span>
                            </li>
                            <li class="flex items-center justify-between border-b border-dashed border-base-content/15 pb-1">
                                <span class="flex items-center gap-2 text-base-content/80">
                                    <span class="w-2 h-2 rounded-full bg-accent" aria-hidden="true"></span>
                                    Coriander · 1 bunch
                                </span>
                                <span>৳30</span>
                            </li>
                        </ul>
                    </div>
                </x-slot:figure>

                <p class="text-base-content/75 leading-relaxed">
                    Add items one at a time as you spot what you're out of. Totals update instantly;
                    clear the list when you're done — it'll be there tomorrow, fresh and empty.
                </p>

                <div class="ledger-rule my-5"></div>

                <dl class="flex items-baseline justify-between">
                    <dt class="text-xs uppercase tracking-[0.18em] text-base-content/55">Estimated total</dt>
                    <dd class="font-mono text-2xl font-semibold tabular-nums text-base-content">৳320<span class="text-base-content/40">.00</span></dd>
                </dl>

                <x-slot:actions>
                    <x-button
                        link="/quick-list"
                        label="Open quick list"
                        icon-right="o-arrow-right"
                        class="btn-secondary touch-target"
                    />
                </x-slot:actions>
            </x-card>
        </div>
    </section>

    {{-- WHY SECTION --}}
    <section class="mt-14 md:mt-20 grid gap-8 md:grid-cols-3">
        <article class="md:col-span-1">
            <h2 class="font-display text-2xl md:text-3xl font-semibold">Why this exists</h2>
            <p class="mt-3 text-base-content/70 leading-relaxed">
                A recipe book and a price book, joined. No logins, no tracking, no upsell —
                just the list on the counter and the number in your pocket.
            </p>
        </article>
        <ul class="md:col-span-2 grid gap-4">
            <li class="rounded-box border border-base-content/10 bg-base-100 p-5">
                <p class="font-display text-lg font-semibold">A single number on the counter.</p>
                <p class="mt-1 text-sm text-base-content/70 leading-relaxed">
                    Every list ends with an estimated total, computed locally from your product catalogue
                    and recipe book. No guesses, no hidden rounding.
                </p>
            </li>
            <li class="rounded-box border border-base-content/10 bg-base-100 p-5">
                <p class="font-display text-lg font-semibold">Two ways in, one shared pantry.</p>
                <p class="mt-1 text-sm text-base-content/70 leading-relaxed">
                    Recipes use your products. The quick list uses your products. When you update a price
                    in one place, both flows see it.
                </p>
            </li>
            <li class="rounded-box border border-base-content/10 bg-base-100 p-5">
                <p class="font-display text-lg font-semibold">Built to run on your kitchen counter, not a cloud.</p>
                <p class="mt-1 text-sm text-base-content/70 leading-relaxed">
                    Self-hosted via Docker. CSV in, ledger out. The whole app fits in one repo and one
                    MySQL database.
                </p>
            </li>
        </ul>
    </section>
</x-layouts.app>