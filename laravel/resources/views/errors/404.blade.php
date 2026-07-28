@php
    $title = 'Lost in the pantry';
@endphp

<x-layouts.app :title="$title">
    <section
        class="grid gap-10 md:grid-cols-[1.1fr_1fr] items-center"
        aria-labelledby="error-404-heading"
    >
        <div>
            <p class="text-xs font-semibold uppercase tracking-[0.22em] text-primary mb-4">
                <span class="inline-block w-6 align-middle border-t border-primary/60 mr-2" aria-hidden="true"></span>
                Error 404
            </p>
            <h1 id="error-404-heading" class="font-display text-5xl md:text-7xl font-semibold tracking-tight leading-[1.02] text-base-content">
                We couldn't find
                <span class="text-primary italic">that</span>.
            </h1>
            <p class="mt-5 max-w-prose text-base md:text-lg text-base-content/75 leading-relaxed">
                The page you're after isn't on the counter. Maybe the URL is wrong, or the
                feature isn't cooked yet — either way, here's the way back to the kitchen.
            </p>

            <div class="mt-8 flex flex-wrap gap-3">
                <x-button link="/" label="Back to home" icon="o-home" class="btn-primary touch-target" />
                <x-button link="/products" label="Browse products" icon="o-rectangle-stack" class="btn-ghost touch-target" />
            </div>

            <p class="mt-6 text-sm text-base-content/60 font-mono">
                Requested: <span class="text-base-content/80">{{ request()->path() }}</span>
            </p>
        </div>

        <aside aria-hidden="true" class="rounded-box border border-base-content/10 bg-base-100 p-6 md:p-8 grain-field">
            <div class="flex items-baseline justify-between">
                <span class="text-[0.65rem] uppercase tracking-[0.22em] text-base-content/55">Receipt</span>
                <span class="font-mono text-xs text-base-content/55">#000404</span>
            </div>
            <p class="font-display text-2xl md:text-3xl font-semibold mt-2">Nothing to tally.</p>
            <ul class="mt-6 space-y-3 font-mono text-sm tabular-nums">
                <li class="flex items-center justify-between border-b border-dashed border-base-content/15 pb-2">
                    <span class="text-base-content/70">URL you asked for</span>
                    <span class="truncate max-w-[12rem] md:max-w-[16rem] text-base-content">{{ request()->path() ?: '/' }}</span>
                </li>
                <li class="flex items-center justify-between border-b border-dashed border-base-content/15 pb-2">
                    <span class="text-base-content/70">Method</span>
                    <span class="text-base-content uppercase">{{ request()->method() }}</span>
                </li>
                <li class="flex items-center justify-between">
                    <span class="text-base-content/70">Status</span>
                    <span class="text-error font-semibold">NOT FOUND</span>
                </li>
            </ul>
            <div class="ledger-rule mt-6"></div>
            <dl class="mt-4 flex items-baseline justify-between">
                <dt class="text-xs uppercase tracking-[0.18em] text-base-content/55">Estimated total</dt>
                <dd class="font-mono text-2xl font-semibold tabular-nums text-base-content">৳0<span class="text-base-content/40">.00</span></dd>
            </dl>
            <p class="mt-3 text-[0.7rem] text-base-content/55">
                Tip: check the URL, or head home and start a fresh list.
            </p>
        </aside>
    </section>
</x-layouts.app>